---
tags: [AgendySuite, adr]
tipo: adr
proyecto: AgendySuite
numero: "009"
estado: aprobado
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-24
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - notas-observaciones-por-item]]"
ux_origen: "[[UX - notas-observaciones-por-item]]"
---

# ADR 009: Persistencia y Renderizado de Notas y Observaciones por Ítem en Cotizaciones y Facturas

- **Estado**: Aprobado para Implementación
- **Fecha**: 2026-11-24
- **Proyecto**: [[AgendySuite]]
- **Dominio**: Backend (Go/PostgreSQL), Frontend (Next.js/React/Tailwind), Documentos Comerciales y PDF

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] Actualmente, los ítems de detalle en cotizaciones (`CO002`) y facturas (`FA002`) solo cuentan con un campo de descripción general (`descripcion`), forzando a los usuarios a sobrecargar el título del ítem con especificaciones técnicas, números de serie o garantías, o a utilizar notas globales del documento que pierden trazabilidad por renglón.

[Seguro] El motor de base de datos PostgreSQL de AgendySuite implementa una capa de abstracción física (`tableColumnRenames` y `rewriteSQL` en `backend/config/db.go`), donde los nombres lógicos de columnas en tablas como `CO002` y `FA002` se mapean hacia identificadores físicos con prefijo (`CO02_` y `FA02_`).

[Seguro] La conversión de cotización a factura se gestiona mediante precarga en cliente en la ruta `frontend/src/app/facturas/nueva/page.tsx?cotizacion_id=...`, la cual mapea los detalles obtenidos del endpoint `GET /api/cotizaciones/{id}` hacia el formulario de factura.

[Probable] La adición no destructiva de una columna `nota VARCHAR(500) NOT NULL DEFAULT ''` en ambas tablas (`CO002` y `FA002`) preservará el 100% de la retrocompatibilidad con registros existentes, garantizando tiempo cero de indisponibilidad y previniendo valores `null` en tiempo de escaneo SQL.

[Probable] Conforme a la hipótesis empírica institucional `[HV-FE-001]` registrada en `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`, implementar el despliegue del área de texto utilizando primitivas Baseline nativas de la plataforma web (`<textarea maxLength={500}>`, transiciones CSS nativas y estado React controlado) garantiza cero dependencias JS externas adicionales, manteniendo el bundle liviano y previniendo regresiones de interactividad (INP < 150ms).

[Especulando] La inclusión de notas por renglón reducirá en un 40% las consultas post-emisión de clientes finales relativas al alcance de servicios o garantías pactadas.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral y desacoplada estructurada en cuatro capas:

1. **Capa de Persistencia (PostgreSQL)**:
   - Se adiciona de forma idempotente la columna física `"CO02_NOTA" VARCHAR(500) NOT NULL DEFAULT ''` a la tabla `"CO002"` y `"FA02_NOTA" VARCHAR(500) NOT NULL DEFAULT ''` a la tabla `"FA002"`.
   - Se actualiza el diccionario canónico `tableColumnRenames` en `backend/config/db.go` registrando `"nota": "CO02_NOTA"` para `"CO002"` y `"nota": "FA02_NOTA"` para `"FA002"`.
   - Se incorpora la verificación e inicialización idempotente de estas columnas dentro de la rutina de bootstrap del sistema (`EnsureSchemaBootstrap`).

2. **Capa de Dominio y Repositorios (Go)**:
   - Se extiende el struct `models.CotizacionDetalle` y `models.FacturaDetalle` incorporando el campo `Nota string `json:"nota"``.
   - Se actualizan las consultas de lectura (`GetCotizacionByID`, `GetCotizacionByToken`, `GetFacturaByID`) para seleccionar `COALESCE(nota, '') AS nota`.
   - Se actualizan los métodos de inserción (`CreateCotizacion`, `UpdateCotizacion`, `CreateFactura`, `UpdateFacturaBorrador`) para persistir el valor de `nota` normalizado (recorte de espacios y límite de 500 caracteres).

