---
tags: [AgendySuite, adr]
proyecto: "[[AgendySuite]]"
adr_numero: "012"
estado: "Reemplazado parcialmente por ADR 013"
fecha: "2026-11-25"
autor: "architect"
---

# ADR 012 - Footer Documental por Bloques desde Políticas Internas y Breadcrumbs Navegables

Proyecto: [[AgendySuite]]

## 1. Contexto

El Dueño solicitó dos mejoras funcionales directas sobre el módulo documental y la navegación global del dashboard:

1. **Footer documental alimentado por bloques de Políticas Internas**:
   - `[Seguro]` Actualmente en `frontend/src/app/empresas/page.tsx` (pestaña `Políticas internas`), los botones `+ Impuestos y Retenciones`, `+ Conversión de Moneda` y `+ Realizar Pagos a` insertan plantillas de texto plano hardcodeadas (`NOTAS_PLANTILLAS`) en los campos `notas_cotizacion` y `notas_factura`.
   - `[Seguro]` En `frontend/src/utils/documentoUtils.ts` (`parseDocumentNotes`) y `frontend/src/components/DocumentFooter.tsx`, el renderizado de 3 columnas aplica heurísticas por expresiones regulares sobre texto libre y sustituye porciones por textos fijos. Esto produce recortes, pérdida de formato y concatenaciones defectuosas en el documento final (ej. `Ahorro1010986498`, truncamiento de párrafos o textos legales que no reflejan lo configurado por la empresa).
   - **Requisito**: El usuario debe poder definir el contenido de cada bloque en `Configuración > Mi empresa > Políticas internas`, insertarlo en la nota de cotización o factura con un clic, y el footer de los documentos (`Cotizaciones` y `Facturas`) debe renderizar **literalmente y sin recortes** los bloques definidos.

2. **Migajas de pan (Breadcrumbs) navegables**:
   - `[Seguro]` El shell principal (`frontend/src/components/MainLayout.tsx` y `frontend/src/components/Header.tsx`) carece de indicador de ruta jerárquica. Al navegar a vistas profundas (`/cotizaciones/nueva`, `/cotizaciones/[id]`, `/empresas?tab=politicas`, `/contabilidad?seccion=anticipos`, `/facturas/nueva?tipo_ecf=34`), el usuario no tiene rastro visual ni enlaces directos a los niveles superiores.
   - **Requisito**: Incorporar breadcrumbs globales cuya jerarquía refleje la ruta y subsección actual, comportándose cada segmento padre como enlace navegable.

`[Seguro]` **Pre-flight Check de Memoria (`HV-FE-001`)**: Se valida la hipótesis institucional `HV-FE-001` (primitivas Baseline nativas sobre dependencias JS de terceros). Ambos requerimientos se resuelven con HTML semántico nativo (`<nav>`, `<ol>`, `aria-current="page"`) y CSS Grid/Tailwind existente, sin añadir librerías externas.

---

## 2. Decisión

### 2.1. Bloques Editables de Políticas Internas y Renderizado Literal del Footer

`[Seguro]` Se adopta una arquitectura **100% frontend y 100% retrocompatible** sin cambios en backend ni migraciones SQL, aprovechando los campos `TEXT` existentes `notas_cotizacion` y `notas_factura` del modelo `ConfiguracionFiscal` (`GET`/`PUT /api/configuracion`).

```mermaid
flowchart LR
  subgraph Config["Mi Empresa > Políticas internas"]
    B1["Bloque 1: Realizar Pagos a"]
    B2["Bloque 2: Conversión de Moneda"]
    B3["Bloque 3: Impuestos y Retenciones"]
    Btns["Botones + Bloque (Upsert idempotente)"]
    TA["Textarea notas_cotizacion / notas_factura"]
    B1 & B2 & B3 --> Btns --> TA
  end

  TA -->|"PUT /api/configuracion"| API[("PostgreSQL ConfiguracionFiscal")]
  API -->|"GET /api/configuracion"| Parser["parseDocumentFooterBlocks()"]
  Parser -->|"Bloques literales (sin recortes)"| Footer["DocumentFooter.tsx (Grid 1-3 cols)"]
```

