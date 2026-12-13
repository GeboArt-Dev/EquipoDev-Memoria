---
tipo: fix
proyecto: CheckIn
estado: implementado, pendiente de QA y code-review
fecha: 2026-12-12
version: 0.6.2
tags: [CheckIn, fix]
---
# Fix - Almacenamiento de PDF del corte y documentos de Puestos en Supabase Storage (0.6.2)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Origen: bloqueante B3 de [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Evaluacion - Despliegue en Cloudflare Workers|Evaluación de Cloudflare Workers]] y pendiente "Almacenamiento efímero en Netlify" ([[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]). Flujo corto autorizado por el dueño (dev, QA, reviewer; sin spec ni ADR).

## Causa

En Netlify el disco es efímero y no se comparte entre instancias. `saveDailyCutPdf` (`daily-cut-engine.ts`) y `savePositionDocumentFile` (`documents-storage.ts`) escribían con `fs` bajo `process.cwd()/storage`, y las lecturas (`cortes/actions.ts`, `api/admin/cortes/[id]/pdf/route.ts`, ruta de documentos de Puestos) leían de ahí. Los archivos se perdían entre invocaciones (el PDF del corte se regeneraba, pero los documentos de Puestos no tienen otra fuente).

## Cambios

- Nueva abstracción `src/lib/domain/storage/object-store.ts`: interfaz `ObjectStore` (`put`, `get`, `delete`, `createSignedUrl`), validación `assertSafeObjectPath` y selector `getObjectStore()`.
  - Driver `supabase`: reutiliza el cliente REST ya existente en `supabase-storage.ts` (`uploadObject`, `downloadObject`, `deleteObject`, `createSignedUrl`), con falla en cerrado (`StorageUnavailableError`) en producción sin credenciales. Se añadió el parámetro `upsert` (por defecto `false`) a `uploadObject`.
  - Driver `local`: disco bajo `{CHECKIN_STORAGE_LOCAL_DIR o ./storage}/{bucket}/{clave}`; para desarrollo y pruebas.
- Selección: `CHECKIN_STORAGE_DRIVER` (`supabase` | `local`); sin valor, `supabase` si `NODE_ENV=production` y `local` en el resto.
- Claves y seguridad: segmentos ASCII `[A-Za-z0-9._-]`, sin vacíos, `.` ni `..`, máximo 512 caracteres; bucket `[a-z0-9-]`. La empresa va en la clave:
  - Corte: bucket `daily-cuts`, clave `{companyId}/cortes/{branchId}/{YYYY-MM-DD}.pdf` (`daily-cut-storage.ts`, con upsert para el recálculo).
  - Documentos: bucket `company-documents`, clave `{companyId}/positions/{positionId}/{docId}_{nombre saneado}` (igual que el `fileKey` ya guardado en BD, así la migración de archivos es 1 a 1).
- Lectura de corte: `readDailyCutPdf(companyId, pdfStoragePath)` devuelve null si el valor es heredado (ruta de disco) o no pertenece a la empresa; el flujo existente regenera el PDF.
- Lectura de documentos: `readPositionDocumentFile(fileKey, companyId)` exige que la clave empiece por `{companyId}/positions/`; la ruta pasa `doc.jobPosition.companyId`.
- Resiliencia del corte: si el almacén falla al guardar el PDF, el corte se registra igual con `pdfStoragePath = null` y `errorLog = "PDF no almacenado: <nombre del error>"`; el PDF se regenera al descargarlo o reenviarlo.
- Borrado de un puesto: antes `fs.rm` del directorio; ahora `deletePositionDocumentFiles` borra la clave de cada documento (no hace falta listar el bucket).
- La subida de documentos informa "El almacenamiento de archivos no está disponible. Intente de nuevo." si el proveedor falla.
- Permisos y autorización sin cambios (`requireManager`, `ADMIN_ROLES`, verificación de empresa y de sucursal del supervisor, regla de colaborador por puesto).
- Sin cambios de esquema de BD. `deletePositionDirectory` y `resolveDocumentStoragePath` se eliminaron (reemplazados por `deletePositionDocumentFiles` y `resolveDocumentStorageKey`).

