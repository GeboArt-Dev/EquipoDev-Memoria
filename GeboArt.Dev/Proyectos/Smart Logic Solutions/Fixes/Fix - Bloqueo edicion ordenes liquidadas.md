---
tags: [smart-logic-solutions, fix]
---
# Fix - Bloqueo de edicion de ordenes liquidadas o facturadas (issue 258)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
- `sp_Factura_Delivery_Guardar` y `sp_Factura_Envios_Guardar` (migracion 001, unica definicion vigente) actualizaban cualquier orden con `@CODIGO_ID > 0` sin mirar `NLIQUIDACION` ni `NFACTURA_SLS`.
- El lapiz de Inicio E. (domicilio y envios nacionales) siempre estaba activo. Caso: SLS-E3409 en liquidacion 768 y factura 641 en development.
- Las entidades `Factura_Delivery` y `Factura_Envios` no exponian esas columnas al JSON de la tabla.

## Cambio
- Servidor: migracion `054_bloqueo_edicion_liquidadas` (up/down) redefine ambos SP con `CREATE OR ALTER`, partiendo de la 001. En edicion rechaza con `@Resultado = 0`: "Esta orden ya esta liquidada (N.o X) y no se puede editar." o "...facturada (N.o Y)...". El alta no cambia. El down devuelve la definicion de la 001. Se eligio SP (y no capa de negocio) porque es la unica ruta que cubre cualquier llamada directa al guardado.
- Interfaz: `Home_Empresas.js` agrega `HE_Orden_Bloqueada` y `HE_Boton_Editar` (al final del archivo); el lapiz queda deshabilitado con tooltip. Considera `NLIQUIDACION`, `NFACTURA_SLS` o estado LIQUIDADA.
- Carrera: el UPDATE de ambos SP solo toca ordenes sin liquidar ni facturar y, si @@ROWCOUNT = 0, devuelve el bloqueo.
- Revision: off/on del clic usan el mismo selector con guardia `this.disabled` (sin acumular manejadores). Rebase sobre 2.26.0: la nota pasa a 2.26.1, clave 2026-12-v2261.
- Limite conocido (pendiente tras la 055 del #255, que redefine sp_Factura_*_Consultar): `sp_Factura_Envios_Consultar` no devuelve esas columnas; la interfaz de envios se apoya en el estado LIQUIDADA (derivado de NFACTURA_SLS). El servidor rechaza igual cualquier caso.
- Novedad 2.26.1 en `Notas_Version.js`, clave `2026-12-v2261` en `Tutor.js`, README.

## Tests
- C#: `Test_Ord258_09` y `Test_Ord258_10` (ValidacionOrdenTests.cs); total 2992 en verde.
- JS: `Tests/Ordenes/bloqueo-edicion-liquidada.test.js` (6); total 1185 en verde.
