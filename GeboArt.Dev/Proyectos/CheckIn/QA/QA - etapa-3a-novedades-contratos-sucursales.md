---
tags: [checkin, qa]
tipo: qa
etapa: 3A
version: 0.3.0
fecha: 2026-11-12
veredicto: APROBADO
ronda: 2
---
# QA - Etapa 3A: Novedades, contratos versionados y sucursales (v0.3.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · [[CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] · Dev: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - etapa-3a-backend|backend]], [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - etapa-3a-frontend|frontend]]

**Veredicto final: APROBADO (ronda 2).** La ronda 1 fue RECHAZADA (BUG-QA-1/2/3); las tres correcciones se verificaron de forma independiente (ver Ronda 2 al final). Las tablas y bugs de abajo son el historial de la ronda 1.

## Entorno y ejecución
- Rama `development`, HEAD e8d3a0a más Etapa 3A sin commitear. BD desechables locales `checkin_qa_3a_tmp`, `_tmp2`, `_tmp3` y `_tmp4` (todas borradas); `DATABASE_URL`/`DIRECT_URL` fijadas siempre en el comando. No se tocaron `checkin` ni `checkin_staging`; no se leyó `.env`.
- `prisma migrate deploy` desde cero: 16 migraciones aplicadas (M0 a M3). `migrate diff` contra `schema.prisma`: vacío.
- **M4 pendiente** (`prisma/pending/20261113030000_e3a_drop_legacy_contract`), solo en BD desechable: la guarda **aborta** con un colaborador activo con horario heredado sin tramo ("M4 abortada: 1 colaboradores activos...") y no borra columnas; con M3 completo aplica y `migrate diff` contra el schema sin los 3 campos queda vacío. Con M4 aplicada el cliente Prisma actual deja de funcionar: el runbook (mover carpeta, editar schema, `prisma generate`) es obligatorio en el mismo cambio.
- Oráculo M3 (integración del dev, 50 colaboradores x 14 meses): **0 diferencias**; M3 idempotente; lote de 200 en 2.2 s (CA-3.4.7, límite 15 s).
- Seed (`prisma db seed`) en BD desechable: 0 colaboradores sin `ServicePeriod`.
- `vitest` (sin BD): 2317 en verde, 34 omitidos; con BD desechable fresca (primer run): 2293 en verde (antes de mis pruebas). `test:flight` 5/5. `tsc` 0 errores. `eslint` 0 errores, 37 warnings (imports sin uso, p. ej. `AlertTriangle` y `Button` en `src/app/marcar/live-punch-card.tsx`). `next build`: compila y genera todas las rutas.
- Pruebas nuevas de QA (65 pruebas en 4 archivos; no se modificó código de producción): `tests/qa-3a-independent.test.ts` (sin BD), `tests/qa-3a-integration.test.ts`, `tests/qa-3a-payroll.integration.test.ts`, `tests/qa-3a-gaps.integration.test.ts` (estas tres exigen `CHECKIN_QA_DB_URL`, BD desechable propia porque ensucian la BD y rompen la guarda global de M3 si comparten `CHECKIN_TEST_DB_URL`).
- Contraste legal con el PDF del Código de Trabajo (pdftotext): Art. 75 (4 supuestos), Art. 76 (7/14/28 días y bordes), Arts. 77, 91 y 100 (48 h), Art. 88 (19 ordinales, el 18 es la condena y el 19 la falta de dedicación), Art. 90 (15 días y el ordinal 18), Art. 97 (14 ordinales, el 7 reducción de salario), Art. 232 y Art. 233. Sin diferencias.

## Tabla de verificación (criterio a criterio)
Test = prueba que lo cubre. `QA` = prueba independiente mía; `dev` = prueba del dev revisada; `lectura` = verificado leyendo código sin prueba automática.

