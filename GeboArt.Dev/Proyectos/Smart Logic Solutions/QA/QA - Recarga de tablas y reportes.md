---
tags: [smart-logic-solutions, qa]
---
# QA - Recarga de tablas y reportes (#213, v2.20.7)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama fix/213-reporte-estado-envios, cambios sin commit. Fix: [[Proyectos/Smart Logic Solutions/Fixes/Fix - Reporte estado envios fechas]]

## Ejecucion
- Suite node con los globs de `$pruebas` del workflow backend-iis-deploy.yml: 985 pruebas, 985 OK, 0 fallas.
- C#: no ejecutado por QA (lo corre el dev). Existe Tests/bin/WhatsAppUnitTests.exe (14-dic 12:08), no lanzado para no chocar con la ejecucion del dev.

## Verificacion
| Criterio | Test / revision | Resultado |
|---|---|---|
| Recaudos: segunda consulta con otros valores | `Empresa_Reporte_Recaudos.js`: data funcion (fechaI, fechaF, idEmpresa) + reload; GET coincide con `Reporte_Empresa_Recaudos(fechaI, fechaF, idEmpresa)`; test recarga-tablas-sin-duplicar-parametros | OK |
| Pago Delivery resumen | `Pago_Delivery.js:64-84`: filtrosResumenPago + reload; GET `Reporte_Pago_Delivery(fechaDesde, fechaHasta, deliveryId)` | OK |
| Pago Delivery historial (POST) | `Pago_Delivery.js:152-171`: cuerpo POST toma filtrosHistorialPago actuales; `[HttpPost] Reporte_Historial_Delivery` mismos nombres | OK |
| Inicio A. domicilio / envio nacional, filtro por estado | `Home_A_F_D_Consulta.js:5-9,22-27,59-63` y `Home_A_F_E_Consulta.js:5-9,21-25,57-61`: estado en variable de modulo, leido en cada peticion; badge y `WAPanel.alCargarConsulta` conservados; EMPRESA_ID=0 extra es ignorado por las acciones `_H_A` (no lo declaran) | OK |
| Estado de envios: cambiar fechas, varias veces, filtrar por estado (domicilio y nacional) | `Empresa_Reporte_EstadoEnvios.js:14-17,26-49,114-137`: estadoId_E_E_L/N + data funcion + reload; dataSrc (contadores) intacto; nombres FECHAI/FECHAF/EMPRESA_ID/ESTADO_ID coinciden con `Factura_Delivery_Consultar` y `Factura_Envios_Consultar` (GET) | OK |
| "Ubicacion Recibida" -> "Ubicacion recibida" | `Home_Empresas_Estados.js:13` (con y sin tilde); solo texto mostrado, ninguna migracion ni SQL en el diff | OK |
| Etiqueta "En camino" | `_ReporteEstadoEnvios.cshtml:226` | OK |
| Sin cambios en BD | diff sin .sql ni C# | OK |
| Tests de regresion | Tests/Empresas: reporte-estado-envios-recarga (6) y recarga-tablas-sin-duplicar-parametros (4) en verde; no fijan version | OK |
| Novedades y README | ver abajo | OK |

Sin `ajax.url(` en los 5 archivos del fix.

## Nota 2.20.7 (AGENTS.md)
- 3 puntos en `corregido`, con `para` (Cliente/Interno; Interno), lenguaje sencillo, "Donde:" en cada uno, longitudes 94, 95 y 90 (<=120).
- `Tutor.js`: NOVEDADES Cliente e Interno = `2026-12-v2207`; Delivery sin cambio.
- VERSION sigue en 2.20.5 (lo sube el CI); las pruebas de notas pasan sin fijar numero.
- README: entrada v2.20.7 presente.

## Bugs / hallazgos
Ningun bug bloqueante.

1. Menor, fuera del alcance listado: `Js/Home_E/Home_Empresas.js:103-104` y `:776-777` (Historico de la empresa) aun usan `ajax.url(...).load()`. No duplica parametros, porque su `ajax` es una funcion personalizada (`SLS_ConsultaCompartida`) que ignora la URL. Pero esa funcion usa `estado_id` capturado en la primera llamada (`:117`, `:790`), asi que un filtro por estado posterior al primero podria enviar el estado viejo. No esta en los criterios del #213; conviene verificar o abrir issue aparte. Severidad: baja.
2. Informativo: los tests nuevos usan DataTable simulado en vm, no un navegador. La prueba real (development.slsrd.com) queda pendiente tras el despliegue.

## Veredicto
**APROBADO**
