# CheckIn (checkin.com.do)

Plataforma web (PWA) de control de asistencia, turnos y pre-nómina para pymes dominicanas. Marcaje con el celular (selfie + geocerca + QR dinámico de kiosco), sin hardware especial.

Decisiones de producto: `requisitos/decisiones.md` en el folder del proyecto.

## Stack
Next.js 16 (App Router) · TypeScript · PostgreSQL + Prisma 6 · Tailwind 4 · Vitest.

## Inicio rápido
```bash
docker compose up -d        # Postgres local (o uno propio en localhost:5432)
cp .env.example .env        # ya apunta a ese Postgres; completar SESSION_SECRET (openssl rand -hex 32)
npm install
npm run db:migrate          # crea tablas
npm run db:seed             # datos demo
npm run dev                 # http://localhost:3000
npm test                    # pruebas del dominio
```

Todo se prueba en local antes de subir a la nube. Los PR ya no despliegan solos a Netlify: el preview de staging se lanza a mano desde Actions > Deploy > Run workflow. Producción solo se publica al fusionar en `main`.

## Estructura
| Ruta | Contenido |
|---|---|
| `prisma/schema.prisma` | Modelo multi-tenant: Company, Branch, User, Employee, ShiftTemplate, ShiftAssignment, Punch, Holiday, Request, AuditLog |
| `src/lib/domain/geofence.ts` | Distancia Haversine y validación de geocerca |
| `src/lib/domain/kiosk-qr.ts` | QR dinámico HMAC por ventana de 30 s |
| `src/lib/domain/hours.ts` | Intervalos trabajados, nocturnas, tramos de horas extra, tardanzas, redondeo |
| `src/lib/domain/payroll.ts` | TSS (AFP/SFS/SRL/INFOTEP), ISR, volante mensual, regalía pascual, vacaciones |
| `src/lib/auth/` | Hash scrypt, token JWT (jose) y sesión en cookie httpOnly; `requireRole()` |
| `src/proxy.ts` | Redirección optimista a `/login` en `/admin` y `/marcar` |
| `src/lib/punch/evaluate.ts` | Reglas antifraude: geocerca, QR, rostro, desfase de reloj, offline |
| `src/lib/punch/review*.ts`, `run-review.ts`, `period-lock.ts` | Revisión de pendientes: reglas puras de alcance y decisión, orquestación con "gana el primero", consultas y gancho de cierre de pre-nómina |
| `src/app/api/punches` | `POST` de marcaje (idempotente por `clientId`) |
| `src/app/marcar` | Pantalla del empleado con GPS y cola offline; `my-shifts.tsx`: tarjeta "Tu turno de hoy" y lista plegada de dos semanas (solo lectura, aislada del marcaje) |
| `src/app/admin` | Panel modular: shell (`shell/`: menú lateral, barra superior, barra inferior móvil), Dashboard (`page.tsx` + `dashboard/`), Asistencia (`/admin/asistencia`: vistas Todos (24 h), Pendientes y Revisados (7 días); aprobar, rechazar con motivo, aprobar varios y cambiar decisión; detalle con historial; supervisor limitado a su sucursal; componentes: `review-list`, `row-actions`, `reject-form`, `punch-detail`, `bulk-confirm`, `view-tabs`, `pagination`, `announcer`; `src/components/ui/dialog.tsx`; presentación pura en `src/lib/ui/review-presentation.ts`, `review-selection.ts`, `date-format.ts`), Sucursales y Empleados (solo ADMIN/HR); Turnos (ver abajo); Nómina, Reportes y Configuración en "Próximamente" (`coming-soon.tsx`). El Dashboard suma los KPI "Tardanzas hoy" y "Ausencias hoy" y Asistencia la columna "Turno" |
| `src/components/ui/` | Componentes de presentación del sistema de diseño (Button, Card, Badge, Field, Alert, DataTable...) |
| `src/lib/ui/` | Mapeos de presentación (estados, etiquetas), cálculo de contraste y, para Turnos, `shift-presentation.ts` (texto, tono e ícono únicos de los estados de turno) y `shift-text.ts` (rangos de semana, nombre accesible de celda, anuncios, resúmenes masivos); `formatTime` da "07:00 a. m." |
| `src/lib/admin/` | Catálogo de módulos por rol (`modules.ts`), métricas puras del Dashboard (`dashboard.ts`) y su serie agregada en SQL (`dashboard-queries.ts`), validación de formularios (cédula, PIN, geocerca) y bitácora de auditoría |
| `src/lib/domain/shift-draft.ts`, `shift-exit.ts`, `worked-time.ts` | Turnos fase 2 (ADR 005): diferencias borrador/publicado por (empleado, día), alcance por rol, huella y decisiones de publicar/descartar; salida asociada y salida anticipada (21 casos en `early-exit.cases.ts`); horas trabajadas con redondeo por turno (20 casos en `worked-time.cases.ts`) |
| `src/lib/domain/rd-time.ts`, `shifts.ts`, `shift-plan.ts` | Turnos (ADR 003): fechas locales RD (UTC-4 fijo), horario real del turno, solape, asociación de entradas, estado de asistencia (50 casos en `shift-status.cases.ts`), planificadores de copiar semana y aplicar plantilla |
| `src/lib/shifts/` | Alcance de Turnos leído de la base (`scope.ts`), permisos por rol, decisiones puras de las acciones, vista de la semana (`week-view.ts`), cargadores (`queries.ts`; leen lo publicado, `PublishedShift`), borrador/publicado en la base (`publication.ts`), feriados (`holidays.ts`), KPIs y etiquetas (entradas y salidas), propagación de plantillas |
| `src/app/admin/turnos/` | Acciones de turnos (`actions.ts`: asignar, cambiar, quitar, mover/copiar, copiar semana, aplicar plantilla, guardar horario contractual, restablecer a contrato, ajustes de tolerancia y redondeo) y de plantillas (`plantillas/actions.ts`); publicar y descartar (`publication-actions.ts`), feriados (`feriados/`: `actions.ts`, página `/admin/turnos/feriados`, `holiday-manager.tsx` y diálogos D8/D9 en `holiday-dialogs.tsx`); calendario `page.tsx` + `board.tsx` (orquesta), `week-bar.tsx` (B1: borrador, Publicar (N), Descartar, avisos de resultado y de otras semanas), `week-grid.tsx` (≥1024 px: ARIA grid con foco itinerante, arrastre nativo y modo destino por teclado), `day-view.tsx` (<1024 px), `cell-menu.tsx` (M1: borrador/publicado, salida, horas trabajadas y restablecer a turno contractual), `dialogs/` (D1-D5, D6 publicar, D7 descartar, D4 con redondeo segmentado), `toolbar.tsx`; marcas "Sin publicar", "Antes: …", "Excepción", salida anticipada y feriado en `shift-chip.tsx`, `week-grid.tsx` y `day-view.tsx`; lógica pura en `grid-logic.ts` (`cellPresentation`, `weekBarState`) y `url.ts`; `plantillas/` con página, formulario con vista previa, lista y gestor |
| `src/lib/domain/payroll-engine.ts` | Motor puro laboral dominicano (factor 23.83, 190.64 h, extras 35%/100%, nocturnidad 15%, feriado Art. 205, tardanza solo informativa sin descuento, TSS con topes CNSS, ISR Opción A/B) |
| `src/lib/domain/bank-export.ts` | Dispersión bancaria para Banreservas (P1), Banco BHD (P2), Banco Popular Dominicano (P3) y resumen TSS / SUIR |
| `src/lib/domain/reports-engine.ts` | Motor puro analítico: agregación de asistencia, horas y recargos Ley 16-92, costos patronales TSS, sanitización Ley 172-13 y exportador RFC 4180 / BOM UTF-8 |
| `src/lib/reports/` | Consultas analíticas (`report-queries.ts`) y validación Zod (`report-validation.ts`) con límite de 366 días |
| `src/app/admin/reportes/` | Centro de reportes (`page.tsx`), dashboard cliente (`reports-dashboard.tsx`), vistas temáticas (`components/`), diálogo D1 de auditoría e impresión formal |
| `src/lib/payroll/` | Consultas de lectura (`payroll-queries.ts`) y esquemas Zod (`payroll-validation.ts`) |
| `src/app/admin/nomina/` | Dashboard (`page.tsx`), pre-nómina detallada (`[id]/page.tsx`), volante administrativo (`[id]/volante/[empId]`), acciones de servidor (`actions.ts`) y diálogos D1-D5 (crear periodo, novedades, cierre con advisory lock, exportación bancaria Banreservas/BHD/Popular/TSS y reapertura) |
| `src/app/empleado/volantes/` | Portal móvil del colaborador (`page.tsx`) y comprobante oficial (`[id]/page.tsx`) con validación estricta de identidad |
| `src/components/payroll/` | Componente reutilizable `payslip-document.tsx` con reglas `@media print` en papel Carta/A4 |
| `src/lib/domain/contract-schedule.ts` | Turnos por contrato y horario base (ADR 007): proyección pura en memoria (`resolveEffectiveShift`, `mergeContractShifts`) y precedencia estricta de excepciones manuales y días libres forzados (`isFreeDay`) sobre el contrato |
| `src/lib/domain/rnc.ts` | Validación oficial pura de RNC dominicano (Módulo 11 para 9 dígitos y Módulo 10 para 11 dígitos) y máscara de formato |
| `src/lib/admin/company-queries.ts`, `company-validation.ts` | Consultas aisladas por tenant y esquemas de validación Zod para datos societarios, asistencia, nómina, privacidad y usuarios |
| `src/app/admin/configuracion/` | Dashboard modular de configuración (`page.tsx`, `configuracion-dashboard.tsx`), pestañas de datos generales, asistencia, nómina, privacidad, usuarios, marca y feriados (`holidays-tab.tsx`), y diálogos D1-D3 con salvaguarda Zero-Admin |
| `src/lib/domain/rd-rules.ts` | Parámetros legales versionados (Ley 16-92, Ley 87-01, escala ISR) |
| `src/lib/domain/biometrics/` | Dominio desacoplado de biometría facial: comparación 1:1, cifrado AES-256-GCM y análisis de luminancia |
| `src/lib/domain/storage/` | Integración multi-tenant con Supabase Storage para selfies y fotos de referencia con URLs firmadas |