| Criterio | Test asociado | Resultado |
|---|---|---|
| CA-3.1.1 modo con nota, auditado | dev `employment-surface.test.ts` + lectura de `updateContractModeAction` | CUMPLE |
| CA-3.1.2 empresas existentes y nuevas "Opcional" | QA integración (company por defecto `OPTIONAL`; reingreso en OPTIONAL sin contrato) | CUMPLE |
| CA-3.1.3 modo Obligatorio rechaza alta sin contrato | QA gaps `BUG-QA-1` | **NO CUMPLE** (el reingreso sí lo exige; el alta en `saveEmployee` no) |
| CA-3.1.4 Opcional: alta activa con periodo abierto, "Sin contrato" | QA gaps (evidencia) + payroll | CUMPLE |
| CA-3.1.5 / 3.1.6 advertencia con lista al pasar a Obligatorio; cambio inverso no toca contratos | dev `surfaces-3a` + lectura | CUMPLE (lectura) |
| CA-3.1.7 solo ADMIN cambia el modo | lectura (`updateContractModeAction`, rol releído) | CUMPLE (lectura) |
| CA-3.2.1 sin solapes (periodo, contrato, tramo) con EXCLUDE | QA integración `EXCLUDE sin solapes` (23P01 en contratos y tramos; periodos en dev) | CUMPLE |
| CA-3.2.2 / 3.2.5 nuevo tramo cierra el anterior en F2-1; 0 diferencias en reportes pasados | dev oráculo (50x14 meses) | CUMPLE |
| CA-3.2.3 cerrados no se reabren ni se extienden | QA integración `inmutabilidad en BD` (`EMPLOYMENT_CLOSED`, DELETE rechazado) | CUMPLE |
| CA-3.2.4 línea de tiempo con periodos, contratos y tramos | dev `surfaces-3a` | CUMPLE (render estático) |
| CA-3.2.6 / 3.2.7 contrato vencido en servicio (Art. 73); solo 3 modalidades | QA independiente (`art73Status` por dev + modalidades zod); lectura de `ContractDialog` | CUMPLE |
| CA-3.3.1 baja solo vía Novedad; no queda ruta que desactive sin Novedad | QA grep: `employee.update` con `active` solo en `reconcile`; dev `qa-3a-architecture`; QA flag OFF/ON | CUMPLE |
| CA-3.3.2 / 3.3.3 catálogo cerrado (15 tipos), datos por tipo, nota 5-500 | QA independiente (catálogo, ordinales 19/14, CHECK de nota en BD) | CUMPLE |
| CA-3.3.4 plazo 48 h y estados Por vencer / Vencida | QA independiente (`communicationDeadline`, `communicationState`) + integración (despido: +48 h exactas) | CUMPLE |
| CA-3.3.5 preaviso Art. 76 (0/7/14/28) | QA independiente (bordes 3 m, 6 m, 1 año) contra el PDF | CUMPLE |
| CA-3.3.6 bloqueo Arts. 75/232 (vacaciones, suspensión, embarazo, fuero) | QA integración (4 supuestos, `DESAHUCIO_PROTECTED`) | CUMPLE |
| CA-3.3.7 despido: causa Art. 88, caducidad Art. 90, protección Art. 233 exige autorización | QA independiente (ordinal 20 rechazado, 15 días) + integración (`AUTHORIZATION_REQUIRED`) | CUMPLE |
| CA-3.3.8 causa inmodificable tras comunicada | lectura: `ComplementInput` no admite causa; `updateTerminationComplementTx` rechaza | CUMPLE (lectura) |
| CA-3.3.9 solo datos complementarios, con nota y auditoría | dev `hito4.integration` + lectura | CUMPLE |
| CA-3.3.10 efectos todo-o-nada (periodo, contrato, tramo, turnos, E+1) | dev `tx.integration` + QA integración | CUMPLE |
| CA-3.3.11 E futura activo hasta E, inactivo en E+1 sin intervención | QA integración (reconcile con reloj inyectado: E activo, E+1 inactivo) | CUMPLE |
| CA-3.3.12 marcajes posteriores a E no se borran y se marcan | QA integración (`POST_TERMINATION`, conteo intacto) | CUMPLE |
| CA-3.3.13 sin relación vigente: login, marcaje, quiosco, invitación | QA integración `employedOn` (E+1 false; sin periodos cae a `active`; otro tenant) + lectura de `/api/punches`, `/api/kiosk/punch`, login, invite, `/marcar` | CUMPLE |
| CA-3.3.14 reportes de fechas <= E idénticos tras la Novedad | dev oráculo + lectura (proyección por tramos conserva pasado) | CUMPLE |
| CA-3.3.15 SUPERVISOR sin permiso | QA integración (`FORBIDDEN` registrar y anular) | CUMPLE |
| CA-3.3.16 Novedad pendiente rechaza otra; excepción Art. 82.2 | QA integración (`PENDING_NOVEDAD`); excepción por dev `tx.integration` | CUMPLE |
| CA-3.4.1 a 3.4.3 lote: 1-200, solo 5 tipos permitidos, acta común o individual | QA independiente (`BATCHABLE_TYPES`) + integración (`TYPE_NOT_BATCHABLE`, `BATCH_LIMIT` con 0 y 201) | CUMPLE |
| CA-3.4.4 / 3.4.5 vista previa Apto/Bloqueado y confirmación deshabilitada | dev `employment-components.test` (render estático) | CUMPLE (sin prueba de interacción) |
| CA-3.4.6 N Novedades y N auditorías; si falla una, ninguna | QA integración (rollback: mismo conteo, colaborador sigue activo) + dev (200 en 2.2 s) | CUMPLE |
| CA-3.4.7 lote de 200 en <= 15 s | dev integración: 2.2 s (flag apagado) | CUMPLE |
| CA-3.5.1 a 3.5.4 reingreso: periodo nuevo, contrato en Obligatorio, "Sin contrato" en Opcional, I > E | QA integración (`REHIRE_DATE`, `CONTRACT_REQUIRED`, contratos previos sin cambios, 2 periodos) | CUMPLE |
| CA-3.5.5 antigüedad desde cero, historial visible | QA integración (2 periodos) | CUMPLE |
| CA-3.5.6 biometría: < 12 meses y consentimiento vigente se conserva | QA independiente (`rehireBiometricDecision`: borde 12 meses, consentimiento revocado, sin plantilla) | CUMPLE |
| CA-3.5.7 PIN se conserva; BYOD revocados no se restablecen | lectura de `rehireTx` y `previewRehire` | CUMPLE (lectura) |
| CA-3.5.8 reingreso en lote todo-o-nada | dev `hito4.integration` | CUMPLE |
| CA-3.5.9 sucursal anterior inactiva: exige activa | QA integración (`BRANCH_INACTIVE` en reingreso) | CUMPLE |
| CA-3.20.1 anulación: (a) solo desahucio, despido y dimisión sin depósito; (b) 48 h | QA independiente (matriz por tipo y bordes 47/49 h) + integración (despido sin depósito anulable a +10 días; con depósito no; mutuo acuerdo no) | CUMPLE |
| CA-3.20.2 / 3.20.3 anulación visible con usuario y nota; estado previo restaurado; "nunca existió" | QA integración (`ANNULLED`, colaborador reactivado) + dev `tx.integration` | CUMPLE |
| CA-3.20.4 anulación con fecha pasada restaura turnos y marcajes | QA integración (marcaje restaurado) + dev | CUMPLE |
| CA-3.20.5 anulación de lote: solo la del colaborador, una nota, N auditorías | dev `hito4.integration` | CUMPLE |
| CA-3.20.6 solo ADMIN y HR anulan | QA integración (`FORBIDDEN` SUPERVISOR) | CUMPLE |
| CA-3.6.1 Reporte: filtros y columnas (colaborador, cédula, tipo, **causa**, fecha efectiva, quién inicia, **fecha límite**, **fecha de depósito**, estado, nota, usuario) | lectura de `novedades-report.tsx`; la tabla omite causa y fecha de depósito | **NO CUMPLE** |
| CA-3.6.2 CSV con las mismas filas y columnas | lectura de `novedadesCsv`: solo 9 columnas (sin causa, quién inicia, límite, depósito, nota, usuario) | **NO CUMPLE** |
| CA-3.6.3 "Por vencer" y "Vencida" | QA independiente (`communicationState`) | CUMPLE |
| CA-3.7.1 / 3.7.2 bajas previas LEGACY, completables una vez; 0 inactivos sin Novedad | dev oráculo M3 + guarda "inactivos sin novedad" de M3 (verificada: aborta con inactivos huérfanos) | CUMPLE |
| CA-3.8.1 a 3.8.4 desactivar: nota, N colaboradores bloquean, supervisores bloquean, última activa | QA integración (`BRANCH_HAS_ACTIVE_EMPLOYEES`, `LAST_ACTIVE_BRANCH`, `FORBIDDEN` HR y SUPERVISOR, auditoría) | CUMPLE |
| CA-3.8.5 selectores sin sucursales inactivas | lectura (`listBranchOptions`) + dev `surfaces-3a-ops` | CUMPLE (UI); servidor de alta: ver BUG-QA-2 |
| CA-3.8.6 marcaje en sucursal inactiva rechazado | QA integración (`branchIsActive`) + lectura de `/api/punches` y quiosco | CUMPLE |
| CA-3.8.7 dispositivos suspendidos, sin QR/OTP de emparejamiento | QA integración (quiosco `suspendedAt`) + lectura de `devices/pair` y `token`; BYOD no se suspende (se bloquea por la sucursal del colaborador) | CUMPLE con observación O-1 |
| CA-3.8.8 / 3.8.9 historial y marcajes pendientes visibles | lectura (consultas de Asistencia y reportes sin filtro `branch.active`) | CUMPLE (lectura) |
| CA-3.8.10 solo ADMIN (HR y SUPERVISOR "Sin permiso") | QA integración | CUMPLE |
| CA-3.9.1 / 3.9.2 reactivar con nota: selectores, dispositivos suspendidos vuelven | QA integración (`reactivatedDevices` 1; `branchIsActive` true; 2 auditorías) | CUMPLE |

