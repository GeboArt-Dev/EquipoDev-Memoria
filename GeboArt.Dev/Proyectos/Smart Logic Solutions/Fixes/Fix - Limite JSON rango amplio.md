---
tags: [smart-logic-solutions, fix]
---
# Fix - Limite JSON en reportes con rango amplio (#222, v2.21.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
`Controller.Json` serializa con `JavaScriptSerializer` y `MaxJsonLength` por defecto (~2 MB). `Factura_Delivery_Consultar` con mas de ~2,5 mil facturas (desde 15/11/2026) lo superaba y lanzaba excepcion (500). Ningun controlador ajustaba el limite; `maxJsonLength` y `aspnet:MaxJsonDeserializerMembers` del Web.config no afectan a `Controller.Json`.

## Decision
- Nueva clase base `ControllerJsonAmplio : Controller` (en `Controllers/BaseController.cs`) que sobrescribe `Json(object, string, Encoding, JsonRequestBehavior)` -> `JsonResult` con `MaxJsonLength = int.MaxValue` y el resto igual. Todas las sobrecargas de `Json()` pasan por ahi.
- `BaseController : ControllerJsonAmplio` (cubre 33 controladores).
- `EmpresaReporteController` hereda de `Controller` con `[ValidarSesion]`; cambiarlo a `BaseController` habria anadido carga de permisos y redireccion, asi que hereda directo de `ControllerJsonAmplio` (sin cambiar su comportamiento).
- Sin RecursionLimit. Fuera: Acceso, App, Salud, Invitacion, WhatsAppWebhook (publicos/sin listados), WhatsAppBot (Content + Newtonsoft), Api_Factura (Web API).

## Endpoints de reportes revisados
Cubiertos (BaseController): Factura_Delivery (Consultar, Consultar_H_A), Factura_Envios (Consultar, Consultar_H_A), Factura_Reporte (Ventas_Fiscales, Conciliacion, Rendimiento_Logistico), Reportes (Reporte_Pago_Delivery, Reporte_Historial_Delivery, Obtenersp_Reporte_Pago_Consulta_Delivery, Marcar_*), Delivery (Consultar, Consultar_Activos).
Cubierto (ControllerJsonAmplio): EmpresaReporte (Efectividad_Entrega y demas).
No aplica: Empresa_Reporte (solo vista).

## Pruebas
JS 1070/1070. C# 2786 aprobados, 0 fallidos (7 nuevas en `Tests/Reportes/JsonRangoAmplioTests.cs`). Se ajusto `Tests/Notas/notas-version.test.js` (claves del Tutor: Interno >= Delivery).