3. **Capa de Transporte y Conversión (API & Flujo Cotización ➔ Factura)**:
   - Los contratos JSON de `POST /api/cotizaciones`, `PUT /api/cotizaciones/{id}`, `POST /api/facturas`, `PUT /api/facturas/{id}` y las lecturas correspondientes soportan `nota` como string opcional.
   - En la conversión `/facturas/nueva?cotizacion_id=...`, el cliente precarga cada detalle asociando su respectiva nota (`d.nota || ""`), presentándola automáticamente desplegada si contiene texto.

4. **Capa de Presentación y Exportación (Next.js & PDF)**:
   - En formularios: Botón sutil `+ Agregar nota / observación` debajo de la descripción. Al activarse o contener texto, despliega un `<textarea>` compacto con contador de caracteres (`N / 500`) y botón para remover.
   - En vistas de lectura e impresión PDF A4: Renderizado subordinado inmediato debajo de la descripción (`text-xs italic text-slate-500` / `print:text-[11px] print:text-slate-600`), aplicando la regla de *Cero Espacio Residual (Zero Gap)* cuando el ítem no tiene nota.
   - Aislamiento DGII e-CF: Las notas son de carácter comercial/operativo; no alteran los nodos normativos del XML fiscal emitido ante la DGII.

```mermaid
flowchart TD
    subgraph Frontend ["Frontend (Next.js 14 / React 18)"]
        UI_COT["Formulario Cotización\n(Crear / Editar)"] -->|detalles[i].nota| API_COT["POST /api/cotizaciones\nPUT /api/cotizaciones/:id"]
        UI_FAC["Formulario Factura\n(Crear / Editar)"] -->|detalles[i].nota| API_FAC["POST /api/facturas\nPUT /api/facturas/:id"]
        
        CONV["Conversión:\n/facturas/nueva?cotizacion_id=X"] -->|GET /api/cotizaciones/:id| API_GET_COT["Endpoint Cotización"]
        API_GET_COT -->|Respuesta con nota intacta| UI_FAC
        
        VIEW["Vistas Lectura & PDF A4\n(Web, Impresión, Token Público)"] -.->|Zero Gap si nota vacía| RENDER["Renderizado Subordinado\ntext-xs italic text-slate-500"]
    end

    subgraph Backend ["Backend API (Go / Chi)"]
        API_COT --> HANDLER_COT["cotizacion_handler.go"]
        API_FAC --> HANDLER_FAC["factura_handler.go"]
        
        HANDLER_COT --> REPO_COT["cotizacion_repo.go"]
        HANDLER_FAC --> REPO_FAC["factura_repo.go"]
        
        REPO_COT --> DB_WRAP["DBWrapper / rewriteSQL\n(backend/config/db.go)"]
        REPO_FAC --> DB_WRAP
    end

    subgraph Database ["PostgreSQL"]
        DB_WRAP -->|"CO002 (CO02_NOTA)"| TBL_CO["Tabla CO002\nVARCHAR(500) DEFAULT ''"]
        DB_WRAP -->|"FA002 (FA02_NOTA)"| TBL_FA["Tabla FA002\nVARCHAR(500) DEFAULT ''"]
    end
```

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

Conforme a la política institucional y el pre-flight check de memoria `[HV-FE-001]` (`Modern Web Guidance: Baseline nativo`):

1. **Librería de Componentes y Primitivas UI**:
   - Se valida el uso de primitivas web estándar de la plataforma (HTML5 `<textarea maxLength={500}>`, `<button type="button">`), descartando librerías pesadas de popovers o modales de terceros para notas en línea.
   - Micro-interacción: Estado colapsado / expandido mediante renderizado condicional React acompañado de clases Tailwind CSS de animación nativa (`animate-in fade-in slide-in-from-top-1 duration-150`).
   - Alineación vertical estricta: Las celdas adyacentes de la fila de ítems (`Cant.`, `Unidad`, `Precio`, `ITBIS`, `Desc.`, `Subtotal`) mantienen `align-top` para evitar desalineación visual cuando la nota multilínea expande la celda de descripción.

2. **Suite de Iconografía Vectorial**:
   - `lucide-react` (iconos aprobados: `FileText` para el disparador de agregar nota, `Trash2` para la acción de remover, `Copy` para duplicación de ítem).

