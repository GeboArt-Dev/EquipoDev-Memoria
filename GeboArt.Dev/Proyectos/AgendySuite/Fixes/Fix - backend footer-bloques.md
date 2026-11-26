---
tags: [AgendySuite, fix]
---
# Fix - backend footer-bloques (ADR 013, tareas B1-B8)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · ADR: [[ADR/ADR 013 - footer-bloques-simple]] (Aprobado, D-1 a D-7 como recomendadas) · ADR 012 queda "Reemplazado parcialmente por ADR 013".

## Implementado
- Esquema idempotente: PA002, PA003 y 4 columnas en PA001 (bootstrap `InitFooterBloquesTables`, `core_bootstrap.go`, `SyncAllSequences`, migracion `db/migrations/20261125_footer_bloques_simple.sql`).
- Rutas `/api/configuracion/footer`: `GET /`, `GET /resuelto?nota=`, `POST /bloques`, `PUT|DELETE /bloques/{id}`, `PUT /notas` (todo o nada, devuelve el mismo cuerpo que `GET /`), `PUT /aviso-migracion` (204). `empresa_id` solo del JWT; body con claves desconocidas (incluido `empresa_id`) = 400 `JSON_INVALIDO`.
- Endpoint publico: `empresa.configuracion.footer` (FooterResuelto de la nota de cotizaciones); ya no expone `notas_cotizacion`.
- `PUT /api/configuracion` ignora `notas_cotizacion` / `notas_factura` y conserva los valores existentes (D-7). `GET /api/configuracion` los sigue devolviendo.
- Migracion legacy en Go por empresa (transaccion + `FOR UPDATE` + marcador `PA01_FOOTERMIGRADOEN`), en bootstrap y perezosa.

## Desviaciones (el contrato JSON no cambia)
1. La logica pura vive en `backend/internal/footer/` (resolver.go, migracion.go) y no en `services/`: `services` importa `repository`, y `repository` necesita el planificador (ciclo de imports). Solo afecta rutas internas.
2. La restriccion `UNIQUE (nota, espacio, orden)` de PA003 es `DEFERRABLE INITIALLY DEFERRED` para poder compactar el orden tras eliminar un bloque en una sola sentencia.
3. Las mutaciones (POST/PUT/DELETE de bloques y PUT /notas) ejecutan primero la migracion perezosa si el marcador es NULL, para que la migracion nunca corra sobre datos ya editados. Si falla: 500 `ERROR_INTERNO`.
4. `GET /footer` responde 500 si la migracion perezosa falla; `GET /resuelto` y el endpoint publico solo registran el error y devuelven el estado actual (publico: footer vacio si la resolucion falla).
5. `id` de ruta no entero o <= 0: 400 `JSON_INVALIDO`. Cuerpo > 64 KB: 400 `JSON_INVALIDO`. No se exige cabecera `Content-Type`.
6. En `PUT /notas` las claves `espacios` y `frase` de cada nota son obligatorias; ausentes = 400 `JSON_INVALIDO`.
7. Seccion legacy no reconocida sin cuerpo: se migra igual (el titulo queda como texto); seccion reconocida sin cuerpo se omite. Texto repetido dentro del mismo espacio no duplica la asignacion.
8. `GET /footer`: `bloques[].usos` y los arrays de espacios siempre son `[]` (nunca null); `usos` ordenado por nota y espacio.

## Tests
- `backend/internal/footer/*_test.go` (validaciones, resolver, planificador incl. propiedad 0 textos perdidos), `handlers/footer_handler_test.go`, `handlers/cotizacion_handler_test.go` (allowlist ampliada).
- `repository/footer_repo_integration_test.go`: unicidad, multi-tenant, FK compuesta, cascada y compactacion, todo o nada, migracion idempotente y concurrente. Se omite sin `LOCAL_DATABASE_URL_DEVELOPMENT`; no se ejecuto en esta sesion (sin base de desarrollo configurada en el entorno).

## Correcciones tras code-reviewer (CAMBIOS REQUERIDOS, 2026-11-25)
1. [Bloqueante] `UpdateConfiguracion`: si `GetConfiguracion` falla ya no se usa una config vacia (borraba el respaldo `notas_*` de ADR D-7 y las contrasenas cifradas). Ahora: `log.Printf` con empresa y error + 500 "No se pudo leer la configuración actual". La lectura pasa por la variable `obtenerConfiguracion` (sustituible en tests). Test: `TestUpdateConfiguracionFalloLecturaNoSobrescribe`.
2. [Medio] Migracion perezosa en el endpoint publico: el ADR 013 (2.4 y 5.8) exige migrar en la primera lectura publica, por lo que NO se pasa a solo lectura. Decision: cache de fallos `sync.Map[empresaID]time.Time` en `ObtenerFooterResuelto`; tras un fallo no se reintenta durante 5 min por empresa (un exito limpia la entrada). Tests: `TestDebeIntentarMigracionRespetaCacheDeFallos`.
3. [Medio] `ReemplazarNotasFooter` y `EliminarBloqueFooter` ejecutan `bloquearEmpresaFooter` (asegura fila PA001 + `SELECT 1 FROM "PA001" ... FOR UPDATE`) antes de tocar PA002/PA003: mismo orden de bloqueo que la migracion (PA001 primero), sin 23505 ni deadlocks entre ellas. Crear/editar bloque son una sola sentencia sin transaccion multi-tabla: no se bloquea (el 23505 por descripcion ya se mapea a 409).
4. [Bajo] Ids: `validarNota` rechaza `id <= 0 || id > MaxInt32` con 422 `BLOQUE_INEXISTENTE` (campo del espacio); `idFooter` usa `ParseInt(...,10,32)` (invalido o fuera de rango = 400 `JSON_INVALIDO`, como el contrato actual). Tests en `resolver_test.go` y `footer_handler_test.go`.
5. [Bajo] Migracion: `insertarBloqueMigrado` envuelve cada INSERT de PA002 en `SAVEPOINT footer_desc`; ante 23505 (indice `lower(descripcion)`) hace `ROLLBACK TO SAVEPOINT` y reintenta con sufijo " n" (n=2..50, base recortada a 80 caracteres). Se usan SAVEPOINT SQL porque `TxWrapper` no expone `Begin` anidado. Test unitario: `TestSufijarDescripcionNoSuperaLimite`; el reintento contra BD real no se ejecuto (sin BD de desarrollo en el entorno).

6. [Bajo, 2026-11-26] `migrarPerezosoConCache` no guarda en el cache de fallos los errores `context.Canceled` / `context.DeadlineExceeded` (son del llamante, no de la migracion): retorna antes del Store. La migracion se invoca via variable `migrarFooter` (sustituible en tests). Test: `TestMigrarPerezosoNoCacheaErroresDeContexto`.
