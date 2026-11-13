---
tipo: implementacion
proyecto: CheckIn
etapa: 3A
version: 0.3.0
fecha: 2026-11-12
tags: [checkin, dev, etapa-3a, frontend]
---
# Dev: Etapa 3A frontend (F1 a F12, v0.3.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - etapa-3a-novedades-contratos-sucursales|UX 3A]] · Backend: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Dev - etapa-3a-backend|Dev 3A backend]]

Estado: **hito frontend casi completo, sin commits.** vitest 2267 en verde (11 omitidos de integración sin BD), test:flight 5/5, tsc 0 errores, eslint 0 errores. No se ejecutó `next build` ni E2E; no se leyó `.env`.

## Hecho
- **F1** `SlideDrawer` con `useId`; extracciones `NoteField`, `StepIndicator`, `SegmentedFilter` y nuevo `Tabs`. `Dialog` gana `dirty` (confirmación inline al descartar cambios, Q8) y `busy` (bloquea el cierre en un envío). `useServerData` (lecturas de server actions sin `setState` síncrono en efectos; exigido por la regla `react-hooks/set-state-in-effect`).
- **F2** pestaña "Personal y contratos" (`contract-mode-tab.tsx`): tarjetas radio, nota, diálogo de advertencia CA-3.1.5 con lista, HR de solo lectura; `/admin/configuracion?tab=users` abre la pestaña.
- **F3** ficha `/admin/empleados/[id]` (página + `employee-file-view`, `employment-loaders.loadEmployeeFile`): cabecera de estado, Bento, alerta Art. 73, `EmploymentTimeline` y pestañas; el supervisor solo lee y solo ve su sucursal; 404 con mensaje del UX.
- **F4** `NovedadDialog` (3 pasos, modo registrar y modo completar causa), `NovedadTypePicker`, campos dirigidos por datos del Anexo A, `NoticePanel`, `ProtectionNotice` (bloqueo Art. 75), `LegalDeadlineChip`, `EffectsSummary`. Flag apagado: un solo tipo "Baja sin causa clasificada" con el aviso de §2.4 y sin paneles legales.
- **F5** tabla de Colaboradores: casilla 44 px, barra de lote (límite 200, selección mixta), `BulkNovedadDialog` y `BulkPreviewTable` (incluye UNCLASSIFIED, acta común o por colaborador); botón heredado reemplazado por "Registrar novedad" y "Reingresar"; estados "En preaviso hasta", "Inactivo desde", "Baja sin causa clasificada", "Sin contrato"; filtros nuevos; "Incluir inactivas"; eliminar con historial redirige a la novedad. `employee-row.tsx` perdió el botón heredado.
- **F6** `RehireDialog` (individual y lote) y `ContractDialog` (ruta Art. 73, solo 3 modalidades, sin edición de cerrados).
- **F7** `NovedadCard`, `NovedadDetailDrawer`, `NovedadDetailHost` (elegibilidad de anulación por vista previa), `AnnulDialog` (individual y lote), `ComplementDialog`, completar causa.
- **F9** Sucursales: filtro segmentado (Activas por defecto), badges Activa/Inactiva desde, `BranchDeactivateDialog` (única activa, bloqueado con reasignación por `bulkProcessShifts CHANGE_BRANCH`, confirmar) y `BranchReactivateDialog`; Dispositivos: estado "Suspendido" y emparejar solo con sucursales activas; Quiosco: `KioskBranchInactive` (403 reversible, sin cámara ni PIN, sondea `/api/kiosk/session` y se recupera solo), `page.tsx` ya no manda al emparejamiento cuando el bloqueo es reversible, `terminal-view` mapea `BRANCH_INACTIVE`, `DEVICE_SUSPENDED`, `NO_EMPLOYMENT` y `EMPLOYEE_INACTIVE`; `/marcar` mapea `NO_EMPLOYMENT` y `BRANCH_INACTIVE` (`rejection-text.ts`).
- **F10** Reporte de Novedades en `/admin/reportes/novedades` (enlace desde el centro de reportes): Bento como filtros rápidos, filtros completos, tabla, selección por lote para anular, CSV; solo ADMIN y HR.
- **F11** `attendance-warnings-panel` (insignia "Periodo parcial" con días ordinarios y factor, avisos por fecha), integrado en la tabla y tarjetas de nómina, el desglose y el diálogo de cierre (casilla y nota con HOURLY); el diálogo de ajustes enlaza al Reporte de asistencia. La pestaña Tardanzas y el renglón del volante ya los había retirado backend (B14).
- **F12** `HrAccessCard` en Usuarios administrativos: "Asignarme Gestión Humana" y "Retirar mi acceso" con confirmación Ley 172-13, lista con badge de concesión vigente. Cabecera "Accediendo como Gestión Humana" en el detalle de Novedades de clase SALUD.
- **F8 parcial** Turnos: modal sin la casilla de activo (estado de solo lectura y "Dar de baja (registrar novedad)" que cierra el modal y abre la Novedad), `active` ya no se envía a `quickSave`, enlace a la ficha para el horario base con fecha de vigencia, casillas de inactivos deshabilitadas y fuera de "Seleccionar todos".
- Ajuste de tests existentes: mocks de `employment-actions` en tablas de Colaboradores y Sucursales; `qa-devfix-022-qa` (insignia ahora "Periodo parcial").

