---
tipo: planificacion
proyecto: "Portal Institucional LMD"
etapa_respira: "Planificacion"
estado: "aprobado"
bloqueo_id: "BLK-RESPIRA-PortalInstitucionalLMD-20261119"
fecha: "2026-11-19"
presupuesto_total_usd: 0.00
tags: ["portal-institucional-lmd","planificacion","gobernanza-n3"]
---

# Planificación Estratégica y Backlog: Portal Institucional LMD

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Notas de apoyo: [[Estimacion de Historias]] (product-owner) · [[Recursos y Presupuesto]] (account-lead) · Sistema: [[ADR-Hibrido]] · [[Matriz de Eventos de Medicion]] · Estructura: [[Narrativa-y-UX]] · Revelación: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Decisiones: [[Decision - Aprobacion Revelacion 2026-11-19]] · [[Decision - Aprobacion Estructura 2026-11-19]] · [[Decision - Aprobacion ADR Sistema 2026-11-19]] · Bloqueo: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes]]

Taxonomía: `[Seguro]` verificado en el vault o el código · `[Probable]` inferencia con alta confianza · `[Especulando]` hipótesis sin contrastar.

**Diagnóstico consolidado (AI COO).** El plan es ejecutable en calendario pero no en economía: el backlog suma **432 pts en 11 sprints de 2 semanas (2026-11-23 a 2027-04-23)** `[Seguro]` según [[Estimacion de Historias]], y el presupuesto **no está documentado** (`presupuesto_total_usd: 0.00`, nota "no documentado") `[Seguro]` según [[Recursos y Presupuesto]]. El calendario no lo limita la capacidad de código, sino las aprobaciones del dueño, las dependencias externas (Jurídica, TIC, Comunicaciones, METM, MAE, OAI) y el plazo duro de A3 (vence 2027-04-01), que no depende de ninguna línea de código `[Seguro]`.

**Inconsistencias resueltas en la consolidación:**
- Fecha de solicitud A2+B2: el Perfil fija 2027-02-28; la estimación la lleva a ≤ 2027-03-12 por el despliegue Nivel 3 posterior al QA. Se adopta 2027-03-12 como **propuesta** y se eleva al dueño como **RC-6** (no se resuelve unilateralmente).
- Analítica: el ADR y la Matriz aún describen Matomo como opción vigente, contradiciendo la decisión aprobada (GA4). Se corrige en **HU-00.2 (S1)**, antes de cualquier Spec o código de medición.
- Numeración de riesgos: la estimación usa RC-1…RC-11 (calendario) y la nota de presupuesto RC1…RC10 (costo). En este documento, "RC-n" con guion = calendario; "RCn" sin guion = costo.

---

## 1. Backlog Consolidado de Entregables (Marketing + Software)

### 1.1 Totales por ola `[Seguro]` (fuente: [[Estimacion de Historias]] §1, Totales)

| Ola | Ventana | Bolsa A (agentes) | Bolsa B (dueño y externos) | Total | Must | Should | Could | Won't |
|---|---|---|---|---|---|---|---|---|
| P0 · Decisiones e insumos, sin código | 2026-11-23 a 2026-12-31 | 37 | 47 | **84** (1 hecho) | 75 | 9 | 0 | 0 |
| P1 · Código para A2+B2 | 2027-01-04 a 2027-02-26 (colchón en marzo) | 228 | 12 | **240** | 193 (183 A + 10 B) | 44 | 3 | 0 |
| P2 · Madurez | desde 2027-03-15 (preparación) / 2027-04 | 97 | 11 | **108** | 10 | 24 | 58 | 16 |
| **Total** | | **362** | **70** | **432** | 278 | 77 | 61 | 16 |

P2: **61 pts** caben en S9-S11 y **47 pts** quedan después del 2027-04-23. Won't (16 pts): EP-34 (GA4 Measurement Protocol), EP-36 (Lightning CSS) y HU-35.4 (actualizador endurecido).

### 1.2 Desarrollo (bolsa A, agentes)

