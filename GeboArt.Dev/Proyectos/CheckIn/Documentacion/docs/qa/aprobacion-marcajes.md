# QA: Aprobar o rechazar marcajes pendientes (ADR 004, tarea F9)

Fecha: 2026-10-13 · Rama `claude/project-thread-7nnqol` (sin commitear) · Build de producción (`next build` + `next start`) contra Postgres 16 local (`checkin_adr004`, puerto 54329). Ninguna base remota.

## Veredicto final (vuelta 2): APROBADO

La vuelta 1 fue RECHAZADO (ver abajo, se conserva). La vuelta 2 confirma B1, B2, B4 y B5 corregidos; solo queda B3 (H9, Could, diferido) y B6 (informativa).

## Vuelta 1 — Veredicto: RECHAZADO

La seguridad multi-tenant y los permisos están limpios (0 decisiones posibles fuera de alcance). El rechazo se debe solo a dos fallos de interfaz en el selector de vistas (`view-tabs.tsx`) que incumplen criterios explícitos de H1 (360 px con 200 pendientes y axe sin fallos serios), más la pieza Could H9 sin implementar. Los arreglos son pequeños; con B1 y B2 corregidos y repetida la pasada de axe, el veredicto pasa a APROBADO.

## Cómo se probó

| Capa | Herramienta | Alcance |
|---|---|---|
| Integración contra Postgres real | Vitest en el scratchpad (config propia) llamando a las **server actions reales** (`approvePunch`, `rejectPunch`, `changePunchDecision`, `approvePunches`, `getPunchDetail`) con sesión simulada por usuario; `reviewScope()` lee la base | 20 pruebas de permisos/alcance + 1 carrera de 30 marcajes |
| E2E en navegador | Playwright + Chromium sobre build de producción, 7 usuarios reales con login | flujos, diálogos, foco, XSS, API de marcaje, caída de BD |
| Accesibilidad | axe-core (wcag2a/2aa/21a/21aa/22aa + best-practice) | 360 y 1280, claro y oscuro, con D1, D1 con error, D2 (pendiente, revisado, cambiar decisión) y D3 abiertos |
| Repo (sin base, corre en CI) | `tests/qa-aprobacion-marcajes.test.ts` (8 pruebas nuevas) | alcance sin empresa/sin sucursal, `scopeWhere`, guardas estáticas (reviewScope primero en cada acción, sin ids de empresa/sucursal desde el cliente, sin `innerHTML`, bitácora sin datos sensibles, KPI y vista con el mismo `countPending`) |
| Suite completa | `npx tsc --noEmit && npm run lint && npm test` | tsc y lint limpios; 39 archivos, 629 pruebas OK |

Datos de prueba: empresa `qa-a` (sucursales Piantini y Principal) con ADMIN, HR, SUPERVISOR de Piantini (con empleado vinculado), SUPERVISOR sin sucursal, usuario EMPLOYEE y marcajes propios de admin/HR/supervisor; empresa `qa-b` con su admin y 3 marcajes pendientes; SUPER_ADMIN sin empresa. Las pruebas de integración contra base no se dejan en el repo (CI no tiene Postgres); están en el scratchpad (`qa/perm.itest.ts`, `qa/race.itest.ts`, `qa/fixture.ts`).

## Seguridad y permisos (prioridad máxima)

