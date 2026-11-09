# QA: Rediseño visual (Agendrix como referencia)

- Fecha: 2026-10-12
- Spec: `docs/specs/rediseno-visual-agendrix.md` (H1-H8 en alcance; H9/H10 fuera por P4/P5). ADR: `docs/adr/001-rediseno-visual.md`.
- Rama: `claude/project-thread-o436so`

## 1. Ejecución de la suite

| Comando | Resultado |
|---|---|
| `npm test` | OK: 9 archivos, 156 pruebas (114 previas + 42 nuevas de QA) |
| `npx next typegen && npx tsc --noEmit` | OK, 0 errores |
| `npm run lint` | OK, 0 avisos |
| `npm run build` | OK (env ficticio de CI) |

Pruebas nuevas: `src/lib/qa-rediseno.test.ts`. Cubren `deriveWorkStatus` combinado con la cola offline (como lo mezcla `StatusCard`), `navLinksFor` por rol y rutas, contraste ampliado en claro y oscuro (botón deshabilitado, estados sobre `surface-muted`, ghost, peligro, hover), etiquetas y banderas desconocidas, color de marca distinto de `#0f6973` y búsqueda de restos (`zinc-`, `dark:`, `Arial`, `opacity-50`, `Geist`, `outline-none`).

## 2. Método de verificación visual

- Playwright con Chromium en `/opt/pw-browsers/chromium`, a 360 y 1280 px (más 768, 320 y zoom), en claro y oscuro (`colorScheme`), locale es-DO. axe-core inyectado desde `node_modules/axe-core` (tags wcag2a/2aa/21aa/22aa y best-practice), con la regla de contraste activa.
- No hay base de datos. Se usaron páginas temporales (ya borradas) con datos ficticios que montan los componentes reales: `PunchPad`, `PunchTable`, `BranchForm/Row`, `EmployeeForm/Row` y el layout real de `/admin` (sesión con JWT firmado con un secreto ficticio). `/login` se probó real.
- Limitación: las páginas reales `/marcar`, `/admin`, `/admin/sucursales` y `/admin/empleados` no se renderizaron con datos (sus consultas Prisma no se ejercitaron). La consulta de `/marcar` se revisó por código: filtra por `companyId` y `employeeId` de la sesión.
- Capturas (66): `/mnt/project-files/specs/capturas/qa/` (`<pantalla>-<claro|oscuro>-<360|1280>.png`, `marcar-<caso>-*`, `login-error-*`, `foco-*`, `nav-activa-*`, `texto200-*`, `zoom200-*`, `*-768.png`).

## 3. Criterios de aceptación

| Criterio | Resultado | Evidencia |
|---|---|---|
| H1 Propuesta incluye paleta, estados, neutros, tipografía con licencia (Figtree, OFL), muestras y diferencias con Agendrix | OK (obs. 1) | ADR sección 2.1 y tabla de diferencias; muestras de componentes en las capturas |
| H1 Sin elementos de marca de terceros; color de marca distinto | OK | Marca `#4C3BCF` / `#9D8FFF` (prueba `H1/P2`); solo logotipo tipográfico, sin imágenes |
| H1 Aprobación registrada con fecha | OK | Spec sección 9, 2026-10-12. P8: el dueño revisa el resultado visual en el preview |
| H2 Botones principales mismo color, altura (44 px) y radio; campos con estados; sin Arial | OK | Medición: botones md 44 px; fuente computada Figtree en las 7 pantallas; prueba sin `Arial`/`zinc-`/`dark:` |
| H2 Estados con texto/ícono además de color; mismo color en /marcar y /admin | OK | `punchStatusView` como única fuente (prueba); capturas `marcar-*` y `admin-marcajes-*` |
| H3 360 px: nombre, empresa, hora y 4 botones sin scroll; Entrada primaria; botones >= 44 px | OK | Botones 158x72 px, borde inferior 474 px de 640; `marcar-light-360.png` |
| H3 Mensajes distintos con ícono y texto, anunciados | OK | registrada (status, éxito), pendiente (status, aviso), sin conexión (status, info), error 400/401/500 (role=alert); todos con SVG. Estado pasa a "En turno desde HH:mm" + "Sin conexión" tras guardar offline |
| H3 Botones bloqueados con progreso y deshabilitados >= 3:1 | OK | `aria-busy` + "Enviando…" (sr-only) + spinner; deshabilitados `#eef0f4`/texto `#5b6070`, borde 3.58:1 (pruebas claro y oscuro) |
| H4 Logo y pestañas Empleado/Administración; etiquetas visibles | OK | `<label>` en los 5 campos; `tablist` con flechas; `login-*.png` |
| H4 Error junto al formulario, ícono + texto, >= 4.5:1, foco al mensaje | OK | `role=alert` recibe el foco (empleado y admin), `#b42318` sobre `#fdecea` 5.75:1; repuebla el correo; `login-error-*.png` |
| H5 Sección activa más que color; supervisor solo ve lo permitido | OK | `aria-current=page`, peso 600 y borde de 2 px (navegación por `pushState` en layout real); supervisor solo "Marcajes"; `nav.test.ts` y prueba nueva |
| H5 Tablas con encabezado, estados como etiqueta, hora es-DO | OK | `th scope=col`; 12:02 UTC se muestra 08:02; badges Aprobado/Pendiente/Rechazado; banderas en español |
| H5 Lista vacía con mensaje y acción si aplica | OK (obs. 2) | `EmptyState` en las 3 pantallas; en sucursales/empleados el texto remite al formulario de arriba (sin botón propio) |
| H6 Sin scroll horizontal a 360 px en las 7 pantallas | OK | `scrollWidth` = 360 en claro y oscuro; tablas pasan a tarjetas con la primera columna como título |
| H6 Objetivos >= 24 px; botones de marcaje y principales >= 44 px | OK (obs. 3) | Todo control mide >= 44 px alto salvo el checkbox nativo (19-20 px, con etiqueta de 44 px) |
| H6 768 y 1280 px: ancho de lectura, sin superposición | OK | `main` 270-384 px en login y marcar, 736 px en panel (`max-w-5xl` en 1280); sin overflow |
| H7 Contraste texto >= 4.5, UI >= 3 | OK | `contrast.test.ts` (54) + 28 pares nuevos, claro y oscuro; axe `color-contrast` sin violaciones |
| H7 Teclado y foco visible | OK | Orden lógico en login, marcar y admin-empleados; contorno 2 px en todos los controles; el selector de fecha usa el anillo nativo del navegador |
| H7 Ampliación al 200 % | OK (bug B2) | Zoom real 200 % (viewport de 640 px) y reflow a 320 px sin overflow. Solo con texto al 200 % fijo a 360 px aparece scroll horizontal |
| H7 Movimiento reducido | OK | Spinner: `animation-duration` 1e-05 s con reduced-motion y 1 s sin él |
| H7 axe: 0 críticas o serias en las 7 pantallas | OK | 0 críticas/serias en 4 combinaciones de tema y ancho. Solo una "minor" (B4) |
| H8 Sigue la preferencia del dispositivo | OK | Con `colorScheme: dark` todas las capturas usan la paleta oscura |
| H8 Mismos umbrales y estados reconocibles | OK | Pruebas de contraste en oscuro; mismos textos con colores propios en oscuro |

