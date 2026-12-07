---
actualizado: 2026-12-07
---

# Spike de Evolution API v2

Evolution v2.3.8 corre en local con `docker compose up -d` y responde todo lo que la app usa hasta antes del QR. Lo que pide un celular (escanear, mandar, responder) no se probó: queda para el dueño.

## Dónde corrió
Docker local, no Railway (desviación autorizada, ver `ESTADO.md`). Imagen `evoapicloud/evolution-api:latest` (v2.3.8) con su propio Postgres 16 y las variables de Global Constraints: `DATABASE_SAVE_DATA_NEW_MESSAGE=false`, `DATABASE_SAVE_DATA_CONTACTS=false`, `DATABASE_SAVE_DATA_CHATS=false`, `CACHE_REDIS_ENABLED=false`, `CACHE_LOCAL_ENABLED=true`.

## Resultado por paso del plan
| Paso | Resultado | Cómo |
|---|---|---|
| 1. Levantar Evolution con su Postgres | Hecho | `GET /` devuelve versión 2.3.8 |
| 2. Instancia con `syncFullHistory=false`, `groupsIgnore=true` y webhook | Hecho | `POST /instance/create` devolvió `settings.syncFullHistory=false`, `settings.groupsIgnore=true`, el webhook con su header `X-Webhook-Secret` y el QR en `qrcode.base64` |
| 3. Escanear el QR | Pendiente del dueño | Pide un celular |
| 4. Enviar con `POST /message/sendText/{instancia}` | Pendiente del dueño | Sin sesión abierta la llamada no responde |
| 5. Payloads reales de entrante, de mí y `@lid` | Pendiente del dueño | Los fixtures se escribieron según la documentación (ver abajo) |
| 6. Historial de un solo chat | Resuelto por exportación | Ver abajo |
| 7. Reiniciar Evolution | Hecho en parte | La instancia sigue después de `docker compose restart evolution` (estado `connecting`, porque nunca se escaneó). La tabla `Message` de Evolution tiene 0 filas |

## Endpoints verificados
| Uso | Llamada | Respuesta verificada |
|---|---|---|
| Existe la instancia | `GET /instance/connectionState/{i}` | 404 si no existe; `{instance: {state}}` si existe. Estados: `open`, `connecting`, `close` |
| Crear | `POST /instance/create` | 201 con `qrcode.base64` (data URL PNG) |
| QR de nuevo | `GET /instance/connect/{i}` | `{pairingCode, code, base64, count}` |
| Webhook | `POST /webhook/set/{i}` con `{webhook: {...}}` | Acepta `headers`; `GET /webhook/find/{i}` lo devuelve igual |
| Historial | `POST /chat/findMessages/{i}` | `{messages: {total, pages, currentPage, records}}`; con el guardado de mensajes apagado siempre viene vacío |
| Borrar | `DELETE /instance/logout/{i}` y `DELETE /instance/delete/{i}` | `Instance deleted` |

Todas llevan el header `apikey`.

## Forma de los payloads (fixtures)
Los cinco archivos de `tests/Fixtures/evolution/` **no se capturaron de un payload real**: se escribieron con la forma de la documentación de Evolution v2. Cuando el dueño conecte su número, se reemplazan por los reales y se corren las pruebas.

- `messages.upsert`: `data.key.{remoteJid, fromMe, id}`, `data.message.conversation` o `data.message.extendedTextMessage.text`, `data.messageTimestamp` en segundos.
- Caso `@lid`: `remoteJid` termina en `@lid` y el teléfono viene en `key.remoteJidAlt` (versiones nuevas) o `key.senderPn`. La app prueba los dos; si no hay ninguno, descarta el mensaje como fuera de la lista.
- `connection.update`: `data.state` (`open` es conectado).

## Historial a pedido
No hay forma verificada de leer el historial viejo de un chat sin guardar el resto. `findMessages` solo devuelve lo que Evolution guardó, y aquí no guarda mensajes a propósito (privacidad). Por eso la Task 8 quedó con los dos caminos: la acción llama al gateway (que hoy devuelve vacío) y la ficha acepta el `.txt` de "Exportar chat" de WhatsApp para ese solo chat.
