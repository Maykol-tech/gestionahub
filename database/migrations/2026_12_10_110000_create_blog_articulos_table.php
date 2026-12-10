<?php

use App\Models\LandingContenido;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Artículos del blog de la landing, escritos desde el superadmin. Tabla nueva, no toca las existentes.
 * Copia los artículos de ejemplo que hoy están en el código para que el blog no quede vacío.
 */
return new class extends Migration
{
    private const MESES = ['ene' => 1, 'feb' => 2, 'mar' => 3, 'abr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'ago' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dic' => 12];

    public function up(): void
    {
        if (Schema::hasTable('blog_articulos')) {
            return;
        }

        Schema::create('blog_articulos', function (Blueprint $t) {
            $t->id();
            $t->string('titulo', 180);
            $t->string('slug', 80)->unique();
            $t->string('resumen', 300)->nullable();
            $t->longText('contenido_html')->nullable();
            $t->string('etiqueta', 40)->nullable();
            $t->string('autor', 80)->nullable();
            $t->string('portada', 255)->nullable();
            $t->string('estado', 20)->default('borrador'); // borrador | programado | publicado
            $t->timestamp('publicado_en')->nullable();
            $t->unsignedBigInteger('autor_id')->nullable();
            $t->timestamps();
            $t->index(['estado', 'publicado_en']);
        });

        $ahora = now();
        foreach (LandingContenido::blogEjemplo() as $p) {
            DB::table('blog_articulos')->insert([
                'titulo' => $p['titulo'],
                'slug' => $p['slug'],
                'resumen' => $p['resumen'],
                'contenido_html' => $this->html($p['cuerpo'] ?? []),
                'etiqueta' => 'Consejos',
                'autor' => 'Equipo GestionaHub',
                'estado' => 'publicado',
                'publicado_en' => $this->fecha($p['fecha'] ?? '') ?? $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_articulos');
    }

    /** Bloques ['h' => ...] / ['p' => ...] a HTML. */
    private function html(array $bloques): string
    {
        return collect($bloques)->map(fn ($b) => isset($b['h'])
            ? '<h2>' . e($b['h']) . '</h2>'
            : '<p>' . e($b['p'] ?? '') . '</p>')->implode("\n");
    }

    /** "10 nov 2026" a fecha. */
    private function fecha(string $texto): ?Carbon
    {
        if (! preg_match('/^(\d{1,2}) ([a-z]{3}) (\d{4})$/', trim($texto), $m) || ! isset(self::MESES[$m[2]])) {
            return null;
        }

        return Carbon::create((int) $m[3], self::MESES[$m[2]], (int) $m[1], 9, 0, 0);
    }
};