1. **Definición por Bloques en `frontend/src/app/empresas/page.tsx` (tab `politicas`)**:
   - Se incorpora un panel superior **"Bloques de contenido del footer"** con 3 tarjetas editables (título + contenido multilínea):
     1. `pagos`: título por defecto `Realizar Pagos a` (columna 1: Métodos de Pago).
     2. `condiciones`: título por defecto `Conversión de Moneda` (columna 2: Condiciones de Pago).
     3. `fiscal`: título por defecto `Impuestos y Retenciones` (columna 3: Información Fiscal & Legal).
   - **Hidratación inicial**: Al cargar `empresas/page.tsx`, los 3 bloques se inicializan en orden de prioridad desde: (a) bloques ya presentes en `notas_cotizacion` / `notas_factura` provenientes de `/api/configuracion`, (b) borrador local en `localStorage` bajo clave `agendysuite:politicas-bloques:<empresa_id>`, o (c) plantillas base neutras (sin datos bancarios ni nombres de empresa hardcodeados).
   - **Inserción idempotente (Upsert)**: Los botones `+ Realizar Pagos a`, `+ Conversión de Moneda` y `+ Impuestos y Retenciones` en las tarjetas `Notas Generales (Cotizaciones)` y `Notas Generales (Facturas)` toman el contenido actual del bloque definido arriba y lo insertan usando un encabezado explícito y legible:
     ```text
     ### <Título del Bloque>
     <Contenido literal multilínea definido por el usuario>
     ```
     Si ese encabezado ya existe en la nota destino, la acción **reemplaza el bloque en su posición** en lugar de duplicarlo. Se añade además un botón secundario `Insertar todos` para insertar los 3 bloques de una sola vez.
   - **Persistencia**: Al pulsar `Guardar Políticas`, se envía `PUT /api/configuracion` con `notas_cotizacion` y `notas_factura` (sin alterar el payload ni el esquema de BD) y se sincroniza el borrador en `localStorage`.

2. **Parser Determinista y Renderizado Literal**:
   - En `frontend/src/utils/documentoUtils.ts` se crea `parseDocumentFooterBlocks(notasRaw?: string): ParsedDocumentFooter`:
     - **Prioridad 1 (Formato de bloques explícitos)**: Detecta secciones iniciadas por `### <Título>` o por encabezados legacy reconocidos en línea propia (`Realizar Pagos a:`, `Conversión de Moneda:`, `Impuestos y Retenciones:`, `Métodos de Pago:`, `Condiciones de Pago:`, `Información Fiscal & Legal:`).
     - Extrae cada bloque preservando **100% literalmente** sus líneas, espacios y saltos de línea (`trim()` únicamente en extremos del bloque).
     - En bloques de pago (`pagos`), ejecuta una detección **solo-lectura** de número de cuenta (`/\b\d{8,18}\b/`) para ofrecer un botón auxiliar de copiado sin modificar jamás el texto visible.
     - **Prioridad 2 (Retrocompatibilidad)**: Si `notasRaw` contiene texto libre sin encabezados de bloque, devuelve `modo: "texto_libre"` y renderiza el texto íntegro bajo `Notas & Términos Generales`.
     - Se mantiene la firma `parseDocumentNotes` exportada por retrocompatibilidad de imports existentes.
   - En `frontend/src/components/DocumentFooter.tsx`:
     - Elimina todos los textos hardcodeados de respaldo que sobreescribían lo escrito por el usuario.
     - Renderiza un grid adaptativo al número real de bloques (`1 col`, `2 cols` o `3 cols` en desktop e impresión `print:grid-cols-*`).
     - Cada columna muestra el título del bloque en mayúsculas y su cuerpo literal con `whitespace-pre-line break-words leading-relaxed`.
     - Conserva la línea institucional inferior (`{razonSocial} · Documento generado electrónicamente por AgendySuite · República Dominicana`).

### 2.2. Breadcrumbs Globales Navegables

`[Seguro]` Se implementa un componente global `Breadcrumbs.tsx` desacoplado de las páginas individuales y conectado al App Router de Next.js.

```mermaid
flowchart LR
  Router["usePathname() + useSearchParams()"] --> Resolver["buildBreadcrumbs(pathname, searchParams)"]
  Resolver --> Comp["Breadcrumbs.tsx (nav > ol > li)"]
  Comp -->|"Enlace padre"| Link["next/link (clicable)"]
  Comp -->|"Nodo actual"| Current["span aria-current='page'"]
```

1. **Resolución declarativa (`frontend/src/utils/breadcrumbs.ts`)**:
   - Mapea las rutas registradas en `Sidebar.tsx` y sus query params relevantes (`?tab=...` en `/empresas` y `/configuracion`, `?seccion=...` en `/contabilidad`, `?tipo_ecf=33|34` en `/facturas/nueva`) a etiquetas legibles en español y enlaces padre válidos.
   - Soporta segmentos dinámicos (`/cotizaciones/[id]` → `Cotización #123`, `/facturas/[id]` → `Factura #456`) y fallback automático capitalizado para rutas futuras.
   - En la raíz `/` (Dashboard), retorna lista vacía para evitar ruido visual.