### 📦 Nuevas Capacidades y Cambios (marcaje-con-selfie-y-validacion-facial)
El Marcaje con Selfie y Validación Facial Antisuplantación (ADR 011) erradica el buddy punching exigiendo captura fotográfica frontal comprimida en cliente (WebP $\le 300\text{ KB}$) con retroalimentación reactiva de luminancia y consentimiento previo mandatorio bajo la Ley 172-13. El motor antifraude clasifica automáticamente marcajes con score $\ge 80\%$ como aprobados y desvía coincidencias inferiores a revisión humana en `/admin/asistencia` con comparativa visual lado a lado y signed URLs efímeras de 15 minutos.

### 📦 Nuevas Capacidades y Cambios (configuracion)
El Módulo de Configuración de Empresa y Gobierno de Usuarios (/admin/configuracion, ADR 009) dota a los administradores de un centro de parametrización integral con navegación segmentada por pestañas WAI-ARIA para perfil societario (RNC validado por Módulo 11/10 DGII), tolerancias de asistencia, pre-nómina e ISR DGII, políticas de privacidad y retención biométrica (Ley 172-13), identidad visual y catálogo de feriados dominicanos. La pestaña Feriados despliega el calendario oficial dominicano con traslados de la Ley 139-97, recargos del Art. 205 de Ley 16-92 y acceso directo al gestor de feriados de empresa en `/admin/turnos/feriados`. La administración de usuarios incorpora creación segura con scrypt, asignación obligatoria de sucursal para supervisores y salvaguarda transaccional crítica contra Cero Administradores (Zero-Admin Prevention).

### 📦 Nuevas Capacidades y Cambios (reportes)
El Centro de Reportes y Analítica (/admin/reportes, ADR 008) centraliza la fiscalización histórica de asistencia, recargos Ley 16-92, costos patronales TSS y bitácora de auditoría inmutable con presets rápidos y filtros en cascada. La interfaz adopta un diseño mobile-first con tarjetas apiladas en móvil (<640px) y tablas densas en escritorio, comparativa de sucursales con role="progressbar", modal D1 sanitizado (Ley 172-13) y exportación a CSV protegido contra Formula Injection e impresión formal membretada.

### 📦 Nuevas Capacidades y Cambios (turnos-recurrencia)
La Asignación de Turnos por Contrato y Horario Base (ADR 007) vincula una plantilla de turno al perfil contractual del colaborador con vigencia indefinida o fecha de término configurable, proyectando automáticamente su horario en cualquier semana futura del calendario, en `/marcar`, en KPIs del Dashboard y en Asistencia sin generar filas redundantes en la base de datos. Soporta excepciones operativas puntuales por celda (cambio de turno o día libre forzado con `isFreeDay`) que prevalecen sobre el horario base, permite restablecer una celda al turno contractual con un clic y expone la vigencia en `/admin/empleados`.

### 📦 Nuevas Capacidades y Cambios (nomina)
El Módulo de Pre-nómina Comercial Dominicana automatiza la liquidación periódica (Semanal, Quincenal, Mensual) integrando horas aprobadas, recargos de ley (35%, 100% y 15% nocturno), feriados trabajados y deducciones legales (sin descuentos por tardanza ni falta: solo se paga el tiempo trabajado). Incorpora retenciones exactas de TSS (con topes CNSS) e ISR (Opción A y B), sellado inmutable del periodo mediante PostgreSQL advisory lock, generación de volantes imprimibles por colaborador y exportación de archivos planos de dispersión para Banreservas, Banco BHD y Banco Popular.

### 📦 Cambios 0.3.0 (hito backend de la Etapa 3A, ADR 020; sin UI todavía)
- **Modelo (migraciones aditivas M1 a M3, no aplicadas a `checkin` ni `checkin_staging`):** `ServicePeriod`, `EmploymentContract`, `BaseScheduleSegment`, `TerminationNovedad` (catálogo cerrado, datos de salud cifrados AES-256-GCM), `TerminationBatch`, `TerminationRemovedShift`; `Branch.active`, `Device.suspendedAt`, concesión HR en `User`; sin solapes (EXCLUDE), sin reapertura (trigger) y auditoría inmutable. Se retira el legado `LATE_DEDUCTION`, `lateDeduction`, `lateMinutes` y `lateDeductionTotal`.
- **Nómina:** inclusión por periodo de servicio, `partialPeriod` persistido, prorrateo con factores 23.83 / 11.91 / 5.5 (`PRORATION_RULES_VERSION`, snapshot en `PayrollItem`, flag `CHECKIN_FLAG_PAYROLL_PRORATION`), avisos de marcajes faltantes y confirmación al cerrar con HOURLY. Las horas pagables se redondean hacia arriba a la centésima (M-1 del CR 0.2.5).
- **Flags de servidor:** `CHECKIN_FLAG_NOVEDADES` y `CHECKIN_FLAG_PAYROLL_PRORATION` (apagados en producción por defecto). Variable `NOVEDAD_ENCRYPTION_KEY` (sin valor en el repositorio).
- **Pendiente de la 3A:** ver nota `Implementacion/Dev - etapa-3a-backend`.

