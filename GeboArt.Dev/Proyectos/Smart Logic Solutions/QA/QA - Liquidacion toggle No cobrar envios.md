---
tags: [SLS, qa]
---
# QA - Liquidación: toggle "No cobrar envios" (migración 009)

Proyecto: [[SLS]] · Ajuste menor autorizado por el dueño (sin spec/ADR) · Rama development, cambios sin commitear · Fecha 05/12/2026

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| CA1 Sin checkbox "Reducir Envios"/"Envios Nacional"; un form-switch "No cobrar envios" (Off por defecto) | Inspección de `_Registrar_Entrega_Liquidacion.cshtml:46-52` (`#swNoCobrar_Envios_LiqDirecta`, sin `checked`); grep sin restos en código fuente | OK (sin test automatizado de UI) |
| CA2 Off = descuenta; On = no descuenta (`REDUCIR_ENVIO = !toggle`) | `Entrega_Liquidacion_Registrar.js:33-35` `cobraEnvios()`, usada en resumen, 2 DataTables, borrador de impresión, validación previa e inserción; SP: `@REDUCIR_ENVIO BIT = 1` conservado en los 3 SP | OK |
| CA3 Siempre domicilio + nacional (contar, listar, reservar, insertar); sin `facturaEnvios` | `Test_Liquidacion009_Up_SinParametroFacturaEnvios_SiempreIncluyeNacionales`, `Test_Liquidacion009_CapasCSharp_SinFacturaEnvios`; grep en .cs/.js/.cshtml (sin restos) y SP | OK |
| CA4 Consumidores coherentes (impresión/reimpresión, Detallada, borrador) | `Entrega_Liquidacion.js:617-618` `_seCobra` usa COBRA_* del borrador o deduce del monto guardado; borrador envía `COBRA_DOMICILIO = COBRA_NACIONAL = cobraEnvios()`; Detallada conserva solo `reducirEnvio` | OK |
| CA5 Migración 009 up/down | `Test_Liquidacion009_Down_RestauraParametro_Y_Batches` (3 batches c/u, DbMigrator.validate). Diff manual: down Lista e Insertar idénticos al up de 007; down Resumida idéntico al volcado `Store Procedure/` (salvo `CREATE OR ALTER`); up conserva `@REDUCIR_ENVIO`, quita `@FACTURA_ENVIOS` | OK |
| CA6 Compila y suite verde | MSBuild Debug: sin errores. Suite compilada con csc en carpeta temporal y ejecutada desde la raíz del repo: **56 APROBADOS, 0 FALLIDOS** (incluye 3 `Test_Liquidacion009_*`, 007 y 008) | OK |

## Grep de referencias residuales
- Código fuente (.cs/.js/.cshtml) y SP/migraciones vigentes: `cbFactura_Envios`, `facturaEnvios`, `@FACTURA_ENVIOS` y `cbReducir_Costos_LiqDirecta` sin ocurrencias fuera de lo esperado.
- Esperadas y correctas: `FACTURA_ENVIOS` como nombre de tabla/permisos de usuario; `@FACTURA_ENVIOS` en migraciones 001/007 (históricas) y en `009.down.sql`; `cbReducir_Costos_Factura_R` (pantalla Factura, otro control).
- Fuera de alcance: `Publish-Test/site/...` (copia publicada previa, ignorada por git vía `.git/info/exclude`) aún contiene los checkbox viejos; se regenera al publicar.

## Bugs encontrados
Ninguno bloqueante.
- B-01 (Menor, observación): CA1/CA2 en la UI (estado por defecto Off, etiqueta, limpieza del resumen al cambiar el toggle) no tienen test automatizado; se verificaron por inspección de código. Cobertura de UI recomendable en la verificación manual de despliegue.
- B-02 (Informativa): README declara "46 pruebas"; la suite actual ejecuta 56. Actualizar al versionar. No se tocó el README (cambio sin feature/versión asignada por el orquestador).
- Nota de despliegue (de la propia migración): 009 se puede aplicar antes o después de la app (el pipeline corre `DbMigrator up` antes de Web Deploy). Los 3 SP conservan `@FACTURA_ENVIOS BIT = 1` en la firma, obsoleto e ignorado, para que la app vieja no falle con "too many arguments"; quitarlo en una migración posterior. `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` quedó con una sola rama (las IF/ELSE de `@REDUCIR_ENVIO` eran idénticas).

## Veredicto final
**APROBADO**

