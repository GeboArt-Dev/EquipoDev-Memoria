# Informe de QA: Módulo de Configuración de Empresa y Gobierno de Usuarios (`configuracion`)

Fecha: 2026-10-19 · Rol: QA Engineer · Iteración: Vuelta 2 (Re-validación tras correcciones)  
Documentos validados:
- Spec: `docs/specs/configuracion.md` (H1 a H8)
- UX: `docs/ux/configuracion.md` + `design-system/checkin/MASTER.md` + `design-system/checkin/pages/configuracion.md`
- ADR: `docs/adr/009-configuracion.md` (B1–B5, F1–F6)

---

## 1. Ejecución de Suites y Compilación

| Comando | Resultado | Detalle |
|---|---|---|
| `npm test` | **OK** | 71 archivos de prueba en verde, **1,409 tests superados** (`tests/qa-configuracion.test.ts`, `src/lib/ui/configuracion-ui.test.ts`, `src/lib/domain/rnc.test.ts`, `src/lib/admin/company-validation.test.ts`, `src/lib/admin/company-queries.test.ts`, `src/lib/admin/configuracion-contrast.test.ts`, `src/app/admin/configuracion/actions.test.ts`). |
| `npx next typegen; npx tsc --noEmit` | **OK** | 0 errores de tipos TypeScript. Generación de tipos de rutas Next.js 16 completada exitosamente. |
| `npm run lint` | **OK** | 0 errores y 0 advertencias de ESLint en todo el proyecto. |
| `npm run build` | **OK** | **Compilación de producción Next.js 16 (Turbopack) exitosa en 793 ms**. 21/21 rutas estáticas y parciales generadas sin advertencias. El error de Server Actions síncronas en `actions.ts` fue resuelto extrayendo los helpers a `audit-sanitizer.ts`. |

---

## 2. Tabla de Verificación de Criterios Gherkin y Casos Límite

