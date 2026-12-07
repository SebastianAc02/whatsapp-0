# Automatización de WhatsApp V0: plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** construir la V0 de `negocio.md`: mandar y registrar WhatsApp desde el número del vendedor, una entrada de eventos con reglas que programan mensajes, y una capa de inteligencia que dice qué mensajes hacen contestar, para varios vendedores en un servidor compartido.

**Architecture:** monolito Laravel 12 con Blade, sin JavaScript propio. Evolution API es el motor de WhatsApp, detrás de un Adapter (`WhatsAppGateway`). Cada número conectado es un `Espacio` aislado por un global scope. Los eventos entran por una sola puerta (`POST /api/eventos` o un botón en la ficha) y una `Regla` los convierte en un `Programado`. No hay Redis ni cola: un comando cada minuto envía lo programado. Toda acción queda en `bitacora`, que solo crece y de la que salen métricas y hallazgos.

**Tech Stack:** PHP 8.4, Laravel 12, Postgres 16, Pest 3, Pint, Larastan nivel 6, Evolution API v2 (imagen `evoapicloud/evolution-api`), Railway.

**Spec:** `docs/negocio.md`. El código vive en la raíz de este repo (`whatsapp-0`).

## Global Constraints

- PHP 8.4, Laravel 12, Postgres 16. Sin Redis, sin cola de trabajos, sin Alpine, Livewire ni SPA.
- Patrones: Adapter (`WhatsAppGateway`), State con enum (`EstadoProgramado`), Command (Actions con `handle`). Ningún otro sin un segundo caso real. Los eventos son datos (una columna `evento` de texto), no clases.
- Controllers de menos de 10 líneas; FormRequest por formulario; solo `validated()`; `$fillable` en todo modelo; `preventLazyLoading()` fuera de producción.
- Teléfonos guardados como dígitos con indicativo, sin `+` (ej. `573101234567`). País por defecto: `57`.
- Sesión: 30 días. Código de entrada: 6 dígitos, vence a los 10 minutos, máximo 5 intentos.
- Horario de envío: lunes a viernes, 08:00 a 18:00, zona horaria del espacio (por defecto `America/Bogota`). Máximo 1 mensaje por minuto por espacio.
- Envío: 3 intentos y luego `fallido`. Desconectado no gasta intentos.
- Respuesta: hubo un mensaje entrante del mismo contacto dentro de las 48 horas siguientes al envío.
- Muestra chica: un grupo con menos de 10 envíos se marca así y no entra a una propuesta de cambio.
- Instancia de Evolution con `syncFullHistory=false`, `groupsIgnore=true`; Evolution con `DATABASE_SAVE_DATA_NEW_MESSAGE=false`, `DATABASE_SAVE_DATA_CONTACTS=false`, `DATABASE_SAVE_DATA_CHATS=false`, `CACHE_REDIS_ENABLED=false`, `CACHE_LOCAL_ENABLED=true`.
- Mensajes de un número fuera de la lista: cero filas en `toques`, ningún log con su número o texto; una fila en `bitacora` tipo `mensaje_descartado` sin número ni texto.
- API de eventos: `Authorization: Bearer <token del espacio>`; cuerpo `{evento, telefono, fuente, id_externo?}`; `evento` en minúsculas con guion bajo (`dos_llamadas_sin_respuesta`, `paso_a_on_hold`).

## Review Focus

- **Identificadores LID de WhatsApp:** Evolution puede entregar `remoteJid` como `...@lid`. Se espera que la app resuelva el teléfono (de `remoteJidAlt` o `senderPn`) y, si no puede, descarte el mensaje como fuera de la lista. Pruebas en las Tasks 3 y 5.
- **Webhook o evento repetido:** el mismo `idMensaje` o el mismo `id_externo` llega dos veces. Se espera una sola fila. Pruebas en las Tasks 5 y 9.
- **Respuesta con un mensaje ya programado:** el contacto escribe 10 minutos antes de la salida. Se espera que el programado quede `cancelado`. Prueba en la Task 10.
- **Evento de un teléfono que no está en la lista:** se espera 202 con `resultado: sin_contacto`, el evento guardado sin programar nada y sin agregar el número a la lista. Prueba en la Task 9.
- **WhatsApp desconectado al enviar:** se espera que el programado espere a la reconexión sin gastar intentos. Prueba en la Task 10.

