---
tags: [CheckIn, qa]
fecha: 2026-12-12
version: 0.6.2
---
# QA - Almacenamiento de PDF del corte y documentos de Puestos en Supabase (0.6.2)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - almacenamiento-pdf-y-documentos-en-supabase|Fix 0.6.2]]

## Veredicto inicial (2026-12-12): RECHAZADO (ver reverificación; veredicto final: APROBADO)

Un criterio explícito falla (C1: el valor inválido de `CHECKIN_STORAGE_DRIVER` no se rechaza). Es un defecto menor de una línea; el resto del fix cumple. Tras corregir D1, re-verificar C1 y aprobar.

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| C1 Por defecto supabase en producción y local fuera; valor explícito respetado | `tests/qa-fix-almacenamiento-0-6-2.test.ts` C1 (getObjectStore); `object-store.test.ts` selección | OK |
| C1 Valor inválido rechazado | `it.fails` C1 "un CHECKIN_STORAGE_DRIVER inválido se rechaza" | FALLA (D1) |
| C2 PDF guardado en `daily-cuts` con clave `{companyId}/cortes/{branchId}/{fecha}.pdf`, upsert en recálculo | `qa-adr021` caso 1b; `daily-cut-storage.test.ts` | OK |
| C2 Fallo del almacén: corte con `pdfStoragePath=null` y `errorLog`; descarga y reenvío regeneran | `qa-adr021` caso 1b y caso 2; `pdf-route.test.ts` | OK |
| C3 Aislamiento por empresa (incluido prefijo c1 vs c10, clave ajena en BD) | QA C3 (3 tests) | OK |
| C3 Path traversal y claves malformadas | QA C3 "rechaza traversal"; `object-store.test.ts` (sin llamada de red) | OK |
| C3 Autorización de descarga (401/403/404 por tenant y rol) | `qa-adr024` B4, `pdf-route.test.ts` | OK |
| C3 Buckets privados, solo service role | Falla en cerrado sin credenciales (QA C3). Privacidad real del bucket: no verificable sin Supabase | OK parcial, ver manual M1 |
| C4 Subir, abrir, borrar documento y borrar puesto | QA C4 (subida, borrado de puesto con 2 archivos); `qa-adr024` B2/B3/B4 | OK |
| C4 Mensaje claro si el almacén no está disponible | QA C4 "mensaje claro" (sin escritura en BD) | OK |
| C5 Corte antiguo con ruta de disco se trata como ausente | QA C2 (rutas Windows y Linux); `daily-cut-storage.test.ts` | OK |
| C5 Justificantes sin cambio (upsert por defecto false) | QA C5 (cabecera `x-upsert: false`) | OK |
| C6 Regresión | Ver comandos | OK |
| C7 Sin secretos; `.env.example`, README y versión 0.6.2 coherentes | grep de secretos; package.json, package-lock, README repo y vault | OK |

## Tests añadidos

`tests/qa-fix-almacenamiento-0-6-2.test.ts`: 12 tests (11 normales y 1 `it.fails` que documenta D1). Usa el driver local real en un directorio temporal y `fetch` simulado; sin red ni BD.

## Comandos

| Comando | Resultado |
|---|---|
| `npx vitest run tests/qa-fix-almacenamiento-0-6-2.test.ts` | 12 pasan |
| `npx vitest run` | 345 archivos pasan, 15 omitidos; 4955 pruebas pasan, 135 omitidas, 0 fallos |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint .` | 0 errores, 122 avisos (los mismos preexistentes que reporta el dev) |

## Bugs encontrados

| Id | Severidad | Ubicación | Descripción |
|---|---|---|---|
| D1 | Menor (incumple criterio) | `src/lib/domain/storage/object-store.ts:55-59` | Repro: `resolveStorageDriver({CHECKIN_STORAGE_DRIVER:"s3", NODE_ENV:"production"})`. Esperado: error. Obtenido: ignora el valor y devuelve `supabase` (o `local` fuera de producción). El test del dev (`object-store.test.ts:40`) fija ese comportamiento. Un error tipográfico como `Supabse` en desarrollo pasaría a disco sin aviso. |
| D2 | Menor, preexistente | `src/lib/domain/storage/supabase-storage.ts:54` | `serviceKey` cae a `SUPABASE_ANON_KEY` si falta la service role. Falla en cerrado por RLS (no filtra datos), pero contradice "solo service role" y da errores confusos. Sugerido: exigir solo `SUPABASE_SERVICE_ROLE_KEY` en el driver de archivos privados. |
| D3 | Menor | `src/app/admin/puestos/actions.ts:379` | `deletePositionDocumentFiles` devuelve el número de borrados fallidos y se ignora: si el almacén falla, el puesto se borra en BD y los archivos quedan huérfanos sin rastro. Sugerido: registrar el conteo en la auditoría o en un log. |

## Pruebas manuales pendientes en staging

- M1: confirmar que `daily-cuts` y `company-documents` son privados (sin políticas anon/authenticated) y que una URL pública directa devuelve 400/404.
- M2: generar un corte, ver el objeto en `daily-cuts/{companyId}/cortes/{branchId}/{fecha}.pdf`, recalcularlo (upsert real, sin 409) y descargar el PDF desde `/admin/cortes`.
- M3: reenviar el correo del corte con PDF guardado y con un corte antiguo (ruta de disco): debe regenerar.
- M4: subir, abrir y borrar un documento en `/admin/puestos`; borrar un puesto con documentos y comprobar que desaparecen los objetos.
- M5: límites y tipos MIME de cada bucket (5 MB PDF; 15 MB y tipos de documento) con archivos reales.
- M6: con la service role retirada temporalmente, comprobar el mensaje "El almacenamiento de archivos no está disponible".
- M7: justificantes de permisos (`leave-attachments`) siguen subiendo sin sobrescribir.

## Reverificación (2026-12-13)

| Defecto | Verificación | Resultado |
|---|---|---|
| D1 C1 valor inválido | `object-store.ts:66` lanza `InvalidStorageDriverError` (clase en :42); vacío o espacios usa el valor por defecto. `it.fails` retirado de `tests/qa-fix-almacenamiento-0-6-2.test.ts:53` y pasa como test normal; el test del dev se ajustó | OK |
| D2 sin respaldo a ANON_KEY | `supabase-storage.ts:54` solo lee `SUPABASE_SERVICE_ROLE_KEY`; `grep` sin otro uso de `SUPABASE_ANON_KEY` en `src`; test `fix-almacenamiento-0-6-2-post-qa.test.ts` (falla en cerrado, sin red). Justificantes, selfies y plantillas siguen en verde (`leave-storage.test.ts`, `storage.test.ts`, `biometrics.test.ts`) y mi caso C5 (`x-upsert: false`) | OK |
| D3 huérfanos | `deletePositionDocumentFiles` devuelve las claves no borradas; `actions.ts:379-382` las registra con `console.error` y no bloquea el borrado en BD; test cubre el log | OK |
| Nota del Fix en la bóveda | Secciones originales intactas; añadida "Correcciones post-QA" (línea 86) | OK |

Comandos: `npx vitest run` 346 archivos pasan, 15 omitidos; 4957 pruebas pasan, 135 omitidas, 0 fallos. `npx tsc --noEmit` sin errores. `npx eslint .` 0 errores, 122 avisos preexistentes.

Observación: con la service role ausente fuera de producción, `uploadObject` sigue usando el almacén en memoria (comportamiento previo, no cambia). Las pruebas manuales M1 a M7 siguen pendientes en staging.

## Veredicto final: APROBADO