### 📦 Cambios 0.2.5: devfix ajuste de feriados, DAILY con exceso semanal y redondeo a favor del colaborador
- **Se revierte I-5 (decisión del dueño 2026-11-12, dictamen de apoyo):** las horas de feriado vuelven a la tarifa plana del Art. 205 (2.00 diurno, 2.30 nocturno = 2.00 × 1.15): no cuentan para el tope semanal ni la escala de 68 h y su exceso sobre la jornada no acumula el 35 % del Art. 203. Las horas de feriado que exceden la jornada del día de inicio siguen cobrando base + recargo completo (H5-1; paridad DAILY, HOURLY y asalariados). Se mantiene I-4 (feriado remunerado proporcional). Se eliminan `holidayExtra`, `holidayExtraNight` y `extraNightHours`; vuelve `PeriodHours.holidayExcess`. Sin SURCHARGE_CALCULATION_MODE (ya no aplica). Ej. (VHN 100): lun feriado 08:00-20:00 pasa de 2 540 a 2 400 (DAILY y HOURLY); MONTHLY 23 830 (VHN 125) de 26 005 a 25 830; lun feriado 14:00 a mar 06:00 de 3 102 a 3 021.50; feriado lun 8 h + mar-sáb 40 h, DAILY 800, de 6 140 a 5 600.
- **I-7, DAILY con exceso semanal:** el jornal ya paga la base de las horas extra por tope semanal que caen dentro de la jornada diaria; ahora solo cobran el recargo (0.35 hasta la hora 68, 1.00 por encima) y no 1.35 o 2.00 completos. Las horas extra por exceso diario (más allá de la jornada) siguen cobrando 1.35 o 2.00. `PeriodHours.overtimeCovered`, `calculateOvertimePay(..., coveredHours)`, `EmployeePayrollInput.overtimeCoveredHours` y `fixedOvertimeAmounts` (`saveAdjustmentAction` conserva los importes extra ya calculados). Solo DAILY: los asalariados y HOURLY no cambian. Ej. (VHN 100, DAILY 800): lun-vie 8 h + sáb 8 h pasa de 5 340 a 4 940 (= HOURLY 4 940); lun-sáb 12 h, de 8 840 a 8 440 (= HOURLY 8 440); lun-vie 8 h + sáb 6 h, de 5 070 a 4 870 (HOURLY 4 670; la diferencia de 200 es el jornal íntegro del sábado, Art. 193). Lectura adoptada del dictamen ("2 h extra a VHN 100 = 270 sobre un jornal de 800"): 270 = 2 × 135 es el pago completo de horas que NO están en el jornal (exceso diario, p. ej. 10 h el lunes: 800 + 270 = 1 070, sin cambio); las horas que sí están en el jornal solo cobran el recargo (2 h cubiertas: 70, no 270).
- **Redondeo a favor del colaborador (I-NP-7, Arts. 192, 201 y 203 CT):** se elimina `roundTo` (al minuto más cercano; salida 17:02 con 5 min pasaba a 17:00). Ahora la entrada y el fin de descanso bajan y la salida y el inicio de descanso suben al múltiplo configurado (`roundDown`, `roundUp` en `hours.ts`), sin contar dos veces el tiempo de un tramo con el siguiente. Aplica a nómina, reportes y horas trabajadas de turnos (`workedMinutes`); la tolerancia de puntualidad sigue siendo solo informativa. Ej.: 08:07 a 17:02 con 15 min pasa de 9 h a 9.25 h (08:00 a 17:15); con 5 min, 17:02 sube a 17:05. Cambian los textos de Ajustes de asistencia y de turnos.
- **Operación:** sin migración y sin cambios de BD; Recalcular los periodos abiertos. Sigue sin descuentos ni multas por tardanza o falta.

### 📦 Cambios 0.2.4: devfix feriados I-4 e I-5 (hallazgos del CR 0.2.3 ronda 4, confirmados por el dueño)
- **I-4, feriado tocado solo por la cola del turno anterior (Art. 165 CT):** un feriado que solo recibe la cola de un turno iniciado el día anterior (dom 18:00 a lun 02:00, lunes feriado) ya no pierde su jornal remunerado. Regla: el feriado remunerado se paga proporcionalmente, `max(jornada - horas de cola, 0)` horas a valor hora (DAILY y HOURLY); las horas de la cola ya cobraron su base con el jornal del día de inicio, por lo que no hay doble base. Sin cola es el jornal completo; con cola de una jornada o más, cero; con turno iniciado en el feriado, ese día ya tiene su jornal y no suma resto; domingo y fuera de contrato, sin pago. Ej. DAILY 800: dom 18:00-lun 02:00 pasa de 1 105 a 1 705 (dom 16:00-24:00 con lunes feriado cobra 1 645). `holidayRestHours` (`period-hours.ts`) y `PeriodHours.holidayTailHours`; MONTHLY, BIWEEKLY y WEEKLY no cambian.
- **I-5 (REVERTIDO en la 0.2.5; ver arriba), horas de feriado en la jornada, el tope semanal y la escala de 68 h (Arts. 203-205 CT):** las horas de feriado ya cuentan como trabajadas para la jornada diaria, el tope semanal y la escala de 68 h. Las que resultan extra (exceden la jornada o el tope) pagan 1.35 (o 2.00 sobre 68 h) y además el recargo de feriado (1.00 diurno): 2.35 diurno, 2.7025 nocturno (2.35 x 1.15) y 3.00 / 3.45 sobre 68 h; el plus nocturno de la extra va en el recargo nocturno de las extra y el de feriado es 1.15. Sin doble conteo: `PeriodHours.total` suma las ordinarias, las extra y las horas de feriado ordinarias; `holidayExtra` y `holidayExtraNight` identifican las horas de feriado que ya están en overtime35/100. Reemplaza `holidayExcess` (H5-1). Ej.: lun feriado 14:00 a mar 06:00, DAILY 800 y HOURLY 100 pasan de 3 021.50 a 3 102; lun feriado 08:00-20:00, DAILY 800 pasa de 2 400 a 2 540.
- **Engine y reportes:** `calculateHolidayPay(..., { extraNightHours })`, `periodBaseBeforeHoliday` y `fixedHolidayBaseAmount` (la base de feriado de HOURLY y el resto remunerado se derivan de `regularAmount` en `saveAdjustmentAction`, sin migración). `buildHoursReport` usa la misma función de horas, así que las horas extra y los recargos coinciden con la nómina (las horas extra de feriado aparecen en las columnas de extra y de feriado; `totalHours` no las duplica).
- **Operación:** sin migración y sin cambios de BD; los periodos ya calculados no cambian hasta usar Recalcular. Sigue sin descuentos ni multas por tardanza o falta.

