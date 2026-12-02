# GestionaHub con Docker en un VPS compartido

Esta guía sirve para un VPS donde ya corren otros proyectos con Docker y un solo Nginx en el host (puertos 80 y 443) que reparte el tráfico por dominio. Si en cambio instalas PHP-FPM nativo, sigue [README.md](README.md).

En los ejemplos, el proyecto se llama `gestionahub`, usa el puerto `8101` y el dominio `gestionahub.intelectalab.com`. Cámbialos por un nombre, un puerto libre y un dominio que no use ningún otro proyecto del servidor.

## Qué se levanta

| Servicio | Para qué | Puerto en el host |
|---|---|---|
| `app` | Laravel + Apache | `127.0.0.1:${DOCKER_APP_PORT}` |
| `queue` | Cola de trabajos | — |
| `scheduler` | Tareas programadas (avisos de prueba, renovaciones, citas…) | — |
| `prospeccion` | Búsqueda de negocios (FastAPI) | — |
| `mysql` | Base de datos | `127.0.0.1:${DOCKER_DB_PORT}` |

Los puertos escuchan solo en `127.0.0.1`. Esto importa porque Docker se salta el firewall (ufw): un puerto publicado como `"8101:80"` quedaría abierto a internet sin pasar por Nginx.

Con `-p gestionahub`, Compose antepone el nombre del proyecto a los contenedores, a la red (`gestionahub_default`) y a los volúmenes (`gestionahub_mysql_data`, `gestionahub_storage_app`). Así no choca con los de otros proyectos.

## 1. Subir el código

```bash
ssh root@IP_DEL_VPS
mkdir -p /var/www/gestionahub && cd /var/www/gestionahub
git clone <url-del-repo> .
# Si el repo es privado, desde tu PC: git bundle create sistema.bundle --all
# scp sistema.bundle root@IP_DEL_VPS:/var/www/gestionahub/  y en el VPS: git clone sistema.bundle .
```

## 2. Crear el `.env`

```bash
cp deploy/.env.production.example .env
nano .env
```

Completa lo de [.env.production.example](.env.production.example) y agrega al final este bloque. Las variables `DOCKER_*` son las que lee `docker-compose.yml`.

```dotenv
# --- Docker en VPS compartido ---
# Así un "docker compose ..." sin -f ni -p tampoco carga docker-compose.override.yml (modo desarrollo)
COMPOSE_PROJECT_NAME=gestionahub
COMPOSE_FILE=docker-compose.yml

# Puertos libres del host (revisa la lista de puertos ocupados del servidor)
DOCKER_APP_PORT=8101
DOCKER_DB_PORT=3317

# Obligatorio: si falta, APP_URL queda en http://localhost:8000 (docker-compose.yml lo sobrescribe)
DOCKER_APP_URL=https://gestionahub.intelectalab.com

# Contraseñas de MySQL: solo se aplican la primera vez que se crea el volumen
DOCKER_DB_DATABASE=gestionahub
DOCKER_DB_USERNAME=gestionahub
DOCKER_DB_PASSWORD=CAMBIAR_CONTRASENA_FUERTE
DOCKER_DB_ROOT_PASSWORD=CAMBIAR_OTRA_CONTRASENA_FUERTE
```

No hace falta cambiar `DB_HOST` ni `PROSPECCION_IA_URL`: `docker-compose.yml` ya los fija dentro de los contenedores (`mysql` y `http://prospeccion:8080`).

## 3. Construir, generar la clave y levantar

```bash
cd /var/www/gestionahub
docker compose -p gestionahub build

# APP_KEY se genera UNA sola vez. Copia lo que imprime en APP_KEY= del .env
docker compose -p gestionahub run --rm --no-deps --entrypoint php app artisan key:generate --show
nano .env

docker compose -p gestionahub up -d
docker compose -p gestionahub ps        # todo en "Up"; app pasa a "healthy" en ~1 minuto
docker stats --no-stream                # revisa el consumo de RAM
```

Las migraciones se ejecutan solas cada vez que arranca `app` (`RUN_MIGRATIONS=true`).

## 4. Datos iniciales (seed): una sola vez

```bash
docker compose -p gestionahub exec app php artisan db:seed
```

En producción pide confirmación. **No lo vuelvas a ejecutar**: restablece los precios de los planes y reactiva los planes ocultos. Después cambia la clave del usuario administrador.

## 5. Probar

```bash
curl -I http://127.0.0.1:8101/up        # 200
```

## 6. Dominio y HTTPS

1. Apunta el dominio por DNS (registro A) a la IP del VPS.
2. Copia el vhost, cambia el dominio y el puerto, y actívalo:

   ```bash
   cp deploy/nginx/gestionahub-docker.conf /etc/nginx/sites-available/gestionahub
   nano /etc/nginx/sites-available/gestionahub
   ln -s /etc/nginx/sites-available/gestionahub /etc/nginx/sites-enabled/
   nginx -t && systemctl reload nginx
   ```

3. Saca el certificado: `certbot --nginx -d gestionahub.intelectalab.com`

Laravel confía en las cabeceras `X-Forwarded-*` que envía Nginx (variable `TRUSTED_PROXIES` en `docker-compose.yml`). Así los enlaces salen con `https` y los enlaces firmados (página del pedido, Niubiz) se validan bien.

## Actualizar

```bash
cd /var/www/gestionahub
git pull
docker compose -p gestionahub up -d --build
```

## Copia de la base de datos

```bash
docker compose -p gestionahub exec -T mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" gestionahub' > respaldo-$(date +%F).sql
```

## Nunca

- `docker compose down -v`: borra los volúmenes con la base de datos y las imágenes subidas. Para detener, usa `docker compose -p gestionahub down` (sin `-v`).
- Publicar puertos como `"80:80"` o `"8101:80"`: los dos primeros ya son del Nginx del host, y el resto quedaría expuesto.
- Ejecutar `db:seed` otra vez.
