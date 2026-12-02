# Despliegue en VPS (Ubuntu 24.04 + Nginx + PHP-FPM)

> ¿El VPS es compartido y los proyectos corren en Docker detrás de un Nginx común? Sigue [DOCKER-VPS.md](DOCKER-VPS.md) en vez de esta guía.

Los ejemplos instalan en `/var/www/gestionahub` con PHP 8.3. Si usas otra ruta o versión, cámbiala también en los archivos de esta carpeta.

| Archivo | Destino en el servidor |
|---|---|
| `nginx/gestionahub.conf` | `/etc/nginx/sites-available/gestionahub` |
| `php/99-gestionahub.ini` | `/etc/php/8.3/fpm/conf.d/99-gestionahub.ini` |
| `supervisor/gestionahub.conf` | `/etc/supervisor/conf.d/gestionahub.conf` |
| `cron/gestionahub` | `/etc/cron.d/gestionahub` |
| `.env.production.example` | `/var/www/gestionahub/.env` (completar) |

## 1. Paquetes

```bash
sudo apt update
sudo apt install -y nginx mysql-server supervisor unzip git curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-intl php8.3-bcmath php8.3-gd php8.3-exif \
  python3-venv certbot python3-certbot-nginx
# Composer: https://getcomposer.org/download/
# Node 22 (solo para compilar los assets): https://github.com/nodesource/distributions
```

## 2. Base de datos

```bash
sudo mysql
CREATE DATABASE gestionahub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'gestionahub'@'localhost' IDENTIFIED BY 'CONTRASENA_FUERTE';
GRANT ALL PRIVILEGES ON gestionahub.* TO 'gestionahub'@'localhost';
FLUSH PRIVILEGES;
```

MySQL queda solo en `127.0.0.1`; no abras el puerto 3306 en el firewall.

## 3. Código

```bash
sudo mkdir -p /var/www/gestionahub && sudo chown $USER:www-data /var/www/gestionahub
git clone <repo> /var/www/gestionahub
cd /var/www/gestionahub
cp deploy/.env.production.example .env      # completar
composer install --no-dev --optimize-autoloader
php artisan key:generate                    # solo la primera vez
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
php artisan optimize                        # config, rutas, eventos y vistas en caché
```

### Datos iniciales (seed): una sola vez

El seed se ejecuta **solo una vez, en la instalación inicial**, con la base recién migrada y antes de abrir el sistema al público:

```bash
php artisan db:seed      # en producción pide confirmación: responde "yes"
```

- Crea los planes, los roles, el negocio demo y los usuarios de ejemplo con las claves del README principal (`Admin2026!`, etc.). **Cambia esas contraseñas de inmediato.**
- **No lo vuelvas a ejecutar** (ni en las actualizaciones ni en scripts automáticos): devuelve los planes a sus precios originales y vuelve a mostrar los planes que el superadmin ocultó.
- Los planes se administran después desde el panel del superadmin.

## 4. Prospección (opcional)

```bash
cd /var/www/gestionahub/prospeccion
sudo -u www-data python3 -m venv .venv
sudo -u www-data .venv/bin/pip install -r requirements.txt
```

Pon el mismo token en `PROSPECCION_IA_TOKEN` (.env) y en `PROSPECCION_TOKEN` (supervisor).

## 5. Servicios

```bash
sudo cp deploy/php/99-gestionahub.ini /etc/php/8.3/fpm/conf.d/
sudo systemctl restart php8.3-fpm

sudo cp deploy/nginx/gestionahub.conf /etc/nginx/sites-available/gestionahub
sudo ln -s /etc/nginx/sites-available/gestionahub /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

sudo cp deploy/supervisor/gestionahub.conf /etc/supervisor/conf.d/
sudo supervisorctl reread && sudo supervisorctl update

sudo cp deploy/cron/gestionahub /etc/cron.d/gestionahub
sudo chmod 644 /etc/cron.d/gestionahub

sudo certbot --nginx -d tu-dominio.pe -d www.tu-dominio.pe
sudo ufw allow 'Nginx Full' && sudo ufw allow OpenSSH && sudo ufw enable
```

## 6. Comprobar

```bash
curl -I https://tu-dominio.pe/up          # 200
php artisan about                          # Environment: production, Debug: OFF
php artisan schedule:list                  # horas en America/Lima
sudo supervisorctl status                  # worker y prospección RUNNING
```

## Actualizar

```bash
cd /var/www/gestionahub
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
sudo systemctl reload php8.3-fpm           # opcache.validate_timestamps=0
php artisan queue:restart
php artisan up
```
