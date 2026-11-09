# Spec: panel modular (shell de aplicación + Dashboard)

Fecha: 2026-10-12 · Estado: pendiente de aprobación del dueño
Fuente visual: `specs/stitch-prompts.md` (prompt maestro y 4.1–4.8). Base: sistema de diseño del PR #6 (ADR 001), sin reemplazarlo.

## Problema
El panel actual es una página centrada con pestañas horizontales (Marcajes, Sucursales, Empleados). No transmite "sistema de gestión completo": no hay menú lateral, ni dashboard, ni mapa de módulos del producto.

## Historias
| # | Prioridad | Historia |
|---|---|---|
| H1 | Must | Como admin/RRHH quiero un menú lateral con todos los módulos para entender qué ofrece el sistema y moverme en un clic. |
| H2 | Must | Como admin quiero un Dashboard al entrar con el estado del día (quién está, quién falta, qué requiere atención). |
| H3 | Must | Como supervisor quiero ver solo los módulos y datos de mi sucursal. |
| H4 | Must | Como usuario en celular quiero navegar el panel con una barra inferior, sin perder módulos. |
| H5 | Should | Como admin quiero ver qué trae cada módulo aún no disponible (Turnos, Nómina, Reportes, Configuración) sin datos inventados. |
| H6 | Should | Como usuario quiero ver mi nombre, rol y empresa, y cerrar sesión desde un menú de usuario. |

## Criterios de aceptación
1. **Shell ≥1024 px**: sidebar fija de 240 px con logo, nombre de la empresa, menú con íconos lucide (Dashboard, Marcajes, Empleados, Sucursales, Turnos, Nómina, Reportes, Configuración) y, abajo, avatar con iniciales, nombre/correo y rol. Ítem activo con fondo `brand-soft`, texto `brand` y `aria-current="page"`.
2. **Topbar**: empresa / sección y selector de tema. Salir está en la tarjeta de usuario (pie del menú lateral y hoja "Más"). Sin controles decorativos sin backend (búsqueda, notificaciones, rango de fechas quedan fuera).
3. **<1024 px**: sidebar oculta; barra inferior fija con 4 ítems (Dashboard, Marcajes, Empleados, Sucursales) + "Más", que abre una hoja con el resto y Salir. Objetivos táctiles ≥44 px. Para el supervisor, la barra muestra solo sus ítems.
4. **Rutas**: `/admin` = Dashboard; `/admin/asistencia` = tabla actual de marcajes; `/admin/empleados` y `/admin/sucursales` sin cambio funcional; `/admin/turnos`, `/admin/nomina`, `/admin/reportes`, `/admin/configuracion` = "Próximamente".
5. **Dashboard** (datos reales, filtrados por `companyId` y por sucursal si es supervisor; sin empresa o supervisor sin sucursal → estado vacío):
   - KPIs: "Presentes ahora" (en turno / empleados activos, con anillo de progreso), "En descanso", "Sin marcar hoy", "Pendientes de aprobación" (marcajes PENDING de 7 días), "Diferidos hoy".
   - "En vivo": empleados con marcaje en las últimas 16 h, con iniciales, nombre, sucursal, último marcaje (tipo y hora 12 h) y punto de estado.
   - "Requieren atención": hasta 5 marcajes PENDING con motivo (bandera) y enlace a Marcajes. Solo lectura.
   - "Asistencia últimos 14 días": barras por día con empleados distintos que marcaron entrada; hoy resaltado; tabla accesible equivalente.
   - Estado vacío útil (sin empleados → CTA "Agregar empleados"; sin marcajes → explicación).
6. **Próximamente**: cada módulo muestra ícono, título, una frase de valor y 3–5 capacidades tomadas de Stitch, con badge "Próximamente". En el menú llevan badge "Pronto". Sin tablas ni cifras ficticias.
7. **Roles**: SUPERVISOR ve Dashboard y Marcajes (su sucursal). ADMIN/HR/SUPER_ADMIN ven todo. La autorización real sigue en cada página (`requireRole`/`requireManager`); acceder por URL a un módulo no permitido redirige.
8. Claro/oscuro, contraste WCAG AA y foco visible como en ADR 001; axe sin fallos críticos/serios a 360 y 1280 px.
9. CI verde (typegen, tsc, lint, test, build).

## Fuera de alcance
Aprobar/rechazar marcajes, selfie y mapa en Marcajes, exportar Excel/PDF, búsqueda global, notificaciones, selector de rango de fechas, nómina proyectada en RD$, tardanzas (requieren turnos asignados), backend de Turnos/Nómina/Reportes/Configuración, selector multi-empresa.

## Preguntas abiertas
1. Tema claro/oscuro: ★ añadir selector manual (Sistema/Claro/Oscuro, por defecto Sistema) en el menú de usuario · mantener solo automático.
2. Módulos sin backend: ★ visibles con badge "Pronto" y página de vista previa · ocultarlos hasta que existan.
3. Navegación móvil: ★ barra inferior + "Más" (como Stitch) · menú hamburguesa con cajón.
4. Aprobar/rechazar marcajes pendientes: ★ PR siguiente (requiere acción con auditoría) · incluirlo aquí.