---

### Task 0: Spike de Evolution en Railway

Sin código de producto. Confirma lo que el resto del plan da por hecho.

**Files:**
- Create: `docs/spike-evolution.md`
- Create: `tests/Fixtures/evolution/messages-upsert.json`, `messages-upsert-lid.json`, `messages-upsert-de-mi.json`, `connection-update.json`, `historial-chat.json`

- [ ] **Step 1:** Crear en Railway un proyecto con Postgres 16 y Evolution API v2, con las variables de Global Constraints y `AUTHENTICATION_API_KEY`.
- [ ] **Step 2:** Crear una instancia con `syncFullHistory=false` y `groupsIgnore=true`, con webhook a webhook.site para `MESSAGES_UPSERT` y `CONNECTION_UPDATE`.
- [ ] **Step 3:** Escanear el QR con un número de prueba. Esperado: `CONNECTION_UPDATE` con `state: open`.
- [ ] **Step 4:** Enviar un texto con `POST /message/sendText/{instancia}`. Esperado: llega; la respuesta trae `key.id`.
- [ ] **Step 5:** Desde otro celular, responder; desde el conectado, escribir a un tercero. Guardar los payloads como fixtures, incluido uno con `@lid` si aparece.
- [ ] **Step 6:** Probar cómo leer el historial de un solo chat a pedido sin guardar el resto (endpoint de Evolution o petición de historial de Baileys). Guardar la respuesta como `historial-chat.json`. Si no existe forma, anotarlo: la Task 8 se reemplaza por subir la exportación de ese chat.
- [ ] **Step 7:** Reiniciar Evolution. Esperado: la instancia sigue conectada y la base de Evolution no tiene filas de mensajes.
- [ ] **Step 8:** Escribir `docs/spike-evolution.md` con endpoints, forma de cada payload, el caso `@lid` y el resultado del Step 6. Commit `docs: spike de Evolution`.

### Task 1: Esqueleto del proyecto

**Files:**
- Create: proyecto Laravel 12 en la raíz del repo, sin pisar `CLAUDE.md`, `API.md`, `DEPENDS.md`, `ESTADO.md` ni `docs/` (crear en una carpeta temporal y mover), `phpstan.neon` (nivel 6), `.github/workflows/ci.yml` (Pint, Larastan, Pest con Postgres 16), `config/envios.php`
- Test: `tests/Feature/SaludTest.php`

**Interfaces:**
- Produces: `config('envios.horario')` = `['dias' => [1,2,3,4,5], 'desde' => '08:00', 'hasta' => '18:00']`, `config('envios.intentos') = 3`, `config('envios.pais') = '57'`, `config('envios.muestra_minima') = 10`, `config('services.evolution.url')`, `config('services.evolution.key')`.

- [ ] **Step 1:** Test: `get('/up')` responde 200.
- [ ] **Step 2:** Crear el proyecto, instalar Pest, Pint y Larastan; configurar Postgres; `Model::preventLazyLoading(! app()->isProduction())`.
- [ ] **Step 3:** Correr Pest, Pint y PHPStan. Esperado: todo en verde.
- [ ] **Step 4:** Commit `chore: esqueleto Laravel con CI`.

### Task 2: Teléfono y datos

**Files:**
- Create: `app/Casts/Telefono.php`, `app/Models/Concerns/PerteneceAEspacio.php`, migraciones y modelos `Espacio`, `Cuenta`, `Contacto`, `Toque`, `Plantilla`, `Regla`, `EventoRecibido`, `Programado`, `Bitacora`; enums `app/Enums/{EstadoCuenta,Direccion,Origen,EstadoProgramado}.php`
- Test: `tests/Unit/TelefonoTest.php`, `tests/Feature/AislamientoTest.php`, `tests/Unit/EstadoProgramadoTest.php`

