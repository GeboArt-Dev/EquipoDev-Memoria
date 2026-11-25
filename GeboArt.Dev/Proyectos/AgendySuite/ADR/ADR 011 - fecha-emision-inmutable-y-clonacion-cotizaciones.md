---
tags: [AgendySuite, adr]
fecha: 2026-11-25
estado: Propuesto — Pendiente de aprobación del Dueño
spec: "[[Spec - fecha-emision-inmutable-y-clonacion-cotizaciones]]"
ux: "[[UX - fecha-emision-inmutable-y-clonacion-cotizaciones]]"
---

# ADR 011 - Fecha de Emisión Inmutable y Clonación de Cotizaciones

Proyecto: [[AgendySuite]]  
Spec de referencia: [[Spec - fecha-emision-inmutable-y-clonacion-cotizaciones]]  
Diseño UX de referencia: [[UX - fecha-emision-inmutable-y-clonacion-cotizaciones]]

## Diagnóstico Técnico Inicial
- `[Seguro]` La tabla `"CO001"` almacena `"CO01_FECHAEMISION" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` sin banderas de origen manual ni de sellado, y `backend/config/db.go` reescribe nombres lógicos a físicos mediante `tableColumnRenames["CO001"]`.
- `[Seguro]` En `backend/internal/handlers/cotizacion_handler.go`, `ActualizarCotizacion` (`PUT /api/cotizaciones/:id`) no bloquea la edición de cotizaciones ya enviadas, facturadas ni anuladas, y `EnviarCotizacion` (`POST /api/cotizaciones/:id/enviar`) actualiza `estado = 'Enviada'` sin sellar `fecha_emision`.
- `[Seguro]` En `frontend/src/app/cotizaciones/[id]/page.tsx`, el PDF adjunto y respaldado en Drive se genera en el navegador desde `#pdf-content` mediante `html-to-image` + `jsPDF`; si la fecha automática se sellara solo en servidor sin coordinación previa con el DOM, existiría riesgo de desfase entre el PDF y la base de datos (especialmente en UTC-4 `America/Santo_Domingo`).
- `[Seguro]` En `Aprendizajes/Hipotesis-Validadas.md`, la hipótesis validada `[HV-FE-001]` exige priorizar primitivas web Baseline nativas (`<input type="date">`, `role="radiogroup"`, `aria-live`) sobre librerías JS de terceros.

---

## 1. Contexto

El presente ADR formaliza la arquitectura técnica para cubrir las 5 historias aprobadas en [[Spec - fecha-emision-inmutable-y-clonacion-cotizaciones]] y las 3 decisiones ratificadas por el Dueño:

| Historia | Cobertura arquitectónica |
| :--- | :--- |
| **H1 — Fecha de emisión en Borrador** | Soporte de modo **Automática al enviar** (default) y **Fecha manual** en `POST /api/cotizaciones` y `PUT /api/cotizaciones/:id`, con persistencia en `"CO001"` y normalización libre de desfase horario. |
| **H2 — Sellado al guardar en Drive y enviar por correo** | Secuencia estricta `Drive -> Correo -> Sellar en BD` en `POST /api/cotizaciones/:id/enviar`, conservando la fecha manual si el usuario la definió o sellando con el timestamp sincronizado con el PDF si estaba en modo automático. |
| **H3 — Inmutabilidad post-envío** | Bloqueo completo de la cotización en modo solo lectura una vez sellada (Drive + correo) o en estado `Enviada`, `Facturada` o `Anulada`: rechazo `409 Conflict` en `PUT /api/cotizaciones/:id` y guardias defensivas en UI. |
| **H4 — Usar como referencia / Clonar cotización** | Precarga en `/cotizaciones/nueva?referencia_id=[id]` consumiendo `GET /api/cotizaciones/:id` envuelto en `<Suspense>`, copiando datos comerciales y limpiando vínculos documentales/sellado. |
| **H5 — Retrocompatibilidad** | Migración DDL idempotente (`ADD COLUMN IF NOT EXISTS`) que mantiene `"CO01_FECHAEMISION" NOT NULL` intacta y aplica backfill de sellado sobre registros históricos en `Enviada`, `Facturada` o `Anulada`. |

---

## 2. Decisión

### 2.1. Estrategia de Persistencia en Base de Datos (`CO001`)
Se mantiene `"CO01_FECHAEMISION" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP` sin cambiar su nulabilidad para preservar **100% de retrocompatibilidad** con consultas, escaneos `time.Time`, reportes y vistas existentes (`ORDER BY fecha_emision`, vista pública `/v/cotizacion/[token]`).