| Criterio (spec H4 / pedido) | Prueba | Resultado |
|---|---|---|
| Supervisor sin sucursal no ve ni decide | Acciones reales: aprobar, rechazar, masiva y detalle devuelven `NO_BRANCH`; UI: mensaje "No tienes sucursal asignada; pide a un administrador que te asigne una" en las 3 vistas, 0 filas, 0 botones; sin entradas de bitácora; el marcaje sigue PENDING | OK |
| JWT desactualizado | Supervisor con sucursal en el JWT pero sin sucursal en la base: `reviewScope` lee la base y devuelve `NO_BRANCH`; usuario inexistente con JWT vigente: `FORBIDDEN` | OK |
| SUPER_ADMIN sin empresa no ve ni decide | Acciones: `FORBIDDEN` (aprobar, rechazar, masiva, detalle) sin tocar marcajes de ninguna empresa; UI: "Sin datos para mostrar" en las 3 vistas y en el Dashboard | OK |
| EMPLOYEE | `requireRole` redirige; GET `/admin/asistencia` con sesión de empleado devuelve 307; la acción lanza redirect | OK |
| Supervisor solo ve su sucursal | Lista y KPI: 6 de 6 en Piantini; no aparecen Principal, sin sucursal ni otra empresa, tampoco en "Todos" ni "Revisados" | OK |
| Supervisor no decide otra sucursal / sin sucursal / otra empresa | Aprobar, rechazar y detalle: `NOT_FOUND` con el mismo mensaje que un id inexistente, sin `conflict` (no revela revisor); la masiva con un id ajeno revierte todo (el ajeno-en-alcance sigue PENDING) | OK |
| Supervisor no cambia decisiones (H7) | `changePunchDecision` devuelve `FORBIDDEN`; en la UI no existe "Cambiar a …" | OK |
| Nadie decide sus propios marcajes | Admin, HR y supervisor: `OWN_PUNCH` en aprobar, rechazar, masiva y cambiar decisión; masiva mezclada (propio + ajeno) revierte todo; el detalle da `canDecide=false`; en la UI el candado "Es tu marcaje; lo revisa otra persona." y sin botones; otro revisor sí puede decidirlo | OK |
| Otra empresa → NOT_FOUND | Admin A contra marcajes de B (aprobar, rechazar, masiva, cambiar, detalle) y admin B contra A: `NOT_FOUND` idéntico a inexistente, 0 cambios, 0 bitácora; listas y conteos solo de la propia empresa; historial no filtra actores ajenos | OK |
| Dos revisores a la vez | UI con dos sesiones (admin aprueba, HR con lista vieja rechaza): "Este marcaje ya fue revisado por AdminEmp QA el 13/10, 12:08 p. m.", gana el primero, 1 entrada de bitácora. Carrera real en BD: 30 marcajes × (aprobar ‖ rechazar) + 2 masivas simultáneas: exactamente un ganador por marcaje, 30 entradas (una por marcaje), perdedores `ALREADY_REVIEWED`, masivas con 0 aprobados/omitidos | OK |
| Una entrada de AuditLog por decisión, sin PIN ni hashes | decisiones humanas = entradas `punch.approve/reject` (+ las `punch.decision.change`); masiva = 1 por marcaje (8 de 8); omitidos y reintentos STALE sin entrada; el volcado JSON de la bitácora no contiene pin, hash, coordenadas, selfie ni biométricos; el motivo libre se guarda tal cual y se muestra como texto (`<script>` literal, sin ejecutarse) | OK |
| Validación del servidor | Motivo vacío, solo espacios, 4 y 501 caracteres: "Escribe el motivo del rechazo (5 a 500 caracteres)"; 5 y 500 válidos; nota 501 inválida; 0, 51 y ids repetidos en masiva: `INVALID`; ids con SQL/JSON/41 caracteres: `NOT_FOUND`/`INVALID` | OK |
| Reenvío offline no cambia la decisión | `POST /api/punches` con el mismo `clientId` tras rechazar: 200, sigue REJECTED, 1 fila | OK |

## Criterios de aceptación (spec §4)

