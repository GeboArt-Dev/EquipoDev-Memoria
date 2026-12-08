---
tipo: fix
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-05
estado: desarrollo completo, pendiente QA y reviewer (sin commit)
tags: [sls, fix, liquidacion]
---
# Fix - Liquidación directa: toggle "No cobrar envios" y siempre ambos tipos de factura

Proyecto: [[SLS]] (índice del proyecto: `SLS.md`).

## Antes
- "Reducir Envios" (`cbReducir_Costos_LiqDirecta`, marcado por defecto) = `REDUCIR_ENVIO` en los SP. Marcado: se descuentan los envíos de domicilio (y los nacionales) del neto a entregar. Desmarcado: no se descuenta ninguno.
- "Envios Nacional" (`cbFactura_Envios_LiqDirecta`, marcado por defecto) = `@FACTURA_ENVIOS`. Desmarcado: no se contaban, listaban ni liquidaban las facturas de envío nacional; además solo descontaba nacionales si "Reducir Envios" también estaba marcado.

## Ahora
- Un solo switch Bootstrap 5 "No cobrar envios" (`swNoCobrar_Envios_LiqDirecta`, Off por defecto). Mapeo inverso: `REDUCIR_ENVIO = !toggle` (Off = se descuentan, comportamiento anterior por defecto; On = no se descuenta ningún envío).
- Las facturas de domicilio y nacional se incluyen siempre. Se eliminó `facturaEnvios`/`FACTURA_ENVIOS` en JS, controlador, negocio, datos y SP.
- Migración `mssql_database/migrations/009_liquidacion_sin_factura_envios.up/down.sql` (Resumida, Resumida_Lista, Insertar). No ejecutada contra ninguna base.
- Orden de despliegue: 009 se puede aplicar antes o después de la app (el pipeline corre `DbMigrator up` antes de Web Deploy). Los 3 SP conservan `@FACTURA_ENVIOS BIT = 1` en la firma, obsoleto e ignorado, para que la app vieja no falle con "too many arguments"; quitarlo en una migración posterior. `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` quedó con una sola rama (las IF/ELSE de `@REDUCIR_ENVIO` eran idénticas).
- Pruebas: `Test_Liquidacion009_*` (3). Suite: 56 aprobadas, 0 fallidas.

## Ajuste 2026-12-05: "No cobrar envios" por tipo de entrega (Domicilio / Nacionales)
- Toggle Off (por defecto): checkbox ocultos, se descuentan todos los envíos. Toggle On: aparece "Entregas:" con `Domicilio` y `Nacionales` (ambos DESMARCADOS por defecto, ajuste del dueño tras probar en Debug); marcado = ese tipo no se descuenta, independientes. Al apagar se ocultan y se restauran desmarcados. Cualquier cambio de toggle/checkbox limpia el resumen generado.
- Con el toggle On y ambos desmarcados se bloquea Generar, Imprimir y Registrar con aviso "Selecciona al menos un tipo de entrega o desactiva No cobrar envios". Se eligió bloquear (y no apagar el toggle solo) para no cambiar el estado visible sin que el usuario lo note.
- API: `reducirDomicilio`/`reducirNacional` (true = se descuenta) en Resumida, Resumida_Lista y Detallada; `REDUCIR_DOMICILIO`/`REDUCIR_NACIONAL` en Insertar. `CN_Entrega_Liquidacion` valida el cuadre con los mismos parámetros. Impresión del borrador: `COBRA_DOMICILIO`/`COBRA_NACIONAL` independientes.
- SQL: se modificó 009 en sitio (up y down), porque 8cb67dd no estaba en ningún remoto (`git branch -r --contains` vacío y 1 commit por delante de origin/development). Los SP (Resumida, Resumida_Lista, Insertar y también Detallada, para que la grilla detallada sea coherente) añaden `@REDUCIR_DOMICILIO BIT = NULL` y `@REDUCIR_NACIONAL BIT = NULL`; NULL toma `@REDUCIR_ENVIO`, así la app vieja (solo `@REDUCIR_ENVIO`/`@FACTURA_ENVIOS`) sigue funcionando con la migración aplicada antes o después. `@REDUCIR_ENVIO` y `@FACTURA_ENVIOS` siguen en las firmas. El down restaura 4 SP (Detallada desde el volcado de prueba). 009 ahora tiene 4 batches.
- Pruebas: `Test_Liquidacion009_*` (6): firmas y fallback, descuento por tipo en los 4 SP, contrato C# por reflexión, vista/JS. Suite: 64 aprobadas, 0 fallidas.

