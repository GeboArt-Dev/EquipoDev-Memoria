---
tags: [AgendySuite, qa]
fecha: 2026-11-25
autor: qa-engineer
version: "0.3.0"
---
# QA - footer-bloques-simple (ADR 013, Spec v2.1)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · Spec: [[Spec - footer-bloques-simple]] · ADR: [[ADR 013 - footer-bloques-simple]] · UX: [[UX - footer-bloques-simple]] · Backend: [[Fix - backend footer-bloques]] · Frontend: [[Implementacion - footer-bloques-simple]]

## Veredicto: APROBADO (condicionado)
Sin bugs Bloqueantes ni Altos. Condición antes de promover a `Production`: ejecutar `footer_repo_integration_test.go` contra una BD local de desarrollo y hacer la pasada manual de navegador/impresión (ver "No validado").

## Comandos ejecutados
| Comando | Resultado |
|---|---|
| `cd backend; go build ./... && go vet ./... && go test ./... -count=1` | OK. Todos los paquetes con tests en verde (`footer`, `handlers`, `repository`, `config`, `services`, `middleware`, `dgii`, `cmd/api`...) |
| `go test ./internal/footer -run Paridad -v` | OK, 6/6 casos del fixture compartido |
| `node --test frontend/src/__tests__/` | 95/95 pass, 0 fail |
| `cd frontend; npx tsc --noEmit` | limpio |
| `cd frontend; npm run build` | OK |
| ESLint por archivo vs HEAD (`git show HEAD:... \| eslint --stdin`) | Sin regresiones: DocumentFooter 0/0 (HEAD 0/0), documentoUtils 0/0 (0/0), api.ts 6e (6e), empresas 2e/2w (2e/2w), cotizaciones/[id] 12e/5w (igual), facturas/[id] 19e/9w (igual), v/cotizacion 4e/1w (igual). `components/politicas/*` y `footerBorradorLocal.ts`: 0 hallazgos |
| `gofmt -l` en archivos de footer | limpio (los demás listados son CRLF previos del árbol) |
| Integración `footer_repo_integration_test.go` | NO EJECUTADA: `LOCAL_DATABASE_URL_DEVELOPMENT` y `APP_TOPOLOGY` no están definidos en el shell. Los tests hacen `t.Skip` sin la variable |

## Test escrito por QA
- `backend/internal/footer/resolver_paridad_test.go` (`TestParidadResolutorConFixtureCompartido`): lee `frontend/src/__tests__/fixtures/footer_resolver.json` y exige que `NormalizarFrase` + `ResolverFooter` produzcan el mismo `FooterResuelto` que `resolverFooterLocal` (TS). Antes el fixture solo lo consumía el test Node. Verde.