**Interfaces:**
- Produces:
  - `Telefono::normalizar(string $entrada, string $pais = '57'): ?string`
  - `Espacio` (numero, instancia, webhook_secret, api_token, zona_horaria, conectado); `Espacio::actual(): ?Espacio` desde `Context::get('espacio_id')`
  - trait `PerteneceAEspacio`: global scope por `espacio_id` y asignación al crear
  - `Bitacora::anotar(string $tipo, array $refs = [], array $detalle = []): void`
  - `EstadoCuenta`: `Activa`, `OnHold`, `DijoNo`, `FueraIcp`
  - `Origen`: `Manual`, `Celular`, `Regla`
  - `EstadoProgramado`: `Programado`, `FaltaDato`, `Enviado`, `Frenado`, `Cancelado`, `Fallido`, con `puedePasarA(self $nuevo): bool`
- Columnas que importan:
  - `cuentas(espacio_id, nombre, ciudad, departamento, estado, ciclo)`
  - `contactos(espacio_id, cuenta_id, nombre, telefono)`, único `(espacio_id, telefono)`
  - `plantillas(espacio_id, nombre, version, texto, activa)`
  - `toques(espacio_id, contacto_id, direccion, texto, origen, plantilla_id null, regla_id null, editado bool, id_mensaje null, enviado_en)`, único `(espacio_id, id_mensaje)`
  - `reglas(espacio_id, evento, plantilla_id, demora_minutos, activa)`
  - `eventos_recibidos(espacio_id, evento, contacto_id null, fuente, id_externo null, resultado)`, único `(espacio_id, fuente, id_externo)`
  - `programados(espacio_id, contacto_id, regla_id null, plantilla_id null, texto null, estado, motivo null, sale_a, intentos, ciclo)`, único `(contacto_id, regla_id, ciclo)`
  - `bitacora(espacio_id, tipo, contacto_id null, detalle json, created_at)`, sin `updated_at`

- [ ] **Step 1: Tests de teléfono:** `'310 123 4567'`, `'+57 310-123-4567'`, `'573101234567'` y `'573101234567@s.whatsapp.net'` dan `'573101234567'`; `'hola'` da null.
- [ ] **Step 2: Test de aislamiento:** con dos espacios y `Context::add('espacio_id', $a->id)`, `Cuenta::count()` es 1 y `Cuenta::find($cuentaDeB->id)` es null.
- [ ] **Step 3: Test de estados:** `Enviado->puedePasarA(Programado)` es false; `Programado->puedePasarA(Cancelado)` es true; `FaltaDato->puedePasarA(Programado)` es true.
- [ ] **Step 4:** Correr. Esperado: FAIL.
- [ ] **Step 5:** Implementar migraciones con `constrained()` e índices, modelos, trait y cast.
- [ ] **Step 6:** Correr. Esperado: PASS. Commit `feat: modelo de datos con aislamiento por espacio`.

### Task 3: Gateway de Evolution

**Files:**
- Create: `app/WhatsApp/{WhatsAppGateway,EvolutionGateway,MensajeEntrante,EstadoConexion}.php`
- Modify: `app/Providers/AppServiceProvider.php` (bind)
- Test: `tests/Feature/EvolutionGatewayTest.php`

**Interfaces:**
- Produces:
  - `interface WhatsAppGateway`:
    - `conectar(Espacio $e): string`: crea la instancia si no existe, registra el webhook con su secreto, devuelve el QR en base64
    - `estadoConexion(Espacio $e): EstadoConexion` (`Conectado`, `EsperandoQr`, `Desconectado`)
    - `enviar(Espacio $e, string $telefono, string $texto): string`: devuelve el id del mensaje
    - `leerWebhook(array $payload): ?MensajeEntrante`
    - `historial(Espacio $e, string $telefono, int $limite = 50): list<MensajeEntrante>`: según lo que encontró la Task 0
  - `final readonly class MensajeEntrante(string $instancia, ?string $telefono, bool $deMi, ?string $texto, string $idMensaje, CarbonImmutable $fecha)`

