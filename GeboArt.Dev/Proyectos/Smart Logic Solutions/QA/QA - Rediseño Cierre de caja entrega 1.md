---
tags: [Smart Logic Solutions, qa]
veredicto: APROBADO
---
# QA - Rediseño Cierre de caja, entrega 1 (issue #136, ADR 015, migración 040)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Fuentes: [[Spec - Rediseño Cierre de caja]] · [[ADR 015 - Rediseño Cierre de caja]] · [[Dev - Rediseño Cierre de caja backend]] · [[Dev - Rediseño Cierre de caja frontend]]
Worktree `D:\GeboArt.Dev\SLS-wt-136b`, rama `feat/136-rediseno-cierre`, sin commit. Bases LocalDB desechables restauradas desde una copia con 031-040 aplicadas y eliminadas al terminar.

## Veredicto: APROBADO (revalidado tras correcciones; la primera ronda fue RECHAZADO)

0 bloqueantes, 2 hallazgos Medios (B-1, B-2), 3 Bajos (B-3 a B-5). El contrato backend-frontend coincide de punta a punta en lo crítico (verificado con JSON real del controlador pasado por el JS real) y el conteo ciego no filtra dinero. Se rechaza por B-1 (viola RN-2) y B-2 (criterio HU-5 sin cubrir, cuenta como FALLA). Ambos son cambios pequeños del frontend; resueltos, queda APROBADO sin repetir el resto.

## Ejecución

| Verificación | Resultado |
|---|---|
| MSBuild `SLS_MVC.sln` Debug | OK, sin errores |
| `DbMigrator validate` | OK (040 con su down) |
| Tests C# (`WhatsAppUnitTests.exe`, compilados como en CI, incluye `RedisenoCierre040Tests.cs`) | 2373 aprobados, 0 fallidos |
| Tests JS (mismas carpetas que CI, `node --test`) | 750 de 752: los 2 fallos son CT7 y CT8 de `cierre-caja-contrato-real.test.js` (mis pruebas nuevas, ver B-1 y B-2). Los 744 del dev en verde |
| Integración C# `ejecutar_035.ps1` (capas 035 y 040) | 53 OK, 0 fallas |
| `035_conteo_ciego_qa_integracion.ps1` | 17 comprobaciones, 0 fallidas (concurrencia incluida) |
| Casos SQL 040 | 52 en verde |
| Casos SQL 031 / 033 / 034 / 035 (con envoltorio de desglose) | 107 / 68 / 84 / 71 en verde |
| Migración 040: up, up repetido (0 aplicadas), down, up | OK; esquema tras el segundo up idéntico (hash de definiciones de 288 objetos); el down quita los 7 objetos nuevos y restaura los 9 SP |
| Down con desgloses registrados | Se detiene en la compuerta 51347 (el historial queda marcado `Fallida`, comportamiento del motor) |
| `VERSION` y `Web.config` | Intactos (2.16.1 en ambos) |
| Tests fijando versión | No: la nota se busca por contenido y se usa `notaVigente` |
| Nota 2.17.0 (Interno) | Válida con `validar-nota.mjs --audiencia usuario --proyecto "Smart Logic Solutions"` (0 infracciones); clave `2026-12-v2170` en `Tutor.js` y su test |
| README | Entrada v2.17.0 presente. **Desactualizado**: sigue diciendo 2364 pruebas en las líneas 69 y 219 (real: 2373); faltan las secciones `📦` y `🔧` de la feature (B-3) |

## Contrato punta a punta (JSON real → JS real)

Respuestas capturadas con `ConteoCiegoCapasIntegracion` y guardadas como fixtures en `Tests/CierreCaja/contrato/`; probadas en `Tests/CierreCaja/cierre-caja-contrato-real.test.js` (CT1-CT8).