## Tabla de verificación
| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| CA1.1 lista de bloques + "Nuevo bloque", sin `###`/chips | `footer_bloques_simple.test.mjs` (estático: sin `###`, "+ bloque", "Insertar todos" en empresas/politicas); lectura de `BibliotecaBloques.tsx` (descripción + `line-clamp-2`) | OK |
| CA1.2 crear con 4 líneas y recargar conserva literal | `TestValidarBloqueNormalizaYConservaLiteral`; repo sin transformar texto (solo `\r\n`); integración sin ejecutar | OK (lógica) / BD sin validar |
| CA1.3 descripción o texto vacíos no guarda | `TestValidarBloque` (vacía, solo espacios), `TestFooterBloqueValidacion422`; `validarBloque` TS | OK |
| CA1.4 1.001 rechaza, 1.000 guarda | `TestValidarBloque` (1000 con acentos/emoji, 1001 runas); `CHECK char_length` en DDL | OK |
| CA1.5 "cuenta qik" duplicado rechazado | Índice `lower(descripcion)` + mapeo 23505 a 409 (revisión SQL); `TestFooterIntegracionUnicidadSinMayusculas` omitido | OK (revisión) / BD sin validar |
| CA1.6 eliminar con confirmación + usos, cascada | `ConfirmarEliminarBloque.tsx` (lista usos); `EliminarBloqueFooter` (tx, FK cascade, compactación); integración omitida | OK (revisión) / BD sin validar |
| CA1.7 aislamiento por empresa | `empresaFooter` solo del JWT; todas las consultas filtran `PA02_EMPRESA`; `TestFooterHandlersRequierenEmpresaDelJWT`, `TestFooterBloqueRechazaEmpresaIDYClavesDesconocidas`; `TestFooterIntegracionMultiTenant` omitido | OK (revisión) / BD sin validar |
| CA2.1 3 espacios exactos | `TestCatalogoEspacios`; test Node `ESPACIOS_FOOTER` títulos | OK |
| CA2.2 agregar en máx. 2 clics | `AgregarBloqueMenu.tsx` (botón + ítem); sin prueba de navegador | OK (lectura) |
| CA2.3 sin duplicar en el mismo espacio | `bloquesDisponibles`; `TestValidarNotas` (id repetido -> 422); UNIQUE en PA003 | OK |
| CA2.4 subir/bajar/quitar y persistir | tests Node de operaciones de composición; `ReemplazarNotasFooter` (orden = posición); integración omitida | OK (lógica) / BD sin validar |
| CA2.5 mismo bloque en ambas notas; editar una vez | `TestValidarNotas` (mismo bloque en notas/espacios distintos válido); bloque único en PA002 | OK |
| CA2.6 sin bloques: "No hay bloques definidos" + "Nuevo bloque" | `AgregarBloqueMenu.tsx` líneas 131 y 169 | OK |
| CA3.1 texto idéntico en 3 vistas, sin descripción ni texto del sistema | `TestResolverFooter`, test Node "vista pública y vistas internas alimentan DocumentFooter con FooterResuelto", paridad Go/TS; las 3 vistas usan el mismo componente | OK (ver Hallazgo B3) |
| CA3.2 espacio vacío no aparece; 3 vacíos solo créditos | `TestResolverFooterVacioYFraseEnBlanco`; rama `hayContenido` de `DocumentFooter` | OK |
| CA3.3 editar bloque cambia facturas emitidas | Sin copia por documento: `getFooterResuelto("factura")` en cada carga | OK |
| CA3.4 número de cuenta completo y separado | Test Node estático: `whitespace-pre-line break-words`, sin `break-all` | OK (render real sin validar) |
| CA4.1 3 bloques fijos migran con título y contenido idénticos | `TestPlanTresBloquesEnAmbasNotasReutilizaBloque`, `TestPlanEncabezadosLegacyAcentosYAmpersand` | OK |
| CA4.2 secciones `###` reutilizan bloque si el texto coincide | `TestPlanReutilizaBloqueExistenteYEvitaColision`, `TestPlanMismoTextoRepetidoEnUnEspacioNoDuplicaAsignacion` | OK |
| CA4.3 reparto por título; resto a "Información fiscal y legal" / "Nota anterior" | `TestPlanTituloNoReconocidoVaAFiscalConTituloEnTexto`, `TestPlanPreambuloYNotaSinEncabezados` | OK |
| CA4.4 0 textos perdidos | `TestPlanNoPierdeTextos` (propiedad), `TestPlanTextoLargoSeDivide`, `TestPlanCRLFYSeccionReconocidaSinCuerpo`; notas legacy solo se leen (SELECT) y `UpdateConfiguracion` las congela | OK (planificador) / muestra 10+10 en BD sin ejecutar |
| CA4.5 frases vacías tras migrar | La migración no escribe frases (DEFAULT ''); `TestPlanNotasVacias` | OK |
| CA5.1 campo único con contador x/200 | `FraseCentralInput.tsx` (`total / 200`) | OK |
| CA5.2 201 rechaza, 200 guarda idéntica | `TestValidarNotas` (200 ok/201 rechazada), `validarFrase` TS, `VARCHAR(200)` | OK |
| CA5.3 saltos de línea a espacio | `TestNormalizarFrase`, fixture paridad "frase con saltos de linea", `FraseCentralInput` onChange | OK |
| CA5.4 frase centrada en las 3 vistas, solo cotizaciones | `DocumentFooter` (`text-center mx-auto`, entre columnas y créditos); cotización lee nota `cotizacion`, factura `factura`; público solo nota cotización | OK |
| CA5.5 frase vacía sin hueco | `ResolverFooter` devuelve ""; `frase !== ""` en el render; fixture paridad | OK |
| CA5.6 3 espacios vacíos + frase | Rama `hayContenido` con `ordenadas.length === 0`; fixture "solo frase" | OK |
| CA5.7 frase no visible entre empresas | Columnas en PA001 por empresa; consultas por `PA01_EMPRESA` del JWT / de la cotización pública | OK (revisión) |

