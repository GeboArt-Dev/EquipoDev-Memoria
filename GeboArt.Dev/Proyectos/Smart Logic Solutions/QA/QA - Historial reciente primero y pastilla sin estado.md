---
tags: [smart-logic-solutions, qa]
---
# QA - Historial reciente primero y pastilla sin estado (v2.10.2)

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]]
Rama: `fix/historial-sin-estado` (sin commit, sobre development v2.10.1). Worktree `.claude/worktrees/historial-sin-estado`.

## Ejecucion
| Suite | Resultado |
|---|---|
| `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot` | 390 aprobadas, 0 fallidas |
| MSBuild Debug `SLS_MVC.sln` | OK, 0 errores |
| Suite C# (`WhatsAppUnitTests.exe`, csc con la lista del CI) | 1821 aprobadas, 0 fallidas |
| `Test_Notas*` con VERSION y AppVersion en 2.10.2 (emulando el bump del CI) | OK: Notas 001, 002 y 003 en PASS |

VERSION y Web.config se restauraron a 2.10.1 tras la prueba (git diff vacio sobre ambos). README declara 390 de JS = numero real.

## Verificacion de criterios
| Criterio | Test asociado | Resultado |
|---|---|---|
| Con historial y sin chip de estado: pastilla gris `wa-chip--gris wa-chip-btn` "Historial" + `fa-circle-info`, title "Ver historial", aria-label "Ver historial de la factura <n>", mismo `data-wa-traza`/`data-wa-origen` | wa-chips: "htmlChipHistorialNeutro..."; wa-chips: htmlColumna cargando/error/sin; wa-api: "Con historial pero sin chip de estado..." | OK |
| Sin id valido (null, 0, abc, vacio) no se dibuja boton | wa-chips: htmlChipHistorialNeutro y "htmlColumna ... sin id no hay boton" | OK |
| Solo marca/comprobante: conserva ese chip y agrega la pastilla neutra (1 solo `data-wa-traza`) | wa-api: "Solo marca o comprobante..."; wa-chips: "htmlColumna: solo marca/comprobante..." | OK |
| Facturas API: sin boton antiguo en acciones cuando la celda lleva pastilla (`historialEnChip` true con modo ok + CODIGO_ID, con o sin chip) | wa-api: "Chip con orden del bot..." (true con y sin orden) | OK |
| Facturas API: sinPermiso, error, cargando o sin CODIGO_ID: ningun boton dentro de la celda; `historialEnChip` false | wa-api: "Con historial pero sin chip..." y asercion de `historialEnChip` | OK |
| Facturas API sin chip, sin marca, sin comprobante y sin id: "—" accesible; No aplica / Por recibir sin boton | wa-api: "Delivery ya recibida..." y "Sin chip (No aplica, Por recibir)" | OK |
| Consulta WhatsApp (`htmlColumna`) conserva la pastilla neutra en carga y error (aceptado) | wa-chips: htmlColumna cargando/error | OK |
| Otras pantallas sin cambio (Envio Nacional `Home_A_F_E_Consulta.js:133`, Listas `WA_Listas.js:135`, `botonTraza` intacto y exportado) | wa-chips: botonTraza existentes (sin cambios) + revision de codigo | OK |
| Historial: dias del mas nuevo al mas antiguo y, dentro del dia, hora mas reciente primero, aunque llegue desordenado | wa-traza: "Orden del historial: dias de mas reciente a mas antiguo..." y las dos aserciones actualizadas | OK |
| Empates de hora: primero el ultimo registrado | wa-traza: "los empates de hora muestran primero el ultimo registrado" | OK |
| Mezcla de eventos y cambios de estado en el mismo orden | wa-traza: "Los cambios de estado de la factura se muestran como eventos y se mezclan" | OK |
| "Historial parcial" debajo de la linea de tiempo (Entrega Domicilio, Envio Nacional, API) | wa-traza: "Historial parcial: la franja va debajo..." (htmlTraza y origen ENVIO) | OK |
| Boton de salto renombrado "Ir al evento mas antiguo" y apunta al ultimo `.tz-evento` | wa-traza: pestanas; `irAlUltimo` (WA_Panel.js:433) toma `.last()` = el mas antiguo | OK |
| Conector vertical: `.tz-evento:last-child::before {display:none}` sigue valido (el ultimo es ahora el mas antiguo); un `<ol>` por dia | revision de CSS (WhatsAppBot.css:67-68) + conteo de `<h3 class="tz-dia">` en el test de orden | OK |
| Novedades internas + clave del aviso `2026-12-v2102` | node Tests/Notas + C# Notas 001/003 | OK |