| Contrato | Backend emite | Frontend lee | Estado |
|---|---|---|---|
| Generar ciego: `transferencias {total, cantidad, porEstado{confirmadas, anterioresAlCambio}, items[], error}` | `Cierre_CajaVista.cs:128-165` | `Cierre_Caja.js:507-523`, `Cierre_Caja_Transferencias.js:54-57` | Coincide (también con `{error:"LISTA_NO_DISPONIBLE"}`, que bloquea ④ vía `transferenciasOk`) |
| Items: `nFactura, cliente, mensajero, horaRecepcion, monto, estadoConfirmacion, confirmadoPor, confirmadoEn, comprobanteId` | idem | `Transferencias.js:80-90` | Coincide, salvo `comprobanteId` que nadie lee (B-2) |
| Revelado/guardado: `conteo.primero/actual/correcciones[].antes\|nuevo.desglose[{valor,cantidad,subtotal}]` | `Vista.cs:230-241` | `Contador.desdeDesglose`, `Reglas.modeloConteo`, `Ticket.htmlConteo` | Coincide; Σ valor×cantidad = efectivo; ticket imprime «2,000 x 5 = 10,000.00» |
| Confirmar/Corregir `{fecha, denominaciones:[{valor,cantidad}], efectivo}` | `Cierre_Caja_Conteo_Solicitud` (`Valor`, `Cantidad`, `Efectivo`) | `Cierre_Caja.js:826` (JSON por `postJson`) | Coincide (el binder JSON es insensible a mayúsculas) |
| Guardar/Rehacer: `denominaciones` solo si se cambió el conteo; `fisicoTransferencia` ignorado | `Cierre_Caja_Solicitud.Denominaciones` | `Cierre_Caja.js:1293-1302` | Coincide; Rehacer de un cierre sin conteo previo sigue permitido (SQL `Rehacer:162-165`) |
| Detalle: `conteo` con desglose, `desgloseDisponible`, `desgloseNoDisponible` | `Vista.cs:386-390` | El JS recalcula la disponibilidad desde el propio desglose (`Reglas.js:871`) | Coincide en efecto; ver B-4 |
| Verificar: `grupos{suman,porConfirmar,noRecibidas,anuladas}`, `items[].grupo/hora/comprobantes[{comprobanteId}]/acciones`, `puedeConfirmar` | `Vista.cs:171-211` | `Transferencias.js:106-150` | Coincide, salvo `monto`/`total` null (B-1) |
| Ruta `Cierre_Caja_Transferencias_Verificar` | `_ConfiguracionRutas.cshtml:286` | `Transferencias.js:196` | Coincide; el enlace de comprobante usa `whatsapp_bot.comprobante` (línea 39) que existe |
| Torre: `ENVIOS_HOY`/`MENSAJEROS_HOY` `decimal?` | `Dashboard_Administrativo.cs:19-21` | `Dashboard.js:44-67` | Coincide; ambas tarjetas muestran «Se verá al confirmar el conteo» a ciegas (sin llamar a `TC_Contar`) |

Conteo ciego: en el JSON de Generar a ciegas no existen claves de efectivo esperado, total, diferencia, lectura, dinero de mensajeros, disponible ni `selloTotales`; los items de transferencias no traen `total`, `pago`, `pendiente` ni efectivo; Verificar no tiene columnas prohibidas (CAP35-1, 1b, 1c y CT1/CT6). `TOTAL_SISTEMA` de `sp_Cierre_Caja_Transferencias` no sale al JSON.