## Verificaciones explícitas del encargo
- **(a) Multi-tenant**: `empresa_id` solo de `middleware.EmpresaIDKey`; `DisallowUnknownFields` en el decodificador (top-level y anidado) devuelve 400 `JSON_INVALIDO` si el body trae `empresa_id`; `ReemplazarNotasFooter` cuenta bloques con `PA02_EMPRESA=$1 AND id=ANY(...)` y compara con los pedidos (422 `BLOQUE_INEXISTENTE`); la FK compuesta `(PA03_BLOQUE, PA03_EMPRESA)` es la segunda barrera; PUT/DELETE filtran `AND "PA02_EMPRESA"` y devuelven 404 sin distinguir inexistente de ajeno. Conforme.
- **(b) Validaciones**: descripción 80 con trim y runas, texto 1.000 (runas, `\r\n` a `\n`), frase 200 en una línea, NUL rechazado, 200 ids por espacio, cuerpo 64 KB (`MaxBytesReader` + EOF tras el JSON). Cubierto por tests. Nota: un cuerpo >64 KB responde 400 (no 413); documentado en el Fix.
- **(c) Migración**: reparto por título, sufijos ` 2`, `(parte n)`, orden, reutilización, idempotencia por marcador + `FOR UPDATE`, notas legacy solo con SELECT. D-1 a D-7 reflejadas: D-1 `legacyNotas` solo NC/ND; D-2 título como primera línea en secciones no reconocidas; D-3 partes; D-4 sección "Notas" en factura normal; D-5 `footerBorradorLocal`; D-6 sin restricción de rol; D-7 `UpdateConfiguracion` conserva `NotasCotizacion/NotasFactura`.
- **(d) Endpoint público**: `ConfiguracionPublicaResponse` por allowlist (`formato_moneda`, `dias_validez_cotizacion`, `footer`); `FooterResuelto` solo lleva `clave`, `textos`, `frase`; sin ids, descripciones ni `notas_cotizacion` (test `TestBuildCotizacionPublicaResponse_SeguridadAllowlist` en verde). Si falla la resolución, footer vacío y log.
- **(e) Paridad**: el fixture no era consumido por Go; se escribió `resolver_paridad_test.go` (verde).
- **(f) aviso-migracion**: `api.put(url, undefined)` hace `JSON.stringify(undefined)` = sin cuerpo; el handler `MarcarAvisoMigracionFooter` no lee el cuerpo y responde 204; `parseJsonResponse` trata el texto vacío como `null`. Conforme.
- **(h) Regresión**: precio abierto (tests Node y `precio_abierto_test.go`), breadcrumbs y suite completa en verde; migración `20261125_productos_precio_abierto.sql` y bootstrap de PR001 sin cambios por esta feature.
- **(i) Documentación**: `package.json` en 0.3.0; `db/README.USO.md` documenta PA001 (4 columnas), PA002 y PA003 una sola vez (sin duplicados); README ya tenía la sección "Footer por bloques simple (v0.3.0)". QA añadió al final del README `### 📦 Nuevas Capacidades y Cambios (footer-bloques-simple)` y `### 🔧 Referencia Técnica de Funciones y Hooks` con 9 funciones nuevas (entre ellas `marcarAvisoFooterVisto`, que faltaba).

## Revisión manual del SQL (no probado contra Postgres)
- DDL idéntico en bootstrap y migración; `IF NOT EXISTS` en todo; `UNIQUE (id, "PA02_EMPRESA")` es destino válido de la FK compuesta; `UNIQUE (...ORDEN) DEFERRABLE INITIALLY DEFERRED` es sintaxis válida y permite compactar en una sentencia (nota: un UNIQUE diferible no puede ser árbitro de `ON CONFLICT`, y no se usa como tal).
- `ON CONFLICT ("PA01_EMPRESA") DO NOTHING` requiere `UNIQUE (PA01_EMPRESA)` en PA001: existe en `core_bootstrap.go` y en la migración histórica `20260612` (`UNIQUE(empresa_id)` renombrado por `tableColumnRenames`). `PA01_UPDATEDAT` también está en el mapa de renombrado, por lo que la columna existe.
- `INSERT ... SELECT $1::int, t.n, t.e, t.b, t.o FROM unnest($2::text[], $3::text[], $4::int[], $5::int[]) AS t(n,e,b,o)`: tipos coherentes con `[]string`/`[]int32` de pgx; todo o nada porque corre en la misma tx que el DELETE previo (el UNIQUE por bloque no es diferible, pero el DELETE antecede al INSERT).
- `FOR UPDATE` sobre PA001 serializa dos migraciones concurrentes; la segunda ve el marcador y sale. `ROW_NUMBER() OVER` en `UPDATE ... FROM` para compactar es válido; `rn` (bigint) se asigna a INTEGER por cast de asignación.
- Todas las consultas están parametrizadas.

