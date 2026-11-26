---
tags: [AgendySuite, adr]
proyecto: "[[AgendySuite]]"
adr_numero: "013"
estado: "Aprobado"
fecha: "2026-11-25"
autor: "architect"
spec: "[[Spec - footer-bloques-simple]] (v2.1, aprobada)"
ux: "[[UX - footer-bloques-simple]] (aprobado)"
reemplaza: "[[ADR 012 - footer-politicas-internas-y-breadcrumbs]] (solo la parte de footer; breadcrumbs sin cambios)"
---

# ADR 013 - Footer por bloques (versión simple): biblioteca de bloques, composición por nota y frase central

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · Spec: [[Spec - footer-bloques-simple]] · UX: [[UX - footer-bloques-simple]] · Reemplaza el footer de [[ADR 012 - footer-politicas-internas-y-breadcrumbs]].

Estado: **Aprobado** por el dueño (2026-11-25) con D-1 a D-7 según lo recomendado.

---

## 1. Contexto

### 1.1 Historias cubiertas
| Historia | Criterios | Cobertura en este ADR |
|---|---|---|
| HU1 Gestionar bloques | CA1.1-CA1.7 | Tabla `PA002`, endpoints `POST/PUT/DELETE .../bloques`, validaciones 80/1.000, unicidad sin mayúsculas, aislamiento por empresa |
| HU2 Insertar bloques en notas y espacios | CA2.1-CA2.6 | Tabla `PA003`, `PUT .../notas` (todo o nada), unicidad bloque por espacio |
| HU3 Footer literal | CA3.1-CA3.4 | Contrato `FooterResuelto` único para vista interna, impresión/PDF y vista pública; `DocumentFooter` sin texto añadido |
| HU4 Migración | CA4.1-CA4.5 | Migrador Go idempotente por empresa con marcador `PA01_FOOTERMIGRADOEN` |
| HU5 Frase central | CA5.1-CA5.7 | Columnas `PA01_FRASECOTIZACION` / `PA01_FRASEFACTURA` (≤200, una línea) |

### 1.2 Diagnóstico del estado actual (lo que construyó ADR 012)
- [Seguro] ADR 012 no tiene backend: los 3 "bloques fijos" viven solo como secciones `### Título` dentro de `PA01_NOTASCOTIZACION` / `PA01_NOTASFACTURA` (TEXT en `PA001`) o como borrador en `localStorage` (`agendysuite:politicas-bloques:<empresa_id>`). Lo que solo está en `localStorage` no es visible para el servidor.
- [Seguro] `frontend/src/utils/documentoUtils.ts` contiene el parser de ADR 012 (`parseDocumentFooterBlocks`, `dividirSecciones`, `upsertFooterBlockInNote`, `extractFooterBlocksFromNotes`, `DEFAULT_FOOTER_BLOCKS`) y además el parser heurístico previo `parseDocumentNotes`, que hoy solo se re-exporta y se usa en tests (código muerto en producción).
- [Seguro] `frontend/src/components/DocumentFooter.tsx` recibe `notasRaw`, agrupa por columnas, muestra el título del bloque como subtítulo (`text-sm font-semibold`) en bloques reconocidos, muestra el título como cabecera de columna en secciones personalizadas, renderiza el preámbulo sin encabezado y tiene el botón "Copiar cuenta" (`numeroCuentaDetectado`).
- [Seguro] Consumidores de `DocumentFooter`:
  - `app/cotizaciones/[id]/page.tsx`: `notasRaw={empresa?.configuracion?.notas_cotizacion || cotizacion.notas}` (la cotización además muestra `cotizacion.notas` en su sección "Notas" propia).
  - `app/v/cotizacion/[token]/page.tsx`: igual, con `empresa.configuracion.notas_cotizacion` del endpoint público.
  - `app/facturas/[id]/page.tsx`: `notasRaw={esDocumentoModificatorio ? factura.notas : (empresa?.configuracion?.notas_factura || factura.notas || "")}`. La factura **no** muestra `factura.notas` en ninguna otra sección.
- [Seguro] Endpoint público `GET /api/public/cotizaciones/{token}` → `BuildCotizacionPublicaResponse` → `BuildEmpresaPublica` proyecta por allowlist `ConfiguracionPublicaResponse{formato_moneda, dias_validez_cotizacion, notas_cotizacion}` (`backend/internal/handlers/cotizacion_handler.go`).
- [Seguro] El PDF se genera en el cliente (impresión de la misma página) y se sube con `FormFile("pdf")`; no hay render de footer en el backend. Basta con que las 3 vistas usen el mismo componente y el mismo contrato.
- [Seguro] `PUT /api/configuracion` reescribe todas las columnas de `PA001` desde el body (incluidas las notas) y `GetConfiguracion` usa un LRU cache por empresa. Las tablas `PA002` y `PA003` están libres.
- [Seguro] Pre-flight de memoria: `HV-FE-001` (primitivas nativas sobre librerías JS) aplica a la UI; no hay hipótesis invalidadas que afecten al modelo de datos. No existe carpeta `Aprendizaje/` del proyecto.

---

## 2. Decisión

### 2.1 Resumen
Se reemplaza el footer basado en texto con marcadores por un **modelo relacional mínimo**:
1. **`PA002` Bloques de footer** (biblioteca por empresa: descripción + texto).
2. **`PA003` Asignaciones de bloques** (nota × espacio × orden → bloque).
3. **Dos columnas nuevas en `PA001`** para la frase central por nota y dos para el control de la migración.

El backend **resuelve** el footer y entrega a todas las vistas el mismo objeto `FooterResuelto` (espacios no vacíos en orden fijo + textos literales + frase). El frontend solo pinta.

```mermaid
flowchart LR
  subgraph Admin["Políticas internas (empresas?tab=politicas)"]
    Bib["Zona 1: Biblioteca"] -->|"POST/PUT/DELETE /api/configuracion/footer/bloques"| API
    Comp["Zonas 2-3: Espacios + frase (Cotizaciones | Facturas)"] -->|"PUT /api/configuracion/footer/notas (todo o nada)"| API
    Prev["Vista previa = DocumentFooter con estado sin guardar"]
  end
  API["Go chi: footer_handler.go"] --> Repo["footer_repo.go (pgx, tx)"]
  Repo --> PA002[("PA002 bloques")]
  Repo --> PA003[("PA003 asignaciones")]
  Repo --> PA001[("PA001 frases + marcador migración")]
  Repo --> Res["ResolverFooter(empresa, nota)"]
  Res -->|"GET /api/configuracion/footer/resuelto?nota="| Interna["Vista interna cotización/factura + impresión/PDF"]
  Res -->|"GET /api/public/cotizaciones/{token} -> empresa.configuracion.footer"| Publica["Vista pública /v/cotizacion/[token]"]
  Interna & Publica & Prev --> DF["DocumentFooter.tsx (render literal)"]
```

### 2.2 Modelo de datos

