<?php

namespace App\Models;

use App\Support\Cms;
use Illuminate\Database\Eloquent\Model;

/** Textos y ajustes de la landing SaaS, editables desde el superadmin. Cada seccion es una fila. */
class LandingContenido extends Model
{
    protected $table = 'landing_contenido';

    protected $fillable = ['seccion', 'contenido'];

    protected $casts = ['contenido' => 'array'];

    public const DEFECTO = [
        'hero' => [
            'titulo' => 'Gestiona tu negocio desde un solo panel',
            'subtitulo' => 'Pedidos, cocina, caja, clientes y WhatsApp en un mismo lugar, pensado para negocios peruanos.',
            'cta' => 'Pruébalo gratis 14 días',
        ],
        'beneficios' => [
            'items' => [
                ['titulo' => 'Pedidos y cocina', 'texto' => 'Recibe pedidos de tu tienda, mesas y WhatsApp, y envíalos a cocina al instante.'],
                ['titulo' => 'WhatsApp de tu negocio', 'texto' => 'Responde a tus clientes desde tu propio número, con flujos automáticos.'],
                ['titulo' => 'Caja y comprobantes', 'texto' => 'Cierre de caja, POS y boletas o facturas electrónicas con SUNAT.'],
            ],
        ],
        // Testimonios de ejemplo (editables desde el superadmin; si se cargan reales en el CMS, estos se reemplazan solos)
        'testimonios' => ['items' => [
            ['nombre' => 'Rosa Mendoza', 'negocio' => 'Pollería Doña Rosa · Lima', 'foto_url' => '', 'estrellas' => 5,
                'texto' => 'Antes anotaba los pedidos en un cuaderno y se me perdían. Ahora cocina, caja y delivery están conectados y cierro el día en minutos.'],
            ['nombre' => 'Carlos Quispe', 'negocio' => 'Minimarket El Ahorro · Arequipa', 'foto_url' => '', 'estrellas' => 5,
                'texto' => 'Emito mis boletas SUNAT desde el mismo panel y el stock se descuenta solo. Dejé de usar tres aplicaciones distintas.'],
            ['nombre' => 'Lucía Fernández', 'negocio' => 'Salón Bella · Trujillo', 'foto_url' => '', 'estrellas' => 5,
                'texto' => 'Mis clientas reservan por WhatsApp y acumulan puntos. Vuelven más seguido y yo tengo todo ordenado en un solo lugar.'],
        ]],
        'faq' => [
            'items' => [
                ['pregunta' => '¿Necesito instalar algo?', 'respuesta' => 'No. GestionaHub funciona en el navegador de tu computadora, tablet o celular. Solo necesitas internet.'],
                ['pregunta' => '¿Puedo emitir boletas y facturas electrónicas?', 'respuesta' => 'Sí. Nos conectamos con SUNAT a través de un operador autorizado y emites desde el punto de venta o desde cada pedido.'],
                ['pregunta' => '¿Qué pasa cuando termina la prueba gratis?', 'respuesta' => 'Eliges un plan y sigues trabajando con todos tus datos. Si no pagas, tu cuenta queda en solo lectura; nunca borramos tu información.'],
                ['pregunta' => '¿Cómo pago la suscripción?', 'respuesta' => 'Con tarjeta, Yape, Plin o transferencia. Puedes pagar mes a mes o un año con dos meses gratis.'],
                ['pregunta' => '¿Sirve si tengo varias sucursales?', 'respuesta' => 'Sí. Cada sucursal tiene su caja, su stock y sus reportes, y tú ves todo junto desde un solo panel.'],
            ],
        ],
        'pie' => ['texto' => '© GestionaHub. Todos los derechos reservados.', 'email' => ''],
        // GEST-101: cifras de la portada. Van ocultas hasta que el superadmin ponga datos reales.
        'cifras' => [
            'mostrar' => false,
            'items' => [
                ['valor' => 0, 'sufijo' => '+', 'texto' => 'negocios activos'],
                ['valor' => 0, 'sufijo' => 'k+', 'texto' => 'pedidos al mes'],
                ['valor' => 0, 'sufijo' => '%', 'texto' => 'comprobantes aceptados'],
                ['valor' => 0, 'sufijo' => ' min', 'texto' => 'para cerrar caja'],
            ],
        ],
        // GEST-101: datos reales de la empresa que se muestran en la landing y el registro
        'empresa' => ['razon_social' => '', 'ruc' => '', 'whatsapp' => '', 'video_url' => '', 'terminos_url' => '', 'privacidad_url' => ''],
        'analitica' => ['gtm_id' => '', 'utm_activo' => true],
        'blog' => ['url' => '', 'titulo' => 'Consejos para tu negocio', 'cantidad' => 3],
        'popup' => ['activo' => false, 'titulo' => '¿Te vas sin probarlo?', 'texto' => 'Déjanos tu correo y te contactamos para una demo.', 'segundos' => 30, 'oferta' => 'POPUP50'],
    ];