## Bugs encontrados
| ID | Severidad | Descripción | Pasos | Esperado vs obtenido |
|---|---|---|---|---|
| B1 | Baja | `ReemplazarNotasFooter` convierte los ids a `int32` sin validar rango; `ValidarNotas` no exige ids positivos ni acotados | `PUT /footer/notas` con un id `4294967297` (2^32+1) en un espacio | Esperado: 422 `BLOQUE_INEXISTENTE`. Obtenido (por lectura, sin BD): el id se trunca a 1 y, si el bloque 1 existe en la empresa, se acepta. Sin fuga entre empresas (la consulta y la FK siguen filtrando por empresa). Sugerencia: rechazar ids <= 0 o > 2.147.483.647 en `validarNota` |
| B2 | Baja | `UpdateConfiguracion` usa `&ConfiguracionFiscal{}` si `GetConfiguracion` falla, y entonces `conf.NotasCotizacion/NotasFactura = ""` puede vaciar las notas legacy congeladas (respaldo de reversa del ADR 2.5). Patrón previo del handler (afecta igual a contraseñas), no introducido por 013 | Forzar error de lectura de configuración y guardar ajustes | Esperado: notas legacy intactas. Obtenido (por lectura): se escribe vacío. Sugerencia: abortar con 500 si `existingConf` no se pudo leer |
| B3 | Baja | `whitespace-pre-line` colapsa espacios consecutivos al pintar (el texto del DOM es idéntico, el espaciado visual no), por ejemplo "Linea 3  con espacios" | Texto con dobles espacios | CA3.1 exige idéntico carácter por carácter; el ADR 2.6 especifica `pre-line`, por lo que es una limitación aceptada de diseño; se deja constancia |
| B4 | Info | La navegación por sidebar/breadcrumbs (Link de Next) no dispara el diálogo de cambios sin guardar; solo cambio de pestaña y `beforeunload` | Editar pie sin guardar y pulsar otra opción del sidebar | Declarado por frontend-dev como límite conocido |
| B5 | Info | `GET /api/public/cotizaciones/{token}` (sin autenticación) puede disparar la migración perezosa (escritura) | Primera visita pública de una empresa sin marcador | Previsto por el ADR 5.8 (el bootstrap ya migra a todas al arrancar); fallo registrado y footer vacío |

## No validado
- Ejecución real contra PostgreSQL (integración, migración idempotente/concurrente, cascada, FK compuesta, UNIQUE diferible, muestra 10 cotizaciones + 10 facturas CA4.4). Los tests de integración corren `EnsureSchemaBootstrap` y borran filas de empresas 910001-910003 en `PA001/PA002/PA003`: ejecutarlos solo con `LOCAL_DATABASE_URL_DEVELOPMENT` apuntando a una BD local de desarrollo.
- Navegador: flujo de 2 clics, foco y teclado del menú/diálogos, lector de pantalla, responsive, contraste WCAG en pantalla real.
- Impresión/PDF reales y comparación carácter por carácter entre vista interna, PDF y vista pública con datos reales; saltos de página con footers largos.
- `npx modern-web-guidance legacy-scan` (ADR 7.3 punto 2) no se ejecutó.
- Calidad visual: pantalla de configuración sin KPIs ni gráficos (no aplica); estados carga, vacío, error, éxito y deshabilitado verificados por lectura de código, no en navegador.

## Verificación de cierre (2026-11-26)
- `go build ./...`, `go vet ./...`, `go test ./... -count=1`: OK. `node --test frontend/src/__tests__/`: 96/96. `tsc --noEmit` y `npm run build`: OK.
- `aplicarEmpresaAutenticada` (ActualizarFactura, EmitirFactura): solo sobrescribe `req.EmpresaID` con el del JWT; 401 únicamente si no hay empresa en contexto. `internal/dgii` y `pkg/dgii` sin diff (firma/envío DGII intactos).
- `footer_repo.go`: Canceled/DeadlineExceeded no se cachean. `DocumentFooter.tsx`: `whitespace-pre-wrap break-words` aplicado.
- README.md y frontend/package.json en 0.3.0; `db/README.USO.md` sin encabezados duplicados.
- Pendiente de versionado: archivos nuevos `??` y `git add -f` para migraciones `.sql`.
- Veredicto de cierre: **APROBADO**.
