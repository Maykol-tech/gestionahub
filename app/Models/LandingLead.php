<?php

namespace App\Models;

use App\Support\Plataforma;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Lead captado en la landing SaaS (formulario, popup, chat, registro o checkout). Va al CRM de la plataforma. */
class LandingLead extends Model
{
    protected $table = 'landing_leads';

    /** GEST-90: embudo de ventas de la plataforma. */
    public const ESTADOS = ['nuevo', 'contactado', 'demo', 'ganado', 'perdido'];

    public const NOMBRES_ESTADO = [
        'nuevo' => 'Nuevo', 'contactado' => 'Contactado', 'demo' => 'Demo', 'ganado' => 'Ganado', 'perdido' => 'Perdido',
    ];

    /** Etapas que usa el sistema: se pueden renombrar y reordenar, pero no quitar ni cambiar de clave. */
    public const SISTEMA = ['nuevo', 'contactado', 'demo', 'ganado', 'perdido'];

    /** Estados antiguos que ya existen en la base: se muestran con su equivalente nuevo. */
    public const EQUIVALENTES = ['interesado' => 'demo', 'cerrado' => 'ganado', 'descartado' => 'perdido'];

    /** Orígenes del lead. */
    public const FUENTES = ['landing', 'popup', 'chatbot', 'registro', 'checkout', 'google', 'partner'];

    protected $fillable = [
        'nombre', 'email', 'telefono', 'mensaje', 'fuente', 'oferta', 'utm', 'estado',
        'utm_source', 'utm_medium', 'utm_campaign', 'notas', 'tenant_id', 'contactado_at',
    ];

    protected $casts = ['utm' => 'array', 'contactado_at' => 'datetime'];

    /**
     * Etapas del embudo en orden (clave => nombre), según Configuración general > Leads.
     * Si no hay nada guardado o es inválido, las de siempre. Las etapas del sistema siempre están.
     */
    public static function etapas(): array
    {
        $guardadas = Plataforma::get('leads.etapas', []);
        $etapas = [];
        if (is_array($guardadas)) {
            foreach ($guardadas as $e) {
                $clave = is_array($e) ? (string) ($e['clave'] ?? '') : '';
                $nombre = is_array($e) ? trim((string) ($e['nombre'] ?? '')) : '';
                // Sin claves solo numéricas (PHP las vuelve enteros) ni de estados antiguos (se mostrarían en otra etapa)
                if (preg_match('/^[a-z0-9_]{1,15}$/', $clave) && ! ctype_digit($clave) && ! isset(self::EQUIVALENTES[$clave])
                    && $nombre !== '' && ! isset($etapas[$clave])) {
                    $etapas[$clave] = $nombre;
                }
            }
        }
        if (! $etapas) {
            return self::NOMBRES_ESTADO;
        }
        foreach (self::SISTEMA as $clave) {
            $etapas[$clave] ??= self::NOMBRES_ESTADO[$clave];
        }

        return $etapas;
    }

    /** Claves de las etapas en orden. */
    public static function claves(): array
    {
        return array_map('strval', array_keys(self::etapas()));
    }

    /** Etapa en la que se muestra un estado guardado (los antiguos con su equivalente; los desconocidos en "nuevo"). */
    public static function etapaDe(?string $estado, ?array $claves = null): string
    {
        $estado = (string) $estado;

        $claves = array_map('strval', $claves ?? self::claves());

        return self::EQUIVALENTES[$estado] ?? (in_array($estado, $claves, true) ? $estado : 'nuevo');
    }

    public function getEtapaAttribute(): string
    {
        return self::etapaDe($this->estado);
    }

    /** Guarda un lead con sus UTM en columnas propias y también en el JSON (compatibilidad). */
    public static function registrar(array $datos, array $utm = []): self
    {
        $utm = array_filter($utm, fn ($v) => is_string($v) && $v !== '');

        // Si ya existe un lead abierto con el mismo correo o teléfono, se actualiza en vez de duplicar
        $existente = null;
        if (! empty($datos['email']) || ! empty($datos['telefono'])) {
            $existente = static::query()->whereNotIn('estado', ['ganado', 'perdido', 'cerrado', 'descartado'])
                ->where(function ($q) use ($datos) {
                    if (! empty($datos['email'])) $q->orWhere('email', $datos['email']);
                    if (! empty($datos['telefono'])) $q->orWhere('telefono', $datos['telefono']);
                })->latest('id')->first();
        }

        $fila = array_filter($datos, fn ($v) => $v !== null && $v !== '') + [
            'utm' => $utm ?: null,
            'utm_source' => $utm['utm_source'] ?? null,
            'utm_medium' => $utm['utm_medium'] ?? null,
            'utm_campaign' => $utm['utm_campaign'] ?? null,
        ];

        if ($existente) {
            $notas = trim(($existente->notas ? $existente->notas . "\n" : '') . now()->format('d/m H:i') . ' · volvió por ' . ($datos['fuente'] ?? 'landing')
                . (! empty($datos['mensaje']) ? ': ' . $datos['mensaje'] : ''));
            $existente->fill(array_filter([
                'telefono' => $existente->telefono ?: ($datos['telefono'] ?? null),
                'email' => $existente->email ?: ($datos['email'] ?? null),
                'tenant_id' => $existente->tenant_id ?: ($datos['tenant_id'] ?? null),
                'notas' => $notas,
            ]))->save();

            return $existente;
        }

        $lead = static::create($fila);
        self::avisarNuevo($lead);

        return $lead;
    }

    /** Aviso por correo de un lead nuevo (si está activado en Configuración general > Leads). Nunca rompe la captura. */
    private static function avisarNuevo(self $lead): void
    {
        try {
            $activo = Plataforma::get('leads.aviso_activo', false);
            if ($activo !== true && $activo !== 1 && $activo !== '1') {
                return;
            }
            $para = trim((string) Plataforma::get('leads.aviso_correo', '')) ?: trim((string) Plataforma::get('plataforma.correo', ''));
            if ($para === '') {
                return;
            }
            $texto = implode("\n", [
                'Llegó un lead nuevo.',
                '',
                'Nombre: ' . $lead->nombre,
                'Correo: ' . ($lead->email ?: '-'),
                'Teléfono: ' . ($lead->telefono ?: '-'),
                'Origen: ' . ($lead->fuente ?: 'landing'),
                'Mensaje: ' . ($lead->mensaje ?: '-'),
                'Campaña (utm_campaign): ' . ($lead->utm_campaign ?: '-'),
                '',
                'Ver en el tablero de leads: ' . route('superadmin.leads'),
            ]);
            Mail::raw($texto, fn ($m) => $m->to($para)->subject('Nuevo lead: ' . $lead->nombre));
        } catch (\Throwable $e) {
            Log::warning('Aviso de lead nuevo no enviado', ['lead' => $lead->id, 'error' => $e->getMessage()]);
        }
    }
}
