<?php

namespace App\Services;

use App\Models\LandingContenido;
use App\Support\BlogWordpress;
use App\Support\GoogleResenas;
use App\Support\Plataforma;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Respaldos de la plataforma sin programas externos (no necesita mysqldump): se leen las tablas por PDO.
 *
 *  - Respaldo de base de datos: respaldo-AAAAMMDD-HHMMSS.sql.gz (una sentencia SQL por línea).
 *  - Copia completa: respaldo-...-completo.zip con la base (base-de-datos.sql.gz) y las imágenes subidas (archivos/).
 *  - Antes de restaurar se crea siempre un respaldo automático: respaldo-...-previo.sql.gz.
 *
 * Los archivos quedan en storage/app/private/respaldos (disco "local"), fuera de la carpeta pública.
 * Funciona con MySQL (producción) y SQLite (pruebas).
 */
class Respaldos
{
    public const CARPETA = 'respaldos';

    /**
     * Tablas que no se respaldan ni se tocan al restaurar: la caché guarda los intentos fallidos y bloqueos
     * del login, y las sesiones mantienen conectados a los usuarios.
     */
    private const EXCLUIDAS = ['cache', 'cache_locks', 'sessions'];

    /** Tablas que se respaldan solo con su estructura (trabajos en cola). */
    private const SIN_DATOS = ['jobs', 'job_batches', 'failed_jobs'];

    private const NOMBRE_VALIDO = '/^respaldo-[0-9]{8}-[0-9]{6}(-[0-9]+)?(-previo)?(\.sql\.gz|-completo\.zip)$/';

    private const LOTE = 100;

