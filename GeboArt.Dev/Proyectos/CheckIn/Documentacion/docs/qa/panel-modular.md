# QA: panel modular

- Fecha: 2026-10-12 · Spec: `docs/specs/panel-modular.md` · ADR: `docs/adr/002-panel-modular.md`
- Rama: `claude/project-thread-rtuunj` (sobre `claude/project-thread-o436so`, PR #6)
- Veredicto: **APROBADO**

## Suite
| Comando | Resultado |
|---|---|
| `npm test` | OK, 185 pruebas (nuevas: `modules`, `dashboard`, `theme`, `initials`, paridad de tokens oscuros) |
| `npx next typegen && npx tsc --noEmit` | OK |
| `npm run lint` | OK |
| `npm run build` | OK |

## Método
Postgres 16 local con migraciones y seed, más datos de QA temporales (12 empleados, 2 sucursales, 282 marcajes en 14 días con pendientes, diferidos y descansos, y un supervisor). Servidor `next start`, Playwright + Chromium con login real, axe-core (wcag2a/2aa/21aa + best-practice) en 6 pantallas × claro/oscuro × 360/1280. Capturas: `specs/capturas/panel-modular/` del folder del proyecto.

## Criterios
| # | Resultado | Evidencia |
|---|---|---|
| 1 Sidebar ≥1024 px con módulos, empresa y usuario; activo con `aria-current` | OK | `dashboard-light-1280.png`, `nomina-dark-1280.png` |
| 2 Topbar con sección y tema; sin controles decorativos | OK | idem |
| 3 Barra inferior <1024 px + hoja "Más" | OK | `dashboard-*-360.png`, `mas-*-360.png` |
| 4 Rutas `/admin`, `/admin/asistencia` (antes `/admin/marcajes`), módulos y "Próximamente" | OK | build: 8 rutas del panel |
| 5 Dashboard con datos reales y estados vacíos | OK | KPIs 7/12, 2, 3, 3, 1 coinciden con los datos de QA; pruebas de `dashboard.test.ts` (día de Santo Domingo, rechazados, 7 días) |
| 6 Próximamente sin cifras ficticias | OK | `turnos-*`, `nomina-*` |
| 7 Supervisor: solo Dashboard y Marcajes; `/admin/nomina` redirige a `/admin` | OK | `supervisor-light-1280.png`, prueba automatizada |
| 8 axe sin fallos críticos/serios; sin scroll horizontal a 360 px | OK | 0 violaciones en 24 combinaciones; `scrollWidth` 360 en 5 pantallas |
| P1 Tema manual persiste tras recargar | OK | `data-theme=dark` y fondo `#101218` tras reload |

## Ajuste a los diseños de Stitch (segunda vuelta)
Referencia: `stitch_checkin_workforce_saas/checkin_dashboard_desktop` y `checkin_dashboard` del folder del proyecto.
- Fuente Hanken Grotesk (decisión del dueño), hora en 12 h ("8:02 a.m.") en todo el panel y en /marcar, badges en píldora con borde, ítem activo del menú relleno en añil.
- Menú con tarjeta de empresa; barra superior con fecha de hoy, tema y avatar.
- Dashboard: saludo con "En vivo", KPIs en mayúsculas con anillo de porcentaje, tabla "Marcajes en vivo" con filtro Todos/Entradas/Descansos/Salidas, tarjeta "Pendientes" con contador de alertas, promedio de asistencia en el gráfico.
- Sin backend todavía (fuera): búsqueda, notificaciones, selector de sucursal, "Registrar marcaje", "Lanzar Kiosko QR", aprobar/rechazar, tardanzas, ausencias, horas extra y nómina proyectada.
- Re-verificado: axe 0 críticos/serios en 24 combinaciones; sin scroll horizontal a 360 px.

## Corregido durante QA
- Desborde horizontal a 360 px en el Dashboard (ítems de grid sin `min-w-0` y tabla `sr-only` que no recorta).
- La hora del último marcaje se truncaba en móvil: pasa a segunda línea.

## Observaciones (no bloquean)
- Empleados y Sucursales mantienen su diseño de PR #6 (formulario arriba, tarjetas); la tabla y el drawer de Stitch quedan para otro PR.
- Un supervisor sin sucursal asignada ve toda la empresa (comportamiento previo de Marcajes, se mantiene).
