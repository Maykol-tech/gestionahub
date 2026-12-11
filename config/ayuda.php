<?php

/*
 * Centro de Autoayuda y Manual de Uso (/admin/ayuda).
 * Cada artículo indica para qué perfiles sirve; el manual en PDF se arma con estos mismos textos.
 * Sin emojis (CLAUDE.md).
 */
return [
    'perfiles' => [
        'admin' => 'Administrador',
        'vendedor' => 'Vendedor',
        'cajero' => 'Cajero',
        'repartidor' => 'Repartidor',
    ],

    'categorias' => [
        'inicio' => ['Primeros pasos', 'sparkles'],
        'ventas' => ['Pedidos y ventas', 'clipboard'],
        'catalogo' => ['Productos y clientes', 'package'],
        'caja' => ['Caja y cobros', 'cash'],
        'reparto' => ['Delivery y reparto', 'truck'],
        'presencia' => ['Tienda y vitrina', 'globe'],
        'cuenta' => ['Cuenta y seguridad', 'shield'],
    ],

    'articulos' => [
        [
            'id' => 'primer-ingreso',
            'titulo' => 'Tu primer ingreso al panel',
            'categoria' => 'inicio',
            'perfiles' => ['admin', 'vendedor', 'cajero'],
            'resumen' => 'Cómo entrar, qué ves en la pantalla de inicio y cómo moverte por el menú.',
            'pasos' => [
                'Entra a la dirección del sistema e ingresa con tu correo y contraseña.',
                'Si te equivocas varias veces seguidas, el acceso se bloquea unos minutos por seguridad: espera a que termine el contador.',
                'A la izquierda está el menú: solo ves los módulos que tu rol puede usar.',
                'Arriba a la derecha tienes las notificaciones y el acceso a tu cuenta.',
            ],
        ],
        [
            'id' => 'asistente-inicio',
            'titulo' => 'Configura tu negocio con el asistente de inicio',
            'categoria' => 'inicio',
            'perfiles' => ['admin'],
            'resumen' => 'Elige tu rubro y el sistema carga una plantilla con categorías y textos de ejemplo.',
            'pasos' => [
                'En el menú, abre Cuenta > Asistente de inicio.',
                'Elige el rubro que más se parece a tu negocio (café, restaurante, tienda, mecánica, salón, etc.).',
                'Revisa los datos que se cargaron y cámbialos por los de tu negocio.',
                'Completa tu logo, horarios y medios de pago para que tu tienda quede lista.',
            ],
        ],
        [
            'id' => 'usuarios-roles',
            'titulo' => 'Crea usuarios para tu equipo',
            'categoria' => 'cuenta',
            'perfiles' => ['admin'],
            'resumen' => 'Da acceso a vendedores, cajeros y repartidores con permisos distintos.',
            'pasos' => [
                'Cada persona debe tener su propio usuario: así sabes quién registró cada venta.',
                'El vendedor ve pedidos, productos, clientes y la tienda.',
                'El cajero ve la caja, los cobros, los comprobantes y los reportes.',
                'El repartidor no entra al panel: usa su enlace privado desde el celular.',
            ],
        ],
        [
            'id' => 'tablero-pedidos',
            'titulo' => 'Atiende pedidos desde el tablero',
            'categoria' => 'ventas',
            'perfiles' => ['admin', 'vendedor', 'cajero'],
            'resumen' => 'Los pedidos se ordenan por estado: nuevo, en preparación, listo, en camino y entregado.',
            'pasos' => [
                'Abre Pedidos. Los pedidos nuevos suenan y aparecen arriba con un aviso.',
                'Arrastra el pedido o usa sus botones para cambiarlo de estado.',
                'Abre un pedido para ver el detalle, los datos del cliente y la dirección de entrega.',
                'Al marcarlo como entregado, la venta pasa a los reportes del día.',
            ],
        ],
        [
            'id' => 'nuevo-pedido',
            'titulo' => 'Registra un pedido a mano',
            'categoria' => 'ventas',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Para pedidos que llegan por teléfono o WhatsApp.',
            'pasos' => [
                'En Pedidos pulsa Nuevo pedido.',
                'Busca al cliente por nombre o teléfono; si no existe, créalo ahí mismo.',
                'Agrega los productos, la forma de entrega y el método de pago.',
                'Guarda: el pedido entra al tablero como nuevo.',
            ],
        ],
        [
            'id' => 'productos',
            'titulo' => 'Agrega y ordena tus productos',
            'categoria' => 'catalogo',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Nombre, precio, foto, categoría y stock de cada producto.',
            'pasos' => [
                'Abre Productos y pulsa Nuevo producto.',
                'Completa nombre, precio y categoría. La foto es opcional pero ayuda a vender.',
                'Si manejas stock, indica la cantidad y un stock mínimo para recibir alertas.',
                'Usa Variantes y presentaciones para tallas, tamaños o sabores.',
            ],
        ],
        [
            'id' => 'importar-productos',
            'titulo' => 'Importa productos desde Excel',
            'categoria' => 'catalogo',
            'perfiles' => ['admin'],
            'resumen' => 'Carga muchos productos de una vez con la plantilla de Excel.',
            'pasos' => [
                'En Productos, abre la opción de importar y descarga la plantilla.',
                'Llena una fila por producto sin cambiar los títulos de las columnas.',
                'Sube el archivo: el sistema te muestra los errores fila por fila antes de guardar.',
            ],
        ],
        [
            'id' => 'clientes',
            'titulo' => 'Conoce a tus clientes',
            'categoria' => 'catalogo',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Historial de compras, etiquetas y datos de contacto de cada cliente.',
            'pasos' => [
                'Abre Clientes para ver la lista con su total comprado y última compra.',
                'Entra a un cliente para ver todos sus pedidos.',
                'Usa etiquetas (frecuente, mayorista, etc.) para agruparlos.',
            ],
        ],
        [
            'id' => 'fidelizacion',
            'titulo' => 'Premia a tus clientes con puntos',
            'categoria' => 'catalogo',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Cada compra suma puntos que el cliente canjea por recompensas.',
            'pasos' => [
                'En Fidelización define cuántos puntos se ganan por cada sol.',
                'Crea recompensas con el número de puntos que cuestan.',
                'Al cobrar, el sistema suma los puntos automáticamente al cliente.',
            ],
        ],
        [
            'id' => 'abrir-cerrar-caja',
            'titulo' => 'Abre y cierra la caja del día',
            'categoria' => 'caja',
            'perfiles' => ['admin', 'cajero'],
            'resumen' => 'Registra el monto inicial y cuadra el dinero al final del turno.',
            'pasos' => [
                'Al empezar el turno, abre Caja del día e ingresa el monto inicial (sencillo para vueltos).',
                'Durante el día, las ventas y los gastos se registran solos en la caja.',
                'Al cerrar, cuenta el efectivo e ingrésalo: el sistema te muestra si sobra o falta.',
                'Anota el motivo de cualquier diferencia antes de confirmar el cierre.',
            ],
        ],
        [
            'id' => 'pagos-yape',
            'titulo' => 'Revisa los pagos por Yape, Plin o transferencia',
            'categoria' => 'caja',
            'perfiles' => ['admin', 'cajero'],
            'resumen' => 'Aprueba las capturas de pago que envían los clientes de la tienda.',
            'pasos' => [
                'Abre Cobros y Pagos > Pagos por revisar.',
                'Compara la captura con el movimiento en tu aplicación del banco.',
                'Si el pago llegó, apruébalo; si no, recházalo con un motivo.',
            ],
        ],
        [
            'id' => 'comprobantes',
            'titulo' => 'Emite boletas y facturas',
            'categoria' => 'caja',
            'perfiles' => ['admin', 'cajero'],
            'resumen' => 'Comprobantes electrónicos enviados a SUNAT desde cada venta.',
            'pasos' => [
                'Configura una sola vez tus datos de SUNAT y el operador en Comprobantes.',
                'Al cobrar, elige boleta o factura e ingresa el DNI o RUC del cliente.',
                'El comprobante se envía y puedes descargarlo o compartirlo por WhatsApp.',
            ],
        ],
        [
            'id' => 'reportes',
            'titulo' => 'Revisa tus reportes de ventas',
            'categoria' => 'caja',
            'perfiles' => ['admin', 'cajero'],
            'resumen' => 'Ventas por día, por canal y por producto, exportables a Excel.',
            'pasos' => [
                'Abre Reportes y elige el rango de fechas.',
                'Compara canales (tienda, WhatsApp, local) y tus productos más vendidos.',
                'Usa el botón Exportar para descargar el reporte en Excel.',
            ],
        ],
        [
            'id' => 'zonas-delivery',
            'titulo' => 'Configura tus zonas de delivery',
            'categoria' => 'reparto',
            'perfiles' => ['admin'],
            'resumen' => 'Dibuja las zonas en el mapa y define el costo de envío de cada una.',
            'pasos' => [
                'Abre Repartos > Zonas y dibuja cada zona sobre el mapa.',
                'Asigna el costo de envío y el pedido mínimo.',
                'La tienda calcula el envío solo según la dirección del cliente.',
            ],
        ],
        [
            'id' => 'asignar-repartidor',
            'titulo' => 'Asigna pedidos a un repartidor',
            'categoria' => 'reparto',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Envía cada pedido listo al repartidor y síguelo en el mapa.',
            'pasos' => [
                'Cuando el pedido esté listo, ábrelo y elige el repartidor.',
                'El repartidor lo recibe en su app con la dirección y el monto a cobrar.',
                'En Repartos ves su ubicación en vivo mientras entrega.',
            ],
        ],
        [
            'id' => 'app-repartidor',
            'titulo' => 'Usa la app del repartidor',
            'categoria' => 'reparto',
            'perfiles' => ['repartidor', 'admin'],
            'resumen' => 'Desde el celular: ver entregas, abrir el mapa y marcar como entregado.',
            'pasos' => [
                'Abre el enlace privado que te envió el negocio. Guárdalo en la pantalla de inicio del celular.',
                'Verás tus entregas pendientes en orden.',
                'Toca una entrega para abrir la ruta en el mapa y llamar al cliente.',
                'Al entregar, márcala como entregada e indica si cobraste.',
                'No compartas tu enlace: es tu acceso personal.',
            ],
        ],
        [
            'id' => 'tienda-online',
            'titulo' => 'Comparte tu tienda online',
            'categoria' => 'presencia',
            'perfiles' => ['admin', 'vendedor'],
            'resumen' => 'Tu catálogo con carrito, QR y pagos, listo para enviar a tus clientes.',
            'pasos' => [
                'Abre Tienda pública para ver el enlace y el código QR de tu tienda.',
                'En Contenido y cupones personaliza textos, banners y descuentos.',
                'Comparte el enlace en WhatsApp, redes sociales o imprime el QR para tu local.',
            ],
        ],
        [
            'id' => 'vitrina',
            'titulo' => 'Personaliza tu vitrina',
            'categoria' => 'presencia',
            'perfiles' => ['admin'],
            'resumen' => 'Tu página de presentación con logo, colores de marca, galería y reseñas.',
            'pasos' => [
                'Abre Mi Vitrina > Diseño y textos.',
                'Sube tu logo, elige tu color de marca y escribe la presentación del negocio.',
                'Agrega fotos en Galería y muestra tus mejores reseñas.',
            ],
        ],
        [
            'id' => 'seguridad',
            'titulo' => 'Cuida la seguridad de tu cuenta',
            'categoria' => 'cuenta',
            'perfiles' => ['admin', 'vendedor', 'cajero'],
            'resumen' => 'Contraseñas, bloqueo de pantalla y bloqueo por intentos fallidos.',
            'pasos' => [
                'Usa una contraseña única de al menos 8 caracteres y no la compartas.',
                'La pantalla se bloquea sola tras un tiempo sin uso: desbloquéala con tu clave.',
                'El administrador define en Seguridad cuántos intentos se permiten y cuánto dura el bloqueo.',
                'Cierra sesión al terminar si usas una computadora compartida.',
            ],
        ],
        [
            'id' => 'plan-pagos',
            'titulo' => 'Tu plan y la renovación',
            'categoria' => 'cuenta',
            'perfiles' => ['admin'],
            'resumen' => 'Qué pasa al terminar la prueba gratis y cómo pagar tu plan.',
            'pasos' => [
                'La prueba gratis dura 14 días con todas las funciones de tu plan.',
                'Al vencer, el panel queda en solo lectura: tus datos no se borran.',
                'Abre Planes y facturación, elige tu plan y paga con Yape, Plin o transferencia.',
                'Cuando el pago se confirma, el panel se activa de nuevo al instante.',
            ],
        ],
    ],
    /*
     * ---------------------------------------------------------------------
     * Centro de Autoayuda interactivo (página /admin/ayuda).
     * El manual en PDF sigue usando 'articulos' de arriba; esto no lo cambia.
     *
     * roles: claves de 'perfiles' + 'superadmin' (solo módulos de la plataforma).
     * destino: igual que el menú: nombre de ruta (admin.pedidos, superadmin.panel)
     *          o slug de módulo (caja -> /admin/m/caja). Si la ruta no existe o el
     *          módulo está oculto (ModulosPrototipo), el módulo no se muestra.
     * grupo: sección del menú (Principal, Control, Presencia, Cuenta, Plataforma).
     * ---------------------------------------------------------------------
     */

    // Accesos rápidos de la cabecera: se muestran los 4 primeros cuyo módulo esté disponible
    'destacadas' => [
        ['titulo' => 'Registrar un pedido', 'texto' => 'Toma pedidos a mano y síguelos hasta la entrega.', 'icono' => 'clipboard', 'modulo' => 'pedidos', 'pantalla' => 1],
        ['titulo' => 'Cobrar en el punto de venta', 'texto' => 'Vende en mostrador y entrega el ticket.', 'icono' => 'cash', 'modulo' => 'pos', 'pantalla' => 0],
        ['titulo' => 'Abrir y cerrar la caja', 'texto' => 'Cuadra el efectivo y registra los gastos del día.', 'icono' => 'card', 'modulo' => 'caja', 'pantalla' => 0],
        ['titulo' => 'Emitir boleta o factura', 'texto' => 'Envía comprobantes electrónicos a SUNAT.', 'icono' => 'layers', 'modulo' => 'comprobantes', 'pantalla' => 0],
        ['titulo' => 'Agregar productos', 'texto' => 'Carga tu catálogo, precios y stock.', 'icono' => 'package', 'modulo' => 'productos', 'pantalla' => 0],
        ['titulo' => 'Configurar el negocio', 'texto' => 'Rubro, datos, logo y módulos en cuatro pasos.', 'icono' => 'pen', 'modulo' => 'asistente', 'pantalla' => 0],
    ],

    'modulos' => [
        // ===================== PRINCIPAL =====================
        [
            'clave' => 'inicio',
            'nombre' => 'Inicio',
            'icono' => 'grid',
            'grupo' => 'Principal',
            'descripcion' => 'Resumen del día: ventas, pedidos, clientes nuevos y alertas de stock.',
            'roles' => ['admin', 'vendedor', 'cajero'],
            'destino' => 'admin.dashboard',
            'pantallas' => [
                [
                    'nombre' => 'Resumen del negocio',
                    'resumen' => 'Es la primera pantalla al entrar. Te muestra de un vistazo cuánto vendiste, cuántos pedidos tienes pendientes, los últimos pedidos y los productos que se están quedando sin stock.',
                    'acciones' => [
                        ['titulo' => 'Hoy, Semana o Mes', 'texto' => 'Elige el periodo y las tarjetas de ventas, pedidos, clientes nuevos y gasto en publicidad se recalculan, comparadas con el periodo anterior.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Revisar los últimos pedidos', 'texto' => 'La tabla muestra los pedidos más recientes con su total y estado. Pulsa «Ver todos» para ir a Pedidos.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Stock bajo — alerta', 'texto' => 'Lista los productos que llegaron a su stock mínimo. Pulsa «Reponer» para abrir el producto y sumar unidades.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Nuevo producto', 'texto' => 'Botón de la cabecera que te lleva a Productos con el formulario de producto nuevo abierto.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Leer la recomendación', 'texto' => 'El recuadro azul resume en una frase qué conviene atender hoy según los datos de tu negocio.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Configura tu negocio en 4 pasos', 'texto' => 'Si aún no terminaste la configuración inicial, aparece este aviso. Pulsa «Empezar» para elegir tu rubro y subir tu logo.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'pedidos',
            'nombre' => 'Pedidos',
            'icono' => 'clipboard',
            'grupo' => 'Principal',
            'descripcion' => 'Recibe, prepara y entrega los pedidos de todos tus canales.',
            'roles' => ['admin', 'vendedor', 'cajero'],
            'destino' => 'admin.pedidos',
            'pantallas' => [
                [
                    'nombre' => 'Tablero de pedidos',
                    'resumen' => 'Aquí ves todos los pedidos ordenados por estado: nuevo, en preparación, listo, en camino y entregado. Los que llegan por la tienda, WhatsApp o el punto de venta aparecen solos y suenan al entrar.',
                    'acciones' => [
                        ['titulo' => 'Mover un pedido de estado', 'texto' => 'Arrastra la tarjeta a la siguiente columna o usa el botón «Pasar a». El cliente ve el avance si sigue su pedido en línea.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Ver el detalle', 'texto' => 'Abre la tarjeta para ver productos, datos del cliente, dirección de entrega y forma de pago.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Filtrar por canal', 'texto' => 'Elige Tienda online, Manual, Punto de venta o Mesas para ver solo esos pedidos.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Marcar como pagado', 'texto' => 'Cuando el cliente paga contra entrega, marca el pedido como pagado para que cuadre la caja.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Cancelar un pedido', 'texto' => 'Usa «Cancelar pedido» si el cliente desiste. El pedido queda registrado como cancelado y no suma a las ventas.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Nuevo pedido',
                    'resumen' => 'Registra a mano los pedidos que te llegan por teléfono, WhatsApp o en persona, para que todo quede en un solo lugar.',
                    'acciones' => [
                        ['titulo' => 'Elegir el cliente', 'texto' => 'Busca por nombre o teléfono. Si es nuevo, escribe sus datos y se guarda en Clientes.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Agregar productos', 'texto' => 'Busca y agrega los productos del pedido con su cantidad. El total se calcula solo.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Indicar la entrega', 'texto' => 'Elige delivery o recojo en tienda. Con delivery, el costo sale de la zona de reparto.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Guardar el pedido', 'texto' => 'El pedido entra al tablero como nuevo y avisa al equipo.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Lista de pedidos',
                    'resumen' => 'Una tabla con el historial de pedidos para buscar uno en particular, revisar pagos o exportar.',
                    'acciones' => [
                        ['titulo' => 'Buscar un pedido', 'texto' => 'Filtra por fecha, estado, canal o escribe el número o el nombre del cliente.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Exportar a Excel', 'texto' => 'Descarga la lista filtrada para revisarla o compartirla.', 'roles' => ['admin', 'vendedor', 'cajero']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'productos',
            'nombre' => 'Productos',
            'icono' => 'package',
            'grupo' => 'Principal',
            'descripcion' => 'Tu catálogo: precios, stock, fotos, categorías y variantes.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'admin.productos',
            'pantallas' => [
                [
                    'nombre' => 'Productos',
                    'resumen' => 'Aquí cargas y mantienes tu catálogo: nombre, precio, stock, fotos y si está publicado. Lo que dejes publicado es lo que se vende en la tienda, el punto de venta y los pedidos.',
                    'acciones' => [
                        ['titulo' => 'Nuevo producto', 'texto' => 'Abre el formulario con las pestañas General, Variantes y Galería. Lo mínimo es nombre y precio; el stock mínimo sirve para que te avisemos cuando se esté acabando.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Filtrar y buscar', 'texto' => 'Usa los filtros Todos, Publicados, Stock bajo, Pausados o Sin foto, elige una categoría o escribe el nombre. Puedes ver la lista en tarjetas o en tabla.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Reponer', 'texto' => 'En los productos con stock bajo o agotado, indica la cantidad que ingresa y pulsa «Sumar al stock».', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Pausar o Publicar', 'texto' => 'Pausa un producto para que deje de venderse sin borrarlo; publícalo de nuevo cuando vuelva a estar disponible.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => '+ Foto', 'texto' => 'Sube la foto de un producto directamente desde la lista, desde tu celular o computadora. En la pestaña Galería puedes subir varias y elegir la principal.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Exportar', 'texto' => 'Descarga tu catálogo en Excel para revisarlo o compartirlo.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Categorías',
                    'resumen' => 'Agrupa tus productos (bebidas, postres, combos) para ordenarlos en la tienda y encontrarlos más rápido.',
                    'acciones' => [
                        ['titulo' => 'Nueva categoría', 'texto' => 'En la pestaña Categorías, el botón de la cabecera cambia a «Nueva categoría». Escribe el nombre y guarda.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Ver los productos de una categoría', 'texto' => 'Pulsa el número de productos de la categoría para ver solo esos productos.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar o eliminar', 'texto' => 'Con el lápiz cambias el nombre o la ocultas; con el tacho la eliminas tras confirmar.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Importar y cambiar precios',
                    'resumen' => 'Herramientas para trabajar con muchos productos a la vez: cargar tu lista desde Excel y subir o bajar precios en bloque, viendo el resultado antes de guardar.',
                    'acciones' => [
                        ['titulo' => 'Importar Excel', 'texto' => 'Descarga la plantilla o usa tu propio Excel con las columnas Nombre y Precio. Te mostramos qué filas están bien antes de guardar; si un producto ya existe por SKU o nombre, se actualiza.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Descargar plantilla', 'texto' => 'Baja un Excel con los títulos correctos para llenarlo y subirlo.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Cambiar precios', 'texto' => 'Elige a quiénes aplicar (Todos, Una categoría o Elegirlos), qué cambio hacer (subir o bajar un porcentaje, sumar, restar o fijar un monto) y cómo redondear. Revisa la vista previa y confirma.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Variantes y presentaciones',
                    'resumen' => 'Aquí defines tamaños, sabores o presentaciones de cada producto, y configuras los productos que se venden por kilo.',
                    'acciones' => [
                        ['titulo' => 'Agregar variante', 'texto' => 'En cada producto escribe la variante (por ejemplo Grande), su precio y su stock. Cada variante lleva su propio stock.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar precio por kilo', 'texto' => 'Indica el precio por kilo, las presentaciones en gramos (250, 500, 1000) y el peso mínimo. Marca si el cliente puede escribir otro peso.', 'roles' => ['admin']],
                        ['titulo' => 'Ajustar total', 'texto' => 'Al despachar un pedido por kilo, escribe el peso real para que el total se corrija con lo que realmente se pesó.', 'roles' => ['admin']],
                        ['titulo' => 'Variantes desde el producto', 'texto' => 'También puedes agregar variantes en la pestaña Variantes del formulario del producto, en la pantalla Productos.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'clientes',
            'nombre' => 'Clientes',
            'icono' => 'users',
            'grupo' => 'Principal',
            'descripcion' => 'Tu cartera de clientes con sus compras, etiquetas y contacto por WhatsApp.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'admin.clientes',
            'pantallas' => [
                [
                    'nombre' => 'Cartera de clientes',
                    'resumen' => 'Aquí está cada persona que te compró o que registraste, con cuántos pedidos hizo y cuánto lleva gastado. Te sirve para saber quiénes son tus mejores clientes y escribirles.',
                    'acciones' => [
                        ['titulo' => 'Nuevo cliente', 'texto' => 'Registra nombre, teléfono o WhatsApp, correo, DNI, cómo llegó, distrito, dirección, cumpleaños y notas. Con la consulta de DNI activa, el botón de búsqueda completa el nombre.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Filtrar la lista', 'texto' => 'Usa Todos, Frecuentes, Inactivos, Nuevos, Cumpleaños del mes o cualquiera de tus etiquetas. También puedes buscar por nombre.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Escribir por WhatsApp', 'texto' => 'Abre un chat de WhatsApp con el cliente. En el mes de su cumpleaños aparece además un botón para saludarlo.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Tarjeta digital de puntos', 'texto' => 'Abre la tarjeta del cliente con sus puntos y su QR, lista para enviársela.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar cliente', 'texto' => 'Cambia sus datos, agrega hasta 6 etiquetas (para filtrar y enviar promociones) o su fecha de cumpleaños.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Exportar', 'texto' => 'Descarga la lista de clientes en Excel.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Clientes frecuentes',
                    'resumen' => 'El ranking de quienes más te compran, por monto o por número de compras. Se abre desde Fidelización con el botón «Ranking de clientes».',
                    'acciones' => [
                        ['titulo' => 'Elegir el ranking', 'texto' => 'Indica cuántos mostrar (Top 10, 20 o 50), si ordenar por total comprado o número de compras, el periodo y el nivel.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Exportar ranking (Excel)', 'texto' => 'Descarga el ranking tal como lo filtraste.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Todos los clientes', 'texto' => 'Descarga la lista completa de clientes.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'fidelizacion',
            'nombre' => 'Fidelización',
            'icono' => 'heart',
            'grupo' => 'Principal',
            'descripcion' => 'Puntos por compra, niveles, recompensas y mensajes para que tus clientes vuelvan.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'fidelizacion',
            'pantallas' => [
                [
                    'nombre' => 'Puntos de clientes',
                    'resumen' => 'Aquí ves cuántos puntos tiene cada cliente y su nivel. Los clientes ganan puntos cuando un pedido se paga o se entrega, o cuando los eliges en el punto de venta.',
                    'acciones' => [
                        ['titulo' => 'Canjear', 'texto' => 'Elige la recompensa que el cliente quiere y pulsa «Confirmar canje». Se descuentan los puntos de su saldo.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Ajustar', 'texto' => 'Suma o resta puntos a mano (usa un número negativo para restar) e indica el motivo. Queda registrado en su historial.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Historial', 'texto' => 'Muestra todos los movimientos de puntos del cliente: ganados, canjeados y ajustes.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Tarjeta QR', 'texto' => 'Abre la tarjeta digital del cliente para enviársela por WhatsApp.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Ranking de clientes', 'texto' => 'Te lleva a la lista de clientes que más compran.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Programa y niveles',
                    'resumen' => 'Defines las reglas del programa: cuántos puntos da cada sol, cuánto vale un punto, hasta qué porcentaje se puede pagar con puntos y cuándo vencen. También los niveles y sus beneficios.',
                    'acciones' => [
                        ['titulo' => 'Configurar programa de puntos', 'texto' => 'Despliega esta sección, marca «Programa activo» y completa puntos por cada S/ 1, valor de 1 punto, tope de canje y meses para que venzan.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar los niveles', 'texto' => 'Para cada nivel indica nombre, desde cuántos puntos ganados aplica, multiplicador de puntos y el beneficio que recibe el cliente.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Guardar programa', 'texto' => 'Aplica los cambios. Si desmarcas «Programa activo», se pausa: no se suman ni se canjean puntos.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Recompensas',
                    'resumen' => 'El catálogo de premios que tus clientes pueden canjear con sus puntos. Sin recompensas creadas no se puede canjear. Solo el administrador crea y edita las recompensas; el vendedor las canjea.',
                    'acciones' => [
                        ['titulo' => 'Nueva recompensa', 'texto' => 'Escribe el nombre (por ejemplo Bebida gratis), los puntos necesarios, un descuento opcional y una descripción.', 'roles' => ['admin']],
                        ['titulo' => 'Activar o desactivar', 'texto' => 'Solo las recompensas activas aparecen al canjear. Desactiva las que ya no ofreces.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Reactivar clientes inactivos',
                    'resumen' => 'Un mensaje por WhatsApp para los clientes que dejaron de comprar. Se envía cada lunes a quienes no compran hace los días que indiques, y a nadie se le escribe dos veces en 30 días.',
                    'acciones' => [
                        ['titulo' => 'Guardar boletín', 'texto' => 'Marca «Enviar automáticamente cada semana», indica los días sin comprar, un cupón opcional y el mensaje. Usa {nombre} y {cupon} para personalizarlo.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Enviar ahora', 'texto' => 'Envía el boletín en el momento a los clientes que están por avisar, sin esperar al lunes.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Medir el resultado', 'texto' => 'Revisa cuántos mensajes se enviaron, cuántos clientes volvieron a comprar y la tasa de regreso.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'membresias',
            'nombre' => 'Membresías',
            'icono' => 'calendar',
            'grupo' => 'Principal',
            'descripcion' => 'Planes que tus clientes pagan cada semana, mes o año.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'admin.membresias',
            'pantallas' => [
                [
                    'nombre' => 'Suscriptores',
                    'resumen' => 'Aquí controlas a los clientes inscritos en un plan: si están al día, qué cobro tienen pendiente y los pagos que reportaron con captura.',
                    'acciones' => [
                        ['titulo' => 'Inscribir cliente', 'texto' => 'Busca al cliente, elige el plan y confirma. Se crea su primer cobro por pagar.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Registrar pago', 'texto' => 'Indica cómo pagó y el número de operación si lo tienes. El cobro queda pagado.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Ver captura y Rechazar', 'texto' => 'Si el cliente subió la captura de su pago, revísala. Si no corresponde, recházala.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Recordar el pago por WhatsApp', 'texto' => 'Abre WhatsApp con un recordatorio del cobro pendiente.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Copiar el enlace del cliente', 'texto' => 'Copia el enlace personal donde el cliente ve su membresía y reporta sus pagos.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Cancelar o Reactivar', 'texto' => 'Cancela la suscripción cuando el cliente se da de baja; puedes reactivarla después.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Planes',
                    'resumen' => 'Los planes que ofreces, por ejemplo Menú semanal o Lavado mensual, con su precio, cada cuánto se cobran y sus beneficios.',
                    'acciones' => [
                        ['titulo' => 'Nuevo plan', 'texto' => 'Escribe nombre, precio, cada cuánto se cobra, una descripción corta y los beneficios, uno por línea.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar', 'texto' => 'Cambia los datos de un plan existente.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Ver página de planes', 'texto' => 'Abre la página pública donde tus clientes ven tus planes y se suscriben.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'servicios',
            'nombre' => 'Servicios',
            'icono' => 'wrench',
            'grupo' => 'Principal',
            'descripcion' => 'Agenda de citas y catálogo de servicios.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'servicios',
            'pantallas' => [
                [
                    'nombre' => 'Agenda de citas',
                    'resumen' => 'Aquí agendas y sigues las citas de tus clientes. Arriba ves los ingresos de hoy, las citas del día, el ticket promedio y el porcentaje de clientes que regresan.',
                    'acciones' => [
                        ['titulo' => 'Nueva cita', 'texto' => 'Elige el servicio, escribe el cliente y su teléfono, la fecha y hora, la duración y el precio. Primero debe haber al menos un servicio en el catálogo, que carga el administrador.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Lista o Semana', 'texto' => 'Cambia entre la lista de citas y el calendario semanal. En la semana, pulsa un espacio libre para agendar en ese horario.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Cambiar el estado', 'texto' => 'Marca cada cita como Pendiente, Confirmada, Completada, No asistió o Cancelada.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Buscar y filtrar', 'texto' => 'Escribe el cliente o el servicio, o elige un estado para ver solo esas citas.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar o eliminar', 'texto' => 'Corrige la fecha, el servicio o el precio de una cita, o elimínala.', 'roles' => ['admin', 'vendedor']],
                    ],
                ],
                [
                    'nombre' => 'Catálogo de servicios',
                    'resumen' => 'La lista de servicios que ofreces, con su precio y duración. Es la base para agendar citas. Solo el administrador crea y edita los servicios.',
                    'acciones' => [
                        ['titulo' => 'Nuevo servicio', 'texto' => 'Escribe el nombre, qué incluye, el precio y la duración en minutos.', 'roles' => ['admin']],
                        ['titulo' => 'Disponible para reservar', 'texto' => 'Desmarca esta opción para dejar de ofrecer un servicio sin borrarlo.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'espera',
            'nombre' => 'Lista de espera',
            'icono' => 'clock',
            'grupo' => 'Principal',
            'descripcion' => 'Avisa a tus clientes cuando se libera un horario.',
            'roles' => ['admin'],
            'destino' => 'admin.espera',
            'pantallas' => [
                [
                    'nombre' => 'Lista de espera',
                    'resumen' => 'Anota a los clientes que quieren una cita en un día lleno. Cuando se cancela una cita, avisamos por WhatsApp al primero en espera con un enlace para tomar el cupo; si no lo toma a tiempo, pasa al siguiente.',
                    'acciones' => [
                        ['titulo' => 'Agregar', 'texto' => 'Escribe nombre, WhatsApp, el día que quiere y el servicio (o Cualquiera).', 'roles' => ['admin']],
                        ['titulo' => 'Guardar y revisar ahora', 'texto' => 'Indica cuántos minutos dura el enlace para tomar el cupo y revisa en el momento si hay cupos libres para avisar.', 'roles' => ['admin']],
                        ['titulo' => 'Seguir los avisos', 'texto' => 'La columna Último aviso muestra si el cliente está por responder, si tomó el cupo o si no respondió a tiempo. Sin WhatsApp conectado, aparece un enlace para enviarlo a mano.', 'roles' => ['admin']],
                        ['titulo' => 'Cambiar el estado', 'texto' => 'Actualiza el estado de cada persona en la lista desde la última columna.', 'roles' => ['admin']],
                        ['titulo' => 'Configurar boletín', 'texto' => 'Te lleva a Fidelización para ajustar el mensaje a clientes inactivos.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        // ===================== CONTROL =====================
        [
            'clave' => 'pos',
            'nombre' => 'Punto de venta',
            'icono' => 'cash',
            'grupo' => 'Control',
            'descripcion' => 'Vende en mostrador, cobra y entrega el ticket o comprobante.',
            'roles' => ['admin', 'vendedor', 'cajero'],
            'destino' => 'admin.pos',
            'pantallas' => [
                [
                    'nombre' => 'Venta en mostrador',
                    'resumen' => 'Aquí atiendes al cliente que está frente a ti: buscas los productos, armas la venta, eliges el comprobante y el método de pago, y cobras. Para vender, la caja del día debe estar abierta.',
                    'acciones' => [
                        ['titulo' => 'Abrir caja', 'texto' => 'Si la caja aún no está abierta, aparece un aviso arriba. Escribe el monto inicial (puede ser 0) y pulsa «Abrir caja» para empezar a vender.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Buscar o escanear productos', 'texto' => 'Escribe el nombre o pasa el lector de código de barras en el buscador (atajo F2). También puedes usar «Cámara» para escanear con el celular o filtrar por categoría.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Ajustar la venta', 'texto' => 'Usa los botones + y − para cambiar cantidades. No puedes pasar el stock disponible. El ícono de tacho vacía toda la venta.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Buscar cliente y canjear puntos', 'texto' => 'Busca al cliente por nombre, celular o DNI para que gane puntos. Si tiene saldo, indica cuántos canjea o pulsa «Usar máximo» para aplicar el descuento.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Elegir el comprobante', 'texto' => 'Elige Nota de venta, Boleta o Factura. La factura pide RUC y razón social; la boleta pide DNI desde S/ 700. Si ves «Modo simulado», la facturación aún no está conectada a SUNAT.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Cobrar', 'texto' => 'Elige Efectivo, Tarjeta, Yape o Plin. En efectivo, escribe lo recibido o usa «Exacto» y los billetes rápidos para ver el vuelto. Pulsa «Cobrar» (atajo F9).', 'roles' => ['admin', 'vendedor', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Venta cobrada',
                    'resumen' => 'Al cobrar se abre una ventana de confirmación con el total, el método, el vuelto, el IGV y el comprobante emitido, si lo hubo.',
                    'acciones' => [
                        ['titulo' => 'Imprimir el ticket', 'texto' => 'Pulsa «Ticket» para abrir el ticket de la venta e imprimirlo o guardarlo.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Ver el comprobante', 'texto' => 'Si emitiste boleta o factura, pulsa «Comprobante» para verlo o imprimirlo.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Nueva venta', 'texto' => 'Pulsa «Nueva venta» para limpiar la pantalla y atender al siguiente cliente.', 'roles' => ['admin', 'vendedor', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Ventas de hoy',
                    'resumen' => 'Debajo de la pantalla de venta está la lista de lo vendido hoy en mostrador, con hora, comprobante, cliente, método de pago, total y estado. Arriba ves las ventas, lo cobrado y el IGV del día.',
                    'acciones' => [
                        ['titulo' => 'Actualizar la lista', 'texto' => 'Pulsa el ícono de actualizar para traer las ventas más recientes.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Reimprimir un ticket', 'texto' => 'Usa el ícono de descarga de la fila para abrir otra vez el ticket de esa venta.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Anular venta', 'texto' => 'Pulsa la X de la fila, escribe el motivo y confirma. El stock de los productos se devuelve. Si la venta tenía boleta o factura, se emite una nota de crédito.', 'roles' => ['admin', 'vendedor', 'cajero']],
                        ['titulo' => 'Ir a Comprobantes', 'texto' => 'El botón «Comprobantes» de la cabecera te lleva a la lista de boletas y facturas emitidas.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'caja',
            'nombre' => 'Caja del día',
            'icono' => 'card',
            'grupo' => 'Control',
            'descripcion' => 'Abre la caja, registra gastos y cuadra el efectivo al cerrar.',
            'roles' => ['admin', 'cajero'],
            'destino' => 'caja',
            'pantallas' => [
                [
                    'nombre' => 'Caja del día',
                    'resumen' => 'Aquí controlas el dinero del día: con cuánto abres, cuánto entra por cada medio de pago, qué gastos salen y cuánto debería quedar al final.',
                    'acciones' => [
                        ['titulo' => 'Abrir caja', 'texto' => 'Al empezar el turno, indica el efectivo inicial con el que abres. Sin caja abierta el punto de venta no deja cobrar, y una vez cerrada ya no se registran más ventas ese día.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Registrar gasto', 'texto' => 'Anota cada salida de dinero (compras, pasajes, pagos menores) con su concepto y monto para que el cierre cuadre.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Revisar los movimientos', 'texto' => 'La tabla muestra ingresos y egresos con hora y método de pago. Filtra por tipo para revisar solo gastos o solo ventas.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Cerrar caja', 'texto' => 'Al terminar, cuenta el efectivo y regístralo. El sistema compara con lo esperado y muestra la diferencia.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ver cierre del día', 'texto' => 'Revisa o imprime el resumen del cierre: ventas por método de pago, gastos y ganancia neta.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Ingresos manuales',
                    'resumen' => 'Registra entradas de dinero que no vienen de una venta, como un aporte de caja o un cobro pendiente. Solo el administrador registra ingresos manuales.',
                    'acciones' => [
                        ['titulo' => 'Agregar ingreso', 'texto' => 'Indica concepto, monto y método de pago. Suma al resultado del día.', 'roles' => ['admin']],
                        ['titulo' => 'Eliminar un ingreso', 'texto' => 'Si te equivocaste, elimínalo desde la lista; el resumen del día se actualiza.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'comprobantes',
            'nombre' => 'Comprobantes',
            'icono' => 'layers',
            'grupo' => 'Control',
            'descripcion' => 'Emite boletas, facturas y notas de crédito electrónicas ante SUNAT.',
            'roles' => ['admin', 'cajero'],
            'destino' => 'admin.comprobantes',
            'pantallas' => [
                [
                    'nombre' => 'Emitir comprobantes',
                    'resumen' => 'Aquí ves las ventas del punto de venta de los últimos 7 días y los pedidos pagados que aún no tienen comprobante, y emites la boleta o factura que falta.',
                    'acciones' => [
                        ['titulo' => 'Emitir', 'texto' => 'Pulsa el botón de la venta o del pedido, elige Boleta o Factura, revisa los datos del cliente y pulsa «Emitir».', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Buscar', 'texto' => 'Si la consulta de RUC y DNI está activa, el botón «Buscar» junto al documento completa el nombre o la razón social, y la dirección en el caso de RUC.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Revisar el documento del cliente', 'texto' => 'La factura pide RUC y razón social. La boleta pide DNI solo desde S/ 700.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Evitar comprobantes duplicados', 'texto' => 'Un pedido o una venta que ya tiene un comprobante aceptado no se puede emitir de nuevo; el sistema te avisa y no lo envía.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Comprobantes emitidos',
                    'resumen' => 'La lista de boletas, facturas y notas de crédito con su estado ante SUNAT. Arriba ves lo emitido y facturado en el mes, las notas de crédito y los que tienen error.',
                    'acciones' => [
                        ['titulo' => 'Filtrar', 'texto' => 'Busca por cliente, DNI o RUC, o por número (por ejemplo B001-25), y filtra por tipo y estado. Pulsa «Limpiar» para ver todo otra vez.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ver / imprimir', 'texto' => 'Usa el ícono del ojo para abrir el comprobante e imprimirlo. Si está disponible, el ícono de descarga baja el XML.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Nota de crédito', 'texto' => 'En un comprobante aceptado, abre «Más acciones», elige el motivo SUNAT, el monto si corresponde y el detalle, y pulsa «Emitir nota de crédito».', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Anular (baja)', 'texto' => 'Desde «Más acciones», escribe el motivo y confirma. Se comunica la baja a SUNAT y no se puede deshacer.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Conexión de facturación',
                    'resumen' => 'El bloque plegable de arriba guarda cómo se conecta tu negocio con SUNAT a través de Nubefact: el ambiente, el token y las series.',
                    'acciones' => [
                        ['titulo' => 'Elegir el ambiente', 'texto' => 'Simulado prueba todo sin token y sin valor tributario. Demo envía a las pruebas de Nubefact. Producción emite comprobantes reales ante SUNAT.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ingresar URL y token', 'texto' => 'Pega la URL de tu API de Nubefact y el token. Si el token ya está guardado, deja el campo vacío para conservarlo.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Definir las series', 'texto' => 'La serie de boleta empieza con B y la de factura con F, siempre con 4 caracteres (por ejemplo B001 y F001).', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Guardar conexión', 'texto' => 'Marca «Emisión activa» para que el punto de venta pueda emitir boletas y facturas, y pulsa «Guardar conexión».', 'roles' => ['admin', 'cajero']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'reportes',
            'nombre' => 'Reportes',
            'icono' => 'chart',
            'grupo' => 'Control',
            'descripcion' => 'Ventas por canal y método de pago, repartos y finanzas del negocio.',
            'roles' => ['admin', 'cajero'],
            'destino' => 'reportes',
            'pantallas' => [
                [
                    'nombre' => 'Ventas',
                    'resumen' => 'Aquí ves cuánto vendiste en el periodo elegido: ventas totales, pedidos, ticket promedio y clientes únicos, el gráfico del mes frente al anterior y el detalle por canal, método de pago y día.',
                    'acciones' => [
                        ['titulo' => 'Elegir el periodo', 'texto' => 'Usa los botones 7 días, 30 días o 90 días de la cabecera.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Revisar canales y métodos', 'texto' => 'Los paneles «Ventas por módulo / canal» y «Ventas por método de pago» muestran de dónde viene tu dinero.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Excel de ventas', 'texto' => 'Descarga el detalle por día y módulo en Excel.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Exportar Excel', 'texto' => 'El botón de la cabecera descarga un libro con las hojas de ventas por canal y de repartidores.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Repartidores',
                    'resumen' => 'La pestaña Repartidores muestra los pedidos entregados, el tiempo promedio de entrega y el rendimiento de cada repartidor en el periodo.',
                    'acciones' => [
                        ['titulo' => 'Comparar tiempos de entrega', 'texto' => 'El gráfico y la tabla muestran cuánto demora en promedio cada repartidor.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Excel de repartidores', 'texto' => 'Descarga la tabla de rendimiento por repartidor.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Agregar repartidor', 'texto' => 'Registra un repartidor con su nombre y teléfono sin salir del reporte.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Finanzas',
                    'resumen' => 'Con el botón «Finanzas» entras a los reportes de rentabilidad mensual, comparativo del mes y tiempos de delivery.',
                    'acciones' => [
                        ['titulo' => 'Rentabilidad mensual', 'texto' => 'Ve ingresos, egresos, utilidad y margen del mes, el gráfico de los últimos 12 meses y los egresos por categoría. Pulsa «Exportar Excel» para descargarlo.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Comparativo del mes', 'texto' => 'Compara lo vendido este mes con el mes anterior y su variación. Suma pedidos pagados y ventas del punto de venta.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Tiempos de delivery', 'texto' => 'Elige las fechas Desde y Hasta y pulsa «Ver» para revisar los tiempos de entrega por repartidor.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Volver a Ventas y repartos', 'texto' => 'El botón «Ventas y repartos» te regresa al reporte principal.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'cobros',
            'nombre' => 'Cobros y Pagos',
            'icono' => 'clock',
            'grupo' => 'Control',
            'descripcion' => 'Controla lo que te deben, confirma pagos con Yape o Plin y paga a proveedores.',
            'roles' => ['admin', 'cajero'],
            'destino' => 'cobros',
            'pantallas' => [
                [
                    'nombre' => 'Pedidos y cobros',
                    'resumen' => 'Aquí ves qué pedidos ya cobraste y cuáles siguen pendientes. Arriba tienes lo cobrado, lo que falta cobrar, lo que debes a proveedores y tu tasa de cobro.',
                    'acciones' => [
                        ['titulo' => 'Revisar por estado', 'texto' => 'Cambia entre las pestañas Por cobrar, Cobrados y Todos. Usa el buscador para encontrar un pedido o cliente.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Recordar pago por WhatsApp', 'texto' => 'En un pedido pendiente, el botón de WhatsApp abre un mensaje listo para recordarle el pago al cliente.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Cobrado', 'texto' => 'Cuando el cliente te paga, pulsa «Cobrado» y el pedido pasa a la lista de cobrados.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Exportar', 'texto' => 'Descarga la lista de cobros en Excel desde la cabecera.', 'roles' => ['admin', 'cajero']],
                    ],
                ],
                [
                    'nombre' => 'Pagos por revisar',
                    'resumen' => 'Cuando un cliente paga con Yape, Plin o transferencia y envía su captura, aparece un aviso en Cobros. Aquí revisas cada captura y confirmas o rechazas el pago.',
                    'acciones' => [
                        ['titulo' => 'Revisar capturas', 'texto' => 'Pulsa el aviso «pagos por revisar» para abrir la lista. Toca la miniatura para ver la captura completa.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Confirmar', 'texto' => 'Si el dinero llegó, pulsa «Confirmar». Si el pago tiene un pedido, el pedido queda marcado como pagado.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Rechazar', 'texto' => 'Si no encuentras el pago en tu cuenta, pulsa «Rechazar».', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Registrar pago', 'texto' => 'Anota un pago recibido a mano: método, monto, código de operación y, si quieres, el número de pedido.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ver carritos', 'texto' => 'Si hay carritos de la tienda sin pagar, un enlace te lleva a ellos para recordarles por WhatsApp.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Lo que debes a proveedores',
                    'resumen' => 'Compras a crédito ya recibidas, con su fecha de vencimiento. Se crean solas al recibir una orden de compra de un proveedor con días de crédito.',
                    'acciones' => [
                        ['titulo' => 'Revisar vencimientos', 'texto' => 'Cada deuda indica si vence hoy, en cuántos días o hace cuántos días venció.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ya pagué', 'texto' => 'Elige cómo pagaste y pulsa «Confirmar pago». Marca «Anotarlo como gasto en la caja de hoy» para que el cierre cuadre.', 'roles' => ['admin', 'cajero']],
                        ['titulo' => 'Ir a Proveedores', 'texto' => 'Abre el módulo de Proveedores para ver las órdenes de compra.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'repartos',
            'nombre' => 'Repartos',
            'icono' => 'truck',
            'grupo' => 'Control',
            'descripcion' => 'Sigue las entregas del día, tu equipo de reparto y las zonas de delivery.',
            'roles' => ['admin', 'repartidor'],
            'destino' => 'repartos',
            'pantallas' => [
                [
                    'nombre' => 'Repartos y mapa',
                    'resumen' => 'Aquí sigues las entregas de hoy: cuántas hay, cuántas se entregaron, cuánto falta cobrar, qué pedidos están en camino y dónde está cada repartidor en el mapa.',
                    'acciones' => [
                        ['titulo' => 'Filtrar las entregas de hoy', 'texto' => 'Usa Todos, Pendientes, En camino o Entregados para ver solo ese grupo.', 'roles' => ['admin']],
                        ['titulo' => 'Seguir los pedidos en camino', 'texto' => 'La tabla muestra hora de salida, cliente, dirección, repartidor, total y si falta cobrar. Usa el buscador por pedido o repartidor.', 'roles' => ['admin']],
                        ['titulo' => 'Ver el mapa', 'texto' => 'El mapa muestra a los repartidores que comparten su ubicación. Pulsa «Actualizar» para refrescarlo.', 'roles' => ['admin']],
                        ['titulo' => 'Agregar zona', 'texto' => 'Escribe el nombre de la zona, el costo de envío y los minutos estimados. El cliente elige su zona en la tienda y se cobra ese costo.', 'roles' => ['admin']],
                        ['titulo' => 'Editar, pausar o eliminar una zona', 'texto' => 'Con «Editar» cambias costo y tiempo; «Pausar» la deja inactiva sin borrarla (vuelve con «Activar») y «Eliminar» la quita.', 'roles' => ['admin']],
                        ['titulo' => 'Ver tablero', 'texto' => 'El botón de la cabecera te lleva al tablero de Pedidos, donde pasas un pedido a «En camino».', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Repartidores',
                    'resumen' => 'Tu equipo de reparto: altas, datos de contacto, vehículo, el enlace a su app y los pedidos que les asignas.',
                    'acciones' => [
                        ['titulo' => 'Nuevo repartidor', 'texto' => 'Registra nombre, teléfono, DNI, tipo de vehículo y placa, y pulsa «Agregar repartidor».', 'roles' => ['admin']],
                        ['titulo' => 'Enviar la app', 'texto' => 'El botón «App» muestra su enlace privado. Usa «Copiar enlace» o «Enviar por WhatsApp». Si perdió el celular o ya no trabaja contigo, usa «Cambiar enlace».', 'roles' => ['admin']],
                        ['titulo' => 'Asignar pedido', 'texto' => 'Elige uno de los pedidos de delivery pendientes, confirmados, en preparación o listos y pulsa «Asignar pedido».', 'roles' => ['admin']],
                        ['titulo' => 'Editar, desactivar o eliminar', 'texto' => 'Actualiza sus datos con «Editar». «Desactivar» lo pausa sin borrarlo: mientras esté inactivo no puedes enviarle la app ni asignarle pedidos. «Eliminar» lo quita de la lista.', 'roles' => ['admin']],
                        ['titulo' => 'Buscar', 'texto' => 'Busca por nombre, teléfono o placa.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'App del repartidor',
                    'resumen' => 'El repartidor no entra al panel: abre en su celular el enlace privado que le envías, sin contraseña. Ahí ve sus pedidos, la ruta del día y marca las entregas.',
                    'acciones' => [
                        ['titulo' => 'Disponible o En pausa', 'texto' => 'Con el botón de estado el repartidor indica si puede recibir pedidos.', 'roles' => ['repartidor']],
                        ['titulo' => 'Activar la ubicación', 'texto' => 'Al pulsar «Activar», comparte su ubicación y aparece en el mapa de Repartos.', 'roles' => ['repartidor']],
                        ['titulo' => 'Ver la ruta del día', 'texto' => 'El mapa muestra las paradas, la distancia y cuánto debe cobrar en efectivo. Cada pedido tiene botones para abrir la ruta, llamar o escribir por WhatsApp al cliente.', 'roles' => ['repartidor']],
                        ['titulo' => 'Salí a entregar', 'texto' => 'Al salir con el pedido, lo pulsa y el pedido pasa a «En camino».', 'roles' => ['repartidor']],
                        ['titulo' => 'Entregado', 'texto' => 'Al entregar, lo pulsa. Si el pedido es en efectivo, indica si cobró («Sí, cobré y lo entregué») o si no pagó.', 'roles' => ['repartidor']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'mesas',
            'nombre' => 'Mesas y QR',
            'icono' => 'grid',
            'grupo' => 'Control',
            'descripcion' => 'Cada mesa tiene su QR para que el cliente pida desde su celular.',
            'roles' => ['admin'],
            'destino' => 'admin.mesas',
            'pantallas' => [
                [
                    'nombre' => 'Mesas',
                    'resumen' => 'Aquí creas las mesas de tu local y obtienes el QR de cada una. El cliente escanea el QR, pide desde su celular y la comanda llega a Cocina. Cada mesa muestra si está libre, ocupada o por cobrar.',
                    'acciones' => [
                        ['titulo' => 'Agregar mesa', 'texto' => 'Escribe el nombre (por ejemplo Mesa 1 o Terraza 3) y la capacidad, y pulsa «Agregar mesa». Su QR se genera solo.', 'roles' => ['admin']],
                        ['titulo' => 'Descargar QR', 'texto' => 'Descarga el QR de una mesa para imprimirlo y colocarlo en ella.', 'roles' => ['admin']],
                        ['titulo' => 'Imprimir todos los QR', 'texto' => 'Abre una hoja con los QR de todas tus mesas, lista para imprimir.', 'roles' => ['admin']],
                        ['titulo' => 'Cobrar y liberar', 'texto' => 'Cuando todas las comandas de la mesa están entregadas, pulsa «Cobrar y liberar». Verás el total cobrado y la mesa vuelve a quedar libre.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'cocina',
            'nombre' => 'Cocina',
            'icono' => 'clock',
            'grupo' => 'Control',
            'descripcion' => 'Comandas de las mesas en curso, para prepararlas en orden.',
            'roles' => ['admin'],
            'destino' => 'admin.cocina',
            'pantallas' => [
                [
                    'nombre' => 'Comandas en curso',
                    'resumen' => 'Aquí llegan las comandas que los clientes piden desde el QR de su mesa, con los productos y las notas. La pantalla se actualiza sola cada 5 segundos.',
                    'acciones' => [
                        ['titulo' => 'Preparar', 'texto' => 'Pulsa «Preparar» en una comanda pendiente para indicar que la cocina ya la está haciendo.', 'roles' => ['admin']],
                        ['titulo' => 'Lista', 'texto' => 'Cuando el plato está listo para servir, pulsa «Lista».', 'roles' => ['admin']],
                        ['titulo' => 'Entregada', 'texto' => 'Al llevarla a la mesa, pulsa «Entregada». Así la mesa se puede cobrar en Mesas y QR.', 'roles' => ['admin']],
                        ['titulo' => 'Cancelar', 'texto' => 'Una comanda pendiente o en preparación se puede cancelar si el cliente desiste.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'produccion',
            'nombre' => 'Producción',
            'icono' => 'settings',
            'grupo' => 'Control',
            'descripcion' => 'Insumos, recetas con costo y lotes que descuentan stock.',
            'roles' => ['admin'],
            'destino' => 'produccion',
            'pantallas' => [
                [
                    'nombre' => 'Lotes',
                    'resumen' => 'Aquí programas y sigues lo que fabricas. Cada lote sale de una receta; al terminarlo descuenta los insumos y suma las unidades al stock del producto vinculado. Arriba ves lotes por terminar, insumos bajo mínimo, lotes por vencer y el costo del mes.',
                    'acciones' => [
                        ['titulo' => 'Nuevo lote', 'texto' => 'Elige la receta, las unidades a producir y la fecha. Opcional: vencimiento, responsable y notas. Pulsa «Programar lote».', 'roles' => ['admin']],
                        ['titulo' => 'Cambiar el estado', 'texto' => 'Pasa el lote de Pendiente a En proceso y a Terminada. Si falta stock de algún insumo, el sistema te avisa y no lo termina.', 'roles' => ['admin']],
                        ['titulo' => 'Trazabilidad', 'texto' => 'En un lote terminado, muestra qué insumos consumió y cuánto.', 'roles' => ['admin']],
                        ['titulo' => 'Eliminar un lote', 'texto' => 'Solo puedes eliminar lotes que no están terminados, porque un lote terminado ya descontó sus insumos.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Recetas',
                    'resumen' => 'Cada receta indica qué insumos lleva y cuántas unidades rinde. El sistema calcula el costo por unidad y lo compara con el precio de venta y tu margen.',
                    'acciones' => [
                        ['titulo' => 'Nueva receta', 'texto' => 'Escribe el nombre, cuántas unidades rinde y agrega sus insumos con «+ Agregar insumo». Puedes vincular el producto que se vende, una foto, los pasos, alérgenos y notas.', 'roles' => ['admin']],
                        ['titulo' => 'Margen objetivo', 'texto' => 'Define el margen objetivo y el mínimo, y pulsa «Guardar». Si una receta queda por debajo del mínimo, verás un aviso y el precio sugerido.', 'roles' => ['admin']],
                        ['titulo' => 'Ficha técnica', 'texto' => 'Abre la ficha de la receta con insumos, costos y pasos, lista para imprimir.', 'roles' => ['admin']],
                        ['titulo' => 'Editar o eliminar', 'texto' => 'Ajusta la receta con «Editar» o elimínala con la X. El costo se recalcula solo cuando cambia el costo de un insumo.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Insumos',
                    'resumen' => 'La materia prima con la que fabricas: su unidad, costo, stock actual y stock mínimo.',
                    'acciones' => [
                        ['titulo' => 'Nuevo insumo', 'texto' => 'Registra nombre, unidad, costo unitario, stock actual, stock mínimo y, si quieres, el proveedor habitual.', 'roles' => ['admin']],
                        ['titulo' => 'Pedir', 'texto' => 'Cuando un insumo llega a su mínimo aparece «Pedir», que abre Proveedores para crear una orden de compra con ese insumo.', 'roles' => ['admin']],
                        ['titulo' => 'Editar o eliminar', 'texto' => 'Actualiza costo o stock con «Editar», o quita el insumo con la X.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'publicidad',
            'nombre' => 'Publicidad',
            'icono' => 'activity',
            'grupo' => 'Control',
            'descripcion' => 'Campañas en redes, lo que gastas en ellas y cuánto te venden.',
            'roles' => ['admin'],
            'destino' => 'publicidad',
            'pantallas' => [
                [
                    'nombre' => 'Resumen',
                    'resumen' => 'Aquí ves si tu publicidad rinde: gasto real, ventas atribuidas, ROAS (cuánto vendes por cada sol invertido), alcance y conversiones, los canales activos y el historial de gastos.',
                    'acciones' => [
                        ['titulo' => 'Revisar los canales activos', 'texto' => 'Compara cómo rinde cada red social en la que tienes campañas.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar el historial de gastos', 'texto' => 'Consulta cada pago registrado con su fecha, canal y campaña.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Campañas',
                    'resumen' => 'La lista de tus campañas con su estado, gasto frente al presupuesto, alcance, clics, conversiones y ROAS.',
                    'acciones' => [
                        ['titulo' => 'Nueva campaña', 'texto' => 'Indica nombre, canal (Facebook, Instagram, TikTok, Google Ads, WhatsApp u otro), objetivo, presupuesto y fechas. Marca «Campaña activa» y pulsa «Guardar campaña».', 'roles' => ['admin']],
                        ['titulo' => 'Gastos', 'texto' => 'Abre la campaña para ver costo por clic, costo por conversión y CTR, y registra cada pago con su fecha y monto en «Registrar gasto».', 'roles' => ['admin']],
                        ['titulo' => 'Editar', 'texto' => 'Actualiza alcance, clics, conversiones y ventas atribuidas con los datos de la red social.', 'roles' => ['admin']],
                        ['titulo' => 'Buscar o eliminar', 'texto' => 'Usa «Buscar campaña» para encontrarla y la X para eliminarla.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'proveedores',
            'nombre' => 'Proveedores',
            'icono' => 'home',
            'grupo' => 'Control',
            'descripcion' => 'Tus proveedores y las órdenes de compra que les haces.',
            'roles' => ['admin'],
            'destino' => 'proveedores',
            'pantallas' => [
                [
                    'nombre' => 'Órdenes de compra',
                    'resumen' => 'Aquí pides mercadería a tus proveedores y registras cuando llega. Al recibir una orden, el stock de los insumos vinculados sube solo; si el proveedor te da crédito, la deuda aparece en Cobros y Pagos.',
                    'acciones' => [
                        ['titulo' => 'Nueva orden', 'texto' => 'Elige el proveedor, la fecha y la entrega esperada, y agrega los productos con «+ Agregar producto». Vincula cada línea a un insumo para que su stock se actualice. Pulsa «Crear orden».', 'roles' => ['admin']],
                        ['titulo' => 'Enviar la orden', 'texto' => 'Con el botón de WhatsApp envías la orden al proveedor, o pulsa «Marcar enviada» si la mandaste por otro medio. «PDF» la abre para guardarla o imprimirla.', 'roles' => ['admin']],
                        ['titulo' => 'Recibir mercadería', 'texto' => 'Cuando llega el pedido, pulsa «Recibir mercadería». El stock de los insumos vinculados se actualiza.', 'roles' => ['admin']],
                        ['titulo' => 'Cancelar o eliminar', 'texto' => 'Puedes cancelar una orden en borrador o enviada. Solo se eliminan las órdenes en borrador o canceladas.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Proveedores',
                    'resumen' => 'La lista de las empresas o personas a las que les compras, con sus datos de contacto y condición de pago.',
                    'acciones' => [
                        ['titulo' => 'Nuevo proveedor', 'texto' => 'Registra nombre, RUC, persona de contacto, teléfono, correo, condición de pago, dirección y notas, y pulsa «Guardar».', 'roles' => ['admin']],
                        ['titulo' => 'Editar o eliminar', 'texto' => 'Actualiza los datos del proveedor o quítalo de la lista.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        // ===================== PRESENCIA =====================
        [
            'clave' => 'vitrina',
            'nombre' => 'Mi Vitrina',
            'icono' => 'globe',
            'grupo' => 'Presencia',
            'descripcion' => 'Tu página web pública: pasos para publicarla, diseño, textos y galería de fotos.',
            'roles' => ['admin'],
            'destino' => 'vitrina',
            'pantallas' => [
                [
                    'nombre' => 'Mi vitrina',
                    'resumen' => 'Aquí ves qué tan lista está tu página pública. El círculo muestra el avance y la lista «Pasos para publicar» te dice qué falta: datos del negocio, logo, productos publicados, fotos de productos y dominio propio.',
                    'acciones' => [
                        ['titulo' => 'Revisar el avance', 'texto' => 'Cada paso marcado como «Listo» suma al porcentaje. Apunta a completar todos para que tu vitrina luzca completa.', 'roles' => ['admin']],
                        ['titulo' => 'Completar', 'texto' => 'En cada paso pendiente, el botón «Completar» te lleva a la pantalla donde se corrige: Personalizar para los datos del negocio y Productos para el catálogo y las fotos. El logo se sube en la pestaña «Diseño y textos» de Mi Vitrina.', 'roles' => ['admin']],
                        ['titulo' => 'Ver tienda', 'texto' => 'El botón de arriba abre la pantalla de tu Tienda pública, con la dirección de tu tienda y la vista previa del catálogo.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Diseño y textos',
                    'resumen' => 'Aquí decides cómo se ve tu página web: plantilla según tu rubro, logo, ícono de la pestaña, colores, tipografía, textos de la portada y los 3 beneficios. A la derecha ves una vista previa en vivo.',
                    'acciones' => [
                        ['titulo' => 'Aplicar plantilla', 'texto' => 'Elige tu rubro, toca una plantilla para verla en la vista previa y pulsa «Aplicar plantilla». Cambia el diseño y los colores; tus textos, fotos y productos se mantienen.', 'roles' => ['admin']],
                        ['titulo' => 'Cambiar logo', 'texto' => 'Sube tu logo en PNG, JPG o WEBP. Con «Quitar» lo retiras. También puedes subir el ícono de la pestaña (favicon).', 'roles' => ['admin']],
                        ['titulo' => 'Editar los textos de la portada', 'texto' => 'Escribe el título, la frase debajo del título, el texto del botón y el pie de página. Los campos con asterisco son obligatorios.', 'roles' => ['admin']],
                        ['titulo' => 'Escribir los beneficios', 'texto' => 'Completa las 3 cajitas que salen debajo de la portada con un título corto y una frase que lo explique.', 'roles' => ['admin']],
                        ['titulo' => 'Ver en escritorio o celular', 'texto' => 'Cambia la vista previa entre «Escritorio» y «Celular». Con «Abrir web» ves tu página real en otra pestaña.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar diseño', 'texto' => 'Nada se publica hasta que pulses «Guardar diseño». Si falta un dato obligatorio, el sistema te lo marca.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Galería',
                    'resumen' => 'Aquí subes fotos de tus trabajos o productos para mostrarlas en tu página web, ordenadas y con filtro por categoría. Arriba ves cuántas fotos llevas del límite de tu plan.',
                    'acciones' => [
                        ['titulo' => 'Subir fotos', 'texto' => 'Arrastra tus fotos al recuadro o haz clic para elegirlas. Acepta JPG, PNG o WEBP de hasta 8 MB cada una y se optimizan solas.', 'roles' => ['admin']],
                        ['titulo' => 'Elegir la categoría', 'texto' => 'Antes de subir, escribe la «Categoría para las nuevas fotos» (por ejemplo, Tortas o Eventos). Así tus clientes pueden filtrarlas.', 'roles' => ['admin']],
                        ['titulo' => 'Cambiar el orden', 'texto' => 'Arrastra una foto sobre otra para cambiar el orden en que aparecen en tu web. El orden se guarda solo.', 'roles' => ['admin']],
                        ['titulo' => 'Editar', 'texto' => 'Cambia el título, la categoría y la descripción de una foto, y pulsa «Guardar».', 'roles' => ['admin']],
                        ['titulo' => 'Ocultar o publicar', 'texto' => 'Con «Ocultar» la foto deja de verse en tu web sin borrarla. Con «Publicar» vuelve a mostrarse.', 'roles' => ['admin']],
                        ['titulo' => 'Ver galería pública', 'texto' => 'Abre la galería tal como la ven tus clientes. Para borrar una foto usa la X de su tarjeta; también se quita de tu web.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'tienda',
            'nombre' => 'Tienda pública',
            'icono' => 'home',
            'grupo' => 'Presencia',
            'descripcion' => 'Tu tienda online: catálogo, contenido, cupones, entregas, pagos por revisar y carritos.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'tienda',
            'pantallas' => [
                [
                    'nombre' => 'Tienda',
                    'resumen' => 'Aquí ves la dirección de tu tienda online, si ya está publicada y una vista previa de los últimos productos tal como los ven tus clientes, con su precio y si están en oferta.',
                    'acciones' => [
                        ['titulo' => 'Ver mi tienda', 'texto' => 'Abre tu tienda online en otra pestaña para revisarla como un cliente. También puedes copiar la dirección que aparece arriba y compartirla.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Revisar la vista previa del catálogo', 'texto' => 'Muestra los últimos productos publicados. Si alguno no tiene foto o precio correcto, corrígelo en Productos.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Crear producto', 'texto' => 'Si aún no tienes productos publicados, este botón te lleva a Productos para crear el primero.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Editar tienda', 'texto' => 'Te lleva a «Contenido y cupones» para cambiar portada, avisos, pagos y más.', 'roles' => ['admin']],
                        ['titulo' => 'Formas de entrega', 'texto' => 'Te lleva a configurar cómo reciben tus clientes los pedidos: delivery, recojo, agencia o en el local.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Contenido y cupones',
                    'resumen' => 'Aquí editas lo que ven tus clientes en la tienda, organizado en pestañas: Portada y banners, Avisos y textos, Destacados, Pagos y redes, Páginas, Cupones y Google (SEO). Solo el administrador entra aquí.',
                    'acciones' => [
                        ['titulo' => 'Portada y banners', 'texto' => 'Escribe el título y subtítulo de la portada y agrega banners al carrusel con «+ Agregar banner»: sube la imagen o pega su enlace.', 'roles' => ['admin']],
                        ['titulo' => 'Avisos y textos', 'texto' => 'Escribe la cinta de avisos (uno por línea, máximo 6), el mensaje de bienvenida, el mensaje después del pedido y el pie de página.', 'roles' => ['admin']],
                        ['titulo' => 'Elegir productos destacados', 'texto' => 'En «Destacados» marca hasta 8 productos para que aparezcan primero en tu tienda. Usa el buscador para encontrarlos rápido.', 'roles' => ['admin']],
                        ['titulo' => 'Configurar cómo te pueden pagar', 'texto' => 'En «Pagos y redes» marca los medios de pago, escribe tus números de Yape y Plin, sube tu QR de Yape y, si quieres cobrar con tarjeta, pega tus credenciales de Mercado Pago. Ahí también van tu WhatsApp y redes sociales.', 'roles' => ['admin']],
                        ['titulo' => 'Crear cupón', 'texto' => 'En «Cupones» define el código, si descuenta un porcentaje o un monto fijo, la compra mínima, el máximo de usos y la fecha en que vence. Luego puedes pausarlo, activarlo o eliminarlo.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar tienda', 'texto' => 'Los cambios de portada, textos, destacados, pagos, páginas y Google se guardan juntos con «Guardar tienda». Los cupones se crean por separado.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Entregas',
                    'resumen' => 'Aquí defines las formas de entrega que el cliente elige al comprar en tu tienda: delivery, recojo en tienda, envío por agencia o en tu local, cada una con su costo y condiciones.',
                    'acciones' => [
                        ['titulo' => 'Agregar forma de entrega', 'texto' => 'Elige el tipo, escribe el nombre que verá el cliente, el costo de envío, el tiempo estimado, el pedido mínimo y desde qué monto el envío es gratis.', 'roles' => ['admin']],
                        ['titulo' => 'Cobrar según la zona', 'texto' => 'En delivery puedes marcar que el costo se calcule según la zona del cliente, usando las zonas que configuraste en Repartos.', 'roles' => ['admin']],
                        ['titulo' => 'Editar', 'texto' => 'Carga los datos de una forma de entrega en el formulario para cambiarlos y pulsa «Guardar cambios».', 'roles' => ['admin']],
                        ['titulo' => 'Ocultar o mostrar', 'texto' => 'Oculta una forma de entrega por un tiempo sin borrarla; vuelve a mostrarla cuando quieras.', 'roles' => ['admin']],
                        ['titulo' => 'Eliminar', 'texto' => 'Borra la forma de entrega. Recuerda dejar al menos una activa para que tus clientes puedan comprar.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Pagos por revisar',
                    'resumen' => 'Aquí confirmas los pagos con Yape, Plin o transferencia que reportan tus clientes. Ves la captura, el método, el pedido, el monto y el código de operación antes de aprobarlo.',
                    'acciones' => [
                        ['titulo' => 'Ver la captura', 'texto' => 'Toca la miniatura para abrir la captura que subió el cliente y compárala con lo que llegó a tu cuenta.', 'roles' => ['admin']],
                        ['titulo' => 'Confirmar', 'texto' => 'Si el dinero llegó, confirma el pago. Si está ligado a un pedido, ese pedido queda marcado como pagado.', 'roles' => ['admin']],
                        ['titulo' => 'Rechazar', 'texto' => 'Si el pago no llegó o la captura no coincide, recházalo. Un pago ya revisado no se puede volver a cambiar.', 'roles' => ['admin']],
                        ['titulo' => 'Registrar pago', 'texto' => 'Anota a mano un pago recibido: método, monto, código de operación y, si quieres, el número de pedido.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Carritos abandonados',
                    'resumen' => 'Aquí ves a los clientes que escribieron su teléfono en tu tienda pero no terminaron el pedido. Arriba tienes cuántos carritos hubo en 30 días, cuántos recordaste, cuántos se recuperaron y cuánto vendiste gracias a eso.',
                    'acciones' => [
                        ['titulo' => 'Filtrar la lista', 'texto' => 'Elige Todos, Pendientes, Recordados o Recuperados para ver solo esos carritos.', 'roles' => ['admin']],
                        ['titulo' => 'Recordar', 'texto' => 'En un carrito pendiente, «Recordar» abre WhatsApp con el mensaje listo para el cliente y lo marca como recordado.', 'roles' => ['admin']],
                        ['titulo' => 'Activar el recordatorio automático', 'texto' => 'Marca «Enviar WhatsApp automático», indica cuántos minutos esperar, un cupón opcional y el mensaje. Puedes usar {nombre}, {total}, {negocio}, {enlace} y {cupon}. Pulsa «Guardar».', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'resenas',
            'nombre' => 'Reseñas',
            'icono' => 'heart',
            'grupo' => 'Presencia',
            'descripcion' => 'Revisa las reseñas de tus clientes antes de publicarlas y conecta tu ficha de Google.',
            'roles' => ['admin'],
            'destino' => 'admin.resenas',
            'pantallas' => [
                [
                    'nombre' => 'Reseñas de clientes',
                    'resumen' => 'Aquí llegan las reseñas que dejan tus clientes. Tú decides cuáles se publican en tu página. Arriba ves el promedio publicado, cuántas reseñas están publicadas y cuántas faltan revisar.',
                    'acciones' => [
                        ['titulo' => 'Filtrar por estado', 'texto' => 'Elige Todas, Pendiente, Publicada u Oculta para revisar solo ese grupo.', 'roles' => ['admin']],
                        ['titulo' => 'Publicar u ocultar una reseña', 'texto' => 'Cambia el estado en la lista desplegable de cada reseña. Se guarda al instante; solo las publicadas salen en tu página.', 'roles' => ['admin']],
                        ['titulo' => 'Compartir tu enlace de reseñas', 'texto' => 'Si aún no tienes reseñas, comparte con tus clientes tu enlace público de reseñas para que te califiquen.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Reseñas de Google',
                    'resumen' => 'Conecta tu ficha de Google para pedir reseñas con un enlace directo y, si agregas la clave de Google, ver aquí tu nota y el total de reseñas.',
                    'acciones' => [
                        ['titulo' => 'Configurar', 'texto' => 'Abre el formulario y pega el ID del lugar en Google (empieza con ChIJ). La clave de Google es opcional y sirve para mostrar tus reseñas. Pulsa «Guardar».', 'roles' => ['admin']],
                        ['titulo' => 'Pedir reseña por WhatsApp', 'texto' => 'Abre WhatsApp con un mensaje de agradecimiento y el enlace para escribir la reseña en Google. Solo elige al cliente y envía.', 'roles' => ['admin']],
                        ['titulo' => 'Ver enlace', 'texto' => 'Abre el enlace directo para escribir una reseña en tu ficha de Google, por si quieres copiarlo y compartirlo por otro medio.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'bot',
            'nombre' => 'Bot WhatsApp',
            'icono' => 'bot',
            'grupo' => 'Presencia',
            'descripcion' => 'Atención automática por WhatsApp: mensajes, menús, respuestas por palabra clave y campañas.',
            'roles' => ['admin'],
            'destino' => 'bot',
            'pantallas' => [
                [
                    'nombre' => 'Bot',
                    'resumen' => 'Aquí configuras lo básico del bot: si está activado, tu número, tu horario y los mensajes de bienvenida y fuera de horario. A la derecha ves cómo le llegaría el mensaje al cliente y las estadísticas del mes.',
                    'acciones' => [
                        ['titulo' => 'Activar o desactivar el bot', 'texto' => 'Usa el interruptor de «Configuración básica». Desactivado, el bot no responde a tus clientes.', 'roles' => ['admin']],
                        ['titulo' => 'Escribir los mensajes', 'texto' => 'Completa el número de WhatsApp, el horario de atención, el mensaje de bienvenida (obligatorio, hasta 500 caracteres) y el mensaje fuera de horario.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar configuración', 'texto' => 'Guarda los cambios. Con «Descartar» vuelves a lo último guardado.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar las estadísticas', 'texto' => 'Mira las conversaciones iniciadas en el mes, los pedidos generados por el bot con su conversión y el porcentaje de mensajes respondidos.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Menús del bot',
                    'resumen' => 'Aquí armas menús numerados: cuando el cliente escribe una palabra (por ejemplo «menu» o «hola»), el bot le responde con opciones 1, 2, 3 y una respuesta para cada una. A la derecha puedes probar cómo se ve.',
                    'acciones' => [
                        ['titulo' => 'Crear un menú', 'texto' => 'Escribe la palabra que abre el menú, el mensaje de bienvenida y al menos 2 opciones con lo que ve el cliente y lo que responde el bot. Pulsa «Guardar menú».', 'roles' => ['admin']],
                        ['titulo' => 'Agregar y ordenar opciones', 'texto' => 'Con «+ Agregar opción» sumas hasta 9 opciones. Usa las flechas para subirlas o bajarlas; el número se pone solo.', 'roles' => ['admin']],
                        ['titulo' => 'Editar un menú', 'texto' => 'Carga un menú guardado en el formulario, cámbialo y pulsa «Guardar cambios». Con «Cancelar edición» vuelves a uno nuevo.', 'roles' => ['admin']],
                        ['titulo' => 'Pausar, activar o eliminar', 'texto' => 'Pausa un menú para que el bot deje de usarlo sin borrarlo, o elimínalo si ya no lo necesitas.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Flujos',
                    'resumen' => 'Aquí conectas el número de WhatsApp de tu negocio y creas respuestas automáticas por palabra clave: si el cliente escribe «precio» u «horario», el bot responde lo que tú definas.',
                    'acciones' => [
                        ['titulo' => 'Guardar número', 'texto' => 'Pega el ID del número y el token de acceso de tu app de Meta, y luego configura en Meta el webhook que se muestra en pantalla. El token no se vuelve a mostrar.', 'roles' => ['admin']],
                        ['titulo' => 'Nuevo flujo', 'texto' => 'Pon un nombre, la palabra o frase, cómo comparar («Contiene la palabra» o «Es exactamente igual»), la prioridad y la respuesta del bot. Pulsa «Guardar flujo».', 'roles' => ['admin']],
                        ['titulo' => 'Enviar prueba', 'texto' => 'En «Probar el bot» escribe como lo haría un cliente y mira qué respondería el bot, sin enviar nada a nadie.', 'roles' => ['admin']],
                        ['titulo' => 'Pausar, editar o eliminar', 'texto' => 'Toca el estado para pausar o activar un flujo, «Editar» para cambiarlo o la X para eliminarlo.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Campañas',
                    'resumen' => 'Aquí envías mensajes de WhatsApp a un grupo de clientes, ahora o en una fecha programada. Arriba ves cuántos destinatarios con teléfono tiene cada segmento.',
                    'acciones' => [
                        ['titulo' => 'Guardar campaña', 'texto' => 'Pon un nombre interno, elige el segmento (todos, frecuentes o inactivos), la plantilla aprobada por Meta o el texto, y la fecha si quieres programarla.', 'roles' => ['admin']],
                        ['titulo' => 'Enviar ahora', 'texto' => 'Envía la campaña en el momento sin esperar la fecha programada.', 'roles' => ['admin']],
                        ['titulo' => 'Cancelar', 'texto' => 'Detén una campaña que aún no se envió. Queda registrada como cancelada.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar el resultado', 'texto' => 'La tabla muestra cada campaña con su segmento, programación, cuántos mensajes se enviaron y su estado.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'prospectar',
            'nombre' => 'Prospectar',
            'icono' => 'search',
            'grupo' => 'Presencia',
            'descripcion' => 'Encuentra negocios que pueden ser tus clientes y haz seguimiento a cada uno.',
            'roles' => ['admin', 'vendedor'],
            'destino' => 'prospectar',
            'pantallas' => [
                [
                    'nombre' => 'Buscar negocios',
                    'resumen' => 'Aquí buscas negocios cercanos por rubro y zona para ofrecerles tus productos o servicios. Arriba ves cuántos prospectos encontraste, cuántos faltan contactar y cuántos están interesados.',
                    'acciones' => [
                        ['titulo' => 'Buscar', 'texto' => 'Escribe el rubro (por ejemplo, Restaurantes o Bodegas), el distrito o zona y el máximo de resultados. Los repetidos (mismo teléfono o correo) no se duplican.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar los prospectos', 'texto' => 'La tabla muestra cada negocio con su rubro, teléfono, de dónde salió y su estado.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Escribir por WhatsApp', 'texto' => 'Toca el teléfono de un prospecto para abrir WhatsApp y escribirle directamente.', 'roles' => ['admin', 'vendedor']],
                        ['titulo' => 'Cambiar el estado', 'texto' => 'Marca cada prospecto como Nuevo, Contactado, Interesado o Descartado para llevar el seguimiento.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Mis prospectos',
                    'resumen' => 'Tu lista de posibles clientes para contactar y convertir. Puedes agregarlos a mano, buscar más con IA y filtrarlos por estado.',
                    'acciones' => [
                        ['titulo' => 'Guardar prospecto', 'texto' => 'Agrega a mano un posible cliente con su nombre o negocio, teléfono, correo, rubro y notas.', 'roles' => ['admin']],
                        ['titulo' => 'Buscar prospectos con IA', 'texto' => 'Indica rubro, zona y cuántos buscar (hasta 50). Los encontrados se suman a tu lista sin duplicar.', 'roles' => ['admin']],
                        ['titulo' => 'Filtrar por estado', 'texto' => 'Elige Todos, Nuevo, Contactado, Interesado o Descartado; cada filtro muestra cuántos hay.', 'roles' => ['admin']],
                        ['titulo' => 'Cambiar el estado', 'texto' => 'Actualiza el estado de cada prospecto desde su fila a medida que avanzas en la conversación.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        // ===================== CUENTA =====================
        [
            'clave' => 'sucursales',
            'nombre' => 'Sucursales',
            'icono' => 'map-pin',
            'grupo' => 'Cuenta',
            'descripcion' => 'Tus locales: dirección, horario y contacto de cada sede, y el stock de cada una.',
            'roles' => ['admin'],
            'destino' => 'sucursales',
            'pantallas' => [
                [
                    'nombre' => 'Mis sucursales',
                    'resumen' => 'Aquí ves tu sede principal y las sucursales que agregaste. Arriba se indica cuántas sucursales usas de las que permite tu plan.',
                    'acciones' => [
                        ['titulo' => 'Nueva sucursal', 'texto' => 'Escribe nombre, dirección, teléfono, correo y horario, y pulsa «Crear sucursal».', 'roles' => ['admin']],
                        ['titulo' => 'Editar', 'texto' => 'Cambia los datos de una sucursal y pulsa «Guardar cambios». Los datos de la sede principal se editan en Personalizar con «Editar datos».', 'roles' => ['admin']],
                        ['titulo' => 'Activar o desactivar', 'texto' => 'Desactiva una sucursal que cerró por un tiempo sin perder sus datos; actívala cuando vuelva a abrir.', 'roles' => ['admin']],
                        ['titulo' => 'Eliminar', 'texto' => 'Borra una sucursal que ya no usarás. El sistema te pide confirmar antes.', 'roles' => ['admin']],
                        ['titulo' => 'Ver planes', 'texto' => 'Si llegaste al límite de sucursales de tu plan, este botón te lleva a Planes y facturación para cambiar de plan.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Inventario por sucursal',
                    'resumen' => 'Aquí ves cuánto hay de cada producto en la sede principal y en cada sucursal, y mueves mercadería entre locales. Abajo quedan los últimos traslados.',
                    'acciones' => [
                        ['titulo' => 'Trasladar mercadería', 'texto' => 'Elige el producto, de qué local sale, a cuál va y la cantidad, y pulsa «Mover». El total no cambia; solo cambia dónde está.', 'roles' => ['admin']],
                        ['titulo' => 'Mover desde la fila', 'texto' => 'El botón «Mover» de cada producto abre el traslado con ese producto ya elegido. «Todo» llena la cantidad con lo que hay en el local de salida.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar los últimos traslados', 'texto' => 'La tabla muestra la fecha, el producto, de dónde salió, a dónde fue, la cantidad y quién lo hizo.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'planes',
            'nombre' => 'Planes y facturación',
            'icono' => 'briefcase',
            'grupo' => 'Cuenta',
            'descripcion' => 'Tu plan de GestionaHub: vencimiento, renovación, cambio de plan e historial de cobros.',
            'roles' => ['admin'],
            'destino' => 'planes',
            'pantallas' => [
                [
                    'nombre' => 'Planes y facturación',
                    'resumen' => 'Aquí ves tu plan actual, cuándo vence, si se renueva solo y con qué método pagas. Debajo están los planes disponibles y el historial de tus cobros.',
                    'acciones' => [
                        ['titulo' => 'Elegir mensual o anual', 'texto' => 'Cambia entre precio mensual y anual para comparar. El pago anual tiene descuento.', 'roles' => ['admin']],
                        ['titulo' => 'Activar o cambiar de plan', 'texto' => 'Pulsa «Activar este plan», «Pagar o renovar» o «Cambiar a este plan» en la tarjeta del plan que quieras. Te lleva a la pantalla de pago.', 'roles' => ['admin']],
                        ['titulo' => 'Apagar renovación automática', 'texto' => 'Si pagas con tarjeta y no quieres que se cobre solo, apágala. Se borran los datos de tu tarjeta y te avisaremos antes del vencimiento.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar el historial de cobros', 'texto' => 'La tabla muestra la fecha, la pasarela, el monto y el estado de cada cobro: pagado, en revisión o fallido.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Pago del plan',
                    'resumen' => 'Al elegir un plan llegas a esta pantalla para pagarlo con tarjeta, Yape, Plin o transferencia. A la derecha ves el resumen con el total, IGV incluido.',
                    'acciones' => [
                        ['titulo' => 'Pagar con tarjeta', 'texto' => 'Paga con Niubiz (Visa, Mastercard, Amex, Diners) y tu plan se activa al instante. Si aún no está disponible, usa Yape, Plin o transferencia.', 'roles' => ['admin']],
                        ['titulo' => 'Pagar con Yape, Plin o transferencia', 'texto' => 'Copia el número o la cuenta, haz el pago y luego escribe el número de operación y sube la captura.', 'roles' => ['admin']],
                        ['titulo' => 'Enviar comprobante', 'texto' => 'Envía tu pago para revisión. Normalmente se confirma en menos de 1 hora hábil y no necesitas pagar de nuevo mientras está en revisión.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'personalizar',
            'nombre' => 'Personalizar',
            'icono' => 'pen',
            'grupo' => 'Cuenta',
            'descripcion' => 'Datos de tu negocio y el aspecto del panel: colores del menú y los botones, y tipografía.',
            'roles' => ['admin'],
            'destino' => 'personalizar',
            'pantallas' => [
                [
                    'nombre' => 'Información del negocio',
                    'resumen' => 'Aquí actualizas el nombre de tu negocio, el teléfono y el RUC. El correo de la cuenta se muestra pero no se puede cambiar desde aquí.',
                    'acciones' => [
                        ['titulo' => 'Actualizar los datos', 'texto' => 'Escribe el nombre del negocio (obligatorio), el teléfono y el RUC de 11 dígitos.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar cambios', 'texto' => 'Guarda los datos y el aspecto del panel juntos. Con «Descartar» vuelves a lo último guardado.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Aspecto del panel',
                    'resumen' => 'Aquí eliges el color del menú lateral, el color de los botones y la tipografía del panel. Los cambios se ven al instante en la vista previa y en todo el panel, y se guardan al pulsar «Guardar cambios».',
                    'acciones' => [
                        ['titulo' => 'Elegir los colores', 'texto' => 'Toca uno de los colores sugeridos o escribe el código del color para el menú lateral y para los botones.', 'roles' => ['admin']],
                        ['titulo' => 'Elegir la tipografía', 'texto' => 'Elige entre Inter, DM Sans, Nunito o Poppins según el estilo que prefieras.', 'roles' => ['admin']],
                        ['titulo' => 'Restaurar colores', 'texto' => 'Vuelve a los colores originales de GestionaHub en un solo clic.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'seguridad',
            'nombre' => 'Seguridad',
            'icono' => 'shield',
            'grupo' => 'Cuenta',
            'descripcion' => 'Intentos de acceso, tiempo de bloqueo, bloqueo por inactividad e historial de ingresos.',
            'roles' => ['admin'],
            'destino' => 'admin.seguridad',
            'pantallas' => [
                [
                    'nombre' => 'Reglas de acceso',
                    'resumen' => 'Aquí decides cuántas veces se puede equivocar alguien de tu equipo con la contraseña, cuánto dura el bloqueo y si la pantalla se bloquea cuando nadie la usa. Arriba ves los ingresos y los intentos fallidos de hoy.',
                    'acciones' => [
                        ['titulo' => 'Intentos permitidos', 'texto' => 'Usa los botones menos y más para fijar cuántos intentos fallidos se permiten antes de bloquear el acceso.', 'roles' => ['admin']],
                        ['titulo' => 'Tiempo de bloqueo', 'texto' => 'Indica cuánto debe esperar la persona bloqueada, en minutos u horas (máximo 24 horas).', 'roles' => ['admin']],
                        ['titulo' => 'Bloqueo de pantalla por inactividad', 'texto' => 'Actívalo y elige los minutos. Si nadie usa el panel, se cubre y pide la contraseña sin cerrar la sesión; avisa 30 segundos antes.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar reglas', 'texto' => 'Revisa el resumen que aparece debajo y guarda. Las reglas aplican a todo tu equipo.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Bloqueados e historial',
                    'resumen' => 'Aquí ves quién está bloqueado en este momento y el historial de los últimos 60 accesos: ingresos, salidas e intentos fallidos de tu equipo.',
                    'acciones' => [
                        ['titulo' => 'Desbloquear', 'texto' => 'Si alguien de tu equipo quedó bloqueado por equivocarse varias veces, desbloquéalo sin esperar a que termine el tiempo.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar el historial de accesos', 'texto' => 'Mira cuándo pasó, qué usuario fue, qué pasó, desde dónde y la IP, para detectar accesos extraños.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'api',
            'nombre' => 'API y conexiones',
            'icono' => 'layers',
            'grupo' => 'Cuenta',
            'descripcion' => 'Conecta tu web, una app u otro sistema con tus pedidos mediante tokens y avisos.',
            'roles' => ['admin'],
            'destino' => 'admin.api',
            'pantallas' => [
                [
                    'nombre' => 'Tokens y aviso',
                    'resumen' => 'Aquí creas las llaves (tokens) que usan otros sistemas para leer y crear pedidos en tu negocio, y configuras un aviso automático cada vez que un pedido cambia de estado.',
                    'acciones' => [
                        ['titulo' => 'Crear token', 'texto' => 'Ponle un nombre que identifique al sistema, por ejemplo «Mi web». Copia el token en ese momento: no se vuelve a mostrar.', 'roles' => ['admin']],
                        ['titulo' => 'Revocar', 'texto' => 'Si un token deja de usarse o se filtra, revócalo. Lo que lo use dejará de funcionar al instante.', 'roles' => ['admin']],
                        ['titulo' => 'Guardar el aviso', 'texto' => 'Escribe la dirección de tu sistema que recibirá los datos del pedido cuando cambie de estado. Es opcional.', 'roles' => ['admin']],
                        ['titulo' => 'Enviar prueba', 'texto' => 'Manda un aviso de prueba a esa dirección para confirmar que tu sistema lo recibe. Con «Ver» y «Copiar» obtienes la clave para comprobar la firma.', 'roles' => ['admin']],
                    ],
                ],
                [
                    'nombre' => 'Ejemplos para tu programador',
                    'resumen' => 'Una guía lista para compartir con quien programe tu web o sistema: cómo conectarse, ver pedidos, ver uno, crear uno, cambiar su estado, cómo llega el aviso y qué significan los errores.',
                    'acciones' => [
                        ['titulo' => 'Compartir la guía', 'texto' => 'Pásale esta pestaña a tu programador. Incluye la dirección base, la cabecera con el token y el límite de 60 llamadas por minuto.', 'roles' => ['admin']],
                        ['titulo' => 'Revisar las reglas de los pedidos', 'texto' => 'Los precios salen de tu catálogo y el stock se descuenta igual que en el panel; al cancelar se devuelve el stock.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'asistente',
            'nombre' => 'Asistente de inicio',
            'icono' => 'grid',
            'grupo' => 'Cuenta',
            'descripcion' => 'Configura tu negocio en cuatro pasos para que el panel quede listo para tu rubro.',
            'roles' => ['admin'],
            'destino' => 'admin.bienvenida',
            'pantallas' => [
                [
                    'nombre' => 'Configura tu negocio',
                    'resumen' => 'Un asistente de cuatro pasos (Rubro, Datos, Logo y colores, Módulos) que prepara tu menú, tus categorías y los textos de tu página según lo que vendes. Puedes volver a usarlo cuando quieras.',
                    'acciones' => [
                        ['titulo' => 'Elegir tu rubro', 'texto' => 'Toca el rubro que mejor describe tu negocio. Con eso se sugieren las categorías, los módulos y los textos.', 'roles' => ['admin']],
                        ['titulo' => 'Completar los datos', 'texto' => 'Escribe el nombre del negocio, WhatsApp o teléfono, dirección y RUC (opcional). Aparecen en tu página, tus comprobantes y tus mensajes.', 'roles' => ['admin']],
                        ['titulo' => 'Subir logo y elegir colores', 'texto' => 'Sube tu logo (PNG, JPG o WEBP, hasta 4 MB) y elige los colores de tu marca. Puedes cambiarlos luego.', 'roles' => ['admin']],
                        ['titulo' => 'Elegir los módulos', 'texto' => 'Ya viene marcado lo recomendado para tu rubro. Lo que no marques se oculta del menú y puedes activarlo después.', 'roles' => ['admin']],
                        ['titulo' => 'Cargar ejemplos de mi rubro', 'texto' => 'Marca esta opción para empezar con categorías y datos de ejemplo de tu rubro, y pulsa «Terminar».', 'roles' => ['admin']],
                        ['titulo' => 'Hacerlo después', 'texto' => 'Si no tienes tiempo ahora, sal del asistente y vuelve desde Asistente de inicio en el menú Cuenta.', 'roles' => ['admin']],
                    ],
                ],
            ],
        ],
        // ===================== PLATAFORMA =====================
        [
            'clave' => 'negocios',
            'nombre' => 'Negocios y planes',
            'icono' => 'grid',
            'grupo' => 'Plataforma',
            'descripcion' => 'Los negocios de la plataforma, sus suscripciones y los planes que se venden.',
            'roles' => ['superadmin'],
            'destino' => 'superadmin.panel',
            'pantallas' => [
                [
                    'nombre' => 'Negocios',
                    'resumen' => 'Aquí ves todos los negocios registrados con su plan, fecha de vencimiento y estado. Arriba tienes el ingreso mensual, los negocios activos y suspendidos, los pedidos de hoy y los pagos por revisar.',
                    'acciones' => [
                        ['titulo' => 'Buscar y filtrar', 'texto' => 'Escribe el nombre del negocio o su correo, o elige un estado para ver solo esos negocios.', 'roles' => ['superadmin']],
                        ['titulo' => 'Extender', 'texto' => 'Agrega días a la suscripción y, si quieres, cambia el plan. Si el negocio estaba suspendido, se vuelve a activar.', 'roles' => ['superadmin']],
                        ['titulo' => 'Suspender o Activar', 'texto' => 'Suspende un negocio para cortar su acceso o actívalo de nuevo.', 'roles' => ['superadmin']],
                        ['titulo' => 'Accesos rápidos', 'texto' => 'Enlaces directos a Pagos de suscripción, Leads de la landing y Editor de la landing.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Planes',
                    'resumen' => 'Los planes de suscripción que pagan los negocios, con su precio mensual y anual, y la distribución de negocios por plan.',
                    'acciones' => [
                        ['titulo' => 'Nuevo plan', 'texto' => 'Escribe nombre, identificador, precio mensual, precio anual (si lo dejas vacío se calcula solo), usuarios y sucursales permitidos.', 'roles' => ['superadmin']],
                        ['titulo' => 'Editar', 'texto' => 'Cambia los datos de un plan o márcalo como oculto para que no se ofrezca.', 'roles' => ['superadmin']],
                        ['titulo' => 'Módulos del plan', 'texto' => 'Marca qué módulos incluye el plan. Por ahora es informativo y todavía no bloquea el acceso.', 'roles' => ['superadmin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'leads',
            'nombre' => 'Leads',
            'icono' => 'users',
            'grupo' => 'Plataforma',
            'descripcion' => 'Personas interesadas en GestionaHub, ordenadas por etapa hasta cerrarlas.',
            'roles' => ['superadmin'],
            'destino' => 'superadmin.leads',
            'pantallas' => [
                [
                    'nombre' => 'Tablero de leads',
                    'resumen' => 'Aquí llegan las personas que dejan sus datos en la landing. Las mueves por las etapas del embudo hasta ganarlas o descartarlas. Arriba ves el total, los que faltan atender, los de los últimos 7 días y los ganados.',
                    'acciones' => [
                        ['titulo' => 'Mover de etapa', 'texto' => 'Arrastra la tarjeta del lead a otra columna o ábrela y elige la etapa.', 'roles' => ['superadmin']],
                        ['titulo' => 'WhatsApp o Correo', 'texto' => 'Abre el lead y escríbele con un mensaje listo. Si estaba como nuevo, pasa solo a contactado al usar WhatsApp.', 'roles' => ['superadmin']],
                        ['titulo' => 'Guardar notas', 'texto' => 'Anota qué conversaron y cuándo volver a llamar. Las notas son internas.', 'roles' => ['superadmin']],
                        ['titulo' => 'Filtrar', 'texto' => 'Busca por nombre, correo o teléfono, y filtra por origen, campaña y fecha.', 'roles' => ['superadmin']],
                        ['titulo' => 'Exportar CSV', 'texto' => 'Descarga los leads con los filtros aplicados.', 'roles' => ['superadmin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'pagos-suscripcion',
            'nombre' => 'Pagos de suscripción',
            'icono' => 'card',
            'grupo' => 'Plataforma',
            'descripcion' => 'Revisa las capturas de Yape, Plin y transferencias y activa los planes.',
            'roles' => ['superadmin'],
            'destino' => 'superadmin.suscripciones',
            'pantallas' => [
                [
                    'nombre' => 'Pagos por revisar',
                    'resumen' => 'Cuando un negocio paga su plan con Yape, Plin o transferencia, su captura llega aquí. Tú confirmas que el dinero entró y el plan se activa.',
                    'acciones' => [
                        ['titulo' => 'Filtrar por estado', 'texto' => 'Elige Por revisar, Aprobados, Rechazados o Todos.', 'roles' => ['superadmin']],
                        ['titulo' => 'Ver captura', 'texto' => 'Pulsa la miniatura para ver la captura en grande y comparar el monto.', 'roles' => ['superadmin']],
                        ['titulo' => 'Aprobar', 'texto' => 'Confirma que recibiste el monto. El plan del negocio se activa al instante.', 'roles' => ['superadmin']],
                        ['titulo' => 'Rechazar', 'texto' => 'Elige un motivo rápido o escribe uno. El negocio recibe el mensaje y puede volver a reportar el pago.', 'roles' => ['superadmin']],
                        ['titulo' => 'Pagos reportados con el sistema anterior', 'texto' => 'Si aparecen pagos antiguos, confírmalos o recházalos desde esa lista.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => '¿Dónde te pagan?',
                    'resumen' => 'Los datos de cobro que ven los negocios al pagar su plan.',
                    'acciones' => [
                        ['titulo' => 'Guardar datos de cobro', 'texto' => 'Completa Yape, Plin, titular, banco, número de cuenta, CCI y, si quieres, el enlace a la imagen de tu QR.', 'roles' => ['superadmin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'editor-landing',
            'nombre' => 'Editor de la landing',
            'icono' => 'pen',
            'grupo' => 'Plataforma',
            'descripcion' => 'Cambia textos, secciones, preguntas, testimonios, logos y blog sin tocar código.',
            'roles' => ['superadmin'],
            'destino' => 'superadmin.landing',
            'pantallas' => [
                [
                    'nombre' => 'Textos y portada',
                    'resumen' => 'Los textos principales de la landing: portada, beneficios, pie de página, cifras, datos de la empresa y el popup de salida. Los cambios se ven al instante en la landing.',
                    'acciones' => [
                        ['titulo' => 'Editar la portada', 'texto' => 'Cambia el título, el subtítulo y el texto del botón principal.', 'roles' => ['superadmin']],
                        ['titulo' => 'Datos de la empresa', 'texto' => 'Completa razón social, WhatsApp de ventas, video de demostración y enlaces a términos y privacidad. El RUC se edita en Configuración general.', 'roles' => ['superadmin']],
                        ['titulo' => 'Popup de salida', 'texto' => 'Define cuántos segundos esperar, el título, el texto y el código de oferta que se guarda en el lead.', 'roles' => ['superadmin']],
                        ['titulo' => 'Guardar textos', 'texto' => 'Aplica todos los cambios de esta pestaña.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Secciones, preguntas, testimonios y logos',
                    'resumen' => 'El orden y el contenido de los bloques de la landing. Cada pestaña se guarda con su propio botón.',
                    'acciones' => [
                        ['titulo' => 'Guardar secciones', 'texto' => 'Arrastra las secciones para cambiar su orden, apaga las que no quieras mostrar y cambia su título si lo deseas.', 'roles' => ['superadmin']],
                        ['titulo' => '+ Agregar pregunta', 'texto' => 'Suma preguntas frecuentes con su respuesta y pulsa «Guardar preguntas».', 'roles' => ['superadmin']],
                        ['titulo' => '+ Agregar testimonio', 'texto' => 'Escribe nombre, negocio, texto, foto y estrellas, y pulsa «Guardar testimonios».', 'roles' => ['superadmin']],
                        ['titulo' => '+ Agregar logo', 'texto' => 'Agrega logos de negocios que usan GestionaHub; si no pones imagen se muestra el nombre. Pulsa «Guardar logos».', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Blog',
                    'resumen' => 'Los artículos del blog de la landing. Escribes con formato, guardas como borrador, programas o publicas, todo desde aquí.',
                    'acciones' => [
                        ['titulo' => 'Configuración de la sección', 'texto' => 'Cambia el título de la sección del blog y cuántos artículos mostrar en la landing.', 'roles' => ['superadmin']],
                        ['titulo' => 'Nuevo artículo', 'texto' => 'Escribe título y contenido, y completa resumen, etiqueta, autor, dirección (slug) y portada.', 'roles' => ['superadmin']],
                        ['titulo' => 'Vista previa', 'texto' => 'Mira cómo se verá el artículo antes de publicarlo.', 'roles' => ['superadmin']],
                        ['titulo' => 'Guardar borrador, Programar o Publicar', 'texto' => 'Guarda sin publicar, elige una fecha para que se publique solo o publícalo de inmediato.', 'roles' => ['superadmin']],
                        ['titulo' => 'Ver, Editar o eliminar', 'texto' => 'Desde la lista abre el artículo publicado, edítalo o elimínalo.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'SEO y analítica',
                    'resumen' => 'Cómo aparece la landing en Google y la conexión con Google Tag Manager para medir visitas y registros.',
                    'acciones' => [
                        ['titulo' => 'Generar SEO con IA', 'texto' => 'Crea el título y la descripción para buscadores a partir del título y subtítulo de la portada. Debajo ves el resultado actual.', 'roles' => ['superadmin']],
                        ['titulo' => 'Guardar analítica', 'texto' => 'Pega el ID de Google Tag Manager (GTM-XXXXXX). Los eventos de registro, leads, planes y blog llegan a GTM.', 'roles' => ['superadmin']],
                    ],
                ],
            ],
        ],
        [
            'clave' => 'configuracion-general',
            'nombre' => 'Configuración general',
            'icono' => 'settings',
            'grupo' => 'Plataforma',
            'descripcion' => 'Ajustes de toda la plataforma: marca, portal, planes, módulos e integraciones.',
            'roles' => ['superadmin'],
            'destino' => 'superadmin.configuracion',
            'pantallas' => [
                [
                    'nombre' => 'Negocio',
                    'resumen' => 'Datos de la empresa que opera la plataforma: razón social, RUC, contacto y logo. Aparecen en la landing, los correos y el manual en PDF.',
                    'acciones' => [
                        ['titulo' => 'Completar los datos de la empresa', 'texto' => 'Escribe razón social, RUC, dirección, correo y teléfono. Con la consulta de RUC activa, «Buscar» completa la razón social y la dirección.', 'roles' => ['superadmin']],
                        ['titulo' => 'Subir el logo', 'texto' => 'Se usa en el panel, el inicio de sesión y la portada del manual.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Portada y Login',
                    'resumen' => 'Textos e imagen de la pantalla de inicio de sesión.',
                    'acciones' => [
                        ['titulo' => 'Cambiar los textos de bienvenida', 'texto' => 'Edita el título y el mensaje que ven los usuarios al entrar.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Apariencia',
                    'resumen' => 'Logo y detalles visuales del panel. Los colores de la marca son fijos.',
                    'acciones' => [
                        ['titulo' => 'Actualizar el logo del panel', 'texto' => 'Sube una imagen clara, de preferencia horizontal y con fondo transparente.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Portal público',
                    'resumen' => 'Lo que ve el público: términos, privacidad, registro abierto o cerrado y Libro de Reclamaciones.',
                    'acciones' => [
                        ['titulo' => 'Abrir o cerrar el registro', 'texto' => 'Si lo cierras, nadie puede crear cuentas nuevas y se muestra tu mensaje.', 'roles' => ['superadmin']],
                        ['titulo' => 'Atender reclamos', 'texto' => 'Revisa los reclamos y quejas recibidos y cambia su estado hasta responderlos.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Leads',
                    'resumen' => 'Etapas del tablero de leads y el aviso por correo cuando llega uno nuevo.',
                    'acciones' => [
                        ['titulo' => 'Definir las etapas', 'texto' => 'Nombra y ordena las columnas del tablero de leads.', 'roles' => ['superadmin']],
                        ['titulo' => 'Activar el aviso por correo', 'texto' => 'Recibe un correo cada vez que alguien deja sus datos en la landing.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Planes y Suscripciones',
                    'resumen' => 'Días de prueba gratis, avisos de vencimiento, días de gracia y descuento anual.',
                    'acciones' => [
                        ['titulo' => 'Ajustar la prueba gratis', 'texto' => 'Indica cuántos días dura la prueba de los negocios nuevos.', 'roles' => ['superadmin']],
                        ['titulo' => 'Configurar avisos y gracia', 'texto' => 'Elige con cuántos días de anticipación se avisa el vencimiento y cuántos días de gracia hay.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Módulos',
                    'resumen' => 'Qué módulos ve en su menú cada negocio y el catálogo de módulos por tipo de negocio.',
                    'acciones' => [
                        ['titulo' => 'Elegir los módulos de un negocio', 'texto' => 'Elige el negocio, marca o desmarca sus módulos opcionales y pulsa «Guardar módulos». Ocultar un módulo solo lo quita del menú; no depende del plan.', 'roles' => ['superadmin']],
                        ['titulo' => 'Revisar el catálogo de módulos', 'texto' => 'La tabla «Catálogo de módulos» muestra si cada módulo es para Tipo A, Tipo B o ambos, y si es «Siempre visible» u «Opcional».', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Consultas externas',
                    'resumen' => 'Conexión con un proveedor de consulta de RUC y DNI para autocompletar datos en los formularios.',
                    'acciones' => [
                        ['titulo' => 'Conectar el proveedor', 'texto' => 'Elige el proveedor, pega el token y activa la consulta. El token se guarda cifrado y no se vuelve a mostrar.', 'roles' => ['superadmin']],
                        ['titulo' => 'Probar consulta', 'texto' => 'Escribe un RUC o DNI y pulsa «Probar consulta» para confirmar que el proveedor responde.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Comprobantes',
                    'resumen' => 'Valores iniciales de facturación para negocios nuevos y una vista general del estado de facturación de cada negocio.',
                    'acciones' => [
                        ['titulo' => 'Definir valores por defecto', 'texto' => 'Elige el ambiente y las series de factura y boleta con que nace cada negocio nuevo.', 'roles' => ['superadmin']],
                        ['titulo' => 'Revisar la facturación de los negocios', 'texto' => 'La tabla muestra quién está en producción, quién falta configurar y los comprobantes del mes.', 'roles' => ['superadmin']],
                    ],
                ],
                [
                    'nombre' => 'Respaldos',
                    'resumen' => 'Copias de seguridad de la base de datos para descargar o restaurar.',
                    'acciones' => [
                        ['titulo' => 'Crear un respaldo', 'texto' => 'Genera una copia en el momento, por ejemplo antes de un cambio grande.', 'roles' => ['superadmin']],
                        ['titulo' => 'Descargar o restaurar', 'texto' => 'Descarga la copia para guardarla fuera del servidor o restáurala si algo salió mal.', 'roles' => ['superadmin']],
                    ],
                ],
            ],
        ],
    ],

    // Preguntas frecuentes (acordeón al final de la página)
    'faq' => [
        ['pregunta' => '¿Por qué no veo un módulo en el menú?', 'respuesta' => 'Cada rol ve solo los módulos que usa en su trabajo. Además, el administrador puede ocultar los módulos que el negocio no usa desde el Asistente de inicio. Si necesitas uno, pídeselo al administrador de tu negocio.', 'roles' => ['admin', 'vendedor', 'cajero']],
        ['pregunta' => '¿Qué pasa cuando termina la prueba gratis?', 'respuesta' => 'El panel queda en solo lectura: puedes ver tus datos, pero no crear, editar ni borrar. Tus datos no se borran. Elige y paga tu plan desde Planes; cuando el pago queda confirmado, todo vuelve a funcionar.', 'roles' => ['admin']],
        ['pregunta' => '¿Y si no se pudo cobrar mi plan?', 'respuesta' => 'Tienes unos días de gracia para actualizar el pago. Si pasan sin pago, el panel queda en solo lectura hasta que pagues desde Planes. No se pierde ningún dato.', 'roles' => ['admin']],
        ['pregunta' => 'Mi usuario se bloqueó por intentos fallidos', 'respuesta' => 'Tras varios intentos fallidos el acceso se bloquea un tiempo por seguridad. Espera a que termine o pide al administrador que te desbloquee desde Seguridad, en la lista «Bloqueados ahora», con el botón «Desbloquear».', 'roles' => ['admin', 'vendedor', 'cajero']],
        ['pregunta' => '¿Por qué se cubrió la pantalla y me pide la contraseña?', 'respuesta' => 'Es el bloqueo por inactividad: tras unos minutos sin uso el panel se cubre para que nadie más lo vea. Tu sesión sigue abierta; escribe tu contraseña para continuar. El administrador elige los minutos en Seguridad.', 'roles' => ['admin', 'vendedor', 'cajero']],
        ['pregunta' => '¿Qué pasa con el stock cuando registro un pedido?', 'respuesta' => 'El stock se descuenta al registrar el pedido y no deja vender más de lo que hay. Si cancelas el pedido, el stock vuelve al inventario. Un pedido ya entregado no se puede cancelar.', 'roles' => ['admin', 'vendedor', 'cajero']],
        ['pregunta' => '¿Cómo sé qué productos debo reponer?', 'respuesta' => 'Cuando un producto llega a su stock mínimo aparece en la alerta «Stock bajo» de Inicio. Desde ahí pulsa «Reponer» para abrir el producto y sumar unidades.', 'roles' => ['admin', 'vendedor']],
        ['pregunta' => '¿Cómo confirmo un pago por Yape, Plin o transferencia?', 'respuesta' => 'Cuando el cliente envía su captura, aparece un aviso en Cobros. Abre «Pagos por revisar», mira la captura y pulsa «Confirmar» si el dinero llegó a tu cuenta, o «Rechazar» si no lo encuentras. Al confirmar, el pedido queda pagado.', 'roles' => ['admin', 'cajero']],
        ['pregunta' => '¿Cómo cuadro la caja al final del día?', 'respuesta' => 'En Caja del día pulsa «Cerrar caja», cuenta el efectivo y regístralo. El sistema lo compara con lo que debería haber y muestra la diferencia.', 'roles' => ['admin', 'cajero']],
        ['pregunta' => '¿Cómo entra el repartidor a ver sus pedidos?', 'respuesta' => 'El repartidor no entra al panel ni necesita contraseña. En Repartos, pestaña Repartidores, pulsa «App» y envíale su enlace privado por WhatsApp. Si pierde el celular, usa «Cambiar enlace».', 'roles' => ['admin']],
        ['pregunta' => '¿Puedo tener este manual en PDF?', 'respuesta' => 'Sí. Pulsa «Descargar manual PDF completo» en la parte de arriba de esta página para guardarlo o imprimirlo.', 'roles' => ['admin', 'vendedor', 'cajero']],
    ],
];