### 📦 Cambios 0.2.3: devfix valor hora por jornada y horas extra semanales
- **Horas extra por semana (H-14):** el corte de 44 y 68 h ya no se aplica a todo el periodo. Se cuenta por semana lunes a domingo (hora de Santo Domingo), en dos capas sin doble conteo: lo que pasa de la jornada diaria pactada es extra y las ordinarias que pasan del tope semanal pasan a extra; las extra van al 35 % hasta las 68 h trabajadas de la semana y al 100 % desde ahí. Los límites del periodo, la fecha del feriado y la semana usan hora local; el redondeo de marcajes es el mismo al crear y al recalcular. Un mes de 176 h en semanas de 44 h ya no genera extra.
- **Valor hora (H-13):** `salario / (factor × horas de la jornada)` con factores 23.83, 11.91 y 5.5 (Reglamento 258-93, Art. 34), sin redondeo intermedio. Quincena de RD$ 15 000: día 1 259.45 y hora 157.43.
- **Recargos:** nocturna +15 %, extra nocturna 1.5525 y 2.30 sobre 68 h, feriado 2.00 (nocturno 2.30). Las horas de feriado no entraban en el conteo ordinario/extra (la 0.2.4 las contó, I-5; la 0.2.5 lo revirtió). El descanso semanal no se paga automáticamente: la vista del periodo avisa a Gestión Humana de las horas trabajadas entre el sábado 12:00 y el domingo 24:00.
- **Jornada por colaborador:** nuevos campos `dailyNormalHours` (8 por defecto, máximo 10) y `weeklyOrdinaryCap` (44 por defecto, máximo 60) en el alta y la edición de colaboradores. Migración aditiva `20261112014256_employee_jornada_normal`; en la 3A (M1) pasan a `EmploymentContract`.
- **Modalidad de pago Diario (jornal):** nuevo valor `DAILY` en `SalaryType` (migración aditiva `20261112030000_salary_daily_item_jornada`). Salario diario = S y valor hora = S / horas de la jornada; la base del periodo es días laborados × S (un día laborado = día local en que empezó un turno, feriados incluidos; un turno que cruza la medianoche cuenta una vez). Las horas extra y los recargos usan ese valor hora. Disponible en el formulario de colaborador, el volante, el detalle del periodo y el CSV de costos de nómina (columna "Modalidad de Pago"). Criterio de días laborados pendiente de confirmar con el dueño.
- **Semana entre dos periodos (CR B-1):** un periodo que empieza en lunes ahora carga la semana completa del domingo anterior (marcajes y feriados), en nómina y en el reporte de horas; antes un turno nocturno del domingo perdía el contador semanal.
- **Pago por hora y feriado (CR I-1):** el colaborador por hora cobra siempre la base (1.00 × valor hora) por las horas de feriado, sin esperar aprobación; la novedad propuesta lleva solo el recargo.
- **Novedades sobre un item (CR I-2):** el item guarda `dailyNormalHours` y `workedDays` (columnas aditivas en `PayrollItem`) y `saveAdjustmentAction` reevalúa con la jornada con la que se calculó, no con la actual del colaborador.
- **Feriado no trabajado remunerado (CR B-2, Art. 165 CT):** el feriado dentro del periodo y del contrato vigente (ingreso y fin inclusive), que no sea domingo y no se haya trabajado, se paga como un jornal: DAILY suma `paidHolidayDays` a los días laborados (base = (workedDays + paidHolidayDays) × S) y HOURLY suma valor hora × jornada por cada uno; el sábado cuenta completo y el feriado trabajado no paga base doble. Nueva columna `PayrollItem.paidHolidayDays` (migración aditiva `20261112040000_payroll_item_paid_holiday_days`, aplicada solo a la BD local de desarrollo; falta staging).
- **Turno nocturno que cruza a o desde un feriado (decisión del dueño):** el feriado se cuenta por día calendario civil exacto (00:00 a 23:59, America/Santo_Domingo), por tramos de horas (Art. 205 CT). Solo las horas dentro del día feriado llevan el recargo de feriado (2.00 en total; nocturnas 2.30 = 2.00 × 1.15); las horas fuera del feriado son día ordinario (víspera dom 22:00 a lun 06:00 con lunes feriado: 2 h ordinarias nocturnas y 6 h de feriado nocturnas; lun feriado 22:00 a mar 06:00: 2 h de feriado y 6 h ordinarias). El límite diario de 8 h sigue imputándose a la fecha de inicio del turno, y las horas del tramo feriado consumen esa jornada (lo que pasa de 8 h en el turno sigue siendo extra). Un día feriado con horas trabajadas dentro de él cuenta como trabajado (`PeriodHours.hoursDates`) y no genera `paidHolidayDays`; sin horas dentro y sin ser domingo, sigue pagándose como jornal (Art. 165). DAILY: un jornal por la fecha de inicio del turno (el turno que cruza no paga dos jornales) más solo el recargo de las horas del feriado; HOURLY: horas a la base más recargo. Sin migración.
- **Horas de feriado fuera de la jornada (H5-1, Ronda 6; la 0.2.4 la reemplazó por I-5 y la 0.2.5 la restituye):** las horas de feriado que exceden la jornada diaria de la fecha de inicio del turno no son ordinarias ni extra; DAILY y asalariados las pagaban solo con el recargo y ahora cobran base + recargo (paridad con HOURLY, sin doble conteo). Ej.: lun feriado 14:00 a mar 06:00 (16 h): DAILY 800 pasa de 2 821.50 a 3 021.50 (HOURLY 100 sin cambio, 3 021.50). `PeriodHours.holidayExcess`; la base se suma a `regularAmount` (sin migración; `saveAdjustmentAction` la conserva derivándola de `regularAmount`).
- **Pendientes:** jornada corrida pactada (Arts. 157 y 162) y día de descanso por contrato (3A). Sigue sin descuentos ni multas por tardanza o falta.

#### 🔧 Referencia técnica 0.2.3 (funciones nuevas)
| Identificador | Ubicación | Descripción |
|---|---|---|
| `exactHourlyRate` | `src/lib/domain/payroll-engine.ts` | Valor hora exacto de la jornada pactada, sin redondeo intermedio. |
| `exactDailySalary` | `src/lib/domain/payroll-engine.ts` | Salario diario exacto según factor del tipo de salario. |
| `summarizePeriodHours` | `src/lib/domain/hours.ts` | Reparte horas en ordinarias, extra 35 %, extra 100 %, nocturnas y feriado por semana lunes-domingo. |
| `payrollWindow` | `src/lib/payroll/period-hours.ts` | Calcula la ventana local del periodo y el contexto de marcajes de su semana. |
| `employeePeriodHours` | `src/lib/payroll/period-hours.ts` | Ruta única de horas del periodo al crear y recalcular nómina. |
| `employeeJornada` | `src/lib/payroll/period-hours.ts` | Devuelve la jornada del colaborador (8/44 si falta el dato) y lanza error si es 0, negativa o no numérica. |
| `payrollHoursInput` | `src/lib/payroll/period-hours.ts` | Adapta las horas del periodo a la entrada de `evaluatePayrollItem`. |
| `getPeriodAlerts` | `src/lib/payroll/payroll-queries.ts` | Avisa de horas trabajadas entre sábado 12:00 y domingo 24:00. |
| `SALARY_TYPE_LABEL` | `src/lib/domain/payroll-engine.ts` | Etiquetas de la modalidad de pago (incluye Diario) para volante y reportes. |
| `jornadaField` | `src/lib/admin/validation.ts` | Valida la jornada (mayor que 0 tras redondear a 2 decimales, con máximo). |
| `holidayPayable` | `src/lib/domain/payroll-engine.ts` | Devuelve solo el recargo de feriado, porque la base ya se paga en el salario o en las horas. |
| `restWindowWork` | `src/lib/domain/hours.ts` | Cuenta las horas trabajadas en la franja supletoria de descanso para alertar a Gestión Humana. |
| `paidHolidayDays` | `src/lib/payroll/period-hours.ts` | Cuenta los feriados sin horas trabajadas dentro del día calendario, no domingo y dentro del contrato, que se pagan como jornal (Art. 165 CT). |
| `PeriodHours.hoursDates` | `src/lib/domain/hours.ts` | Días calendario con horas trabajadas dentro del periodo, por tramo (un turno que cruza la medianoche aporta sus dos días). |
| `holidayRestHours` | `src/lib/payroll/period-hours.ts` | Horas del jornal de un feriado tocado solo por la cola de un turno anterior: `max(jornada - cola, 0)` (I-4). |
| `PeriodHours.holidayTailHours` | `src/lib/domain/hours.ts` | Horas de feriado que vienen de un turno iniciado el día anterior, por fecha. |
| `PeriodHours.holidayExcess` | `src/lib/domain/hours.ts` | Horas de feriado que exceden la jornada del día de inicio y cobran base más recargo (H5-1). |
| `PeriodHours.overtimeCovered` | `src/lib/domain/hours.ts` | Horas extra por tope semanal que ya están dentro del jornal diario (I-7, DAILY). |
| `roundDown` | `src/lib/domain/hours.ts` | Baja la hora al múltiplo de redondeo anterior (entrada y fin de descanso, a favor del colaborador). |
| `roundUp` | `src/lib/domain/hours.ts` | Sube la hora al múltiplo de redondeo siguiente (salida e inicio de descanso, a favor del colaborador). |
| `periodBaseBeforeHoliday` | `src/lib/domain/payroll-engine.ts` | Base del periodo antes de la base de feriado; permite derivar `fixedHolidayBaseAmount` de un item guardado. |