2. **Integración en el Shell (`frontend/src/components/MainLayout.tsx`)**:
   - Se renderiza `<Suspense fallback={null}><Breadcrumbs /></Suspense>` al inicio del `<main>` antes de `{children}` con `print:hidden`. El límite `<Suspense>` es obligatorio en Next.js 16 App Router al consumir `useSearchParams()`.
3. **Sincronización de pestañas con URL**:
   - En `frontend/src/app/empresas/page.tsx` y `frontend/src/app/configuracion/page.tsx`, el cambio de pestaña sincroniza `?tab=<clave>` mediante `router.replace(..., { scroll: false })` para que el breadcrumb refleje en tiempo real subsecciones como `Inicio / Configuración / Mi empresa / Políticas internas`.

### 2.3. Archivos a Crear / Modificar

| Acción | Archivo | Responsabilidad |
|---|---|---|
| Modificar | `frontend/src/utils/documentoUtils.ts` | Añadir tipos y funciones `parseDocumentFooterBlocks`, `upsertFooterBlockInNote`, `extractFooterBlocksFromNotes` y `DEFAULT_FOOTER_BLOCKS`. |
| Modificar | `frontend/src/components/DocumentFooter.tsx` | Renderizado literal por bloques (1-3 columnas) sin recortes ni textos hardcodeados. |
| Modificar | `frontend/src/app/empresas/page.tsx` | Panel editable de 3 bloques en `Políticas internas`, botones `+ Bloque` con upsert idempotente y sincronización `?tab=` en URL. |
| Modificar | `frontend/src/app/configuracion/page.tsx` | Sincronización de `?tab=` en URL al cambiar pestaña para coherencia de breadcrumbs. |
| Crear | `frontend/src/utils/breadcrumbs.ts` | Función pura `buildBreadcrumbs(pathname, searchParams)` y diccionario de rutas/etiquetas. |
| Crear | `frontend/src/components/Breadcrumbs.tsx` | Componente accesible `<nav aria-label="Ruta de navegación">` con enlaces `next/link`. |
| Modificar | `frontend/src/components/MainLayout.tsx` | Montar `<Suspense fallback={null}><Breadcrumbs /></Suspense>` en `<main>` con `print:hidden`. |

---

## 3. Decisión de Stack Visual y UI

- **Librería de Componentes UI**: `[Seguro]` Tailwind CSS 4 + primitivas HTML nativas existentes en el repositorio (sin añadir frameworks UI nuevos). Cumple `HV-FE-001` (Baseline nativo sobre dependencias JS).
- **Iconografía Vectorial**: `[Seguro]` `lucide-react` (ya instalado): `Home`, `ChevronRight`, `Copy`, `Check`, `Plus`, `Layers`.
- **Visualización de Datos / Gráficos**: No aplica (feature documental y de navegación sin KPIs gráficos).
- **Layout Shell y Responsive**:
  - `Breadcrumbs.tsx` se integra en la parte superior del `<main>` dentro del shell existente (`Sidebar` fija colapsable + `Header` sticky con `ThemeSelector` dark/light), con `flex-wrap`, truncamiento seguro en móvil y `print:hidden`.
  - El editor de bloques en `Políticas internas` usa un grid responsivo (`grid-cols-1 lg:grid-cols-3 gap-4`) con superficies planas y bordes discretos coherentes con la estética empresarial fiscal/contable definida en `CLAUDE.md`.
- **Accesibilidad (WCAG 2.1 AA)**:
  - `<nav aria-label="Ruta de navegación">` con lista ordenada `<ol>`, separadores decorativos con `aria-hidden="true"` y nodo actual con `aria-current="page"`.
  - Foco visible (`focus-visible:ring-2`) en todos los enlaces del breadcrumb y botones de bloque.
- **Autorización explícita de dependencias**: No se autoriza ni requiere la instalación de nuevos paquetes npm.

---

## 4. Alternativas Descartadas

1. **Agregar columnas JSON nuevas en PostgreSQL (`PA001_BLOQUES_FOOTER_JSON`) y nuevos endpoints en Go**:
   - *Descartada*: `[Seguro]` Introduce una migración SQL, cambios en `schema_bootstrap.go`, `core_bootstrap.go`, modelos Go, handlers y `db/README.USO.md` para un problema que los campos `TEXT` existentes (`notas_cotizacion`, `notas_factura`) resuelven limpiamente. Además obligaría a migrar datos existentes de clientes ya configurados.
