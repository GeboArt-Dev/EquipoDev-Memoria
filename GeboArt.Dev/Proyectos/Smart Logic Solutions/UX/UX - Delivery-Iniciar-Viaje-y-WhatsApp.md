---
tipo: ux
proyecto: Smart Logic Solutions
feature: delivery-iniciar-viaje-y-whatsapp
estado: listo-para-arquitecto
fecha: 2026-12-10
revision: 2 (10/12/2026, cambio del dueño: un solo toque, app de mapas predeterminada)
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/89
tags: [smart-logic-solutions, ux]
---

# UX - Delivery: Iniciar viaje y WhatsApp con mensaje predefinido

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Delivery-Iniciar-Viaje-y-WhatsApp|Spec - Delivery-Iniciar-Viaje-y-WhatsApp]] (APROBADA 10/12/2026, D1-D8) · Issue GitHub #89

Pantalla afectada: `/Delivery/Home`, pestaña "Por entregar" (`Views/Delivery/Mensajero.cshtml` + `Js/Mensajero/Mensajero.js` → `MJ_Cargar_Facturas` + `CSS/Mensajero/Mensajero.css`). El diseño **se integra en la tarjeta `.mj-factura` existente**; no se rehace la pantalla.

> Los puntos marcados **[PROPUESTA UX]** no están literalmente en la spec; se listan en la sección 13 para validarlos de una vez.

## Registro de cambios

| Fecha | Revisión | Cambio |
|---|---|---|
| 10/12/2026 | 1 | Diseño inicial: "Iniciar viaje" abría una hoja inferior `#MJ_Viaje` para elegir Google Maps o Waze (D1 de la spec). |
| 10/12/2026 | 2 | **Cambio del dueño:** "Necesito que sea en el menor paso posible. Cuando lo toque que abra la app que esté por defecto en el móvil." Se eliminan la hoja inferior `#MJ_Viaje`, la elección Google Maps / Waze, su gestión de foco y las preguntas Q1-Q3. "Iniciar viaje" pasa a ser un enlace de un solo toque a la app de mapas predeterminada (Android: la predeterminada o el selector del sistema; iOS: la app de mapas del sistema; escritorio: Google Maps web en pestaña nueva). Se mantienen ubicación, estilo, estado "Sin ubicación", accesibilidad y la parte de WhatsApp. **Esto sustituye la decisión D1 de la spec**: el product-owner debe actualizar la spec (escenarios de HU-1 "exactamente 2 opciones", Android/iOS "app elegida" y escritorio). |

---

## 1. Historias cubiertas

| HU | Prioridad | Dónde se diseña |
|---|---|---|
| HU-1 Iniciar viaje (app de mapas predeterminada, sin coordenadas, fuera de rango, Android, iOS, escritorio, POR REVISAR) | Must | §3.1, §4.1, §4.3 |
| HU-2 WhatsApp con mensaje predefinido (texto exacto, datos faltantes, Interno viendo a otro mensajero, POR REVISAR) | Must | §3.2, §4.1, §4.4 |
| HU-3 Teléfono ausente o menor de 10 dígitos | Should | §4.2 (matriz de visibilidad) |
| HU-4 Novedades de versión | Must | §10 (textos propuestos de la nota) |
| HU-5 Historial / Recoger | Won't | No se diseña |

## 2. Recomendación y justificación de stack visual

- **Stack: el existente, sin librerías nuevas.** Bootstrap 5 (botones `.btn`), jQuery para el pintado de tarjetas y **Font Awesome Free 6.5.1** (ya cargado en `main-bundle`; el proyecto ya usa `fa-brands fa-whatsapp` en `WA_Config.js` y `WA_Traza.js`).
- Ningún diálogo ni componente nuevo: "Iniciar viaje" y "WhatsApp" son enlaces `<a>` que se abren en el mismo toque del usuario (sin ventanas emergentes bloqueadas ni `window.open` diferido).
- No aplica dashboard, gráficos ni KPI: es una tarjeta operativa mobile-first.

## 3. Flujos de usuario

### 3.1 HU-1 Iniciar viaje

**Patrón: un solo toque, sin paso intermedio** (decisión del dueño, revisión 2). La app que se abre es la que el sistema tenga por defecto; SLS no pregunta ni recuerda nada.

