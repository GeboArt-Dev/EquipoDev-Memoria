---
tags: [agendydb, qa]
fecha: 2026-11-10
estado: aprobado
---
# QA - Crear proyecto y arranque
Proyecto: [[GeboArt.Dev/Proyectos/AgendyDB/AsDB|AgendyDB]].
Entrega revisada: [[GeboArt.Dev/Proyectos/AgendyDB/Fixes/Fix - crear-proyecto-arranque]].

## Veredicto
APROBADO para el arreglo de arranque. El atributo NonAction excluye el filtro interno del descubrimiento de acciones y conserva su funcionamiento.

## Validacion independiente
- dotnet run --project tests/AgendyDB.Api.Tests -c Release: exit 0, 45 aserciones.
- Kestrel real y SQLite aislada: crear proyecto 201, consultar proyecto 200 con nombre guardado; origen externo 403; proyecto inexistente 404.
- go test ./... en packages/core: exit 0.
- npm run test:migrations en apps/web: exit 0, tres pruebas unitarias y suite de navegador con solicitudes simuladas.
- npm run build en apps/web: exit 0.
- Prueba de regresion inspeccionada: registra controladores reales y ejecuta MapControllers, reproduciendo el punto de fallo. La ejecucion anterior al parche fue acreditada por backend-dev; QA no revirtio codigo concurrente para repetirla.

## Limites
El formulario de crear proyecto del navegador no fue probado contra la instancia habitual por QA. La creacion HTTP se comprobo con almacenamiento aislado, sin modificar datos del usuario. El arranque de la instancia habitual queda a cargo de backend-dev.
NU1903 de SQLite continua; no causa esta excepcion. Build web emite avisos de anotaciones SignalR y tamano de bundle. No se modifico codigo durante QA.
