---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# Revisión: fix M-4, notificaciones e invitaciones de reseña con acceso por cuenta

Fecha: 2026-11-03. **Veredicto: APROBADO** (0 bloqueantes, 0 mayores; 3 menores y 4 sugerencias). Nota guardada por el orquestador; el code-reviewer trabaja en solo lectura.

Enlaces:
- Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - notificaciones-acceso-por-cuenta|Fix - notificaciones-acceso-por-cuenta]]
- QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-notificaciones-acceso-por-cuenta|QA - fix-notificaciones-acceso-por-cuenta]] (APROBADO)
- Origen: fila M-4 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - pedidos-acceso-por-cuenta|Revisión - pedidos-acceso-por-cuenta]]
- ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]]
- Proyecto: [[KOC]]

Código revisado: worktree `worktrees/backend-notificaciones`, rama `fix/notificaciones-acceso-por-cuenta`, base 027c636 (PR #236), sin commit.

## Evidencia

| Comprobación | Resultado |
|---|---|
| `git diff` (+96/-10 en 2 archivos) y test nuevo (269 líneas, 8 pruebas) | leído completo |
| `dotnet test --filter NotificacionesAccesoPorCuentaTests\|PedidoAccesoPolicyTests` | 18/18 |
| Comparación con `DenegarListado` de `TiendaController.cs:100-119` | idéntica en orden, motivos, registro y respuesta |
| Suite completa y escáner | cifras de QA (769/0/11; 0 hallazgos) |

## 1. Acceso por cuenta y coherencia con E-3

- **Orden:** `DenegarPorCuenta` (`ClienteController.cs:4569-4592`) es la primera sentencia de los 5 endpoints (4605, 4638, 4673, 4693, 4713). Una denegación no lee ni escribe datos ni avisa por SignalR.
- **Regla:** misma política, denegación canónica y registro que E-3. El `sub` sale solo del JWT de acceso validado.
- **Lecturas:** filtro por fila con `EsPropietario` en 4612 y 4645.
- **Mutaciones:** los SP filtran por `CODIGO_ID` + `CLIENTE_ID` (`CD_Pedidos.cs:763`, `811`, `853`), así que lo ajeno equivale a lo inexistente.
- **Verbo:** los 5 son `[HttpPost]` y no hay rutas alternativas.
- **Riesgo residual:** la colisión de clave entre dos cuentas (R-1, condicionada a m-5), el mismo riesgo que ya tiene E-3.

## 2. B-1: pasar el `sub` al SP
Hoy los seams y el aviso SignalR reciben el `CLIENTE_ID` del request, como fija el ADR 017 para E-3 (3.1.2, paso 4).
- **Formato distinto del mismo teléfono:** falla cerrado.
- **Colisión de clave entre dos cuentas reales:** una mutación alcanzaría la otra cuenta.

Pasar el `sub` lo cierra. No es obligatorio antes del merge, pero sí antes de producción si m-5 encuentra colisiones. Se recomienda hacerlo ya y llevarlo después a E-3, E-4 y E-5.

## 3. Seams y tests
- **Seams:** `internal static`, inicializados con las mismas clases de antes y restaurados en `TestCleanup`. Son seguros mientras MSTest no ejecute en paralelo (deuda S-3 del ADR 017).
- **Tests:** la matriz es completa y QA demostró que fallan sin la guarda (6 de 8). Huecos menores: S-1 a S-3.

## 4. H-1 SemVer
- **Lo que hay publicado:** la 1.2.1. La 2.0.0 (#236) y la 2.0.1 van en el mismo tren, así que frente a lo publicado el salto ya es MAYOR.
- **Fallo:** `README.md:10` llama a la 2.0.1 "parche compatible", lo que contradice `README.md:7`. Además, el contrato público no lista los 5 endpoints.
- **Preferente:** integrarla en la 2.0.0, como se hizo con la 1.3.0.
- **Alternativa:** mantener la 2.0.1, corrigiendo el texto y atándola al despliegue de la 2.0.0. Si la 2.0.0 saliera sola, este cambio pasaría a 3.0.0.

## 5. H-2 `NotificationsHub`
- **Problema:** `Hubs/NotificationsHub.cs:45-63` toma el grupo de la cookie `CLIENTE_ID` o de la query `clientId`, no del JWT.
- **Severidad: Menor y latente.** La tienda no emite principal (Forms sin `SetAuthCookie`; `Startup.cs` sin autenticación OWIN), así que `[Authorize]` probablemente rechaza todas las conexiones: falla cerrado. Por eso es probable que el aviso en tiempo real no funcione hoy para nadie.
- **Si en staging el hub conecta, pasa a Mayor.**
- Además, `Startup.cs:41` fija `EnableDetailedErrors = true`.

## Hallazgos

| ID | Severidad | Archivo:línea | Hallazgo | Solución |
|---|---|---|---|---|
| R-1 (B-1) | Menor | `ClienteController.cs:4611, 4644, 4680, 4700, 4720` (avisos en 4683, 4703, 4723) | El SP y el grupo SignalR reciben el `CLIENTE_ID` del request, no el `sub`. Con una colisión de clave (m-5), se alcanzaría la otra cuenta. | Pasar `sub` a los 5 seams y a `NotificarCambioProvider`, con el assert de S-1. Llevarlo también a E-3, E-4 y E-5. |
| R-2 (H-1) | Menor | `README.md:10` (y `:5`, `:8`) | "Parche compatible" contradice la política; el contrato público no lista los 5 endpoints. | Integrar en la 2.0.0 (preferente) o corregir el texto y atar el despliegue. Antes del merge. |
| R-3 (H-2) | Menor (Mayor si el hub conecta) | `Hubs/NotificationsHub.cs:8, 16-28, 45-63`; `Startup.cs:41` | El grupo sale de la cookie o la query; `EnableDetailedErrors = true`. | A Pendientes: verificar en staging, derivar el grupo del `sub` validado y desactivar los errores detallados en producción. |
| S-1 | Sugerencia | `NotificacionesAccesoPorCuentaTests.cs:224-231` | El test de formato no comprueba el id que llega al SP y no cubre las mutaciones. | Assert sobre `_llamadas`; repetirlo en `MARCAR_TODAS` y `ELIMINAR`. |
| S-2 | Sugerencia | `NotificacionesAccesoPorCuentaTests.cs:162-178` | La matriz no incluye firma inválida ni token `refresh`. | Añadirlos. |
| S-3 | Sugerencia | `NotificacionesAccesoPorCuentaTests.cs:248-267` | La notificación ajena solo se prueba en `MARCAR_LEIDA`. | Repetirlo en `ELIMINAR`. |
| S-4 | Sugerencia | `ClienteController.cs:4569-4600` frente a `TiendaController.cs:73-119` | La guarda E-3 está duplicada en dos controladores. | Helper compartido en `Infrastructure`. |

## Pendiente antes de producción
- m-5: si el `SELECT` de colisiones encuentra alguna, R-1 pasa a obligatorio.
- Staging: el aviso SignalR tras una mutación propia y el comportamiento real de `[Authorize]` en el hub (R-3).
- R-2 corregido antes del merge.

## Límites
Sin BD, IIS ni staging. Los SP se revisaron por lectura y se simulan con seams; el comportamiento de `[Authorize]` se dedujo de la configuración. El frontend solo se leyó.

## Ronda 2 (2026-11-03): APROBADO

0 bloqueantes, 0 mayores. Evidencia propia del reviewer: `git diff`, `git status` y `dotnet test --filter NotificacionesAccesoPorCuentaTests` (8 de 8). La suite completa (769/0/11) y el `SELECT` en la BD de dev son cifras de QA (sección "Ronda 2" del [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-notificaciones-acceso-por-cuenta|QA]]).

| ID | Estado | Evidencia (archivo:línea) | Nota |
|---|---|---|---|
| R-1 | Resuelto | `ClienteController.cs:4611, 4644, 4680, 4700, 4720` (y avisos en 4683, 4703, 4723) | Reciben `sub`. El `CLIENTE_ID` del request solo se compara en `DenegarPorCuenta`. QA: 0 filas que solo coincidan tras normalizar, así que nadie pierde notificaciones antiguas. |
| R-2 | Resuelto | `README.md:5, 8, 10` | Integrado en la 2.0.0, sin menciones a la 2.0.1. Los 5 endpoints aparecen en el contrato público. |
| S-1 | Resuelto | `NotificacionesAccesoPorCuentaTests.cs:224-242` | Cubre los 5 endpoints y comprueba el `sub` que llega al SP y al aviso. Fallaba con la ronda 1 (5 de 5). |
| S-3 | Resuelto | `NotificacionesAccesoPorCuentaTests.cs:260-294` | La notificación ajena se prueba en `MARCAR_LEIDA` y en `ELIMINAR`. |
| Nuevos | Ninguno | diff de la ronda | Solo se cambia el identificador en 8 llamadas. |
| N-1 (QA) | Informativo | BD de dev | 32 filas huérfanas, que ninguna sesión puede ver. Limpiarlas aparte. |
| Abiertos | Pendientes | — | R-3 (`NotificationsHub`), S-2, S-4 y R-1 en E-3, E-4 y E-5. Solo en staging: conteo de `APP_CLIENTE_REVIEW_INVITACION_WEB` (no existe en dev) y aviso SignalR real. |