- [ ] **Step 1: Tests con `Http::fake()` y `Http::preventStrayRequests()`:** `conectar` manda `syncFullHistory=false` y `groupsIgnore=true`; `enviar` manda `number` y `text` y devuelve `key.id`; un 500 lanza `RequestException` después de 2 reintentos.
- [ ] **Step 2: Tests de `leerWebhook` con los fixtures:** el entrante normal da teléfono normalizado y `deMi=false`; el de mí da `deMi=true`; el `@lid` resuelve el teléfono alterno o da `telefono=null`.
- [ ] **Step 3:** Correr. Esperado: FAIL.
- [ ] **Step 4:** Implementar con `Http::baseUrl()->withHeaders(['apikey' => ...])->timeout(10)->connectTimeout(5)->retry(2, 500)->throw()`.
- [ ] **Step 5:** Correr. Esperado: PASS. Commit `feat: adapter de Evolution`.

### Task 4: Conectar es entrar

**Files:**
- Create: `app/Http/Controllers/{ConexionController,CodigoController}.php`, `app/Http/Middleware/ConEspacio.php`, requests, vistas `conectar`, `codigo`, layout
- Test: `tests/Feature/EntradaTest.php`

**Interfaces:**
- Consumes: `WhatsAppGateway::conectar`, `::estadoConexion`, `::enviar`
- Produces: middleware `ConEspacio` (lee `session('espacio_id')`, hace `Context::add`, redirige a `/conectar` si falta); rutas `GET|POST /conectar`, `GET /conectar/estado`, `POST /codigo`, `POST /codigo/validar`

- [ ] **Step 1: Tests:** `POST /conectar` con un número nuevo crea el `Espacio` con `api_token` y muestra el QR; con `Conectado`, `/conectar/estado` deja la sesión y redirige a `/cuentas`; `POST /codigo` manda un código de 6 dígitos al propio número; el sexto intento falla; a los 11 minutos falla; una ruta protegida sin sesión redirige a `/conectar`.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar: código con hash en `Cache` (store `database`) por 10 minutos con contador; sesión de 43200 minutos; `throttle:10,1` en la entrada.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: entrada por QR y código al chat propio`.

### Task 5: Recibir mensajes y lista de trabajo

**Files:**
- Create: `app/Http/Controllers/WebhookController.php`, `app/Acciones/RecibirMensaje.php`
- Test: `tests/Feature/RecibirMensajeTest.php`

**Interfaces:**
- Consumes: `WhatsAppGateway::leerWebhook`, `Bitacora::anotar`
- Produces: `POST /webhook/{instancia}` (401 si `X-Webhook-Secret` no coincide); `RecibirMensaje::handle(Espacio $e, MensajeEntrante $m): bool` (true si se registró)

- [ ] **Step 1: Tests de privacidad, los que no se pueden romper:**

```php
it('no guarda nada de un número fuera de la lista', function () {
    // espacio con lista vacía, entrante de 573009999999 con texto "hola"
    expect(Toque::count())->toBe(0)
        ->and(Bitacora::where('tipo', 'mensaje_descartado')->count())->toBe(1)
        ->and(json_encode(Bitacora::first()->detalle))->not->toContain('573009999999')->not->toContain('hola');
});

it('tampoco guarda lo que el vendedor escribe a alguien fuera de la lista');
```

- [ ] **Step 2: Tests de registro:** un entrante de un contacto de la lista crea un `Toque` (`entra`, texto exacto); un mensaje de mí a un contacto de la lista crea un `Toque` con `origen=celular`; el mismo `idMensaje` dos veces deja una sola fila; un `@lid` sin teléfono da false.
- [ ] **Step 3:** Correr. Esperado: FAIL.
- [ ] **Step 4:** Implementar. El filtro contra la lista va antes de cualquier escritura o log.
- [ ] **Step 5:** Correr. Esperado: PASS. Commit `feat: webhook con lista de trabajo`.

### Task 6: Cuentas, contactos y CSV

**Files:**
- Create: `app/Http/Controllers/{CuentaController,ImportarController}.php`, `app/Acciones/ImportarCsv.php`, requests, vistas `cuentas.index`, `cuentas.show` (ficha)
- Test: `tests/Feature/CuentasTest.php`, `tests/Feature/ImportarCsvTest.php`

**Interfaces:**
- Produces:
  - `ImportarCsv::handle(UploadedFile $f): array{creadas:int, repetidas:list<int>, invalidas:list<int>}`, columnas `empresa,nombre,telefono,ciudad,departamento`
  - `POST /cuentas/{cuenta}/estado` (`activa`, `on_hold`, `dijo_no`, `fuera_icp`); volver a `activa` desde `on_hold` suma 1 a `ciclo`

- [ ] **Step 1: Tests:** CSV de 3 filas con una repetida y un teléfono inválido da `creadas=1`, `repetidas=[3]`, `invalidas=[2]`; la ficha lista toques y eventos en orden sin lazy loading; volver de `on_hold` a `activa` deja `ciclo=2`.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar con validación de archivo (`mimes:csv,txt`, máximo 2 MB).
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: cuentas, ficha e importación CSV`.

