# whatsapp-0

Automatización de WhatsApp para un vendedor: su número, su lista de contactos, plantillas, reglas que disparan mensajes y una ficha por contacto con la conversación. Laravel 12, React con Inertia y shadcn/ui, SQLite en local y Evolution API v2 como puente con WhatsApp.

## Privacidad

- Solo se guardan los mensajes con los números que tú agregas a tu lista (por archivo, de a uno o en un envío a una lista).
- De cualquier otro chat, personal o de grupo, no se guarda nada: ni el texto ni el número.
- El motor de WhatsApp corre con el guardado de mensajes, contactos y chats apagado.
- Puedes exportar o borrar todos tus datos cuando quieras.
- Si prefieres que nada pase por un servidor ajeno, corre la app en tu propio computador con los pasos de abajo. Es el mismo código que está desplegado.

## Levantar en local

Requisitos: PHP 8.4, Composer, Node 20 o superior y Docker.

1. Instalar dependencias de PHP: `composer install`
2. Copiar la configuración: `cp .env.example .env` y después `php artisan key:generate`
3. Crear la base: `touch database/database.sqlite`
4. Crear las tablas y el espacio de ejemplo: `php artisan migrate --seed`
5. Instalar dependencias de la interfaz: `npm install`
6. Compilar la interfaz: `npm run build`
7. Levantar la app: `php artisan serve --port=8090`
8. En otra terminal, levantar el envío de programados (corre cada minuto): `php artisan schedule:work`
9. Abrir `http://127.0.0.1:8090/entrar-local`. Entra al espacio de ejemplo sin escanear QR. Esa ruta solo existe con `APP_ENV=local`.

Con `WHATSAPP_GATEWAY=fake` (el valor de `.env.example`) nada sale a WhatsApp: los envíos quedan registrados como enviados y en la ficha aparece "Simular respuesta" para probar la regla de respuesta.

## Conectar un WhatsApp real

1. Levantar Evolution y su base: `docker compose up -d`. Queda en `http://localhost:8080` con la clave `EVOLUTION_KEY` del `.env`.
2. En `.env`, cambiar `WHATSAPP_GATEWAY=evolution`.
3. Limpiar la configuración en caché: `php artisan config:clear`
4. Reiniciar `php artisan serve --port=8090`.
5. Abrir `http://127.0.0.1:8090/conectar`, escribir el número y escanear el QR desde el celular (WhatsApp, Dispositivos vinculados, Vincular un dispositivo).

Evolution le avisa a la app por webhook en `EVOLUTION_WEBHOOK_BASE` (por defecto `http://host.docker.internal:8090`, que es la app vista desde dentro de Docker).

## Mandar un evento desde otro sistema

El token del espacio está en la página Mis datos.

```
curl -X POST http://127.0.0.1:8090/api/eventos \
  -H "Authorization: Bearer TOKEN_DEL_ESPACIO" \
  -H "Content-Type: application/json" \
  -d '{"evento":"dos_llamadas_sin_respuesta","telefono":"3001110001","fuente":"crm","id_externo":"llamada-123"}'
```

Si el teléfono no está en la lista de trabajo, el evento se descarta sin guardar el número. Si hay una regla activa para ese evento, queda un mensaje programado.

## Calidad

- Pruebas: `vendor/bin/pest`
- Estilo: `vendor/bin/pint`
- Análisis estático: `vendor/bin/phpstan analyse`
- Tipos de la interfaz: `npx tsc --noEmit`