---

# Validación 2: checkbox "Entregas: Domicilio | Nacionales" (migración 009 ampliada)

Base: commit 8cb67dd + diff sin commitear de liquidación (Entrenamiento.css y test de scrollbar `Test_Notas002_*` son de otra tarea y se excluyen).
Requerimiento: al activar el toggle se muestran dos checkbox; el no cobro puede aplicar a Domicilio, Nacionales o ambos.

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| CA1 Off: bloque oculto, se descuenta todo | Vista `_Registrar_Entrega_Liquidacion.cshtml` `#divNoCobrar_Tipos_LiqDirecta` con `d-none`; `descuentos()` (Registrar.js:34-41) devuelve reducir=true en ambos con toggle Off; `Test_Liquidacion009_Vista_Toggle_Y_Checkboxes` | OK |
| CA2 On: ambos en una línea, desmarcados por defecto; marcado = no se descuenta; independientes | Vista: "Entregas:" + 2 `form-check-inline` en la misma línea, ninguno `checked` (ajuste posterior del dueño); `reducirDomicilio = !(noCobrar && cbDomicilio)`, `reducirNacional = !(noCobrar && cbNacional)` | OK |
| CA3 Al apagar se ocultan y restauran; cualquier cambio limpia el resumen | Handler `change.liqTipos` (Registrar.js:~60) marca ambos y alterna `d-none`; `parametrosLiq` incluye toggle y los 2 checkbox → `limpiarVista` | OK |
| CA4 On con ambos desmarcados bloquea Generar, Imprimir y Registrar con el aviso | `opcionesValidas()` (Registrar.js:47-56) con el texto exacto, invocada en Generar (~l.108), Imprimir (~l.354) y Registrar (~l.397) | OK |
| CA5 Coherencia por tipo en Resumida, 2 DataTables, Lista, borrador, Insertar y cuadre CN | DataTables usan `$.extend(d, descuentos())`; borrador `COBRA_DOMICILIO/COBRA_NACIONAL` independientes; CN recalcula Resumida con ambos flags y los pasa a CD/SP. SQL: `Envio_Domicilio` depende solo de `@REDUCIR_DOMICILIO`, `Envio_Nacionales` solo de `@REDUCIR_NACIONAL`; `TOTAL_ENTREGAR = recolectado - dom - nac` idéntico en Resumida e Insertar (4 combinaciones: ninguno / solo dom / solo nac / ambos sin descontar, sin doble conteo: cada monto se resta una vez). Lista no depende del descuento (lista y reserva ambos tipos siempre). Detallada: dom con `@REDUCIR_DOMICILIO`, nac con `@REDUCIR_NACIONAL` | OK |
| CA6 Compatibilidad y down | 4 SP con `@REDUCIR_DOMICILIO/@REDUCIR_NACIONAL BIT = NULL` + `ISNULL(..., @REDUCIR_ENVIO)`; `@REDUCIR_ENVIO` y `@FACTURA_ENVIOS` (ignorado) conservados en Resumida/Lista/Insertar; app vieja (solo REDUCIR_ENVIO + FACTURA_ENVIOS) funciona con 009 aplicada. Down: 4 batches; Detallada restaurada idéntica al volcado `Store Procedure/dbo.sp_Entrega_Domicilio_Liquidacion_Detallada` (solo con `@REDUCIR_ENVIO`); Lista/Insertar vuelven a 007 y Resumida al volcado | OK |
| CA7 Build, suite y antiforgery | MSBuild Debug sin errores. Suite (csc con System.Web.WebPages/Helpers, desde la raíz, sin tocar Tests/bin): **64 APROBADOS, 0 FALLIDOS** (incl. 6 `Test_Liquidacion009_*`). Los 6 POST del controlador conservan `[ValidarAntiForgeryAjax]` y el JS envía `RequestVerificationToken` y usa `Global.manejarError403` (Registrar.js:123,170,193,200,252,259,362,384,431,451) | OK |

## Hallazgos
- Ninguno Bloqueante ni Mayor.
- Info-1 (preexistente, no regresión): `sp_Entrega_Domicilio_Liquidacion_Detallada` suma `FE.TOTAL` de nacionales en su grilla, mientras Resumida/Insertar no incluyen el total de nacionales en el recolectado (solo restan su envío). La suma de la grilla Detallada no coincide por construcción con el neto de Resumida/Insertar para nacionales; la Detallada actual no se usa en la pantalla de registro. El down restaura la misma lógica, sin cambio de comportamiento por esta tarea.
- Info-2: CA1-CA4 (comportamiento DOM) se validan por inspección y un test de texto sobre la vista/JS, no con navegador; se recomienda prueba manual rápida (toggle On → desmarcar ambos → Generar).
- Info-3: ejecución real de los SP (4 combinaciones) no se hizo (prohibido tocar BD); verificado por lectura y test de texto. Aplicar 009 primero en la base de prueba.

