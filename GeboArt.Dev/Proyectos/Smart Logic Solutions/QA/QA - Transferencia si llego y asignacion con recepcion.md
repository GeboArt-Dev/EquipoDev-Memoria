---
tags: [smart-logic-solutions, qa]
---
# QA - La transferencia sí llegó (#295) y asignación con recepción (#297)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[ADR 021 - Transferencia si llego y asignacion con recepcion]] · Rama `feat/295-297-transferencia-llego-asignacion-recepcion` (sobre 2.32.1, objetivo 2.33.0) · 16/12/2026

## Ronda 1

### Ejecución
| Prueba | Resultado |
|---|---|
| MSBuild Debug de SLS_MVC.sln | exit 0, sin errores |
| WhatsAppUnitTests.exe (csc con la lista del workflow) | 3305 aprobados, 0 fallidos |
| node --test (carpetas del CI) | 1347 pass, 0 fail |
| `migracion_064.ps1` en LocalDB (copia restaurada de una base con 063) | 18 OK, 0 FALLAS (corrige 11 de delivery y 2 de envíos; down exacto; casos A-01 a A-10: 11 OK) |
| `migracion_065.ps1` en LocalDB (copia con 064 aplicada) | 14 OK, 0 FALLAS (casos S-01 a S-16 y S-20: 25 OK; S-17 Verificar; S-18 concurrencia 1 gana y 1 recibe 51439; down con registros se detiene con 51448) |
| Navegador en development (Q-5) | No ejecutada: las migraciones aún no están aplicadas en development |

### Tabla de verificación
| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| #297 Asignar individual una orden FACTURADA/DESPACHADA se rechaza con «no se ha recibido en Recepción» (51436) | A-01..A-10 (064 casos), `AsignacionRecepcion064Tests` | OK |
| #297 Otro estado no asignable (51437); Envíos solo PENDIENTE | A-01..A-10 | OK |
| #297 Reasignar desde EN ALMACEN y flujo #287 siguen funcionando; la masiva y `fn_Factura_Bloqueos_Asignacion` no cambian | casos 064, `Asignacion 064 01..04`, regresión C# 3305 | OK |
| #297 Asignación por escáner y modal individual muestran el aviso (código nuevo en `CODIGOS_BLOQUEO`) | prueba node de Devolucion_Reglas, `HA_Avisar_Asignacion` en Home_Administrativo, F_D y F_E | OK |
| #297 Migración 064 corrige solo ESTADO=0 operativas con asignación, nunca DEVUELTA/ANULADA/FACTURADA/DESPACHADA/PENDIENTE; imprime conteo | A-11, A-12, A-13 | OK |
| #297 Down revierte exacto (huella de tablas) y borra el respaldo; las órdenes cambiadas después no se revierten | A-14a/b/c | OK |
| #297 Las corregidas salen en Consulta | A-15 | OK |
| #295 Solo una N del método vigente (51438 NO_VIGENTE/otra transferencia) | casos S-01..S-16 | OK |
| #295 Solo si la orden no se recibió en caja; recibida da error claro | casos S-01..S-16 | OK |
| #295 Una C nueva vinculada, la N intacta, un solo paso, no se repite (51439) | casos, S-18 | OK |
| #295 Recibir dinero y el cierre ven la transferencia CONFIRMADA y exigen solo el efectivo real | casos, S-17 | OK |
| #295 Motivo 10-500, auditoría `TRANSFERENCIA_SI_LLEGO`, aviso al mensajero tras COMMIT | casos, `SiLlego065Tests`, TU7 | OK |
| #295 Evento E69 grabado en la traza del bot | casos (se inserta); sin prueba ni vista en `WA_Traza.js` | **FALLA** |
| #295 Permiso del servidor (`EsInterno && PuedeConfirmar`, 403 y constancia) | `SiLlego065Tests`, SP 51136 | OK |
| #295 Botón en Recibir dinero (No recibidas), Historial y Verificar; sin permiso texto guía | `si-llego-295.test.js` SL-1..SL-17, `caja-recepcion.test.js` | OK |
| #295 Se quita el texto «anular la confirmación» | SL-13 | OK |
| Notas 2.33.0 y NOVEDADES del Tutor | `Tests/Notas`, suite C# | OK |