## Archivos

Código: `src/lib/domain/storage/object-store.ts` (nuevo), `src/lib/domain/storage/documents-storage.ts`, `src/lib/domain/storage/supabase-storage.ts` (parámetro `upsert`), `src/lib/domain/daily-cut/daily-cut-storage.ts` (nuevo), `src/lib/domain/daily-cut/daily-cut-engine.ts`, `src/app/admin/cortes/actions.ts`, `src/app/api/admin/cortes/[id]/pdf/route.ts`, `src/app/admin/puestos/actions.ts`, `src/app/api/admin/puestos/[id]/documentos/[docId]/route.ts`.
Pruebas nuevas: `src/lib/domain/storage/object-store.test.ts` (24), `src/lib/domain/storage/documents-storage.test.ts` (4), `src/lib/domain/daily-cut/daily-cut-storage.test.ts` (4), y un caso nuevo en `tests/qa-adr021-daily-cut.test.ts`. Ajustadas: `tests/qa-adr021-daily-cut.test.ts`, `tests/qa-adr024-positions.test.ts`, `src/app/api/admin/cortes/pdf-route.test.ts` (mock del almacén en lugar de `fs`), `tests/qa-adr040-adenda2-fuentes.test.ts` (la versión ya no está fijada a 0.6.1).
Versión y docs: `package.json` y `package-lock.json` (0.6.2), `README.md` (sección 0.6.2), `.env.example`.

## Variables de entorno

| Variable | Uso |
|---|---|
| `CHECKIN_STORAGE_DRIVER` | `supabase` o `local`. Por defecto `supabase` en producción y `local` fuera de ella. |
| `CHECKIN_STORAGE_LOCAL_DIR` | Solo driver local; por defecto `./storage` (ignorado por git). |
| `SUPABASE_URL` (o `NEXT_PUBLIC_SUPABASE_URL`) | URL del proyecto Supabase (ya usada por selfies y justificantes). |
| `SUPABASE_SERVICE_ROLE_KEY` | Clave de servicio, solo servidor; secreto del GitHub Environment. |

Producción ya debería tener las dos de Supabase (las usan selfies y adjuntos de permisos); verificar. No se escribió ningún valor.

## Runbook para el dueño (no ejecutado)

### 1. Crear los buckets (staging y luego producción)
En el panel de Supabase, Storage, New bucket (o SQL equivalente ejecutado por el dueño):
- `daily-cuts`: **privado** (Public bucket desactivado), límite de archivo 5 MB, tipo permitido `application/pdf`.
- `company-documents`: **privado**, límite 15 MB, tipos `application/pdf`, `image/png`, `image/jpeg`, `application/msword`, `application/vnd.openxmlformats-officedocument.wordprocessingml.document`.
- No crear políticas para `anon` ni `authenticated`: la app accede solo con la clave de servicio (que omite RLS), así que sin políticas el acceso directo queda denegado.
- Comprobar que `leave-attachments`, `selfies-punches` y `biometrics-templates` también son privados.

### 2. Configuración de despliegue
Confirmar en los GitHub Environments `staging` y `production` que existen `SUPABASE_URL` y `SUPABASE_SERVICE_ROLE_KEY`. `CHECKIN_STORAGE_DRIVER` no hace falta (en producción el valor por defecto es `supabase`); si se define, que sea `supabase`. Desplegar primero a staging y probar: generar un corte, descargar su PDF desde `/admin/cortes`, subir y abrir un documento en `/admin/puestos`.

### 3. Migración de archivos existentes
- **PDF del corte**: no hay nada que migrar. Los `pdfStoragePath` antiguos son rutas absolutas de disco efímero; se tratan como ausentes y el PDF se regenera con los datos del corte (`breakdownJson`). Al recalcular o generar un corte nuevo se guarda con la clave nueva. Opcional: regenerar los cortes recientes desde `/admin/cortes` para poblar el bucket.
- **Documentos de Puestos**: el `fileKey` en BD no cambia. Solo los archivos que aún existan en un disco persistente (entorno local o servidor propio, carpeta `storage/company-documents/`) pueden copiarse al bucket `company-documents` conservando la ruta relativa como clave, por ejemplo con la CLI de Supabase (`supabase storage cp -r ./storage/company-documents/ ss:///company-documents --experimental`) o desde el panel. Los archivos que estaban solo en el disco de Netlify ya se perdieron: hay que volver a subirlos desde la ficha del puesto. Consulta de solo lectura para ver qué documentos hay que revisar: `SELECT id, "jobPositionId", "fileKey" FROM "PositionDocument";`.
- No se borra nada en origen hasta verificar la descarga en staging.