    /** Crea un respaldo. $tipo: bd | completo | previo. Devuelve el nombre del archivo. */
    public function crear(string $tipo = 'bd'): string
    {
        $disco = Storage::disk('local');
        $disco->makeDirectory(self::CARPETA);

        $base = 'respaldo-' . now()->format('Ymd-His');
        $sufijo = match ($tipo) {
            'completo' => '-completo.zip',
            'previo' => '-previo.sql.gz',
            default => '.sql.gz',
        };
        $nombre = $base . $sufijo;
        for ($n = 2; $disco->exists(self::CARPETA . '/' . $nombre); $n++) {
            $nombre = $base . '-' . $n . $sufijo;
        }
        $destino = $this->ruta($nombre);

        if ($tipo !== 'completo') {
            $this->volcar($destino);

            return $nombre;
        }

        $sql = $destino . '.sql.gz.tmp';
        try {
            $this->volcar($sql);
            $zip = new ZipArchive;
            if ($zip->open($destino, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo de la copia completa.');
            }
            $zip->addFile($sql, 'base-de-datos.sql.gz');
            $publico = Storage::disk('public');
            foreach ($publico->allFiles() as $archivo) {
                if (str_starts_with(basename($archivo), '.')) {
                    continue;
                }
                $zip->addFile($publico->path($archivo), 'archivos/' . $archivo);
            }
            $zip->close();
        } finally {
            @unlink($sql);
        }

        return $nombre;
    }

    /**
     * Restaura un respaldo. Antes crea un respaldo automático del estado actual y devuelve su nombre.
     * Reemplaza todas las tablas incluidas en el respaldo (las borra y las vuelve a crear con sus datos).
     */
    public function restaurar(string $nombre): string
    {
        $origen = $this->rutaExistente($nombre);
        $previo = $this->crear('previo');

        if (str_ends_with($nombre, '.zip')) {
            $zip = new ZipArchive;
            if ($zip->open($origen) !== true) {
                throw new RuntimeException('El archivo de la copia completa está dañado.');
            }
            $tmp = $this->ruta('restaurando-' . uniqid() . '.sql.gz');
            try {
                $sql = $zip->getFromName('base-de-datos.sql.gz');
                if ($sql === false) {
                    throw new RuntimeException('La copia completa no contiene la base de datos.');
                }
                file_put_contents($tmp, $sql);
                $this->ejecutar($tmp);
                $this->restaurarArchivos($zip);
            } finally {
                $zip->close();
                @unlink($tmp);
            }
        } else {
            $this->ejecutar($origen);
        }

        $this->limpiarCache();

        return $previo;
    }

    /** @return array<int, array{nombre: string, tamano: int, fecha: int, tipo: string}> */
    public function listar(): array
    {
        $disco = Storage::disk('local');
        if (! $disco->exists(self::CARPETA)) {
            return [];
        }

        return collect($disco->files(self::CARPETA))
            ->map(fn ($f) => basename($f))
            ->filter(fn ($n) => preg_match(self::NOMBRE_VALIDO, $n))
            ->map(fn ($n) => [
                'nombre' => $n,
                'tamano' => (int) $disco->size(self::CARPETA . '/' . $n),
                'fecha' => (int) $disco->lastModified(self::CARPETA . '/' . $n),
                'tipo' => str_ends_with($n, '.zip') ? 'Copia completa' : (str_contains($n, '-previo') ? 'Automático (antes de restaurar)' : 'Base de datos'),
            ])
            ->sortByDesc(fn ($r) => $r['fecha'] . $r['nombre'])
            ->values()->all();
    }

    public function espacioUsado(): int
    {
        return array_sum(array_column($this->listar(), 'tamano'));
    }

    public function eliminar(string $nombre): void
    {
        @unlink($this->rutaExistente($nombre));
    }

    /** Ruta completa de un respaldo existente (valida el nombre: nunca sale de la carpeta). */
    public function rutaExistente(string $nombre): string
    {
        if (! preg_match(self::NOMBRE_VALIDO, $nombre) || ! is_file($ruta = $this->ruta($nombre))) {
            throw new RuntimeException('No encontramos ese respaldo.');
        }

        return $ruta;
    }

    /**
     * Borra las vistas compiladas y los datos en caché de la app (configuración, blog, reseñas de Google).
     * No hace un cache:clear completo: borraría los contadores de intentos fallidos y bloqueos del login.
     */
    public function limpiarCache(): void
    {
        Artisan::call('view:clear');
        Plataforma::olvidar();

        try {
            $blog = LandingContenido::todo()['blog'] ?? [];
            BlogWordpress::limpiar($blog['url'] ?? null, (int) ($blog['cantidad'] ?? 3));
            foreach (DB::table('tenants')->pluck('id') as $id) {
                Cache::forget(GoogleResenas::claveCache((int) $id));
            }
        } catch (\Throwable) {
            // Sin tablas (base recién restaurada a medias): basta con lo anterior
        }
    }

    // ---------------------------------------------------------------- volcado

    private function volcar(string $destino): void
    {
        $con = DB::connection();
        $driver = $con->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException("Base de datos no soportada para respaldos: {$driver}.");
        }
        $pdo = $con->getPdo();

        $gz = gzopen($destino, 'wb6');
        if (! $gz) {
            throw new RuntimeException('No se pudo escribir el respaldo.');
        }

        try {
            $sqlite = $driver === 'sqlite';
            $escribir = fn (string $linea) => gzwrite($gz, $linea . "\n");

            $escribir('-- GestionaHub respaldo driver=' . ($sqlite ? 'sqlite' : 'mysql') . ' fecha=' . now()->toIso8601String());
            $escribir($sqlite ? 'PRAGMA defer_foreign_keys=ON;' : 'SET NAMES utf8mb4;');
            if (! $sqlite) {
                $escribir('SET FOREIGN_KEY_CHECKS=0;');
            }

            foreach ($this->tablas($driver) as $tabla) {
                $t = $this->id($tabla, $sqlite);
                $escribir("DROP TABLE IF EXISTS {$t};");
                $escribir($this->unaLinea($this->crearTabla($tabla, $driver)) . ';');

                if (in_array($tabla, self::SIN_DATOS, true)) {
                    continue;
                }

                $columnas = null;
                $lote = [];
                foreach ($con->cursor("SELECT * FROM {$t}") as $fila) {
                    $fila = (array) $fila;
                    $columnas ??= implode(', ', array_map(fn ($c) => $this->id($c, $sqlite), array_keys($fila)));
                    $lote[] = '(' . implode(', ', array_map(fn ($v) => $this->valor($v, $pdo, $sqlite), array_values($fila))) . ')';
                    if (count($lote) >= self::LOTE) {
                        $escribir("INSERT INTO {$t} ({$columnas}) VALUES " . implode(', ', $lote) . ';');
                        $lote = [];
                    }
                }
                if ($lote) {
                    $escribir("INSERT INTO {$t} ({$columnas}) VALUES " . implode(', ', $lote) . ';');
                }
            }

            if ($sqlite) {
                foreach (DB::select("SELECT sql, tbl_name FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL") as $i) {
                    if (in_array($i->tbl_name, self::EXCLUIDAS, true)) {
                        continue;
                    }
                    $escribir($this->unaLinea($i->sql) . ';');
                }
            } else {
                $escribir('SET FOREIGN_KEY_CHECKS=1;');
            }
            $escribir('-- fin');
        } finally {
            gzclose($gz);
        }
    }