### Bugs encontrados
**B1 (Mayor): el evento E69 no se muestra en el historial del bot.**
- Pasos: aplicar la 065, registrar «La transferencia sí llegó» sobre una N y abrir la traza de la orden (WA_Traza).
- Esperado (ADR 021 y decisión del dueño: «evento en la traza del bot», sección Interfaz: «WA_Traza: evento E69»): una entrada legible, por ejemplo «La transferencia sí llegó» con monto, motivo y quién la registró.
- Obtenido: `WA_Traza.js` no tiene la entrada E69 en `CATALOGO` (el último es E68), así que `vistaEvento` pinta «Evento E69» gris, sin detalle, y el tipo no está en `TIPOS_PAGOS`, por lo que tampoco sale en el filtro «Pagos». No hay prueba node que lo cubra. El informe del frontend no menciona `WA_Traza.js`.
- Corrección sugerida (dev): añadir `E69` al catálogo (icono, color, monto, método, motivo ≤500, «Registrado por»), agregarlo a `TIPOS_PAGOS` y una prueba que lo cubra.

**Observaciones (Menor, no bloquean):**
- O1: el permiso de los botones del cliente usa `puedeAsignar_Delivery` como aproximación; el servidor valida de todos modos (aceptable).
- O2: una orden con ESTADO_TEXTO PENDIENTE y ESTADO=0 sigue siendo asignable (igual que la masiva, regla acordada); queda en la revisión manual del ADR.
- O3: antes de producción: copia de seguridad y correr `064_asignacion_recepcion_previa.sql` (la 064 corrige datos).
- O4: la prueba Q-5 en navegador queda pendiente hasta que el dueño apruebe aplicar 064/065 en development.
- O5: README: el dev actualizó versión y conteos; las secciones «Nuevas Capacidades y Cambios» y «Referencia Técnica de Funciones y Hooks» de esta feature las agrega QA al aprobar (no se escriben mientras el veredicto sea RECHAZADO).

### Veredicto ronda 1
**RECHAZADO** (un criterio sin cobertura ni implementación visible: E69 en la traza). El resto del alcance de #297 y #295 pasa. Vuelve a frontend-dev.

## Ronda 2 (16/12/2026)

### Ejecución
| Prueba | Resultado |
|---|---|
| MSBuild Debug de SLS_MVC.sln | exit 0, sin errores |
| WhatsAppUnitTests.exe (csc con la lista exacta del workflow, 72 archivos) | 3306 aprobados, 0 fallidos (incluye `Si llego 065 01..09` y `Asignacion 064 01..04`) |
| node --test (carpetas del CI) | 1349 pass, 0 fail |
| `migracion_064.ps1` en LocalDB (copia desechable restaurada de una base con 063) | 18 OK, 0 FALLAS (imprime 11 de delivery y 2 de envíos; down exacto; casos A-01 a A-10: 11 OK) |
| `migracion_065.ps1` en LocalDB (copia desechable con 064 aplicada) | 14 OK, 0 FALLAS (casos S-01..S-16 y S-20: 25 OK; S-17 Verificar; S-18 concurrencia 1 gana y 1 recibe 51439; down con registros se detiene con 51448) |
| Navegador en development (Q-5) | No ejecutada: 064/065 aún no están aplicadas en development |

Las bases desechables de LocalDB se eliminaron al terminar.