### 📦 Cambios 0.2.2: devfix sin descuentos por tardanza y hallazgos del code review 0.2.1
- **Sin descuentos por tardanza (requisito legal, Arts. 42, 132, 192 y 201 del Código de Trabajo):** el sistema solo registra el tiempo trabajado y nunca calcula, propone ni aplica descuentos o multas por tardanza o falta. Se eliminan `calculateLateDeduction` y `calculateMinuteRate`, las propuestas `LATE_DEDUCTION` al crear el periodo y la suma de las aprobadas al recalcular. `lateDeduction` queda en 0 en todo cálculo nuevo; los minutos de tardanza son solo informativos. `lateDeduction` no se muestra nunca (volante, drawer, detalle, diálogo de novedades, exportaciones y reportes), el neto no lo resta al leer y las novedades `LATE_DEDUCTION` heredadas ni se listan ni se pueden editar (no existe BD de producción que conservar). El enum y la columna se retiran en M1 de la 3A (ADR 020). El recálculo ahora también recalcula a quien ya tenía item en el periodo aunque haya dejado de cumplir el filtro de bajas.
- **Quiosco (CR I-2, M-1):** desvincular revoca el Device de la sesión (REVOKED, `revokedAt`) antes de destruir la cookie; un código inexistente o sin PIN ejecuta `verifySecret` contra un hash ficticio para igualar el tiempo de respuesta.
- **Nómina (CR I-1):** "Requiere ajuste manual" ya no aparece en periodos CLOSED.

### 📦 Cambios 0.2.1: devfix quiosco ligado a dispositivo y nómina con bajas
- **Quiosco (H-5):** la sesión del quiosco lleva `deviceId`; `punch`, `session` y `deactivate` verifican en cada petición que el Device exista, pertenezca a la empresa y sucursal y no esté revocado. Si no, responden 401 (`KIOSK_DEVICE_REVOKED` o `KIOSK_DEVICE_INVALID`), borran la cookie y la terminal vuelve al emparejamiento. `/api/kiosk/activate` registra un Device. **Impacto operativo:** los quioscos con sesión anterior (sin `deviceId`) quedan desvinculados y deben re-emparejarse una vez.
- **Enumeración de códigos (H-6):** el rechazo por colaborador inactivo ocurre después de validar el PIN; con PIN incorrecto la respuesta es idéntica a credenciales inválidas.
- **Nómina (H-4):** el cálculo incluye colaboradores inactivos con marcajes aprobados dentro del periodo y los marca "Requiere ajuste manual (baja dentro del periodo)"; sin prorrateo nuevo.

### 📦 Cambios 0.2.0: Etapa 2, tablas, modales y procesamiento por lote
- **Colaboradores** (antes Empleados, ruta `/admin/colaboradores`; `/admin/empleados` sirve la misma vista) y **Sucursales** inician en tabla con buscador y CTA "+ Agregar" en modal; Editar y Eliminar por fila. Eliminar protege la integridad: colaborador con historial (marcajes, turnos, solicitudes, nómina o ajustes) recibe baja lógica con limpieza de turnos futuros; sucursal con colaboradores, marcajes, dispositivos o supervisores se bloquea con mensaje accionable. Todo auditado y acotado por empresa.
- **Turnos** (`/admin/turnos`) abre en tabla de colaboradores (horario, sucursal, estado) con filtros, hover con CTAs y modal de edición rápida; selector Tabla/Calendario. Procesamiento por lote transaccional y todo o nada: asignar turno, día libre, horario contractual y cambio de sucursal, con validación de solapes, nómina cerrada y publicación inmediata de fechas pasadas para ADMIN/RRHH.
- Decisión de diseño: los contratos no se reabren; un contrato cerrado solo se reemplaza asignando una plantilla (contrato nuevo desde la semana visible). Quitar un contrato cierra su vigencia para conservar el historial de reportes.
- Calidad: lint sin errores, suite completa en verde, helper compartido de baja y revalidación fuera de la transacción.
- **Limitaciones conocidas:** el directorio de Turnos se limita a 500 colaboradores (sin paginación en servidor); el cambio de estado Activo/Inactivo en lote y el versionado de contratos (reabrir sin perder historial previo) están pendientes; sin control de concurrencia optimista en la edición rápida.