Se agregan tres columnas físicas en `"CO001"` (con su mapeo lógico en `backend/config/db.go`):

| Columna física (`CO001`) | Nombre lógico (`rewriteSQL`) | Tipo SQL | Propósito |
| :--- | :--- | :--- | :--- |
| `"CO01_FECHAMANUAL"` | `fecha_emision_manual` | `BOOLEAN NOT NULL DEFAULT FALSE` | Indica si el usuario fijó manualmente la fecha de emisión en borrador. `FALSE` + no sellada = modo "Automática al enviar". |
| `"CO01_FECHASELLADA"` | `fecha_emision_sellada` | `BOOLEAN NOT NULL DEFAULT FALSE` | Indica si la cotización completó Google Drive + correo y su fecha/contenido quedó sellado de forma inmutable. |
| `"CO01_ENVIADAEN"` | `enviada_en` | `TIMESTAMP NULL` | Timestamp de auditoría del primer envío oficial exitoso (Drive + correo). |

### 2.2. Regla Única de Inmutabilidad (Dominio)
Una cotización es inmutable (`es_inmutable = true`) si y solo si:
```text
es_inmutable := fecha_emision_sellada == true
                || estado IN ('Enviada', 'Facturada', 'Anulada')
```
- `[Seguro]` Un respaldo aislado en Google Drive (`POST /api/cotizaciones/:id/upload-drive`) **no** cambia `estado` ni `fecha_emision_sellada`; la cotización continúa en `Borrador` editable (Escenario 2.4).
- `[Seguro]` Un fallo en Google Drive o en Gmail SMTP durante `POST /api/cotizaciones/:id/enviar` aborta antes del `UPDATE` de sellado; la cotización permanece editable (Escenario 2.3).
- `[Seguro]` Reenviar por correo una cotización ya `Enviada` (sellada) permite re-adjuntar el PDF y notificar al cliente **sin modificar** `fecha_emision`, `fecha_emision_sellada` ni `enviada_en`.

### 2.3. Sincronización Exacta PDF ↔ Base de Datos
```mermaid
sequenceDiagram
    actor U as Usuario
    participant FE as Frontend (/cotizaciones/[id])
    participant BE as Backend (POST /cotizaciones/:id/enviar)
    participant GD as Google Drive API
    participant SMTP as Gmail SMTP
    participant DB as PostgreSQL (CO001)

    U->>FE: Clic en "Enviar Correo"
    alt Borrador con fecha automática (!sellada && !manual)
        FE->>FE: Fija fechaObjetivo = new Date().toISOString()
        FE->>FE: Renderiza fechaObjetivo y vencimiento en #pdf-content (2x rAF)
    else Fecha manual o ya sellada
        FE->>FE: Usa cotizacion.fecha_emision existente
    end
    FE->>FE: Captura #pdf-content (html-to-image + jsPDF) -> Blob
    FE->>BE: multipart/form-data (pdf, actualizada?, fecha_emision_cliente?)
    BE->>BE: Valida SMTP, email cliente, Drive config y PDF
    BE->>BE: Resuelve fechaSellada definitiva (manual / cliente ±24h / now)
    BE->>GD: UploadToDriveAndShareReplacing(pdf)
    alt Fallo Drive
        GD-->>BE: error
        BE-->>FE: 500 (sin sellar ni cambiar estado)
        FE->>FE: Revierte preview temporal -> sigue editable
    else Drive OK
        BE->>DB: UpdateCotizacionDriveURL(driveLink)
        BE->>SMTP: SendEmailWithAttachment(pdf, driveLink)
        alt Fallo SMTP
            SMTP-->>BE: error
            BE-->>FE: 500 (sin sellar ni cambiar estado)
            FE->>FE: Revierte preview temporal -> sigue editable
        else SMTP OK
            BE->>DB: SellarCotizacionEnviada(id, fechaSellada, now)
            DB-->>BE: Cotización sellada (estado=Enviada)
            BE-->>FE: 200 OK {message, link, fecha_emision, fecha_emision_sellada, enviada_en, estado, es_inmutable}
            FE->>FE: Actualiza estado local -> Muestra banner Lock, oculta Editar
        end
    end
```