    /** @return array<int, string> */
    private function tablas(string $driver): array
    {
        if ($driver === 'sqlite') {
            $tablas = array_map(fn ($r) => $r->name, DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"));
        } else {
            $tablas = array_map(fn ($r) => array_values((array) $r)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
        }

        return array_values(array_diff($tablas, self::EXCLUIDAS));
    }

    private function crearTabla(string $tabla, string $driver): string
    {
        if ($driver === 'sqlite') {
            return (string) DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tabla])->sql;
        }
        $fila = (array) DB::selectOne('SHOW CREATE TABLE ' . $this->id($tabla, false));

        return (string) ($fila['Create Table'] ?? array_values($fila)[1]);
    }

    private function id(string $nombre, bool $sqlite): string
    {
        return $sqlite ? '"' . str_replace('"', '""', $nombre) . '"' : '`' . str_replace('`', '``', $nombre) . '`';
    }

    /** Los saltos de línea de un CREATE son solo espacios: así cada sentencia ocupa una línea. */
    private function unaLinea(string $sql): string
    {
        return trim(preg_replace('/\s*\R\s*/', ' ', $sql));
    }

    private function valor(mixed $v, \PDO $pdo, bool $sqlite): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_int($v) || is_float($v)) {
            return (string) $v;
        }
        $v = (string) $v;
        // Binarios, o textos con saltos de línea en SQLite (su quote no los escapa): en hexadecimal
        if (! mb_check_encoding($v, 'UTF-8')) {
            return "X'" . bin2hex($v) . "'";
        }
        if ($sqlite && preg_match('/[\r\n\x00]/', $v)) {
            return "CAST(X'" . bin2hex($v) . "' AS TEXT)";
        }

        return $pdo->quote($v); // MySQL escapa también \n, \r y \0
    }

    // ---------------------------------------------------------------- restauración

    private function ejecutar(string $archivoGz): void
    {
        $gz = gzopen($archivoGz, 'rb');
        if (! $gz) {
            throw new RuntimeException('No se pudo leer el respaldo.');
        }

        $con = DB::connection();
        $sqlite = $con->getDriverName() === 'sqlite';
        $cabecera = (string) gzgets($gz);
        $esperado = 'driver=' . ($sqlite ? 'sqlite' : 'mysql');
        if (! str_starts_with($cabecera, '-- GestionaHub respaldo') || ! str_contains($cabecera, $esperado)) {
            gzclose($gz);
            throw new RuntimeException('El archivo no es un respaldo válido de esta base de datos.');
        }

        // SQLite: todo en una transacción para que las claves foráneas se revisen al final
        $transaccion = $sqlite;
        if ($sqlite && $con->transactionLevel() === 0) {
            $con->statement('PRAGMA foreign_keys = OFF');
        }
        if ($transaccion) {
            $con->beginTransaction();
        }

        try {
            while (($linea = gzgets($gz)) !== false) {
                $linea = rtrim($linea, "\r\n");
                if ($linea === '' || str_starts_with($linea, '--')) {
                    continue;
                }
                $con->unprepared($linea);
            }
            if ($transaccion) {
                $con->commit();
            }
        } catch (\Throwable $e) {
            if ($transaccion) {
                $con->rollBack();
            }
            throw new RuntimeException('La restauración falló: ' . $e->getMessage(), 0, $e);
        } finally {
            gzclose($gz);
            if ($sqlite && $con->transactionLevel() === 0) {
                $con->statement('PRAGMA foreign_keys = ON');
            } elseif (! $sqlite) {
                $con->unprepared('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }

    /** Copia completa: devuelve las imágenes subidas (no borra las que se subieron después). */
    private function restaurarArchivos(ZipArchive $zip): void
    {
        $publico = Storage::disk('public');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entrada = (string) $zip->getNameIndex($i);
            if (! str_starts_with($entrada, 'archivos/') || str_ends_with($entrada, '/')) {
                continue;
            }
            $relativa = substr($entrada, strlen('archivos/'));
            if ($relativa === '' || str_contains($relativa, '..') || str_starts_with($relativa, '/') || str_contains($relativa, '\\')) {
                continue;
            }
            $contenido = $zip->getFromIndex($i);
            if ($contenido !== false) {
                $publico->put($relativa, $contenido);
            }
        }
    }

    private function ruta(string $nombre): string
    {
        return Storage::disk('local')->path(self::CARPETA . '/' . $nombre);
    }
}
