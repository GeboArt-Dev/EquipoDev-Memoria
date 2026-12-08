---
tipo: qa
proyecto: Smart Logic Solutions
feature: anticipo-en-liquidacion
fecha: 2026-12-05
veredicto: APROBADO (con compuerta: script SQL en PRUEBA antes de production)
tags: [smart-logic-solutions, qa]
---

# QA - Anticipo en liquidación

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Anticipo en liquidacion|Spec - Anticipo en liquidacion]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004 - Anticipo en liquidacion]] · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Anticipo en liquidacion|UX - Anticipo en liquidacion]]

Rama `development`, cambios sin commit. Fecha 05/12/2026. Rutas relativas al repo `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)`.

## Veredicto: **APROBADO**

Sin defectos Bloqueantes ni Mayores. Compuerta antes de `production` (no antes de commit en `development`): ejecutar `mssql_database/tests/011_anticipo_casos.sql` en PRUEBA (todas las filas de `#R` con OK = 1) y la prueba de concurrencia manual (Q4). Los criterios que solo se pueden probar con base de datos están marcados "pendiente en PRUEBA".

## Ejecución

| Suite | Resultado |
|---|---|
| `MSBuild SLS_MVC.sln /p:Configuration=Debug` | Compila, 0 errores |
| C# `Tests/WhatsAppUnitTests.cs` (csc, igual que el CI) | **85 aprobadas, 0 fallidas** (83 de los devs + 2 de QA) |
| `node --test` Tests/Etiquetas | 28 / 28 |
| `node --test` Tests/Notas | 18 / 18 |
| `node --test` Tests/Liquidacion | 43 / 43 (32 del render + 11 de contratos entre capas, nuevos de QA) |
| Total node | **89 / 89** |
| `DbMigrator validate` | Cubierto por `Test_Anticipo011_Migracion_Consistente` (up/down válidos sin conexión) |
| Q6 `npx modern-web-guidance legacy-scan` | **No ejecutado** (el sistema bloqueó descargar y ejecutar el paquete); pendiente |

Tests que añadió QA: `Test_QA_Anticipo011_Invariantes_Formula` (6,561 combinaciones: saldo >= 0, aplicado <= disponible y <= cargos + deuda, cuadro según signo, nota N1..N12), `Test_QA_Anticipo011_Presentacion_Json_Y_TextosSpec` (JSON PascalCase que lee el render y textos literales de la spec de los casos 1-7, varias deudas, N2, N5, N7, N8 y nota final), ambos en `Tests/WhatsAppUnitTests.cs`; y `Tests/Liquidacion/contratos-capas.test.js` (11 pruebas de contrato por lectura).

## Matriz criterio → evidencia → resultado

