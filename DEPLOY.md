# Despliegue en Railway

Tres servicios en un proyecto: `app` (Laravel con web y scheduler en el mismo contenedor), `evolution` (Evolution API v2.3.8) y `Postgres` (el plugin de Railway, compartido). La app vive en el schema `public` de la base `railway`; Evolution en el schema `evolution` de la misma base. Evolution no tiene dominio público: la app le habla por la red privada y Evolution le devuelve los webhooks por la misma red.

Costo estimado: unos USD 5 a 7 al mes en el plan Hobby (USD 5 de plan, que incluye USD 5 de uso, más lo que pase de ahí). Cálculo y supuestos al final.

## Qué hace cada archivo

- `Dockerfile`: tres etapas. Composer sin dependencias de desarrollo, Vite para la interfaz, y la imagen final sobre FrankenPHP con PHP 8.4, opcache sin revisión de archivos y supervisord.
- `docker/entrypoint.sh`: al arrancar corre `migrate --force` y después `config:cache`, `route:cache` y `view:cache`. Las cachés se arman al arrancar y no en el build porque necesitan las variables reales (`APP_KEY`, `APP_ENV`, la base).
- `docker/supervisord.conf`: dos procesos, `web` (FrankenPHP en el puerto `PORT`) y `scheduler` (`php artisan schedule:work`, que manda los programados cada minuto). Si uno se cae, supervisord lo levanta.
- `docker/php.ini`: opcache y límites.
- `railway.json`: build por Dockerfile y healthcheck en `/up`. Railway marca este formato como heredado; sigue funcionando hasta el 1 de enero de 2027.

## 1. Lo único que corre el dueño

```
railway login
```

Abre el navegador para entrar o crear la cuenta. Todo lo demás lo puede correr cualquiera desde la raíz del repo con la sesión abierta.

## 2. Crear el proyecto y los tres servicios

Desde la raíz del repo:

```
railway init --name whatsapp-0
railway add --database postgres
railway add --image evoapicloud/evolution-api:v2.3.8 --service evolution
railway add --service app
```

El servicio de base queda con el nombre `Postgres`. Las referencias de abajo usan ese nombre; si Railway le pone otro, se cambia en las variables.

La imagen va fija en `v2.3.8`, que es la versión a la que resolvía `latest` en `docker-compose.yml` cuando se hizo el spike. `latest` en producción cambiaría de versión sin aviso en cada reinicio.

## 3. Generar las dos claves

Se generan en local y se pegan en el paso 4. No se guardan en el repo.

```
APP_KEY="base64:$(openssl rand -base64 32)"
EVOLUTION_KEY="$(openssl rand -hex 32)"
```

## 4. Variables

### evolution

```
railway variable set --service evolution --skip-deploys \
  "AUTHENTICATION_API_KEY=$EVOLUTION_KEY" \
  'SERVER_URL=http://${{RAILWAY_PRIVATE_DOMAIN}}:8080' \
  SERVER_PORT=8080 \
  PORT=8080 \
  DATABASE_ENABLED=true \
  DATABASE_PROVIDER=postgresql \
  'DATABASE_CONNECTION_URI=${{Postgres.DATABASE_URL}}?schema=evolution' \
  DATABASE_CONNECTION_CLIENT_NAME=evolution_railway \
  DATABASE_SAVE_DATA_INSTANCE=true \
  DATABASE_SAVE_DATA_NEW_MESSAGE=false \
  DATABASE_SAVE_MESSAGE_UPDATE=false \
  DATABASE_SAVE_DATA_CONTACTS=false \
  DATABASE_SAVE_DATA_CHATS=false \
  DATABASE_SAVE_DATA_LABELS=false \
  DATABASE_SAVE_DATA_HISTORIC=false \
  CACHE_REDIS_ENABLED=false \
  CACHE_LOCAL_ENABLED=true \
  DEL_INSTANCE=false \
  'CONFIG_SESSION_PHONE_CLIENT=w0 Seguimientos' \
  LOG_LEVEL=ERROR,WARN \
  LOG_BAILEYS=error
```

| Variable | De dónde sale |
|---|---|
| `AUTHENTICATION_API_KEY` | Generada en el paso 3. La app la lee por referencia, no se copia dos veces |
| `SERVER_URL` | Dominio privado del propio servicio (`evolution.railway.internal`) |
| `DATABASE_CONNECTION_URI` | `DATABASE_URL` del plugin, que ya apunta a `postgres.railway.internal`, más `?schema=evolution`. Prisma crea el schema en el primer arranque |
| `DATABASE_SAVE_*`, `CACHE_*` | Global Constraints de `docs/implementacion.md`: no se guardan mensajes, contactos ni chats; sin Redis, con caché local |

