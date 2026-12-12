---
tags: [Smart Logic Solutions, fix]
---
# Fix - Cierre de caja por fecha de recepcion

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #125 · Rama `fix/125-cierre-fecha-recepcion` (sin commit) · Parche 2.11.11 (tras rebase sobre la 2.11.10 del #114) (lo sube el CI)
Relacionados: [[Fixes/Fix - Cobro pago parcial y cierre de caja]] (#116), #122 (un solo cierre valido por dia: anular/rehacer), #124 (trazabilidad del dinero / detalle del cierre)
Fecha: 11/12/2026

## Diagnostico (datos reales del 10 y 11/12)
- `sp_Cierre_Caja_Generar` filtraba por `DA.FECHA` (fecha de ASIGNACION) con `ESTADO='RECIBIDA'` y `TIPO='DELIVERY'`.
- Los mensajeros entregan el dinero a la manana siguiente y es entonces cuando se registra la recepcion. Las facturas asignadas el dia D y recibidas el D+1 no entran en ningun cierre.
- 10/12: 20 facturas fuera (RD$ 26,990). 11/12: 25 facturas fuera (RD$ 52,225). Sobrantes falsos de 17,010 y 40,476.
- Por fecha de recepcion (`ESTADO_FECHA`, NCHAR(10) dd/mm/yyyy) el total cuadra con lo registrado por factura.
- El 11/12 hay dos cierres identicos (1230 y 1231): nada impedia un segundo cierre de la misma fecha.

## Cambios
- Migracion `030_cierre_fecha_recepcion` (up/down, 3 batches cada una, compuertas 51300 y 51391):
  - `sp_Cierre_Caja_Generar`: `TRY_CONVERT(DATE, DA.ESTADO_FECHA, 103) = @DIA` (+ RECIBIDA y DELIVERY); fecha invalida -> THROW 51110. Joins, sumas, ISR e ISNULL iguales.
  - `sp_Cierre_Caja_Insertar`: dentro de la transaccion, con `UPDLOCK, HOLDLOCK`, rechaza con THROW 51127 "Ya existe un cierre de caja para la fecha dd/mm/yyyy." si hay un CIERRE_CAJA de esa fecha (comparado con TRY_CONVERT 103/120); el CATCH relanza 51100-51199 con su numero (antes todo salia como 50000 generico).
  - Sin indice unico (duplicado historico) y sin borrar datos.
  - Down = definiciones anteriores exactas, guardadas como referencia en `Tests/Referencias/sp_Cierre_Caja_*.pre030.sql`.
- C#: `CD_Cierre_Caja.Cierre_Caja_Generar` ya no traga el error (log + `ERROR_MENSAJE` seguro); nuevo `Cierre_Caja_Buscar_Id_Por_Fecha` (usa `sp_Cierre_Caja_Listar_Por_Rango`); `CN_Cierre_Caja` informa `CIERRE_EXISTENTE_ID` al generar y valida antes de guardar.
- UI: `Cierre_Caja.js` muestra el error del servidor como error, avisa si la fecha ya tiene cierre y deshabilita Guardar (id `btnGuardarCierre`); la vista dice "Fecha de recepcion"; el texto de "sin facturas" habla de facturas recibidas.
- Novedades 2.11.11 en `Notas_Version.js`, clave `2026-12-v21111` en `Tutor.js`, README.

## Rutas de recepcion y ESTADO_FECHA
- `sp_Factura_Delivery_Recibir_NFactura`, `_Masivo` (migracion 029) y `_NFactura_Pagada`, `_Masivo_Pagada` (008): todas fijan `DA.ESTADO='RECIBIDA'` y `DA.ESTADO_FECHA=@FECHA` en la misma sentencia; `@FECHA` llega del cliente (fecha del dia en el navegador). No hubo que corregir ninguna.
- `sp_Recepcion_Recibir`: es la recepcion de paquetes de la oficina (FACTURA_DELIVERY -> PENDIENTE); no toca DELIVERY_ASIGNACION.
- Ninguna operacion posterior sobrescribe ESTADO_FECHA de una RECIBIDA en Delivery: `sp_Mensajero_Entregar` exige ESTADO='ASIGNADA'. Salvedad: `sp_Factura_Funciones_Asignacion` funcion 3 (E. TERMINAL, solo Envios) actualiza por NFACTURA y DELIVERY_ID sin filtrar ESTADO ni TIPO; no aplica a Delivery pero es un hueco.

## Otros consumidores
- Mismo problema: `sp_Factura_Delivery_Asignacion_Recibidas_Total` (copia de Generar, filtra por `DA.FECHA` y RECIBIDA, por mensajero).
- Sin problema: `sp_Cierre_Caja_Listar_Por_Rango` y `sp_Factura_Reporte_Conciliacion_Pagos` leen CIERRE_CAJA por FECHA_CIERRE (heredan el dato corregido); dashboard, `sp_Reporte_Recaudos`, `sp_Reporte_Historial_Delivery` usan ESTADO_FECHA; liquidaciones (`CN_Entrega_Liquidacion`) cortan por la fecha de la factura (`FD.FECHA`), no por asignacion.
- Recibir masivo / Consultar_Total filtran por fecha de asignacion para elegir que recibir (ASIGNADA): es la seleccion, no un total de dinero.

## Pruebas
- C#: 2031 aprobadas, 0 fallidas (30 nuevas en `Tests/Recepcion/CierreFechaRecepcionTests.cs`). Node: 456 aprobadas (10 nuevas en `Tests/Recepcion/cierre-fecha-recepcion.test.js`).
- `DbMigrator validate`: OK. Compilacion Debug de la solucion: OK, sin errores nuevos.
- Se relajo el patron de clave de NOVEDADES en 2 pruebas (aceptar 4 digitos tras `v2`).
- Los SP no se ejecutaron contra ninguna base (solo pruebas estructurales).

## Riesgos
- Recepciones del mismo dia registradas DESPUES de guardar el cierre quedan fuera. Minimo: en `sp_Cierre_Caja_Insertar` recalcular cantidad y total esperados y rechazar si difieren de lo enviado ("cambio el sistema desde que genero el cierre, vuelva a generar"), y en el Historial senalar cierres con recepciones posteriores de la misma fecha. Completo (#124): marcar en cada asignacion el cierre que la contó y tomar en el siguiente cierre lo recibido y aun no cerrado.
- Transicion: un cierre viejo de D (por asignacion) solo contenia lo recibido hasta su hora, con `ESTADO_FECHA = D`, asi que el nuevo cierre de D no cambia esas facturas. Doble conteo posible solo si un cierre viejo de D se hizo el dia D+1 despues de recibir facturas de D (estas tendrian ESTADO_FECHA = D+1 y entrarian tambien al cierre de D+1). Verificar con una consulta de solo lectura: facturas con `FECHA` = D y `ESTADO_FECHA` > D incluidas en un cierre con FECHA_CIERRE posterior a D.
- RESUELTO tras la revision: `FECHA_CIERRE` ahora es la fecha generada en pantalla (`fechaGenerada`); Guardar/Imprimir exigen generar antes; Insertar (SP y CN) rechaza fechas invalidas y futuras.
- El duplicado historico 1230/1231 sigue ahi; se trata en #122.

## Despliegue: primer cierre tras publicar
- Desplegar despues de guardar el cierre del dia.
- Revisar a mano el primer cierre posterior al despliegue, comparandolo con la hora del ultimo cierre antiguo (por asignacion).
- Consulta de solo lectura para detectar el doble conteo (facturas de cada cierre recibidas despues de su fecha de asignacion; mirar las de cierres guardados despues de su FECHA_CIERRE):
```sql
SELECT C.CIERRE_ID, C.FECHA_CIERRE, C.HORA_CIERRE, DA.NFACTURA, DA.FECHA AS FECHA_ASIGNACION, DA.ESTADO_FECHA AS FECHA_RECEPCION
FROM CIERRE_CAJA C
JOIN DELIVERY_ASIGNACION DA ON TRY_CONVERT(DATE, DA.FECHA, 103) = TRY_CONVERT(DATE, C.FECHA_CIERRE, 103) AND TRY_CONVERT(DATE, DA.ESTADO_FECHA, 103) > TRY_CONVERT(DATE, DA.FECHA, 103)
WHERE DA.ESTADO = 'RECIBIDA' AND DA.TIPO = 'DELIVERY'
ORDER BY C.CIERRE_ID DESC
```

## Otros cambios de la revision
- Boton «Recibidas» de Asignacion: `title` que aclara que el total es por fecha de asignacion (sin renombrarlo; decidir issue aparte es del dueño).
- Tras guardar bien, el boton Guardar queda deshabilitado.

## Pasos de prueba manual
1. Recibir facturas asignadas el dia anterior y generar el cierre de hoy: deben aparecer.
2. Guardar el cierre; generar otra vez la misma fecha: aviso de cierre existente y Guardar deshabilitado.
3. Forzar un guardado duplicado (segunda pestana): "Ya existe un cierre de caja para la fecha dd/mm/yyyy."
4. Con la base caida o una fecha invalida: mensaje de error, no "No se encontraron facturas".
