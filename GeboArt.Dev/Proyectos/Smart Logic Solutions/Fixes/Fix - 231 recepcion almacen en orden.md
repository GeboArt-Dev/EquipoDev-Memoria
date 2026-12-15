---
tags: [Smart Logic Solutions, fix]
---
# Fix 231 - La recepción en almacén se hace desde la propia orden

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #231 · Rama `fix/231-recepcion-almacen-en-orden` · sin commit · sin migración.

## RCA
El #202 (v2.21.0) añadió una pantalla aparte `/Almacen_Devoluciones` (menú, botón `#haDevAlmacen` en el Inicio). No se pidió un módulo nuevo: la recepción debe ser una acción de la orden.

## Cambios
- Eliminados: `Almacen_DevolucionesController`, `Views/Almacen_Devoluciones`, `Js/Almacen/*`, `CSS/Almacen/*`, opción de `_Menu.cshtml`, rutas `API_URLS.almacen.principal/listar/resumen`, botón `#haDevAlmacen` y su contador (`HA_Contar_Almacen`, `HA_Ir_Almacen_Devoluciones`).
- `Almacen_Devoluciones_Reglas.js` se conserva movido a `Js/Home_A/Devolucion_Reglas.js` (global `AlmacenReglas`; lo usan Quitar/Asignar, la masiva y la revisión).
- Nuevo `Js/Home_A/Home_A_Almacen_Accion.js`: modal accesible para "Recibir en almacén" (nota y hasta 3 fotos opcionales) y "Devolver al comercio" (persona obligatoria, nota opcional); POST multipart con antiforgery.
- Consulta de entregas (`Home_A_F_D_Consulta.js`): la fila con `DEV_ABIERTA_ESTADO = PENDIENTE ALMACEN` (ya lo devuelve `sp_Factura_Delivery_Consultar_H_A` de la 048) muestra "Pendiente de almacén" y el botón "Recibir en almacén"; la fila `EN ALMACEN` muestra "Devolver al comercio".
- Devoluciones por revisar: tras Aceptar se ofrece "Recibir en almacén"; una devolución `PENDIENTE ALMACEN` en la lista también trae el botón.
- Backend: `CD_Devolucion_Almacen.Id_Devolucion`, `CN_Devolucion_Almacen.Recibir_Orden` y `Devolver_Comercio_Orden` (localizan la devolución por número de orden y reutilizan `sp_Devolucion_Recibir_Almacen` / `sp_Devolucion_Devolver_Comercio`, que validan el estado en servidor).
- `Web.config`: el tope de subida (3 fotos de 12 MB) pasa a `Home/Recibir_Almacen`.

## Endpoints finales (HomeController, `[ValidarSesion]`)
- `POST Home/Recibir_Almacen(nFactura, nota?, fotos[])`: `[HttpPost] [ValidarAntiForgeryAjax]`, `EsAdministrador()` (403 si no), solo AJAX, valida orden (<=40), nota (300), fotos (3, JPG/PNG/WebP, 12 MB) y borra las fotos si el SP rechaza.
- `POST Home/Devolver_Comercio_Almacen(nFactura, persona, nota?)`: mismos atributos y permisos.
- `Listar` y `Resumen` se retiran con la pantalla (solo la alimentaban a ella y al botón del Inicio); los SP `sp_Devolucion_Almacen_Listar/Resumen` y sus métodos CD/CN quedan sin uso.

## Reglas del #202
Sin cambios en SP: bloqueos de Quitar/reasignar/Entregar/Caja mientras esté pendiente de almacén (fn_Factura_Bloqueos_Asignacion); al recibir, la orden queda `EN ALMACEN` sin mensajero (Sin asignar) y el evento `RECIBIDA_ALMACEN` (quién, cuándo, nota, fotos) queda en el historial.

## Base de datos
Sin migración 050. La 048 no siembra menú ni permiso; no hay nada que limpiar.