| Criterio | Test | Resultado |
|---|---|---|
| H1 Ver pendientes (todo el historial, orden ascendente, total, solo PENDING) | E2E `ui6` (10 pendientes de hasta 60 h/20 días, encabezado "10 pendientes", orden por `datetime` ascendente, sin aprobados ni rechazados) | OK |
| H1 Datos de cada fila (empleado, sucursal del marcaje, tipo, fecha/hora, origen, Diferido, motivos en español, distancia y precisión, hora del dispositivo/recibida, desconocido → "Alerta de verificación", sin códigos internos) | E2E `ui6`: "a 450 m · precisión ±30 m", "Dispositivo: … · Recibido: …", Kiosco, Diferido, Inactivo, "Sin sucursal", `WEIRD_X` → "Alerta de verificación" | OK |
| H1 Acceso desde Dashboard; KPI = total de la vista | E2E: admin 9 = 9 y supervisor 6 = 6 (BD 9); 6 enlaces a `vista=pendientes`; KPI baja con cada decisión; `tests/qa-aprobacion-marcajes.test.ts` (misma `countPending`) | OK |
| H1 Sin pendientes | E2E `ui7`: "No hay marcajes pendientes de revisión", KPI 0 | OK |
| H1 Volumen (50 por página, resto paginado) | E2E `perf`: 200 pendientes, 50 filas, "Página 1 de 4", página 4 con 50, página 99 → "Esta página ya no tiene pendientes" | OK |
| H1 p95 ≤ 2 s | 40 cargas en local (build de producción): p50 408 ms, p95 447 ms, máx 459 ms. La medición en staging no se pudo hacer | OK (local; staging pendiente) |
| H1 Celular 360: botones ≥ 44 px | Medición: Aprobar/Rechazar 141×44, "Ver detalle" 294×44, casilla con área 44×44; 0 botones < 44 px en tarjetas | OK |
| H1 axe sin fallos críticos ni serios a 360/1280, claro/oscuro | axe en 4 combinaciones × 11 estados (diálogos abiertos incluidos). Diálogos y Dashboard: sin hallazgos. Las vistas Todos/Pendientes/Revisados dan 1 hallazgo "serious" (`label-content-name-mismatch`) en cada combinación, ver B2 | FALLA |
| H1 Estados con texto además de color | Revisión visual y texto (badges con ícono y texto, "Pendiente de aprobación", "Rechazado", "Inactivo") | OK |
| H1 Layout a 360 | Con 200 pendientes la página tiene desplazamiento horizontal (370 > 360), ver B1 | FALLA |
| H2 Aprobar (pasa a Aprobado, sale de Pendientes, motivo original se conserva, contador baja, registra revisor/fecha/nota) | Integración + E2E: aprobación con nota y sin nota, anuncio "… Quedan 8 pendientes."; la lista general sigue mostrando "Rechazado/Aprobado" con "Sin ubicación" | OK |
| H2 La hora no cambia | Integración: `occurredAt`, tipo, sucursal, latitud y banderas idénticos tras decidir | OK |
| H3 Rechazar con motivo | E2E: diálogo, validación (error con 4 caracteres, texto conservado, contador "500 / 500"), rechazo, `reviewedById`/`reviewNote` en BD | OK |
| H3 Motivo obligatorio (0/<5/>500) | Integración (acciones reales) + E2E | OK |
| H3 Efecto del rechazo en Dashboard | E2E: se rechazan las entradas de Ana (las únicas recientes): "Presentes ahora" 4/5 → 3/5, "Sin marcar hoy" 1 → 2, Ana desaparece de "En vivo"; la serie de 14 días excluye `REJECTED` en SQL (`dashboard-queries.ts`); nunca se borra: sigue en "Todos" con "Rechazado por … · fecha" | OK |
| H3 Efecto en turnos (asociación y recálculo) | Solo pruebas unitarias existentes (`work-status`, `shifts`); no se ejercitó en navegador | OK (unitario) |
| H4 Supervisor limitado / sin sucursal / otra empresa / propio / solo pendientes / dos revisores / bitácora | Ver tabla de seguridad | OK |
| H4 "ya fue revisado por <nombre> el <fecha y hora>" | E2E y acción real: "Este marcaje ya fue revisado por AdminEmp QA el 13/10, 12:08 p. m." | OK |
| H5 Ver la decisión; aprobado automático sin revisor | E2E: "Aprobado por AdminEmp QA · 13/10, 12:09 p. m.", detalle con nota o motivo e historial; un marcaje sin banderas aprobado al recibirlo aparece como "Aprobado" sin línea de revisor | OK |
| H6 Aprobar varios; omitidos; tope 50; sin rechazo masivo | E2E: "Seleccionar los 9 de esta página" (propios excluidos), D3 "¿Aprobar 9 marcajes?", resumen "8 aprobados, 1 omitido (ya revisado)" con un marcaje decidido por otro entre la selección y la confirmación; 8 entradas de bitácora; masiva de 51 ids: `INVALID` | OK |
| H7 Cambiar decisión (ADMIN/HR, motivo 5–500, bitácora con ambas, última decisión visible; supervisor no) | E2E: Rechazado → Aprobado con motivo; error con 3 caracteres; BD y bitácora con estado anterior y nuevo; historial "Rechazado → Aprobado"; el obsoleto da `STALE` sin entrada; supervisor: 0 botones "Cambiar" y `FORBIDDEN` directo | OK |
| H8 Filtros (Could) | Excluido por el ADR 004 §2.1 | NO APLICA (diferido por el ADR) |
| H9 El empleado ve la decisión (Could) | `/marcar` no muestra "Pendiente de revisión / Aprobado / Rechazado: motivo" (F8 pendiente según README) | FALLA (Could, ver B3) |
| §5 Casos borde | Empleado inactivo (se decide y muestra "Inactivo"); marcaje sin sucursal (solo admin/HR); pendiente de 20 días; reenvío offline; decisión sobre ya revisado | OK |

## UX (docs/ux/aprobacion-marcajes.md)