Pasos:
1. El mensajero ve la tarjeta con el botón **"Iniciar viaje"** habilitado (factura con coordenadas válidas).
2. Lo toca → se abre directamente la navegación hacia las coordenadas exactas del pin más reciente:
   - **Android:** la app de mapas predeterminada; si no hay ninguna predeterminada, el selector del sistema ("Abrir con…") con las apps de mapas instaladas.
   - **iPhone (iOS):** la app de mapas del sistema.
   - **Escritorio:** Google Maps web en una pestaña nueva; `/Delivery/Home` queda abierta.
3. Al volver a SLS, la lista sigue en su posición de desplazamiento.

Caminos alternativos y de error:
- **Sin coordenadas o fuera de rango**: el botón se pinta deshabilitado "Sin ubicación"; tocarlo no hace nada. Ver §4.3.
- **Selector del sistema en Android y el mensajero lo cierra**: no se abre ninguna app; vuelve a SLS sin cambios (comportamiento del sistema).
- **Sin app de mapas instalada**: el arquitecto define el respaldo web; la UX solo exige que no aparezca una pantalla de error del sistema.
- **Sin conexión**: la navegación la gestiona la app de mapas; SLS no muestra error propio.
- **Varias ubicaciones**: transparente para la UI; el destino es el pin más reciente (dato del arquitecto).

### 3.2 HU-2 WhatsApp con mensaje predefinido

**Patrón: toque directo, sin paso intermedio.** El mensaje no se envía solo (el mensajero lo revisa y pulsa enviar en WhatsApp), así que una confirmación previa en SLS sería un paso redundante.

Pasos:
1. El mensajero toca **"WhatsApp"** en la tarjeta (visible solo con ≥ 10 dígitos).
2. Se abre WhatsApp (app en Android/iPhone; WhatsApp Web/Escritorio en computadora, pestaña nueva) en el chat del cliente con el texto aprobado ya escrito en la caja.
3. El mensajero revisa y pulsa enviar dentro de WhatsApp.
4. Vuelve a SLS: la lista sigue igual.

Caminos alternativos y de error:
- **Sin nombre de cliente / comercio**: el texto se ajusta según D3 (sin marcadores, "null" ni "undefined"); la UI no muestra aviso.
- **Interno viendo a otro mensajero (D5)**: el texto usa el nombre completo del mensajero elegido en `mjVerMensajero`. Sin cambio visual en el botón.
- **WhatsApp no instalado en el celular**: `wa.me` lleva a la página de WhatsApp para instalar o abrir en web (comportamiento del servicio; SLS no añade mensajes).
- **Teléfono < 10 dígitos**: el botón no se muestra (D6); "Llamar" sigue visible si hay algún dígito (HU-3, comportamiento actual).

## 4. Pantallas y componentes

### 4.1 Fila de acciones de la tarjeta (`.mj-acciones`)

Orden de la fila (se sigue el orden del trabajo real: ir → contactar → resolver):

```
┌──────────────────────────────────────────────┐
│ [▶ Iniciar viaje]           (ancho completo) │  fila 1 (NUEVA)
├──────────────┬───────────────┬───────────────┤
│ [☎ Llamar]   │ [WhatsApp]    │ [↺ Devolver]  │  fila 2 (existente)
├──────────────┴───────────────┴──────┬────────┤
│ [✓ Entregar]                         │ [QR]  │  fila 3 (existente)
└──────────────────────────────────────┴────────┘
```

- **"Iniciar viaje" ocupa su propia fila de ancho completo** (`grid-column: 1 / -1`, igual que `.mj-entregar-fila`), arriba de Llamar/WhatsApp/Devolver. Razones: es la primera acción de la entrega; si se metiera como 4.º botón del grid `minmax(96px, 1fr)`, en 360 px quedaría una fila 3+1 desequilibrada; y el texto "Sin ubicación" necesita ancho para leerse.
- La fila 2 queda como hoy (auto-fit reparte el ancho entre los botones visibles).
- La fila 3 (Entregar + QR) no cambia y sigue siendo la acción principal (único botón relleno verde).

### 4.2 Matriz de visibilidad por tarjeta