2. **Almacenar JSON crudo directamente dentro de `notas_cotizacion` / `notas_factura`**:
   - *Descartada*: `[Probable]` Rompe la edición manual en el textarea y la legibilidad si el usuario o un reporte/email lee el campo como texto plano. El formato con encabezados `### Título` es legible por humanos, editable libremente en el textarea y determinista para el parser.
3. **Instalar una librería externa de breadcrumbs o estado global vía React Context en cada página**:
   - *Descartada*: `[Seguro]` Contradice `HV-FE-001` y obligaría a tocar decenas de páginas para registrar sus migajas manualmente. Derivarlas centralmente desde `usePathname()` + `useSearchParams()` cubre toda la aplicación desde un único punto.

---

## 5. Contratos

### 5.1. Contrato API Existente (Sin cambios en Backend)

- **Endpoint**: `GET /api/configuracion` y `PUT /api/configuracion`
- **Request / Response (`ConfiguracionFiscal`, campos relevantes)**:
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "type": "object",
  "properties": {
    "notas_cotizacion": { "type": "string", "description": "Texto plano o bloques delimitados por encabezados ### <Título>" },
    "notas_factura": { "type": "string", "description": "Texto plano o bloques delimitados por encabezados ### <Título>" }
  },
  "required": ["notas_cotizacion", "notas_factura"]
}
```
- **Errores HTTP tipados (existentes)**: `401 Unauthorized` (sesión expirada), `400 Bad Request` (payload inválido), `500 Internal Server Error` (fallo de persistencia).

### 5.2. Contratos TypeScript Internos (`documentoUtils.ts` y `breadcrumbs.ts`)

```ts
// frontend/src/utils/documentoUtils.ts
export type FooterBlockKey = "pagos" | "condiciones" | "fiscal";

export interface FooterBlockDefinition {
  key: FooterBlockKey;
  titulo: string;
  contenido: string;
}

export interface DocumentFooterBlock {
  key: FooterBlockKey | "custom";
  titulo: string;
  contenido: string;
  numeroCuentaDetectado?: string;
}

export interface ParsedDocumentFooter {
  modo: "bloques" | "texto_libre";
  bloques: DocumentFooterBlock[];
  textoLibre: string[];
}

