# EquipoDev-Memoria

Bóveda Obsidian para notas personales y memoria compartida de proyectos. Entrar por [Inicio](Inicio.md) o [GeboArt.Dev](Proyectos.md).

La documentación de AgendyDB, Equipo-Dev, Kelor y Municipalidad se adaptó físicamente a la [estructura común](<GeboArt.Dev/Estructura de proyectos.md>). Sus índices agrupan todas las notas y recursos por categoría; módulos y versiones se mantienen como subcarpetas. Las [plantillas](Palantillas.md) sirven para notas nuevas.

AGENTS.md y CLAUDE.md remiten a una [guía única](<GeboArt.Dev/Guía de trabajo para agentes.md>). Los clientes externos necesitan acceso y configuración propia; su consulta efectiva, Obsidian visual y MCP no se han probado.

## Versionado del proyecto

**Versión de EquipoDev-Memoria:** `0.1.0` (línea base local, aún no publicada).

**Fecha de actualización:** 2026-10-28

Este README es la fuente canónica de la versión del proyecto. Se aplica la [norma global SemVer](<GeboArt.Dev/Decisiones/Decisión - versionado semántico global.md>): MAYOR por incompatibilidades, MENOR por capacidades compatibles y PARCHE por correcciones compatibles sobre un contrato estable. Durante `0.y.z`, se incrementa MENOR por nuevas capacidades o rupturas y PARCHE por correcciones compatibles.

El contrato público comprende los puntos de entrada de agentes, la guía común, las rutas de navegación, los metadatos requeridos y los comandos documentados de las herramientas de esta bóveda.

### Historial del proyecto

| Versión | Fecha | Cambio |
| --- | --- | --- |
| 0.1.0 | 2026-10-28 | Línea base local inicial del proyecto, aún no publicada; adopción de SemVer y documentación de su versión y contrato en el README. |

## Validación de la adaptación

Python 3.10 o superior, sin dependencias externas, desde esta raíz:

```powershell
python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py validate --root .
python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py"
```

El mapa de `Validacion/Adaptacion/mapa.json` registra origen, destino, hashes y transformaciones reversibles. La línea base se capturó antes de mover; `originales.zip` conserva los bytes completos. El validador comprueba contenido, recursos, destinos y regresiones de enlaces. `resultado.json` distingue referencias pendientes anteriores de fallos nuevos. No volver a ejecutar `plan` ni `apply` sobre la migración realizada.

La evidencia de fase 1 permanece intacta en `Validacion/`; sus comandos y reservas corresponden a las rutas anteriores y no validan el estado posterior a la migración. El validador fase 2 es el vigente. No se configuraron clientes externos ni se modificó `.obsidian`.

Las comprobaciones de enlaces son estáticas: no verifican anclas, HTML ni referencias Markdown indirectas. Las fechas y aprobaciones históricas se conservan; no representan validación actual del software documentado.

## Referencia técnica

Las funciones siguientes están en `GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py`.

| Entrada | Responsabilidad |
| --- | --- |
| `plan(root)` | Captura la línea base y prepara mapa, respaldo y transformaciones reversibles; rechaza una línea base existente. |
| `apply(root)` | Aplica el mapa tras comprobar hashes, colisiones y límites de rutas; no debe repetirse sobre una migración ya aplicada. |
| `validate(root)` | Comprueba destinos, contenido reversible y regresiones de enlaces; escribe el resultado y determina el código de salida. |
| `link_spans(text)` / `resolve(source, kind, raw, names)` | Extraen enlaces fuera de bloques de código y resuelven destinos locales, distinguiendo referencias externas. |

Las pruebas están en `Herramientas/test_adaptar_documentacion.py`; las cinco pruebas de la fase anterior se conservan en `Herramientas/test_validar_memoria.py`.