#### `PA001` (columnas nuevas)
| Columna | Tipo | Uso |
|---|---|---|
| `PA01_FRASECOTIZACION` | `VARCHAR(200) NOT NULL DEFAULT ''` | Frase central del footer de cotizaciones |
| `PA01_FRASEFACTURA` | `VARCHAR(200) NOT NULL DEFAULT ''` | Frase central del footer de facturas |
| `PA01_FOOTERMIGRADOEN` | `TIMESTAMP NULL` | Momento en que la empresa pasó al modelo de bloques. `NULL` = pendiente de migrar |
| `PA01_FOOTERAVISOVISTO` | `BOOLEAN NOT NULL DEFAULT FALSE` | Banner "Pasamos tus notas anteriores a bloques" descartado |

`PA01_NOTASCOTIZACION` / `PA01_NOTASFACTURA` **se conservan intactas** como respaldo de solo lectura (ver 2.5).

#### `PA002` Bloques de footer
| Columna | Tipo | Regla |
|---|---|---|
| `id` | `SERIAL PRIMARY KEY` | Identificador estable |
| `PA02_EMPRESA` | `INTEGER NOT NULL` | Tenant |
| `PA02_DESCRIPCION` | `VARCHAR(80) NOT NULL` | Guardada con `trim`; ≥1 carácter; única por empresa sin distinguir mayúsculas |
| `PA02_TEXTO` | `TEXT NOT NULL` | Literal (solo `\r\n`→`\n`); 1-1.000 caracteres (`char_length`) |
| `PA02_ORIGEN` | `VARCHAR(12) NOT NULL DEFAULT 'USUARIO'` | `USUARIO` o `MIGRACION` (permite auditar y revertir la migración) |
| `PA02_CREATEDAT` / `PA02_UPDATEDAT` | `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` | Orden de la biblioteca = `PA02_CREATEDAT, id` |

Restricciones: `CHECK (char_length("PA02_TEXTO") BETWEEN 1 AND 1000)`, `CHECK ("PA02_ORIGEN" IN ('USUARIO','MIGRACION'))`, `UNIQUE (id, "PA02_EMPRESA")` (para la FK compuesta) e índice único `("PA02_EMPRESA", lower("PA02_DESCRIPCION"))`.

#### `PA003` Asignaciones de bloques a notas
| Columna | Tipo | Regla |
|---|---|---|
| `id` | `SERIAL PRIMARY KEY` | |
| `PA03_EMPRESA` | `INTEGER NOT NULL` | Tenant |
| `PA03_NOTA` | `VARCHAR(12) NOT NULL` | `COTIZACION` o `FACTURA` |
| `PA03_ESPACIO` | `VARCHAR(12) NOT NULL` | `PAGOS`, `CONDICIONES` o `FISCAL` |
| `PA03_BLOQUE` | `INTEGER NOT NULL` | Bloque asignado |
| `PA03_ORDEN` | `INTEGER NOT NULL` | 1..n dentro de (nota, espacio) |

Restricciones:
- `FOREIGN KEY ("PA03_BLOQUE","PA03_EMPRESA") REFERENCES "PA002"(id,"PA02_EMPRESA") ON DELETE CASCADE` → [Seguro] imposible asignar un bloque de otra empresa a nivel de base de datos, y eliminar un bloque lo quita de todas las notas en la misma sentencia (CA1.6).
- `UNIQUE ("PA03_EMPRESA","PA03_NOTA","PA03_ESPACIO","PA03_BLOQUE")` → CA2.3 (sin duplicado en el mismo espacio). El mismo bloque sí puede estar en otro espacio u otra nota (D5).
- `UNIQUE ("PA03_EMPRESA","PA03_NOTA","PA03_ESPACIO","PA03_ORDEN")`, `CHECK ("PA03_ORDEN" >= 1)`, `CHECK` de dominios de nota y espacio.
- Índice `("PA03_BLOQUE")` para "dónde se usa".

Catálogo fijo de espacios (constante en Go y en TS, no en BD; los espacios no se renombran ni se añaden, spec "Won't"):

| Clave API | Valor BD | Título visible |
|---|---|---|
| `pagos` | `PAGOS` | Métodos de pago |
| `condiciones` | `CONDICIONES` | Condiciones de pago |
| `fiscal` | `FISCAL` | Información fiscal y legal |

#### Por qué tablas y no JSON en `PA001`
- [Seguro] `PUT /api/configuracion` reescribe la fila completa de `PA001` con lo que manda la pantalla. Un JSON de bloques en esa fila quedaría expuesto a "gana el último que guarda": el UX guarda los bloques al instante (modal) y la composición después (barra "Guardar cambios"); con JSON en la misma fila, guardar la composición con un estado viejo borraría un bloque recién creado.
- [Seguro] Eliminar un bloque exige quitarlo de las dos notas en la misma operación. Con FK `ON DELETE CASCADE` lo hace la base; con JSON hay que reescribir el documento en la aplicación.
- [Seguro] La unicidad de descripción sin mayúsculas se garantiza con un índice único; en JSON solo con lógica de aplicación y riesgo de carrera.
- [Seguro] El aislamiento por empresa de las asignaciones queda garantizado por la FK compuesta; en JSON depende de validar cada id en el handler.
- [Probable] "Dónde se usa" (aviso al editar/eliminar) es un `SELECT` indexado; en JSON requiere deserializar en cada lectura.
- Coste aceptado: 2 tablas pequeñas, un archivo de repositorio y una migración. ADR 012 descartó JSON porque buscaba "cero backend"; esta spec necesita backend de todas formas (unicidad, aislamiento, migración, endpoint público resuelto).

### 2.3 Bootstrap y migración de esquema (idempotentes)
- Nuevo archivo `backend/internal/repository/footer_repo.go` con `InitFooterBloquesTables(ctx)`: `ALTER TABLE "PA001" ADD COLUMN IF NOT EXISTS ...` (4 columnas), `CREATE TABLE IF NOT EXISTS "PA002"`, `CREATE UNIQUE INDEX IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS "PA003"`, `CREATE INDEX IF NOT EXISTS`. Mismo patrón que `InitConfiguracionTable` / `InitProductoTable`.
- `core_bootstrap.go`: añadir las 4 columnas al `CREATE TABLE IF NOT EXISTS "PA001"` (bases nuevas).
- `schema_bootstrap.go`: llamar `InitFooterBloquesTables` justo después de `InitConfiguracionTable` y luego `MigrarFooterLegacyTodas(ctx)` (2.4). Añadir `"PA002","PA003"` a `SyncAllSequences`.
- Migración SQL nueva `db/migrations/20261125_footer_bloques_simple.sql`, con el **mismo DDL** idempotente (`IF NOT EXISTS`). Solo DDL: la migración de datos se hace en Go (requiere parsear `###` y es testeable). Versionar con `git add -f db/migrations/20261125_footer_bloques_simple.sql`.
- `db/README.USO.md`: documentar `PA002`, `PA003` y las columnas nuevas de `PA001`.