| Condición | Iniciar viaje | Llamar | WhatsApp | Devolver |
|---|---|---|---|---|
| Coordenadas válidas | Habilitado | — | — | — |
| Sin coordenadas o fuera de rango | Deshabilitado "Sin ubicación" | — | — | — |
| CELULAR vacío / sin dígitos | (no depende) | Oculto | Oculto | — |
| CELULAR 1-9 dígitos | (no depende) | Visible | **Oculto** (D6) | — |
| CELULAR ≥ 10 dígitos | (no depende) | Visible | Visible | — |
| Devolución "POR REVISAR" | Igual que asignada (D8) | Igual | Igual (D8) | Oculto (actual) |
| Devolución "RECHAZADA" | Igual que asignada | Igual | Igual | Visible (actual) |

"Iniciar viaje" (habilitado o "Sin ubicación") aparece **siempre** en todas las tarjetas de "Por entregar"; nunca se oculta.

### 4.3 Botón "Iniciar viaje": especificación

| Estado | Elemento / aspecto | Icono | Texto | Atributos |
|---|---|---|---|---|
| Normal | Enlace `<a class="btn btn-outline-primary">` (borde y texto `#0d6efd` sobre blanco), `min-height: 48px`, peso 600, 13.5-15 px | `fa-solid fa-diamond-turn-right` (señal de giro, lectura universal de "navegar") | "Iniciar viaje" | `href` a la navegación (lo define el arquitecto); en escritorio `target="_blank" rel="noopener"`; `aria-label="Iniciar viaje a la entrega de <CLIENTE> (abre la app de mapas)"` |
| Hover (escritorio) | relleno `#0d6efd`, texto blanco (Bootstrap por defecto) | igual | igual | — |
| Foco teclado | `outline: 3px solid #0a58ca; outline-offset: 2px` vía `:focus-visible` (mismo anillo que `.mj-escanear`) | igual | igual | — |
| Activo | estado `:active` Bootstrap | igual | igual | — |
| Deshabilitado ("Sin ubicación") | `<button type="button" disabled>` (un `<a>` no se puede deshabilitar) con clase nueva `mj-btn-sinubic`: fondo `#f8f9fa`, borde **discontinuo** `1px dashed #adb5bd`, texto `#495057`, `opacity: 1` (anula el 0.65 de Bootstrap para que se lea), `cursor: not-allowed` | `fa-solid fa-location-dot` (en gris `#6c757d`, decorativo) | "Sin ubicación" | `disabled`, `aria-label="Sin ubicación: el cliente no ha enviado su ubicación"` **[PROPUESTA UX]** |

Notas:
- Se elige **outline-primary** y no relleno para no competir con "Entregar" (verde relleno), que es el CTA principal de la tarjeta; azul es el color de navegación/QR ya usado en la pantalla.
- El estado deshabilitado se distingue por **tres señales** (borde discontinuo, icono distinto, texto distinto), no solo por color u opacidad.
- Con `disabled` el botón no recibe foco por teclado (correcto: no es accionable) pero los lectores de pantalla lo leen al recorrer la tarjeta.
- Ambas variantes ocupan el mismo alto (48 px) para que la tarjeta no salte de tamaño entre facturas con y sin ubicación.

### 4.4 Botón "WhatsApp": especificación (ajuste del existente)

| Estado | Clase / aspecto | Icono | Texto | Atributos |
|---|---|---|---|---|
| Normal | `btn btn-outline-success` (sin cambio), `min-height: 44px` | **`fa-brands fa-whatsapp`** en lugar de `fa-comment` **[PROPUESTA UX]** (más reconocible; ya usado en el proyecto) | "WhatsApp" | `<a target="_blank" rel="noopener">`, `aria-label="Escribir por WhatsApp a <CLIENTE> (abre WhatsApp)"` |
| Foco teclado | `:focus-visible` con `outline: 3px solid #0a58ca; outline-offset: 2px` | — | — | — |
| Oculto | No se pinta (teléfono < 10 dígitos o vacío) | — | — | — |

No hay estado deshabilitado para WhatsApp: por D6 se oculta. "Llamar" no cambia.

### 4.5 Breakpoints

