# ADR 002: shell modular del panel

Fecha: 2026-10-12 · Estado: propuesto · Spec: `docs/specs/panel-modular.md`

## Decisión
Reemplazar el marco de `src/app/admin/layout.tsx` por un shell de aplicación (sidebar + topbar + barra inferior móvil) reutilizando tokens y componentes de ADR 001. Sin cambios de schema ni de API.

## Estructura
```
src/lib/admin/modules.ts         # catálogo de módulos: href, label, icon key, roles, status (live|soon), resumen
src/lib/admin/modules.test.ts    # visibilidad por rol, activo por ruta
src/lib/admin/dashboard.ts       # funciones puras: KPIs, en vivo, serie 14 días (entrada: empleados + marcajes recientes + conteos diarios)
src/lib/admin/dashboard-queries.ts # dailyAttendance(): serie agregada en Postgres (server-only)
src/lib/admin/dashboard.test.ts
src/app/admin/layout.tsx         # server: requireRole, arma módulos visibles + datos de usuario/empresa, Suspense
src/app/admin/shell/sidebar.tsx  # client: usePathname para activo
src/app/admin/shell/bottom-nav.tsx  # client: 4 ítems + hoja "Más" (<dialog>)
src/app/admin/shell/user-card.tsx   # avatar, nombre, rol y Salir (sidebar y hoja "Más")
src/components/ui/theme-toggle.tsx  # P1: Sistema/Claro/Oscuro en localStorage + script inline
src/app/admin/page.tsx           # Dashboard (server, Suspense por bloque)
src/app/admin/dashboard/*.tsx    # KpiCard, LiveList, AttentionList, AttendanceChart (barras CSS, sin librería)
src/app/admin/asistencia/page.tsx  # mueve la lista actual (punch-table.tsx)
src/app/admin/{turnos,nomina,reportes,configuracion}/page.tsx + coming-soon.tsx
```
`src/lib/admin/nav.ts` se sustituye por `modules.ts` (mismo rol de solo presentación).

## Contratos
```ts
type ModuleStatus = "live" | "soon";
interface AdminModule { href: string; label: string; icon: IconKey; roles: Role[]; status: ModuleStatus; mobilePrimary?: boolean; summary?: string; features?: string[] }
modulesFor(role: Role): AdminModule[]
isActive(href: string, path: string): boolean   // "/admin" exacto; resto por prefijo

interface DashboardInput { now: Date; activeEmployees: {id; name; branch}[]; punches: {employeeId; type; status; occurredAt; deferred; flags}[]; dailyCounts: {date; count}[] } // punches: 24 h + pendientes 7 días
computeKpis(i): { present; onBreak; notPunchedToday; pending; deferredToday; active }
liveList(i): { employeeId; name; branch; status: WorkStatus; last: {type; at} }[]   // usa deriveWorkStatus (ADR 001)
attendanceSeries(now, dailyCounts, days=14): { date: string; count: number; today: boolean }[] // rellena con ceros
```
Consultas (en `page.tsx`, filtro `companyId` + `branchId` si SUPERVISOR): empleados activos (id, nombre, sucursal); marcajes no rechazados de las últimas 24 h más los `PENDING` de 7 días con `select` mínimo (índice `[companyId, occurredAt]`); y la serie con `dailyAttendance()`: `count(DISTINCT employeeId)` de entradas no rechazadas de empleados activos agrupado por fecha local, 14 filas como máximo (índice nuevo `[companyId, type, occurredAt]`). "Hoy" se calcula en la zona de la empresa.

## Alternativas descartadas
- Librería de gráficos (Recharts): +100 kB para una sola serie; barras CSS bastan.
- Route groups con layouts distintos por módulo: innecesario, un layout cubre todo.

## Notas
- Supervisor: empleados se filtran por su sucursal y marcajes por la sucursal del marcaje; si un empleado cambió de sucursal, sus marcajes viejos no cuentan.
- Hora en 24 h como la tabla de Marcajes; el cambio a 12 h queda pendiente para todo el panel.

## Riesgos
- Volumen (decidido 2026-10-12): la serie se agrega en SQL en vez de traer 14 días de filas a Node. Prueba local con 2.000 empleados y 30 días: antes 120 k filas al servidor, ahora ≤ 15 filas y ~70 ms en la base [Seguro, medido en local]. Lo único que sigue trayendo filas es el detalle de 24 h y los pendientes, que crecen con el equipo, no con los días.
- Etapa 2 (con Turnos/Nómina, spec propia): tabla de resumen diario por empleado (primera entrada, última salida, horas, tardanza) actualizada al registrar o aprobar un marcaje; el Dashboard pasará a leer de ahí. Riesgo a cubrir: consistencia con marcajes diferidos y rechazos. Si antes hiciera falta, índice parcial cubriente `WHERE type = 'CLOCK_IN' INCLUDE (employeeId)` en SQL manual [Especulando: Prisma 6 no lo expresa en el schema y generaría drift].
- Selector de tema (si P1 ★): requiere pasar tokens oscuros a `[data-theme=dark]` además del media query y un script inline anti-parpadeo.

## Plan de tareas
1. `modules.ts` + tests; shell (sidebar, bottom-nav, user-menu) y layout.
2. Mover Marcajes (módulo "Asistencia") a `/admin/asistencia`; páginas Próximamente.
3. `dashboard.ts` + tests; Dashboard UI.
4. (P1) tema manual. 5. QA axe/capturas 360/1280 claro/oscuro; README.