### ADR 020 (invariantes, flags, nómina, seguridad)
| Requisito | Test asociado | Resultado |
|---|---|---|
| §4.6 factores 23.83 / 11.91 / 5.5, versión `RD-prorrateo@2026-11` | QA independiente + payroll integración | CUMPLE |
| Q8 ejemplos 1-12 (dev) y recálculo a mano con importes propios | QA: 18 000 x 7 d / 23.83 = 5 287.45; 12 000 quincenal x 6 d / 11.91 = 6 045.34; 9 000 semanal x 3 d / 5.5 = 4 909.09 y x 3.5 = 5 727.27; tope; half-up exacto (1.65 x 0.05 / 5.5 = 0.02); e2e `createPayrollPeriod`: 24 000 baja el 11/11 (8 días) = 8 057.07 y 12 000 quincenal 5 días = 5 037.78 | CUMPLE (coincide al centavo con mi cálculo manual) |
| Q8-7 flag OFF paga completo con `partialPeriod=true`; snapshot (`prorationApplied`, `dayFactor`, versión) | QA payroll integración | CUMPLE |
| I-NP-1/2/8, Q8-10/11: periodo completo sin marcajes: asalariado nominal con aviso `MISSING_PUNCHES`, HOURLY 0, sin descuentos; el cierre exige confirmar con nota | QA payroll integración (cierre sin confirmar rechazado; con nota cierra) | CUMPLE |
| Retiro de `LATE_DEDUCTION` / `lateDeduction` / `lateDeductionTotal` | QA grep: 0 apariciones en `src/` y schema; solo minutos informativos en reportes de asistencia (I-NP-3) | CUMPLE |
| Copia de UI I-NP-1..8 (sin multa, sanción, descuento, rebaja) | QA grep de `components/employment|payroll`, `empleados`, `nomina`, `sucursales`, `configuracion`, `kiosk`, `marcar`: solo deducciones de ley; dev `surfaces-3a` | CUMPLE |
| I-NP-4: toda Novedad con actor humano | CHECK en BD (QA: rechaza `createdById` nulo con catálogo vigente) | CUMPLE |
| Q10 flags: OFF solo `UNCLASSIFIED` individual y lote, resto `FEATURE_DISABLED`; ON: `UNCLASSIFIED` rechazado | QA integración | CUMPLE |
| Flags apagados por defecto en producción; ON en dev/staging | QA independiente (`resolveFlag`) | CUMPLE |
| Q9 salud por rol (ADMIN sin concesión, con concesión, retirada, HR, SUPERVISOR, SUPER_ADMIN, colaborador) en payload, auditoría | QA independiente (matriz) + integración (registro `FORBIDDEN`, otro tenant `NOT_FOUND`) | CUMPLE (payload, CSV, auditoría); UI de auditoría no existe |
| §7.2 cifrado AES-256-GCM, solo por entorno | QA independiente (IV aleatorio, texto no legible, alteración detectada, sin clave no cifra) + integración (BD: `PHYSICAL/MENTAL` y `supportRef` no aparecen en `sensitiveDetailsEnc`, `details` ni `AuditLog`); `NOVEDAD_ENCRYPTION_KEY` solo en `.env.example` y `process.env` | CUMPLE |
| Auditoría inmutable | QA grep: ningún `auditLog.update/delete` en `src/`; triggers de cierre en periodos, contratos y tramos | CUMPLE (por convención de aplicación; no hay trigger sobre `AuditLog`) |
| Cron `/api/internal/employment/reconcile` | QA independiente: 401 sin `CRON_SECRET`, sin cabecera y con secreto erróneo; 200 con el correcto | CUMPLE |
| CSV con neutralización de fórmulas y RFC 4180 | QA independiente (`= + - @`, comillas) | CUMPLE |
| Concurrencia STALE (quickSave y lote) | dev `turnos/actions.test.ts` (STALE sin escritura) + QA integración | CUMPLE (`expectedEmploymentVersion` es opcional en quickSave) |
| ADR 010 multi-tenant: `companyId` en consultas nuevas | QA revisión de `src/lib/employment`, `branches`, `auth/health-access`: todas filtran `companyId`; las que filtran por id (`contrato`, `device`, `reconcile`) derivan de filas ya acotadas o del cron global por diseño; QA integración con otro tenant en registrar, anular y guardas | CUMPLE |
| Regresión 0.2.1 a 0.2.5 (feriados, DAILY, redondeo sin recorte, nómina con bajas) | suite completa en verde (2317), incluidos `qa-devfix-021 a 025` | CUMPLE |
| Seeds con `ServicePeriod` | QA: `prisma db seed` en BD desechable, 0 colaboradores sin periodo | CUMPLE |
| Accesibilidad por lectura (WCAG 2.1 AA) | `Dialog` nativo (foco atrapado, Escape, `aria-labelledby`, confirmación de descarte `alertdialog`), `SlideDrawer` con `role=dialog`, `aria-modal`, trampa de Tab y retorno de foco, `Tabs` y `SegmentedFilter` con flechas y `tabIndex` móvil, `StepIndicator` con `aria-current` y anuncio, tablas con `scope`, casillas con texto `sr-only`, objetivos de 44 px | CUMPLE (lectura); lector de pantalla, 360 px y contraste no medidos |

