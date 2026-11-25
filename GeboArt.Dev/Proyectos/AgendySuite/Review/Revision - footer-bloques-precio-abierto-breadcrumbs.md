---
tags: [AgendySuite, revision]
---

# Revisión - footer por bloques, precio abierto y breadcrumbs

Proyecto: [[Proyectos/AgendySuite/Inicio]]
Fecha: 2026-11-25 · Revisor: code-reviewer · Persistido por el orquestador (el revisor es solo lectura).

## Veredicto: CAMBIOS REQUERIDOS (ronda 1)

Verificación: `go build`/`go test` OK, 87/87 tests .mjs, `npm run build` OK. Lint global rojo por deuda previa (sin errores nuevos según QA).

## Hallazgos
- **Bloqueante** `frontend/src/utils/documentoUtils.ts:431,446`: `upsertFooterBlockInNote` busca solo por clave de título conocida. Un bloque renombrado pasa a `custom` y se duplica al reinsertar (viola ADR 012 §2.1). Corrección: pasar el título anterior y buscar por clave o título normalizado; test de renombrado.
- **Bloqueante** README.md y `frontend/package.json:3`: falta versión SemVer (DoD global). README afirma "sin cambios de backend" (falso para precio abierto) y regla ">0" (backend es >=0).
- **Alto, preexistente** `backend/internal/handlers/factura_handler.go:1488`: `ActualizarFactura` usa `req.EmpresaID` del body (IDOR entre tenants). Fix de una línea (`EmpresaIDKey` del contexto, como `EmitirFactura:232`). Pendiente de decisión del dueño.
- **Medio** archivos nuevos sin versionar que el código versionado ya importa (`documentoUtils.ts`, `DocumentFooter.tsx`, `Breadcrumbs.tsx`, `breadcrumbs.ts`, `precio_abierto.go` y su test, tests .mjs, y los de la tarea de fecha inmutable). Hacer `git add` (migraciones con `-f`).
- **Medio** `backend/config/db.go:1238`: `regexp.MustCompile` dentro del bucle de `rewriteTableScopedSQL` (tarea de fecha inmutable, afecta todas las consultas). Precompilar.
- **Bajo** frontend exige precio >0, backend >=0 (autorizado: >=0).
- **Bajo** `db/README.USO.md`: sección PR duplicada. Línea vacía sobrante en `precio_abierto_test.go:11`.

## Ronda 2: APROBADO
Bloqueantes de la ronda 1 cerrados (upsert con título anterior, versión 0.2.0 y README, precio >= 0, README.USO.md sin duplicado). Tests .mjs 88/88, go build/test y tsc en verde.
Abiertos no bloqueantes:
- Medio `empresas/page.tsx:479-480`: el título anterior vive solo en memoria (useRef); título custom + recarga + renombrado duplica una vez. Propuesta: sembrar el ref desde el borrador de localStorage por empresa.
- Medio `empresas/page.tsx:475-482`: el ref se muta dentro del updater de `setConfigFiscal` (no puro; riesgo en StrictMode dev). Calcular los títulos anteriores fuera del updater.
- Bajo: precio vacío/null cuenta como 0 y pasa (aceptable con >= 0 autorizado).
- Bajo: carpetas `GeboArt.Dev/` y `Proyectos/` sin versionar en la raíz del repo (documentación fuera del vault); mover al vault con permiso del dueño.
- Medio (merge): archivos nuevos sin versionar; hacer `git add` (migraciones con `-f`).
Fuera de alcance: IDOR en `factura_handler.go:1488` (pendiente de decisión del dueño) y regex en bucle en `backend/config/db.go:1238` (tarea de fecha inmutable).

## Sin hallazgos
SQL parametrizado y filtrado por empresa, migración coherente con bootstrap, sin cambios en montos/ITBIS, sin XSS (sin `dangerouslySetInnerHTML`), accesibilidad de breadcrumbs correcta.
