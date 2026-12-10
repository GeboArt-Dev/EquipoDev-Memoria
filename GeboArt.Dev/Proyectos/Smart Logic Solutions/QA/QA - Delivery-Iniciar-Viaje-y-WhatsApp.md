---
tipo: qa
proyecto: Smart Logic Solutions
feature: delivery-iniciar-viaje-y-whatsapp
fecha: 2026-12-10
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/89
rama: feat/89-delivery-viaje-whatsapp
tags: [smart-logic-solutions, qa]
---

# QA - Delivery: Iniciar viaje y WhatsApp con mensaje predefinido

[[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Delivery-Iniciar-Viaje-y-WhatsApp|Spec - Delivery-Iniciar-Viaje-y-WhatsApp]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010 - Delivery Iniciar viaje y WhatsApp]] · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Delivery-Iniciar-Viaje-y-WhatsApp|UX - Delivery-Iniciar-Viaje-y-WhatsApp]] · Issue #89

## Veredicto: **APROBADO**

Sin hallazgos bloqueantes ni mayores. Quedan 3 hallazgos menores (cosméticos) y la prueba manual en dispositivo real (M1-M8) y la ejecución de los casos SQL C1-C9, que no se pueden cubrir desde este entorno.

## 1. Ejecución de la suite (como el CI, `backend-iis-deploy.yml`)

| Paso | Resultado |
|---|---|
| MSBuild `SLS_MVC.sln` Release | OK, 0 errores (solo avisos CS0168 existentes en CapaDatos) |
| `DbMigrator validate --dir mssql_database/Migrations` | OK; lista la 026 (SHA-256 `42c76861…`) |
| `csc` con los 31 archivos del workflow + `WhatsAppUnitTests.exe` | **1829 APROBADOS, 0 FALLIDOS** (antes 1823: +6 `Test_Viaje001-006`) |
| `node --test` Etiquetas + Notas + Liquidacion + WhatsAppBot + Mensajero | **405 pruebas, 405 OK, 0 fallos** (antes 393: +11 en `Tests/Mensajero` y +1 J12 en Notas) |

Desglose: `Tests/Mensajero` 11/11 (J1-J11); WhatsAppBot 275/275; Notas incluye J12 en verde.

## 2. Tabla de verificación (criterio Gherkin → test)

| Criterio Gherkin | Test asociado / evidencia | Resultado |
|---|---|---|
| HU-1 Entrega con coordenadas: botón habilitado, mismos 7 decimales, sin pantalla intermedia (`<a href>` nativo) | J1, J2, J9; `Test_Viaje005` (sin `MJ_Viaje` ni `offcanvas`); revisión de `htmlBotonViaje` | OK |
| HU-1 Varios pines: el más reciente | SP lee `SLS_WA_CONVERSACION` (1 fila por factura, se sobrescribe); `Test_Viaje002`; SQL C1 | OK (SQL pendiente de ejecución real) |
| HU-1 Sin coordenadas: "Sin ubicación" deshabilitado, sin app | J9 (`<button disabled>` sin `href`); SQL C2, C3 | OK |
| HU-1 Coordenadas fuera de rango | J1 (`95`, `-181`, `NaN`, `""`, `null`, una sola coordenada → null) + J9; SQL C4-C6; verificado a mano: `90.0000001` → null y `-90,-180` válido | OK |
| HU-1 Android (app predeterminada / sin predeterminada) | J2 (igualdad exacta del `intent:` con `scheme=geo` y fallback), J3 (userAgents) | OK por código; M1-M3 manual |
| HU-1 iPhone | J2 (`https://maps.apple.com/?daddr=…&dirflg=d`), J3 (Safari iPhone, CriOS, iPadOS "Macintosh" con 5 toques) | OK por código; M4 manual |
| HU-1 Escritorio, pestaña nueva y lista abierta | J2, J9 (`target="_blank" rel="noopener"`) | OK por código; M5 manual |
| HU-1 Devolución "POR REVISAR" | J9 con `DEVOLUCION_ESTADO`; `Mensajero.js` pinta `htmlBotonViaje` antes del bloque Devolver; SQL C9 | OK |
| HU-2 Mensaje completo (D4): literal, 4 bloques, 5 emojis, "compartió", "Smart Logistic Solution", no se envía solo | J5; verificado a mano `textoWhatsApp(...) === literal del ADR` → `true`; el enlace solo prellena (`api.whatsapp.com/send?phone&text`) | OK |
| HU-2 Caracteres especiales (tildes, ñ, `&`, `#`, `+`, comillas) | J8 (`searchParams.get("text")` devuelve el texto exacto; sin `\n`, `#` ni espacios crudos; sustituto huérfano no lanza) | OK |
| HU-2 Sin nombre del cliente (D3) → `📦🚚 Hola,` | J6, J7 (8 combinaciones sin `[NOMBRE`, `null`, `undefined`); verificado con cliente de solo espacios | OK |
| HU-2 Sin comercio (D3) → `Soy <m> de Smart Logistic Solution.` | J6, J7; verificado con comercio de espacios | OK |
| HU-2 Interno viendo a otro mensajero (D5) | J11 (texto con "Soy Pedro Gómez de Smart Logistic Solution"); SP: `MENSAJERO_NOMBRE` = `DELIVERY.NOMBRE` de `DA.DELIVERY_ID` (SQL C7); M8 manual | OK |
| HU-2 Devolución "POR REVISAR" con teléfono válido | `htmlBotonWhatsApp` no depende de la devolución; J10 | OK |
| HU-2 Android, iPhone, escritorio con texto idéntico | Un solo enlace `api.whatsapp.com/send` para las 3 plataformas (J10); emojis como escapes `\u{…}` | OK por código; M6 manual |
| HU-3 Sin teléfono: sin Llamar ni WhatsApp; Iniciar viaje independiente | J4 (`""`/`null` → null), J10; `Mensajero.js`: `tel ?` para Llamar y `htmlBotonViaje` fuera del condicional | OK |
| HU-3 Menos de 10 dígitos (D6): WhatsApp oculto | J4 (9 dígitos → null), J10 (`""`); verificado con `809555123` | OK |
| HU-3 Formatos "(809) 555-1234", "+1 809 555 1234", "8095551234" → mismo número | J4 (los 3 → `18095551234`) | OK |
| HU-4 Nota de versión: entrada nueva al inicio, "nuevo" Iniciar viaje y "mejorado" WhatsApp, "Dónde: Mis entregas", `para` Delivery e Interno | J12 (no fija el número de versión); `Notas_Version.js` entrada 2.11.0 | OK |
| HU-4 Clave de NOVEDADES cambiada respecto a 2.10.3 | `Test_Viaje006` (Delivery e Interno distintas de `v230` / `v2103`); `Tutor.js` → `2026-12-v2110` | OK |
| HU-4 README (versión, registro de cambios, nº de pruebas) y tests de novedades coherentes sin fijar versión | Sección 5 de este informe; J12 y `Test_Viaje006` sin número de versión | OK |
| HU-5 Historial / Recoger | Won't (fuera de alcance); sin cambios en esas pestañas | N/A |

