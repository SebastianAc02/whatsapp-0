---
actualizado: 2026-12-07
---

# Estado

**Fase:** V0 construida y corriendo en local (http://127.0.0.1:8090) con WhatsApp simulado. Falta la prueba con un WhatsApp real, que pide el celular del dueño.

## Hecho

Tasks 0 a 12 del plan, cada una con su commit, y la Task 13 reemplazada por `docker-compose.yml` y `README.md`. 85 pruebas pasan; Pint y PHPStan nivel 6 sin errores.

- Task 0: spike de Evolution 2.3.8 en Docker, sin celular. Resultados en `docs/spike-evolution.md`.
- Entrada por QR y código al chat propio, lista de trabajo, webhook que descarta todo número fuera de la lista sin guardar nada (pruebas de privacidad de la Task 5 incluidas).
- Cuentas, contactos, importación CSV, ficha por contacto, plantillas con versiones, envío manual y programado, reglas por evento, API de eventos con token, envío cada minuto dentro del horario, frenar, editar y mandar ya.
- Métricas y hallazgos con muestra mínima, exportar y borrar mis datos, historial de un chat desde el `.txt` exportado.
- Interfaz: Contactos, ficha, Programados, Reglas, Plantillas, Inteligencia, Mis datos y Conectar.
- Seeder con un espacio de ejemplo (número 573000000000): tres ISP ficticias, cuatro contactos, las plantillas Paso 3 y Último toque, las dos reglas activas, toques, programados y eventos.

## Falta

- Probar con un WhatsApp real: escanear el QR, recibir un mensaje de un contacto de la lista y uno de fuera, mandar un programado.
- Verificar con un payload real los fixtures de `tests/Fixtures/evolution/`.
- Despliegue en un servidor (ver desviación 2).

## Entrar en local

1. `php artisan serve --port=8090` (ya queda corriendo; log en `storage/logs/serve.log`).
2. Abrir `http://127.0.0.1:8090/entrar-local`. Entra al espacio de ejemplo sin QR. La ruta no existe fuera de `APP_ENV=local`.
3. Para que salgan los programados: `php artisan schedule:work` en otra terminal.
4. Para volver al ejemplo limpio: `php artisan db:seed --force`.

## Solo lo puede hacer el dueño

- Escanear el QR con su celular (pasar `WHATSAPP_GATEWAY=evolution`, `docker compose up -d`, abrir `/conectar`).
- Responder desde un segundo celular para probar la regla de respuesta en 48 horas y el descarte de números fuera de la lista.

## Decisiones abiertas

De `docs/negocio.md`:
1. Primera conexión real después de la V0: el sistema donde el dueño ya registra sus llamadas o Notion.
2. Horario de envío: lunes a viernes, 8:00 a 18:00.

## Desviaciones del plan

1. **SQLite en local en vez de Postgres.** Para levantar sin servicios extra. La CI corre sobre Postgres 16 para no perder la compatibilidad.
2. **Sin Railway.** La Task 13 queda como `docker-compose.yml` con Evolution API v2 y un Postgres solo para Evolution, más el `README.md`. El despliegue queda para después.
3. **Interfaz en React con Inertia 2, TypeScript, Tailwind 4 y shadcn/ui** (starter kit oficial de Laravel 12) en vez de Blade. Se quitó la autenticación de usuarios del kit: la entrada sigue siendo QR más código por el middleware ConEspacio. Los controladores llaman las mismas Actions; no hay lógica duplicada.
4. **FakeGateway** con `WHATSAPP_GATEWAY=fake`, para probar todo sin celular. En la ficha aparece "Simular respuesta" solo con ese gateway.
5. **La interfaz WhatsAppGateway suma `leerConexion` y `cerrar`.** El primero lee el evento de conexión del webhook; el segundo cierra la instancia al borrar los datos.
6. **Prueba del horario: viernes 18:05 pasa al lunes**, en vez de 17:45 como dice el plan. 17:45 está dentro de la ventana de 8:00 a 18:00, así que el caso del plan contradecía el horario.
7. **Editar una plantilla mueve sus reglas a la versión nueva.** Las versiones viejas quedan para comparar respuestas, pero las reglas siempre mandan la vigente.
8. **La respuesta en 48 horas se calcula en PHP** (`app/Dominio/Envios.php`), no en SQL, para que la misma consulta sirva en SQLite y en Postgres.
9. **La ficha es por contacto** (`/contactos/{id}`), con la cuenta en una tarjeta dentro.
10. **Fixtures no capturados de un payload real.** Los cinco JSON de `tests/Fixtures/evolution/` se escribieron a partir de la documentación de Evolution y lo observado en el spike sin celular.
11. **Historial por `.txt` exportado.** No hay un método verificado para leer el historial de un chat por la API sin guardar todos los mensajes en Evolution, así que la Task 8 lee el chat exportado desde el celular (formatos de Android e iOS).
12. **El flujo del código va por HTTP con redirecciones** (a `/conectar/estado`, con la marca de código enviado en la sesión), para que recargar la página no reenvíe el código.
13. **Pulido de interfaz (2026-12-07).** Barra lateral visible desde 640 px (a íconos entre 640 y 1023), barra inferior por debajo; tema claro por defecto con selector; acento verde y colores solo por variables del tema; ficha como chat con caja de escribir abajo. La lista de contactos recibe además `sin_responder` (mensajes del contacto llegados después del último saliente), calculado en `ListaContactos`: no hay marca de leído, así que el badge verde cuenta eso y no "no leídos".

14. **Campañas (2026-12-07), fuera del plan original.** El dueño sacó el envío medio masivo de "Fuera de alcance" (Pieza 4 de `docs/negocio.md`). En pantalla se presenta como "Escribirle a una lista" (asistente de tres pasos en `/listas/nueva`, avance y resultado en Inicio); en el código y la base sigue llamándose `Campana`. Con un solo texto no hay reparto A/B. El ritmo se elige entre tres opciones fijas (5-10, 10-20 y 20-40 minutos) y el nombre de la lista sale del nombre del archivo. Reusa `Programado` con una columna `campana_id`, el mismo comando `envios:programados` y el mismo horario. Tablas nuevas `campanas` y `campana_contactos` (plantilla A o B, envío, número conseguido y corrección manual). Decisiones propias:
    - El ritmo se recalcula después de cada envío terminado: los pendientes se reprograman desde ese momento con intervalos nuevos. Así una desconexión larga no deja una fila de vencidos que saldrían uno por minuto.
    - Una campaña pausada o cancelada no se borra: el comando salta sus programados. Al reanudar se reprograma desde ese momento.
    - "5 envíos fallidos seguidos" cuenta programados que terminaron `fallido` (cada uno ya gastó sus 3 intentos), no intentos sueltos. Un envío bueno reinicia la cuenta.
    - El número se detecta en cualquier mensaje del contacto después de su envío, sin tope de 48 horas, para no perder uno que llega tarde. Por eso "dieron número" puede superar a "respondieron".
    - Las plantillas de campaña usan llaves ({empresa}); las de reglas siguen con corchetes ([empresa]).
    - Un teléfono que ya estaba en la lista se reusa: no es motivo de rechazo.

15. **Teléfono con país (2026-12-07).** Todo campo de teléfono lleva selector de país (banderas SVG de `react-phone-number-input`, arranca en +57) y el servidor valida con `giggsey/libphonenumber-for-php` en una sola función, `Telefono::normalizar`, que usan también el CSV, la API y el cast. Se guarda E.164 sin "+", igual que antes, así que lo ya guardado no cambia. Decisiones propias:
    - Un jid que llega de WhatsApp no pasa por la validación: WhatsApp ya lo validó y un rango nuevo que la librería no conozca no puede hacer perder un mensaje.
    - Sin "+" se lee primero como número colombiano y, si así no es válido, como internacional sin el "+" (por eso 14155552671 entra como +1). En el CSV vale lo mismo.
    - El campo de confirmación de "Borrar mis datos" sigue siendo texto plano: ahí se compara con el número conectado, no se captura uno nuevo.
16. **Tema compartido entre componentes.** `useAppearance` guardaba el tema en el estado de cada componente, así que el ícono del disparador no cambiaba al elegir en la cajita. Ahora todas las instancias se avisan entre sí.

17. **"Guardar como" con el perfil de WhatsApp, recortado a lo que v2.3.8 sí da (2026-12-07).** Leído dentro de la imagen: `/chat/fetchProfile` y `/chat/whatsappNumbers` no le preguntan el nombre a WhatsApp; devuelven el `pushName` de la tabla de contactos de Evolution, que solo existe si ese número ya le escribió a la instancia y que con `DATABASE_SAVE_DATA_CONTACTS=false` nunca se llena. Prenderlo guardaría el nombre de todos los contactos del celular, en contra de la regla de privacidad. El perfil de empresa (`getBusinessProfile` de Baileys) trae descripción, categoría, dirección, correo y web, pero no nombre comercial. Lo que se construyó:
    - `perfil()` en el gateway usa `/chat/whatsappNumbers`: dice si el número tiene WhatsApp (dato real, lo pregunta a WhatsApp) y trae el nombre solo si Evolution lo devuelve. En producción, con la configuración actual, el nombre viene vacío y "Guardar como" queda con su placeholder.
    - "Empresa" no se prellena: no hay de dónde sacar el nombre comercial.
    - El Fake devuelve "Juan Gómez" para cualquier número (y "sin WhatsApp" si termina en 0000), así que en local se ve el caso con nombre aunque en producción no ocurra.
    - Consulta de paso por `POST /contactos/perfil`, con tope de 30 por minuto; no se guarda nada.

18. **Saludo y un solo formato de variables (K4, 2026-12-07).** Cada contacto tiene `saludo` (nombre de pila) calculado al guardar el nombre (`app/Dominio/Saludo.php`): corta en coma, guion, barra, paréntesis o " de ", quita títulos, toma la primera palabra y la pone en mayúscula inicial; con menos de 2 letras queda vacío. `{nombre}` en las plantillas usa el saludo. Las variables quedan solo con llaves y la migración pasó los textos guardados de `[Nombre]` a `{nombre}`. Sin saludo, una plantilla que arranca con "{nombre}, " o "Hola {nombre}, " sale sin ese comienzo; si el nombre va en otra parte de la frase, el mensaje queda en "falta un dato". El nombre se guarda sin emojis. Una variable que no existe, como {telefono}, no deja guardar el texto y el error dice cuáles sí existen.

19. **Plantillas base (K5, 2026-12-07).** Cada número nace con cuatro: "Después de dos llamadas" y "Paso a on hold" (amarradas a sus mensajes automáticos, que siguen apagados) y "PBX texto 1" y "PBX texto 2" (borrador editable). Viven en `app/Dominio/PlantillasBase.php`; la migración 000004 renombra las dos viejas ("Paso 3", "Último toque") y le completa las que falten a cada número ya conectado. La pantalla de textos muestra cada uno ya llenado con un contacto real que tenga todos los datos o, si no hay, con uno de ejemplo; el texto con llaves solo se ve al editar, con su vista previa debajo.

20. **Asistente de listas y lista del día (K2 y K3, 2026-12-07).** Una lista tiene tipo: `llamar`, `on_hold` o `pbx` (columna `campanas.tipo`, migración 000005). El asistente (`/listas/nueva?tipo=...`) tiene tres pasos: quiénes (números pegados, CSV o contactos marcados, con los descartados y su motivo), qué les mandas (plantilla o texto propio, con la vista previa ya llenada de 3 personas reales, "ver todos" y el saludo corregible con un clic) y cuándo sale. Desviaciones:
    - El mensaje automático de una lista es la plantilla que se elige en el paso 2. Las reglas de "Mensajes automáticos" (la puerta del API) no se prenden desde el asistente: siguen siendo el camino para cuando el evento llega de otro sistema.
    - Las listas de llamar y on hold no programan nada al crearse. El botón de la fila ("No contestó" o "Lo pasé a on hold") entra por `RecibirEvento` con fuente "boton"; si la persona está en una lista de hoy de ese tipo, sale el texto de la lista a los 10 segundos (o en la siguiente apertura del horario de envío, y la pantalla lo dice). "Deshacer" cancela el programado mientras no haya salido; el botón de deshacer se ve 10 segundos.
    - Si la persona ya respondió desde que se armó la lista, la fila dice "Respondió" y el botón no programa nada.
    - Una plantilla que pide un dato que la lista no trae (por ejemplo {ciudad} con números pegados) muestra a cuántos no les sale y por qué, y no deja seguir si no le sale a nadie. Las plantillas base de llamar y on hold solo piden {nombre}, así que sirven con números pegados; la migración 2026_12_07_000006 actualizó las guardadas que seguían con el texto viejo exacto y dejó quietas las editadas.
    - En PBX, "Dio número" se marca en la fila de la lista (antes estaba en la ficha del contacto).
    - El motivo de un teléfono descartado en una lista dice qué pasa: "Le sobra un dígito", "Le falta un dígito", "No tiene números" o que no parece de Colombia y va con +.

21. **Inicio con una sola pregunta (K1, 2026-12-07).** Inicio pregunta "¿A quién le vas a escribir hoy?" con tres tarjetas (llamar hoy, on hold hoy, PBX) que abren el asistente, y debajo las listas en curso con su avance. La guía queda en dos pasos (conectar y probar) y solo aparece mientras falte alguno: agregar contactos pasó al paso 1 del asistente y "Elige qué hacer" se quitó junto con su acción `PrenderAutomaticos` y la ruta `POST /automaticos`. También salieron de Inicio la línea de la semana, "Respondieron" y "Sale hoy": quién respondió se ve en la fila de su lista y lo que sale por API está en Programados.

22. **Ficha de contacto de solo lectura (K6, 2026-12-07).** La ficha muestra datos, el saludo (corregible: `POST /contactos/{id}/saludo`; vacío deja el mensaje sin saludo), el historial como lista simple (lo que salió, lo que respondió, lo programado y lo que se marcó) y las listas donde está. Se quitaron la caja de escribir, "Qué ha pasado / Anotar" y "Simular respuesta", con sus rutas y código (`MensajeController`, `ProgramarMensaje`, `EventoController` y sus requests): los mensajes salen por las listas o por el API. "Simular que respondió" vive solo en la fila de la lista y solo con `WHATSAPP_GATEWAY=fake`. Contactos pasó al grupo "Más" del menú (en el celular, dentro de "Más"). "Traer historial" se queda porque solo lee.

23. **Casos de borde probados a mano en el navegador (K7, 2026-12-07).** En el asistente, local en 8090, cada uno con lo que se vio:

    | Caso | Resultado |
    |---|---|
    | Celular con un dígito de más (31055570011) | Descartado: "Le sobra un dígito: en Colombia son 10." |
    | Celular con un dígito de menos (310555700) | Descartado: "Le falta un dígito: en Colombia son 10." |
    | Letras (abc) | Descartado: "No tiene números." |
    | Repetido en la misma lista | Descartado: "Número repetido (igual a la fila 1)" |
    | Repetido en otra lista abierta | Descartado: "Ya está en otra lista que no ha terminado (Llamar hoy 7 dic)" |
    | +1 415 555 2671 | Aceptado y guardado con su indicativo |
    | Fijo colombiano 601 234 5678 | Aceptado |
    | CSV con columnas en otro orden | Leído bien |
    | CSV con punto y coma y en Latin-1 con tildes y ñ | Leído bien: "Peña Net", saludo "Begoña", "Túquerres", "Nariño" |
    | CSV vacío (solo encabezado) | "No encontré a nadie: el archivo o el texto no trae filas con teléfono." |
    | Archivo que no es CSV (png) | "Ese archivo no es un CSV. En Excel: Archivo, Guardar como, CSV." y el asistente sigue en el mismo tipo |
    | Nombre con emojis | Guardado sin emojis; saludo "Duber" |
    | Variable que no existe ({gerente}) | "{gerente} no existe. Puedes usar {nombre}, {empresa}, {ciudad} y {departamento}.", la vista previa no muestra la variable y no deja seguir |

    Arreglado en el camino: un error de validación devolvía a `/listas/nueva` sin el tipo (ahora vuelve al mismo asistente con lo escrito), la vista previa mostraba `{gerente}` crudo y el CSV vacío decía "0 personas listas".

24. **Responsive revisado (G, 2026-12-07).** Las 12 pantallas (Inicio, asistente, lista, Contactos, ficha, Programados, Mensajes automáticos, Textos, Conexión, Mis datos, Privacidad, Inteligencia) medidas a 320, 375, 768, 1024 y 1280 (claro en 320 y 768, oscuro en 375 y 1024, los dos en 1280; el tema no cambia medidas): ninguna con scroll horizontal. Arreglos: el campo de teléfono desbordaba 22 px a 320 (el select invisible de país y el input tomaban su ancho propio); los botones `sm`, el menú de tres puntos de Programados, las pestañas de filtro, el selector de estado de la ficha y los íconos de tema miden 40 px en celular; las tablas de Mensajes automáticos e Inteligencia pasan a lista en celular (Programados y Contactos ya lo hacían); los diálogos ocupan casi toda la pantalla en celular y hacen scroll por dentro. Quedan por debajo de 40 px, a propósito: las migas de pan (texto, no botón) y el interruptor de cada mensaje automático, que tiene alrededor una zona tocable de 40 px. Mis datos conserva su tabla de dos columnas porque cabe a 320. También se quitaron textos que mandaban a escribir o anotar desde la ficha.

25. **Repo listo para ser público (E, 2026-12-07).** Ningún archivo seguido por git nombra personas, empresas, rutas locales ni el sistema personal del dueño; la búsqueda solo encuentra `composer.lock` (nombres de autores de paquetes de PHPUnit, falso positivo). `CLAUDE.md` deja de seguirse en git (sigue en disco y queda en `.gitignore`) porque son instrucciones locales del asistente con datos personales. No hay `.env` ni llaves seguidas; `.env.example` trae solo valores vacíos o de ejemplo. El README abre con qué es, la privacidad en tres líneas, cómo correrlo en local y cómo desplegar. **Pendiente del dueño:** el historial de git sí conserva las versiones viejas con esos datos; si el repo se publica con su historia, hay que publicarlo desde un historial nuevo (por ejemplo un solo commit inicial).

## Riesgo abierto

La app no verifica que el número que escanea el QR sea el mismo que se escribió en `/conectar`. Hay que compararlo contra el dueño de la instancia cuando llegue el evento de conexión.

26. **Asistente de lista estilo lemlist (2026-12-07).** `/listas/nueva` pasa a página completa de 1100 px con pasos arriba (Personas, Mensaje, Envío), un paso a la vez, el nombre de la lista editable junto al título y una barra fija abajo con Atrás y Continuar, que dice en texto pequeño por qué no deja seguir. Personas: tres tarjetas (pegar, subir archivo, elegir contactos); lo pegado se revisa solo medio segundo después de la última tecla (se quitó "Revisar números"); las personas se ven en una tabla con estado (Listo, Falta dato, Repetido, No válido, con el motivo en tooltip y, en celular, debajo del nombre), se pueden quitar una por una y se pueden sumar de varias fuentes. Mensaje: plantillas en tarjetas, chips para insertar variables y vista previa tipo celular con "Ver como" persona por persona; la variable se resalta en la vista previa, no dentro del editor. Envío: tarjetas de resumen y, en PBX, tres tarjetas de ritmo con su hora estimada de fin para la lista completa. Desviaciones:
    - Para sumar personas de varias fuentes el asistente manda al crear las filas ya revisadas (`fuente=filas`, máximo 2.000) en vez del texto o el archivo; el servidor las vuelve a revisar igual, así que un repetido o un número que ya está en otra lista se descarta en los dos lados. `fuente=texto`, `csv` y `contactos` siguen funcionando.
    - El nombre de la lista se manda en `nombre`; si viene vacío se usa el del archivo o el tipo con la fecha, como antes.
    - En on hold la línea de envío dice "Lo pasé a on hold" y no "No contestó", porque ese es el botón de esa lista.