### 2.4. Máquina de Estados de la Cotización
```mermaid
stateDiagram-v2
    [*] --> Borrador_Auto: POST /cotizaciones (manual=false)
    [*] --> Borrador_Manual: POST /cotizaciones (manual=true, fecha)
    Borrador_Auto --> Borrador_Manual: PUT /cotizaciones/:id (manual=true)
    Borrador_Manual --> Borrador_Auto: PUT /cotizaciones/:id (manual=false)
    Borrador_Auto --> Enviada_Sellada: POST /:id/enviar (Drive + SMTP OK)\nSella fechaObjetivo
    Borrador_Manual --> Enviada_Sellada: POST /:id/enviar (Drive + SMTP OK)\nConserva fecha manual
    Enviada_Sellada --> Facturada: POST /:id/facturar
    Enviada_Sellada --> Anulada: POST /:id/anular
    Borrador_Auto --> Anulada: POST /:id/anular
    Borrador_Manual --> Anulada: POST /:id/anular
    Enviada_Sellada --> [*]: PUT -> 409 Conflict\nClonar -> /cotizaciones/nueva?referencia_id
    Facturada --> [*]: PUT -> 409 Conflict\nClonar -> /cotizaciones/nueva?referencia_id
    Anulada --> [*]: PUT -> 409 Conflict\nClonar -> /cotizaciones/nueva?referencia_id
```

### 2.5. Normalización de Fechas Manuales (Prevención de Desfase UTC-4)
- `[Seguro]` Al recibir una fecha manual en formato `YYYY-MM-DD` desde `<input type="date">`, el backend la persiste como mediodía UTC (`YYYY-MM-DDT12:00:00Z`) en `"CO01_FECHAEMISION"`. Esto garantiza que en `America/Santo_Domingo` (UTC-4) y en cualquier zona horaria entre UTC-11 y UTC+11 la fecha calendario nunca retroceda un día al formatearse en el navegador.
- `[Probable]` Centralizar el parseo/formateo de fechas y cálculo de vencimiento en `frontend/src/lib/cotizacion-dates.ts` evita inconsistencias entre `/cotizaciones`, `/cotizaciones/[id]`, `/cotizaciones/editar/[id]` y `/v/cotizacion/[token]`.

### 2.6. Coordinación de `autosend` y `autoupload`
- `[Seguro]` En `frontend/src/app/cotizaciones/nueva/page.tsx`, el botón "Generar Cotización" redirige actualmente con `?autosend=true&autoupload=true&force_send=true`. Dado que `POST /api/cotizaciones/:id/enviar` ya ejecuta la subida a Google Drive antes del envío de correo, en `frontend/src/app/cotizaciones/[id]/page.tsx` el efecto `autoupload` debe omitirse cuando `autosend=true` esté presente para eliminar la condición de carrera de doble subida simultánea a Drive.

### 2.7. Flujo "Usar como referencia" (`/cotizaciones/nueva?referencia_id=[id]`)
- **Fuente de datos**: `GET /api/cotizaciones/:id` existente (no requiere endpoint de clonación adicional porque la clonación se materializa como borrador independiente solo cuando el usuario confirma el guardado vía `POST /api/cotizaciones`).
- **Next.js App Router**: Extraer el contenido de `frontend/src/app/cotizaciones/nueva/page.tsx` a un componente interno cliente que consuma `useSearchParams()` envuelto en `<Suspense fallback={...}>` en la página exportada por defecto, garantizando `npm run build` sin errores de prerender.
- **Matriz de campos al precargar referencia**:
  - **Copiar**: `cliente_id`, `suplidor_id`, `validez_dias`, `notas`, `tipo_ecf`, `detalles[]` (`producto_id`, `descripcion`, `unidad`, `cantidad`, `precio_unitario`, `tasa_itbis`, `descuento`, `nota`, `nota_abierta: Boolean(d.nota)`).
  - **Limpiar / Ignorar obligatoriamente**: `id`, `numero_cotizacion`, `token`, `documento_suplidor_url`, `google_drive_url`, `estado`, `fecha_emision`, `fecha_emision_manual` (inicia en `false` = Automática), `fecha_emision_sellada`, `enviada_en`, `es_inmutable`.

### 2.8. Archivos Afectados
- **Crear**:
  - `db/migrations/20261125_cotizaciones_fecha_inmutable.sql`
  - `backend/internal/handlers/cotizacion_handler_test.go` (o tests unitarios de reglas de fecha/inmutabilidad en `backend/internal/models/` y `backend/internal/handlers/`)
  - `frontend/src/lib/cotizacion-dates.ts`
  - `frontend/src/components/FechaEmisionControl.tsx`
