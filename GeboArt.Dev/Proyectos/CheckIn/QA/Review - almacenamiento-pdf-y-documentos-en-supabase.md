---
tags: [CheckIn, review]
fecha: 2026-12-13
version: 0.6.2
---
# Review - Almacenamiento de PDF del corte y documentos de Puestos en Supabase (0.6.2)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - almacenamiento-pdf-y-documentos-en-supabase|Fix 0.6.2]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - almacenamiento-pdf-y-documentos-en-supabase|QA 0.6.2]]

## Hallazgos

### Bloqueantes
0 hallazgos bloqueantes detectados.

### Importante
- [Importante] src/lib/domain/storage/object-store.ts:96 - `??` no descarta la cadena vacía. Si alguien copia `.env.example` tal cual, `CHECKIN_STORAGE_LOCAL_DIR=` queda como `""` (dotenv lo lee así; comprobado: `parse('A=')` da `{"A":""}`), `path.resolve("")` apunta a la raíz del repo y el driver local escribe `daily-cuts/` y `company-documents/` en la raíz. `.gitignore` solo ignora `/storage/`. | Impacto: PDF de cortes (datos personales y de nómina) y documentos de empresa quedan sin ignorar en git y se pueden commitear por error. | Solución: `const configured = rootDir || process.env.CHECKIN_STORAGE_LOCAL_DIR?.trim() || path.join(process.cwd(), "storage");` y un test que fije `CHECKIN_STORAGE_LOCAL_DIR=""` y compruebe que escribe en `./storage`.

### Menores
- [Menor] src/app/admin/puestos/actions.ts:575 - `deletePositionAction` ya registra las claves huérfanas (D3), pero `deletePositionDocumentAction` sigue ignorando el `false` de `deletePositionDocumentFile`. | Impacto: un objeto huérfano en el bucket sin ningún rastro. | Solución: `if (!(await deletePositionDocumentFile(doc.fileKey))) console.error("[puestos] archivo no borrado del almacén", { companyId: s.companyId, documentId, key: doc.fileKey });`.
- [Menor] src/app/admin/puestos/actions.ts:530-535 - Cualquier error que no sea `StorageUnavailableError` devuelve `err.message` al cliente, por ejemplo el texto de `InvalidStorageDriverError` (nombra la variable de configuración) o mensajes de Prisma. El patrón ya existía. | Impacto: se filtran detalles internos de configuración o de BD al usuario. | Solución: tratar también `InvalidStorageDriverError` e `InvalidStorageKeyError` con el mensaje genérico de almacenamiento, y devolver "Error al subir el documento" para el resto de errores no controlados.
- [Menor] src/lib/domain/daily-cut/daily-cut-engine.ts:560-567 - Si el almacén falla, `pdfFileHash` se guarda igual, pero corresponde a un PDF que no existe en el almacén. El PDF regenerado lleva otra fecha de generación, así que su hash no coincidirá. | Impacto: el hash de no repudio del ADR 021 no se puede verificar en esos cortes. | Solución: guardar `pdfFileHash` solo si `pdfStoragePath !== null`, o documentar en el ADR que el hash solo vale para PDF almacenados.
- [Menor] src/app/admin/puestos/actions.ts:466-476 y 378-385 - El orden almacén → BD no es atómico. Una subida con fallo de BD deja el objeto huérfano. Un borrado de puesto con fallo de la transacción deja registros apuntando a objetos ya borrados. Ya pasaba antes con `fs`. | Impacto: inconsistencia rara entre bucket y BD. | Solución: en la subida, compensar en el `catch` con `deletePositionDocumentFile(fileKey)` si falla la transacción; en el borrado, borrar los objetos después del commit.

## Verificación por foco

| Foco | Resultado |
|---|---|
| Aislamiento por empresa | OK. Las claves llevan `{companyId}/` delante. `readDailyCutPdf` y `readPositionDocumentFile` comprueban el prefijo `${companyId}/cortes/` o `${companyId}/positions/` (con la barra, así `c1` no casa con `c10`). Las rutas comprueban `companyId` de la sesión antes de leer. La subida comprueba que el puesto pertenece a la empresa. |
| Path traversal y claves | OK. `assertSafeObjectPath` usa el conjunto `[A-Za-z0-9._-]` por segmento, rechaza vacíos, `.` y `..`, y limita a 512 caracteres. Se aplica en todas las operaciones de los dos drivers, y el driver local añade la comprobación con `startsWith(root/bucket + sep)`. `sanitizeFileName` siempre produce segmentos válidos, así que los nombres con tildes no rompen la subida. |
| Solo service role | OK. Se quitó el respaldo a `SUPABASE_ANON_KEY` (supabase-storage.ts:54) y en `src` no queda ningún uso salvo en tests. Sin credenciales en producción falla en cerrado (`strictConfig`). |
| Buckets privados | No se puede verificar en código; depende del runbook (M1 en staging). |
| Secretos | Ninguno en el diff; `.env.example` sin valores. |
| Upsert | OK. Solo el PDF del corte usa `upsert: true`; `uploadObject` mantiene `x-upsert: false` por defecto (justificantes sin cambio). |
| Fallo del almacén | OK. El corte se registra con `pdfStoragePath=null` y el `errorLog` solo lleva el nombre del error, sin datos. |
| Regeneración y rutas antiguas | OK. Una ruta de disco no empieza por `{companyId}/cortes/`, se toma como `null` y el `catch` existente regenera el PDF. |
| Borrado de puesto | OK. Borra por clave y registra las claves huérfanas (D3). |
| Reutilización | OK. El driver supabase delega en `uploadObject`, `downloadObject`, `deleteObject` y `createSignedUrl` de `supabase-storage.ts`, sin duplicar el cliente REST. |
| Contratos ADR 021/024 | OK. `pdfStoragePath` sigue siendo `String?` sin migración. El ADR 024 ya preveía "Supabase Storage / Local Fallback Driver, bucket company-documents". La clave `{companyId}/positions/...` coincide con el `fileKey` ya guardado, aunque el ADR 024:516 decía `companies/[companyId]/...`; la implementación previa ya usaba el formato actual, así que no hay ruptura. |
| Versión 0.6.2 | Coherente en package.json, package-lock.json, README y `.env.example`. |

## Comandos ejecutados (2026-12-13)

| Comando | Resultado |
|---|---|
| `npx vitest run` | 346 archivos pasan, 15 omitidos; 4957 tests pasan, 135 omitidos, 0 fallos |
| `npx vitest run -c vitest.flight.config.mts` | 5 pasan |
| `npx tsc --noEmit` | 0 errores (exit 0) |
| `npx eslint .` | 0 errores, 122 avisos preexistentes; los archivos nuevos no añaden avisos |

## Veredicto: LISTO PARA MERGE (APROBADO)
El hallazgo Importante (directorio local vacío) conviene corregirlo en el mismo 0.6.2 antes del commit, o como mínimo apuntarlo en Pendientes. Siguen pendientes las pruebas manuales M1 a M7 en staging antes de desplegar a producción.

> Nota persistida por el orquestador: el code-reviewer opera en solo lectura y entregó el contenido íntegro.