    /** Contenido final: lo guardado sobre los valores por defecto. */
    public static function todo(): array
    {
        $guardado = static::query()->pluck('contenido', 'seccion')->all();

        $todo = array_replace_recursive(self::DEFECTO, $guardado);

        // GEST-88/98: si el superadmin cargó filas en las tablas CMS, mandan sobre el JSON
        $faqs = Cms::lista('faqs');
        if ($faqs) {
            $todo['faq']['items'] = array_map(fn ($f) => ['pregunta' => $f['pregunta'], 'respuesta' => $f['respuesta']], $faqs);
        }
        $testimonios = Cms::lista('testimonios');
        if ($testimonios) {
            $todo['testimonios']['items'] = array_map(fn ($t) => [
                'nombre' => $t['nombre'], 'negocio' => (string) $t['negocio'], 'texto' => $t['texto'],
                'foto_url' => $t['foto_url'], 'estrellas' => (int) $t['estrellas'],
            ], $testimonios);
        }
        $todo['logos'] = Cms::lista('logos');
        $todo['secciones'] = Cms::secciones();

        return $todo;
    }

    /** Entradas de blog de ejemplo (se muestran si no hay un feed de WordPress configurado en el superadmin). */
    public static function blogEjemplo(): array
    {
        $posts = [
            [
                'slug' => 'senales-tu-negocio-necesita-sistema',
                'fecha' => '10 nov 2026',
                'titulo' => '5 señales de que tu negocio ya necesita un sistema',
                'resumen' => 'Si anotas los pedidos en un cuaderno y no sabes cuánto ganaste al cerrar el día, te mostramos cuándo conviene dar el salto.',
                'cuerpo' => [
                    ['p' => 'Muchos negocios en Perú empiezan con un cuaderno y una calculadora. Funciona… hasta que deja de funcionar. Estas son 5 señales de que ya es momento de ordenar tu negocio con un sistema.'],
                    ['h' => '1. No sabes cuánto ganaste al cerrar el día'],
                    ['p' => 'Si al final de la jornada no tienes claro cuánto vendiste, cuánto gastaste y cuánto te queda, estás tomando decisiones a ciegas.'],
                    ['h' => '2. Se te pierden pedidos o anotaciones'],
                    ['p' => 'Pedidos en papelitos, mensajes de WhatsApp sin responder, comandas que no llegan a cocina. Cada pedido perdido es plata que se va.'],
                    ['h' => '3. Tu stock es un misterio'],
                    ['p' => 'Te enteras de que no tienes un producto cuando el cliente ya lo pidió. Un buen control de inventario te avisa antes de quedarte sin stock.'],
                    ['h' => '4. Emitir boletas te toma demasiado tiempo'],
                    ['p' => 'Si facturar es un dolor de cabeza, pierdes tiempo y te arriesgas a errores con SUNAT.'],
                    ['h' => '5. No puedes ver tu negocio desde casa'],
                    ['p' => 'Si necesitas estar en el local para saber cómo va todo, no tienes libertad. Un sistema en la nube te deja ver tus ventas desde el celular.'],
                    ['p' => 'Si te identificaste con 2 o más señales, GestionaHub te ayuda a ordenar todo en un solo panel. Puedes probarlo gratis 14 días.'],
                ],
            ],
            [
                'slug' => 'boletas-facturas-electronicas-sunat',
                'fecha' => '3 nov 2026',
                'titulo' => 'Boletas y facturas electrónicas con SUNAT, sin complicarte',
                'resumen' => 'Qué necesitas para emitir comprobantes desde tu punto de venta y cómo funciona la conexión con un operador autorizado.',
                'cuerpo' => [
                    ['p' => 'Emitir comprobantes electrónicos ya no es opcional para la mayoría de negocios. La buena noticia: hacerlo bien es más fácil de lo que parece.'],
                    ['h' => '¿Qué necesitas para empezar?'],
                    ['p' => 'Básicamente tu RUC activo y un sistema conectado a un OSE (Operador de Servicios Electrónicos) autorizado por SUNAT. El OSE valida tus comprobantes y los envía a SUNAT por ti.'],
                    ['h' => '¿Cómo funciona en la práctica?'],
                    ['p' => 'Cuando cierras una venta, el sistema genera la boleta o factura y la envía al OSE. En segundos recibes la confirmación de aceptación de SUNAT, y el cliente recibe su comprobante por correo o WhatsApp.'],
                    ['h' => 'Lo que debes evitar'],
                    ['p' => 'Numeraciones duplicadas, datos mal cargados o emitir fuera de plazo. Un sistema que valida automáticamente te ahorra multas y correcciones.'],
                    ['p' => 'Con GestionaHub emites boletas y facturas desde el mismo punto de venta, conectado a SUNAT. Pruébalo gratis y mira lo simple que es.'],
                ],
            ],
            [
                'slug' => 'whatsapp-para-vender-mas',
                'fecha' => '27 oct 2026',
                'titulo' => 'WhatsApp para vender más: 4 mensajes automáticos clave',
                'resumen' => 'Confirmación de pedido, estado del delivery, recordatorios y promociones: automatiza la conversación y recupera clientes.',
                'cuerpo' => [
                    ['p' => 'WhatsApp es donde están tus clientes. Bien usado, puede vender por ti mientras atiendes tu negocio. Estos son 4 mensajes automáticos que no pueden faltar.'],
                    ['h' => '1. Confirmación de pedido'],
                    ['p' => 'Apenas el cliente pide, un mensaje automático confirma su pedido y el total. Da confianza y evita malentendidos.'],
                    ['h' => '2. Estado del delivery'],
                    ['p' => 'Un "tu pedido salió" o "llega en 15 minutos" mantiene informado al cliente y reduce llamadas y reclamos.'],
                    ['h' => '3. Recordatorio de carrito o reserva'],
                    ['p' => 'Si el cliente dejó algo a medias, un recordatorio amable lo trae de vuelta sin que tú muevas un dedo.'],
                    ['h' => '4. Promociones para clientes frecuentes'],
                    ['p' => 'Un mensaje con una oferta a quienes ya te compraron vende más que buscar clientes nuevos todo el tiempo.'],
                    ['p' => 'GestionaHub integra WhatsApp a tu negocio para automatizar estos mensajes desde tu propio número. Pruébalo gratis 14 días.'],
                ],
            ],
        ];

        return array_map(function ($p) {
            $p['imagen'] = '';
            $p['enlace'] = '/blog/' . $p['slug'];

            return $p;
        }, $posts);
    }

    /** GEST-99: solo el ID de GTM (una sola consulta). */
    public static function gtm(): string
    {
        try {
            $fila = static::query()->where('seccion', 'analitica')->value('contenido');
            $datos = is_array($fila) ? $fila : (json_decode((string) $fila, true) ?: []);
            $id = (string) ($datos['gtm_id'] ?? '');
        } catch (\Throwable $e) {
            $id = '';
        }

        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) ? $id : '';
    }

    public static function guardar(string $seccion, array $contenido): void
    {
        static::query()->updateOrCreate(['seccion' => $seccion], ['contenido' => $contenido]);
    }
}