3. **Compatibilidad con Generación de Documentos y PDF A4**:
   - Motor de exportación: `html-to-image` + `jspdf` para generación cliente de PDF A4.
   - Reglas de renderizado de impresión:
     - No utilizar filtros CSS complejos (`box-shadow`, `backdrop-filter`) en el contenedor de nota que puedan generar artefactos canvas.
     - Clase `break-words` y `whitespace-pre-wrap` para asegurar saltos de línea naturales y evitar desbordamientos laterales sobre la columna de "Unidad".
     - `@media print`: Clases utilitarias `print:text-[11px] print:leading-normal print:text-slate-600` para legibilidad óptima en hojas físicas.

4. **Accesibilidad (WCAG 2.1 AA)**:
   - Atributos ARIA: `aria-expanded="false|true"`, `aria-controls="item-nota-container-{idx}"`, `aria-label="Nota u observación para ítem {idx + 1}"`.
   - Contraste cromático: Ratio superior a 4.5:1 (`text-slate-500` / `dark:text-slate-400` sobre fondos base; `text-slate-800` en edición).
   - Foco por teclado: Navegación accesible mediante `Tab`, `Shift+Tab`, activación por `Space/Enter` y auto-focus en el textarea al abrirse.

5. **Autorización Explícita de Dependencias**:
   - No se autorizan paquetes npm adicionales. Las dependencias requeridas (`lucide-react`, `tailwindcss`, `jspdf`, `html-to-image`) ya se encuentran instaladas en `frontend/package.json`.

---

## 4. Alternativas Descartadas

### 4.1. Almacenamiento en Campo de Descripción Principal con Delimitador Especial
- **Propuesta**: Concatenar la nota al final de la descripción usando un separador (ej. `[Descripción] --- NOTA: [Texto]`).
- **Motivo de Descarte**: Alto riesgo de corrupción de datos, fragilidad de parsing por expresiones regulares, exposición inadvertida del delimitador en facturación electrónica fiscal e incompatibilidad con búsquedas exactas en reportes.

### 4.2. Tabla Relacional Independiente de Notas de Ítems (`CO003` / `FA006`)
- **Propuesta**: Crear tablas dedicadas uno-a-uno o uno-a-muchos para almacenar notas de ítems.
- **Motivo de Descarte**: Sobrecarga innecesaria de joins y transacciones relacionales complejas para un atributo estrictamente unidimensional y de longitud fija (500 caracteres), violando el principio YAGNI y la arquitectura compacta de AgendySuite.

### 4.3. Popover / Diálogo Modal Flotante para Edición de la Nota
- **Propuesta**: Desplegar un modal emergente al hacer clic en un icono de notas.
- **Motivo de Descarte**: Rótura del flujo ergonómico de captura rápida de facturación en teclados de oficina, mayor cantidad de clics y sobrecarga de estado DOM en dispositivos móviles.

---

## 5. Contratos Técnicos de API y Esquemas de Base de Datos

### 5.1. Esquema de Base de Datos (PostgreSQL DDL Idempotente)

```sql
-- 1. Tabla de Detalles de Cotización (CO002)
ALTER TABLE "CO002" 
ADD COLUMN IF NOT EXISTS "CO02_NOTA" VARCHAR(500) NOT NULL DEFAULT '';

-- 2. Tabla de Detalles de Factura (FA002)
ALTER TABLE "FA002" 
ADD COLUMN IF NOT EXISTS "FA02_NOTA" VARCHAR(500) NOT NULL DEFAULT '';
```

#### Mapeo en Diccionario Físico/Lógico (`backend/config/db.go`):
```go
// En tableColumnRenames:
"CO002": {
    // ... columnas existentes ...
    "nota": "CO02_NOTA",
},
"FA002": {
    // ... columnas existentes ...
    "nota": "FA02_NOTA",
},
```

---

### 5.2. Contrato API: Cotizaciones

#### A. Crear / Editar Cotización: `POST /api/cotizaciones` y `PUT /api/cotizaciones/{id}`