| Criterio de aceptación | Evidencia | Resultado |
|---|---|---|
| HU-4 casos 1-7 + deuda sin anticipo, saldo 1,100, arrastre, no cobrar envíos (11 casos de la tabla) | `Test_Anticipo011_Calculo_TablaDeCasos` (WhatsAppUnitTests.cs:1174-1200), `CalculoAnticipo.Calcular` (CalculoAnticipo.cs:28) | OK |
| Fórmula C# = T-SQL | Lectura: `CalculoAnticipo.cs:35-38` vs `fn_Liquidacion_Anticipo_Calcular` (011.up.sql:221-222) y comparación en `sp_Entrega_Liquidacion_Insertar` (:611-616). Igual término a término. Casos SQL en `011_anticipo_casos.sql` Parte A | OK (código) / pendiente en PRUEBA (ejecución SQL) |
| Saldo nunca negativo (HU-5) | `Test_QA_Anticipo011_Invariantes_Formula`; `CHECK (SALDO >= 0)` y B6 (:1061) | OK / pendiente en PRUEBA la secuencia completa |
| HU-1 recarga: monto 0, negativo, vacío, no numérico, > 2 decimales, fecha futura, largos | `Test_Anticipo011_Recarga_Validaciones` (:1396); SP `:1000-1005` | OK |
| HU-1 solo administradores | `Test_Anticipo011_Controladores_Autorizacion_Y_Antiforgery` (:1490): 4 endpoints con `EsAdministrador()`; `Empresa_AnticipoController.cs:68,84,99,127` | OK |
| HU-1 recarga no genera factura ni NCF | `sp_Empresa_Anticipo_Recarga_Registrar` (:983-1030) solo escribe libro y saldo | OK (lectura) |
| HU-2 anular recarga, saldo negativo rechazado (B6) | SP `:1032-1084`; escenario C4 en `011_anticipo_casos.sql:276` | pendiente en PRUEBA |
| HU-3 historial y cuadre (saldo = libro) | `sp_Empresa_Anticipo_Consultar` (:1189-1250, `CUADRA`); Parte B7 del script SQL | pendiente en PRUEBA |
| HU-5 prueba de saldo 1,100 (caso 1 guardado deja 1,100) | Fórmula OK en C#; guardado y saldo en SQL Parte B8 (`011_anticipo_casos.sql`, "Caso 1 guardado: saldo queda en 1,100") | OK (cálculo) / pendiente en PRUEBA (guardado) |
| HU-5 reimpresión fiel con valores guardados | `Test_Anticipo011_Reimpresion_Formato1_NoTienePresentacion` (WhatsAppUnitTests.cs:1295); `PresentacionLiquidacion.DesdeLiquidacion` (:64) | OK |
| HU-5 B1 fecha de corte anterior | SP `:517-528`, CN `Resumen_Con_Anticipo` (CN_Entrega_Liquidacion.cs:47-53); script C1 | OK (código) / pendiente en PRUEBA |
| HU-5 B2/B3 saldo, deuda o montos cambiaron | CN `ValidarAnticipoMostrado` (:103-124) y SP `:575,608,615`; script C2, C3 | OK (código) / pendiente en PRUEBA |
| HU-6 deuda genera pendiente y arrastre sin doble cobro | SP `:631-651` (aplicaciones `LIQUIDACION`, origen pasa a COBRADA); script B4 "Arrastre ... COBRADA" | pendiente en PRUEBA |
| HU-6 varias deudas y subtexto "N.º 684 y 690" | `Test_QA_Anticipo011_Presentacion_Json_Y_TextosSpec` | OK |
| HU-6 sin deuda no hay fila | Render test "sin deuda: no existe la fila 'Deuda anterior'" (liquidacion-resumen-render.test.js:180) | OK |
| HU-7 marcar pagada (solo admin, B8 deuda ya cobrada) | `Empresa_...Deuda_Marcar_Pagada` (Entrega_LiquidacionController.cs:121-135), SP `:849-919`; script C6 | OK (autorización) / pendiente en PRUEBA (B8) |
| HU-8 anular devuelve anticipo y restaura deuda | SP `:769-791`; script B5 "Anular L2: saldo 3,000, deuda de L1 PENDIENTE" | pendiente en PRUEBA |
| HU-8 B7 solo última vigente y B9 roja pagada | SP `:758-767`; script C5, C7 | OK (código) / pendiente en PRUEBA |
| HU-9 orden de filas y subtextos (con y sin deuda, D-8) | `Test_Anticipo011_Filas_SubtextoNeto_Deuda_Barra_NotaFinal` (:1274); render tests (:194, :212, :218) | OK |
| HU-9 neto negativo "− RD$ 1,900.00" (U+2212) | `Test_QA_...TextosSpec`; render test :212 | OK |
| HU-10 cuadros verde, rojo, gris y píldora configurable | `Test_Anticipo011_Cuadros_Verde_Rojo_Gris_Y_Pildora` (:1256); `Test_Anticipo011_WebConfig_ClavesLiquidacion` (:1421); render tests :103-138 | OK |
| HU-11 notas N1-N12 (incluye N8 y parcial con deuda) | `Test_Anticipo011_Notas_N1_a_N12_Textos` (:1213); textos literales en `Test_QA_...TextosSpec` | OK |
| HU-12 barra TOTAL GENERAL y nota final literal | `Test_QA_...TextosSpec`; `contratos-capas.test.js` (barra); render tests :258-272 | OK |
| HU-13 pantalla = PDF (mismo render) | Render test :310 "pantalla y PDF usan el mismo marcado"; `Llenar` usa `R.html` (Entrega_Liquidacion.js:~954) y `pintarResumen` (Registrar.js:187) | OK |
| HU-14 formato antiguo para formato 1 | `Test_Anticipo011_Reimpresion_Formato1_NoTienePresentacion` (nulo en formato 1); `_Imprimir_Liquidacion.cshtml:82,126` conserva el bloque v1 | OK (pendiente comprobar en navegador) |
| HU-15 cierre (deuda primero, remanente devuelto, B10, solo admin) | `Test_Anticipo011_Cierre` (:1317); SP `:1086-1186`; script B6, C8 | OK (cálculo) / pendiente en PRUEBA |
| HU-16 columnas anticipo y deuda en la lista | `Entrega_Liquidacion.js` columnas `ANTICIPO_APLICADO`, `DEUDA_ANTERIOR`, chip de deuda; propiedades en `Test_Anticipo011_Entidades_Contrato` | OK (lectura; pendiente en navegador) |
| HU-17 novedades | `Notas_Version.js` entrada 2.4.0 (solo Interno, con "Dónde"); Tests/Notas 18/18 | OK |
| Factura: ITBIS 0, total = cargos, sin descuento por anticipo | `Test_Anticipo011_Factura_Montos_ItbisCero_Y_EstadoPago` (:1353); `CN_Factura.AjustarFacturaDeLiquidacion` | OK |
| Factura: pagos automáticos (anticipo, compensado, transferencia de deuda) y estado PAGADA/EMITIDA | `EstadoPagoFactura` test; `sp_Factura_Liquidacion_Sincronizar_Pagos` (:337-395); script B2, B3, B8 | OK (cálculo) / pendiente en PRUEBA |
| Factura: rechazo de montos manipulados, anulada, segunda factura, pago excedido | `Test_Anticipo011_Factura_ValidacionServidor` (:1369); SP `:1470-1487`; script C9 y B9 | OK (C#) / pendiente en PRUEBA (SP) |
| Factura de formato 1 intacta (V-4) | `Sincronizar` retorna si `FORMATO_VERSION <> 2` (:351); `AjustarFacturaDeLiquidacion` retorna si formato <> 2 | OK (lectura) |
| 607: anticipo + compensado en "Otras formas de pago"; transferencia de deuda en "Cheque/Transferencia/Depósito" | `Ventas_Fiscales.js` líneas del mapeo (:427-437); SP `sp_Factura_Reporte_Ventas_Fiscales` devuelve `PAGO_*` | OK (lectura) |
| Cuadre Σ DEUDA_PENDIENTE = Σ (CARGOS - CARGOS_PAGADOS) (Q3) | Script B7 | pendiente en PRUEBA |

## Contratos entre capas (verificados)

- `Anticipo_Resumen_Empresa`: el backend envía `empresa, disponible, deudaPendiente, deudaOrigenes[{id,fechaCorte,monto}], ultimaVigente{id,fechaCorte}` y el frontend lee exactamente eso (`Entrega_Liquidacion_Registrar.js:120-130`). B1 devuelve `ultimaVigente` y el frontend lo usa.
- `Factura/Liquidacion_Datos_Factura`: el controlador serializa `idLiquidacion, formato, cantidad, subtotal, itbis, total, pagoAnticipo, pagoCompensado, pagoTransferenciaDeuda, pendiente, yaFacturada` (FacturaController.cs:180-195). Coincide con las 10 propiedades que asumió el frontend (`Factura_Registrar.js`). Los errores salen como `{success:false, codigo:"FACTURA", message}`.
- `presentacion`: PascalCase (`Formato, Valores, Deuda, Neto, Aplicado, Restante, Cuadro{Variante,Titulo,Subtexto,Monto,TransferirA}, Nota{Codigo,Segmentos[{Texto,Negrita}]}, Barra, NotaFinal`). Variante es texto "VERDE"/"ROJO"/"GRIS". Verificado serializando con Newtonsoft (test C#) y leyendo el render (test node). Nota: MVC `Json()` usa `JavaScriptSerializer`, que conserva los mismos nombres y serializa cadenas igual; el test C# usa Newtonsoft porque el CI no referencia `System.Web.Extensions`.
- Parámetros de los POST (Generar, Insertar, Marcar, Desmarcar, Recarga_Registrar, Recarga_Anular, Cierre_Ejecutar) = parámetros de cada acción; todos llevan `[ValidarAntiForgeryAjax]` y el JS envía el header `RequestVerificationToken`. Todas las rutas `API_URLS.*` usadas están definidas en `_ConfiguracionRutas.cshtml`. Todas las clases `liq-*` que emite el render existen en `_Liquidacion_Estilos.cshtml` (`liq-deuda` es solo gancho).
- Autorización: `EsInterno()` en todo endpoint nuevo de lectura, `EsAdministrador()` (Interno + `HOME_ADMINISTRATIVO`) en recarga, anulación de recarga, cierre, marcar y desmarcar; `Liquidacion_Datos_Factura` exige Interno + `FACTURA_REGISTRAR`.

## Evidencia visual (sin navegador)

HTML estáticos generados con `Liquidacion_Resumen_Render.js` + el CSS de `_Liquidacion_Estilos.cshtml` y los valores reales de `CalculoAnticipo` + `PresentacionLiquidacion` (modelo C# serializado). Carpeta `C:\Users\geboa\AppData\Local\Temp\claude\s\150805294268\scratchpad\qa-liquidacion\`:
`caso1-verde.html`, `caso2-rojo.html`, `caso4-gris.html`, `caso7-deuda-anterior.html`. Comparados por texto con el modelo del cliente (`Liquidacion 683 Valery Fashion con anticipo.pdf`): mismas filas, mismos textos, cuadro verde, nota lila y barra TOTAL GENERAL. No se juzgó pixel a pixel ni WCAG (contraste, foco, lector de pantalla) por no haber navegador: pendiente la revisión visual del orquestador.

## Bugs encontrados

| # | Severidad | Dónde | Descripción | Pasos / esperado vs obtenido |
|---|---|---|---|---|
| 1 | Menor | `CapaPresentacionAdmin/Js/Entrega_Liquidacion/Entrega_Liquidacion.js:1` | Doble BOM UTF-8 al inicio del archivo (`EF BB BF EF BB BF`). U+FEFF es espacio en blanco para JS, así que no rompe, pero es basura. | `xxd -l 6` del archivo. Esperado: un solo BOM (o ninguno). |
| 2 | Menor (riesgo operativo, decisión del dueño) | `sp_Factura_Registrar_Pago` (011.up.sql:1678-1800) y `Factura.js` | Una factura de liquidación roja pendiente (ej. caso 2, pendiente 1,400) puede cobrarse en efectivo o transferencia por "Registrar pago" sin cerrar la deuda de la liquidación (`DEUDA_PENDIENTE` sigue en PENDIENTE). La deuda se arrastra al siguiente corte y la empresa pagaría dos veces. Si luego se marca pagada, la factura queda con más pagos que el total. | Esperado: bloquear el pago directo mientras la liquidación tenga deuda abierta, o hacer que ese pago marque la deuda. Obtenido: se permite. La spec no lo prohíbe expresamente. |
| 3 | Menor (ya conocido) | `Entrega_Liquidacion_Anular` (Entrega_LiquidacionController.cs:98-119) | No valida `EsInterno()`. Está así por decisión del dueño (pendiente aparte en `Inicio.md`), pero ahora anular mueve saldo de anticipo y deuda, por lo que el riesgo creció. Igual `Entrega_Domicilio_Liquidacion_Resumida_Lista` y `_Detallada` (previos). | Subir la prioridad del pendiente. |
| 4 | Menor (riesgo de entorno) | `Cierre_Ejecutar(decimal saldoEsperado, decimal deudaEsperada)` y `objeto.ANTICIPO_*` en `Insertar` | Los decimales de formularios POST se enlazan con la cultura del hilo y `Web.config` no define `<globalization>`. Igual que los montos que ya viajaban antes (`TOTAL`, etc.); si el IIS usara una cultura con coma, fallarían B2 y B10 (y ya fallarían los montos existentes). La recarga sí va como texto con cultura invariante. | Verificar en PRUEBA con un monto con decimales (por ejemplo 1,234.50). |
| 5 | Informativo | Migración 011 (B0) | Los `CREATE OR ALTER` de factura parten del volcado de PRUEBA; el B0 (`mssql_database/tests/011_B0_verificar_produccion.sql`) exige comparar con el `OBJECT_DEFINITION` de producción antes de aplicar en production. | Pendiente del dueño. |

## Pendiente (no se pudo probar sin base de datos o navegador)

1. Q3/Q10: correr `mssql_database/tests/011_anticipo_casos.sql` completo en PRUEBA con `CONFIGURACION.ITBIS > 0` y el ciclo `validate → up → down → up`.
2. Q4: concurrencia manual (dos guardados, o recarga y guardado a la vez, sobre la misma empresa).
3. Q5/HU-14: reimpresión de una liquidación formato 1 y una formato 2 en navegador (impresión A4 vertical).
4. Q6: `npx modern-web-guidance@latest legacy-scan .` (no ejecutado).
5. WCAG 2.1 AA y los 5 estados de interfaz (carga, vacío, error, éxito, deshabilitado) en el modal de Anticipo y en la pantalla de registro: revisión visual con los HTML y en el navegador.
6. Producción: B0 y respaldo verificado (Gobernanza N3) antes de aplicar la 011.

## Documentación

`README.md` actualizado: conteo de pruebas (85 C#), sección 10 "Anticipo en liquidación (v2.4.0)" con `### 📦 Nuevas Capacidades y Cambios` y `### 🔧 Referencia Técnica de Funciones y Hooks`.