- **Modificar**:
  - `backend/config/db.go` (`tableColumnRenames["CO001"]`)
  - `backend/internal/repository/core_bootstrap.go` (`CREATE TABLE "CO001"` + `postCreateStmts` + backfill idempotente)
  - `backend/internal/models/cotizacion.go`
  - `backend/internal/repository/cotizacion_repo.go`
  - `backend/internal/handlers/cotizacion_handler.go`
  - `db/README.USO.md`
  - `frontend/src/app/cotizaciones/nueva/page.tsx`
  - `frontend/src/app/cotizaciones/editar/[id]/page.tsx`
  - `frontend/src/app/cotizaciones/[id]/page.tsx`
  - `frontend/src/app/cotizaciones/page.tsx`
  - `frontend/src/app/v/cotizacion/[token]/page.tsx`

---

## 3. Decisión de Stack Visual y UI

- **Librería de Componentes UI**: Se mantiene el sistema de diseño existente de AgendySuite basado en **Tailwind CSS 4** con utilidades de consola empresarial fiscal/contable y **primitivas web Baseline nativas** (`<input type="date">`, `role="radiogroup"`, `aria-live="polite"`, `focus-visible:ring-2`).
  - `[Grounding Memoria — HV-FE-001]`: Se descarta incorporar datepickers o librerías de componentes JS de terceros (`react-datepicker`, `day-picker`, `shadcn/radix` adicionales) porque `<input type="date">` nativo + segmented control accesible en Tailwind cumple el 100% de los requisitos UX con cero peso adicional en el bundle cliente y mejor INP.
- **Suite de Iconografía Vectorial**: `lucide-react` (ya instalada en `frontend/package.json`): `Clock`, `Calendar`, `CalendarCheck`, `CopyPlus`, `Lock`, `ExternalLink`, `Info`, `X`.
- **Visualización de Datos / Gráficos**: No aplica para esta feature (pantalla documental/transaccional sin gráficas ni dashboards KPI).
- **Layout Shell**: Integración directa en el shell actual de AgendySuite (Sidebar fija + Topbar con soporte light/dark + grid responsivo `lg:grid-cols-3` en la tarjeta de Información General y contenedor `max-w-4xl` en la vista documental A4).
- **Autorización explícita de dependencias**: **No se autoriza instalar paquetes nuevos**. `frontend-dev` trabajará exclusivamente con las dependencias ya aprobadas en `frontend/package.json` (`next`, `react`, `tailwindcss`, `lucide-react`, `sonner`, `html-to-image`, `jspdf`).

---

## 4. Alternativas Descartadas

| Alternativa | Decisión | Justificación Técnica Objetiva |
| :--- | :---: | :--- |
| **Hacer `"CO01_FECHAEMISION"` `NULL` en borradores automáticos** | Descartada | `[Seguro]` Rompe el escaneo no-nullable `time.Time` en `cotizacion_repo.go`, obliga a auditar y parchear toda consulta o reporte existente sobre `CO001` que asuma `fecha_emision` no nula (`new Date(cot.fecha_emision)` en frontend y vista pública), elevando el riesgo de regresión sobre H5. |
| **Endpoint dedicado `POST /api/cotizaciones/:id/clonar` que inserta directamente en BD** | Descartada | `[Seguro]` Consumiría un número de secuencia fiscal/documental `CT...` antes de que el usuario confirme si realmente desea guardar la nueva cotización, generando borradores huérfanos en `CO001`. Precargar en `/cotizaciones/nueva?referencia_id=[id]` usando `GET /api/cotizaciones/:id` evita saltos innecesarios en el numerador. |
| **Sellar fecha únicamente en servidor con `time.Now()` ignorando el momento de generación del PDF en cliente** | Descartada | `[Probable]` Como el PDF se genera en cliente (`html-to-image` + `jsPDF`) antes de llamar a `POST /enviar`, una operación cercana a la medianoche o con diferencia de zona horaria (UTC servidor vs UTC-4 cliente) produciría un PDF con fecha `D` y un registro en BD con fecha `D+1`, violando la métrica de 100% coincidencia. |
| **Instalar una librería de DatePicker JS de terceros** | Descartada | `[Grounding Memoria — HV-FE-001]` Descartada por la hipótesis validada `HV-FE-001` (2026-11-18): las primitivas Baseline nativas (`<input type="date">`) evitan deuda técnica y sobrecarga de bundle cliente. |

---

## 5. Contratos

### 5.1. Esquema de Base de Datos y Migración DDL Idempotente

Archivo: `db/migrations/20261125_cotizaciones_fecha_inmutable.sql` (y replicado en `backend/internal/repository/core_bootstrap.go`):