Fragmento ilustrativo del DDL (no es la implementación):
```sql
CREATE TABLE IF NOT EXISTS "PA003" (
  id SERIAL PRIMARY KEY,
  "PA03_EMPRESA" INTEGER NOT NULL,
  "PA03_NOTA" VARCHAR(12) NOT NULL CHECK ("PA03_NOTA" IN ('COTIZACION','FACTURA')),
  "PA03_ESPACIO" VARCHAR(12) NOT NULL CHECK ("PA03_ESPACIO" IN ('PAGOS','CONDICIONES','FISCAL')),
  "PA03_BLOQUE" INTEGER NOT NULL,
  "PA03_ORDEN" INTEGER NOT NULL CHECK ("PA03_ORDEN" >= 1),
  FOREIGN KEY ("PA03_BLOQUE","PA03_EMPRESA") REFERENCES "PA002"(id,"PA02_EMPRESA") ON DELETE CASCADE,
  UNIQUE ("PA03_EMPRESA","PA03_NOTA","PA03_ESPACIO","PA03_BLOQUE"),
  UNIQUE ("PA03_EMPRESA","PA03_NOTA","PA03_ESPACIO","PA03_ORDEN")
);
```

### 2.4 Migración de datos (HU4)

**Dónde corre**: función `MigrarFooterLegacyEmpresa(ctx, empresaID)` en `footer_repo.go`, invocada:
1. En el bootstrap para todas las filas de `PA001` con `PA01_FOOTERMIGRADOEN IS NULL` (`MigrarFooterLegacyTodas`). Un fallo en una empresa se registra en log y **no** detiene el arranque ni marca esa empresa.
2. De forma perezosa al inicio de `GET /api/configuracion/footer`, `GET .../resuelto` y del endpoint público si la empresa aún tiene marcador `NULL` (empresas creadas después del arranque o con fallo previo).

**Concurrencia e idempotencia**: una transacción por empresa: `SELECT ... FROM "PA001" WHERE "PA01_EMPRESA"=$1 FOR UPDATE`; si `PA01_FOOTERMIGRADOEN` no es `NULL`, se sale sin cambios. Se insertan bloques y asignaciones, se dejan las frases en `''` (CA4.5) y se fija `PA01_FOOTERMIGRADOEN = CURRENT_TIMESTAMP`. Si no se creó ningún bloque, `PA01_FOOTERAVISOVISTO = TRUE` (sin banner). Las notas legacy **no se modifican**.

**Planificador puro** (sin BD, 100% testeable): `PlanMigracionFooter(notasCotizacion, notasFactura string) PlanMigracion`, port en Go de `dividirSecciones` de ADR 012:
1. Normalizar `\r\n`→`\n`. Nota vacía o solo espacios → nada.
2. Encabezados reconocidos (en línea propia): `^#{2,3}\s+(.+?)\s*#*\s*$` y los encabezados legacy `Título:` del regex `LEGACY_HEADER_RE` actual.
3. Mapa de títulos (normalizado: sin acentos, `&`→`y`, espacios colapsados, minúsculas):
   - `realizar pagos a`, `metodos de pago` → `PAGOS`
   - `conversion de moneda`, `condiciones de pago` → `CONDICIONES`
   - `impuestos y retenciones`, `informacion fiscal y legal` → `FISCAL`
   - cualquier otro título → `FISCAL` (CA4.3)
4. Por sección: descripción = título original (sección reconocida) o `Nota anterior` (sección no reconocida); texto = cuerpo con las líneas en blanco de los extremos recortadas e interior literal. Para secciones **no reconocidas**, el título original se antepone como primera línea del texto (hoy se muestra como cabecera de columna; así no se pierde, ver decisión D-2). Sección reconocida sin cuerpo → se omite (no hay texto de usuario).
5. Texto antes del primer encabezado o nota sin encabezados → bloque `Nota anterior` en `FISCAL`, en su posición de aparición.
6. Reutilización (CA4.2): si el texto es idéntico (tras normalizar `\r\n`) a un bloque ya planificado o existente de la empresa, se reutiliza ese bloque. Esto cubre los 3 bloques de ADR 012 insertados en ambas notas: un solo bloque con usos en Cotizaciones y Facturas.
7. Colisión de descripción con texto distinto (sin mayúsculas): sufijo ` 2`, ` 3`... (`Nota anterior`, `Nota anterior 2`).
8. Descripción > 80 caracteres → se recorta a 80 (la descripción no se muestra en el documento; no hay pérdida de texto visible).
9. Texto > 1.000 caracteres → se divide en varios bloques consecutivos en el mismo espacio, cortando por párrafo (línea en blanco) o, si no hay, por línea, y como último recurso a 1.000 caracteres; descripciones `<desc> (parte 1)`, `(parte 2)`... (decisión D-3).
10. Orden: cada asignación recibe `PA03_ORDEN` según la aparición en la nota dentro de su espacio.
11. Invariante verificable por test: toda línea no vacía de la nota original que no sea un encabezado reconocido aparece literal en la concatenación de los textos asignados a esa nota (CA4.4, 0 textos perdidos).

**Borradores de `localStorage` (ADR 012)**: el servidor no los ve. Tras la migración, la pantalla nueva lee una sola vez `agendysuite:politicas-bloques:<empresa_id>`; por cada borrador cuyo texto no sea igual a la plantilla neutra de `DEFAULT_FOOTER_BLOCKS` ni a un bloque existente, lo crea con `POST .../bloques` (sin asignar, "Sin usar"); luego borra la clave. Las plantillas neutras sin modificar no se migran (decisión D-5).

### 2.5 Transición de `notas_cotizacion` / `notas_factura`
- Se conservan en `PA001` sin cambios de esquema (respaldo y vía de reversa).
- `UpdateConfiguracion` (handler) pasa a **ignorar** `notas_cotizacion` y `notas_factura` del body y conservar los valores existentes (congeladas). Así ningún cliente viejo ni la pantalla nueva las sobrescribe.
- `GET /api/configuracion` las sigue devolviendo (compatibilidad); el frontend deja de usarlas.
- `ConfiguracionPublicaResponse` deja de exponer `notas_cotizacion` y expone `footer` (2.6). [Seguro] Frontend y backend se despliegan juntos por CD, no se requiere período de doble contrato en el endpoint público.
- Eliminar las columnas queda para un ADR futuro, tras al menos una versión estable y con aprobación del dueño (cambio destructivo).

### 2.6 Resolución y renderizado del footer
- Función pura Go `ResolverFooter(bloques, asignaciones, frase) FooterResuelto`: recorre `PAGOS → CONDICIONES → FISCAL`, incluye solo espacios con ≥1 texto, textos en `PA03_ORDEN`, frase = `""` si `strings.TrimSpace` queda vacío. No incluye descripciones ni texto del sistema (CA3.1).
- Frontend: `DocumentFooter` recibe `footer: FooterResuelto` y `razonSocial`; pinta cada espacio con el título fijo de `ESPACIOS_FOOTER` (constante única en `documentoUtils.ts`), cada texto con `whitespace-pre-line break-words` (no `break-all`, CA3.4), bloques separados por `space-y-3`, columnas 1-3 según espacios con contenido (también en `print:`), frase centrada entre columnas y créditos solo si no vacía (CA5.4-CA5.6), créditos siempre. Sin botón "Copiar cuenta". Sin `dangerouslySetInnerHTML`.
- **Enmienda 2026-11-26 (aprobado por el dueño):** pre-wrap para respetar CA3.1. Los textos usan `whitespace-pre-wrap break-words` en lugar de `whitespace-pre-line` (conserva espacios consecutivos y saltos; sigue ajustando línea).
- Vista previa en Políticas internas: el mismo `DocumentFooter`, alimentado por `resolverFooterLocal(estado, nota)` (función pura TS con las mismas reglas que `ResolverFooter`, cubierta por un test de paridad con fixtures compartidas).
- Facturas normales (no NC/ND): el footer sale de la nota de Facturas. Hoy `factura.notas` se usaba como respaldo del footer cuando la nota general estaba vacía y no se muestra en otro lugar; para no perder texto se muestra en una sección "Notas" del documento, igual que ya hace la cotización (decisión D-4).
- Notas de crédito/débito (tipo 33/34): fuera de alcance. Conservan su comportamiento actual: footer desde `factura.notas` con el parser de ADR 012, confinado en `DocumentFooter` como modo `legacyNotas` (decisión D-1).