### 4. Verificación posterior
En el panel de Supabase, Storage: que aparezcan objetos bajo `daily-cuts/{companyId}/cortes/...` y `company-documents/{companyId}/positions/...`. Si la descarga del PDF del corte devuelve el PDF regenerado en lugar del guardado, revisar `errorLog` del corte (texto "PDF no almacenado").

## Resultados de pruebas (2026-12-12)

- `npx vitest run`: 344 archivos pasados, 15 omitidos; 4943 pruebas pasadas, 135 omitidas, 0 fallos.
- `npx vitest run -c vitest.flight.config.mts` (parte de `npm test`): 5 pruebas pasadas.
- `npx tsc --noEmit`: sin errores.
- `npx eslint .`: 0 errores (122 avisos de variables sin usar ya existentes; los archivos nuevos no añaden avisos).
- Cobertura nueva: adaptador Supabase con `fetch` simulado (URL, cabeceras, upsert, 404/400/5xx, red caída, firma de URL, sin credenciales en producción), driver local (guardar, sobrescribir, buckets aislados), rechazo de path traversal sin llamada de red, aislamiento por empresa de las claves, caída del almacén en el corte (se registra sin PDF y con `errorLog`).

## Riesgos y notas

- Con el driver `local` en producción (solo si se fija explícitamente) los archivos vuelven a ser efímeros en Netlify; no hacerlo.
- Un PDF regenerado sale con la fecha de generación actual, no la original (comportamiento ya existente del flujo de respaldo).
- `uploadObject` conserva el comportamiento anterior (`x-upsert: false`) para justificantes de permisos; solo el PDF del corte usa upsert.
- Pendiente: QA y code-review según el flujo corto.

## Correcciones post-QA (2026-12-13, misma versión 0.6.2)

QA rechazó la primera entrega por D1 ([[GeboArt.Dev/Proyectos/CheckIn/QA/QA - almacenamiento-pdf-y-documentos-en-supabase|QA]]). Corregido junto con D2 y D3:

- **D1.** `resolveStorageDriver` lanza `InvalidStorageDriverError` si `CHECKIN_STORAGE_DRIVER` tiene un valor distinto de `supabase`/`local` (vacío o solo espacios usa el valor por defecto). Se ajustó `object-store.test.ts` y se quitó el `it.fails` en `tests/qa-fix-almacenamiento-0-6-2.test.ts`.
- **D3.** `deletePositionDocumentFiles` ahora devuelve las claves no borradas; `deletePositionAction` las registra con `console.error` (companyId, positionId y claves, sin datos sensibles) y no bloquea el borrado en BD.
- **D2.** Se eliminó el respaldo a `SUPABASE_ANON_KEY` en `supabase-storage.ts`. Evaluación: ninguna dependencia (no está en `.env.example`, workflows, scripts, README ni notas de despliegue; solo la leía el propio código y las pruebas la vaciaban). Efecto: sin la service role, los justificantes, los PDF y los documentos fallan en cerrado en producción; selfies y plantillas siguen con su respaldo en memoria fuera de producción. Antes de desplegar, confirmar que `SUPABASE_SERVICE_ROLE_KEY` existe en cada entorno.
- Pruebas nuevas: `tests/fix-almacenamiento-0-6-2-post-qa.test.ts` (log de D3 y falla en cerrado solo con anon key).
- Resultados: `npx vitest run` 346 archivos pasan, 15 omitidos; 4957 pruebas pasan, 135 omitidas, 0 fallos. `npx tsc --noEmit` sin errores. `npx eslint .` 0 errores, 122 avisos preexistentes.