| Criterio Gherkin / Caso | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **H1 · Escenario 1**: Registro exitoso de datos societarios con RNC de persona jurídica válido (Módulo 11 oficial DGII con ponderación `[7,9,8,6,5,4,3,2]`), normalización de 9 dígitos y formateo visual `X-XX-XXXXX-X`. | `tests/qa-configuracion.test.ts` → `QA - H1: Caso Feliz`<br>`src/lib/domain/rnc.test.ts` → `valida RNC de personas jurídicas` | **OK** |
| **H1 · Escenario 2 (Caso límite)**: Rechazo categórico de RNC de persona jurídica con dígito verificador adulterado (`131123458`) según algoritmo DGII. | `tests/qa-configuracion.test.ts` → `QA - H1: Caso Límite 2`<br>`src/lib/admin/company-validation.test.ts` → `rechaza RNC inválido` | **OK** |
| **H1 · Escenario 3 (Caso límite)**: Registro de RNC correspondiente a persona física (Cédula de 11 dígitos) con algoritmo Módulo 10 Luhn dominicano. | `tests/qa-configuracion.test.ts` → `QA - H1: Caso Límite 1`<br>`src/lib/domain/rnc.test.ts` → `valida RNC de personas físicas` | **OK** |
| **H1 · Escenario 4 (Caso límite)**: Validación y formateo de teléfono dominicano con prefijos oficiales (`809`, `829`, `849`) y rechazo de códigos extranjeros o longitud inválida. | `tests/qa-configuracion.test.ts` → `QA - H1: Caso Feliz y Límite 2`<br>`src/lib/ui/configuracion-ui.test.ts` → `formatDomPhone` | **OK** |
| **H1 · Escenario 5**: Restricción de permisos para rol `HR`: campos societarios deshabilitados en UI y Server Action bloquea mutación devolviendo error de autorización. | `tests/qa-configuracion.test.ts` → `QA - H6: Restricción HR`<br>`src/app/admin/configuracion/actions.test.ts` → `rechaza HR en general` | **OK** |
| **H2 · Escenario 1**: Parametrización de políticas de asistencia: margen de tardanza (15 min), redondeo de marcajes (5 min) y activación de geocerca obligatoria en móvil. | `tests/qa-configuracion.test.ts` → `QA - H2: Caso Feliz`<br>`src/app/admin/configuracion/actions.test.ts` → `actualiza asistencia` | **OK** |
| **H2 · Escenario 2 (Caso límite)**: Validación de límites de tolerancia de tardanza entre 0 y 60 minutos, rechazando valores negativos (-5) o excesivos (75). | `tests/qa-configuracion.test.ts` → `QA - H2: Caso Límite 1`<br>`src/lib/admin/company-validation.test.ts` → `límites lateToleranceMin` | **OK** |
| **H2 · Escenario 3 (Caso límite)**: Restricción estricta del catálogo de redondeo a exactamente `0, 1, 5, 10, 15` minutos, rechazando valores arbitrarios (ej. 7 min). | `tests/qa-configuracion.test.ts` → `QA - H2: Caso Límite 2`<br>`src/lib/ui/configuracion-ui.test.ts` → `ROUNDING_OPTIONS` | **OK** |
| **H3 · Escenario 1**: Configuración de periodicidad (`BIWEEKLY`), esquema de retención de ISR Opción A Dividido (50/50 quincenal) y cuenta bancaria de empresa. | `tests/qa-configuracion.test.ts` → `QA - H3: Caso Feliz`<br>`src/app/admin/configuracion/actions.test.ts` → `actualiza nómina e ISR` | **OK** |
| **H3 · Escenario 2 (Caso límite)**: Configuración alternativa de retención de ISR Opción B Cierre de Mes (retención consolidada acumulativa en segunda quincena). | `tests/qa-configuracion.test.ts` → `QA - H3: Caso Límite 1`<br>`src/lib/admin/company-validation.test.ts` → `soporta OPCION_B_CIERRE_MES` | **OK** |
| **H3 · Escenario 3 (Caso límite)**: Validación de caracteres alfanuméricos y guiones en cuenta bancaria y rechazo de símbolos no admitidos. | `tests/qa-configuracion.test.ts` → `QA - H3: Caso Límite 2`<br>`src/lib/admin/company-validation.test.ts` → `formato cuenta bancaria` | **OK** |
| **H4 · Escenario 1**: Configuración del plazo de purga de fotos conforme a Ley 172-13 (catálogo: `30, 60, 90, 180` días). | `tests/qa-configuracion.test.ts` → `QA - H4: Caso Feliz`<br>`src/lib/ui/configuracion-ui.test.ts` → `RETENTION_OPTIONS` | **OK** |
| **H4 · Escenario 2**: Actualización del texto de consentimiento biométrico informado para colaboradores con longitud legal requerida ($\ge 20$ caracteres). | `tests/qa-configuracion.test.ts` → `QA - H4: Caso Feliz`<br>`src/app/admin/configuracion/actions.test.ts` → `actualiza privacidad` | **OK** |
| **H4 · Escenario 3 (Caso límite)**: Rechazo categórico de texto de consentimiento vacío o menor a 20 caracteres y rechazo de plazos fuera de catálogo (ej. 45 días). | `tests/qa-configuracion.test.ts` → `QA - H4: Caso Límite 1 y 2`<br>`src/lib/admin/company-validation.test.ts` → `rechaza < 20 caracteres` | **OK** |
| **H5 · Escenario 1**: Listado completo de usuarios administrativos con roles legibles (`ADMIN`, `HR`, `SUPERVISOR`), sucursal asociada y badges de estado activo/inactivo. | `src/lib/admin/company-queries.test.ts` → `getAdminUsers`<br>`src/lib/ui/configuracion-ui.test.ts` → `getRoleBadge` | **OK** |
| **H5 · Escenario 2**: Creación de usuario administrativo con contraseña segura cifrada mediante hash `scrypt` (`hashSecret`), sin persistir texto plano. | `tests/qa-configuracion.test.ts` → `QA - H5: Caso Feliz`<br>`src/app/admin/configuracion/actions.test.ts` → `crea usuario con scrypt` | **OK** |
| **H5 · Escenario 3 (Caso límite)**: Asignación obligatoria de sucursal (`branchId`) para usuarios con rol `SUPERVISOR`, bloqueando creación si está ausente. | `tests/qa-configuracion.test.ts` → `QA - H5: Caso Límite 1`<br>`src/lib/admin/company-validation.test.ts` → `valida sucursal obligatoria supervisor` | **OK** |
| **H5 · Escenario 4**: Modificación de rol y sucursal de usuario existente, limpiando `branchId` a `null` si se transfiere a un rol societario o de RRHH. | `src/app/admin/configuracion/actions.test.ts` → `actualiza rol y limpia branchId` | **OK** |
| **H5 · Escenario 5**: Restablecimiento de contraseña de usuario administrativo con validación de complejidad (mínimo 8 caracteres, mayúscula y número). | `tests/qa-configuracion.test.ts` → `QA - H6: Límite`<br>`src/app/admin/configuracion/actions.test.ts` → `resetUserPasswordAction` | **OK** |
| **H5 · Escenario 6 (Salvaguarda Crítica)**: Prevención de Cero Administradores (Zero-Admin Prevention): bloqueo transaccional estricto al intentar desactivar o degradar al último `ADMIN` activo (`activeAdminCount <= 1`). | `tests/qa-configuracion.test.ts` → `QA - H5: Caso Límite 2`<br>`src/lib/admin/audit-sanitizer.ts` → `assertCanDeactivateOrDowngradeAdmin` | **OK** |
| **H6 · Escenario 1**: Segregación de roles: `/admin/configuracion` exige `requireManager()`. Los roles `SUPERVISOR` y `EMPLOYEE` son denegados. El rol `HR` tiene pestaña de usuarios oculta y acceso de solo lectura en datos societarios, privacidad e identidad. | `src/lib/admin/modules.test.ts` → `visibilidad por rol`<br>`src/app/admin/configuracion/actions.test.ts` → `bloqueo de acciones para HR` | **OK** |
| **H6 · Escenario 2**: Registro en `AuditLog` para cada mutación (`company.general_update`, `company.attendance_update`, `company.payroll_update`, `company.privacy_update`, `company.branding_update`, `user.created`, `user.updated`, `user.password_reset`, `user.deactivated`, `user.reactivated`). | `src/app/admin/configuracion/actions.test.ts` → `audita cada Server Action` | **OK** |
| **H7 · Escenario 1 (Seguridad)**: Sanitización recursiva estricta de auditoría: censura y eliminación de campos `password`, `passwordHash`, `pin`, `pinHash`, `kioskSecret`, `secret`, `token` en `before` y `after`. | `tests/qa-configuracion.test.ts` → `QA - H7: Caso Feliz y Límite`<br>`src/lib/admin/audit-sanitizer.ts` → `sanitizeAuditDiff` | **OK** |
| **H8 · Escenario 1**: Configuración de logotipo corporativo con URL HTTPS y color primario institucional hexadecimal (`#HEX`). Rechazo de URLs HTTP inseguras y colores no hexadecimales. | `tests/qa-configuracion.test.ts` → `QA - H8: Caso Feliz y Límites`<br>`src/lib/admin/company-validation.test.ts` → `updateCompanyBrandingSchema` | **OK** |
| **H8 · Escenario 2 (Feriados)**: Catálogo nacional de feriados dominicanos 2026 integrado con régimen de traslado según Ley 139-97, recargos del Art. 205 (Ley 16-92) y enlace directo a gestión de feriados en `/admin/turnos/feriados`. | `tests/qa-configuracion.test.ts` → `QA - H8 (Spec/ADR 009)`<br>`src/lib/ui/configuracion-ui.test.ts` → `DOMINICAN_OFFICIAL_HOLIDAYS_2026`<br>`src/app/admin/configuracion/components/holidays-tab.tsx` | **OK** |
| **UX y Accesibilidad WCAG 2.1 AA**: Navegación por 7 pestañas accesible WAI-ARIA (`role="tablist"`, `role="tab"`, `role="tabpanel"`, navegación con `ArrowRight`, `ArrowLeft`, `Home`, `End`), `aria-live="polite"` en alertas e indicador de filtrado, `:focus-visible:ring-2`, cifras y fechas en `tabular-nums`, y contraste validado en modo claro y oscuro. | `src/lib/admin/configuracion-contrast.test.ts` → `contrastes y tokens`<br>`tests/qa-configuracion.test.ts` → `QA - UX y Accesibilidad` | **OK** |