### 2.7 Archivos a crear / modificar
| Acción | Archivo | Rol |
|---|---|---|
| Crear | `backend/internal/models/footer.go` | `BloqueFooter`, `UsoBloque`, `NotaFooter`, `FooterConfig`, `FooterResuelto` |
| Crear | `backend/internal/repository/footer_repo.go` | DDL bootstrap, CRUD de bloques, reemplazo transaccional de notas, usos, frases, marcador, migración por empresa |
| Crear | `backend/internal/services/footer_migracion.go` | `PlanMigracionFooter` (puro) |
| Crear | `backend/internal/services/footer_resolver.go` | `ResolverFooter`, validaciones y normalización (puras) |
| Crear | `backend/internal/handlers/footer_handler.go` | Handlers de 2.x/5 |
| Crear | tests `*_test.go` correspondientes | Ver 7.4 |
| Modificar | `backend/internal/repository/schema_bootstrap.go`, `core_bootstrap.go` | Init + migración + `SyncAllSequences` |
| Modificar | `backend/cmd/api/main.go` | Subrutas `/footer` dentro de `/api/configuracion` |
| Modificar | `backend/internal/handlers/config_handler.go` | Congelar notas legacy en `UpdateConfiguracion` |
| Modificar | `backend/internal/handlers/cotizacion_handler.go` (+ test) | `ConfiguracionPublicaResponse.Footer`, retirar `NotasCotizacion` de la proyección pública |
| Crear | `db/migrations/20261125_footer_bloques_simple.sql` | DDL idempotente |
| Modificar | `db/README.USO.md` | `PA002`, `PA003`, columnas `PA001` |
| Modificar | `frontend/src/services/api.ts` | Funciones tipadas del footer |
| Modificar | `frontend/src/utils/documentoUtils.ts` | `ESPACIOS_FOOTER`, `FooterResuelto`, `resolverFooterLocal`, `normalizarFrase`, `contarCaracteres`; retirar código ADR 012 (ver 2.8) |
| Modificar | `frontend/src/components/DocumentFooter.tsx` | Render literal desde `FooterResuelto` + modo `legacyNotas` solo NC/ND |
| Crear | `frontend/src/components/politicas/` (`BibliotecaBloques`, `BloqueModal`, `ConfirmarEliminarBloque`, `EspacioPie`, `AgregarBloqueMenu`, `FraseCentralInput`, `BarraCambiosPendientes`) | UI de UX 4.5 |
| Modificar | `frontend/src/app/empresas/page.tsx` | Pestaña Políticas internas nueva |
| Modificar | `frontend/src/app/cotizaciones/[id]/page.tsx`, `frontend/src/app/facturas/[id]/page.tsx`, `frontend/src/app/v/cotizacion/[token]/page.tsx` | Consumir `FooterResuelto` |

### 2.8 Qué se elimina o reemplaza de ADR 012
| Elemento ADR 012 | Destino |
|---|---|
| `DEFAULT_FOOTER_BLOCKS`, `FooterBlockDefinition`, `extractFooterBlocksFromNotes`, `upsertFooterBlockInNote` | Se eliminan (`DEFAULT_FOOTER_BLOCKS` solo se conserva internamente hasta que se haga la importación única de `localStorage`, luego se elimina en la misma versión si se prefiere comparar contra una copia local en el importador) |
| `parseDocumentFooterBlocks`, `dividirSecciones`, `detectarEncabezado`, `recortarExtremos` | Se conservan **solo** para el modo `legacyNotas` de NC/ND (D-1). La lógica equivalente para migrar vive en Go |
| `parseDocumentNotes` y tipos `ParsedBank*`, `ParsedFiscalInfo`, `ParsedCurrencyDeliveryInfo`, `ParsedDocumentNotes` | Se eliminan (código muerto); se retira el re-export de `DocumentFooter` |
| `numeroCuentaDetectado` y botón "Copiar cuenta" (iconos `Copy`, `Check`) | Se eliminan |
| `FOOTER_COLUMN_TITLES`, `agruparEnColumnas`, rama `texto_libre` "Notas & Términos Generales" | Reemplazados por `ESPACIOS_FOOTER` y render desde `FooterResuelto` (la rama de texto libre queda solo dentro de `legacyNotas`) |
| `empresas/page.tsx`: `claveBorradorBloques`, `hidratarBloquesFooter`, `bloquesFooter`, `actualizarBloque`, `insertarBloquesNota`, `ultimoTituloInsertado`, panel de 3 tarjetas, chips "+ bloque", "Insertar todos", textareas de notas | Se eliminan; los campos `notas_*` dejan de enviarse en el guardado de la pestaña |
| Sincronización `?tab=` y breadcrumbs | **Sin cambios** |
| Tests `footer_bloques_politicas.test.mjs`, partes de footer en `qa_footer_precio_abierto_breadcrumbs.test.mjs` y aserciones de footer en `descuento_porcentaje_footer.test.mjs` | Se reescriben contra el nuevo contrato (las de breadcrumbs y precio abierto se mantienen) |

---

## 3. Decisión de Stack Visual y UI
- **Librería de componentes**: [Seguro] ninguna nueva. Tailwind CSS 4 + primitivas HTML nativas y el modal existente del proyecto, coherente con la consola fiscal/contable de `CLAUDE.md` y con `HV-FE-001`. Para modales y diálogos de confirmación se recomienda `<dialog>` nativo (foco atrapado, `Esc`) si el modal existente no cumple los requisitos de foco del UX; `frontend-dev` debe consultar `npx modern-web-guidance@latest search "dialog"` y `search "menu button"` antes de maquetar `AgregarBloqueMenu`.
- **Iconografía**: [Seguro] `lucide-react` ya instalado: `Plus`, `Pencil`, `Trash2`, `ChevronUp`, `ChevronDown`, `X`, `FileText`, `Info`, `AlertTriangle`, `Loader2`. Se retiran `Copy`, `Check` del footer.
- **Gráficos**: no aplica (sin KPIs).
- **Layout shell**: se mantiene Sidebar + Header (selector dark/light) + Breadcrumbs. La pestaña usa layout de formulario de una columna con 3 zonas; la zona 2 es una rejilla `grid-cols-1 md:grid-cols-3` que imita el pie. Barra fija inferior "Guardar cambios" solo con cambios. Vista previa con `bg-white` también en modo oscuro.
- **Notificaciones**: `sonner` (toasts del UX 7.7).
- **Accesibilidad**: WCAG 2.1 AA según checklist UX 9 (tablist, menú con flechas, 44×44 px, `aria-live`, foco tras reordenar).
- **Autorización de dependencias**: no se autoriza ni se requiere ningún paquete npm o módulo Go nuevo.

