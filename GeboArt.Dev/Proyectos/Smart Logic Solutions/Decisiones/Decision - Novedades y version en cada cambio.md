---
tags: [SLS, decision]
fecha: 2026-12-05
---
# Decision - Novedades y version en cada cambio

Proyecto: [[SLS]]

## Regla (dueño)
Siempre que se hagan cambios debe indicarse de forma fácil qué cambió. Si se cambia la versión, se cambia en todos los lugares a los que el CI/CD no llega y se publican las novedades para el usuario.

## Cómo versiona el CI/CD
- Job `build` de `.github/workflows/backend-iis-deploy.yml` ejecuta `scripts/bump-version.ps1 -Apply -Push`.
- Calcula SemVer por commits convencionales desde el último tag `vX.Y.Z` (`feat` = menor, `fix/perf/refactor/revert/security` = parche, `!`/BREAKING = mayor).
- Solo escribe `VERSION` y `CapaPresentacionAdmin/Web.config` (`AppVersion`), y hace commit `chore(release): vX.Y.Z [skip ci]` + tag. Tras cada despliegue: `git pull --tags`.
- Si `VERSION` ya es mayor que el último tag (subida manual), solo crea el tag, sin commit.
- El pie del menú ("SLS vX.Y.Z") y el endpoint `/App/Version` leen la versión de `VERSION` vía metadatos del ensamblado.

## Lo que se hace a mano (el CI no llega)
1. Entrada de la versión en `CapaPresentacionAdmin/Js/Notas_Version.js` (Nuevo/Mejorado/Corregido, con "Dónde:", puntos `{ texto, para: [...] }` por tipo de usuario). La clave de "visto" es `notas-<versión>`, por lo que el aviso y el punto rojo del botón (i) reaparecen solos.
2. Clave `NOVEDADES` en `Js/Tutor.js` (aviso de respaldo y usuarios Delivery, que no usan las notas).
3. `README.md`: versión actual, registro de cambios, número de pruebas.
4. Tests que fijan la versión (`Tests/Notas`, `Test_Notas*` en `Tests/WhatsAppUnitTests.cs`).
5. Hash de caché de `Notas_Version.js`/`Entrenamiento.css`: automático (MD5 por contenido), no requiere acción.

Persistido en `AGENTS.md` (sección "Notas de versión y novedades").

## Tipo de commit y tests (code-review 2.3.0)
- Según `bump-version.ps1`: `feat:` sube menor; `fix|perf|refactor|revert|security:` parche; `!:` o `BREAKING CHANGE:` mayor. `docs`, `chore`, `test`, `style`, `build`, `ci` no suben versión: el commit que solo añade novedades/README tras un release debe ser `docs(...)` o `chore(...)`.
- El CI hace commit+tag+push del release: `git pull --tags` antes de seguir.
- Los tests no fijan el número de versión (el CI hace el bump antes de correrlos): comprueban coherencia `VERSION` = `Web.config`.
- `notaVigente` usa la nota más reciente <= versión actual; la clave de "visto" es la de esa nota, así que subir versión sin notas no repite avisos ni muestra textos viejos.