Contratos del ADR comprobados: `Test_Viaje001` (formato de la migración: par up/down, ASCII sin BOM, sin `USE`, con `GO`, compuerta con 3 objetos), `Test_Viaje002` (20 columnas, `WHERE` y `ORDER BY` de la 001 + 3 columnas), `Test_Viaje003` (down restaura la 001 y el volcado coincide con el up), `Test_Viaje004` (`decimal?`, `decimal?`, `string`), `Test_Viaje005` (orden de scripts, csproj, sin `wa.me`).

## 3. Revisión de los ajustes a pruebas existentes

- **Rev M6** (`Tests/WhatsAppBot/BotEntradaKeepAliveTests.cs`): el texto esperado pasó a `"…Tests/WhatsAppBot, Tests/Mensajero) failed"`. Sigue protegiendo lo mismo (el mensaje de error del paso de node nombra las carpetas ejecutadas) y ahora además obliga a que `Tests/Mensajero` esté en el mensaje. Correcto. La descripción de la aserción sigue diciendo "nombra Tests/WhatsAppBot" (cosmético).
- **Regex de Liquidacion** (`pago-liquidacion-gestion.test.js`): `Delivery: '2026-12-v230'` pasó a `Delivery: '2026-12-v2\d{2,3}'`. La prueba conserva el formato y las claves de Cliente (`v24x`) e Interno (`v2xx`). Pierde la protección de que Delivery no cambie de clave por accidente (antes solo `v230`). Es un cambio exigido por HU-4 (Delivery debe ver el aviso otra vez), la relajación es mínima y `Test_Viaje006` cubre que cambie respecto a `v230`. Aceptable.

## 4. Visual Definition of Done

| Aspecto | Resultado |
|---|---|
| Layout | Sin cambios en el shell. Fila 1 de ancho completo (`grid-column: 1 / -1`, 48 px) dentro de `.mj-acciones`, antes de Llamar / WhatsApp / Devolver / Entregar. Conforme a UX §4.1 y ADR §3. OK |
| Iconografía | Font Awesome Free 6.5.1 (cargado por `Scripts/fontawesome/all.min.js`): `fa-diamond-turn-right`, `fa-location-dot`, `fa-brands fa-whatsapp`, todos con `aria-hidden="true"`; el icono de WhatsApp sustituye a `fa-comment`. Verificado que las 3 clases existen en `Content/all.min.css` 6.5.1. OK |
| Estados | Habilitado (`btn-outline-primary`), deshabilitado "Sin ubicación" (borde discontinuo `#adb5bd`, fondo `#f8f9fa`, texto `#495057` ≈ 7:1, `opacity: 1`), sin teléfono (WhatsApp ausente), "POR REVISAR" (igual que asignada). Los estados de carga, vacío y error de la lista no cambian. Éxito y deshabilitado cubiertos; no aplica carga propia porque no hay petición por toque. OK |
| Accesibilidad WCAG 2.1 AA | Elementos nativos `<a>` y `<button disabled>` (el deshabilitado no recibe foco); `min-height` 48 px (44 px el resto, ≥ 44); `:focus-visible` de 3 px `#0a58ca`; `aria-label` empieza por el texto visible ("Iniciar viaje…", "Sin ubicación…") y avisa de que se abre otra app (2.5.3); `rel="noopener"` en `target="_blank"`; `esc()` en textos y atributos (verificado con `<b>&"` en el nombre). OK |
| Gráficos / KPI | No aplica: no es pantalla analítica. |
| Orden de carga | `Mensajero_Enlaces.js` antes de `Mensajero.js` y `Mensajero.css` después de Bootstrap (gana el empate de especificidad sobre `.btn:disabled`). OK |