| Ancho | Tarjeta | Comportamiento de "Iniciar viaje" |
|---|---|---|
| < 576 px (móvil, objetivo principal) | Fila 1 Iniciar viaje completo; fila 2 hasta 3 botones; fila 3 Entregar + QR | Abre la app de mapas predeterminada (Android) o la del sistema (iOS) |
| 576-991 px (tableta) | Igual (la columna del mensajero ya está limitada por `.mj-contenido`) | Igual que móvil según el sistema operativo |
| ≥ 992 px (escritorio, Interno) | Igual | Google Maps web en pestaña nueva |

## 5. Especificación de componentes ricos

No aplica KPI ni gráficos (pantalla operativa). No hay componentes nuevos aparte de la clase `mj-btn-sinubic` (§4.3).

## 6. Estados de UI

| Pantalla / componente | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Lista "Por entregar" | Sin cambio (`.mj-cargando` actual) | Sin cambio ("No tienes facturas por entregar.") | Sin cambio (mensaje de conexión) | Tarjetas con los botones según §4.2 | — |
| Botón Iniciar viaje | Se pinta con la tarjeta (no tiene carga propia) | — | Coordenadas inválidas → "Sin ubicación" | Abre la app de mapas con el destino | "Sin ubicación" (§4.3) |
| Botón WhatsApp | Se pinta con la tarjeta | Oculto sin teléfono válido | Oculto con < 10 dígitos | Abre el chat con el texto | No existe (se oculta) |

## 7. Design system aplicado

- No existe `design-system/<proyecto>/MASTER.md` en el repo. **No se generó uno nuevo**: la feature es un ajuste dentro de una pantalla con estilo propio consolidado (`CSS/Mensajero/Mensajero.css`) y generar un MASTER ahora introduciría tokens ajenos. El "design system" de referencia son los valores ya usados en esa hoja de estilos y Bootstrap 5:
  - Color: primario `#0d6efd` / foco `#0a58ca`; éxito `#198754`; texto `#212529`; texto secundario `#495057`; gris icono `#6c757d`; fondo suave `#f8f9fa`; borde `#dee2e6`; borde discontinuo deshabilitado `#adb5bd`.
  - Tipografía: botones 600, 13.5 px (`.mj-acciones .btn`); CTA 700, 15.5 px.
  - Espaciado: gap 8 px entre botones; padding tarjeta 14 px.
  - Radios: los de `.btn` Bootstrap dentro de la tarjeta de 14 px.
  - Sombras: sin sombra nueva.
  - Altura táctil: 44 px botones secundarios, 48 px Iniciar viaje / Entregar.

## 8. Checklist WCAG 2.1 AA

| Criterio | Verificación |
|---|---|
| Contraste texto ≥ 4.5:1 | `#0d6efd` sobre blanco ≈ 4.5:1 (límite, igual que el resto de botones outline-primary del sitio); `#198754` sobre blanco ≈ 4.5:1; "Sin ubicación" `#495057` sobre `#f8f9fa` ≈ 7.8:1 (se anula la opacidad 0.65 de Bootstrap aunque 1.4.3 exime a controles inactivos) |
| Contraste no textual ≥ 3:1 | Borde discontinuo `#adb5bd` sobre blanco ≈ 2.1:1 → la distinción del estado no depende del borde sino del texto e icono (1.4.1 y 1.4.11 cubiertos por el texto "Sin ubicación"); anillo de foco `#0a58ca` ≥ 3:1 |
| Áreas táctiles ≥ 44×44 px | Iniciar viaje 48 px alto × ancho completo; Llamar/WhatsApp 44 px × ≥ 96 px |
| Foco visible | `:focus-visible` con anillo 3 px `#0a58ca` en Iniciar viaje y WhatsApp |
| Teclado | Tab recorre la fila: Iniciar viaje → Llamar → WhatsApp → Devolver → Entregar → QR. Enter activa el enlace (abre la app o la pestaña); "Sin ubicación" queda fuera del orden de tabulación por estar deshabilitado |
| Nombres accesibles | `aria-label` con el cliente en Iniciar viaje y WhatsApp (varias tarjetas en la misma página tendrían si no nombres idénticos); iconos `aria-hidden="true"` |
| Aviso de cambio de contexto | Los `aria-label` de Iniciar viaje y WhatsApp indican que abren otra app (3.2.5 recomendado) |

## 9. Responsive