| Verificación | Resultado |
|---|---|
| Estados: carga (esqueleto), vacío, "Esta página ya no tiene pendientes", conflicto (Alert enfocado dentro de D1) | OK |
| Estado de error de acción: con la BD caída, D1 muestra "No se pudo guardar la decisión. Revisa tu conexión e inténtalo de nuevo." y conserva el texto escrito | OK |
| Estado de error de carga de la página con la BD caída | Ver B4 |
| Diálogos: foco inicial en el campo, el foco vuelve al botón que lo abrió con Escape, el fondo es inerte (Tab no sale del diálogo salvo al navegador), clic fuera cierra | OK |
| Zoom 200 % (viewport 640×450 a 2×) claro y oscuro: sin desplazamiento horizontal en Dashboard, Todos, Pendientes ni Revisados; D1 con todos los botones visibles; D2 con desplazamiento vertical interno | OK |
| Reflow 320 px | Desplazamiento horizontal en las 3 vistas de Asistencia por el selector de vistas (354 > 320 incluso con 9 pendientes), ver B1 |
| Capturas | `/mnt/project-files/specs/capturas/aprobacion-marcajes/qa/` (34 archivos nuevos `qa-*.png`) |

## Bugs encontrados

### B1 · Media · El selector de vistas desborda en pantalla angosta
- Archivo: `src/app/admin/asistencia/view-tabs.tsx:20-35` (cada `<li>` es `flex-1` con enlace `px-4 gap-2`; el ancho mínimo del `<ul>` no baja de ~354 px y con el contador de 3 dígitos llega a 370 px).
- Pasos: entrar como ADMIN con 200 pendientes, abrir `/admin/asistencia?vista=pendientes` (o Todos / Revisados) a 360 px de ancho.
- Esperado: sin desplazamiento horizontal a 360 px (H1 "Celular") ni a 320 px (WCAG 1.4.10).
- Obtenido: `scrollWidth` 370 con `clientWidth` 360 (a 320 px: 354, ya con 9 pendientes). El único elemento que sobresale es el enlace "Revisados".
- Sugerencia: `min-w-0`, `px-2` en móvil o reducir el espacio entre pestañas; abreviar el contador (p. ej. "99+").

### B2 · Media · Nombre accesible de la pestaña "Pendientes" no coincide con el texto visible
- Archivo: `src/app/admin/asistencia/view-tabs.tsx:26` (`aria-label="Pendientes, 200"` frente al texto visible "Pendientes" + insignia "200").
- Pasos: axe-core con etiquetas wcag21a en `/admin/asistencia`, `?vista=pendientes` y `?vista=revisados` (360 y 1280, claro y oscuro).
- Esperado: sin fallos serios (H1).
- Obtenido: `label-content-name-mismatch`, impacto serious (WCAG 2.5.3), 1 nodo en las 12 combinaciones vista × tamaño × tema. Es una regla que axe marca como experimental; con la configuración estándar de axe no aparece, pero la spec exige cero serios y el arreglo es trivial.
- Sugerencia: quitar el `aria-label` (el texto visible ya es "Pendientes 200") o que el nombre accesible empiece por el texto visible sin coma.

### B3 · Baja (Could) · H9 sin implementar
- Archivos: `src/app/marcar/status-card.tsx`, página `/marcar` (F8 del ADR §7).
- Obtenido: el empleado no ve "Pendiente de revisión", "Aprobado" ni "Rechazado: <motivo>". El README ya lo declara pendiente.
- Impacto: no bloquea (Could), pero la regla del equipo cuenta un criterio sin test como FALLA; confirmar con el dueño si H9 sale en esta entrega.