### Task 7: Plantillas, mandar y programar a mano

**Files:**
- Create: `app/Acciones/{EnviarWhatsApp,ProgramarMensaje}.php`, `app/Dominio/{PlantillaRedactor,HorarioEnvio}.php`, `app/Http/Controllers/{MensajeController,PlantillaController}.php`, vistas de plantillas con vista previa
- Test: `tests/Unit/PlantillaRedactorTest.php`, `tests/Unit/HorarioEnvioTest.php`, `tests/Feature/EnviarWhatsAppTest.php`

**Interfaces:**
- Produces:
  - `PlantillaRedactor::redactar(Plantilla $p, Contacto $c): ?string` (null si falta un dato) y `::faltantes(...): list<string>`
  - `EnviarWhatsApp::handle(Contacto $c, string $texto, Origen $o, ?Plantilla $p = null, ?Regla $r = null): Toque`; marca `editado` si el texto difiere de lo redactado
  - `ProgramarMensaje::handle(Contacto $c, string $texto, CarbonImmutable $saleA, ?Plantilla $p = null): Programado`
  - `HorarioEnvio::siguienteApertura(CarbonImmutable $desde, string $zona): CarbonImmutable`
  - editar una plantilla crea una fila con `version + 1` y desactiva la anterior

- [ ] **Step 1: Tests:** `[Nombre]` y `[ciudad]` se reemplazan; sin ciudad, `redactar` da null y `faltantes` da `['ciudad']`; `EnviarWhatsApp` crea un `Toque` con el `id_mensaje` del gateway falso; enviar un texto distinto al redactado deja `editado=true`; editar una plantilla deja dos filas y solo la nueva activa; `siguienteApertura` del viernes 17:45 da el lunes 08:00 y del martes 10:00 da el martes 10:00.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: plantillas, envío y programación manual`.

### Task 8: Historial de un chat a pedido

Depende del resultado de la Task 0, Step 6.

**Files:**
- Create: `app/Acciones/TraerHistorial.php`, botón en la ficha del contacto
- Test: `tests/Feature/TraerHistorialTest.php`

**Interfaces:**
- Consumes: `WhatsAppGateway::historial`
- Produces: `TraerHistorial::handle(Contacto $c): int` (toques creados); `POST /contactos/{contacto}/historial`

- [ ] **Step 1: Tests:** con el fixture `historial-chat.json`, se crean toques solo de ese contacto; correrlo dos veces no duplica (único por `id_mensaje`); no se llama al gateway para ningún otro teléfono.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar. Si la Task 0 concluyó que no hay forma, la acción recibe el `.txt` exportado de ese chat y lo convierte en toques con la misma prueba de unicidad.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: historial de un chat a pedido`.

### Task 9: Entrada de eventos y reglas

**Files:**
- Create: `app/Http/Controllers/Api/EventoController.php`, `app/Http/Middleware/TokenDeEspacio.php`, `app/Acciones/RecibirEvento.php`, `app/Http/Controllers/ReglaController.php`, vistas `reglas`, `eventos`, botón "Disparar evento" en la ficha
- Test: `tests/Feature/RecibirEventoTest.php`, `tests/Feature/ApiEventosTest.php`