## Corrección: migración 010 en lugar de modificar la 009 en sitio
- La sección anterior decía "009 en sitio" porque 8cb67dd no estaba en ningún remoto. Error de enfoque: la base de Debug del dueño ya tenía aplicada la 009 de 8cb67dd, y al arrancar la auto-migración falló con "El checksum del archivo '009_liquidacion_sin_factura_envios' (38c0fefd…) no coincide con el registrado en BD (0c371454…)". Una migración aplicada en cualquier base es inmutable aunque no esté publicada.
- Se restauró la 009 (up y down) exactamente a 8cb67dd (`git checkout 8cb67dd -- mssql_database/Migrations/009_*`). El SHA-256 normalizado (sin BOM, `\r\n` -> `\n`, igual que `LectorBatchesSql.CalcularSha256`) del up restaurado es `0c371454cd7d8000bcccbdebe0b8f6f83c66e54b677397bf0614a319ec81ed32`, igual al registrado.
- El descuento por tipo vive ahora en `010_liquidacion_descuento_por_tipo.up/down.sql` (4 batches cada uno): los 4 SP (Resumida, Resumida_Lista, Insertar, Detallada) con `@REDUCIR_DOMICILIO/@REDUCIR_NACIONAL BIT = NULL` (NULL = `@REDUCIR_ENVIO`), `@REDUCIR_ENVIO` y `@FACTURA_ENVIOS` conservados, Lista con una sola rama. El down restaura los SP al estado tras 009 (Detallada desde el volcado previo) y se revierte solo junto con la app anterior.
- Tests: `Test_Liquidacion009_*` validan de nuevo la 009 original (3 batches); `Test_Liquidacion010_*` cubren parámetros por tipo, fallback, Detallada, contrato C#, vista/JS, validate de DbMigrator, 4 batches y que el checksum de la 009 no cambie. Suite: 65 aprobadas, 0 fallidas.
- Regla: nunca editar una migración ya aplicada en alguna base; crear la siguiente.

## Ajuste (v2.3.1): dos botones «No cobrar envío de» sin interruptor
- Se elimina el form-switch, el contenedor oculto (`#divNoCobrar_Tipos_LiqDirecta`), la restauración al apagar y `opcionesValidas()` con su aviso. Quedan dos `btn-check` + `btn-outline-primary` pequeños, siempre visibles, en una línea bajo la etiqueta «No cobrar envío de:» (`role="group"` + `aria-labelledby="lblNoCobrar_Tipos_LiqDirecta"`, labels `for=`; el foco por teclado lo da `btn-check:focus + .btn` de Bootstrap 5).
- Ids conservados: `cbNoCobrar_Domicilio_LiqDirecta` y `cbNoCobrar_Nacional_LiqDirecta`, desmarcados por defecto (= se cobran todos). Marcado = no se descuenta ese envío; las 4 combinaciones son válidas. `descuentos()` = `{ reducirDomicilio: !domicilio, reducirNacional: !nacional }`; ambos ids están en `parametrosLiq` (cambiar uno limpia el resumen).
- Sin cambios de controlador, CN/CD ni SQL (la 010 ya recibe un indicador por tipo). Textos «No se descuenta» del resumen/impresión se mantienen (coherentes).
- Novedades: entrada 2.3.1 (Mejorado, solo Interno) en `Js/Notas_Version.js`; `VERSION`/`Web.config` no se tocan (el CI sube a 2.3.1). Se añadió el parámetro opcional `tipo` a `notaVigente(version, lista, tipo)` y `Tutor.js`/`iniciar` lo usan: sin él, Cliente/Delivery con VERSION 2.3.1 habrían recibido un aviso automático vacío (clave `notas-2.3.1` sin puntos para ellos). Con VERSION 2.3.0 sigue la nota 2.3.0.
- Pruebas: `Test_Liquidacion010_Vista_BotonesNoCobrarEnvio`, `Tests/Notas` (nueva prueba 2.3.1 y ajustes), suite C# 66/66, node 45/45.
