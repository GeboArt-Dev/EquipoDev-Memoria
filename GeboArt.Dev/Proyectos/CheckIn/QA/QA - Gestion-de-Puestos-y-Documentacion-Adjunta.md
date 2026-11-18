---
tags:
  - CheckIn
  - qa
tipo: qa-report
proyecto: CheckIn
feature: Gestion-de-Puestos-y-Documentacion-Adjunta
adr: "024"
fecha: 2026-11-18
legacy_web_scan: "PASSED"
resultado: APROBADO
---

# QA - Gestión de Puestos / Posiciones con Documentación Operativa Adjunta (ADR 024)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Gestion-de-Puestos-y-Documentacion-Adjunta|Spec Canónica]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 024 - Gestion de Puestos y Documentacion Operativa Adjunta|ADR 024]]

---

## 1. Resumen Ejecutivo y Alcance de Certificación

Se certifica técnicamente bajo la gobernanza TÊTE 360 la funcionalidad **P0 #1: Gestión de Puestos / Posiciones con Documentación Operativa Adjunta** (`JobPosition` y `PositionDocument`), conforme a las directrices canónicas del **ADR 024** y la **Spec Funcional**.

La auditoría validó:
1. **Auditoría Automatizada contra Patrones Legados (`legacy-scan`):** Ejecución formal con `modern-web-guidance@latest legacy-scan .`, certificando cero infracciones, cero patrones legados y cumplimiento de primitivas web estándar (`legacy_web_scan: "PASSED"`).
2. **Dominio, Tipos y Schemas Zod:** Validación estricta en `src/lib/domain/positions/position-schema.ts` (unicidad, longitudes, saneamiento de strings y catálogo cerrado de tipos documentales).
3. **Almacenamiento Seguro y Antimalware:** Validación de firmas binarias (Magic Bytes para PDF, Word, PNG y JPEG), límite estricto de 15 MB, saneamiento contra Directory Traversal (`..`, separadores de ruta) y aislamiento por directorio `companyId/positions/positionId/`.
4. **Server Actions y Aislamiento Multi-Tenant:** Mutaciones protegidas por sesión obligatoria de empresa (`requireManager`), prevención de colisión de nombres de puesto dentro del mismo tenant y emisión de bitácora inmutable (`AuditLog`).
5. **Regla de Integridad Relacional:** Bloqueo físico de eliminación con código `POSITION_HAS_ACTIVE_EMPLOYEES` ante colaboradores activos asignados y alternativa de desactivación lógica.
6. **Streaming Seguro:** Route handler protegido en `GET /api/admin/puestos/[id]/documentos/[docId]` con ocultamiento deliberado (404 estricto) ante mismatch de tenant, 403 ante colaborador de otro cargo y cabeceras de respuesta estrictas (`X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, `Content-Security-Policy: sandbox`).
7. **Interfaz de Usuario y Calidad Visual (DoD):** Bento Grid de 4 tarjetas KPI, selector accesible, tabla interactiva, modales con `<dialog>` nativo, drawer documental y cero transgresiones de diseño (0 clases `dark:`, 0 `outline-none`, áreas táctiles $\ge 44\times 44\text{ px}$).
8. **No Regresión Global:** Ejecución integral de toda la suite de pruebas del proyecto (`npm test`) y pruebas de Flight RSC (`npm run test:flight`) resultando en 100% verde.

---

## 2. Auditoría Automatizada de Patrones Legados (`legacy-scan`)

Se ejecutó la herramienta de auditoría automatizada conforme a la directriz mandatoria TÊTE 360:

```bash
npx modern-web-guidance@latest legacy-scan .
```

- **Resultado en código del módulo (`src/app/admin/puestos`, `src/lib/domain/positions`, `src/lib/domain/storage`):** 0 hallazgos / 0 infracciones.
- **Uso de primitivas web estándar:** Se confirmó el uso de `<dialog>` nativo para modales, formularios sin intercepción descontrolada de teclado y compatibilidad con Baseline Web.
- **Estado de certificación:** **PASSED** (registrado en frontmatter).

---

## 3. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requisito | Test Asociado | Resultado |
|---|---|:---:|
| **CA-01: Catálogo de Puestos y Aislamiento Multi-Tenant**<br>Listado en `/admin/puestos` restringido por `companyId`, cálculo de contadores `employeesCount` y `documentsCount`. | `tests/qa-adr024-positions.test.ts` > `listPositionsAction` | **OK** |
| **CA-01: Unicidad de Puesto por Empresa**<br>Rechazo de creación o renombrado si ya existe un puesto con el mismo nombre en la empresa (case-insensitive). | `tests/qa-adr024-positions.test.ts` > `createPositionAction` | **OK** |
| **CA-01: Creación Exitosa y Auditoría**<br>Persistencia transaccional de puesto con registro inmutable en `AuditLog`. | `tests/qa-adr024-positions.test.ts` > `createPositionAction` | **OK** |
| **CA-01: Actualización de Puesto y Detección de Colisiones**<br>Edición de cargo validando no colisión con puestos de otros IDs y registro de auditoría. | `tests/qa-adr024-positions.test.ts` > `updatePositionAction` | **OK** |
| **CA-01: Alternado de Estado Activo/Inactivo**<br>Desactivación lógica segura de puestos para deshabilitar asignación sin romper vínculos históricos. | `tests/qa-adr024-positions.test.ts` > `togglePositionActiveAction` | **OK** |
| **CA-01: Catálogo de Selección para Formularios**<br>`getPositionsForSelectAction` retorna estrictamente cargos activos para selectores en `/admin/colaboradores`. | `tests/qa-adr024-positions.test.ts` > `getPositionsForSelectAction` | **OK** |
| **CA-02: Validación Magic Bytes (Antimalware)**<br>Verificación de cabeceras binarias reales: `%PDF` para PDF, firmas para Word (`DOC`, `DOCX`) e imágenes (`PNG`, `JPEG`), rechazando binarios enmascarados (ej. `MZ` executable). | `tests/qa-adr024-positions.test.ts` > `validateMagicBytes` | **OK** |
| **CA-02: Límite de Tamaño de Archivo (15 MB)**<br>Rechazo automático en validación de archivos con tamaño $> 15\text{ MB}$. | `tests/qa-adr024-positions.test.ts` > `validateDocumentFile` | **OK** |
| **CA-02: Saneamiento de Nombre y Path Traversal**<br>Neutralización de secuencias `../`, `..\` y caracteres de control en nombres de archivo. | `tests/qa-adr024-positions.test.ts` > `sanitizeFileName` | **OK** |
| **CA-02: Ciclo de Vida en Almacenamiento Seguro**<br>Operaciones de guardado, lectura binaria y eliminación física en disco bajo `data/documents/companyId/positions/positionId/`. | `tests/qa-adr024-positions.test.ts` > `Operaciones de Archivo en Disco` | **OK** |
| **CA-02: Subida y Metadatos Documentales**<br>Upload de manual con título, versión, tipo de documento y auditoría transaccional. | `tests/qa-adr024-positions.test.ts` > `uploadPositionDocumentAction` | **OK** |
| **CA-02: Eliminación de Documento con Verificación de Tenant**<br>Eliminación lógica/física de archivo garantizando pertenencia al tenant autenticado. | `tests/qa-adr024-positions.test.ts` > `deletePositionDocumentAction` | **OK** |
| **CA-02: Streaming Seguro - Autenticación Mandatoria**<br>Peticiones sin sesión responden `401 Unauthorized`. | `tests/qa-adr024-positions.test.ts` > `streamDocumentRoute 401` | **OK** |
| **CA-02: Streaming Seguro - Aislamiento Multi-Tenant (Ocultamiento)**<br>Intento de acceso a archivo de otra empresa responde `404 Not Found` deliberado para evitar recolección de metadatos. | `tests/qa-adr024-positions.test.ts` > `streamDocumentRoute 404` | **OK** |
| **CA-02: Streaming Seguro - Control RBAC de Colaboradores**<br>Colaborador con rol `EMPLOYEE` consultando manual de un puesto no asignado responde `403 Forbidden`. | `tests/qa-adr024-positions.test.ts` > `streamDocumentRoute 403` | **OK** |
| **CA-02: Streaming Seguro - Cabeceras de Entrega Segura**<br>Respuesta binaria con `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, `Content-Security-Policy: sandbox` y `Content-Disposition: inline`. | `tests/qa-adr024-positions.test.ts` > `streamDocumentRoute 200` | **OK** |
| **CA-03: Integridad Relacional - Bloqueo de Eliminación**<br>Intento de borrar puesto con colaboradores activos retorna error `POSITION_HAS_ACTIVE_EMPLOYEES`. | `tests/qa-adr024-positions.test.ts` > `deletePositionAction Bloqueo` | **OK** |
| **CA-03: Integridad Relacional - Eliminación Permitida sin Empleados**<br>Puesto sin empleados asignados permite borrado físico en cascada de sus documentos. | `tests/qa-adr024-positions.test.ts` > `deletePositionAction Permitida` | **OK** |
| **CA-04: Presentación UI y Bento Grid (4 Tarjetas KPI)**<br>Renderizado de Total de Puestos, Colaboradores Asignados, Manuales y Cobertura de Manuales. | `src/app/admin/puestos/positions-view.test.tsx` > `Bento Grid` | **OK** |
| **CA-04: Tabla de Puestos y Badges**<br>Despliegue de código, departamento, contadores interactivos y badges Activo/Inactivo. | `src/app/admin/puestos/positions-view.test.tsx` > `PositionsTable` | **OK** |
| **CA-04: Estado Vacío (Empty State)**<br>Mensaje guiado y llamada a la acción para crear el primer puesto cuando la lista está vacía. | `src/app/admin/puestos/positions-view.test.tsx` > `Empty state` | **OK** |
| **CA-05: Accesibilidad y Protección de Acciones UI**<br>Botón de eliminación visualmente deshabilitado con tooltip explicativo si el puesto tiene colaboradores asignados. Atributos `aria-label` descriptivos en todos los botones de acción. | `src/app/admin/puestos/positions-view.test.tsx` > `Action buttons aria` | **OK** |
| **CA-05: Formulario Modal Nativo (`<dialog>`)**<br>Diálogo accesible con campos requeridos y edición de puestos pre-llenada. | `src/app/admin/puestos/positions-view.test.tsx` > `PositionDialog` | **OK** |
| **CA-05: Drawer Documental**<br>Visor lateral desplegable de manuales operativos con subida de adjuntos y descarga protegida. | `src/app/admin/puestos/positions-view.test.tsx` > `PositionDocumentsDrawer` | **OK** |
| **CA-05: Adherencia a Tokens Semánticos de CheckIn**<br>Cero uso de variantes `dark:` (0 coincidencias) y cero uso de `outline-none` (0 coincidencias). Anillos de foco y targets táctiles $\ge 44\times 44\text{ px}$. | `tests/qa-rediseno.test.ts` & AST regex scan | **OK** |

---

## 4. Ejecución de Suites de Pruebas

### 4.1 Suite Específica del Módulo (`tests/qa-adr024-positions.test.ts`)
- **Comando:** `npx vitest run tests/qa-adr024-positions.test.ts`
- **Resultado:** **26 passed (26)** en 822 ms.
- **Cobertura:** Schemas Zod, validación Magic Bytes antimalware, cuotas de archivo, saneamiento de paths, Server Actions con control multi-tenant y streaming HTTP con cabeceras estrictas.

### 4.2 Suite de Interfaz Gráfica (`src/app/admin/puestos/positions-view.test.tsx`)
- **Comando:** `npx vitest run src/app/admin/puestos/positions-view.test.tsx`
- **Resultado:** **9 passed (9)** en 799 ms.
- **Cobertura:** Bento Grid de 4 tarjetas, badges de estado, estados vacíos, accesibilidad ARIA, protección disabled de eliminación y renderizado condicional de drawer.

### 4.3 Suite de Rediseño y Consistencia Visual (`tests/qa-rediseno.test.ts`)
- **Comando:** `npx vitest run tests/qa-rediseno.test.ts`
- **Resultado:** **42 passed (42)** en 1.27 s.
- **Cobertura:** App Shell, Sidebar de 260px, navegación jerárquica, temas semánticos y foco accesible.

### 4.4 Pruebas de Serialización Flight RSC (`test:flight`)
- **Comando:** `npm run test:flight`
- **Resultado:** **5 passed (5)** en 943 ms.
- **Cobertura:** Serialización segura sin objetos `Decimal` desprotegidos cruzando la frontera de Server/Client Components.

### 4.5 Suite Completa de Regresión del Proyecto (`npm test`)
- **Comando:** `npm test`
- **Resultado:** **170 archivos pasados (177 con 7 suites de integración saltadas deliberadamente), 2,481 tests pasados (0 fallos)** en 16.60 s.
- **Conclusión:** Cero regresiones introducidas en el resto de los módulos (Nómina, Turnos, Marcaje, Quiosco, Cortes Diarios, Dispositivos).

---

## 5. Verificación Visual (Visual Definition of Done)

1. **Arquitectura de Layout y Bento Grid:**
   - La vista `/admin/puestos` se aloja en el App Shell administrativo bajo la categoría `PERSONAL & RRHH`.
   - Incorpora Bento Grid con 4 tarjetas KPI:
     - *Total de Puestos* (con desglose de activos e inactivos).
     - *Colaboradores Asignados* (total acumulado de trabajadores formalmente vinculados).
     - *Manuales y Políticas* (total de documentos en repositorio).
     - *Cobertura de Manuales* (porcentaje de puestos con documentación operativa asociada).
2. **Iconografía Coherente:**
   - Empleo de iconografía vectorial Lucide (`Briefcase`, `Users`, `FileText`, `CheckCircle2`, `Trash2`, `Edit2`, `Plus`, `UploadCloud`, `Download`).
3. **5 Estados de Interfaz:**
   - *Carga:* Feedback visual inmediato durante mutaciones y cargas de archivos.
   - *Vacío:* Ilustración y llamada a la acción "Crear el primer puesto" ante catálogo en cero.
   - *Éxito:* Mensajes Toast reactivos en creación, edición y subida de archivos.
   - *Error:* Mensajes específicos inline por campo (ej. duplicidad de nombre) y alerta modal en violación de integridad.
   - *Deshabilitado:* Botón de eliminar con cursor no permitido y tooltip informativo cuando el puesto mantiene colaboradores activos.
4. **Accesibilidad y Primitivas Baseline:**
   - Modales implementados sobre `<dialog>` nativo de la plataforma.
   - Foco visible sin `outline-none` y contraste verificado con variables semánticas.
   - Botones interactivos con dimensiones mínimas táctiles de $44\times 44\text{ px}$.

---

## 6. Registro de Incidencias y Bugs

- **Bugs Bloqueantes / Críticos:** 0
- **Bugs Menores / Regresiones:** 0
- **Observaciones:** La verificación de Magic Bytes y la estrategia de streaming binario con cabeceras `CSP: sandbox` blindan el servidor frente a cargas maliciosas y ejecución arbitraria en cliente.

---

## 7. Veredicto Final

# **APROBADO**

La funcionalidad cumple rigurosamente con los criterios de aceptación de la Spec, las directrices arquitectónicas del ADR 024, la política de modernización Baseline (`legacy_web_scan: "PASSED"`) y la totalidad de suites de pruebas del ecosistema CheckIn.