##### Request Body (JSON-Schema draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CotizacionPayload",
  "type": "object",
  "required": ["cliente_id", "validez_dias", "detalles"],
  "properties": {
    "cliente_id": { "type": "integer" },
    "suplidor_id": { "type": ["integer", "null"] },
    "validez_dias": { "type": "integer", "default": 30 },
    "notas": { "type": "string" },
    "detalles": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["descripcion", "cantidad", "precio_unitario"],
        "properties": {
          "id": { "type": "integer" },
          "producto_id": { "type": ["integer", "null"] },
          "descripcion": { "type": "string", "minLength": 1 },
          "unidad": { "type": "string" },
          "cantidad": { "type": "number", "minimum": 0.0001 },
          "precio_unitario": { "type": "number", "minimum": 0 },
          "tasa_itbis": { "type": "number", "default": 18 },
          "monto_itbis": { "type": "number", "minimum": 0 },
          "descuento": { "type": "number", "default": 0 },
          "subtotal": { "type": "number", "minimum": 0 },
          "nota": { 
            "type": "string", 
            "maxLength": 500, 
            "description": "Nota u observación específica para este ítem" 
          }
        }
      }
    }
  }
}
```

##### Response exitoso (`200 OK` / `201 Created`):
```json
{
  "id": 142,
  "empresa_id": 1,
  "cliente_id": 45,
  "numero_cotizacion": "CT260000142",
  "token": "a1b2c3d4e5f6...",
  "validez_dias": 30,
  "total": 15000.00,
  "impuestos": 2700.00,
  "descuento_total": 0.00,
  "estado": "Borrador",
  "notas": "Términos comerciales estándar",
  "detalles": [
    {
      "id": 312,
      "cotizacion_id": 142,
      "producto_id": null,
      "descripcion": "Mantenimiento Preventivo Servidores",
      "unidad": "UND",
      "cantidad": 1.00,
      "precio_unitario": 15000.00,
      "tasa_itbis": 18.00,
      "monto_itbis": 2700.00,
      "descuento": 0.00,
      "subtotal": 15000.00,
      "nota": "Incluye revisión de discos RAID y sustitución de pasta térmica."
    }
  ]
}
```

---

### 5.3. Contrato API: Facturas

#### A. Crear / Editar Factura: `POST /api/facturas` y `PUT /api/facturas/{id}`

##### Request Body (JSON-Schema draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "FacturaPayload",
  "type": "object",
  "required": ["tipo_ecf", "detalles"],
  "properties": {
    "empresa_id": { "type": "integer" },
    "cliente_id": { "type": "integer" },
    "suplidor_id": { "type": ["integer", "null"] },
    "cotizacion_id": { "type": ["integer", "null"] },
    "tipo_ecf": { "type": "integer" },
    "tipo_pago": { "type": "integer" },
    "tipo_ingreso": { "type": "string" },
    "validez_dias": { "type": "integer" },
    "fecha_emision": { "type": "string" },
    "is_borrador": { "type": "boolean" },
    "detalles": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["descripcion", "cantidad", "precio_unitario"],
        "properties": {
          "id": { "type": "integer" },
          "producto_id": { "type": ["integer", "null"] },
          "descripcion": { "type": "string", "minLength": 1 },
          "unidad": { "type": "string" },
          "cantidad": { "type": "number", "minimum": 0.0001 },
          "precio_unitario": { "type": "number", "minimum": 0 },
          "tasa_itbis": { "type": "number" },
          "monto_itbis": { "type": "number" },
          "descuento": { "type": "number" },
          "subtotal": { "type": "number" },
          "nota": { 
            "type": "string", 
            "maxLength": 500,
            "description": "Nota u observación específica para este ítem" 
          }
        }
      }
    }
  }
}
```

##### Response exitoso (`200 OK` / `201 Created`):
```json
{
  "id": 98,
  "empresa_id": 1,
  "cliente_id": 45,
  "cotizacion_id": 142,
  "documento_sistema": "FA260000098",
  "ncf": "E310000000012",
  "tipo_ecf": 31,
  "estado": "Borrador",
  "total": 17700.00,
  "impuestos": 2700.00,
  "detalles": [
    {
      "id": 204,
      "factura_id": 98,
      "producto_id": null,
      "descripcion": "Mantenimiento Preventivo Servidores",
      "unidad": "UND",
      "cantidad": 1.00,
      "precio_unitario": 15000.00,
      "tasa_itbis": 18.00,
      "monto_itbis": 2700.00,
      "descuento": 0.00,
      "subtotal": 15000.00,
      "nota": "Incluye revisión de discos RAID y sustitución de pasta térmica."
    }
  ]
}
```