## Bugs encontrados
**BUG-QA-1 · Importante · CA-3.1.3.** El alta de colaborador no respeta el modo "Obligatorio".
- Pasos: empresa con `contractMode = REQUIRED`; `saveEmployee` con datos válidos y sin contrato.
- Esperado: rechazo "Esta empresa exige contrato" y 0 registros. Obtenido: "Empleado creado", periodo abierto y 0 contratos (solo `rehireTx` aplica la regla; `saveEmployee`/`openInitialServicePeriod` no consultan `contractMode`, y el ADR B8 pedía crear el contrato).
- Prueba: `tests/qa-3a-gaps.integration.test.ts` (`it.fails`; cambiar a `it` al corregir).

**BUG-QA-2 · Importante · P12 y CA-3.8.5/3.8.6 (servidor).** `saveEmployee` acepta una sucursal inactiva.
- Pasos: sucursal inactiva; `saveEmployee` con ese `branchId` (petición manipulada, la UI no la ofrece).
- Esperado: rechazo (las altas y reingresos requieren sucursal activa). Obtenido: colaborador creado en la sucursal inactiva; `assertBranch` solo comprueba existencia en la empresa (sin `active: true`).
- Prueba: `tests/qa-3a-gaps.integration.test.ts` (`it.fails`).