### Verificación de la corrección de la ronda 1
- B1 (E69 en la traza): `WA_Traza.js` tiene `E69` en el catálogo (monto, motivo ≤500, autor) y en `TIPOS_PAGOS`; el SP registra el evento con `monto`, `motivo` y `AUTOR_NOMBRE`; la prueba nueva de `wa-traza.test.js` cubre el título, el escape del motivo y el filtro Pagos. **OK**.
- CSRF: `Caja_Transferencia_Si_Llego` lleva `[HttpPost]` y `[ValidarAntiForgeryAjax]`; los tres clientes (Recibir dinero, Verificar, Historial) envían `RequestVerificationToken`; la prueba C# 09 lo exige. **OK**.
- Botón en Recibir dinero: solo con `puedeSiLlego === true` calculado por el servidor con la TVF. **OK**.

### Tabla de verificación (ronda 2)
| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| #297 Asignar individual (modal y escáner) orden FACTURADA/DESPACHADA se rechaza con 51436; otro estado con 51437 | A-01..A-10, `Asignacion 064 01..04` | OK |
| #297 Masiva, `fn_Factura_Bloqueos_Asignacion`, reasignación desde EN ALMACEN y flujo #287 intactos; Envíos solo PENDIENTE | casos 064, regresión C# 3306 | OK |
| #297 Aviso visible en asignación individual, escáner y Envíos | `Devolucion_Reglas` (node), `HA_Avisar_Asignacion` | OK |
| #297 Corrección de datos solo ESTADO=0 operativas con asignación; nunca DEVUELTA/ANULADA/FACTURADA/DESPACHADA/PENDIENTE; imprime conteo | A-11, A-12, A-13 | OK |
| #297 Down exacto (huella) con respaldo; las cambiadas después no se revierten | A-14a/b/c | OK |
| #297 Las corregidas salen en Consulta | A-15 | OK |
| #295 Solo N del método vigente y solo orden no recibida en caja | S-01..S-16 | OK |
| #295 Una C nueva vinculada, N intacta, un paso, no repetible | casos, S-18 | OK |
| #295 Recibir dinero y cierre ven CONFIRMADA y exigen solo el efectivo real | casos, S-17 | OK |
| #295 Motivo 10-500, auditoría `TRANSFERENCIA_SI_LLEGO`, aviso al mensajero tras COMMIT | casos, `SiLlego065Tests` 03/05/07 | OK |
| #295 Evento E69 en la traza del bot (grabado y visible) | casos S-xx, `wa-traza.test.js` E69 | OK |
| #295 Permiso y antiforgery en servidor (403 con constancia) | `SiLlego065Tests` 07/09, SP 51136 | OK |
| #295 Botones en Recibir dinero, Historial y Verificar; texto guía sin permiso; sin «anular la confirmación» | `si-llego-295.test.js` SL-1..SL-17, `caja-recepcion.test.js` | OK |
| Notas 2.33.0 y NOVEDADES (Tutor) sin fijar versión | `Tests/Notas`, suite C# | OK |

### Visual Definition of Done (revisión estática)
Botón `btn-success` con icono Font Awesome y texto, 44 px; modal de 800 px con motivo obligatorio, etiquetas y mensajes de error de texto (no solo color); la acción deshabilita durante el envío y recarga al terminar; estados vacío/error cubiertos por las pruebas SL. No aplica gráfico analítico nuevo. Verificación en navegador pendiente (Q-5).

### Bugs encontrados
Ninguno nuevo. B1 corregido.

### Observaciones (Menor, no bloquean)
- O1: el permiso en el cliente usa `puedeAsignar_Delivery` como aproximación; el servidor valida.
- O2: una orden PENDIENTE con ESTADO=0 sigue siendo asignable (regla acordada, igual que la masiva).
- O3: antes de producción: copia de seguridad y correr `mssql_database/tests/064_asignacion_recepcion_previa.sql`; la 064 modifica datos.
- O4: Q-5 en navegador queda pendiente hasta aplicar 064/065 en development.
- README: secciones «Nuevas Capacidades y Cambios» y «Referencia Técnica» añadidas (sección 22).

### Veredicto ronda 2
**APROBADO**