El detalle de cada historia, criterios de aceptación y dependencias está en [[Estimacion de Historias]]. Aquí se agrupa por responsable principal; toda historia de código pasa por qa-engineer y code-reviewer (Definition of Done).

**Preparación (product-owner, ux-designer, architect, data-analyst)**
- HU-00.2 · Ajuste del ADR y la Matriz a GA4 (3 pts, S1, architect + data-analyst). Alcance aprobado por la Decisión del 2026-11-19: GA4 con Consent Mode v2; `medicion.proveedor` solo `ninguno | ga4`; ID de medición como **constante de configuración** (no en `lmd_portal_options`); **0 eventos antes del consentimiento** (K17 se redefine o retira); **código ONE** de dos dígitos en lugar de `provincia_id`; retirar `origen_datos`/`data_source`/`X-LMD-Data-Source` contradictorios y reconciliar con `meta.frescura`; sin eventos de tamaño de texto ni contraste; límites de GA4 verificados por data-analyst `[Probable]`.
- HU-PR1 Specs P1 (8), HU-PR2 UX P1 (13), HU-PR3 ADR de feature P1 (8) en S1-S3; HU-PR4/PR5 Specs, UX y ADR de P2 (10) en S9.
- HU-05.2 Catálogo ONE verificado (2, S2, data-analyst).

**Frontend (frontend-dev, con ux-designer)**
- EP-10 hijo reescrito sobre el catálogo (HU-10.2) · EP-13 tokens, Poppins autoalojada, sprite SVG y retiro de Tailwind (HU-13.1, HU-13.2) · EP-14 portada D4 y Actualidad conmutable carrusel/destacada (HU-14.1, HU-14.2) · EP-15 migas, barra de herramientas, búsqueda con conteo (HU-15.2 a 15.4) · EP-17 banner de consentimiento y eventos GA4 (HU-17.1, 17.3, 17.4) · EP-20 cabecera, pie, menú de interés y logo oficial (HU-20.2 a 20.4) · HU-12.3 cliente del directorio · HU-T7 fix de provincia (commit solo con autorización) · HU-T11 E1 (Could).

**Backend (backend-dev)**
- EP-10 un solo `<main>`, `lmd_portal_options` y migración con `--dry-run` (HU-10.1, 10.3, 10.4) · EP-11 integridad: sin mock, 503 honesto, sellos con vigencia, CPT `lmd_indicador` (HU-11.1 a 11.5) · EP-12 caché acotada, circuit breaker, código ONE v1.1 (HU-12.1, 12.2) · EP-13 terceros con SRI (HU-13.3) · EP-14 `GET /cifras`, lugar y fuente (HU-14.3, 14.4) · EP-15 metadatos/JSON-LD y sitemap (HU-15.1, 15.5) · EP-16 secretos solo en constantes, actualizador desactivado, `wp_unslash` (HU-16.1 a 16.3) · EP-17 GA4 cargado por el padre tras el consentimiento (HU-17.2) · EP-19 `lmd_log` y Site Health · HU-T8/T12 empaquetado de releases · P2: EP-30 OpenAPI, EP-31 entidad, EP-32 boletín (Could), EP-35 saneamiento.

**QA (qa-engineer, code-reviewer)**
- HU-18.1 entorno aislado y PHPUnit (S3, **depende de Q5**) · HU-18.2 tests node en `tests/js/` · HU-18.3 accesibilidad AA y E2E (axe, validador, NVDA, zoom 200 %, reflujo 320 px) · HU-18.4 Lighthouse CI con presupuestos · HU-18.5 README y hooks · QA y revisión de cada historia de código.
- Sin entorno aislado: validación limitada a `php -l` y tests de node; no se afirma comportamiento en runtime `[Seguro]` (instrucciones del proyecto).

### 1.3 Marketing

**No aplica paid media ni CRM comercial** `[Seguro]`: el ADR declara no aplicables CAPI (§4.1) y CRM comercial (§5.1); quedan fuera píxeles publicitarios, remarketing y Google Signals. Lo único asimilable es la **medición institucional con GA4** (EP-04, EP-17) y, en P2, el **boletín con doble opt-in** (EP-32, proveedor por decidir, Nivel 3 si tiene costo).