```sql
ALTER TABLE "CO001" ADD COLUMN IF NOT EXISTS "CO01_FECHAMANUAL" BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE "CO001" ADD COLUMN IF NOT EXISTS "CO01_FECHASELLADA" BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE "CO001" ADD COLUMN IF NOT EXISTS "CO01_ENVIADAEN" TIMESTAMP NULL;

-- Backfill idempotente para cotizaciones históricas ya emitidas/cerradas
UPDATE "CO001"
SET
    "CO01_FECHASELLADA" = TRUE,
    "CO01_ENVIADAEN" = COALESCE("CO01_ENVIADAEN", "CO01_FECHAEMISION")
WHERE "CO01_FECHASELLADA" = FALSE
  AND "CO01_ESTADO" IN ('Enviada', 'Facturada', 'Anulada');
```

### 5.2. Modelo JSON de Respuesta (`Cotizacion` — `GET /api/cotizaciones`, `GET /api/cotizaciones/:id`, `GET /api/public/cotizaciones/:token`)

Campos existentes preservados + nuevos campos aditivos:

```json
{
  "id": 42,
  "numero_cotizacion": "CT260000015",
  "estado": "Borrador",
  "fecha_emision": "2026-12-01T12:00:00Z",
  "fecha_emision_manual": true,
  "fecha_emision_sellada": false,
  "enviada_en": null,
  "es_inmutable": false,
  "validez_dias": 30,
  "google_drive_url": ""
}
```

### 5.3. `POST /api/cotizaciones` (Crear Cotización)

- **Request Body (JSON)**:
```json
{
  "cliente_id": 12,
  "suplidor_id": null,
  "documento_suplidor_url": "",
  "validez_dias": 30,
  "notas": "Entrega en 5 días hábiles",
  "fecha_emision_manual": true,
  "fecha_emision": "2026-12-01",
  "total": 11800.00,
  "impuestos": 1800.00,
  "descuento_total": 0,
  "is_borrador": true,
  "detalles": []
}
```
  - Si `fecha_emision_manual` es `false` (o se omite): `fecha_emision` se omite o puede venir vacío; el servidor inicializa `CO01_FECHAEMISION = CURRENT_TIMESTAMP`, `CO01_FECHAMANUAL = FALSE`, `CO01_FECHASELLADA = FALSE`.
  - Si `fecha_emision_manual` es `true`: `fecha_emision` es obligatorio (`YYYY-MM-DD` o RFC3339).
- **Response `201 Created`**: Objeto `Cotizacion` completo con `id`, `numero_cotizacion`, `fecha_emision`, `fecha_emision_manual`, `fecha_emision_sellada: false`, `es_inmutable: false`.
- **Errores HTTP**:
  - `400 Bad Request`: `{ "error": "Fecha de emisión manual inválida o vacía", "code": "INVALID_EMISSION_DATE" }`
  - `401 Unauthorized` / `500 Internal Server Error`.

### 5.4. `PUT /api/cotizaciones/:id` (Actualizar Cotización)

- **Request Body (JSON)**: Mismo esquema de cabecera + detalles que `POST /api/cotizaciones`, incluyendo `fecha_emision_manual` (bool) y `fecha_emision` (string opcional).
- **Reglas de servidor**:
  1. Verificar existencia y pertenencia a `empresa_id` (`404 Not Found` si no existe).
  2. Evaluar `existente.EsInmutable()`. Si es `true` → rechazar con **`409 Conflict`**.
  3. Si `fecha_emision_manual == true`, validar formato de `fecha_emision` (`400 Bad Request` si es inválida/vacía).
  4. Actualizar cabecera y detalles en transacción; nunca alterar `CO01_FECHASELLADA` ni `CO01_ENVIADAEN`.
- **Response `200 OK`**:
```json
{
  "message": "Cotización actualizada exitosamente",
  "fecha_emision": "2026-12-05T12:00:00Z",
  "fecha_emision_manual": true,
  "fecha_emision_sellada": false,
  "es_inmutable": false
}
```
- **Errores HTTP**:
  - `400 Bad Request`: `{ "error": "Fecha de emisión manual inválida o vacía", "code": "INVALID_EMISSION_DATE" }`
  - `404 Not Found`: Cotización no encontrada o sin permisos.
  - `409 Conflict`:
```json
{
  "error": "La cotización está sellada en modo solo lectura y no puede modificarse. Usa 'Usar como referencia' para crear una nueva.",
  "code": "COTIZACION_INMUTABLE",
  "estado": "Enviada",
  "fecha_emision_sellada": true
}
```