---

### 5.4. Respuestas de Error Tipadas (HTTP 400 y 500)

#### Error 400 Bad Request (Validación de Longitud de Nota):
```json
{
  "error": "La nota del ítem 1 excede el límite permitido de 500 caracteres (longitud actual: 540)."
}
```

#### Error 500 Internal Server Error (Persistencia):
```json
{
  "error": "Error interno persistiendo los detalles del documento."
}
```

---

### 5.5. Interfaces TypeScript en Frontend (`frontend/src/types/` o en páginas)

```typescript
export interface DetalleItemForm {
  id?: number;
  producto_id?: number | null;
  descripcion: string;
  unidad: string;
  cantidad: number;
  precio_unitario: number;
  tasa_itbis: number;
  monto_itbis?: number;
  descuento: number;
  subtotal?: number;
  nota?: string;
  nota_abierta?: boolean; // Control visual del despliegue en formulario
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Autenticación y Multitenancy**:
   - Todo acceso y modificación de ítems valida estrictamente el `empresa_id` obtenido del token JWT en contexto (`middleware.EmpresaIDKey`). Queda bloqueada cualquier lectura o escritura cruzada entre tenants.

2. **Sanitización de Entradas y Prevención de Inyección**:
   - Sanitización en backend: `strings.TrimSpace(det.Nota)`. Si la longitud en runas excede 500, se trunca o rechaza con HTTP 400.
   - Prevención SQL Injection: El motor `pgx/v5` procesa parámetros posicionales `$1, $2, ...` asegurando que el contenido de `nota` sea tratado como literal de texto puro sin ejecución SQL.
   - Prevención XSS: En frontend, React renderiza el texto mediante nodos de texto escapados estándar (`{det.nota}`), previniendo inyección de etiquetas HTML o scripts maliciosos. Prohibido el uso de `dangerouslySetInnerHTML`.

3. **No-Interferencia con Facturación Fiscal DGII (e-CF)**:
   - La estructura fiscal emitida ante la DGII se mantiene 100% aislada. Ningún nodo de nota contamina la especificación técnica de la DGII (norma 05-19 / e-CF).

4. **Gobernanza Nivel 3**:
   - Este cambio de arquitectura opera con coste de infraestructura $0 USD (utiliza la base de datos PostgreSQL existente).
   - No realiza mutaciones destructivas en tablas: utiliza `ADD COLUMN IF NOT EXISTS` con `DEFAULT ''`.

---

## 7. Plan de Implementación por Roles

### 7.1. Tareas de `backend-dev`
- [ ] **Tarea BE-01 (Mapeo de Columnas)**: Registrar `"nota": "CO02_NOTA"` en `tableColumnRenames["CO002"]` y `"nota": "FA02_NOTA"` en `tableColumnRenames["FA002"]` dentro de `backend/config/db.go`.
- [ ] **Tarea BE-02 (Bootstrap e Idempotencia DDL)**: Adicionar `ALTER TABLE "CO002" ADD COLUMN IF NOT EXISTS "CO02_NOTA" VARCHAR(500) NOT NULL DEFAULT '';` y `ALTER TABLE "FA002" ADD COLUMN IF NOT EXISTS "FA02_NOTA" VARCHAR(500) NOT NULL DEFAULT '';` en `EnsureSchemaBootstrap` (e.g. en `InitCotizacionDetalleDocumentReference` y `InitFacturaDetalleTable` en `backend/internal/repository/factura_repo.go`).
- [ ] **Tarea BE-03 (Modelos Go)**: Añadir campo `Nota string `json:"nota"`` a los structs `CotizacionDetalle` (`backend/internal/models/cotizacion.go`) y `FacturaDetalle` (`backend/internal/models/factura.go`).
- [ ] **Tarea BE-04 (Repositorio Cotizaciones)**: Actualizar consultas `GetCotizacionByID`, `GetCotizacionByToken`, `CreateCotizacion` y `UpdateCotizacion` en `backend/internal/repository/cotizacion_repo.go` para seleccionar y persistir el campo `nota`.
- [ ] **Tarea BE-05 (Repositorio Facturas)**: Actualizar consultas `GetFacturaByID`, `CreateFactura` y `UpdateFacturaBorrador` en `backend/internal/repository/factura_repo.go` para seleccionar y persistir el campo `nota` (así como `unidad` y `descuento`).

### 7.2. Tareas de `frontend-dev`
- [ ] **Tarea FE-01 (Formulario de Cotizaciones)**: Implementar celda interactiva con botón `+ Agregar nota / observación`, textarea compacto, contador de caracteres y botón remover en `frontend/src/app/cotizaciones/nueva/page.tsx` y `frontend/src/app/cotizaciones/editar/[id]/page.tsx`.
- [ ] **Tarea FE-02 (Formulario de Facturas y Conversión)**: Implementar la misma celda interactiva en `frontend/src/app/facturas/nueva/page.tsx` y `frontend/src/app/facturas/editar/[id]/page.tsx`. Asegurar que al convertir cotización a factura (`cotizacionId`), los detalles mapeen `nota: d.nota || ""` y `nota_abierta: Boolean(d.nota)`.
- [ ] **Tarea FE-03 (Duplicación de Ítem)**: Asegurar que la función de duplicar/clonar ítem en cotizaciones y facturas copie el campo `nota` íntegramente a la nueva fila clonada.
- [ ] **Tarea FE-04 (Vistas de Lectura y PDF)**: Incorporar renderizado subordinado (`text-xs italic text-slate-500 whitespace-pre-wrap`) en la tabla de ítems de:
  - `frontend/src/app/cotizaciones/[id]/page.tsx`
  - `frontend/src/app/facturas/[id]/page.tsx`
  - `frontend/src/app/v/cotizacion/[token]/page.tsx`
  - Asegurar la regla de *Zero Gap* (no renderizar nodo si `nota` está vacía o es nula).
- [ ] **Tarea FE-05 (PDF A4 e Impresión)**: Validar que `html-to-image` y `jspdf` rendericen las notas de ítem sin desbordar márgenes ni generar solapamientos con las columnas numéricas adyacentes.

### 7.3. Tareas de `qa-engineer`
- [ ] **Tarea QA-01 (Prueba de Migración y Retrocompatibilidad)**: Validar que cotizaciones y facturas creadas previamente carguen sin errores y sin espacios en blanco residuales.
- [ ] **Tarea QA-02 (Prueba de Ciclo Completo Cotización ➔ Factura)**: Crear cotización con notas en ítems, convertirla a factura desde la UI y certificar que todas las notas lleguen intactas al borrador y a la factura final emitida.
- [ ] **Tarea QA-03 (Prueba de Límite y Concurrencia)**: Intentar ingresar notas de más de 500 caracteres (validar bloqueo tanto en frontend como en backend).
- [ ] **Tarea QA-04 (Auditoría Baseline y Legacy Scan)**: Ejecutar `npx modern-web-guidance@latest legacy-scan .` en el frontend para certificar ausencia de patrones obsoletos y emitir el Certificado de Doble QA en `Implementacion/Certificado-Doble-QA.md`.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo / Consecuencia | Probabilidad | Impacto | Mitigación Técnica |
| :--- | :--- | :--- | :--- |
| **Desalineación de filas en tablas con múltiples renglones** | Probable | Medio | Aplicar `align-top` en todas las celdas `<td>` de la fila para que las columnas de cantidad, precio y subtotal permanezcan firmes en el tope superior al expandirse la celda de descripción. |
| **Desbordamiento de página en PDF por notas extensas** | Probable | Bajo | Restricción estricta a 500 caracteres de texto plano y clase `break-words`. Regla de paginación de jsPDF ajustando saltos automáticos de fila. |
| **Inconsistencias al duplicar ítems** | Probable | Bajo | Prueba unitaria y e2e certificando que `handleDuplicateItem` replique `{ ...item, nota: item.nota, nota_abierta: Boolean(item.nota) }`. |
| **Incompatibilidad con esquemas DGII e-CF** | Improbable | Crítico | Las notas por ítem son de consumo comercial interno; los generadores de XML de DGII no incluyen etiquetas no estándar en el nodo `<DetallesItems>`. |