### 🔧 Referencia Técnica de Funciones y Hooks
| Identificador | Ubicación | Descripción |
|---|---|---|
| `registerTerminationTx` / `annulTerminationTx` | `src/lib/employment/tx.ts` | Registra o anula una Novedad de terminación: cierra periodo, contrato y tramo en una transacción, guarda `priorState` para anular "como si nunca hubiera existido" y cifra la clase SALUD (ADR 020). |
| `rehireTx` / `createContractTx` / `changeBaseScheduleTx` / `propagateTemplateChangeTx` | `src/lib/employment/tx-lifecycle.ts` | Reingreso, contratos versionados sin solapes, horario base por tramos con fechas al día y propagación de cambios de plantilla sin reescribir el pasado. |
| `registerTerminationBatchTx` / `annulTerminationsTx` / `rehireBatchTx` | `src/lib/employment/tx-lifecycle.ts` | Lotes de 1 a 200 colaboradores, todo o nada, una Novedad por colaborador. |
| `reconcileEmploymentStatus` | `src/lib/employment/reconcile.ts` | Reconcilia `Employee.active` con los periodos de servicio (idempotente; cron diario). |
| `employedOn` / `branchIsActive` | `src/lib/employment/guards.ts` | Guardas `NO_EMPLOYMENT` y `BRANCH_INACTIVE` para marcaje, quiosco, login e invitaciones. |
| `readBaseContracts` / `writeBaseContract` / `createInitialContract` | `src/lib/employment/legacy-bridge.ts` | Adaptador de Turnos y Colaboradores al modelo de empleo (horario base en tramos, contrato inicial obligatorio en el alta). |
| `previewTermination` / `previewRehireBatch` / `listNovedades` / `novedadesCsv` / `getContractModeInfo` | `src/lib/employment/queries.ts` | Vistas previas, Reporte de Novedades (proyección por rol y CSV RFC 4180) y último cambio del modo de contrato. |
| `projectNovedadForRole` / `isHealthAuthorizedUser` | `src/lib/domain/termination/visibility.ts` | Única función que decide qué ve cada rol de una Novedad (datos de salud solo para HEALTH_AUTHORIZED, Ley 172-13). |
| `noticeMinDays` / `communicationDeadline` / `annulmentEligibility` / `art73Status` | `src/lib/domain/termination/legal-rules.ts` | Reglas legales puras (Art. 76, 48 h, anulación C2, Art. 73) sin montos. |
| `proratedSalary` / `ordinaryDayWeights` / `computeEmployeeService` | `src/lib/domain/payroll/` | Prorrateo de nómina parcial con aritmética entera (factores 23.83/11.91/5.5) y ventana de servicio; solo suma, nunca descuenta. |
| `missingPunchWarnings` / `summarizeWarnings` | `src/lib/domain/payroll/attendance-warnings.ts` | Avisos `MISSING_PUNCHES` / `INCOMPLETE_PUNCHES` sin efecto en importes (I-NP-8). |
| `isEnabled` / `assertEnabled` | `src/lib/flags.ts` | Feature flags de servidor `CHECKIN_FLAG_NOVEDADES` y `CHECKIN_FLAG_PAYROLL_PRORATION`. |
| `grantSelfHrTx` / `revokeSelfHrTx` | `src/lib/auth/health-access.ts` | Concesión aditiva y auditada de Gestión Humana al ADMIN. |
| `deactivateBranchTx` / `reactivateBranchTx` | `src/lib/branches/lifecycle.ts` | Desactivar y reactivar sucursales con invariante de al menos una activa y suspensión de quioscos. |
| `useServerData` / `LegalDeadlineChip` / `NON_WORKING_DEADLINE_NOTICE` / `causeLabelOf` | `src/components/employment/use-server-data.ts`, `legal-deadline-chip.tsx`, `src/lib/domain/termination/legal-rules.ts`, `src/lib/employment/queries.ts` | Lectura de server actions sin estado síncrono en efectos, chip del plazo de 48 h con la copia única del dictamen, y causa legible (Art. 88 o 97) del Reporte de Novedades y su CSV. |
| `serviceView` | `src/lib/domain/employment/service-state.ts` | Estado de servicio (activo, preaviso, inactivo, próximo) y versión de empleo para Turnos. |
| `previewTerminationAction`, `registerTerminationAction`, `rehireAction`, `listNovedadesAction`, `exportNovedadesCsvAction` y demás | `src/app/admin/empleados/employment-actions.ts` | Server actions de la 3A con zod `.strict()` y relectura de rol y concesión HR en la BD. |
| `compareFaces` | `src/lib/domain/biometrics/service.ts` | Compara una selfie contra la referencia biométrica y calcula el puntaje de similitud y vivacidad. |
| `encryptBiometricTemplate` | `src/lib/domain/biometrics/crypto.ts` | Cifra la plantilla biométrica o fotografía de referencia con algoritmo AES-256-GCM. |
| `decryptBiometricTemplate` | `src/lib/domain/biometrics/crypto.ts` | Descifra de forma autenticada los datos biométricos en reposo con AES-256-GCM. |
| `calculatePixelLuminance` | `src/lib/domain/biometrics/luminance.ts` | Calcula la luminancia perceptual de un píxel RGB bajo la norma ITU-R BT.601. |
| `analyzeLuminance` | `src/lib/domain/biometrics/luminance.ts` | Analiza el mapa de bits del canvas y clasifica las condiciones de iluminación del entorno. |
| `uploadSelfiePrivate` | `src/lib/domain/storage/supabase-storage.ts` | Sube la imagen de la selfie a un bucket privado multi-tenant en Supabase Storage. |
| `createSignedSelfieUrl` | `src/lib/domain/storage/supabase-storage.ts` | Genera una URL firmada de lectura con expiración efímera de 15 minutos para auditoría. |
| `BiometricConsentDialog` | `src/app/marcar/biometric-consent-dialog.tsx` | Componente modal accesible que gestiona el consentimiento informado de datos biométricos conforme a Ley 172-13. |
| `CameraCaptureModal` | `src/app/marcar/camera-capture-modal.tsx` | Componente modal de cámara frontal con óvalo guía, feedback de luz y compresión WebP en cliente. |
| `BiometricAuditSection` | `src/app/admin/asistencia/punch-parts.tsx` | Renderiza la comparativa visual lado a lado y badge de similitud en el diálogo de detalle de marcaje. |
| `validateRnc` | `src/lib/domain/rnc.ts` | Valida RNCs dominicanos para personas jurídicas (Módulo 11) y personas físicas (Módulo 10 Luhn). |
| `formatRnc` | `src/lib/domain/rnc.ts` | Aplica la máscara visual oficial dominicana a números de RNC de 9 u 11 dígitos. |
| `getRncValidationFeedback` | `src/lib/ui/configuracion-ui.ts` | Provee retroalimentación visual reactiva con tono semántico sobre la validez del RNC ingresado. |
| `formatDomPhone` | `src/lib/ui/configuracion-ui.ts` | Formatea números telefónicos dominicanos al estándar nacional `(809) 555-0100`. |
| `getRoleBadge` | `src/lib/ui/configuracion-ui.ts` | Mapea roles administrativos a etiquetas visuales y tonos accesibles WCAG 2.1 AA. |
| `getPasswordStrength` | `src/lib/ui/configuracion-ui.ts` | Evalúa fortaleza y checklist de seguridad de contraseñas administrativas. |
| `isZeroAdminRisk` | `src/lib/ui/configuracion-ui.ts` | Evalúa en interfaz si una operación sobre un usuario arriesga dejar al tenant sin administradores activos. |
| `filterDominicanHolidays` | `src/lib/ui/configuracion-ui.ts` | Filtra el catálogo de feriados dominicanos por búsqueda y condición de traslado según Ley 139-97. |
| `getCompanySettings` | `src/lib/admin/company-queries.ts` | Consulta la configuración general de la empresa y conteo de administradores activos por tenant. |
| `getAdminUsers` | `src/lib/admin/company-queries.ts` | Obtiene el listado de usuarios administrativos vinculados al tenant con su sucursal asociada. |
| `assertCanDeactivateOrDowngradeAdmin` | `src/lib/admin/audit-sanitizer.ts` | Salvaguarda transaccional que impide degradar o desactivar al último administrador activo del tenant. |
| `sanitizeAuditDiff` | `src/lib/admin/audit-sanitizer.ts` | Depura y censura recursivamente credenciales, contraseñas, hashes y secretos en la bitácora de auditoría. |
| `updateCompanyGeneralAction` | `src/app/admin/configuracion/actions.ts` | Server action para actualizar razón social, RNC validado, teléfono y dirección física con rol ADMIN. |
| `updateCompanyAttendanceAction` | `src/app/admin/configuracion/actions.ts` | Server action para configurar tolerancia de tardanza, redondeo segmentado y geocerca obligatoria. |
| `updateCompanyPayrollAction` | `src/app/admin/configuracion/actions.ts` | Server action para parametrizar periodicidad de nómina, esquema de retención de ISR y cuentas bancarias. |
| `updateCompanyPrivacyAction` | `src/app/admin/configuracion/actions.ts` | Server action para actualizar plazo de purga de fotos y texto de consentimiento informado Ley 172-13. |
| `updateCompanyBrandingAction` | `src/app/admin/configuracion/actions.ts` | Server action para actualizar logotipo corporativo HTTPS y color de marca institucional. |
| `saveAdminUserAction` | `src/app/admin/configuracion/actions.ts` | Server action transaccional para crear o editar usuarios administrativos con hash scrypt y auditoría. |
| `resetUserPasswordAction` | `src/app/admin/configuracion/actions.ts` | Server action para restablecer contraseñas administrativas con hash scrypt sin persistir texto plano. |
| `deactivateUserAction` | `src/app/admin/configuracion/actions.ts` | Server action para suspender accesos administrativos garantizando la permanencia de al menos un ADMIN. |
| `reactivateUserAction` | `src/app/admin/configuracion/actions.ts` | Server action para reactivar el acceso de usuarios previamente suspendidos. |
| `resolveReportDatePreset` | `src/lib/domain/reports-engine.ts` | Resuelve las fechas de inicio y fin locales según el preset temporal dominicano seleccionado. |
| `validateDateRange` | `src/lib/domain/reports-engine.ts` | Valida límites de fecha asegurando que la fecha inicial no sea posterior a la final ni exceda 366 días. |
| `buildAttendanceReport` | `src/lib/domain/reports-engine.ts` | Agrega asistencia, ausencias, tardanzas sobre tolerancia, salidas anticipadas e incidencias de geocerca. |
| `buildHoursReport` | `src/lib/domain/reports-engine.ts` | Desglosa horas regulares, extras al 35%/100%, nocturnidad y feriados con cálculos monetarios según Ley 16-92. |
| `buildPayrollCostReport` | `src/lib/domain/reports-engine.ts` | Consolida ingresos brutos, retenciones laborales y aportes patronales Ley 87-01 con topes cotizables CNSS. |
| `buildAuditReport` | `src/lib/domain/reports-engine.ts` | Estructura la bitácora cronológica indexada de auditoría con KPIs de actividad por tipo de entidad. |
| `sanitizeAuditMeta` | `src/lib/domain/reports-engine.ts` | Filtra y censura recursivamente contraseñas, pines, plantillas biométricas y secretos conforme a Ley 172-13. |
| `escapeCsvCell` | `src/lib/domain/reports-engine.ts` | Neutraliza vectores de Formula Injection (CWE-1236) y formatea celdas según estándar RFC 4180. |
| `formatReportCsv` | `src/lib/domain/reports-engine.ts` | Genera la cadena de texto CSV codificada con BOM UTF-8 (\uFEFF) para compatibilidad nativa con Microsoft Excel. |
| `loadReportDashboardData` | `src/lib/reports/report-queries.ts` | Carga y agrega en el servidor el dataset analítico completo con aislamiento estricto por tenant y sesión. |
| `exportReportCsvAction` | `src/app/admin/reportes/actions.ts` | Server action que genera el archivo CSV del reporte solicitado y registra el evento de auditoría report.exported. |
| `isDateInContract` | `src/lib/domain/contract-schedule.ts` | Evalúa si una fecha local cae dentro del intervalo de vigencia del contrato del colaborador. |
| `isContractScheduledDay` | `src/lib/domain/contract-schedule.ts` | Verifica si una fecha en vigencia de contrato coincide con los días laborables sugeridos de la plantilla. |
| `evaluateContractStatus` | `src/lib/domain/contract-schedule.ts` | Determina el estado del contrato (`none`, `upcoming`, `active` o `expired`) respecto a una fecha de referencia. |
| `resolveEffectiveShift` | `src/lib/domain/contract-schedule.ts` | Resuelve el turno efectivo de un día aplicando la precedencia: excepción manual > contrato proyectado > libre. |
| `mergeContractShifts` | `src/lib/domain/contract-schedule.ts` | Mezcla los turnos manuales de un rango de fechas con la proyección contractual de múltiples empleados. |
| `saveContractSchedule` | `src/app/admin/turnos/actions.ts` | Server action transaccional que asigna plantilla y vigencia contractual en lote con bloqueo consultivo y auditoría. |
| `revertToContractShift` | `src/app/admin/turnos/actions.ts` | Server action que elimina una excepción puntual en una celda para restaurar el turno del contrato base. |
| `parseContractShiftId` | `src/lib/admin/shift-validation.ts` | Extrae el identificador de empleado y la fecha local desde un ID sintético de turno proyectado por contrato. |
| `validateContractEndDate` | `src/lib/ui/shift-text.ts` | Valida que la fecha de término del contrato sea igual o posterior al lunes de la semana de inicio seleccionada. |
| `contractMicrocopy` | `src/lib/ui/shift-text.ts` | Construye el texto explicativo dinámico sobre días laborables, vigencia y precedencia en el diálogo D3. |
| `employeeContractPresentation` | `src/lib/ui/shift-text.ts` | Formatea los datos de plantilla, horario y estado de vigencia del contrato para la ficha en `/admin/empleados`. |
| `toContractConfig` | `src/lib/shifts/queries.ts` | Transforma los campos contractuales de Prisma del empleado en la configuración pura `ContractConfig`. |
| `calculateHourlyRate` | `src/lib/domain/payroll-engine.ts` | Calcula la tarifa horaria regular conforme al divisor legal de 190.64 horas (Art. 138). |
| `calculateDailySalary` | `src/lib/domain/payroll-engine.ts` | Calcula el salario legal diario dividiendo el salario mensual entre el divisor legal 23.83. |
| `calculateOvertimePay` | `src/lib/domain/payroll-engine.ts` | Computa horas extras con recargo legal del 35% hasta 68 horas y 100% sobre 68 horas semanales. |
| `calculateNightPay` | `src/lib/domain/payroll-engine.ts` | Calcula el recargo del 15% por labor prestada en franja nocturna de 21:00 a 07:00. |
| `calculateHolidayPay` | `src/lib/domain/payroll-engine.ts` | Remunera la jornada feriada trabajada al doble mediante salario base más 100% de recargo (Art. 205). |
| `calculateTss` | `src/lib/domain/payroll-engine.ts` | Calcula aportes a AFP (2.87%) y SFS (3.04%) del trabajador y patronales aplicando topes de cotización CNSS. |
| `calculateIsr` | `src/lib/domain/payroll-engine.ts` | Realiza la retención de ISR conforme a las escalas de la DGII bajo esquemas Opción A u Opción B. |
| `evaluatePayrollItem` | `src/lib/domain/payroll-engine.ts` | Integra devengos, deducciones legales y novedades validadas para una línea de empleado. |
| `calculatePeriodTotals` | `src/lib/domain/payroll-engine.ts` | Agrega los totales consolidados de ingresos, TSS, ISR y neto a desembolsar en el periodo. |
| `assertPeriodOpen` | `src/lib/punch/period-lock.ts` | Verifica mediante bloqueo consultivo PostgreSQL que no se modifiquen marcajes en periodos cerrados. |
| `generateBanreservasTxt` | `src/lib/domain/bank-export.ts` | Genera el archivo plano institucional TXT para dispersión masiva vía Banreservas (Prioridad 1). |
| `generateBhdTxt` | `src/lib/domain/bank-export.ts` | Exporta la nómina en formato multi-crédito empresarial TXT para Banco BHD (Prioridad 2). |
| `generatePopularTxt` | `src/lib/domain/bank-export.ts` | Genera el archivo plano de transferencias masivas TXT para Banco Popular Dominicano (Prioridad 3). |
| `generateTssSummaryCsv` | `src/lib/domain/bank-export.ts` | Genera el archivo CSV con el desglose de aportes a la seguridad social compatible con SUIR/TSS. |
| `createPayrollPeriod` | `src/app/admin/nomina/actions.ts` | Server action para crear un nuevo periodo de corte validando solapamientos de fechas. |
| `generatePayrollCalculation` | `src/app/admin/nomina/actions.ts` | Server action que compila marcajes aprobados y novedades para liquidar la pre-nómina. |
| `closePayrollPeriodAction` | `src/app/admin/nomina/actions.ts` | Server action que sella el periodo como inmutable y activa el bloqueo de asistencia. |
| `reopenPayrollPeriodAction` | `src/app/admin/nomina/actions.ts` | Server action para reapertura excepcional de periodos mediante doble confirmación auditada. |
| `saveAdjustmentAction` | `src/app/admin/nomina/actions.ts` | Server action para formalizar o justificar novedades económicas y operativas por RRHH. |
| `getPayslipDetail` | `src/lib/payroll/payroll-queries.ts` | Consulta el desglose completo del volante de pago para un empleado y periodo específicos. |
| `listPeriods` | `src/lib/payroll/payroll-queries.ts` | Lista los periodos de nómina registrados para la empresa ordenados cronológicamente. |
| `formatMoney` | `src/lib/ui/currency.ts` | Formatea valores monetarios en moneda nacional (RD$) con separación de miles y decimales. |
| `maskBankAccount` | `src/lib/ui/currency.ts` | Enmascara la cuenta bancaria del colaborador conservando únicamente los últimos cuatro dígitos. |