### 5.5. `POST /api/cotizaciones/:id/enviar` (Respaldo en Drive + Envío de Correo + Sellado)

- **Request (`multipart/form-data`)**:
  - `pdf` (file, requerido): Archivo PDF generado desde `#pdf-content`.
  - `actualizada` (string, opcional): `"true"` si es versión actualizada.
  - `fecha_emision_cliente` (string, opcional): Timestamp ISO-8601 (RFC3339) usado al renderizar el PDF cuando la cotización era borrador automático.
- **Resolución determinista de `fechaSellada`**:
  - Si `cotizacion.FechaEmisionSellada == true`: mantener `cotizacion.FechaEmision` (reenvío idempotente).
  - Si `!cotizacion.FechaEmisionSellada && cotizacion.FechaEmisionManual`: conservar `cotizacion.FechaEmision`.
  - Si `!cotizacion.FechaEmisionSellada && !cotizacion.FechaEmisionManual`: usar `fecha_emision_cliente` si es RFC3339 válido y `|now - fecha_emision_cliente| <= 24h`; en caso contrario usar `time.Now()`.
- **Orden transaccional estricto**:
  1. Validar credenciales SMTP, correo de cliente, Google Drive y archivo PDF.
  2. Subir PDF a Google Drive y persistir `google_drive_url`.
  3. Enviar correo por SMTP con PDF adjunto.
  4. Ejecutar `repository.SellarCotizacionEnviada(ctx, id, empresaID, fechaSellada, now)` que actualiza atómicamente `CO01_FECHAEMISION` (solo si `!CO01_FECHASELLADA`), `CO01_FECHASELLADA = TRUE`, `CO01_ENVIADAEN = COALESCE(CO01_ENVIADAEN, $now)` y `CO01_ESTADO = CASE WHEN CO01_ESTADO = 'Facturada' THEN CO01_ESTADO ELSE 'Enviada' END`.
- **Response `200 OK`**:
```json
{
  "message": "Correo enviado exitosamente a cliente@ejemplo.com",
  "link": "https://drive.google.com/file/d/...",
  "fecha_emision": "2026-11-25T18:45:00Z",
  "fecha_emision_manual": false,
  "fecha_emision_sellada": true,
  "enviada_en": "2026-11-25T18:45:02Z",
  "estado": "Enviada",
  "es_inmutable": true
}
```
- **Errores HTTP**:
  - `400 Bad Request`: Credenciales SMTP/Drive faltantes, cliente sin correo o PDF ausente.
  - `404 Not Found`: Cotización no encontrada.
  - `500 Internal Server Error`: Fallo en Google Drive o envío SMTP (la cotización NO se sella).

---

## 6. Seguridad

- **Autenticación y Aislamiento Multi-tenant**: Todos los endpoints de mutación (`POST /api/cotizaciones`, `PUT /api/cotizaciones/:id`, `POST /api/cotizaciones/:id/enviar`) permanecen protegidos por el middleware JWT existente y filtran estrictamente por `empresa_id` extraído del token (`middleware.EmpresaIDKey`).
- **Autorización e Integridad Documental**: La inmutabilidad se aplica **en servidor** (`PUT /api/cotizaciones/:id` retorna `409 Conflict`) independientemente de manipulaciones en el cliente, y el `UPDATE` de sellado usa condición `WHERE id = $1 AND empresa_id = $2` con protección contra sobreescritura de `fecha_emision` si `CO01_FECHASELLADA = TRUE`.
- **Validación de Entradas**:
  - `fecha_emision` manual validada con parseo estricto (`2006-01-02` o `time.RFC3339`); rangos fuera de formato retornan `400 Bad Request`.
  - `fecha_emision_cliente` en `/enviar` acotada a ventana de ±24h respecto al reloj del servidor para impedir inyección de fechas arbitrarias en modo automático.
  - Consultas 100% parametrizadas (`$1, $2...`) en `pgx`.
- **Privacidad en Enlace Público**: `GET /api/public/cotizaciones/:token` solo expone los campos no sensibles de la cotización (`fecha_emision`, `fecha_emision_manual`, `fecha_emision_sellada`, `es_inmutable`) y la proyección allowlist de `BuildEmpresaPublica`; no expone secretos ni rutas internas.
- **Gestión de Secretos**: No se añaden nuevas variables de entorno ni credenciales; se mantiene la desencriptación contextual existente de `gmail_app_password`.

---

## 7. Plan de Implementación

