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
        // Sección de blog de la landing (se edita en el módulo Blog del superadmin)
        'blog' => ['titulo' => 'Consejos para tu negocio', 'cantidad' => 9],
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

    /** Entradas de blog de ejemplo (se muestran si todavía no hay artículos en el módulo Blog). */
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
            [
                'slug' => 'controla-tu-inventario-sin-quedarte-sin-stock',
                'fecha' => '20 oct 2026',
                'titulo' => 'Controla tu inventario y deja de quedarte sin stock',
                'resumen' => 'Cómo saber qué tienes, qué se está acabando y cuánto reponer, sin contar todo a mano cada semana.',
                'cuerpo' => [
                    ['p' => 'Quedarte sin un producto cuando el cliente ya lo pidió es una venta perdida. Y tener de más es dinero parado en el almacén. Un buen control de inventario te ayuda a encontrar el equilibrio.'],
                    ['h' => 'Ten una sola lista actualizada'],
                    ['p' => 'El primer paso es saber qué tienes. Una lista de productos con su stock actual, en un solo lugar, evita que cada quien lleve su propia cuenta en papelitos.'],
                    ['h' => 'Define un stock mínimo por producto'],
                    ['p' => 'Para cada producto, marca una cantidad mínima. Cuando el stock baje de ahí, es momento de reponer. Así no te enteras tarde.'],
                    ['h' => 'Descuenta las salidas en el momento'],
                    ['p' => 'Cada venta debe descontar del stock al instante. Si lo haces a fin de día o a fin de semana, los números nunca van a cuadrar.'],
                    ['h' => 'Revisa qué rota y qué no'],
                    ['p' => 'No todos los productos se venden igual. Saber cuáles se mueven rápido y cuáles se quedan te ayuda a comprar mejor y a no inmovilizar tu dinero.'],
                    ['p' => 'Con GestionaHub tu inventario se actualiza solo con cada venta y te avisa cuando un producto está por agotarse. Pruébalo gratis 14 días.'],
                ],
            ],
            [
                'slug' => 'arqueo-de-caja-cuadra-tu-dinero-cada-dia',
                'fecha' => '13 oct 2026',
                'titulo' => 'Arqueo de caja: cuadra tu dinero cada día en minutos',
                'resumen' => 'Por qué tu caja "no cuadra" y un método simple para cerrar el día sabiendo cuánto entró y cuánto salió.',
                'cuerpo' => [
                    ['p' => '¿Alguna vez cerraste el día y el efectivo no coincidía con lo que vendiste? El arqueo de caja es la forma de cuadrar tu dinero y detectar fugas antes de que se vuelvan un problema.'],
                    ['h' => '¿Qué es el arqueo de caja?'],
                    ['p' => 'Es comparar el dinero que debería haber en caja, según tus ventas, con el que realmente hay. Si coincide, todo bien. Si no, hay algo que revisar.'],
                    ['h' => 'Hazlo cada día, a la misma hora'],
                    ['p' => 'Cerrar la caja al final de cada jornada, siempre igual, convierte el arqueo en un hábito de cinco minutos en vez de una búsqueda de errores de toda la semana.'],
                    ['h' => 'Separa el fondo de caja'],
                    ['p' => 'Deja siempre un monto fijo para dar vuelto (el "fondo de caja") y cuéntalo aparte. Así sabes cuánto es ganancia del día y cuánto es solo el sencillo.'],
                    ['h' => 'Anota las diferencias'],
                    ['p' => 'Si falta o sobra, anótalo. Las diferencias pequeñas y repetidas suelen tener una causa: vueltos mal dados, gastos sin registrar o ventas no anotadas.'],
                    ['p' => 'GestionaHub lleva tu caja al detalle y te muestra el cierre del día con un clic, para que cuadres en minutos. Pruébalo gratis.'],
                ],
            ],
            [
                'slug' => 'fideliza-clientes-ideas-que-funcionan',
                'fecha' => '6 oct 2026',
                'titulo' => 'Fideliza a tus clientes: 5 ideas que sí funcionan',
                'resumen' => 'Cuesta menos lograr que un cliente vuelva que conseguir uno nuevo. Estas 5 ideas te ayudan a lograrlo.',
                'cuerpo' => [
                    ['p' => 'Conseguir un cliente nuevo cuesta varias veces más que lograr que uno vuelva. Por eso fidelizar no es un lujo: es la forma más barata de vender más. Aquí tienes 5 ideas prácticas.'],
                    ['h' => '1. Conoce a tus clientes frecuentes'],
                    ['p' => 'Guarda quién te compra y qué compra. Con eso puedes atenderlos mejor y ofrecerles justo lo que les interesa.'],
                    ['h' => '2. Premia la segunda compra'],
                    ['p' => 'Un pequeño descuento o un detalle en la siguiente compra hace que el cliente quiera volver. No tiene que ser grande, tiene que ser oportuno.'],
                    ['h' => '3. Mantén el contacto por WhatsApp'],
                    ['p' => 'Un mensaje en su cumpleaños o avisando una promoción mantiene tu negocio presente sin ser invasivo.'],
                    ['h' => '4. Cumple siempre lo que prometes'],
                    ['p' => 'La fidelidad se gana con consistencia: el mismo sabor, el mismo trato, el mismo tiempo de entrega. La confianza es lo que hace volver.'],
                    ['h' => '5. Escucha los reclamos'],
                    ['p' => 'Un cliente que reclama y es bien atendido suele volverse más fiel que uno que nunca tuvo un problema. Resuelve rápido y con buena cara.'],
                    ['p' => 'GestionaHub guarda el historial de tus clientes y te ayuda a mantener el contacto por WhatsApp. Pruébalo gratis 14 días.'],
                ],
            ],
            [
                'slug' => 'como-poner-precios-sin-perder-margen',
                'fecha' => '29 sep 2026',
                'titulo' => 'Cómo poner precios a tus productos sin perder margen',
                'resumen' => 'Ni tan caro que espantes al cliente, ni tan barato que trabajes gratis. Una guía simple para fijar tus precios.',
                'cuerpo' => [
                    ['p' => 'Poner precios "a ojo" es uno de los errores más caros de un negocio. Si cobras de menos, trabajas mucho y ganas poco. Si cobras de más, el cliente se va. Aquí tienes una forma sencilla de encontrar el punto justo.'],
                    ['h' => 'Primero, conoce tu costo real'],
                    ['p' => 'No es solo lo que te costó el producto. Suma insumos, empaque, delivery, comisiones y una parte de tus gastos fijos (luz, alquiler, sueldos). Ese es tu costo real por unidad.'],
                    ['h' => 'Define el margen que quieres ganar'],
                    ['p' => 'Sobre ese costo, agrega el porcentaje de ganancia que necesitas. No te compares solo con el vecino: compárate con tus propios números.'],
                    ['h' => 'Mira el mercado, pero no te esclavices'],
                    ['p' => 'El precio de la competencia es una referencia, no una regla. Si das mejor calidad o servicio, puedes cobrar un poco más y explicarlo.'],
                    ['h' => 'Revisa tus precios cada cierto tiempo'],
                    ['p' => 'Los costos suben. Si no actualizas precios, tu margen se encoge sin que te des cuenta. Revísalos al menos cada pocos meses.'],
                    ['p' => 'Con GestionaHub ves el costo y el margen de cada producto, para que fijes precios con datos y no a la suerte. Pruébalo gratis 14 días.'],
                ],
            ],
            [
                'slug' => 'tienda-online-con-qr-y-delivery',
                'fecha' => '22 sep 2026',
                'titulo' => 'Vende por internet: tienda online con QR y delivery',
                'resumen' => 'Tus clientes ya compran desde el celular. Te mostramos cómo montar una tienda online simple y recibir pedidos.',
                'cuerpo' => [
                    ['p' => 'Cada vez más clientes prefieren pedir desde su celular. Tener una tienda online no es solo para las grandes marcas: cualquier negocio puede vender por internet sin complicarse.'],
                    ['h' => 'Empieza con un catálogo claro'],
                    ['p' => 'Fotos buenas, precios visibles y categorías ordenadas. Si el cliente encuentra rápido lo que busca, compra. Si se confunde, se va.'],
                    ['h' => 'Usa un QR para que lleguen fácil'],
                    ['p' => 'Un código QR en tu local, tus volantes o tu moto de delivery lleva al cliente directo a tu tienda. Sin apps que descargar, sin pasos de más.'],
                    ['h' => 'Ordena el delivery desde el pedido'],
                    ['p' => 'Cuando el pedido entra, debería salir directo a reparto con la dirección y el detalle. Así evitas errores y entregas más rápido.'],
                    ['h' => 'Cobra en línea o contra entrega'],
                    ['p' => 'Dale al cliente opciones: pago por internet, Yape, Plin o efectivo al recibir. Mientras más fácil pagar, más ventas cierras.'],
                    ['p' => 'Con GestionaHub montas tu tienda online con QR y conectas los pedidos al delivery y a la caja. Pruébalo gratis 14 días.'],
                ],
            ],
            [
                'slug' => 'preparate-para-las-campanas-de-temporada',
                'fecha' => '15 sep 2026',
                'titulo' => 'Prepárate para las campañas: Navidad, Fiestas Patrias y más',
                'resumen' => 'En temporada alta se gana más… si estás listo. Una checklist para no quedarte sin stock ni perder ventas.',
                'cuerpo' => [
                    ['p' => 'Navidad, Fiestas Patrias, el Día de la Madre: en esas fechas se vende el doble o el triple. Pero solo aprovechan quienes llegan preparados. Esta es tu checklist.'],
                    ['h' => 'Asegura tu stock con tiempo'],
                    ['p' => 'Revisa qué se vendió más la campaña pasada y pide con anticipación. Quedarte sin producto en plena temporada es perder la mejor venta del año.'],
                    ['h' => 'Arma promociones y combos'],
                    ['p' => 'Los paquetes y combos aumentan el ticket promedio. Prepáralos antes, con sus precios, para no improvisar cuando llegue el apuro.'],
                    ['h' => 'Refuerza tu equipo y tus horarios'],
                    ['p' => 'Más clientes significan más manos y, a veces, más horas. Organiza turnos y tareas antes de que llegue la ola.'],
                    ['h' => 'Avisa a tus clientes por WhatsApp'],
                    ['p' => 'Tus clientes frecuentes son los primeros que deben enterarse de tus promos de campaña. Un mensaje a tiempo llena tu local.'],
                    ['p' => 'Con GestionaHub ves tu historial de ventas por temporada, controlas el stock y avisas a tus clientes por WhatsApp. Pruébalo gratis 14 días.'],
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

    /** Cantidades de artículos que se pueden mostrar en la sección de blog de la landing. */
    public const BLOG_CANTIDADES = [3, 4, 6, 9];

    /** Cuántos artículos muestra la sección de blog (un valor guardado fuera de la lista vuelve al de por defecto). */
    public static function cantidadBlog(?array $contenido = null): int
    {
        $cantidad = (int) (($contenido ?? self::todo())['blog']['cantidad'] ?? 0);

        return in_array($cantidad, self::BLOG_CANTIDADES, true) ? $cantidad : self::DEFECTO['blog']['cantidad'];
    }

    public static function guardar(string $seccion, array $contenido): void
    {
        static::query()->updateOrCreate(['seccion' => $seccion], ['contenido' => $contenido]);
    }
}
