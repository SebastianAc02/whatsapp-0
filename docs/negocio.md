---
estado: borrador
actualizado: 2026-12-07
---

# Automatización de WhatsApp: reglas de negocio

## Objetivo
Una herramienta que manda y registra WhatsApp desde el número del vendedor, y que los manda sola cuando ocurre un evento. Los eventos llegan de otras herramientas a medida que se conectan: la V0 no trae ninguna conexión construida, trae la puerta por donde van a entrar. Con cada evento conectado se aprende cuál vale la pena automatizar, y una capa de inteligencia le dice al vendedor qué mensajes hacen contestar y cuáles no. Corre en un servidor compartido y cualquier vendedor entra con su número.

## Vocabulario
- Cuenta: la empresa. Todo el historial vive en la cuenta.
- Contacto: una persona de la cuenta.
- Lista de trabajo: los contactos que el vendedor subió. Solo de ellos se guarda algo.
- Evento: algo que le pasó a un contacto fuera de WhatsApp ("dos llamadas sin respuesta", "pasó a on hold", "tuvo reunión"). Llega con su nombre, el contacto y la fuente que lo mandó.
- Regla: qué plantilla sale cuando llega un evento, y cuánto después.
- Plantilla: texto base con espacios para nombre, empresa, ciudad y departamento.

## Pieza 1: mandar y registrar
1. El vendedor entra escaneando un QR con su WhatsApp. No hay usuario ni contraseña.
2. Sube su lista de trabajo en CSV: empresa, nombre, teléfono, ciudad, departamento.
3. Manda un WhatsApp a un contacto desde la app, escrito por él o con una plantilla ya llena con sus datos.
4. Puede programar un mensaje para una hora. Si el contacto escribe antes, el programado no sale.
5. Cada mensaje se guarda con contacto, fecha y hora, texto exacto, plantilla y qué lo originó: el vendedor a mano o un evento. Las respuestas del contacto se guardan en el mismo historial. También cuenta lo que mande desde el celular a alguien de la lista.
6. Lo que llegue de alguien que no está en la lista no se guarda: ni el número ni el texto. El historial viejo de un chat solo se lee si el vendedor lo pide para ese chat.
7. El vendedor puede exportar todo lo guardado y borrarlo cuando quiera.

## Pieza 2: eventos que disparan mensajes
1. La herramienta tiene una sola entrada de eventos. Cualquier herramienta que se conecte después (el CRM, el registro de llamadas, el calendario) avisa por ahí: "evento X, contacto Y". En la V0 los eventos entran por esa puerta o con un botón en la ficha del contacto, para probar una regla antes de conectar nada.
2. El vendedor define las reglas: para cada evento, qué plantilla sale y cuánto después. Arranca con dos:
   - Dos llamadas sin respuesta → mensaje del paso 3, a la hora siguiente: "[Nombre], hablando con varios gerentes de ISPs en [evento o ciudad] me salió el nombre de ustedes. Trabajo con varios ISPs a nivel nacional y en [departamento]. ¿Te puedo llamar ahora?"
   - Pasó a on hold → último toque, al día siguiente. Sin despedida, mantener la cuenta en el radar ("vi que de pronto ahora no es prioridad para ustedes...").
3. Cuando llega un evento con regla, el mensaje queda programado y sale solo. El vendedor lo ve en la lista de programados y lo puede frenar o editar hasta que salga.
4. Un evento sin regla igual se guarda. Así se ve qué eventos llegan y cuántas veces antes de decidir si se automatizan.
5. El vendedor puede apagar una regla en cualquier momento.

## Pieza 3: inteligencia y estrategia
La herramienta le dice al vendedor qué funciona y qué no para que le respondan. Arranca con los mensajes que acompañan las llamadas (el paso 3 después de llamadas sin respuesta, "¿te puedo llamar ahora?"); los seguimientos entran después.

1. Lee los mensajes guardados de la lista de trabajo y sus respuestas. Nada más.
2. Le muestra al vendedor qué mensajes recibieron respuesta y cuáles no, y qué tienen en común los que sí: largo, si nombran la ciudad o la empresa, si piden llamada o reunión, a qué hora y qué día salieron.
3. Cada hallazgo va con su número ("7 de 12 contestaron"). Si el número es chico, lo dice y no lo presenta como conclusión.
4. Con eso propone qué cambiar: una plantilla nueva, otra hora de envío, otra regla. El vendedor decide; la herramienta no cambia nada sola.
5. Cuando una propuesta se aplica, la herramienta mide si mejoró la respuesta frente a lo que había antes.

## Pieza 4: campañas ("escribirle a una lista")
Para conseguir el número del gerente cuando solo se conoce el del conmutador. En pantalla no se dice "campaña": es "escribirle a una lista", un asistente de tres pasos.

1. ¿A quién?: la lista en CSV (empresa, teléfono, ciudad, departamento; nombre opcional). Los números entran a la lista de trabajo para que su respuesta se guarde. Se descartan los repetidos y los que ya están en otra lista que se está enviando, cada uno con su motivo.
2. ¿Qué le dices?: texto 1 y texto 2. Con dos, la lista se baraja y se reparte mitad y mitad. Con uno, todos reciben el texto 1.
3. ¿Cada cuánto?: rápido (5 a 10 min), normal (10 a 20) o lento (20 a 40), cada uno con su hora estimada de fin. Cada mensaje sale tras una pausa al azar dentro de ese rango y dentro del horario.
4. Lo que está corriendo se ve en Inicio: avance, próximo envío, pausar o cancelar, y el resultado en una frase ("Texto 1: 5 de 40 dieron número. Texto 2: 9 de 41."). Con menos de 10 envíos por texto dice que aún son pocos; con 10 o más y 10 puntos de diferencia dice cuál va ganando, aclarando que no es un test estadístico. Debajo, los números conseguidos para copiar.
5. Si el contacto escribe antes de su turno, su mensaje no sale. Si fallan 5 envíos seguidos, se pausa sola y lo avisa. El celular se detecta solo en la respuesta y el vendedor lo puede corregir en el chat.

## Frenos
- Si el contacto escribe, se cancela todo lo programado para él.
- Una misma regla sale una sola vez por contacto en cada ciclo.
- Si la cuenta dijo que no o está fuera de ICP, no sale nada.
- Solo de lunes a viernes, de 8:00 a 18:00, máximo un mensaje por minuto.

## Cómo se escriben las plantillas
- De 2 a 4 líneas, con el nombre de la persona.
- Hacen referencia al toque anterior.
- Una sola razón y una sola pregunta.
- Sin precios, sin links y sin preguntas de negocio a una cuenta fría.

## Cómo sabemos que funciona
- Cuántos mensajes salieron por evento y cuántos a mano.
- Tasa de respuesta en 48 horas por regla y por plantilla.
- Cuántos mensajes programados frenó o editó el vendedor, por regla. Una regla que se frena mucho está mal hecha.
- Cuántos eventos llegaron sin regla, por tipo.

## Fuera de alcance
- Construir las conexiones con Granola, Notion, el calendario o el CRM. Cada una entra después, por la misma puerta de eventos.
- Inteligencia sobre los seguimientos y sobre cómo responder a un contacto. Entra después de la parte de llamadas.
- Copia propia del servidor por vendedor.

## Decisiones abiertas
1. ¿La primera conexión real, después de la V0, es el sistema donde el dueño ya registra sus llamadas o Notion (que ya tiene el on hold)?
2. ¿El horario es de 8:00 a 18:00?