### Tareas de `backend-dev`
1. **Migración y Bootstrap de Esquema**:
   - Crear `db/migrations/20261125_cotizaciones_fecha_inmutable.sql` con las 3 columnas nuevas y el backfill idempotente.
   - Registrar `"fecha_emision_manual": "CO01_FECHAMANUAL"`, `"fecha_emision_sellada": "CO01_FECHASELLADA"` y `"enviada_en": "CO01_ENVIADAEN"` en `tableColumnRenames["CO001"]` (`backend/config/db.go`).
   - Actualizar `CREATE TABLE IF NOT EXISTS "CO001"` y `postCreateStmts` en `backend/internal/repository/core_bootstrap.go` con los `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` y el backfill idempotente.
   - Actualizar `db/README.USO.md` documentando las nuevas columnas de `CO001`.
2. **Modelo y Helper de Dominio**:
   - Extender `models.Cotizacion` en `backend/internal/models/cotizacion.go` con `FechaEmisionManual bool`, `FechaEmisionSellada bool`, `EnviadaEn *time.Time` y `EsInmutable bool` (con método `ComputeInmutable()` / `EsInmutable()`).
   - Implementar un parser dedicado para aceptar `fecha_emision` en `YYYY-MM-DD` (guardado a `12:00:00Z`) o RFC3339 en payloads JSON de creación/edición sin romper el tipo `time.Time` de serialización.
3. **Repositorio (`backend/internal/repository/cotizacion_repo.go`)**:
   - Actualizar `SELECT` y `Scan` en `GetCotizaciones`, `GetCotizacionByID` y `GetCotizacionByToken` para leer las nuevas columnas y poblar `EsInmutable`.
   - Actualizar `CreateCotizacion` y `UpdateCotizacion` para persistir `fecha_emision` y `fecha_emision_manual` (sin tocar `fecha_emision_sellada` ni `enviada_en`).
   - Implementar `SellarCotizacionEnviada(ctx, id, empresaID, fechaSellada, enviadaEn)` con actualización atómica y protección contra rescritura si ya estaba sellada.
4. **Handlers (`backend/internal/handlers/cotizacion_handler.go`)**:
   - En `CrearCotizacion`: validar y normalizar `fecha_emision` cuando `fecha_emision_manual == true`.
   - En `ActualizarCotizacion`: rechazar con `409 Conflict` JSON (`code: "COTIZACION_INMUTABLE"`) si `existente.EsInmutable()`; validar `fecha_emision` si `fecha_emision_manual == true`.
   - En `EnviarCotizacion`: resolver `fechaSellada` respetando precedencia (sellada > manual > `fecha_emision_cliente` ±24h > `time.Now()`), ejecutar `Drive -> Correo -> SellarCotizacionEnviada`, y retornar respuesta JSON enriquecida.
   - Verificar `go build ./...` y `go test ./...`.

### Tareas de `frontend-dev`
1. **Utilidades y Componente de Fecha**:
   - Crear `frontend/src/lib/cotizacion-dates.ts` con helpers seguros de zona horaria (`formatCotizacionDate`, `toDateInputValue`, `calcularFechaVencimiento`, `isCotizacionInmutable`, `isFechaAutomaticaPendiente`).
   - Crear `frontend/src/components/FechaEmisionControl.tsx` siguiendo fielmente la especificación UX (`role="radiogroup"`, `Clock`/`Calendar`/`CalendarCheck`, `<input type="date">` nativo, cálculo en vivo con `aria-live="polite"`, micro-copy de regla de negocio).
2. **Creación y Clonación (`/cotizaciones/nueva`)**:
   - Envolver la página en `<Suspense>` para leer `useSearchParams().get("referencia_id")`.
   - Precargar datos desde `GET /cotizaciones/${referenciaId}` respetando la matriz de campos copiados/limpiados y renderizar el banner dismissible de referencia con enlace *"Ver original"*.
   - Integrar `FechaEmisionControl` en el formulario y enviar `fecha_emision_manual` + `fecha_emision` en `POST /api/cotizaciones`.
3. **Edición y Guardia Solo Lectura (`/cotizaciones/editar/[id]`)**:
   - Si `isCotizacionInmutable(cotData)` es verdadero, renderizar la pantalla de bloqueo solo lectura con icono `Lock`, resumen contextual y CTAs *"Usar como referencia"* y *"Volver al detalle"*.
   - Si es borrador editable, integrar `FechaEmisionControl` inicializado con `fecha_emision_manual` y `fecha_emision`, manejar respuesta `409 Conflict` con toast explicativo y recarga a vista bloqueada.
