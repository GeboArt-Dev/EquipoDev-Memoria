---
tags: [Smart Logic Solutions, qa]
---
# QA - 290 chips WhatsApp sin cero (2.31.4)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/whatsapp-chips-sin-cero`, cambios sin commit.

| Criterio | Test | Resultado |
|---|---|---|
| Solo chips con conteo > 0 | wa-filtros-ocultar-ceros-290 (1) | OK |
| Chip activo visible aunque sea 0 | (2) + QA (1) | OK |
| «Todas» siempre; al repintar aparecen/desaparecen | (3) | OK |
| Cargando/error no ocultan | (4) | OK |
| Opción solo en WA_Panel; WA_Api sin cambio; sin opción = igual | (5), (7) | OK |
| Accesibilidad intacta (role group, aria-pressed único) | (6) | OK |
| Lógica de filtrado igual | diff: solo `filtroVisible` + `.filter` en `htmlFiltros`; `coincide`/`contadoresDe` intactos; suites previas en verde | OK |
| Novedad 2.31.4, NOVEDADES v2314, README | revisión de diff + tests Notas | OK |
| VERSION/Web.config sin tocar; sin migración | `git diff --stat` vacío | OK |

Casos borde añadidos en `Tests/WhatsAppBot/wa-filtros-ocultar-ceros-290-qa.test.js`: activo que baja a 0 y luego Todas; conteos null/""/"0" ocultos; texto no numérico ("abc") no se oculta (muestra "NaN", comportamiento previo, sin impacto real porque el servidor devuelve enteros); contadores ausentes.

Ejecución como el CI: build Release OK, C# 3277/0, JS (`node --test Tests`) 1291/0 (1288 del dev + 3 de QA).

Bugs: ninguno. Observación menor (no bloqueante): un conteo no numérico se muestra como "NaN"; ya ocurría antes.

Veredicto: **APROBADO**