**BUG-QA-3 · Importante · CA-3.6.1 y CA-3.6.2.** La tabla del Reporte de Novedades omite Causa y Fecha de depósito, y el CSV solo exporta 9 columnas (Número, Colaborador, Cédula, Código, Lote, Tipo, Fecha efectiva, Estado, Comunicación).
- Esperado: CSV con las mismas columnas del reporte, incluidas causa, quién inicia, fecha límite, fecha de depósito, nota y usuario, siempre proyectadas por rol (ADR §7.1: "solo lleva las columnas de CA-3.6.1"). Obtenido: faltan esas columnas; "mismas filas y columnas" no se cumple.

**M-1 · Menor.** `m3-oracle.integration.test.ts` ("idempotente: una segunda ejecución no cambia nada") usa el tiempo límite de 5 s por defecto; con las demás pruebas de BD en paralelo tarda 6.2 s y falla (pasa aislada en ~2 s). Poner `{ timeout: 30_000 }`.
**M-2 · Menor.** Q6 incompleto: la tabla "Referencia Técnica de Funciones y Hooks" del README no incluye ninguna función de la 3A (`registerTerminationTx`, `proratedSalary`, `projectNovedadForRole`, `deactivateBranchTx`, `useServerData`, etc.).
**M-3 · Menor.** 37 warnings de eslint, entre ellos imports sin uso añadidos en archivos de la 3A (`live-punch-card.tsx`).