Mobile-first: la tarjeta ya está diseñada para una columna; los botones nuevos no añaden columnas ni ocultan datos. La fila de "Iniciar viaje" mantiene ancho completo en todos los tamaños y la fila 2 se reorganiza sola con `auto-fit` (1, 2 o 3 botones visibles).

## 10. Decisiones visuales para README

- **Iniciar viaje en su propia fila.** El botón va encima de Llamar/WhatsApp/Devolver a ancho completo, en azul de contorno para no competir con "Entregar".
- **Un solo toque a la app de mapas.** "Iniciar viaje" abre directamente la navegación en la app de mapas predeterminada del celular (Google Maps web en computadora), sin preguntar.
- **Sin ubicación visible, no oculta.** Sin pin válido el botón se ve gris con borde discontinuo y el texto "Sin ubicación", para que el mensajero sepa que el cliente no la envió.
- **WhatsApp con su icono.** El botón usa el logo de WhatsApp y se oculta si el teléfono tiene menos de 10 dígitos.

Propuesta de textos para `Notas_Version.js` (HU-4, `para: ["Delivery", "Interno"]`) **[PROPUESTA UX]**:
- Nuevo: "Botón «Iniciar viaje» que abre tu app de mapas con la ubicación del cliente. Dónde: Mis entregas."
- Mejorado: "El botón WhatsApp abre el chat con un saludo ya escrito para confirmar la ubicación. Dónde: Mis entregas."

## 11. Necesidades de datos para el arquitecto

Por cada factura de "Por entregar" (sin definir contratos):
- Latitud y longitud del pin más reciente de esa factura (o su ausencia), con la precisión guardada (7 decimales).
- Celular (ya existe), nombre del cliente (`CLIENTE`) y del comercio (`EMPRESA`) (ya existen).
- Nombre completo del mensajero asignado (el de la sesión o el elegido en `mjVerMensajero` cuando es un Interno); hoy la cabecera solo usa el primer nombre.

Decisiones técnicas que la UX deja al arquitecto:
- Enlace de navegación por plataforma: Android a la app predeterminada o al selector del sistema; iOS a la app de mapas del sistema; escritorio a Google Maps web en pestaña nueva; respaldo web si no hay app. El toque en el `<a>` debe abrir la app directamente (sin `window.open` diferido).
- Construcción del texto del WhatsApp (codificación de emojis, saltos de línea, `&`, `#`, `+`) y reglas de D3.
- Dónde se valida el rango de coordenadas (servidor o cliente) para decidir "Sin ubicación".

## 12. Trazabilidad

| Comando `search.py` | Resultado elegido |
|---|---|
| `"bottom sheet action choice mobile" --domain ux` | Mobile First (diseñar primero para móvil). Usado en la revisión 1; la hoja inferior se eliminó en la revisión 2 |
| `"disabled button state touch target" --domain ux` | Touch Target Size (44 pt iOS / 48 dp Android) y Disabled States (distinguir claramente el estado inactivo) → 48 px y estado "Sin ubicación" con borde discontinuo + texto propio |
| `"modal dialog escape focus" --domain ux` | Focus States (anillo visible en todo control interactivo) → `:focus-visible` en Iniciar viaje y WhatsApp |
| `"external link new tab" --domain ux` | Fallback sin coincidencia útil (resultados sobre z-index y scripts) → se aplica `target="_blank" rel="noopener"` + aviso en `aria-label` por criterio WCAG |

No se ejecutó `--design-system --persist` (ver §7). Memoria del proyecto consultada leyendo `Inicio.md`, la spec y los UX previos (las herramientas `graph_query_related` no estaban disponibles en esta sesión).

## 13. Preguntas abiertas (no bloquean)

- Q1-Q3 eliminadas en la revisión 2 (hoja inferior y elección de app retiradas por el dueño).
- **Q4.** Cambio de icono de WhatsApp (`fa-comment` → `fa-brands fa-whatsapp`) y redacción del `aria-label` de "Sin ubicación": confirmar con el dueño.
- **Q5.** La spec aprobada aún dice D1 "el mensajero elige entre Google Maps y Waze"; el product-owner debe actualizarla al cambio del dueño de la revisión 2 antes del ADR.

Diseño UX listo para el arquitecto