4. **Vista de Detalle (`/cotizaciones/[id]`) y Vista Pública (`/v/cotizacion/[token]`)**:
   - En `/cotizaciones/[id]`: ocultar botón "Editar" si es inmutable, agregar botón **"Usar como referencia"** (estilo secundario en `Enviada`, primario en `Facturada`/`Anulada`), renderizar banner sobrio `print:hidden` de documento sellado.
   - Sincronizar `handleEnviar()`: fijar `fechaSelladoPreview` en el DOM antes de `generatePDFBlob()` cuando es borrador automático, enviarla en `fecha_emision_cliente`, actualizar estado local con la respuesta sellada y revertir preview si ocurre error.
   - Evitar disparo duplicado de `autoupload` cuando `autosend=true` esté presente.
   - En `/cotizaciones/[id]` y `/v/cotizacion/[token]`: usar `frontend/src/lib/cotizacion-dates.ts` para mostrar fecha y vencimiento consistentes (en borrador automático sin enviar, mostrar *"Por definir al enviar"* o fecha proyectada en pantalla sin contaminar el PDF sellado).
5. **Listado (`/cotizaciones`)**:
   - Mostrar *"Al enviar"* y *"{N} días tras envío"* en borradores automáticos; icono `Lock` discreto en cotizaciones selladas.
   - Mejorar visibilidad accesible de acciones (`opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100`), ocultar "Editar" si es inmutable y agregar acción **"Usar como referencia"** (`CopyPlus`) para `Enviada`, `Facturada` y `Anulada`.
   - Verificar `npm run lint` y `npm run build`.

### Tareas de `qa-engineer`
1. **Pruebas Unitarias y de Regresión Backend (`go test ./...`)**:
   - Tests de parseo/normalización de fecha manual (`YYYY-MM-DD` -> `12:00:00Z`), validación `400` con fecha manual vacía/inválida.
   - Tests de inmutabilidad: `PUT /api/cotizaciones/:id` retorna `409 Conflict` para `Enviada` sellada, `Facturada` y `Anulada`; permite edición en `Borrador` (incluso con `google_drive_url` sin correo).
   - Tests de resolución de fecha al enviar: conserva manual si `fecha_emision_manual == true`, usa `fecha_emision_cliente` dentro de ±24h si es automática, ignora fuera de ±24h usando `time.Now()`, y no altera fecha en reenvío de cotización ya sellada.
2. **Validación Frontend y Estándares Web**:
   - Ejecutar `npm run lint` y `npm run build` en `frontend/` verificando ausencia de errores de `<Suspense>` / `useSearchParams` y tipos.
   - Verificar accesibilidad WCAG 2.1 AA, ausencia de `print:hidden` faltantes en el PDF y consistencia de `legacy-scan` (`HV-FE-001`).
3. **Documentación**:
   - Verificar actualización de `db/README.USO.md` y `README.md` si aplica.

---

## 8. Riesgos y Consecuencias

### Positivos
- `[Seguro]` Integridad auditable 100% alineada entre base de datos, PDF en Google Drive, PDF adjunto en correo y vista pública.
- `[Seguro]` Cero impacto destructivo en cotizaciones históricas y compatibilidad total con consultas existentes sobre `"CO001"`.
- `[Probable]` Reducción drástica del tiempo de creación de presupuestos recurrentes mediante "Usar como referencia" sin ensuciar el numerador documental.

### Negativos y Mitigaciones
- `[Probable]` **Reenvío de cotizaciones históricas que cambiaron de estado sin Drive**: El backfill marca como selladas todas las `Enviada`, `Facturada` y `Anulada`. *Mitigación*: si una cotización histórica `Enviada` no tenía respaldo en Drive, el botón "Guardar en Drive" y "Enviar Correo" siguen disponibles sin alterar su `fecha_emision` original.
- `[Probable]` **Desfase de reloj del equipo del usuario**: Si un cliente tiene el reloj del sistema mal configurado (> ±24h), el backend ignorará `fecha_emision_cliente` y sellará con `time.Now()`. *Mitigación*: ventana de ±24h cubre todas las zonas horarias legítimas mientras previene manipulación; el frontend muestra la fecha confirmada por el servidor inmediatamente tras el envío.
- `[Especulando]` **Envíos concurrentes (doble clic rápido en "Enviar Correo")**: *Mitigación*: el botón se deshabilita con `sending === true` en UI y el `UPDATE` de sellado en BD protege `CO01_FECHAEMISION` con condición `CO01_FECHASELLADA = FALSE`.