### Volumen de Evolution

```
railway volume --service evolution add --mount-path /evolution/instances
```

Es necesario. En v2.3.8, con `DATABASE_SAVE_DATA_INSTANCE=true` y sin Redis, Evolution guarda en la base solo las credenciales de la sesión; las llaves de cifrado de WhatsApp (pre-keys, sesiones, app-state) van a archivos en `/evolution/instances/<instancia>` (`src/utils/use-multi-file-auth-state-prisma.ts`, leído dentro de la imagen). Sin volumen, cada reinicio borra esas llaves y el número tiene que volver a escanear el QR.

### app

```
railway variable set --service app --skip-deploys \
  APP_NAME=whatsapp-0 \
  APP_ENV=production \
  APP_DEBUG=false \
  "APP_KEY=$APP_KEY" \
  'APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}' \
  APP_LOCALE=es \
  PORT=8080 \
  DB_CONNECTION=pgsql \
  'DB_URL=${{Postgres.DATABASE_URL}}' \
  SESSION_DRIVER=database \
  SESSION_LIFETIME=43200 \
  SESSION_SECURE_COOKIE=true \
  CACHE_STORE=database \
  QUEUE_CONNECTION=sync \
  LOG_CHANNEL=stderr \
  LOG_LEVEL=warning \
  WHATSAPP_GATEWAY=evolution \
  'EVOLUTION_URL=http://${{evolution.RAILWAY_PRIVATE_DOMAIN}}:8080' \
  'EVOLUTION_KEY=${{evolution.AUTHENTICATION_API_KEY}}' \
  'EVOLUTION_WEBHOOK_BASE=http://${{RAILWAY_PRIVATE_DOMAIN}}:8080'
```

| Variable | De dónde sale |
|---|---|
| `APP_KEY` | Generada en el paso 3 |
| `APP_URL` | Dominio público de la app, que se crea en el paso 5 |
| `DB_URL` | Referencia a `Postgres.DATABASE_URL` (red privada). La app usa el schema `public` |
| `EVOLUTION_URL` | Red privada: `http://evolution.railway.internal:8080`. Sin `https`, el tráfico interno ya va cifrado por la red de Railway |
| `EVOLUTION_KEY` | Referencia a la clave de Evolution: una sola fuente |
| `EVOLUTION_WEBHOOK_BASE` | Dominio privado de la propia app, `http://app.railway.internal:8080`. Es la base del webhook que la app le registra a Evolution |
| `PORT` | Fijo en 8080 para que el webhook interno sepa a qué puerto llamar |
| `EVOLUTION_DISPOSITIVO` | Opcional. Por defecto `w0 Seguimientos`. Es el nombre que la pantalla de desconexión le dice al dueño que busque en Dispositivos vinculados; tiene que ser igual a `CONFIG_SESSION_PHONE_CLIENT` de Evolution |

Las comillas simples en las líneas con `${{...}}` son a propósito: la shell no debe tocarlas, Railway las resuelve.

## 5. Desplegar la app y darle dominio

```
railway up --service app --detach
railway domain --service app --port 8080
```

`railway up` sube el directorio y construye con el `Dockerfile`. El primer arranque corre las migraciones. Railway espera a que `/up` responda 200 antes de mandarle tráfico. Evolution arranca solo al tener variables; si quedó detenido: `railway redeploy --service evolution`.

Revisar que los dos estén arriba:

```
railway logs --service app
railway logs --service evolution
```

En los de la app aparecen `migrate`, las tres cachés y los dos procesos de supervisord (`web` y `scheduler`) en `RUNNING`.

## 6. El webhook de Evolution hacia la app

No se configura a mano. Cuando un número se conecta en `/conectar`, la app crea la instancia en Evolution y le registra el webhook:

- URL: `http://app.railway.internal:8080/webhook/w0-<numero>`
- Header: `X-Webhook-Secret` con el secreto del espacio. Sin él la app responde 401.
- Eventos: `MESSAGES_UPSERT` y `CONNECTION_UPDATE`.

Todo va por la red privada; Evolution no necesita dominio público. Para revisar lo que quedó registrado:

```
railway ssh --service app -- sh -c 'curl -s -H "apikey: $EVOLUTION_KEY" "$EVOLUTION_URL/webhook/find/w0-<numero>"'
```

## 7. Después del despliegue

### 7.1 Conectar el primer número

1. Abrir `https://<dominio de la app>/conectar`.
2. Escribir el número y escanear el QR desde el celular: WhatsApp, Dispositivos vinculados, Vincular un dispositivo.
3. Al quedar conectado, la app entra a Contactos.

`/entrar-local` no existe en producción: la ruta solo se registra con `APP_ENV=local` y el controlador responde 404 fuera de local. Lo prueban `tests/Feature/ProduccionTest.php` y `tests/Feature/EntradaTest.php`.

### 7.2 Sembrar solo plantillas y reglas

Después de conectar el número, porque las plantillas son por espacio:

```
railway ssh --service app -- php artisan db:seed --class=PlantillasBaseSeeder --force
```

Crea las plantillas Paso 3 y Último toque en cada espacio que no tenga plantillas y las amarra a las reglas `dos_llamadas_sin_respuesta` y `paso_a_on_hold`. Las reglas quedan apagadas; se activan en `/reglas`. Se puede correr varias veces sin duplicar.

Nunca `php artisan db:seed` a secas: ese es el `DatabaseSeeder` con el espacio de ejemplo y las ISP ficticias. En producción se niega a correr y no escribe nada.

### 7.3 Prueba punta a punta con curl

1. Subir un CSV con al menos un contacto cuyo teléfono sea el celular de prueba (Contactos, Importar).
2. En `/reglas`, activar `dos_llamadas_sin_respuesta` con demora 0.
3. Copiar el token del espacio en Mis datos.
4. Disparar el evento:

```
curl -X POST https://<dominio de la app>/api/eventos \
  -H "Authorization: Bearer <token del espacio>" \
  -H "Content-Type: application/json" \
  -d '{"evento":"dos_llamadas_sin_respuesta","telefono":"<celular de prueba>","fuente":"curl","id_externo":"prueba-1"}'
```

Esperado: 202 con `resultado: programado`. En Programados aparece con su hora y sale en el minuto siguiente si es lunes a viernes entre 8:00 y 18:00 hora de Bogotá; fuera de ese horario queda para la siguiente ventana.

5. Repetir el mismo `curl`. Esperado: una sola fila (mismo `id_externo`).
6. Mandar el evento con un teléfono que no esté en la lista. Esperado: 202 con `resultado: sin_contacto` y nada programado.
7. Responder desde el celular de prueba. Esperado: la respuesta aparece en la ficha y cuenta en Inteligencia.
8. Escribir al número conectado desde un celular fuera de la lista. Esperado: nada en la ficha, nada en los logs de la app con ese número.

## Variante de dos servicios (no aplicada)

No existe. Evolution v2 no corre sin base de datos:

- La documentación oficial pone la base como parte fundamental de la v2 y solo ofrece PostgreSQL o MySQL por `DATABASE_PROVIDER` ([Banco de Dados](https://docs.evolutionfoundation.com.br/evolution-api/requirements/database.md)).
- La imagen v2.3.8 corre `Docker/scripts/deploy_database.sh` al arrancar, y ese script termina con error si `DATABASE_PROVIDER` no es `postgresql`, `mysql` o `psql_bouncer`.

Lo que sí se ahorra es una segunda base: Evolution comparte el Postgres de la app en su propio schema.

## Costo

Precios de [railway.com/pricing](https://railway.com/pricing), leídos el 2026-12-07: plan Hobby USD 5 al mes con USD 5 de uso incluidos; memoria cerca de USD 10 por GB al mes, CPU cerca de USD 20 por vCPU al mes, volumen USD 0,15 por GB al mes, salida de red USD 0,05 por GB. Se cobra por segundo.

Consumo medido en Docker local el 2026-12-07, con los tres contenedores en reposo y una instancia creada sin escanear: app 183 MB, Evolution 210 MB, Postgres 30 MB, CPU por debajo del 1 %. En Railway puede variar, sobre todo Evolution con un número conectado. Con 0,4 a 0,6 GB de RAM salen USD 4 a 6 de memoria, menos de USD 1 de CPU y centavos de volumen: USD 5 a 7 de uso, de los que el plan cubre 5. Total estimado: USD 5 a 7 al mes. Es una estimación, no una cotización.