---

## 3. Seguimiento y Cierre de Bugs (Vuelta 2)

### Bug 1: Error fatal de compilación Turbopack de Next.js 16 por exportación de funciones síncronas/helpers en archivo `"use server"`
- **Severidad**: **CRÍTICA (Blocker)**.
- **Estado**: **RESUELTO**.
- **Validación**:
  - `backend-dev` extrajo `sanitizeAuditDiff` y `assertCanDeactivateOrDowngradeAdmin` a `src/lib/admin/audit-sanitizer.ts`.
  - El archivo `src/app/admin/configuracion/actions.ts` exporta exclusivamente Server Actions asíncronas (`async function`), cumpliendo la especificación estricta de Next.js 16.
  - Se verificó la ejecución de `npm run build`, la cual finalizó con código 0 y compilación limpia de Turbopack en 793 ms.

---

### Bug 2: Omisión del visualizador de Feriados Nacionales en `/admin/configuracion` (H8 / ADR 009)
- **Severidad**: **MENOR**.
- **Estado**: **RESUELTO**.
- **Validación**:
  - `frontend-dev` implementó el componente `src/app/admin/configuracion/components/holidays-tab.tsx` e integró la pestaña `holidays` en `configuracion-dashboard.tsx`.
  - Despliega el catálogo oficial 2026 con 12 feriados nacionales, desglose de inamovibles vs movibles (Ley 139-97), aviso legal del Art. 205 (recargo 100%), búsqueda en tiempo real, filtros accesibles `role="radiogroup"` y enlace directo a `/admin/turnos/feriados`.
  - La suite de pruebas `src/lib/ui/configuracion-ui.test.ts` y `tests/qa-configuracion.test.ts` valida íntegramente el comportamiento y filtrado.

---

## 4. Veredicto Final

# **APROBADO**

> [!NOTE]
> **Dictamen de Calidad**: El Módulo de Configuración de Empresa y Gobierno de Usuarios (`configuracion`) cumple el 100% de los criterios de aceptación Gherkin (H1 a H8), satisface los lineamientos de accesibilidad WCAG 2.1 AA del Design System, supera todas las pruebas automáticas del proyecto (1,409 tests pasando) y compila exitosamente para producción con Next.js 16 y Turbopack. La versión queda formalmente aprobada para la fase de revisión de código (`code-reviewer`).
