# whatsapp-0

Seguimiento por WhatsApp para un vendedor B2B, desde su propio número. Arma la lista del día (gente que va a llamar, gente que pasa a on hold o una lista para conseguir el número del gerente) y le sale el mensaje a cada persona cuando el vendedor la marca, o espaciado al azar en la lista de PBX. Laravel 12, React con Inertia y shadcn/ui, SQLite en local, Postgres en producción y Evolution API v2 como puente con WhatsApp.

## Privacidad

- Solo se guarda lo de los números que el vendedor pone en sus listas; el resto de su WhatsApp no se lee ni se guarda.
- Cada espacio (un número de WhatsApp) ve solo sus propios datos.
- Desde Mis datos se exporta todo lo guardado o se borra todo.

## Correr en local

Requisitos: PHP 8.4, Composer, Node 20 o superior y Docker (solo para conectar un WhatsApp real).

1. `composer install`
2. `cp .env.example .env` y después `php artisan key:generate`
3. `touch database/database.sqlite`
4. `php artisan migrate --seed` (crea las tablas y un espacio de ejemplo)
5. `npm install` y después `npm run build`
6. `php artisan serve --port=8090`
7. En otra terminal: `php artisan schedule:work` (manda los programados cada minuto)
8. Abrir `http://127.0.0.1:8090/entrar-local`, que entra al espacio de ejemplo sin escanear QR. Esa ruta solo existe con `APP_ENV=local`.

Con `WHATSAPP_GATEWAY=fake` (el valor de `.env.example`) nada sale a WhatsApp: los envíos quedan como enviados y en cada fila de una lista aparece "Simular que respondió".

Para conectar un WhatsApp real: `docker compose up -d` levanta Evolution en `http://localhost:8080`; en `.env` va `WHATSAPP_GATEWAY=evolution`, se corre `php artisan config:clear`, se reinicia la app y en `/conectar` se escanea el QR (WhatsApp, Dispositivos vinculados, Vincular un dispositivo).

### Mandar un evento desde otro sistema

El token del espacio está en Mis datos.

```
curl -X POST http://127.0.0.1:8090/api/eventos \
  -H "Authorization: Bearer TOKEN_DEL_ESPACIO" \
  -H "Content-Type: application/json" \
  -d '{"evento":"dos_llamadas_sin_respuesta","telefono":"3001110001","fuente":"crm","id_externo":"llamada-123"}'
```

Si el teléfono no está en ninguna lista, el evento se descarta sin guardar el número. El contrato completo está en `API.md`.

## Desplegar

Va en Railway con tres servicios: la app (web y scheduler en un contenedor), Evolution API y Postgres. Con la sesión de Railway abierta, desde la raíz del repo:

```
railway up --service app --detach
```

Al arrancar, el contenedor corre las migraciones. El despliegue está listo cuando `/up` responde 200. La primera instalación, las variables y el costo están en `DEPLOY.md`.

## Calidad

- Pruebas: `vendor/bin/pest`
- Estilo: `vendor/bin/pint`
- Análisis estático: `vendor/bin/phpstan analyse`
- Tipos y compilación de la interfaz: `npx tsc --noEmit` y `npm run build`
