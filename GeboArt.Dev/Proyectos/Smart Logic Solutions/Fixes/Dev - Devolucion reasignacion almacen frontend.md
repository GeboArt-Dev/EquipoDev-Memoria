---
tags: [SLS, dev]
---
# Dev - Devolucion reasignacion almacen frontend (issue 202, ADR 018)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Entregado
- Pantalla `Almacen_Devoluciones/Index` (vista, JS de pantalla, reglas puras UMD, CSS), entrada de menu Interno.
- Quitar/Asignar y masiva: avisos por codigo y panel de omitidas con Copiar numeros.
- Consulta: tarjeta EN ALMACEN, insignias, accesos y revision con mensajero actual/pidio.
- Portal del mensajero: grupos Llevar al almacen / Por entregar (`Mensajero_Almacen.js`).
- Caja: aviso de excluidas en Recibir todas; Historial: eventos DEV_* con fotos seguras.
- Novedades 2.21.0 (Notas_Version, Tutor 2026-12-v2210), README, csproj.

## Pruebas
JS CI: 1020 en verde (975 base). Nuevas en `Tests/Mensajero/`; ampliadas wa-traza, caja-recepcion, notas-version; fixture de contrato con `Devoluciones[0]`.

## Pendiente de backend
- Controlador `Almacen_Devoluciones` (Index, Listar, Resumen, Recibir, Devolver_Comercio); no duplicar `API_URLS.almacen` (ya en `_ConfiguracionRutas.cshtml`).
- Accion `Cierre_Caja/Devoluciones_Excluidas(deliveryId)` devolviendo lista con `nFactura`.
- `Recibir` lee fotos como campo multipart repetido `fotos`.
- Traza: `Devoluciones[0]` con campos del fixture; C# de contrato QAC-1 debe poblar ese bloque.
- Mensaje RECEPCION_ORDEN_NO_RECIBIBLE debe contener "devolución pendiente de almacén".
- Tests C# Test_Notas* no tocados.
