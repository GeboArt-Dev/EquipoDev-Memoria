---
tags: [Smart Logic Solutions, dev]
tipo: dev
feature: vista-seguimiento-ordenes-sin-coordinar
issue: 165
rol: backend-dev
fecha: 2026-12-13
---

# Dev - Vista seguimiento ordenes sin coordinar (backend)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 016 - Vista seguimiento ordenes sin coordinar|ADR 016]] · Worktree `D:\GeboArt.Dev\SLS-wt-165` (rama `feat/165-vista-sin-coordinar`, base production 2.12.5). Sin commit ni push.

## Entregado (tareas B-1 a B-10)
- **B-1 Migracion 040** (`mssql_database/Migrations/040_sin_coordinar_vista.up.sql` / `.down.sql`): columna `SLS_WA_CONFIG.POR_VENCER_H` (TINYINT, defecto 2, CHECK 1..12), indice `IX_SLS_WA_ORDEN_GESTIONADA`, SP nuevos `sp_SLS_WA_Sin_Coordinar_Listar` (3 conjuntos, `@SoloCabecera`) y `sp_SLS_WA_Config_PorVencer_Guardar` (auditado en `SLS_WA_CONFIG_HIST`), y `CREATE OR ALTER` de `Orden_Marcar_Gestionada` (`YA_GESTIONADA:nombre|fechaISO`) y `Factura_Completar_Datos` (celular editable con `SIN_COORDINACION` + `SUBMOTIVO='SIN_WHATSAPP'`). Compuertas 51200 (up) y 51291 (down); el down restaura los cuerpos exactos de la 019. Casos en `mssql_database/tests/040_sin_coordinar_vista_casos.sql`.
- **B-2/B-3**: DTO (`BotSinCoordinarCabecera/Fila`, `BotGestionadaHoyFila`, `BotSinCoordinarListado`, `BotPorVencerGuardado`), `LlamadasBot`, `CD_WhatsAppBot` y `TraductorErroresBot` (51208 con detalle -> usuario, fecha y mensaje "a las h:mm AM/PM" en hora RD; `VALIDACION:porVencerH`).
- **B-4** `CapaNegocio/WhatsAppBot/SinCoordinar.cs`: semaforo, `ConstructorSinCoordinar` (ruta asignada > elegida > ofrecida; orden `tieneRuta DESC, SalidaUtc, SinCoordUtc, CodigoId`; contadores; truncado), `ValidadorPorVencer`, `IRepositorioSinCoordinar`, `CN_SinCoordinar` (fallos -> `ERROR_CARGA` sin detalle).
- **B-5** `AccionPanelBot.SinCoordinar` (interno + ASIGNAR) y `PorVencerGuardar` (administrador) al final del enum; `TokenListas.DerivarClave`.
- **B-6** Avisos: A1 en `ProcesadorOrden` (`ReaccionarAsync` y tambien `AplicarCierre`, para la cancelacion por factura devuelta/borrada, que no pasa por `ReaccionarAsync`); A2 en `MaquinaBot` (fila 5b: transicion solo de aviso, sin escribir en la base).
- **B-7** `SinCoordinarHub`, `AutorizarSinCoordinarAttribute` (clave derivada `sin-coordinar`), `NotificadorListasSignalR.EmitirADos` (dos grupos, cada entrega con su propio try/catch).
- **B-8** Controlador: `Sin_Coordinar`, `Sin_Coordinar_Listar`, `Sin_Coordinar_Token`, `Config_Por_Vencer`, `Config_Por_Vencer_Guardar`; A3 en `Factura_Completar_Datos` y `Factura_Delivery_Guardar_Modificar` (solo ediciones, `CODIGO_ID > 0`).
- **B-9** csproj web: 2 `Compile` de hubs y 4 `Content` (vista y 3 JS); csproj de negocio: `SinCoordinar.cs`.
- **B-10** `Tests/WhatsAppBot/BotSinCoordinarTests.cs` (SC01 a SC18), registro en `WhatsAppUnitTests.cs` y compilacion en `backend-iis-deploy.yml`.

## Ajustes a pruebas existentes (consecuencia directa del cambio)
- `BotCapaDatosTests`: 68 llamadas (2 nuevas) y exencion de `@SoloCabecera` solo para `Sin_Coordinar_Listar`; la 040 entra en la lectura de parametros.
- `BotConfigFeriadosTests` / `BotWebhookPanelTests`: 12 POST, 27 acciones asincronas.
- `BotMaquinaTests` fila 5/5b: el boton con orden cerrada ya no tiene 0 transiciones sino ninguna con cambio de orden (la de aviso A2).
- `BotListasRutaTests`: bandera `FallaCompletar` en el repositorio falso.

## Verificacion
- Compilacion: MSBuild `SLS_MVC.sln /p:Configuration=Debug` sin errores (paquetes restaurados en el worktree con `/t:Restore /p:RestorePackagesConfig=true`; `packages/` esta ignorado por git).
- `DbMigrator validate --dir mssql_database\Migrations`: OK (incluye la 040).
- Pruebas C# (mismo comando de compilacion del CI, Roslyn csc): **2235 aprobadas, 0 fallidas**.
- Pruebas node (`Tests/Etiquetas`, `Tests/Notas`, `Tests/WhatsAppBot`): ver resultado en el informe de sesion.

## Pendiente
- Los casos SQL `040_sin_coordinar_vista_casos.sql` y la migracion contra una base real no se ejecutaron (no hay SQL Server en el entorno): QA debe correrlos en development (editar `@BD_ESPERADA`). Aplicar la 040 en production requiere la compuerta del dueño.
- Antes de fusionar a development: comprobar que la 039 no redefina `Orden_Marcar_Gestionada` ni `Factura_Completar_Datos`, y renumerar el ADR 015 a 041/042.
- Commit tipo `fix(whatsapp): ...` para obtener 2.12.6; el CI sube `VERSION` y `AppVersion`.