## Observaciones (no bloquean)
- **O-1:** CA-3.8.7 dice "todos los dispositivos"; solo se suspenden los quioscos. Los BYOD no marcan igual porque `/api/punches` rechaza `BRANCH_INACTIVE` por la sucursal del colaborador. Confirmar que es lo deseado.
- **O-2:** el dictamen del abogado dice que el plazo de 48 h que vence en día no laborable se prorroga a la primera hora hábil; el sistema solo avisa y no prorroga (consistente con la Spec P17, "validar con asesor legal"). Alinear la copia de la advertencia con el dictamen.
- **O-3:** el dictamen menciona "destrucción de la llave al vencer el plazo de conservación" (5 años); no hay trabajo de retención en la 3A. Debe entrar al backlog.
- **O-4:** sin jsdom no hay pruebas de interacción (pasos del diálogo, descarte con confirmación, sondeo del quiosco, `useServerData`); la accesibilidad con lector de pantalla, 360 px y contraste (UX Q5) queda sin medir.
- **O-5 (no verificable aquí):** `set_config` contra el pooler de Supabase (P-ADR-15, staging inalcanzable), rendimiento del reporte con 12 meses (Q4), CR-A, validación del abogado en producción y ratificación del dueño: son las compuertas §8.5, previas a activar los flags.
- Las pruebas de integración del dev y las mías dejan datos: usar siempre una BD desechable nueva por ejecución.

## Veredicto
**RECHAZADO.** Los CA-3.1.3, 3.6.1 y 3.6.2 no se cumplen (un criterio sin cumplir cuenta como FALLA) y el servidor acepta altas en sucursales inactivas. Todo lo demás verificado (Novedades, anulación, lotes, reingreso, contratos sin solapes, sucursales, prorrateo con recálculo a mano, salud y cifrado, flags, cron, tenants, regresión 0.2.x, migraciones M0-M4 y oráculo con 0 diferencias) cumple. Al volver de dev: cambiar a `it` los dos `it.fails`, corregir M-1 y re-ejecutar; la actualización del README (secciones y tabla de Referencia Técnica, M-2) se hará en esa validación.


---
# Ronda 2 (2026-11-12): verificación de las correcciones