### 1.4 Contenido, Comunicaciones, Jurídica y Dueño (bolsa B)

| Responsable | Entregables | Historias | Fecha límite |
|---|---|---|---|
| Dueño + Comunicaciones | Neutralizar en producción cifras ficticias, sellos vencidos y enlaces `#` (Nivel 3) | HU-T1 | S1 (contenido ≤ 2026-12-04) |
| Comunicaciones | Paquete de marca (logo e isotipo vectoriales); si no llega, logo provisional | HU-T6, HU-20.4 | 2027-01-29 |
| Jurídica + Comunicaciones | Banner, política de privacidad con tabla de cookies GA4, términos de uso | HU-04.1, HU-T5 | 2026-12-31 |
| Dueño + Jurídica + MAE/TIC/Planificación | Paquete documental A2 (Política de Portales, resolución CIGETIC, accesibilidad AA, contraseñas con MFA, plan de métricas) | HU-T4 | 2027-02-26 |
| Dueño + Oficial OAI | Preparación y solicitud de renovación A3 | HU-T2, HU-T3 | Objetivo 2027-02-19 · límite 2027-03-01 |
| Dueño + TIC | Inventario de producción en solo lectura (sin secretos); plan y ejecución de rotación de secretos; propiedad GA4 e ID | HU-01.1, HU-02.1, HU-16.4, HU-04.2 | S1, S2, S8, S3 |
| architect + METM | Contrato técnico confirmado por escrito | HU-03.1 | 2026-12-18 |
| data-analyst + Planificación | Fichas de 3 a 4 indicadores con fuente y fecha de corte | HU-05.1 | 2026-12-31 |
| Dueño | Aprobaciones de Specs, UX, ADR, QA; ventanas Nivel 3; solicitudes OGTIC | HU-T9, HU-T10, HU-T13 | Ver §2 |

---

## 2. Cronograma de Sprints y Fechas Clave

Capacidad supuesta: **48 pts/sprint de agentes** (S3 = 30, S4 = 42, S5 = 38, S9 = 44 por feriados) `[Especulando]`, sin velocidad histórica. Bolsa B: el dueño aprueba **máx. 3 artefactos/semana** y **1 ventana N3 por sprint** `[Especulando]`. Calendario completo en [[Estimacion de Historias]] §2.2.

| Sprint | Fechas | Objetivo | Hito |
|---|---|---|---|
| S1 | 2026-11-23 a 12-04 | HU-00.2 (GA4 en ADR/Matriz), inventario, HU-T1, inicio de Specs | — |
| S2 | 12-07 a 12-18 | Specs P1, contrato METM, textos legales en revisión | Specs P1 aprobadas ≤ 2026-12-18 |
| S3 | 12-21 a 2027-01-01 | UX y ADR de feature, entorno aislado, ID GA4 en staging | **Fin de P0: 2026-12-31** |
| S4 | 2027-01-04 a 01-15 | Frontera padre/hijo, opciones, migración `--dry-run` | Recalibración de velocidad · **Decisión A3 sin backoffice: 2027-01-15** |
| S5 | 01-18 a 01-29 | Integridad, retiro de Tailwind, secretos en constantes | Logo oficial o provisional: 2027-01-29 |
| S6 | 02-01 a 02-12 | Portada D4, SEO, barra, cabecera/pie, banner | **48/48 pts, sin holgura** |
| S7 | 02-15 a 02-26 | Cierre Must A2/B2, GA4 en staging, release P1 | **Solicitud A3 objetivo 2027-02-19 (límite 03-01)** · **Fin P1 (code-complete + QA): 2027-02-26** |
| S8 | 03-01 a 03-12 | Despliegue N3 (HU-T9 + rotación HU-16.4), Should de P1 | Despliegue ≤ 2027-03-05 · **Solicitud A2+B2 ≤ 2027-03-12 (RC-6)** |
| S9 | 03-15 a 03-26 | Cierre P1, segundo release (N3), preparación P2 | Reserva OGTIC 15 pts |
| S10 | 03-29 a 04-09 | OpenAPI, recurso de entidad, prefijo `lmd_` | **Vencimiento A3: 2027-04-01** |
| S11 | 04-12 a 04-23 | Saneamiento, base del boletín | Fin de la ventana planificada |