**Interfaces:**
- Consumes: `PlantillaRedactor`, `HorarioEnvio::siguienteApertura`, `Cuenta::estado`
- Produces:
  - `POST /api/eventos` con `TokenDeEspacio` (401 sin token válido); responde 202 con `{resultado}`
  - `RecibirEvento::handle(string $evento, string $telefono, string $fuente, ?string $idExterno = null): EventoRecibido`, con `resultado` en `programado`, `sin_regla`, `sin_contacto`, `frenado`, `repetido`
  - reglas: `evento`, `plantilla_id`, `demora_minutos`, `activa`
- Algoritmo de `RecibirEvento::handle`:

```
si (fuente, id_externo) ya existe → resultado repetido, no hace nada más
contacto = por teléfono en la lista; si no hay → guarda evento sin_contacto
regla = activa con ese evento; si no hay → guarda evento sin_regla
si cuenta en dijo_no o fuera_icp, o ya hay programado (contacto, regla, ciclo) → frenado
texto = redactar(); estado = FaltaDato si texto null, si no Programado
sale_a = siguienteApertura(now + demora_minutos)
crea Programado; bitácora evento_recibido y programado_creado
```

- [ ] **Step 1: Tests:** un evento con regla activa crea un programado con la hora calculada; sin regla queda `sin_regla` y no crea programado; teléfono fuera de la lista queda `sin_contacto` y no crea contacto; el mismo `id_externo` dos veces da `repetido`; la misma regla no se programa dos veces para el contacto en el mismo ciclo; cuenta `dijo_no` da `frenado`; falta un dato da `FaltaDato`; la API sin token da 401; el botón de la ficha usa `fuente=manual`.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar. Sembrar las dos reglas de `negocio.md` apagadas hasta que el vendedor elija su plantilla.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: entrada de eventos y reglas`.

### Task 10: Programados y envío cada minuto

**Files:**
- Create: `app/Http/Controllers/ProgramadoController.php`, vista `programados`, `app/Console/Commands/EnviarProgramados.php`
- Modify: `app/Acciones/RecibirMensaje.php` (cancela programados al registrar un entrante), `routes/console.php` (`Schedule::command('envios:programados')->everyMinute()->withoutOverlapping()`)
- Test: `tests/Feature/ProgramadosTest.php`, `tests/Feature/EnviarProgramadosTest.php`

**Interfaces:**
- Consumes: `EnviarWhatsApp::handle`, `WhatsAppGateway::estadoConexion`, `EstadoProgramado::puedePasarA`
- Produces: `POST /programados/{programado}/frenar`, `PUT /programados/{programado}` (editar texto, también para completar un `FaltaDato`); comando `envios:programados`: por espacio conectado, toma con `lockForUpdate()` el programado más antiguo con `sale_a <= now`, dentro del horario, revisa frenos y envía uno.

- [ ] **Step 1: Tests (con `$this->travelTo`):** frenar deja `frenado`; frenar un `enviado` da 422; editar un `FaltaDato` lo deja `programado`; un entrante del contacto deja sus programados `cancelado` con motivo `respondio`; dos vencidos en el mismo espacio salen en dos corridas; uno para las 21:00 no sale y sale a las 08:00 del siguiente día hábil; desconectado no envía ni suma intentos; 3 excepciones del gateway lo dejan `fallido`; una cuenta que pasó a `dijo_no` deja el programado `cancelado`.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: programados con frenar y envío cada minuto`.

### Task 11: Métricas e inteligencia

**Files:**
- Create: `app/Dominio/{Metricas,Hallazgos}.php`, `app/Http/Controllers/InteligenciaController.php`, vista `inteligencia`
- Test: `tests/Unit/MetricasTest.php`, `tests/Unit/HallazgosTest.php`

**Interfaces:**
- Produces:
  - `Metricas::resumen(): array{porRegla:int, aMano:int, frenadosPorRegla:array<int,int>, eventosSinRegla:array<string,int>}`
  - `Metricas::respuestaPorPlantilla(): list<array{plantilla_id:int, version:int, envios:int, respuestas:int, editados:int}>`
  - `Hallazgos::calcular(): list<array{rasgo:string, con:array{envios:int,respuestas:int}, sin:array{envios:int,respuestas:int}, muestraChica:bool}>`
  - `Hallazgos::propuestas(): list<string>`