### B4 · Baja · Con la BD caída toda la página de Asistencia cae al error genérico de Next
- Archivos: `src/app/admin/asistencia/page.tsx:51` (`reviewScope()` está fuera del `try/catch`) y, antes que él, `src/app/admin/layout.tsx:30` (consulta a la base sin captura; preexistente).
- Pasos: con una sesión abierta, detener Postgres y abrir `/admin/asistencia?vista=pendientes`.
- Obtenido: "This page couldn't load · A server error occurred" (HTTP 200, error de React #441). Esperado según UX: "No pudimos cargar los marcajes pendientes…".
- Impacto: `LoadError` solo es alcanzable cuando falla la lista pero no el alcance. Como el layout ya falla antes, no se resuelve solo en esta feature.

### B5 · Informativa · Texto de ayuda inexacto sobre la visibilidad de la nota
- Archivo: `src/app/admin/asistencia/punch-detail.tsx:220` ("Visible para administración y RRHH." tomado de la UX).
- Obtenido: el supervisor de la sucursal también ve la nota y el motivo (en el detalle, el historial y la vista Revisados). Sugerencia: "Visible para quienes revisan marcajes de esta sucursal."

### B6 · Informativa (riesgo ya documentado en el ADR §8)
- `src/app/admin/page.tsx:46-53`: el resto del Dashboard sigue usando `branchId`/rol del JWT (12 h); solo el bloque de pendientes lee la base. Un supervisor reasignado puede ver ~12 h KPI de empleados de su sucursal anterior. La vista y las acciones de revisión no están afectadas.

## No verificado

- p95 en **staging** (solo local: p95 447 ms con 200 pendientes).
- Prueba con 3 personas (10 pendientes en ≤ 3 min) y dos revisores humanos reales; se simularon con dos sesiones de navegador y carreras de transacciones.
- Recálculo de asistencia de Turnos tras rechazar: solo pruebas unitarias.
- Bloqueo por pre-nómina cerrada: `assertPeriodOpen` es un no-op documentado (la pre-nómina no existe), solo cubierto por pruebas unitarias con una implementación inyectada.

## Resultado final de la suite

`npx tsc --noEmit` OK · `npm run lint` OK · `npm test`: 39 archivos, 629 pruebas OK · `npm run build` OK. Postgres local y `next start` apagados al terminar.

## Vuelta 2 (reverificación tras las correcciones del frontend)

Build de producción nuevo (`next build` OK) contra Postgres local; 200 pendientes cargados para el caso de 3 dígitos; 20 pruebas de permisos y 1 carrera real contra la base (reutilizadas) y E2E repetidos.

| Bug | Verificación | Resultado |
|---|---|---|
| B1 desborde del selector | Con 200 pendientes: sin scroll horizontal a 320, 360 y 1280 (claro y oscuro); contador "99+"; zoom 200 % (640×450) sin desborde en Dashboard ni en las 3 vistas; botones de tarjeta 44 px o más | CORREGIDO |
| B2 axe `label-content-name-mismatch` | axe (wcag2a/aa, 21a/aa, 22aa, best-practice) en 320/360/1280 × claro/oscuro × 11 estados (Dashboard, Todos, Revisados, Pendientes, selección, D1, D1 con error, D2 pendiente, D2 revisado, D2 cambiar decisión, D3): **0 hallazgos de cualquier impacto** en las 66 combinaciones | CORREGIDO |
| B4 BD caída | Asistencia (Todos/Pendientes, admin y supervisor): shell visible + "No pudimos cargar los marcajes. Revisa tu conexión e inténtalo de nuevo." + Reintentar, sin datos. Dashboard y Empleados siguen mostrando el error genérico de Next (preexistente, fuera de esta feature) | CORREGIDO (en Asistencia) |
| B5 ayuda de la nota | Texto: "Visible para quienes revisan marcajes de esta sucursal." | CORREGIDO |

Revisión de fugas del cambio en `layout.tsx` (`.catch` solo sobre las consultas de nombre y empresa):
- `requireRole(...)` queda fuera del catch; el rol del menú sale del JWT, no de la base. Un fallo solo degrada etiquetas ("Mi empresa" / "Plataforma CheckIn"); no se consulta ni se muestra información de ninguna empresa.
- Con la BD caída: sin sesión sigue yendo a `/login`; un supervisor sin sucursal que abre `/admin/empleados` sigue siendo enviado a `/admin`; ningún nombre de empleado ni dato de otra empresa aparece en ninguna respuesta (comprobado en 4 rutas × 2 usuarios).
- En `page.tsx`, `FORBIDDEN` sigue redirigiendo a `/login` (se devuelve, no se lanza), `NO_COMPANY`/`NO_BRANCH` siguen cortando antes de consultar y `unstable_rethrow` conserva las redirecciones. Un fallo de `reviewScope` muestra solo `LoadError`, nunca datos.
- Observación menor: con la BD caída un supervisor sin sucursal ve "No pudimos cargar" en lugar del aviso de sucursal; no expone datos.

Permisos críticos repetidos (build nuevo): supervisor sin sucursal (NO_BRANCH en acciones y 3 vistas, 0 filas/botones), SUPER_ADMIN sin empresa (FORBIDDEN / "Sin datos para mostrar"), supervisor limitado a Piantini (6 de 6), otra empresa (NOT_FOUND idéntico a inexistente), propios, dos revisores y carrera de 30 marcajes: todos OK (21 pruebas contra la base + E2E).

Suite: `npx tsc --noEmit` OK · `npm run lint` OK · `npm test` 39 archivos / 629 pruebas OK. Postgres y `next start` apagados. Capturas nuevas: `qa2-*.png` en la carpeta de capturas de QA.
