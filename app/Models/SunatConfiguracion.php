<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use App\Support\Plataforma;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Credenciales y series de facturacion electronica del negocio.
 * Ambientes: simulado (sin conexion, para pruebas y demos), demo (Nubefact pruebas) y produccion.
 */
class SunatConfiguracion extends Model
{
    public const AMBIENTES = [
        'simulado' => 'Simulado (sin conexión a SUNAT)',
        'demo' => 'Nubefact pruebas (demo)',
        'produccion' => 'Nubefact producción',
    ];

    protected $table = 'sunat_configuraciones';

    protected $fillable = ['tenant_id', 'ruta', 'token', 'serie_factura', 'serie_boleta', 'ambiente', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    protected $hidden = ['token'];

    protected static function booted()
    {
        static::addGlobalScope(new TenantScope);
    }

    /**
     * Configuracion del negocio actual. Si aun no existe se crea en modo simulado,
     * asi el POS puede emitir boletas de prueba desde el primer dia.
     */
    public static function delNegocio(?int $tenantId = null): self
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return static::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenantId],
            static::valoresIniciales() + ['activo' => true]
        );
    }

    /**
     * Ambiente y series con que nace la configuracion de un negocio nuevo: los define el superadmin en
     * Configuracion General > Comprobantes. Si el valor guardado falta o no es valido se usan F001, B001
     * y simulado. Solo se usan al crear la fila: nunca cambian una configuracion existente.
     */
    public static function valoresIniciales(): array
    {
        $ambiente = (string) Plataforma::get('comprobantes.ambiente_defecto', '');
        $factura = strtoupper(trim((string) Plataforma::get('comprobantes.serie_factura_defecto', '')));
        $boleta = strtoupper(trim((string) Plataforma::get('comprobantes.serie_boleta_defecto', '')));

        return [
            'serie_factura' => preg_match('/^F[A-Z0-9]{3}$/', $factura) ? $factura : 'F001',
            'serie_boleta' => preg_match('/^B[A-Z0-9]{3}$/', $boleta) ? $boleta : 'B001',
            'ambiente' => array_key_exists($ambiente, self::AMBIENTES) ? $ambiente : 'simulado',
        ];
    }

    /** True cuando el negocio trabaja en modo simulado: no se llama a Nubefact. */
    public function esSimulado(): bool
    {
        return $this->ambiente === 'simulado';
    }

    public function tokenClaro(): string
    {
        $crudo = $this->getRawOriginal('token');

        return $crudo ? Crypt::decryptString($crudo) : '';
    }

    public function guardarToken(string $tokenClaro): void
    {
        $this->token = $tokenClaro === '' ? null : Crypt::encryptString($tokenClaro);
    }
}