Solicitud de E1:2026: 2027-03-31 según el Perfil, condicionada al paquete documental de Comunicaciones; HU-T11 sigue como Could hasta que el dueño confirme `[Probable]`.

### 2.1 Camino crítico `[Probable]`

1. **Código A2/B2:** HU-PR1 → HU-PR2 → HU-PR3 (aprobaciones en diciembre) → HU-18.1 (Q5) → EP-10 (S4) → EP-11/EP-13 (S5) → EP-14/EP-15/EP-20 (S6) → EP-17/HU-18.3 (S7) → HU-T8 → **HU-T9 (N3)** → HU-T10. **Holgura: 0 pts en S6 y 1 pt en S7.**
2. **Medición:** HU-04.1 (Jurídica ≤ 2026-12-31) → HU-17.1 (S6) → HU-17.2/17.3 (S7) → activación en HU-T9.
3. **A3 (sin código):** acceso al backoffice de datos.gob.do + texto A3:2014 → HU-T2 → HU-T3 (≤ 2027-03-01) → vencimiento 2027-04-01. Riesgo entero en la bolsa B `[Seguro]`.
4. **Documental A2:** HU-T4 (Jurídica y MAE). Sin firma no hay solicitud, aunque el código esté completo `[Seguro]`.

### 2.2 Riesgos de calendario (síntesis; detalle en [[Estimacion de Historias]] §3.2)

| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| RC-1 | Velocidad real < 48 pts | `[Especulando]` · Alto | Recalibrar al cerrar S4; mover Must flexibles (10 pts) y Should a S8 |
| RC-2 | ~19 aprobaciones en diciembre (7 Specs, 5 UX, 7 ADR) con feriados; supera 3/semana en algunas semanas | `[Probable]` · Alto | Agrupar Specs (máx. 7), aprobar por lotes; épica sin ADR al 2026-12-31 no entra en S4 |
| RC-3 | Sin entorno aislado (Q5/R10) | `[Probable]` · Alto | HU-18.1 en S3; sin él, CA-18/CA-19 no verificados |
| RC-4 | Jurídica aprueba textos después del 2026-12-31 | `[Probable]` · Medio | Adaptador con `proveedor = ninguno`; 5.04.3 declarado en curso |
| RC-5 | Sin acceso al backoffice de datos.gob.do | `[Seguro]` (hoy no hay acceso) · Alto | Decisión del dueño el 2027-01-15 |
| RC-6 | Solicitud A2+B2 pasa de 2027-02-28 a ≤ 2027-03-12 | `[Probable]` · Medio | Si el 28/02 es firme, el despliegue se limita a lo aprobado al 2027-02-24 |
| RC-7 | OGTIC exige `/transparencia` (Joomla) en A2 | `[Probable]` · Alto | Fuera de plan; abriría una fase sin capacidad asignada |
| RC-8 | Rondas de observación de la OGTIC desconocidas | `[Especulando]` · Medio | Reserva de 15 pts/sprint en S9-S11 |
| RC-9 | La rotación de secretos rompe METM en producción | `[Probable]` · Alto | HU-16.4 dentro de HU-T9, probada en staging, con vuelta atrás |

### 2.3 Supuestos

- Capacidad de 48 pts/sprint de agentes y de aprobación del dueño (3 artefactos/semana, 1 ventana N3/sprint) `[Especulando]`.
- Las estimaciones no incluyen rondas de observación de la OGTIC `[Especulando]`.
- Traslados de feriados según Ley 139-97 por confirmar `[Probable]`.
- Producción sigue en solo lectura hasta cada ventana N3 aprobada `[Seguro]`.
- Las fechas del Perfil son metas internas hasta que el dueño las declare compromisos (pregunta 4 de [[Recursos y Presupuesto]]).