---

## 4. Alternativas descartadas
1. **JSON de bloques y composición en una columna de `PA001`** (`PA01_FOOTERJSON`): descartada por las razones de 2.2 (sobrescritura por `PUT /api/configuracion`, sin cascada, sin unicidad ni FK de tenant, carrera entre guardado de bloque y de composición).
2. **Seguir con texto `###` en `notas_*` (ADR 012) y solo mejorar la UI**: descartada. [Seguro] La spec prohíbe marcadores y texto libre; reutilizar un bloque en ambas notas obligaría a duplicar texto y a sincronizarlo con upsert por título, que es la fuente de la confusión reportada.
3. **Copiar (congelar) el footer en cada documento al emitir**: descartada por decisión del dueño (D1 de la spec): las notas son generales y editar un bloque cambia documentos ya emitidos.
4. **Migración de datos en SQL/PL-pgSQL**: descartada. [Probable] Parsear `###`, encabezados legacy, acentos, deduplicación y división >1.000 en PL/pgSQL es frágil y no testeable con `go test`; en Go es una función pura con pruebas de tabla.
5. **Resolver el footer en el frontend a partir de `GET /footer` en todas las vistas**: descartada para la vista pública. [Seguro] Expondría descripciones, ids, bloques sin usar y la nota de Facturas en un endpoint sin autenticación; el público debe recibir solo el texto final de la nota de Cotizaciones.
6. **Tabla de notas separada (`PA004`) para la frase**: descartada. Son 2 valores escalares por empresa con relación 1:1 con `PA001`; una tabla extra no aporta integridad.

---

## 5. Contratos