Observaciones:
1. H1: la "propuesta" son el ADR y las capturas del dev; no hay un tablero visual aparte. El dueño la valida en el preview del PR (P8).
2. H5: los estados vacíos de sucursales y empleados no llevan botón de acción propio porque el formulario está en la misma página. Cumple el espíritu del criterio.
3. H6: el checkbox "Personal de campo" mide 19-20 px, pero la etiqueta clicable mide 44 px, lo que cumple 2.5.8.

## 4. Bugs

| # | Severidad | Descripción | Pasos | Esperado / obtenido |
|---|---|---|---|---|
| B1 | Baja | Una cola offline corrupta (JSON válido que no es un arreglo) hace desaparecer la botonera de `/marcar` | En `/marcar`: `localStorage.setItem("checkin:queue", '{"a":1}')` y recargar | Esperado: ignorar la cola inválida. Obtenido: `TypeError: n.map is not a function` en `StatusCard` y no se renderiza ninguna botonera. Con texto no JSON sí se maneja. Causa: `readQueue()` no valida `Array.isArray`; el código nuevo de `StatusCard` lo consume |
| B2 | Baja | Con texto al 200 % fijo en un celular de 360 px, `/marcar` y el encabezado del panel desbordan | `html{font-size:200%}` a 360 px | Esperado: reflujo sin scroll de página. Obtenido: `scrollWidth` 415 en `/marcar` (el reloj `text-5xl` no cabe) y 396 en `/admin` (logo + "Salir"). No se pierde funcionalidad |
| B3 | Baja (posible preexistente) | La "Fecha de ingreso" por defecto usa la fecha UTC | `employee-form.tsx`: `new Date().toISOString().slice(0,10)` | Después de las 20:00 (hora RD) el valor por defecto es el día siguiente. No verificado con reloj simulado |
| B4 | Mínima | axe `aria-allowed-role` (minor) en `/login`: `<form role="tabpanel">` | Ejecutar axe en `/login` | Se recomienda un `div` contenedor con el rol |

Nota fuera de alcance, preexistente: en `src/app/admin/page.tsx`, `companyId: s.companyId ?? undefined` hace que un `SUPER_ADMIN` sin empresa vea marcajes de todas las empresas. El rediseño no lo cambió.

## 5. Veredicto

**APROBADO** con observaciones. Todos los criterios de H1-H8 pasan y no hay bugs Must ni críticos. B1 y B2 conviene corregirlos en el dev antes de la revisión final del dueño. Pendiente de validar con datos reales (staging o preview) las páginas con consultas Prisma, y la revisión visual del dueño (P8, métrica 1). La prueba con 5 personas (métrica 4) no se realizó.