## Pruebas
- Nuevas: `Tests/Devoluciones/RecepcionEnOrden231Tests.cs` (4 pruebas C#, incluido en el CI) y `Tests/Mensajero/recibir-almacen-orden.test.js` (9 JS).
- Retirado: pruebas de la pantalla (W1, W2, W3, W7 de `almacen-devoluciones.test.js`, renombrado a `devolucion-reglas.test.js`); `DevolucionAlmacenTests.cs` apunta a HomeController.
- Resultado: MSBuild 0 errores; C# 2827 aprobadas / 0 fallidas; JS 1104 / 0.

## Segundo ajuste (v2.22.2, regresión hallada en development)
- Causa 1: `CD_Factura_Delivery.Factura_Delivery_Consultar_H_A` mapea a la entidad `Factura_Delivery`, sin `DEV_ABIERTA_ESTADO`, `DEVOLUCIONES` ni `DEV_POR_REVISAR` (las devuelve el SP de la 048). El JSON no las traía: la fila nunca mostraba «Pendiente de almacén»/«Recibir en almacén» (ni, desde antes, «Devolución por revisar»/«Mensajero no entregó»). Corregido añadiendo las tres propiedades a la entidad (sin migración; otros consumidores solo ven 0/null).
- Causa 2 (SLS-D19486 ausente, preexistente y ajeno): `sp_Factura_Delivery_Guardar` inserta con `ESTADO = 0` y `FACTURADA`; `sp_Factura_Delivery_Consultar_H_A` filtra `F.ESTADO = 1 AND F.FECHA_D BETWEEN` y `ESTADO = 1` solo lo pone `sp_Recepcion_Recibir` (recepción en oficina). Una orden sin recibir, o con `FECHA_D` nulo (la fija el trigger solo si `FECHA` es dd/MM/yyyy), no sale. El #202/#231 no tocan `ESTADO` ni `FECHA`. Verificar en BD `ESTADO`, `FECHA_D`, `ESTADO_TEXTO` de SLS-D19486.
- Interfaz: botones y chip de almacén/devoluciones sin alto fijo ni `nowrap` (`.ha-btn-texto`, `.ha-chip-texto`, `sweet-alert.css`): fila de la consulta (Recibir, Devolver, Devolución por revisar, Mensajero no entregó), Aceptar/Rechazar de Devoluciones por revisar, modal (Cancelar/confirmar) y SweetAlert (Más tarde/Recibir en almacén).
- Revisión (2 bloqueantes corregidos): (1) XSS persistente en `Home_A_F_D_Consulta.js`: `HE_Esc` convertía `'` en `&#39;` y el navegador lo decodificaba dentro de `onclick`; ahora los botones usan `data-ha-ver-dev`/`data-nf` escapados, y Asignar/Eliminar de la fila usan `data-ha-asignar`/`data-ha-eliminar` con manejador delegado en el tbody (antes `JSON.stringify(row)` en `onclick`, también inyectable); `value` del checkbox y NFACTURA del modal de eliminar escapados; `HA_Revisar_Devolucion` recibe `parseInt(CODIGO_ID)`. (2) `overflow-wrap: anywhere` partía el texto en la columna Estado: ahora `break-word` + `min-width: 8.5rem` en `.ha-btn-texto`, y se quita `width: 30px` de la columna.
- Móvil (<768 px): la tabla pasa a tarjetas y Estado quedaba al 33 % (~100 px) con botones de min-width 136 px; ahora `td:nth-child(9)` va a 100 % (`Factura_Delivery_Envios.css`), `.ha-btn-texto` usa `min-width: min(8.5rem, 100%)` y `min-width: 0` dentro de la tabla; el modal y Devoluciones por revisar quedan acotados al contenedor. Cubierto en O11 y Test_Rec231_05.
- Pruebas: C# 2828 / 0; JS 1107 / 0 (O12 nuevo: NFACTURA `');alert(1);//`, con `"` y con `<img onerror>` sin atributos on*).