## Diseño y UI
- **Tokens**: `src/app/globals.css` define variables semánticas (`--bg`, `--surface`, `--fg`, `--muted`, `--brand`, estados...) en claro y oscuro (`prefers-color-scheme`, o manual con `data-theme` en `<html>`: el botón de tema guarda Sistema/Claro/Oscuro en `localStorage` y `ThemeScript` (script inline en `<head>`) lo aplica antes de pintar), expuestas a Tailwind con `@theme inline` (`bg-brand`, `text-muted`...). Los componentes no usan `dark:` ni `zinc-*`. Los contrastes se verifican en `src/lib/ui/contrast.test.ts`.
- **Componentes**: `src/components/ui/`. Cualquier pantalla nueva debe usarlos. Íconos con `lucide-react` (decorativos con `aria-hidden`).
- **Fuente**: Hanken Grotesk (la de los diseños de Stitch, decidida el 2026-10-12; antes Figtree) vía `next/font/google` (alojada en el propio sitio), variable `--font-sans`.
- **Cambiar el color de marca**: editar solo `--brand`, `--brand-hover`, `--brand-contrast` y `--brand-soft` en `:root` y en los dos bloques oscuros de `globals.css` (automático y `[data-theme="dark"]`, deben ser iguales) (y `themeColor` en `layout.tsx`); luego revisar `npm test` (prueba de contraste).
- **Panel**: menú lateral de 240 px desde 1024 px; por debajo, barra inferior con 4 módulos y hoja "Más". Para agregar un módulo: entrada en `src/lib/admin/modules.ts` (roles, ícono, `live`/`soon`) y su página en `src/app/admin/<ruta>`.
- **Responsive y accesibilidad**: probado a 360 px; tablas desde 640 px y tarjetas por debajo; foco visible, etiquetas en todos los campos y estados con texto además de color.