---

## 3. Desglose Presupuestario y Asignación de Recursos

**`presupuesto_total_usd: 0.00` — no documentado** `[Seguro]` (ausencia). No existe en el vault presupuesto, contrato, honorarios, moneda, fuente de fondos ni modalidad para el Portal Institucional. **No se inventan cifras ni se estiman horas o costos**, y el 0.00 documentado para METM pertenece a otro proyecto y **no se extrapola** ([[Recursos y Presupuesto]] §6).

### 3.1 Rubros (plantilla vacía, a completar por el dueño)

Los 8 rubros están en [[Recursos y Presupuesto]] §2: desarrollo P0, P1 y P2; QA; diseño y contenido; licencias y servicios; tiempo del dueño; contingencia (% por decidir). Todas las celdas de horas, tarifa y costo están en blanco.

### 3.2 Licencias y servicios conocidos

- Sin costo de licencia: GA4 `[Seguro]`, Poppins SIL OFL `[Seguro]`, Bootstrap MIT y Kit SDD `[Probable]`, herramientas de desarrollo `[Probable]` (requieren autorización para instalarse).
- Sin costo documentado: hosting srvadm01 (existente), object cache (Q6), proveedor de boletín (P2), trámite OGTIC. **Todo costo mayor a 0 es Nivel 3.**

### 3.3 Asignación de recursos por departamento

| Departamento | Recursos | Olas | Disponibilidad |
|---|---|---|---|
| Producto y diseño | product-owner, ux-designer, architect | P0, P1, P2 | Agentes; limitados por aprobaciones del dueño |
| Desarrollo | backend-dev, frontend-dev | P1, P2 | Agentes; 48 pts/sprint supuestos |
| QA | qa-engineer, code-reviewer | P1, P2 | Agentes; dependen del entorno aislado (Q5) |
| Datos y medición | data-analyst | P0 a P2 | Agente |
| Cuenta y gobernanza | account-lead, operations-director | P0 a P2 | Agentes |
| LMD | Dueño, Comunicaciones, Jurídica, TIC, Planificación/OAI, MAE | P0, P1 | **Ninguna confirmada** |
| Externos | Equipo METM, OGTIC | P0 a P2 | METM intrainstitucional; OGTIC no controlable |

### 3.4 Riesgos de costo (de [[Recursos y Presupuesto]] §4.2)

Altos: RC1 (`/transparencia` dentro de A2, fase Joomla no planificada), RC3 (pérdida de configuración al activar el hijo), RC4 (sin entorno aislado, retrabajo tras el deploy), RC8 (pérdida de A3 por falta de acceso a datos.gob.do). Medios: RC2, RC5, RC7, RC10. Especulativos: RC6 (object cache o boletín con costo), RC9 (licencia de iconos).

---

## 4. Compuerta de Aprobación de la CEO (Gobernanza Nivel 3)

**Bloqueo:** `BLK-RESPIRA-PortalInstitucionalLMD-20261119` · **Estado: esperando aprobación** · Registrado en [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes]].

La decisión de esta compuerta **la firma el dueño/CEO**. Este documento no la da por aprobada; ningún agente puede aprobarla en su nombre.

### 4.1 Qué se aprueba exactamente con esta compuerta

1. **Alcance:** backlog de 432 pts (P0 84 · P1 240 · P2 108), con `/transparencia` (Joomla), CRM comercial, paid media, CAPI y las Won't (16 pts) fuera de alcance.
2. **Plan:** 11 sprints de 2 semanas del 2026-11-23 al 2027-04-23, con el supuesto de capacidad y la regla de recalibración al cierre de S4.
3. **Olas:** P0 sin código hasta el 2026-12-31; P1 code-complete con QA el 2027-02-26; P2 desde S9, con 61 pts dentro de la ventana y 47 después.
4. **Ventanas N3 previstas (1 por sprint como máximo):** HU-T1 en S1 (neutralizar contenido en producción); HU-T9 + HU-16.4 en S8 (reservada 2027-03-01 a 03-05); HU-T13 en S9 (segundo release).
5. **Inicio inmediato de S1:** HU-00.2 (ajuste del ADR y la Matriz a GA4) y HU-PR1 (Specs P1).