Convenciones comunes:
- Todas las rutas autenticadas cuelgan de `/api/configuracion` (grupo protegido con `JWTAuth` + `AuditTrail`). **`empresa_id` se toma siempre de `middleware.EmpresaIDKey` del contexto JWT; nunca del body, query ni ruta.** El decodificador usa `DisallowUnknownFields`, por lo que un `empresa_id` en el body produce `400`.
- Body máximo 64 KB (`http.MaxBytesReader`). `Content-Type: application/json`.
- Conteo de caracteres = puntos de código Unicode (`utf8.RuneCountInString` en Go, `Array.from(s).length` en TS), coherente con `char_length` y `VARCHAR(n)` de PostgreSQL, tras normalizar `\r\n`→`\n`.
- Formato de error (ya interpretado por `buildApiError` de `api.ts`):
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "ErrorApi",
  "type": "object",
  "required": ["error", "code"],
  "properties": {
    "error": { "type": "string", "description": "Mensaje en español apto para mostrar" },
    "code": { "type": "string", "enum": ["JSON_INVALIDO", "VALIDACION", "DESCRIPCION_DUPLICADA", "BLOQUE_NO_ENCONTRADO", "BLOQUE_INEXISTENTE", "BLOQUE_DUPLICADO_EN_ESPACIO", "NOTA_INVALIDA", "NO_AUTENTICADO", "ERROR_INTERNO"] },
    "campo": { "type": "string", "description": "descripcion | texto | frase | cotizacion.espacios.pagos ..." },
    "limite": { "type": "integer" },
    "actual": { "type": "integer" }
  }
}
```

Esquemas compartidos:
```json
{
  "$defs": {
    "Espacio": { "type": "string", "enum": ["pagos", "condiciones", "fiscal"] },
    "Nota": { "type": "string", "enum": ["cotizacion", "factura"] },
    "UsoBloque": {
      "type": "object", "required": ["nota", "espacio"],
      "properties": { "nota": { "$ref": "#/$defs/Nota" }, "espacio": { "$ref": "#/$defs/Espacio" } }
    },
    "Bloque": {
      "type": "object", "required": ["id", "descripcion", "texto", "usos", "created_at", "updated_at"],
      "properties": {
        "id": { "type": "integer" },
        "descripcion": { "type": "string", "minLength": 1, "maxLength": 80 },
        "texto": { "type": "string", "minLength": 1, "maxLength": 1000 },
        "usos": { "type": "array", "items": { "$ref": "#/$defs/UsoBloque" } },
        "created_at": { "type": "string", "format": "date-time" },
        "updated_at": { "type": "string", "format": "date-time" }
      }
    },
    "NotaComposicion": {
      "type": "object", "required": ["espacios", "frase"], "additionalProperties": false,
      "properties": {
        "espacios": {
          "type": "object", "required": ["pagos", "condiciones", "fiscal"], "additionalProperties": false,
          "properties": {
            "pagos": { "type": "array", "items": { "type": "integer" }, "maxItems": 200, "uniqueItems": true },
            "condiciones": { "type": "array", "items": { "type": "integer" }, "maxItems": 200, "uniqueItems": true },
            "fiscal": { "type": "array", "items": { "type": "integer" }, "maxItems": 200, "uniqueItems": true }
          }
        },
        "frase": { "type": "string", "maxLength": 200 }
      }
    },
    "FooterResuelto": {
      "type": "object", "required": ["espacios", "frase"],
      "properties": {
        "espacios": {
          "type": "array", "description": "Solo espacios con al menos un texto, en orden pagos, condiciones, fiscal",
          "items": {
            "type": "object", "required": ["clave", "textos"],
            "properties": {
              "clave": { "$ref": "#/$defs/Espacio" },
              "textos": { "type": "array", "items": { "type": "string" }, "minItems": 1 }
            }
          }
        },
        "frase": { "type": "string", "description": "Vacía si no hay frase o solo espacios" }
      }
    }
  }
}
```

### 5.1 `GET /api/configuracion/footer`
Estado completo para Políticas internas. Ejecuta la migración perezosa si corresponde.
- **200**:
```json
{
  "bloques": [ { "id": 7, "descripcion": "Cuenta Qik", "texto": "Qik Banco Digital Dominicano\nCuenta Ahorro: 1010986498", "usos": [ { "nota": "cotizacion", "espacio": "pagos" }, { "nota": "factura", "espacio": "pagos" } ], "created_at": "2026-11-25T10:00:00Z", "updated_at": "2026-11-25T10:00:00Z" } ],
  "notas": {
    "cotizacion": { "espacios": { "pagos": [7], "condiciones": [8], "fiscal": [] }, "frase": "Gracias por preferirnos" },
    "factura": { "espacios": { "pagos": [7], "condiciones": [], "fiscal": [9] }, "frase": "" }
  },
  "migracion": { "migrado_en": "2026-11-25T09:00:00Z", "aviso_pendiente": true }
}
```
`bloques` en orden `PA02_CREATEDAT, id`. `aviso_pendiente` = existe ≥1 bloque `PA02_ORIGEN='MIGRACION'` y `PA01_FOOTERAVISOVISTO = FALSE`.
- **Errores**: 401 `NO_AUTENTICADO`, 500 `ERROR_INTERNO`.

### 5.2 `POST /api/configuracion/footer/bloques`
- **Request**: `{ "descripcion": "Cuenta Qik", "texto": "..." }` (`additionalProperties: false`).
- **Validación**: `descripcion` con `trim`, 1-80 → si no, 422 `VALIDACION` (`campo: "descripcion"`, `limite: 80`, `actual`); `texto` con `\r\n`→`\n`, no vacío tras `trim` y ≤1.000 → si no, 422 `VALIDACION` (`campo: "texto"`). Sin carácter NUL (`\x00`) en ningún campo → 422. Duplicado `lower(descripcion)` en la empresa → 409 `DESCRIPCION_DUPLICADA` (también si la violación la detecta el índice único por carrera).
- **201**: `Bloque` con `usos: []`.
- **Errores**: 400 `JSON_INVALIDO`, 401, 409, 422, 500.

### 5.3 `PUT /api/configuracion/footer/bloques/{id}`
- **Request**: `{ "descripcion": "...", "texto": "..." }` (ambos obligatorios, mismas validaciones; la unicidad excluye el propio id).
- **200**: `Bloque` actualizado con sus `usos` (el frontend ya mostró el aviso "Este bloque se usa en..." con los `usos` del `GET`).
- **Errores**: 400 (`id` no entero o JSON inválido), 401, 404 `BLOQUE_NO_ENCONTRADO` (no existe **o pertenece a otra empresa**: misma respuesta, no se revela existencia), 409, 422, 500.
- `UPDATE ... WHERE id=$1 AND "PA02_EMPRESA"=$2`; `PA02_UPDATEDAT = CURRENT_TIMESTAMP`.

### 5.4 `DELETE /api/configuracion/footer/bloques/{id}`
- Borra el bloque; la FK `ON DELETE CASCADE` retira sus asignaciones. Antes de borrar, el repositorio compacta `PA03_ORDEN` de los espacios afectados en la misma transacción (1..n sin huecos).
- **200**: `{ "id": 7, "usos_retirados": [ { "nota": "cotizacion", "espacio": "pagos" } ] }`.
- **Errores**: 400, 401, 404 `BLOQUE_NO_ENCONTRADO`, 500.

### 5.5 `PUT /api/configuracion/footer/notas`
Guarda **ambas** notas (espacios + orden + frase) en una sola transacción, todo o nada (UX 3.2).
- **Request**: `{ "cotizacion": NotaComposicion, "factura": NotaComposicion }` (ambas obligatorias, `additionalProperties: false`).
- **Validación**:
  - Faltan notas/espacios o hay claves desconocidas → 400 `JSON_INVALIDO`.
  - id repetido dentro del mismo espacio → 422 `BLOQUE_DUPLICADO_EN_ESPACIO` (`campo: "cotizacion.espacios.pagos"`).
  - Algún id no existe en `PA002` de la empresa del JWT → 422 `BLOQUE_INEXISTENTE` (cubre bloques de otra empresa y bloques eliminados mientras se editaba; el frontend recarga el estado).
  - `frase`: se sustituye cada salto (`\r\n`, `\n`, `\r`) por un espacio (CA5.3); si queda solo espacios se guarda `""`; >200 caracteres → 422 `VALIDACION` (`campo: "cotizacion.frase"`, `limite: 200`, `actual`). No se recortan espacios internos ni de extremos de una frase con contenido (identidad tras recargar, CA5.2).
  - Más de 200 ids por espacio → 422 `VALIDACION`.
- **Persistencia**: `BEGIN` → `DELETE FROM "PA003" WHERE "PA03_EMPRESA"=$1` → `INSERT` de todas las asignaciones con `PA03_ORDEN` = posición 1..n → `UPDATE "PA001" SET "PA01_FRASECOTIZACION"=$, "PA01_FRASEFACTURA"=$` → `COMMIT`. Invalidar `configCache` de la empresa por coherencia.
- **200**: el mismo cuerpo de `GET /api/configuracion/footer` (estado ya persistido).
- **Errores**: 400, 401, 422, 500.

### 5.6 `PUT /api/configuracion/footer/aviso-migracion`
- Marca el banner como visto (`PA01_FOOTERAVISOVISTO = TRUE`). Body vacío.
- **204**. **Errores**: 401, 500.

### 5.7 `GET /api/configuracion/footer/resuelto?nota=cotizacion|factura`
Footer listo para pintar en las vistas internas (y su impresión/PDF).
- **200**: `FooterResuelto`, p. ej. `{ "espacios": [ { "clave": "pagos", "textos": ["Qik Banco Digital Dominicano\nCuenta Ahorro: 1010986498"] } ], "frase": "Gracias por preferirnos" }`.
- **Errores**: 400 `NOTA_INVALIDA` (query ausente o distinto de `cotizacion|factura`), 401, 500.

### 5.8 Endpoint público `GET /api/public/cotizaciones/{token}` (modificado)
- `ConfiguracionPublicaResponse` (allowlist) queda: `formato_moneda`, `dias_validez_cotizacion`, **`footer: FooterResuelto`** (siempre nota `cotizacion` de la empresa dueña de la cotización, resuelta en el servidor). Se retira `notas_cotizacion`.
- No se exponen: ids ni descripciones de bloques, bloques sin uso, nota ni frase de Facturas, marcadores de migración, credenciales (la prueba de allowlist existente se amplía).
- Si la resolución del footer falla, se responde igual con `footer: { "espacios": [], "frase": "" }` y se registra el error (la cotización sigue visible; hoy la configuración ya se trata como opcional).
- `BuildCotizacionPublicaResponse` deja de copiar `NotasCotizacion` en `empresa.Configuracion`.

### 5.9 Rutas (ilustrativo, `backend/cmd/api/main.go`)
```go
r.Route("/api/configuracion", func(r chi.Router) {
    r.Get("/", handlers.GetConfiguracion)
    r.Put("/", handlers.UpdateConfiguracion)
    r.Route("/footer", handlers.RegistrarRutasFooter) // GET /, GET /resuelto, POST /bloques, PUT|DELETE /bloques/{id}, PUT /notas, PUT /aviso-migracion
})
```

### 5.10 Contratos TypeScript (`frontend/src/services/api.ts`, ilustrativo)
```ts
export type EspacioFooter = "pagos" | "condiciones" | "fiscal";
export type NotaFooter = "cotizacion" | "factura";
export interface FooterResuelto { espacios: { clave: EspacioFooter; textos: string[] }[]; frase: string }
// getFooterConfig(), crearBloqueFooter(b), actualizarBloqueFooter(id, b), eliminarBloqueFooter(id),
// guardarNotasFooter(notas), marcarAvisoFooterVisto(), getFooterResuelto(nota)
```

---

## 6. Seguridad
- **Autenticación**: [Seguro] todas las rutas `/api/configuracion/footer/*` dentro del grupo con `JWTAuth` + `AuditTrail` (auditoría de altas, ediciones, eliminaciones y guardados).
- **Autorización y multi-tenant**: `empresa_id` solo desde el JWT. Toda consulta filtra por `PA02_EMPRESA`/`PA03_EMPRESA`. Defensa en profundidad con la FK compuesta `(PA03_BLOQUE, PA03_EMPRESA)`. Recursos de otra empresa responden 404 (sin revelar existencia). Permiso de rol: igual que `PUT /api/configuracion` hoy (cualquier usuario autenticado de la empresa), salvo que el dueño decida restringir a `admin` (D-6).
- **Validación de entradas**: `DisallowUnknownFields`, `MaxBytesReader` 64 KB, límites 80/1.000/200 en servidor (el cliente solo anticipa), `CHECK` y `VARCHAR(n)` en base de datos como última barrera, rechazo de NUL, ids enteros. Consultas siempre parametrizadas (`$1, $2`).
- **XSS**: [Seguro] los textos se pintan como texto React (`{texto}`), prohibido `dangerouslySetInnerHTML`; la frase igual. Test estático lo verifica.
- **Exposición pública**: la allowlist del endpoint público solo añade texto ya destinado al cliente final (el mismo que verá impreso). No se filtran datos de configuración sensibles (la prueba `cotizacion_handler_test.go` de allowlist se mantiene y amplía).
- **Secretos**: no se añaden variables de entorno ni secretos. Se elimina el uso de `localStorage` para estos textos tras la importación única.
- **Gobernanza**: sin gasto. Cambios destructivos (borrar columnas legacy, reintentar migración borrando filas `MIGRACION`, desplegar a `Production`) requieren aprobación explícita del dueño. No se toca `cd.yml`, `Script/deployment/` ni el flujo DGII; el footer no va al XML e-CF.

---

## 7. Plan de implementación

### 7.1 `backend-dev` (en rama `feature/footer-bloques-simple`)
1. **B1 Esquema**: `footer_repo.go` → `InitFooterBloquesTables` (DDL de 2.3); columnas en `CREATE TABLE "PA001"` de `core_bootstrap.go`; enganchar en `schema_bootstrap.go`; `PA002`, `PA003` en `SyncAllSequences`; crear `db/migrations/20261125_footer_bloques_simple.sql` (`git add -f`); actualizar `db/README.USO.md`.
2. **B2 Modelos**: `models/footer.go` con los tipos de la sección 5.
3. **B3 Lógica pura**: `services/footer_resolver.go` (`ResolverFooter`, `NormalizarTextoBloque`, `NormalizarFrase`, `ValidarBloque`, `ValidarNotas`) y `services/footer_migracion.go` (`PlanMigracionFooter`, reglas 2.4).
4. **B4 Repositorio**: listar bloques con usos, crear/actualizar (mapear violación de índice único a `DESCRIPCION_DUPLICADA`), eliminar con compactación de orden, `ReemplazarNotas` transaccional, leer/escribir frases, marcar aviso, `MigrarFooterLegacyEmpresa` (tx + `FOR UPDATE`) y `MigrarFooterLegacyTodas`.
5. **B5 Handlers y rutas**: `footer_handler.go` + `RegistrarRutasFooter`; errores JSON del contrato; migración perezosa en `GET /footer`, `GET /resuelto` y público.
6. **B6 Endpoint público**: `ConfiguracionPublicaResponse.Footer`, retirar `NotasCotizacion`; actualizar `cotizacion_handler_test.go`.
7. **B7 Congelar legacy**: `UpdateConfiguracion` conserva `NotasCotizacion`/`NotasFactura` existentes.
8. **B8 Tests** de 7.4 (backend) y `go build ./...` + `go test ./...` en verde.

### 7.2 `frontend-dev` (después de B5 o en paralelo contra el contrato)
1. **F1 API**: funciones tipadas en `src/services/api.ts` (única capa de llamadas).
2. **F2 Utilidades**: en `documentoUtils.ts` añadir `ESPACIOS_FOOTER` (claves y títulos "Métodos de pago", "Condiciones de pago", "Información fiscal y legal"), `resolverFooterLocal`, `normalizarFrase`, `contarCaracteres`; eliminar lo indicado en 2.8.
3. **F3 `DocumentFooter`**: nueva firma `{ footer?: FooterResuelto; legacyNotas?: string; razonSocial?: string; className?: string }`; render literal, columnas 1-3 (`md:` y `print:`), frase centrada, créditos siempre, sin "Copiar cuenta"; `legacyNotas` solo para NC/ND (D-1).
4. **F4 Vistas de documento**: `cotizaciones/[id]` y `facturas/[id]` llaman `getFooterResuelto("cotizacion"|"factura")` junto a sus cargas actuales (estados de carga y error: si falla, footer solo con créditos + toast discreto); NC/ND pasan `legacyNotas={factura.notas}`; facturas normales muestran `factura.notas` en sección "Notas" (D-4). `v/cotizacion/[token]` usa `empresa.configuracion.footer`.
5. **F5 Políticas internas** (`empresas/page.tsx` + componentes en `components/politicas/`): zonas 1-3, pestañas Cotizaciones/Facturas, menú "Agregar bloque" (2 clics, filtra ya agregados, búsqueda con >8), modal de bloque con contadores y aviso de uso, diálogo de eliminación con lista de usos, barra fija de cambios, diálogo de salida, vista previa con `DocumentFooter` + `resolverFooterLocal`, banner de migración con `PUT .../aviso-migracion`, importación única de `localStorage` (2.4). Mapear errores del contrato a los textos del UX 7.3/7.4/7.7 (`DESCRIPCION_DUPLICADA` → error en Descripción; `BLOQUE_INEXISTENTE` → toast + recarga). Copys exactos del UX 7.
6. **F6 Accesibilidad y responsive**: checklist UX 9 y tabla UX 10.
7. **F7** `npm run lint` + `npm run build` en verde.

### 7.3 `qa-engineer`
1. Ejecutar `go build ./...`, `go test ./...`, `npm run lint`, `npm run build`, tests `node --test` de `frontend/src/__tests__/`.
2. `npx modern-web-guidance@latest legacy-scan .` en `frontend/` sin patrones obsoletos no justificados (HV-FE-001).
3. Matriz manual CA1.1-CA5.7 en base local de desarrollo (nunca producción): 3 cotizaciones y 3 facturas en vista interna, impresión/PDF y vista pública, comparación carácter por carácter; frase vacía sin hueco; espacios vacíos sin título.
4. Muestra de migración (CA4.4): copia de datos de desarrollo con 10 cotizaciones y 10 facturas previas; captura del texto del footer antes y después; 0 textos perdidos.
5. Actualizar `README.md` (módulo Políticas internas, versión **0.3.0**, también en `package.json`) y documentar en JSDoc/GoDoc las funciones públicas nuevas.
6. Informe en `<vault>/GeboArt.Dev/Proyectos/AgendySuite/QA/QA - footer-bloques-simple.md`.

### 7.4 Plan de tests
**Backend (`go test`, puros, sin BD)**
- `PlanMigracionFooter` (tabla): `###` y `##`; encabezados legacy `Título:`; mapa de títulos con acentos y `&`; título no reconocido → `FISCAL` + `Nota anterior` + título como primera línea; preámbulo; nota sin marcadores; CRLF; nota vacía; mismo texto en ambas notas → 1 bloque con 2 usos; misma descripción con texto distinto → sufijo ` 2`; descripción >80 recortada; texto >1.000 dividido por párrafo/línea/caracteres con `(parte n)`; orden por aparición; **propiedad 0 textos perdidos** (toda línea no vacía no encabezado está en la concatenación de textos de su nota); frases vacías.
- Validaciones: descripción 80/81, vacía, solo espacios; texto 1.000/1.001 con acentos y emoji (conteo por runas); frase 200/201, saltos → espacio, solo espacios → `""`; NUL rechazado.
- `ResolverFooter`: orden fijo de espacios; omite espacios vacíos; respeta `PA03_ORDEN`; frase vacía; sin descripciones en la salida; texto literal byte a byte.
- `BuildEmpresaPublica`: incluye `footer`, no incluye `notas_cotizacion` ni campos sensibles (ampliar test de allowlist existente).
- Handlers con validación previa a BD: `empresa_id` en el body → 400; `nota` inválida → 400; JSON con claves desconocidas → 400.

**Backend (integración, solo si hay `LOCAL_DATABASE_URL_DEVELOPMENT`; `t.Skip` si no)**
- Unicidad sin mayúsculas (`Cuenta Qik` vs `cuenta qik` → 409).
- Multi-tenant: empresa A no lista, edita ni borra bloques de B (404); `PUT /notas` de A con id de B → 422 `BLOQUE_INEXISTENTE`; FK compuesta rechaza inserción directa cruzada.
- `DELETE` cascada retira usos y compacta orden.
- `PUT /notas` todo o nada (un id inválido en Facturas no persiste nada de Cotizaciones).
- Migración idempotente: dos ejecuciones = mismo resultado; ejecución concurrente no duplica (dos goroutines).

**Frontend (`node --test`, patrón existente `.mjs`)**
- `resolverFooterLocal` y paridad con `ResolverFooter` mediante fixtures JSON compartidas (mismo input → mismo `FooterResuelto`).
- `normalizarFrase`, `contarCaracteres` (emoji = 1).
- Estáticos: `DocumentFooter.tsx` sin `dangerouslySetInnerHTML`, sin "Copiar cuenta", con `whitespace-pre-line break-words`, sin `break-all`, `break-inside-avoid` conservado; `empresas/page.tsx` sin `###`, "+ bloque" ni "Insertar todos"; las 3 vistas consumen `FooterResuelto` y no `notas_cotizacion`/`notas_factura` (salvo `legacyNotas` de NC/ND).
- Reescribir/retirar tests de ADR 012 según 2.8 manteniendo los de breadcrumbs y precio abierto.

### 7.5 Estrategia de despliegue y reversa
- **Despliegue**: rama → `Development` → validación QA → promoción a `Production` solo con aprobación del dueño (CD). El bootstrap crea el esquema y migra al arrancar; la migración no toca datos legacy.
- **Reversa rápida (sin pérdida de lo anterior)**: desplegar la versión previa. [Seguro] `PA01_NOTASCOTIZACION`/`PA01_NOTASFACTURA` siguen intactas (congeladas), por lo que el footer vuelve a mostrar exactamente lo de antes; `PA002`/`PA003` y las columnas nuevas quedan inertes (el código viejo no las lee y `UpdateConfiguracion` viejo no las toca). Se pierde únicamente lo creado o editado en el modelo nuevo después del despliegue.
- **Reintentar la migración de una empresa** (con aprobación del dueño, destructivo): en una transacción, borrar sus filas de `PA002` con `PA02_ORIGEN='MIGRACION'` sin usos creados después, y poner `PA01_FOOTERMIGRADOEN = NULL`; el siguiente acceso la migra de nuevo.
- **Reversa total del esquema** (solo con aprobación del dueño): `DROP TABLE "PA003"; DROP TABLE "PA002";` y `ALTER TABLE "PA001" DROP COLUMN ...` de las 4 columnas, en una migración nueva (nunca editar la de 2026-11-25).

---

## 8. Riesgos y consecuencias

**Positivas**
- [Seguro] Desaparecen marcadores, parser de texto y upsert por título; lo que se escribe es lo que sale.
- [Seguro] Integridad en base de datos: unicidad, cascada y aislamiento por empresa no dependen solo del código.
- [Seguro] Un único contrato `FooterResuelto` para vista interna, impresión/PDF y pública reduce divergencias (CA3.1, CA5.4).
- [Seguro] Reversa sin pérdida de lo existente gracias a las notas legacy congeladas.

**Negativas y riesgos**
| Riesgo | Certeza | Mitigación |
|---|---|---|
| La migración pierde o desordena texto legacy | [Probable] en notas con formatos raros | Planificador puro con propiedad "0 textos perdidos", notas legacy intactas, banner que pide revisar, muestra QA de 10+10 |
| Títulos de secciones reconocidas ("Realizar Pagos a") dejan de verse en el documento | [Seguro] | Decisión D-2 del dueño; se sustituyen por el título del espacio |
| Texto legacy >1.000 caracteres | [Probable] poco frecuente | División en bloques `(parte n)` (D-3) |
| Borradores de `localStorage` nunca insertados se pierden si el usuario abre otra máquina/navegador | [Probable] | Importación única en el navegador donde existan (D-5); el servidor no puede verlos |
| Facturas cuyo footer salía de `factura.notas` | [Seguro] existe el respaldo en código | Sección "Notas" en el documento (D-4) |
| Divergencia entre `resolverFooterLocal` (vista previa) y `ResolverFooter` | [Probable] | Fixtures compartidas y test de paridad |
| Editar/eliminar un bloque cambia documentos ya emitidos | [Seguro] | Aceptado por el dueño (D1); aviso con lista de usos |
| Carrera: bloque eliminado mientras otra pestaña guarda la composición | [Probable] | 422 `BLOQUE_INEXISTENTE` + recarga del estado |
| Bootstrap más lento con muchas empresas | [Especulando] | Una tx corta por empresa, solo empresas con marcador `NULL`; fallo por empresa no detiene el arranque |
| Footer extenso desborda una página A4 | [Especulando] | `break-inside-avoid`, tipografía `text-xs`; control del usuario sobre la extensión |
| Dos perfiles de BD (`DATABASE_PROFILE`, modo certificación) | [Seguro] el bootstrap corre por perfil | Migración idempotente por perfil |

---

## 9. Decisiones que requieren al dueño
- **D-1** NC/ND (33/34) conservan su footer actual desde `factura.notas` (parser de ADR 012 confinado). Recomendado: sí.
- **D-2** Al migrar, los títulos de secciones reconocidas ("Realizar Pagos a", "Conversión de Moneda", "Impuestos y Retenciones") se reemplazan por el título del espacio y dejan de verse; los títulos de secciones no reconocidas se conservan como primera línea del texto. Recomendado: sí.
- **D-3** Textos legacy de más de 1.000 caracteres se dividen en varios bloques `(parte n)`. Recomendado: sí.
- **D-4** En facturas normales, `factura.notas` (antes respaldo del footer) se muestra en una sección "Notas" del documento, como en cotizaciones. Recomendado: sí.
- **D-5** Borradores de `localStorage` de ADR 012 se importan una vez como bloques "Sin usar"; las plantillas neutras sin modificar no se migran. Recomendado: sí.
- **D-6** Permisos: cualquier usuario autenticado de la empresa (como hoy) o solo `admin`. Recomendado: como hoy.
- **D-7** Notas legacy congeladas y conservadas; su eliminación en un ADR futuro. Recomendado: sí.

Handoff: tras la aprobación del dueño, `backend-dev` (7.1) y `frontend-dev` (7.2), luego `qa-engineer` (7.3) y `code-reviewer`.