## Despliegue
Netlify (app) + Supabase (Postgres y Storage para selfies), ambos en plan gratis. GitHub Actions despliega: cada push a `main` va a producción (https://checkin-com-do.netlify.app, luego checkin.com.do) y cada PR a un preview contra staging. Pasos y ambientes en [`docs/DESPLIEGUE.md`](DESPLIEGUE.md).

## Reglas legales
Los valores de `rd-rules.ts` son **provisionales** y deben validarse con un contador. `minCotizable` es un placeholder.

## Seguridad
- Toda tabla de negocio lleva `companyId`; activar RLS en Postgres por empresa.
- `AuditLog` es solo-inserción (revocar UPDATE/DELETE al rol de la app).
- Plantilla facial cifrada; selfies purgadas según `selfieRetentionDays` (Ley 172-13).

## Acceso demo (tras `db:seed`)
- Empleado: empresa `demo`, código `1001`, PIN `1234`
- Admin: `admin@demo.do` / `demo1234`

Para ver el panel con datos en local basta un Postgres 16 (`DATABASE_URL` y `DIRECT_URL` al mismo servidor), `npx prisma migrate deploy` y `npm run db:seed`.

## Estado
Guía para agentes de código: `CLAUDE.md`.

- [x] Proyecto base, modelo de datos y motor de reglas RD
- [x] Autenticación y roles (empleado con PIN, admin con correo)
- [x] Marcaje con GPS, geocerca y cola offline (20 pruebas + e2e)
- [x] Configuración de despliegue (Netlify + Supabase, cabeceras de seguridad)
- [x] Gestión de sucursales (geocerca con "Usar mi ubicación") y empleados (alta, edición, PIN, baja lógica) con auditoría
- [x] Rediseño visual (tokens, modo oscuro, componentes UI, /login, /marcar y panel responsive)
- [x] Panel modular: menú lateral, Dashboard con datos reales (presentes, descansos, pendientes, diferidos, en vivo, asistencia 14 días agregada en SQL), tema manual claro/oscuro
- [x] Aprobar o rechazar marcajes pendientes (ADR 004): backend y frontend F1-F7 (vistas, aprobar/rechazar, masiva, detalle, cambio de decisión, Dashboard). QA aprobado (axe 0 hallazgos, zoom 200 %, p95 local 447 ms; informe en `docs/qa/aprobacion-marcajes.md`). Corrige además el alcance de Asistencia para supervisor sin sucursal y SUPER_ADMIN sin empresa. Pendiente F8 (estado de revisión en `/marcar`, Could)
- [x] Cámara: selfie, verificación facial antisuplantación y consentimiento Ley 172-13 (ADR 011); lectura de QR pendiente
- [ ] Límite de intentos de login
- [ ] Kiosco con QR
- [x] Turnos y calendario: modelo, migración, dominio, acciones, calendario semanal (grilla de escritorio y vista por día móvil), plantillas, tolerancia, copiar semana, aplicar plantilla, bloque en `/marcar`, KPI del Dashboard y columna en Asistencia (F1-F9 del ADR 003). QA aprobado en `docs/qa/turnos.md` (F10)
- [x] Turnos fase 2, backend (B1-B11 del ADR 005): `ShiftAssignment` es el borrador y `PublishedShift` la versión publicada (migración con backfill, CHECK y RLS), publicar y descartar con huella de concurrencia, publicación inmediata de días pasados (ADMIN/HR), salida anticipada, horas trabajadas con redondeo por turno, feriados (acciones) y lecturas de `/marcar`, KPIs, Asistencia y calendario sobre lo publicado. El frontend está en la entrada siguiente
- [x] Reportes, analítica y exportaciones (ADR 008, B1-B4 y F1-F5): centro de analítica con 4 categorías (asistencia, horas Ley 16-92, costos nómina TSS y bitácora de auditoría), selector de pestañas accesible WAI-ARIA, barra de filtros con presets y validación de 366 días, 4 tarjetas de KPIs ejecutivos, comparativa horizontal por sucursal con `role="progressbar"`, modal D1 sanitizado (Ley 172-13), exportación CSV sanitizada contra Formula Injection (RFC 4180 + BOM UTF-8) e impresión formal membretada. QA aprobado en `docs/qa/reportes.md`.
- [x] Pre-nómina comercial, backend y frontend (ADR 006, B1-B6 y F1-F7): modelo Prisma, motor puro dominicano (Art. 138, 203, 204, 205, TSS e ISR), bloqueo con assertPeriodOpen, dashboard responsive, sábana de cálculo con tarjetas en móvil y tabla densa en escritorio, diálogos D1-D5 (crear periodo, novedades minutadas, cierre inmutable, exportación Banreservas/BHD/Popular/TSS y reapertura) y volantes transparentes con reglas `@media print` en A4/Carta. La pre-nómina adopta una interfaz mobile-first con cifras en `tabular-nums` y diálogo de novedades auditado con motivo obligatorio; el volante detalla haberes y deducciones legales (TSS, ISR, préstamos; sin descuentos por tardanza) eliminando elementos accesorios al imprimir. QA aprobado en `docs/qa/nomina.md`
- [x] Turnos por contrato y horario base (ADR 007, B1-B4 y F1-F4): proyección pura sin registros futuros redundantes, diálogo D3 rediseñado con vigencia indefinida o término condicional validado, distinción visual de excepciones y botón "Restablecer a turno contractual" en M1, y visualización del contrato en `/admin/empleados`. El diálogo D3 vincula la plantilla al contrato con casilla accesible "Por tiempo indefinido" marcada por defecto y selector nativo condicional de término; las excepciones manuales en la grilla muestran un distintivo sutil y permiten revertir al turno base desde el detalle de celda. QA aprobado en `docs/qa/turnos-recurrencia.md`
- [x] Configuración de empresa, políticas laborales y gobierno de usuarios (ADR 009, B1-B5 y F1-F6): shell interactivo con navegación segmentada WAI-ARIA, validación de RNC DGII en tiempo real, control dual de tolerancia, redondeo segmentado, radio cards de ISR y consentimiento Ley 172-13. La gestión de usuarios implementa salvaguarda Zero-Admin y diálogos modales nativos con medidor de fortaleza de contraseñas.