## Tabla de verificación (criterios de la entrega 1)

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-1 apertura con hoy, cambio de fecha, Actualizar sin «Generar» | `cierre-caja-pantalla` P13-P15 | OK |
| HU-1 sin datos «—», error con Reintentar, fecha sin facturas | `cierre-caja-pantalla` P2, P15; `cierre-caja-rediseno` | OK |
| HU-2 orden de secciones, desbloqueo, resumen antes y después, móvil | `cierre-caja-rediseno`, P16 (estático; no se probó en viewport real) | OK |
| HU-3 suma 21,623.00, 10 denominaciones, sin total a mano, cantidad inválida, efectivo cero | `cierre-caja-contador`; casos SQL 040 D2; CAP35-24..28 | OK |
| HU-4 desglose del primer conteo, corrección antes/después inmutable, ticket, Rehacer, cierres anteriores | casos 040 D3-D6, D9; CAP35-33b, 36b, 39; CT3-CT5 | OK |
| HU-5 precarga, Σ lista = total, pago mixto, sin transferencias, servidor manda, fallo de lista | CAP35-1b, 36b; casos 040 D7; CT1-CT2 | OK |
| HU-5 «Lista desplegable» incluye «si tiene comprobante» | CT8 | **FALLA** (B-2) |
| HU-6 nada deducible a ciegas, revelado al confirmar, diferencia del primer conteo | CAP35-1/2/3, 23b, 25b; CT1; casos 040 D3 | OK |
| HU-7 resultado, retiros solo lectura, corregir, guardar con/sin autorización, franja de guardado | `cierre-caja-pantalla` P6-P8; CAP35-29..33 | OK |
| HU-8 ver, rehacer, anular | CAP35-34..36; casos 031/035 | OK |
| HU-10 teclado, 44 px, contraste, `aria-*`, `role=alert`, foco | `cierre-caja-rediseno` (estático) | OK (revisión manual pendiente, ver notas) |
| HU-11 nota 2.17.0 Interno con «Dónde:», clave de Tutor, validador | `Tests/Notas`; validador | OK |
| HU-13 Torre sin recolectado de hoy | CAP35-23b/25b; casos 040 D8 | OK |
| Añadido: «Verificar con el banco» y chip por fila con texto e icono | `cierre-caja-transferencias`; CT6 | OK |
| RN-2 «RD$ 0.00» solo si es un cero real (Verificar con monto null) | CT7 | **FALLA** (B-1) |

## Bugs encontrados

### B-1 (Medio, frontend-dev): monto null se pinta como «RD$ 0.00» en «Verificar con el banco»
- Pasos: abrir «Verificar con el banco» en una fecha con una transferencia del bot con comprobante sin confirmar (grupo `POR_CONFIRMAR`; desviación 2 del backend: `monto` y `grupos.porConfirmar.total` llegan null).
- Esperado: «—» (RN-2, ADR §6.1: nunca un cero de marcador).
- Obtenido: «RD$ 0.00» en la fila y en «Por confirmar: 1 transferencia · RD$ 0.00», porque `formatoMonto(null)` redondea a 0 (`Cierre_Caja_Reglas.js:34,46`). Mostrar un cero en una lista hecha para cotejar con el banco induce a error.
- Dónde corregir: `Cierre_Caja_Transferencias.js:134` (total del grupo) y `:144` (monto de la fila); usar «—» cuando el valor sea null. Reproducir con `node --test Tests/CierreCaja/cierre-caja-contrato-real.test.js` (CT7).

### B-2 (Medio, frontend-dev): la lista de ③ no indica si hay comprobante
- Pasos: cargar una fecha con una transferencia cuyo `comprobanteId` no sea null y desplegar «Ver las N transferencias».
- Esperado (HU-5, «Lista desplegable»): por cobro, la orden, el mensajero, la hora, el monto, quién confirmó y si tiene comprobante.
- Obtenido: el backend envía `comprobanteId` (`Cierre_CajaVista.cs:157`) pero `htmlLista` (`Cierre_Caja_Transferencias.js:77-90`) no lo muestra. CT8 falla.
- Nota: el enlace al comprobante en Verificar sí existe. El permiso de `WhatsAppBot/Comprobante` sigue siendo `FACTURA_DELIVERY_CONSULTAR` hasta la entrega 2 (HU-9), así que quien no lo tenga recibirá 403 al abrirlo; conviene mostrar solo el texto «Con comprobante» en ③ y dejar el enlace donde ya está.

