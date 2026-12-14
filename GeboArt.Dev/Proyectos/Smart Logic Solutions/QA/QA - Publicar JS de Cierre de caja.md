---
tags: [Smart Logic Solutions, qa]
---
# QA - Publicar JS de Cierre de caja (v2.17.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Fix: [[Fix - Publicar JS de Cierre de caja]] · Rama `fix/136-publicar-js-cierre` (worktree `SLS-wt-136fix2`, sin commit).

## Verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| Los dos JS nuevos se publican | `.csproj` con 2 `<Content Include>`; WebPublish (Release, `DeployOnBuild`) y revisión de `obj\Release\Package\PackageTmp\Js\Cierre_Caja`: ambos presentes | OK |
| Todo `/Js/` referenciado por vistas está en el `.csproj` | `publicacion-js-csproj.test.js` (caso 1) | OK |
| Los 2 JS de la 2.17.0 están registrados | `publicacion-js-csproj.test.js` (caso 2) | OK |
| El test falla sin el arreglo | Con el `.csproj` original: 2 fallos listando Contador y Transferencias | OK |
| El CI recoge el test | `backend-iis-deploy.yml` ejecuta `Tests/Notas/*.test.js` | OK |
| Suite JS completa (globs del CI) | `node --test` | OK (788/788) |
| Compilación | MSBuild `SLS_MVC.sln` Debug + paquete Release | OK |
| Nota 2.17.1 | `Notas_Version.js`: Corregido, Interno, "Dónde:" (cubierta por tests de Notas) | OK |
| Clave Tutor `2026-12-v2171` | `notas-version.test.js` ajustado; SC16 (regex de clave) | OK |
| C#: `BotSinCoordinarTests` SC16 (nota más reciente trae el punto de Sin coordinar) | Runner `WhatsAppUnitTests.exe` compilado como en el CI | OK tras corrección (revalidado) |

Nota: el publish a carpeta (`PublishUrl`) con WebPublishMethod=FileSystem generó paquete (`WebPublishMethod` no aplicó por la configuración del proyecto); se verificó el staging `PackageTmp`, que es el contenido que se empaqueta.

## Bugs

1. **SC16 falla en el runner C# (Severidad: Alta, rompe el CI)**
   - Pasos: compilar y ejecutar `WhatsAppUnitTests.exe` con el bloque del workflow.
   - Esperado: 2491 en verde (lo afirma el README).
   - Obtenido: 2490 OK, 1 FALLA: `SC16: la nota mas reciente trae en Nuevo el punto de ordenes sin coordinar para Interno`.
   - Causa: `Test_SC16_Novedades` (`Tests/WhatsAppBot/BotSinCoordinarTests.cs`, ~l.495-508) solo mira la primera o segunda nota; al añadir 2.17.1 el punto de Sin coordinar (2.16.0) queda en la tercera. El test JS equivalente sí se amplió a las tres más recientes; el C# no.
   - Arreglo sugerido: ampliar la ventana a la tercera nota en ese test (no fijar versiones) y corregir en README el recuento de pruebas C#.

## Veredicto: **APROBADO** (revalidado tras corregir SC16)
Fix de publicación verificado. Revalidación: el dev corrigió SC16 (busca la nota con el punto en cualquier posición, sin fijar versión); runner C# recompilado 2491 OK / 0 fallos; suite JS 788/788. El bug 1 queda resuelto.
