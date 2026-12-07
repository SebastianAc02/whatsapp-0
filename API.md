# API de whatsapp-0

Contrato de lo que este proyecto expone a otros proyectos-agente. Protocolo: `../coach-0/.claude/rules/sincronizacion.md` (pull, no push; todo cambio de ruta sube versión y va al changelog).

**Versión del contrato: v1** · Última actualización: 2026-12-07

## Qué es
Herramienta de automatización de WhatsApp para vendedores B2B. Ver `CLAUDE.md`.

## Cómo consumir
Read directo a las rutas de abajo, relativas a la raíz de `whatsapp-0`. El consumidor no edita.

## Endpoints estables
| Endpoint | Ruta | Qué contiene |
|---|---|---|
| Estado | `ESTADO.md` | Fase, siguiente tarea, decisiones abiertas y desviaciones |
| Negocio | `docs/negocio.md` | Qué hace el producto y qué queda fuera |

## Estable vs volátil
- Estable: las 2 rutas de la tabla.
- Interno, no expuesto: `CLAUDE.md`, `docs/implementacion.md`, `docs/plan.html` y el código.

## Changelog
| Fecha | Versión | Qué cambió |
|---|---|---|
| 2026-12-07 | v1 | Primera versión |
