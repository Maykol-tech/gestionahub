<?php

namespace App\Support;

/**
 * Catálogo de solo lectura de los módulos del panel, armado con las listas que ya existen:
 * PlantillasRubro (base y opcionales), ModulosPrototipo (fuera del prototipo) y Roles (quién los abre).
 * No decide nada por sí mismo: sirve para mostrarlos juntos en Configuración > Módulos.
 */
class CatalogoModulos
{
    /** Nombres de los módulos base (PlantillasRubro::MODULOS_BASE no trae etiqueta). */
    public const NOMBRES_BASE = [
        'admin.dashboard' => 'Inicio',
        'admin.pedidos' => 'Pedidos',
        'admin.productos' => 'Productos',
        'admin.clientes' => 'Clientes',
        'caja' => 'Caja del día',
        'reportes' => 'Reportes',
        'personalizar' => 'Personalizar',
        'planes' => 'Planes y facturación',
    ];

    /** Tipo de negocio según CLAUDE.md (A Servicios, B Productos). El resto es "Ambos". */
    public const TIPOS = [
        'servicios' => 'A',
        'admin.mesas' => 'A',
        'repartos' => 'B',
        'tienda' => 'B',
        'admin.productos' => 'B',
        'produccion' => 'B',
    ];

    public const NOMBRES_TIPO = ['A' => 'A Servicios', 'B' => 'B Productos', 'Ambos' => 'Ambos'];

    public const NOMBRES_GRUPO = ['base' => 'Siempre visible', 'opcional' => 'Opcional', 'prototipo' => 'Fuera del prototipo'];

    /** Iconos del menú lateral (layouts/app.blade.php) para el mismo destino. */
    public const ICONOS = [
        'admin.dashboard' => 'grid',
        'admin.pedidos' => 'clipboard',
        'admin.productos' => 'package',
        'admin.clientes' => 'users',
        'caja' => 'card',
        'reportes' => 'chart',
        'personalizar' => 'pen',
        'planes' => 'briefcase',
        'fidelizacion' => 'heart',
        'servicios' => 'wrench',
        'admin.espera' => 'clock',
        'admin.pos' => 'cash',
        'admin.comprobantes' => 'layers',
        'cobros' => 'clock',
        'repartos' => 'truck',
        'produccion' => 'settings',
        'admin.mesas' => 'grid',
        'admin.cocina' => 'clock',
        'proveedores' => 'home',
        'tienda' => 'home',
        'admin.galeria' => 'globe',
        'admin.resenas' => 'heart',
        'bot' => 'bot',
        'admin.campanas' => 'bot',
        'publicidad' => 'activity',
        'sucursales' => 'map-pin',
        'admin.membresias' => 'calendar',
        'admin.api' => 'layers',
    ];

    /** Roles con lista propia que se muestran por nombre (admin y superadmin ven todo). */
    private const NOMBRES_ROL = ['admin' => 'Admin', 'vendedor' => 'Vendedor', 'cajero' => 'Cajero', 'repartidor' => 'Repartidor', 'delivery' => 'Delivery'];

    /**
     * Filas del catálogo: clave, nombre, icono, grupo (base|opcional|prototipo), tipo (A|B|Ambos),
     * fuera (oculto ahora por ModulosPrototipo), rubros (nombres que lo sugieren) y roles que lo abren.
     */
    public static function todos(): array
    {
        $fuera = ModulosPrototipo::ocultos();
        $filas = [];

        foreach (PlantillasRubro::MODULOS_BASE as $clave) {
            $filas[$clave] = ['nombre' => self::NOMBRES_BASE[$clave] ?? $clave, 'grupo' => 'base'];
        }
        foreach (PlantillasRubro::MODULOS_OPCIONALES as $clave => $nombre) {
            $filas[$clave] ??= ['nombre' => $nombre, 'grupo' => 'opcional'];
        }
        foreach (ModulosPrototipo::FUERA as $clave => $nombre) {
            $filas[$clave] ??= ['nombre' => $nombre, 'grupo' => 'prototipo'];
        }

        $lista = [];
        foreach ($filas as $clave => $f) {
            $lista[] = [
                'clave' => $clave,
                'nombre' => $f['nombre'],
                'icono' => self::ICONOS[$clave] ?? 'layers',
                'grupo' => $f['grupo'],
                'tipo' => self::TIPOS[$clave] ?? 'Ambos',
                'fuera' => in_array($clave, $fuera, true),
                'rubros' => self::rubrosDe($clave),
                'roles' => self::rolesDe($clave),
            ];
        }

        return $lista;
    }

    /** Nombres de los rubros que sugieren el módulo (sin el icono del rubro). */
    public static function rubrosDe(string $clave): array
    {
        return collect(PlantillasRubro::CATALOGO)
            ->filter(fn ($r) => in_array($clave, $r['modulos'] ?? [], true))
            ->map(fn ($r) => (string) $r['nombre'])->values()->all();
    }

    /** Roles que pueden abrir el módulo según Roles::MODULOS ('*' = todo el panel). */
    public static function rolesDe(string $clave): array
    {
        $modulo = str_starts_with($clave, 'admin.') ? substr($clave, 6) : $clave;
        $roles = [];
        foreach (Roles::MODULOS as $rol => $permitidos) {
            if ($rol === 'superadmin') {
                continue;
            }
            if (in_array('*', $permitidos, true) || in_array($modulo, $permitidos, true)) {
                $roles[] = self::NOMBRES_ROL[$rol] ?? ucfirst($rol);
            }
        }

        return $roles;
    }
}