## Veredicto Validación 2
**APROBADO**

---

# Validación 3: "No cobrar envío de:" con dos botones btn-check (v2.3.1, sin interruptor)

Base: cdd6a9d + diff sin commitear. `AGENTS.md` excluido por instrucción.

| Criterio | Evidencia | Resultado |
|---|---|---|
| CA1 Sin form-switch ni contenedor oculto; 2 btn-check visibles, sin `checked`, `btn-outline-primary` con `for=` correcto, `role="group"` + `aria-labelledby`, foco visible | `_Registrar_Entrega_Liquidacion.cshtml:47-58`: `#lblNoCobrar_Tipos_LiqDirecta`, `btn-group` con `role="group" aria-labelledby`, inputs `.btn-check autocomplete="off"` y labels `for` coincidentes. El foco por teclado lo da el `.btn-check:focus-visible + .btn` de Bootstrap 5 (`Content/bootstrap.css`), sin CSS propio que lo anule | OK |
| CA2 Las 4 combinaciones válidas; `descuentos()` y su uso | `Registrar.js:34-39` `{reducirDomicilio: !dom, reducirNacional: !nac}`; usado en Resumida, 2 DataTables, borrador `COBRA_*`, Imprimir e Insertar (CN recalcula con los mismos flags). Backend/SQL sin cambios y ya cubierto por Validación 2 | OK |
| CA3 Sin `opcionesValidas`, aviso ni switch | Grep en .cs/.js/.cshtml/.css/.md/.sql (excl. Publish-Test, bin, obj): solo quedan comentarios históricos en migraciones 009/010 y los tests que afirman su ausencia (`WhatsAppUnitTests.cs:1361,1370`) | OK |
| CA4 Cambiar un botón limpia el resumen | `Registrar.js:~43` `parametrosLiq` incluye `#cbNoCobrar_Domicilio_LiqDirecta, #cbNoCobrar_Nacional_LiqDirecta` → `limpiarVista` | OK |
| CA5 Backend/SQL sin cambios; antiforgery intacto | `git status` sin cambios en Controllers, CapaNegocio, CapaDatos ni mssql_database; los POST conservan `[ValidarAntiForgeryAjax]`, header y `manejarError403` | OK |
| CA6 Novedades 2.3.1 y `notaVigente(version, lista, tipo)` | `Notas_Version.js:18-26` (2.3.1 Mejorado solo Interno), `:75-83` ignora notas sin puntos para el tipo; `:106` y `Tutor.js:450` pasan el tipo; README.md:252 con la entrada 2.3.1. Calculado con el módulo real (version → nota, puntos n/m/c, destello): VERSION 2.3.0: Cliente 2.3.0 (0/1/0), Interno 2.3.0 (1/1/1), Delivery 2.3.0 (0/1/0), todos destellan. VERSION 2.3.1: Interno 2.3.1 (0/1/0) destella, clave `notas-2.3.1`; Cliente 2.3.0 y Delivery 2.3.0 no destellan (clave `notas-2.3.0`, ya vista), sin aviso vacío ni punto rojo indebido. Tutor sigue excluyendo a Delivery (`Tutor.js:450`) | OK |
| CA7 node, MSBuild y suite C# | `node --test Tests/Notas Tests/Etiquetas`: 45/45. MSBuild Debug: sin errores. Suite C# (csc Roslyn VS 2022, dlls frescas en scratchpad con WebPages/Helpers, desde la raíz): **66 APROBADOS, 0 FALLIDOS** (incl. `Test_Liquidacion010_*`) | OK |

## Hallazgos
- Ninguno Bloqueante ni Mayor.
- Info-1: foco visible, aspecto de botones y estado `active` se verificaron por código (clases Bootstrap estándar), no con navegador real; se recomienda comprobación visual rápida (Tab y Espacio).
- Info-2: la pestaña "Detallada" ya no tiene relación con esta pantalla; sin impacto.

## Veredicto Validación 3
**APROBADO**