## Tests añadidos (Q9 por superficie)
- `src/components/employment/employment-components.test.tsx` (28): fechas, construcción de `details`, chip de plazo, selector de tipos por flag y rol, historial, tarjeta y detalle de Novedades (HEALTH autorizado y no autorizado), anulación, diálogos, vista previa de lote y paneles.
- `src/app/admin/empleados/surfaces-3a.test.tsx` (22): matriz Q9 de la proyección para el cliente (ADMIN sin concesión, con concesión, con concesión retirada, HR, SUPERVISOR, SUPER_ADMIN, colaborador) sin filtración en el payload, ficha, tabla de Colaboradores, Personal y contratos, concesión HR, Reporte, y auditoría de copia contra I-NP-1..8 (sin descuento, multa, sanción ni rebaja; sin `localStorage` ni HTML sin sanear).
- `src/app/admin/surfaces-3a-ops.test.tsx` (18): Sucursales, diálogos, Dispositivos, quiosco bloqueado, mensajes de `/marcar`, cierre de nómina con avisos, insignia parcial y componentes base.
- Límite: el proyecto no tiene jsdom ni Testing Library, así que las pruebas son de renderizado estático y funciones puras; los flujos interactivos (pasos del diálogo, descarte con confirmación, sondeo del quiosco) no tienen prueba de interacción.

## Pendiente
1. **F8 resto** (depende de B5 y de `src/lib/shifts`): celdas `NO_EMPLOYMENT` y marcador "Último día" en la grilla, columna Estado con "En preaviso hasta" y filtro "En preaviso", "Vigente desde" dentro del modal (hoy se hace en la ficha), "Horario cerrado el dd/mm" para inactivos.
2. Accesibilidad: verificación manual con lector de pantalla, 360 px y contraste (Q5); no se midió.
3. `next build` y revisión visual en navegador.
4. Auditoría y eventos como superficie de UI (no existen pantallas).

## Solicitudes a backend (no se editó `src/lib/**`, `prisma/**` ni `src/app/api/**`)
1. `previewRehireBatchAction` (vista previa por fila del reingreso en lote: fecha mínima, sucursal inactiva, biometría y dispositivos). Hoy el lote solo identifica al colaborador que falla por el error todo-o-nada. **[ATENDIDA en backend hito 4]**
2. `listNovedadesAction`: las filas no traen cédula, usuario que registró, número de lote, `noticeDaysLegalMin` ni datos de anulación; el reporte muestra Código en lugar de Cédula y el detalle abierto desde el reporte omite esos campos. La ficha los resuelve con su propio lector (`employment-loaders.ts`). **[ATENDIDA en backend hito 4]**
3. `week-view` / `CollaboratorShiftRow`: exponer `employmentVersion`, estado de servicio (preaviso, inactivo desde), fecha de inicio del tramo y fechas sin relación laboral por colaborador para completar F8; `quickSaveCollaboratorAndSchedule` debería aceptar `effectiveFrom` y `expectedEmploymentVersion` y rechazar (o ignorar) `active`, `isIndefinite` y `contractEndDate` (hoy el `.strict()` aún los admite). **[ATENDIDA en backend hito 4]**
4. `previewTermination`: `effects.exceptionsToRemove` es siempre 0; mostrar el conteo real de excepciones manuales. **[ATENDIDA en backend hito 4]**
5. Mensaje de login y `NO_EMPLOYMENT_MESSAGE` (`src/lib/employment/guards.ts`): añadir "Si crees que es un error, comunícate con Recursos Humanos." para igualar el UX. **[ATENDIDA en backend hito 4]**
6. Reporte de Novedades como quinta categoría del centro de reportes requiere ampliar `ReportCategory` en `src/lib/domain/reports-engine.ts`; mientras tanto vive en `/admin/reportes/novedades`. **[ATENDIDA: queda en su ruta propia; ReportCategory sin ampliar]**
7. Modo de contrato: la UX pide "Último cambio: fecha, usuario y nota" y no hay lector; también `listHrGrants` no devuelve la nota de la concesión. **[ATENDIDA en backend hito 4]**
8. `deleteBranch` sigue sin respetar la invariante "al menos una sucursal activa" desde la UI de eliminar (el diálogo de desactivar sí la respeta). **[ATENDIDA en backend hito 4]**

## Cierre del frontend 3A (tras el hito 4 de backend)
- **F8 completo:** grilla con celdas "Sin relación laboral" (no interactivas) y marcador "Último día" a partir de `service.periods` (`turnos/service-cells.ts`), badge "En preaviso hasta" en fila y columna Estado, filtro "En preaviso"; el modal envía `effectiveFrom` ("Vigente desde", por defecto max(lunes, hoy)) y `expectedEmploymentVersion`, ya no envía `active`, `isIndefinite` ni `contractEndDate`, y ante STALE avisa y recarga.
- **Datos conectados:** Reporte de Novedades con cédula, registró, lote y datos de anulación (solo en filas visibles: una Novedad de clase SALUD sin autorización no muestra quién la registró ni la nota de anulación); reingreso en lote con `previewRehireBatchAction` (biometría, dispositivos, quitar bloqueados, contrato obligatorio); "Último cambio" del modo de contrato (`getContractModeInfoAction`, solo ADMIN); nota de la concesión HR.
- **Verificación:** vitest 2280 en verde (15 omitidos sin BD), test:flight 5/5, tsc 0, eslint 0 errores, `next build` compila y genera las rutas sin variables adicionales. Pruebas puras nuevas: `service-cells.test.ts`.
- **Límites:** sin jsdom, no hay pruebas de interacción (descarte con confirmación, sondeo del quiosco, `useServerData`); queda la revisión manual de accesibilidad y visual. Las solicitudes a backend 1 a 8 quedan atendidas.