## Entorno
- BD Postgres local desechables nuevas `checkin_qa3a_r2_a/b/c_<hora>` (`DATABASE_URL` y `DIRECT_URL` fijadas siempre; `CHECKIN_TEST_DB_URL` = a, `CHECKIN_QA_DB_URL` = b y c). Línea "Datasource" comprobada antes de aplicar. `migrate deploy` desde cero: 16 migraciones; `migrate diff` contra `schema.prisma`: vacío (a y b). Las tres BD borradas al terminar; no se tocaron `checkin` ni `checkin_staging`; no se leyó `.env`.
- `vitest` completo con BD: 159 archivos, **2368 en verde**, 2 omitidos (flight, por diseño), 0 fallas; sin BD: 2327 en verde, 43 omitidos. `tests/qa-3a-gaps.integration.test.ts`: 6 `it` normales, **cero `it.fails`** en `src/` y `tests/`. `test:flight` 5/5. `tsc` 0 errores. `eslint` 0 errores y **4 avisos** (antes 37; ya no hay imports sin uso, quedan `<img>` y `window.location` ajenos a la 3A). `next build` compila y genera 41 páginas.
- Pruebas nuevas de la ronda: `tests/qa-3a-r2.test.ts` (3, sin BD) y `tests/qa-3a-r2.integration.test.ts` (6, BD desechable). Importes y datos propios; no se tocó código de producción.

## Verificación de correcciones
| Hallazgo / criterio | Test asociado (propio) | Resultado |
|---|---|---|
| BUG-QA-1 · CA-3.1.3 alta en Obligatorio sin contrato rechaza ("Esta empresa exige contrato") y 0 registros; con contrato crea colaborador + periodo + contrato (inicio = ingreso, nota, descripción) | r2.integration `CA-3.1.3` (conteos antes/después de empleados, periodos y contratos) | OK |
| Contrato inválido en el alta (término fijo anterior al ingreso, obra sin descripción, modalidad inexistente) revierte todo | r2.integration `contrato inválido` | OK |
| CA-3.1.4 modo Opcional: sin contrato = periodo abierto y 0 contratos; término fijo válido guarda `agreedEndDate`, nota por defecto cumple el CHECK | r2.integration `Opcional` | OK |
| Edición en Obligatorio no exige ni crea contrato; el bloque "Contrato inicial" no se renderiza al editar | r2.integration `edición` + lectura (`!employee &&`) + dev `surfaces-3a` | OK |
| Formulario: "Contrato inicial (obligatorio/opcional)", `contractModality` requerido solo en Obligatorio, campos condicionales (término, obra), nota | lectura de `employee-form.tsx` + dev `surfaces-3a` (render estático) | OK |
| BUG-QA-2 · alta en sucursal inactiva rechazada; sucursal ajena "inválida"; edición que conserva la inactiva válida, que se mueve a una inactiva rechazada | gaps (`BUG-QA-2`, edición) + r2.integration `sucursal` | OK |
| quickSave a inactiva `BRANCH_INACTIVE` (conservar la actual vale); CHANGE_BRANCH a inactiva `BRANCH_INACTIVE` sin cambiar el colaborador y a activa sí | r2.integration `sucursal` | OK |
| Reingreso con sucursal inactiva | ronda 1 `BRANCH_INACTIVE` (qa-3a-integration, sigue en verde) + lectura `tx-lifecycle.ts:256` | OK |
| Formulario de edición conserva la sucursal inactiva actual (`formBranchesFor`, "(Inactiva)") para no vaciarla al guardar | lectura de `collaborators-table.tsx` | OK |
| BYOD bloqueado por la sucursal del colaborador (`/api/punches` `BRANCH_INACTIVE`, auditoría `branch_inactive`); quiosco por `kiosk-device` | lectura + qa-3a-integration `branchIsActive` | OK (O-1 cerrada) |
| BUG-QA-3 · CA-3.6.2 CSV: 15 columnas (Número, Colaborador, Cédula, Código, Lote, Tipo, Causa, Quién inicia, Fecha efectiva, Fecha límite, Depósito, Estado, Comunicación, Nota, Usuario), mismas filas que el reporte | r2.test (cabecera exacta) + r2.integration (filas = 1 + filas del reporte) | OK |
| CSV: neutralización `= + - @`, comillas RFC 4180 (en nota, usuario, nombre) | r2.test + r2.integration (`'=HYPERLINK...`, `'=cmd...`, ninguna celda inicia con `=`) | OK |
| CSV: salud sin autorización (ADMIN sin concesión y HR sin concesión) sin MENTAL, referencia clínica, nota ni tipo interno; solo tipo genérico y fecha; con concesión aparece la nota pero nunca la referencia clínica cifrada; SUPERVISOR `FORBIDDEN`; sin filas de otra empresa | r2.integration `CSV y reporte por rol` | OK |
| BUG-QA-3 · CA-3.6.1 tabla: 12 columnas (Colaborador, Cédula, Tipo, Causa, Fecha efectiva, Quién inicia, Límite, Fecha de depósito, Estado, Nota, Usuario, Lote) + acciones; Causa "Reservado" en fila restringida; nota "Datos reservados a Gestión Humana" | lectura de `novedades-report.tsx` + dev `surfaces-3a` (`REPORT_COLUMNS`) | OK |
| CA-3.6.1 filtros (fechas, tipo, sucursal, estado, comunicación, lote, inactivas) | lectura | OK |
| O-2 chip del plazo de 48 h: copia única `NON_WORKING_DEADLINE_NOTICE` ("se prorroga a la primera hora hábil; CheckIn solo avisa"), sin duplicados en `src/` y el chip la usa por defecto | r2.test (rastreo de la frase en todo `src/`) + lectura de `legal-deadline-chip.tsx` y `queries.ts` | OK |
| M-1 timeout `m3-oracle` | suite completa en paralelo con 3 BD: `m3-oracle` 4/4 (11.6 s), 0 fallas | OK |
| M-2 README: funciones de la 3A en la tabla de Referencia Técnica | lectura + fila añadida por QA (`useServerData`, `LegalDeadlineChip`, `NON_WORKING_DEADLINE_NOTICE`, `causeLabelOf`) en README del repo y canónico | OK |
| M-3 avisos de eslint | `eslint`: 0 errores, 4 avisos no relacionados | OK |