## Cobertura de llamadores del Historial
- Unico renderizador: `WA_Traza.htmlEventos` (WA_Traza.js:467). Lo alcanzan `htmlTraza` (Entrega Domicilio y modo completo), `htmlTrazaSoloEstados` (Envio Nacional via `Historial_Envio`, Facturas API via `Historial_Api`/`filasBandeja`) y el cambio de pestana `WA_Panel.js:428`. `WA_Panel.js:188` es el unico consumidor de `htmlTraza`.
- No hay otro consumidor de `Historial_Envio`/`Historial_Api`/`Traza` fuera de `WA_Panel.js` (URLs en `_ConfiguracionRutas.cshtml`, endpoints en `WhatsAppBotController.cs`). `htmlFranjas` solo se llama desde `htmlTraza` (con `sinParcial=true`).
- `unir()` sigue ascendente; el orden descendente se aplica solo al dibujar. Todos los caminos pasan por el reordenamiento.

## XSS
`htmlChipHistorialNeutro` escapa `codigoId` y `nFactura` con `esc` (test con `"><img src=x onerror=...>` en wa-chips y wa-api: sin `<img`). `origen` solo admite `ENVIO`/`API` (lista blanca). El orden no cambia el escapado de `htmlEventoUno` (test existente de escapado sigue en verde).

## Bugs encontrados
Ninguno bloqueante ni mayor.

| ID | Severidad | Descripcion |
|---|---|---|
| M-1 | Menor | `htmlEventos` ordena con `Date.parse(iso)` (igual que `unir`); un `FechaUtc` sin `Z`/offset se interpreta como hora local del navegador, mientras `partesRD` lo trata ya como hora RD. Solo afectaria si el servidor serializara fechas sin Kind UTC; hoy no se observa. Esperado: mismo criterio en orden y agrupacion de dia. |
| M-2 | Menor | Facturas API en modo sinPermiso/error/cargando conserva el boton antiguo en la columna de acciones (solo se omite en modo ok). Coherente con el alcance pedido ("sin boton en la celda"), pero el boton cuadrado sigue visible en esos estados. |
| M-3 | Menor (informativo) | El README declara "Decision de diseno: el conector no cambia", correcto, pero no hay test automatizado del CSS del conector con el orden invertido; se cubre en la lista manual. |

## Lista manual en navegador (pendiente)
1. Entrega Domicilio: factura con historial y sin chip (sin orden del bot): aparece pastilla gris "Historial" con icono de info; clic abre el modal; Tab muestra foco visible y Enter/Espacio abre; lector anuncia "Ver historial de la factura <n>".
2. Entrega Domicilio: factura solo con marca o comprobante: chip existente + pastilla gris debajo; no hay boton cuadrado de reloj.
3. Entrega Domicilio en carga y en error: pastilla gris visible y operativa (aceptado).
4. Facturas API: Delivery recibida sin orden del bot: pastilla gris; la columna de acciones no repite el boton. Con orden y chip: pastilla combinada sin cambios.
5. Facturas API: usuario sin permiso de coordinacion y fila en error: "—" en la celda, sin pastilla.
6. Factura Delivery pendiente ("Por recibir") y Envio ("No aplica"): sin pastilla.
7. Envio Nacional, Mensajero, Empresa anticipo, Listas por ruta y Opciones > Bot WhatsApp: botones Historial sin cambios.
8. Modal Historial (Entrega Domicilio, Envio Nacional, Facturas API): ultimo dia arriba, hora mas reciente arriba dentro del dia; eventos con misma hora: el ultimo registrado arriba.
9. Modal: linea vertical continua entre nodos, sin tramo colgando bajo el ultimo (mas antiguo) evento; en pantallas estrechas (< 576 px) tambien.
10. Modal con historial parcial: aviso "Historial parcial" al final, bajo la lista; el aviso de "solo eventos mas recientes" sigue arriba.
11. Pestanas Todo / Estados / WhatsApp mantienen el orden descendente; "Ir al evento mas antiguo" desplaza y enfoca el ultimo de la lista.
12. Contraste de la pastilla gris y hover (#e5e7eb) legibles; objetivo tactil >= 44 px; zoom 200% sin recortes.
13. Campana de Novedades: aparece como nueva (clave `2026-12-v2102`) solo para usuarios Interno; textos de la nota legibles.

## Veredicto
**APROBADO** - 390 node y 1821 C# en verde, 0 fallos; 0 bloqueantes, 3 menores; pendiente lista manual en navegador.