## 5. README (Q3)

`README.md` actualizado siguiendo las versiones anteriores (2.10.0 y 2.10.3):
- Número de pruebas C#: **1823 → 1829** (sección 3 y etapas del pipeline).
- Registro de cambios: entrada `v2.11.0 (feat, Mis entregas del mensajero…; ADR 010)` al inicio, con "1829 de C# y 405 de JS en verde".
- Sección 14, "Iniciar viaje y WhatsApp con mensaje predefinido (v2.11.0)", con `### 📦 Nuevas Capacidades y Cambios` y `### 🔧 Referencia Técnica de Funciones y Hooks` (9 funciones de `MJ_Enlaces`, 3 propiedades de la entidad, migración 026 y script de casos).
- La versión prevista es 2.11.0, pero el CI hace el bump: `VERSION` y `Web.config` no se tocaron, y ninguna prueba fija el número. Mensaje de commit recomendado: `feat(mensajero): iniciar viaje y WhatsApp con mensaje predefinido` (el CI sube la versión menor). Si el número real difiere, solo hay que ajustar la entrada del README. Antes de empezar otro trabajo: `git pull --tags`.

## 6. Bugs y hallazgos

| # | Severidad | Hallazgo | Pasos / esperado vs obtenido |
|---|---|---|---|
| H1 | Menor | `aria-label` con cliente vacío queda "Iniciar viaje a la entrega de  (abre la app de mapas)" (doble espacio, frase cortada). | Fila con `CLIENTE` vacío y coordenadas válidas. Esperado: etiqueta sin hueco ("Iniciar viaje a la entrega (abre la app de mapas)"). Obtenido: hueco. No afecta a la función. |
| H2 | Menor (cosmético) | `.btn:disabled` de Bootstrap aplica `pointer-events: none`, por lo que el `cursor: not-allowed` de `.mj-btn-sinubic` nunca se ve. | Pasar el ratón sobre "Sin ubicación" en escritorio. En el móvil no tiene efecto. |
| H3 | Informativo | Un pin en (0, 0) se considera válido (no hay regla en la spec que lo excluya). | Fuera de alcance; el SP guarda NULL cuando falta el pin. |
| H4 | Informativo | Los `\u{1F4E6}` del módulo requieren ES2015; un navegador antiguo (< Chrome 44) no podría cargar `Mensajero_Enlaces.js`. | Riesgo bajo para móviles actuales; ya asumido en el ADR (emojis como escapes). |
| H5 | Informativo | La spec dice "6 emojis" y enumera 5; manda el literal aprobado (5), como indica el ADR §9. | — |

Sin bugs de severidad bloqueante, crítica o mayor.

## 7. Pendientes (no ejecutables en este entorno)

**Manual en dispositivo real** (≥ 5 facturas de prueba):
- M1 Android (Chrome) con app de mapas predeterminada: un toque abre esa app con el destino.
- M2 Android (Chrome) sin apps de mapas: abre Google Maps web (fallback del intent).
- M3 Android sin app predeterminada: aparece el selector del sistema (con Waze si está instalada); repetir en Samsung Internet. Si falla, aplicar la contingencia `geo:` del ADR §2.3.
- M4 iPhone: abre Apple Maps con la ruta en coche.
- M5 Escritorio: pestaña nueva con Google Maps y `/Delivery/Home` sigue abierta.
- M6 WhatsApp en Android, iPhone y Web/Escritorio: el texto y los emojis son idénticos (la redirección de `wa.me` ya se evitó con `api.whatsapp.com/send`).
- M7 Teclado: Tab llega a "Iniciar viaje"; "Sin ubicación" no recibe foco.
- M8 Interno que cambia de mensajero con `mjVerMensajero`: el texto usa el nombre elegido.

**SQL en BD de pruebas** (LocalDB descartable con la base completa 001→026): `DbMigrator validate` → `up` → ejecutar `mssql_database/tests/026_mensajero_facturas_ubicacion_casos.sql` (C1-C9, con `ROLLBACK`; `THROW 51026` si falla) → `down --steps 1 --confirmar` → `up`. QA solo verificó la 026 estáticamente (`validate`, `Test_Viaje001-003`); la lógica de `BETWEEN` y el `LEFT JOIN` no se ejecutó contra datos reales.