## Regresión
| Área | Resultado |
|---|---|
| 0.2.1 a 0.2.5 (`qa-devfix-021..025`, feriados, DAILY, redondeo) | OK (suite completa en verde) |
| Prorrateo Q8 y factores 23.83/11.91/5.5 con importes propios (`qa-3a-payroll.integration`, `qa-3a-independent`) | OK, 5 287.45, 6 045.34, 4 909.09 y 5 727.27 sin cambios |
| Oráculo M3 (50 x 14 meses, 0 diferencias), idempotencia, lote de 200 | OK |
| Q9 por rol (matriz de salud, payload, CSV, auditoría) | OK |
| `companyId` en consultas nuevas (`listNovedades`, `createInitialContract` usa la empresa de la sesión, `assertBranch` y quickSave/CHANGE_BRANCH acotan por empresa; sucursal ajena rechazada en prueba) | OK |

## Bugs de la ronda 2
Ninguno bloqueante. Observaciones menores (no bloquean):
- **O-6 (UI, menor):** tras crear un colaborador, `EmployeeForm` remonta el `<form>` por `key`, pero el estado `contract` (modalidad y datos) sigue en memoria, de modo que el siguiente alta conserva visible la modalidad anterior. Es visible para el usuario, no se envía nada oculto; conviene reiniciarlo en el próximo ajuste.
- O-3, O-4 y O-5 de la ronda 1 siguen vigentes (retención de la llave de cifrado, pruebas de interacción sin jsdom, compuertas §8.5 previas a activar flags).

## Veredicto final (ronda 2)
**APROBADO.** BUG-QA-1, BUG-QA-2 y BUG-QA-3 corregidos y verificados con pruebas propias; los `it.fails` ahora son `it` y pasan; M-1, M-2 y M-3 resueltos; CA-3.1.3, 3.6.1 y 3.6.2 pasan a OK y no hay regresión (2368 pruebas en verde, tsc, eslint sin errores, build, `migrate deploy` desde cero y `diff` vacío). Pasa al code-reviewer.