### B-3 (Bajo, qa/frontend-dev): README desactualizado
- `README.md` líneas 69 y 219 dicen 2364 pruebas; el CI ejecuta 2373. Faltan, por regla del flujo, las secciones `### 📦 Nuevas Capacidades y Cambios` y `### 🔧 Referencia Técnica de Funciones y Hooks` de esta feature (tabla `Identificador | Ubicación | Descripción`). No pude editarlo: el entorno bloqueó la escritura del README en esta sesión, queda pendiente para el dev o con permiso del dueño.

### B-4 (Bajo, frontend-dev): comprobación muerta de `vigente.desgloseDisponible`
- `Cierre_Caja.js:125` lee `G.vigente.desgloseDisponible`, pero el backend lo emite en la raíz de la generación (`Cierre_CajaVista.cs:303`, `:389`), no dentro de `vigente` (el ADR §5.1 decía `vigente.desgloseDisponible`). Sin efecto hoy porque `desglose` es null en cierres anteriores y `base` ya queda null. Quitar la línea o leer `G.datos.desgloseDisponible`; el backend puede dejarse como está.

### B-5 (Bajo, frontend-dev): la nota 2.17.0 promete «por confirmar» que ③ no muestra
- «Las transferencias llegan ya cargadas y marcadas como confirmadas o por confirmar» (`Notas_Version.js`): en la entrega 1 ③ solo muestra «Confirmada» y «Registrada antes del cambio»; «Por confirmar» solo sale en «Verificar con el banco». Ajustar el texto a «confirmadas o registradas antes del cambio» (y la línea del Tutor). La nota es válida para el validador.

## Informativos
- Visual Definition of Done: comprobado solo de forma estática (iconos Font Awesome con `aria-hidden`, chips con icono y texto, `placeholder-glow`, `aria-disabled`, `role=alert`, `aria-live`, `prefers-reduced-motion`, `:focus-visible`, `offcanvas` móvil, sin gráficos por decisión del ADR §2.9). No se verificaron 360/768/1280 px ni contraste en navegador: la revisión manual sigue pendiente (frontend-dev lo declaró) y conviene hacerla en development tras desplegar.
- `legacy-scan` de los JS tocados no se ejecutó (la herramienta no está en el repositorio ni en el entorno).
- El workflow `backend-iis-deploy.yml` cambió una sola línea (añade `RedisenoCierre040Tests.cs` a la compilación de pruebas), correcto.
- Antes del PR conviene `git pull --tags`: el worktree parte de v2.16.1 y la migración 040 sigue libre.

## Pruebas añadidas por QA
- `Tests/CierreCaja/cierre-caja-contrato-real.test.js` (CT1-CT8) y fixtures reales en `Tests/CierreCaja/contrato/` (6 JSON). CT1-CT6 pasan; CT7 y CT8 fallan hasta corregir B-1 y B-2 (el CI de Node los recoge por el patrón existente).

## Qué corrige cada dev
- frontend-dev: B-1, B-2, B-4, B-5 y las secciones/recuento del README (B-3).
- backend-dev: nada bloqueante. Opcional: emitir `vigente.desgloseDisponible` si se prefiere cumplir el ADR al pie de la letra.

## Revalidación (segunda ronda)
- Suite JS completa: 752 de 752 en verde, con CT7 y CT8 sin modificar (B-1 y B-2 corregidos: `montoODash` y chip «Con comprobante» / «Sin comprobante» en `Cierre_Caja_Transferencias.js`).
- B-4: `Cierre_Caja.js:125` lee ahora `d.desgloseDisponible` además de `vigente`. B-5: nota 2.17.0 y línea del Tutor reformuladas («se ve cuáles están confirmadas», «con su estado»); `validar-nota.mjs` sobre la nota con el texto nuevo: válida, 0 infracciones.
- B-3: README con 2373 pruebas C# (líneas 69 y 219). Se acepta no añadir las secciones 📦/🔧: el README no las usa en las entradas del registro de cambios. C# sin cambios (2373). `VERSION` y `Web.config` intactos.