### 4.2 Lo que esta compuerta NO autoriza (requerirá confirmación puntual por escrito en su momento)

- **Activar GA4 en producción** (propiedad, ID de medición como constante en `wp-config.php`); solo si CA-12 da 0 cookies antes del consentimiento.
- **Desplegar y activar el tema hijo** en producción, incluida la migración de opciones (primero `--dry-run`).
- **Desactivar el actualizador de GitHub** en producción (`LMD_GITHUB_UPDATER_ENABLED = false`).
- **Mover los secretos a `wp-config.php`**, rotar la clave de METM y el token de GitHub y borrar las opciones antiguas (con acta, sin valores).
- Cualquier commit, push, release o despliegue (incluido el fix de provincia, HU-T7).
- Instalar dependencias o montar el entorno aislado (Q5).
- Cualquier gasto, servicio con costo o compromiso legal.
- Cada Spec, UX y ADR de feature, que siguen su propio flujo de aprobación.

### 4.3 Decisiones pendientes del dueño

| # | Decisión | Fecha límite sugerida | Impacto si no se decide |
|---|---|---|---|
| D1 | **RC-6:** ¿solicitud A2+B2 el 2027-02-28 (firme) o ≤ 2027-03-12? | Antes de S1 | Si 28/02 es firme, se recorta el alcance desplegado |
| D2 | **Presupuesto:** monto, moneda, fuente, modalidad, contingencia y tope para servicios nuevos (8 preguntas de [[Recursos y Presupuesto]] §5) | Antes de S4 | El plan sigue sin base económica; todo gasto queda bloqueado |
| D3 | **Fechas firmes:** ¿P0 2026-12-31, P1 2027-02-26/28, A3 2027-03-01 y E1 2027-03-31 son compromisos con LMD/OGTIC o metas internas? | Antes de S1 | Sin prioridad clara entre alcance y fecha |
| D4 | **Entorno de QA aislado (Q5)** y staging equivalente a producción con TIC | ≤ 2026-12-18 | Sin validación en runtime; CA-18/CA-19 no verificados |
| D5 | **Acceso a datos.gob.do:** gestionar el acceso o renovar A3 solo con lo observable | Punto de decisión 2027-01-15 | Riesgo de perder la única certificación activa (A3, vence 2027-04-01) |
| D6 | Capacidad de aprobación (3 artefactos/semana, 1 ventana N3/sprint) y agrupar Specs P1 en máx. 7 notas | Antes de S1 | El calendario de P1 se alarga |
| D7 | Titular de la propiedad GA4 (TIC o Comunicaciones), Site Kit y redefinición de K17 | S1 (entra en HU-00.2) | HU-00.2 queda incompleta |
| D8 | Responsables de indicadores y de verificar sellos (Q4) | 2026-12-31 | La sección Dato no se publica |

### 4.4 Métricas de evaluación

- Must de código P1 con QA APROBADO y revisión sin Bloqueantes: 183/183 pts al 2027-03-12; ≥ 173 pts al 2027-02-26.
- Acuse de la solicitud de A3 con fecha ≤ 2027-03-01; acuse de A2+B2 ≤ 2027-03-12 (o la fecha que fije D1).
- CA-01 a CA-17 y CA-20 verificados en producción tras HU-T9 (18 de 20).
- 0 historias de código iniciadas sin Spec y ADR aprobados; 100 % de Specs, UX y ADR de P1 aprobados al 2026-12-31.
- Desviación de velocidad ≤ 15 % por sprint desde S5.

**Estado:** propuesta consolidada en `esperando_aprobacion_ceo`. Requiere la firma del dueño/CEO para levantar `BLK-RESPIRA-PortalInstitucionalLMD-20261119`.
