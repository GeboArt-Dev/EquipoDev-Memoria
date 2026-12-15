---
tags: [smart-logic-solutions, review]
---
# Review - Limite JSON rango amplio (#222)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Rama: fix/222-reporte-json-grande · Fecha: 2026-12-14

**Veredicto final: APROBADO (listo para merge).** Primera pasada: CAMBIOS REQUERIDOS (rama atrasada respecto a development 2.21.1); corregido.

## Verificado
- `ControllerJsonAmplio : Controller` sobrescribe `Json(object, string, Encoding, JsonRequestBehavior)` (todas las sobrecargas de MVC 5 pasan por ella) con `MaxJsonLength = MaxJsonBytes` (64 MB, finito); conserva Data, ContentType, ContentEncoding y JsonRequestBehavior.
- `BaseController` y `EmpresaReporteController` heredan de ella; EmpresaReporte conserva `[ValidarSesion]` y `SessionState ReadOnly`. Controladores públicos (Acceso, App, Salud, WhatsAppWebhook, Invitación) sin cambios.
- Integración con development: nota 2.21.2 sobre 2.21.1; Tutor Cliente/Interno v2212, Delivery v2211; README "sobre la 2.21.1"; test de notas relajado (Interno >= Delivery) coherente con AGENTS.md.
- Tests C# `Tests/Reportes/JsonRangoAmplioTests.cs` (7 aserciones, control negativo con ~4,3 MB, `GetTypes()` protegido) incluidos en el CI.
- Pruebas: JS 1080/1080; C# 2786/0 (QA y dev).

## Menores resueltos
- Límite `int.MaxValue` → 64 MB.
- Parámetro `metodo` sin uso eliminado.
- `ReflectionTypeLoadException` controlada.
- Redacción del README ("`MaxJsonLength` de 64 MB").

## Pendiente
- Valorar a futuro un tope de rango o paginación en servidor (punto 3 del #222).
