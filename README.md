# GestionaHub

Plataforma SaaS multinegocio para negocios pequeños del Perú: restaurantes, pollerías, bodegas, tiendas, salones y gimnasios. Cada negocio maneja desde un solo panel sus ventas, caja, inventario, tienda online, delivery, clientes y WhatsApp, y solo ve sus propios datos.

**Demo en línea:** https://gestionahub.intelectalab.com

## Contenido

1. [Tecnología](#tecnología)
2. [Estructura del proyecto](#estructura-del-proyecto)
3. [Módulos](#módulos)
4. [Prueba gratis de 14 días y planes](#prueba-gratis-de-14-días-y-planes)
5. [Instalación local con Docker](#instalación-local-con-docker)
6. [Pruebas automáticas](#pruebas-automáticas)
7. [Publicación en el servidor](#publicación-en-el-servidor)
8. [Documentación adicional](#documentación-adicional)

## Tecnología

| Parte | Herramienta |
|---|---|
| Backend | PHP 8.3 · Laravel 12 · Spatie Laravel Permission (roles) · Sanctum (API) · Socialite (Google) |
| Base de datos | MySQL 8.4 |
| Frontend | Blade · Tailwind CSS 4 · Vite 7 · Alpine.js 3 · Chart.js 4 |
| Prospección | Python 3.12 · FastAPI (servicio aparte) |
| Infraestructura | Docker y Docker Compose · Apache en el contenedor · Nginx y Let's Encrypt en el servidor |
| Pruebas | PHPUnit |

## Estructura del proyecto

```
gestionahub/
├── app/                  Lógica de la aplicación
│   ├── Http/Controllers/ Controladores (panel, superadmin, páginas públicas, API)
│   ├── Models/           Modelos de Eloquent (62)
│   ├── Services/         Servicios: reportes, exportación a Excel y prospección
│   └── Support/          Reglas de cada módulo: caja, pagos, bot, prueba gratis, etc.
├── database/
│   ├── migrations/       Tablas (solo agregan, nunca borran)
│   └── seeders/          Datos iniciales: planes, roles y negocio de ejemplo
├── resources/views/      Vistas Blade
│   ├── admin/            Panel del negocio
│   ├── superadmin/       Panel de la plataforma
│   ├── publico/          Landing, registro, tienda y web del negocio
│   └── layouts/          Plantillas comunes
├── routes/               Rutas web y API
├── tests/Feature/        Pruebas automáticas
├── prospeccion/          Servicio de prospección en Python
├── docker/               Configuración del contenedor (Apache, PHP, arranque)
├── deploy/               Guía y archivos para publicar en el servidor
├── docs/                 Documentación del proyecto
├── Dockerfile
└── docker-compose.yml
```

## Módulos

| Menú | Módulos |
|---|---|
| Principal | Inicio, Pedidos (tablero), Productos y variantes, Clientes, Fidelización (puntos y canje) y Servicios (agenda) |
| Control | Caja del día (apertura y cierre), Reportes, Cobros y Pagos, Repartos y app del repartidor, Producción (recetas y lotes), Publicidad y Proveedores |
| Presencia | Mi Vitrina (plantillas y galería), Tienda pública (carrito, pagos y entregas), Bot WhatsApp (bot y campañas) y Prospectar |
| Cuenta | Sucursales e inventario por sucursal, Planes y facturación, Personalizar, Seguridad y Asistente de inicio |
| Plataforma (superadmin) | Negocios y planes, Leads, Pagos de suscripción y Editor de la landing |

El menú es el mismo del prototipo (GestionaHub_Panel_v3). Seguridad y Asistente de inicio se mantienen por pedido del profesor.

Páginas públicas: landing (`/landing`), registro con 14 días de prueba (`/registro`), web del negocio (`/web/{negocio}`), tienda online (`/tienda/{negocio}`) y app del repartidor.

### Módulos ocultos por pedido del profesor

Estos módulos no están en el prototipo, así que no aparecen en el menú y sus páginas responden 404. El código, las tablas y las pruebas siguen en el proyecto; no se borró nada.

| Módulo | Tareas |
|---|---|
| Punto de venta | GEST-36, GEST-37 |
| Comprobantes SUNAT (Nubefact) | GEST-38, GEST-39, GEST-64 |
| Mesas con QR y Cocina | GEST-46, GEST-47 |
| Reseñas y Google Reviews | GEST-55, GEST-56 |
| Membresías | GEST-57 |
| Lista de espera | GEST-86 |
| API y conexiones (página del panel) | GEST-62 |

Para volver a mostrarlos, agrega `MODULOS_EXTRA=true` al `.env` y ejecuta `php artisan optimize:clear`.

## Prueba gratis de 14 días y planes

1. El cliente se registra en `/registro` sin tarjeta y elige su rubro y el plan que quiere después.
2. Entra a su panel con un aviso de los días que le quedan y un asistente de 4 pasos. El menú y las categorías de ejemplo dependen del rubro.
3. Para seguir, elige un plan, paga por Yape y sube la captura del pago.
4. El superadmin recibe un aviso al momento, revisa el pago en Suscripciones y lo aprueba o lo rechaza.
5. Si no paga, al vencer tiene 3 días de gracia y después el panel queda en solo lectura. No se borra nada.

Los planes se administran desde el panel del superadmin y se muestran solos en la landing.

## Instalación local con Docker

Desde la carpeta del proyecto (Windows, PowerShell):

```
Copy-Item .env.example .env                        # solo la primera vez
docker compose up -d --build
docker compose exec app php artisan key:generate   # solo la primera vez
docker compose exec app php artisan db:seed --force # solo la primera vez
```

Abre http://localhost:8000. Las migraciones corren solas al arrancar el contenedor.

Usuarios de prueba (solo para la instalación local):

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador y superadmin | `admin@gestionahub.pe` | `Admin2026!` |
| Vendedor | `vendedor@gestionahub.pe` | `Vendedor2026!` |
| Cajero | `cajero@gestionahub.pe` | `Cajero2026!` |
| Repartidor | `repartidor@gestionahub.pe` | `Repartidor2026!` |

**Nunca uses `docker compose down -v`:** borra la base de datos.

Sin claves de servicios externos (Mercado Pago, Niubiz, WhatsApp, Google), el sistema funciona en modo de prueba. La lista de claves está en `.env.example`.

## Pruebas automáticas

```
php artisan test
```

Hay 251 pruebas que revisan, entre otras cosas, que un negocio no vea los datos de otro, el recorrido completo de un cliente nuevo (registro, prueba, pago y aprobación) y que el stock se descuente y se devuelva bien.

## Publicación en el servidor

El sistema está publicado en https://gestionahub.intelectalab.com, en un servidor Linux compartido de Intelecta Lab. Así se hizo:

1. **Dominio:** el subdominio `gestionahub.intelectalab.com` apunta por DNS a la IP del servidor.
2. **Acceso por SSH con llaves:** se generó un par de llaves en la PC del desarrollador. La privada nunca sale de esa PC; la pública la autorizó el administrador del servidor. Así se entra sin contraseña y de forma segura.
3. **Código:** se clonó este repositorio en `/var/www/gestionahub`.
4. **Configuración:** se creó el `.env` de producción con contraseñas aleatorias para la base de datos y una `APP_KEY` propia. El `.env` no se sube a GitHub.
5. **Docker:** se construyeron las imágenes y se levantaron 5 contenedores con nombre de proyecto propio (`-p gestionahub`): app, MySQL, cola de tareas, tareas programadas y prospección. Sus puertos solo escuchan dentro del servidor, así que no chocan con los otros proyectos ni quedan abiertos a internet.
6. **Base de datos:** las migraciones corren solas al arrancar, y los datos iniciales (planes y roles) se cargaron una sola vez.
7. **Nginx:** el Nginx del servidor recibe las visitas a `gestionahub.intelectalab.com` y las pasa al contenedor de la app.
8. **HTTPS:** con Certbot se instaló el certificado gratuito de Let's Encrypt, que se renueva solo. Las visitas por `http://` pasan a `https://`.

Para actualizar después de subir cambios a GitHub:

```
cd /var/www/gestionahub
git pull
docker compose -p gestionahub up -d --build
```

La guía completa, con todos los comandos, está en [`deploy/DOCKER-VPS.md`](deploy/DOCKER-VPS.md).

## Documentación adicional

- [`docs/TAREAS.md`](docs/TAREAS.md): las 119 tareas del tablero y dónde está cada una en el sistema.
- [`deploy/DOCKER-VPS.md`](deploy/DOCKER-VPS.md): instalación en el servidor con Docker.
- [`deploy/README.md`](deploy/README.md): instalación sin Docker (PHP-FPM).