// frontend/src/utils/breadcrumbs.ts
export interface BreadcrumbItem {
  label: string;
  href: string;
  isCurrent: boolean;
}
```

### 5.3. Mapa de Rutas Canónico para Breadcrumbs

| Ruta / Query | Migajas resultantes (`enlace` vs actual) |
|---|---|
| `/` | *(oculto)* |
| `/cotizaciones/nueva` | `Inicio` (`/`) / `Ventas` (`/ventas`) / `Cotizaciones` (`/ventas`) / **Nueva cotización** |
| `/cotizaciones/42` | `Inicio` (`/`) / `Ventas` (`/ventas`) / `Cotizaciones` (`/ventas`) / **Cotización #42** |
| `/facturas/nueva` | `Inicio` (`/`) / `Ventas` (`/ventas`) / **Facturación** |
| `/facturas/nueva?tipo_ecf=34` | `Inicio` (`/`) / `Ventas` (`/ventas`) / **Nota de Crédito** |
| `/facturas/nueva?tipo_ecf=33` | `Inicio` (`/`) / `Ventas` (`/ventas`) / **Nota de Débito** |
| `/facturas/88` | `Inicio` (`/`) / `Ventas` (`/ventas`) / `Facturación` (`/ventas`) / **Factura #88** |
| `/empresas` | `Inicio` (`/`) / `Configuración` (`/configuracion`) / **Mi empresa** |
| `/empresas?tab=politicas` | `Inicio` (`/`) / `Configuración` (`/configuracion`) / `Mi empresa` (`/empresas`) / **Políticas internas** |
| `/configuracion?tab=usuarios` | `Inicio` (`/`) / `Configuración` (`/configuracion`) / **Usuarios** |
| `/contabilidad?seccion=anticipos` | `Inicio` (`/`) / `Contabilidad operativa` (`/contabilidad`) / **Anticipos** |
| `/compras/solicitudes` | `Inicio` (`/`) / `Compras` (`/compras`) / **Solicitudes de cotización** |

---

## 6. Seguridad

- **Autenticación y Autorización**: `[Seguro]` Las rutas protegidas mantienen el guard existente en `MainLayout.tsx` y `AuthContext`. El endpoint `/api/configuracion` conserva su autenticación JWT vía cookie `HttpOnly` y aislamiento multi-tenant por `empresa_id`.
- **Prevención de XSS en Footer Documental**: `[Seguro]` `DocumentFooter.tsx` renderiza todo contenido de bloques como texto plano React (`{bloque.contenido}`), prohibiendo explícitamente `dangerouslySetInnerHTML`.
- **Sanitización de Breadcrumbs**: `[Seguro]` Los segmentos dinámicos (`[id]`) se renderizan como texto escapado por React y nunca se interpolan en HTML crudo.
- **Secretos y Datos Sensibles**: `[Seguro]` No se introducen variables de entorno ni se exponen credenciales. El borrador opcional en `localStorage` almacena únicamente texto comercial de políticas internas, aislado por `empresa_id`.

---

## 7. Plan de Implementación

- **`backend-dev`**: No requiere intervención (`[Seguro]` el contrato `GET`/`PUT /api/configuracion` ya soporta `notas_cotizacion` y `notas_factura` como `TEXT`).

- **`frontend-dev`**:
  1. Actualizar `frontend/src/utils/documentoUtils.ts` con `DEFAULT_FOOTER_BLOCKS`, `parseDocumentFooterBlocks`, `extractFooterBlocksFromNotes` y `upsertFooterBlockInNote`, manteniendo compatibilidad de exportación con `parseDocumentNotes`.
  2. Refactorizar `frontend/src/components/DocumentFooter.tsx` para renderizar literalmente los bloques devueltos por `parseDocumentFooterBlocks` en grid 1-3 columnas sin recortes ni textos hardcodeados, manteniendo el botón opcional de copiar cuenta (`print:hidden`) y la línea institucional.
  3. Actualizar `frontend/src/app/empresas/page.tsx` (pestaña `politicas`) para añadir el editor de los 3 bloques configurables, conectar los botones `+ Realizar Pagos a`, `+ Conversión de Moneda`, `+ Impuestos y Retenciones` (y `+ Insertar todos`) al upsert idempotente, persistir borrador local por `empresa_id` y sincronizar `?tab=` con `router.replace`.
  4. Actualizar `frontend/src/app/configuracion/page.tsx` para sincronizar `?tab=` con `router.replace` al cambiar de pestaña.
  5. Crear `frontend/src/utils/breadcrumbs.ts` y `frontend/src/components/Breadcrumbs.tsx` con semántica accesible WCAG 2.1 AA y soporte de rutas/query params.
  6. Integrar `<Suspense fallback={null}><Breadcrumbs /></Suspense>` en `frontend/src/components/MainLayout.tsx` con `print:hidden`.

- **`qa-engineer`**:
  1. Ejecutar `npm run lint` y `npm run build` en `frontend/` verificando cero errores de TypeScript/ESLint y ausencia de fallos de prerender por `useSearchParams()`.
  2. Validar manualmente y documentar en pruebas:
     - Edición de los 3 bloques en `Mi empresa > Políticas internas`, inserción en `notas_cotizacion` y `notas_factura`, guardado y recarga.
     - Renderizado literal sin recortes en vista de Cotización, vista de Factura y vista de impresión/PDF (`print:hidden` en breadcrumbs y botón copiar).
     - Retrocompatibilidad con notas antiguas guardadas sin marcadores `###`.
     - Navegación clicable en breadcrumbs a través de Ventas, Cotizaciones, Facturas, Contabilidad, Compras, Configuración y Mi Empresa (incluyendo cambio de pestañas).

---

## 8. Riesgos y Consecuencias

- **Consecuencias Positivas**:
  - `[Seguro]` Eliminación definitiva de recortes, concatenaciones rotas (`Ahorro1010986498`) y textos hardcodeados que ignoraban la configuración del cliente.
  - `[Seguro]` Cero riesgo de migración de base de datos y compatibilidad total con empresas ya en producción.
  - `[Seguro]` Orientación espacial consistente y navegación rápida en todo el dashboard.
- **Riesgos y Mitigaciones**:
  - `[Probable]` **Empresas con notas legacy en formato anterior (`Realizar Pagos a:` sin `###`)**: Mitigado haciendo que `parseDocumentFooterBlocks` reconozca también encabezados legacy terminados en `:` en línea propia y caiga a `texto_libre` íntegro en cualquier otro caso.
  - `[Probable]` **Error de build en Next.js 16 por `useSearchParams()` en `Breadcrumbs.tsx`**: Mitigado envolviendo `<Breadcrumbs />` en `<Suspense fallback={null}>` dentro de `MainLayout.tsx`.
  - `[Especulando]` **Bloques con texto excesivamente extenso que desborden una sola página A4 al exportar PDF**: Mitigado manteniendo tipografía compacta (`text-xs leading-relaxed`) y `break-inside-avoid` en el `<footer>`, dejando al usuario control total de la extensión desde Políticas Internas.