- Rasgos de un mensaje enviado (se calculan del texto y la hora, sin IA): `corto` (menos de 200 caracteres), `nombra_ciudad`, `nombra_empresa`, `pide_llamada` (contiene "llamar" o "llamo"), `pide_reunion` (contiene "reunión", "agendar" o un día de la semana), `manana` (envío antes de las 12:00), y cada día de la semana.
- Propuestas: por cada rasgo sin muestra chica con diferencia de 10 puntos o más entre con y sin, una frase: "Los mensajes que [rasgo] tuvieron X de N respuestas contra Y de M. Prueba una plantilla que [rasgo]." Para una plantilla con una versión anterior, la comparación entre versiones.

- [ ] **Step 1: Tests:** una respuesta a las 47 horas cuenta y a las 49 no; un mensaje "¿Te puedo llamar ahora?" tiene `pide_llamada`; con 8 envíos en un grupo, `muestraChica` es true y no sale propuesta; con 20 y 20 envíos y 9 contra 3 respuestas sale una propuesta que nombra el rasgo y los cuatro números; un evento sin regla suma en `eventosSinRegla`.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar con consultas agregadas (`selectRaw` con `CASE WHEN`), sin cargar colecciones.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: métricas y hallazgos de respuesta`.

### Task 12: Mis datos

**Files:**
- Create: `app/Http/Controllers/MisDatosController.php`, vista `mis-datos` (incluye el token de la API de eventos)
- Test: `tests/Feature/MisDatosTest.php`

**Interfaces:**
- Produces: `GET /mis-datos/exportar` (zip con un CSV por tabla del espacio); `DELETE /mis-datos` (borra el espacio, cierra la instancia en Evolution y la sesión; pide escribir el número)

- [ ] **Step 1: Tests:** el zip trae `cuentas`, `contactos`, `toques`, `plantillas`, `reglas`, `eventos_recibidos`, `programados` y `bitacora`; después del borrado no queda ninguna fila del espacio y el gateway recibió el cierre; un espacio no exporta datos de otro.
- [ ] **Step 2:** Correr. Esperado: FAIL.
- [ ] **Step 3:** Implementar.
- [ ] **Step 4:** Correr. Esperado: PASS. Commit `feat: exportar y borrar mis datos`.

### Task 13: Despliegue en Railway y prueba de punta a punta

**Files:**
- Create: `Dockerfile` (FrankenPHP), `railway.json`, `README.md`

- [ ] **Step 1:** Servicios: `app` (web, `php artisan migrate --force` al arrancar), `scheduler` (misma imagen, `php artisan schedule:work`), `evolution`, `postgres`.
- [ ] **Step 2:** Variables: `APP_KEY`, `DB_URL`, `EVOLUTION_URL` (red privada), `EVOLUTION_KEY`, `APP_URL`.
- [ ] **Step 3: Punta a punta con tu número y uno de prueba:**
  1. Conectar con QR.
  2. Subir un CSV de 2 cuentas.
  3. Crear la plantilla del paso 3 y activar la regla `dos_llamadas_sin_respuesta` con demora de 0.
  4. Disparar el evento con `curl` a `/api/eventos` con el token.
  5. Ver el programado con su hora y esperar el envío.
  6. Responder desde el número de prueba y ver la respuesta en la ficha y en inteligencia.
  7. Escribir desde un número fuera de la lista y confirmar que no aparece nada.
- [ ] **Step 4:** README para un vendedor nuevo: entrar, subir la lista, crear una regla y cómo otra herramienta manda eventos (ejemplo de `curl`).
- [ ] **Step 5:** Commit `chore: despliegue en Railway y README`.

## Después de la V0

Cada uno pide su propio plan:

- Primera conexión real a la entrada de eventos: el sistema donde el dueño registra sus llamadas o Notion.
- Inteligencia sobre seguimientos y sobre cómo responder a un contacto, con Claude.
- Copia propia con botón de deploy.
- Proveedor oficial.
