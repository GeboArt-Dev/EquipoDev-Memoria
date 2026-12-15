---
tags: [smart-logic-solutions, fix]
---
# Fix - XSS consulta de entregas (#234)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Versión 2.22.3 (parche, commit `security:`) · Rama `fix/234-xss-consulta-entregas` · Sin migración · Sin commit.

## RCA
Las columnas de texto libre de las tablas del Inicio (`CLIENTE`, `DIRECCION`, `DELIVERY_NOMBRE`; `EMPRESA` en asignación) se declaraban sin `render`. DataTables inserta el dato como HTML, así que una empresa podía guardar un cliente `<img src=x onerror=alert(1)>` y se ejecutaba en la sesión del administrador (XSS almacenado). La consulta de envíos además serializaba la fila entera en `onclick='...'` con `replace(/'/g, "\\'")`, que no escapa el apóstrofo en HTML (XSS por atributo).

## Cambios
- `render` con `HE_Esc` (Global.js) en pantalla; `sort`/`filter`/`type` devuelven el dato crudo.
- `NFACTURA` y `EMPRESA` (`LETRA - EMPRESA`) escapados donde se pintaban con `${data}`.
- Tickets de impresión de asignación (`FAC`, `CLIENTE`, `DESTINO`, `NO`) escapados.
- `config.texto` del estado (texto desconocido) y `title="${valor}"` escapados.
- Consulta de envíos: botones Asignar y Eliminar con `data-ha-asignar`/`data-ha-eliminar` y manejador delegado (sin `onclick` con datos).
- Valor de las casillas y número de factura en la confirmación de eliminar escapados.
- `FECHA` y `ESTADO_FECHA`: ver apartado H1 (escapadas).
- Novedades: categoría opcional `seguridad` (`Notas_Version.js`: `tieneItems`, `contarCategorias`, `resumen`; `Tutor.js`: sección «Seguridad» y chip; `Entrenamiento.css`: `.sls-notas-seguridad`, `.sls-nov-chip-seguridad`). Nota 2.22.3 (Interno) y clave `2026-12-v2223`.
- CI: `Tests/Seguridad/*.test.js` añadido al paso `node --test`.

## Tablas revisadas
| Archivo | Tabla / plantilla | Veredicto |
|---|---|---|
| Home_A/Home_A_F_D_Consulta.js | consulta domicilio | corregida (CLIENTE, DIRECCION, DELIVERY_NOMBRE) |
| Home_A/Home_A_F_E_Consulta.js | consulta envíos | corregida (columnas, estado, checkbox, onclick con fila) |
| Home_A/Home_A_F_D_Asignacion.js | asignación domicilio + ticket | corregida |
| Home_A/Home_A_F_E_Asignacion.js | asignación envíos + ticket | corregida |
| Home_E/Home_Empresas.js | domicilio y envíos | corregidas |
| Home_A/Home_Administrativo.js (devoluciones) | HTML de devoluciones | ya segura (HE_Esc) |
| Home_A/Devolucion_Reglas.js, Home_A_Almacen_Accion.js | paneles y modal | ya seguras |
| Home_A/Home_A_Modal_Sincronizacion.js | combo con `.text()` | ya segura |
| Home_E/Home_Empresas_Dashboard.js, _Cierre, _Eliminar_Lote, _Estados | resumen, lote | ya seguras (`esc`) |
No revisado (fuera de Home_A/Home_E): `WAPanel`, `WAAsignacionPanel`, `WAChips` (columnas de WhatsApp).

## Pruebas
- `Tests/Seguridad/xss-tablas-inicio.test.js` (11): render de cada columna con payload `<img ...>`, falla si una columna vuelve a quedar sin `render`.
- `Tests/Notas/notas-version.test.js` (+3) y `Test_Notas234_Categoria_Seguridad` (C#).
- JS 1121/0; C# 2829/0 (compilado con MSBuild Debug y csc como el CI).

## H1 (QA): columnas de fecha
FECHA entra desde un `<input type="text">` (`_Registrar_Editar_Factura_Delivery.cshtml:38`), se guarda en VARCHAR(10) y `sp_Factura_Delivery_Consultar_H_A` la devuelve sin validar, así que sí es texto libre.
- Escapadas con `HE_Esc` en display (dato crudo en sort/filter/type): `FECHA` en `Home_A_F_D_Consulta.js`, `Home_A_F_E_Consulta.js` y en las dos tablas de `Home_Empresas.js`; `ESTADO_FECHA` en `Home_A_F_D_Asignacion.js` y `Home_A_F_E_Asignacion.js`. No hay más columnas de fecha en Home_A/Home_E.
- `Tests/Seguridad/xss-tablas-inicio.test.js` incluye FECHA y ESTADO_FECHA en la lista de columnas (render obligatorio + escape). JS 1121/0 (mismos conteos: se amplió la lista, no hay pruebas nuevas).
- Pendiente (no hecho): validar el formato de FECHA en servidor (CN_Factura_Delivery) al registrar; requiere decidir el formato aceptado y tocar C#.

## Ajuste de texto de la novedad (dueño)
El texto inicial no se entendía. Nuevo texto (2.22.3, Interno, validado con validar-nota): «Se corrigió que cliente, dirección o mensajero pudieran ejecutar código. Ahora solo se ven como texto. Dónde: Inicio.» Rama `fix/234-texto-novedad-seguridad`, commit `docs(novedades)` (sin subir versión).
