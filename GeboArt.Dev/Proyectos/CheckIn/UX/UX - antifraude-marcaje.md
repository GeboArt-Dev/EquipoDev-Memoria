---
tipo: ux
proyecto: CheckIn
backlog: "#25b"
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones)
fecha: 2026-12-10
autor: ux-designer
tags: [CheckIn, ux]
---
# UX - Antifraude reforzado del marcaje

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - antifraude-marcaje|Spec - Antifraude reforzado del marcaje (#25b, aprobada 2026-12-10)]] · Base técnica: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - integrar-motor-facial-real|Decisión - Integrar motor facial real]] · Design system: [[GeboArt.Dev/Proyectos/CheckIn/MASTER|MASTER.md]] · Coherencia con: [[GeboArt.Dev/Proyectos/CheckIn/UX/aprobacion-marcajes|aprobacion-marcajes]], [[GeboArt.Dev/Proyectos/CheckIn/UX/configuracion|configuracion]], [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - solicitudes-permiso-colaborador|UX #25c]]

> **Decisiones del dueño que rigen este diseño (2026-12-10):** P-4 modo **revisión** desde el inicio, sin piloto · P-5 el colaborador solo ve «Marca registrada, en revisión», sin motivo · P-6 alertas de patrones y exenciones solo para Gestión Humana (HR) y ADMIN · P-7 alertas descartadas se borran a los 12 meses · P-8 nueva versión del consentimiento con aceptación expresa · P-9 exención de la prueba de vida decidida por HR con motivo general, sin diagnóstico · P-2 Wi-Fi pasa a Won't si el architect no demuestra viabilidad sin app nativa.
>
> **Corrección de la spec §2.** La spec dice que el motor facial y la prueba de vida «no existen». Desde la v0.4.0 (ADR 038) **sí existen**: motor propio en servidor, prueba de vida pasiva con resultado de tres estados, reintento guiado de captura (422 `FACE_CAPTURE_RETRY`, 2 reintentos), aviso «Marca registrada, en revisión» en `/marcar` y quiosco, foto de referencia en la revisión y etiquetas no técnicas. Este diseño **parte de lo construido** y solo añade lo que falta (§0).
>
> Este documento no define endpoints, modelo de datos ni rutas definitivas; las rutas son propuestas para el architect. No introduce tokens ni librerías.

---

## 0. Punto de partida: lo que ya existe y lo que cambia

Verificado en el repositorio (`D:\GeboArt.Dev\CheckIn`, rama `development`, 2026-12-10).

| Pieza existente | Dónde | Qué hace hoy | Qué cambia con este diseño |
|---|---|---|---|
| Modal de cámara con óvalo y aviso de luz en vivo | `src/app/marcar/camera-capture-modal.tsx`, `src/lib/domain/biometrics/luminance.ts` | Avisos «Iluminación insuficiente. Ubícate en un área más iluminada.» y «Exceso de luz o contraluz…». Prop `notice` para el aviso de reintento. | **Nada en la mecánica.** Se reutiliza tal cual para H1 (la prueba de vida es pasiva: no se piden gestos). Ajuste de texto en §4 C1. |
| Reintento guiado | `src/lib/ui/punch-outcome.ts` (`parseCaptureRetry`, `captureRetryNotice`), `live-punch-card.tsx`, `punch-pad.tsx`, `kiosk/terminal-view.tsx` | 422 → reabre la cámara con «No vimos bien tu rostro, intenta de nuevo. Mira de frente a la cámara, con buena luz y el rostro dentro del óvalo. Te quedan 2 intentos.» El tercer intento siempre registra. En quiosco conserva código y PIN. | **Se conserva.** Es exactamente el «hasta 2 reintentos» de H1. Solo se añade el anuncio accesible y el foco (§8). |
| Mensaje de revisión | `REVIEW_TEXT = "Marca registrada, en revisión"`; `KioskConfirmation` con nota ámbar | `punchResultMessage` añade entre paréntesis las banderas **públicas** (geocerca, QR, reloj). Las internas (`FACE_*`, `LIVENESS_*`, `SELFIE_UPLOAD_FAILED`) se ocultan con `publicFlags()`. | **Brecha G1:** las banderas nuevas (`LOCATION_SPOOF_SUSPECTED`, `WIFI_MISMATCH`, `SELFIE_REUSED`) deben entrar en la lista interna. Ver §4 C2 y P-UX-1. |
| Historial del portal | `recent-punches-accordion.tsx` | Muestra «Pendiente de aprobación» en `text-[10px]` con colores `amber-*` fijos. | **Brecha G4:** H2 pide «En revisión»; el texto de 10 px incumple el mínimo de 12 px de `MASTER.md`. §4 C3. |
| Detalle de revisión | `admin/asistencia/punch-detail.tsx`, `punch-parts.tsx` (`FlagList`, `BiometricAuditSection`, `EngineEvidence`), `src/lib/ui/face-presentation.ts` | Selfie junto a foto de referencia, badges «Rostro coincide», «Posible foto o pantalla», «No concluyente», puntaje con umbral, «Motor», «Valor del modelo», latencia en ms, texto de reintento del motor, «Imagen eliminada por política de retención». Nota de 5-500 con chips rápidos. | Se **amplía** con la sección «Señales de verificación» (§4 A2). Brechas: **G2** `FAILED`/`MISMATCH` en tono `error` (rojo = rechazado); **G3** ruta heredada sin motor con «Sospecha de Suplantación» y título «Auditoría biométrica facial»; **G5** el texto de purga no lleva fecha; **G6** «Motor», «Valor del modelo» y ms son jerga para el revisor. |
| Consentimiento biométrico | `biometric-consent-dialog.tsx` (versión `2026.1`) | Bloquea el pad hasta aceptar; al rechazar: «Consentimiento biométrico declinado… Contacta a Gestión Humana (RRHH)». | Se reutiliza el patrón para la nueva versión (H6, §4 C4). |
| Ficha del colaborador | `admin/empleados/[id]/employee-file-view.tsx` (pestañas Historial, Horario, Novedades, Disciplinario, Datos) | Sin datos biométricos ni exenciones. | Nueva tarjeta «Verificación facial» en la pestaña Datos (§4 A3). |
| Configuración | `configuracion-dashboard.tsx` (pestañas General, Asistencia, Permisos, Contratos, Pre-Nómina, Privacidad, Usuarios, Marca, Feriados) | Selfie obligatoria y retención en «Privacidad y Ley 172-13». | Nueva pestaña «Antifraude» (§4 A7). |
| Notificaciones | `NotificationBell` (`components/leave`) en la topbar | Avisos de solicitudes de permiso. | Se reutiliza para los avisos a HR de H5 y H6 (§5.4). |

---

## 1. Historias cubiertas

| HU | Prioridad | Pantallas |
|---|---|---|
| H1 Prueba de vida (foto de foto o pantalla) | Must | C1 captura móvil, K1 quiosco, A2 detalle |
| H2 Registro sin rechazo silencioso y mensaje | Must | C2 resultado, C3 historial, K1 confirmación |
| H3 Revisión con evidencia | Must | A1 bandeja (filtro), A2 detalle |
| H4 Ubicación simulada | Must | A2 bloque Ubicación (advertencia «ubicación posiblemente no fiable») |
| H5 Exención por discapacidad y aviso por fallos repetidos | Must | A3 ficha, A4 pestaña «Avisos de apoyo», §5.4 |
| H6 Nuevo consentimiento, aceptación y rechazo | Must | C4 diálogo, C5 estado de rechazo, A4 aviso a HR, A3 (derecho de acceso) |
| H7 Wi-Fi de la sucursal | Should, **condicionado a viabilidad (P-2)** | A8 ficha de sucursal, A2 bloque Wi-Fi |
| H8-H11 Alertas de patrones | Should | A4 bandeja, A5 detalle por tipo |
| H8 «Compartido autorizado» | Should | A5 (acción), A6 lista de teléfonos autorizados |
| H12 Bandeja de alertas con confirmar o descartar | Should | A4, A5 |
| H13 Configuración por empresa y sucursal | Should | A7 pestaña Antifraude, A8 ficha de sucursal |
| H14 Reporte mensual | Could | A9 en Reportes |
| H1 gemelos («parecido conocido») | Must (mitigación) | A3 ficha |

---

## 2. Recomendación y justificación de stack visual

- **Stack detectado** (`package.json`, `MASTER.md`): Next.js 16 App Router, React 19, Tailwind CSS v4 con tokens `@theme inline`, `lucide-react`, `recharts`. **Proyecto existente con design system:** manda `MASTER.md` y `src/components/ui/`. No se propone librería de componentes nueva (ni Shadcn ni Mantine). La guía `Design-System-FlyonUI-CheckIn.md` usa hex sueltos que `MASTER.md` prohíbe; se toma solo su ritmo de tarjetas y KPI, con los tokens de `MASTER.md`.
- **Componentes reutilizados:**
  - Portal y quiosco: `CameraCaptureModal`, `punch-outcome.ts`, `KioskConfirmation`, `Alert`, `Badge`, `Button` (`md` ≥ 44 px, `lg` ≥ 72 px), patrón de `biometric-consent-dialog.tsx`.
  - Panel: `PunchDetailDialog` y `punch-parts.tsx` (se amplían), `ApproveBox`/`RejectForm` (nota 5-500 y chips), `review-list.tsx` (tabla ≥ 640 px y tarjetas debajo, `Announcer`, foco a la fila siguiente), `KpiCard`, `PageHeader`, `Tabs`, `SegmentedFilter`, `SlideDrawer`, `Dialog`, `NoteField`, `EmptyState`, `skeleton-loaders`, `error-alert`, `Pagination`, `DenseAvatar`, `NotificationBell`.
  - Configuración: nueva pestaña del `TabNav` de `configuracion-dashboard.tsx` con el patrón de tarjetas de radio y «Nota del cambio» de la UX 3A.
- **Iconos (solo `lucide-react`):** `ShieldCheck` (módulo y pestaña Antifraude), `ScanFace` (rostro), `UserCheck` (prueba de vida), `MapPin` / `MapPinOff` (ubicación), `Wifi` / `WifiOff` (Wi-Fi), `Smartphone` (teléfono), `Smartphone` + `Users` (mismo teléfono, varias personas), `Repeat` (hora idéntica), `Route` (desplazamiento imposible), `Copy` (selfie repetida), `HandHelping` (aviso de apoyo, no fraude), `FileSignature` (consentimiento), `BadgeCheck` (compartido autorizado), `CircleCheck` (superado), `TriangleAlert` (sospechoso), `CircleDashed` (no disponible), `Minus` (no aplica), `ImageOff` (imagen purgada).
- **Gráficos:** solo el reporte H14 usa `recharts` (barras agrupadas por control, con tabla equivalente). La revisión y las alertas son decisiones individuales: un gráfico no ayuda a decidir. No se usa mapa para la ubicación (no hay librería de mapas y la distancia en texto basta para decidir; ver P-UX-9).

---

## 3. Flujos de usuario y arquitectura de pantalla

### 3.0 Mapa

```mermaid
flowchart LR
  subgraph Portal["/marcar (móvil)"]
    A0[Inicio] -->|Versión nueva del aviso pendiente| CS[C4 Nuevo consentimiento]
    CS -->|Acepto| A0
    CS -->|No acepto| RJ[C5 Marcaje en pausa: coordina con Gestión Humana]
    A0 --> CAM[C1 Cámara + aviso de luz]
    CAM -->|422 reintento 1 y 2| CAM
    CAM --> RES[C2 Resultado: registrada / en revisión]
    RES --> HIS[C3 Historial: En revisión / Aprobada / Rechazada + nota]
  end
  subgraph Quiosco["/kiosk"]
    K0[Código + PIN] --> KC[Cámara] -->|422| KC
    KC --> KF[K1 Confirmación 3 s, con o sin «en revisión»]
  end
  subgraph Panel["/admin"]
    R1[A1 Aprobación de marcajes, filtro Señales antifraude] --> R2[A2 Detalle con Señales de verificación]
    AL[A4 Alertas antifraude HR/ADMIN] --> AD[A5 Detalle de alerta]
    AD -->|Abrir revisión| R2
    AD -->|Compartido autorizado| TA[A6 Teléfonos autorizados]
    AL -->|Avisos de apoyo| FI[A3 Ficha: exención / parecido conocido]
    CF[A7 Configuración · Antifraude] --> SU[A8 Sucursal: modo propio + Wi-Fi*]
    RP[A9 Reporte antifraude mensual]
  end
```
`*` Wi-Fi condicionado a la viabilidad que confirme el architect (P-2).

### 3.1 Colaborador en `/marcar`: marcar con prueba de vida (H1, H2)

1. Pulsa **Registrar entrada** (o salida o descanso). Si su empresa activó un control que recoge datos nuevos y no ha aceptado la versión vigente del aviso, se abre C4 antes que la cámara.
2. Se abre la cámara de siempre (C1). El aviso de luz guía en vivo; el botón de captura sigue el comportamiento actual.
3. Envía. El servidor evalúa rostro, prueba de vida, ubicación y, si aplica, Wi-Fi.
4. Resultado (C2), en menos de 4 s:
   - Sin señales: «Entrada registrada con éxito.» (`success`).
   - Con cualquier señal en modo revisión: «Marca registrada, en revisión.» (`warning`), **sin motivo** (P-5).
5. En el historial (C3) la marca aparece «En revisión» hasta que alguien decida; después «Aprobada» o «Rechazada» con la nota del revisor.

Caminos de error y límite:
- **No se vio bien el rostro** (intentos 1 y 2): la cámara se reabre con el aviso de reintento existente; no se crea marca.
- **Tercer intento sin rostro claro:** se registra, «Marca registrada, en revisión.». Nunca un error.
- **Prueba de vida no concluyente** tras los reintentos: se registra; en modo informativo sin otras señales, el colaborador ve «Entrada registrada con éxito.» (H1, PR-4).
- **Motor caído:** «Marca registrada, en revisión.» (comportamiento ADR 038). El texto no culpa al colaborador.
- **Sin conexión:** cola offline actual: «Sin internet: guardado en el dispositivo, se enviará al reconectar.». Al sincronizar, las señales no medibles quedan «no disponible» (P-11).
- **Cámara denegada o sin cámara:** comportamiento actual del modal (mensaje de permiso). Si es persistente, ver H5 / P-9.

### 3.2 Colaborador con exención de prueba de vida (H5)

Mismo flujo exacto que 3.1. **No se muestra ninguna diferencia** en pantalla: la exención es un ajuste razonable y no debe señalar a la persona ante quien mire su teléfono o el quiosco. La selfie se sigue tomando si la empresa la exige.

### 3.3 Colaborador ante la nueva versión del aviso (H6)

1. Al abrir `/marcar` (o al pulsar marcar) con versión pendiente, se abre C4: qué datos nuevos, para qué, cuánto tiempo y sus derechos.
2. **Acepto** → «Gracias. Guardamos tu aceptación del aviso versión 2027.1 el 10/12/2026 a las 8:02 a. m.» y el pad se habilita.
3. **No acepto** → hoja de confirmación «¿Seguro que no aceptas?» con la consecuencia explicada. Si confirma, C5: el pad queda en pausa, Gestión Humana recibe un aviso y el colaborador ve cómo cambiar de opinión.
4. Puede reabrir el aviso desde C5 con **Leer el aviso otra vez** y aceptarlo en cualquier momento.

Errores: fallo de red al aceptar (`Alert` error «No pudimos guardar tu respuesta. Revisa tu conexión e inténtalo de nuevo.», el diálogo sigue abierto); sesión vencida («Sesión vencida, vuelve a entrar.»).

### 3.4 Quiosco (H1, H2)

1. Código + PIN (sin cambios) → cámara → envío.
2. 422: se repite solo la foto, conservando código y PIN (ya existe), con el aviso de reintento.
3. Confirmación de 3 s (`KioskConfirmation`): «Entrada Registrada · ¡Muchas gracias, Ana!» y, si va a revisión, la nota «Marca registrada, en revisión». Sin motivos. Vuelve a espera en 3 s.
4. En quiosco no se evalúan ubicación simulada ni Wi-Fi (H4, H7). Un colaborador con versión de consentimiento pendiente: ver P-UX-4.

### 3.5 Revisor: marca sospechosa (H3, H4)

1. **Aprobación de marcajes** (`/admin/asistencia`, pestaña de pendientes). Nuevo filtro «Señales antifraude» y badges por señal en la fila.
2. Abre el detalle (A2): resumen, **Señales de verificación** (estado por señal), evidencia (selfie y referencia, ubicación con advertencia, Wi-Fi, teléfono), recordatorio de que una señal no prueba nada por sí sola, historial.
3. Escribe la nota (5-500) y **Aprueba** o **Rechaza** (flujo actual).
4. La fila sale de la lista, se anuncia y el foco pasa a la siguiente (patrón actual).

Errores: conflicto concurrente (patrón actual «Entendido»), periodo cerrado (texto actual), marca propia (texto actual), selfie purgada (texto con fecha), evidencia que no carga («No pudimos cargar la foto. La decisión puede tomarse con el resto de la evidencia.» + **Reintentar**).

### 3.6 Gestión Humana: alertas de patrones (H8-H12)

1. **Alertas antifraude** (sidebar, solo HR y ADMIN; contador de abiertas). Pestaña por defecto **Abiertas**.
2. Abre una alerta (A5, drawer): tipo, personas, marcas implicadas con hora y evidencia propia del tipo.
3. Desde cada marca implicada, **Abrir revisión** abre A2 en un diálogo encima del drawer (o en pestaña nueva con Ctrl/Cmd), y al cerrarlo vuelve al drawer con el foco en ese enlace.
4. **Confirmar** o **Descartar** con nota 5-500. Confirmar no toca ninguna marca.
5. En «Mismo teléfono, varias personas»: acción secundaria **Marcar teléfono como compartido autorizado** (A6).

Errores: SUPERVISOR que llega por URL → página 403 «Esta sección es solo para Gestión Humana y administradores.»; alerta ya decidida por otra persona → `Alert` «Otra persona decidió esta alerta mientras la veías. Te mostramos su estado actual.» + **Entendido**; evidencia purgada (texto con fecha).

### 3.7 Gestión Humana: exención y aviso por fallos repetidos (H5)

1. Llega por el aviso «Prueba de vida no concluyente 3 veces en 7 días: [nombre]» (campana o pestaña «Avisos de apoyo») o por la ficha.
2. Abre la ficha → pestaña **Datos** → tarjeta **Verificación facial** → **Asignar exención de prueba de vida**.
3. Diálogo: motivo general (lista cerrada) + nota opcional sin diagnóstico + confirmación. Guardar.
4. Resultado: tarjeta con «Exención activa desde 10/12/2026 · Asignada por Ana Pérez». El aviso de apoyo se marca como atendido.
5. Alternativa: **Atender sin exención** con nota (por ejemplo, «Se cambió de lugar de marcaje por la luz»).

Errores: colaborador inactivo (acción oculta con texto), conflicto concurrente, nota con más de 500 caracteres.

### 3.8 Administrador: configuración (H13) y Wi-Fi (H7)

1. **Configuración → Antifraude**: activar cada control y elegir modo; umbrales de alertas.
2. Al activar un control que recoge datos nuevos: aviso de que hace falta la nueva versión del consentimiento y cuántos colaboradores no la han aceptado.
3. Nota del cambio obligatoria → **Guardar configuración**. Rige para las marcas siguientes.
4. Por sucursal (A8): «Usar la configuración de la empresa» o personalizar modos; Wi-Fi de la sucursal si es viable.

---

## 4. Pantallas y componentes

### C1. Cámara en `/marcar` (H1)

Sin cambio de layout. El modal actual ya ofrece óvalo, aviso de luz en vivo y aviso de reintento. Ajustes:

- Texto de ayuda fijo bajo el óvalo (nuevo, `text-sm text-muted`): «Mira de frente, con tu rostro dentro del óvalo y buena luz. No hace falta moverte.»
  Razón: la prueba de vida es pasiva; decir «no hace falta moverte» evita que la persona gesticule y salga borrosa.
- El aviso de reintento se mantiene **literal** (`captureRetryNotice`):
  - Intento 2: «No vimos bien tu rostro, intenta de nuevo. Mira de frente a la cámara, con buena luz y el rostro dentro del óvalo. Te quedan 2 intentos.»
  - Intento 3: «No vimos bien tu rostro, intenta de nuevo. Mira de frente a la cámara, con buena luz y el rostro dentro del óvalo. Este es tu último intento; si no sale bien, tu marca quedará registrada en revisión.»
- El aviso de reintento va en `Alert` `warning` encima del óvalo, con `role="status"` y el foco en el botón de captura al reabrir (no en el aviso, para no obligar a tabular).
- Nunca aparecen las palabras «fraude», «suplantación», «falso», «sospechoso», «foto de una foto» ni «pantalla» en el portal.

```
┌ Tomar selfie ─────────────────────────── [X] ┐
│ [Alert warning] No vimos bien tu rostro…      │  ← solo en reintento
│                                               │
│            ╭──────────────╮                   │
│            │   (óvalo)    │                   │
│            ╰──────────────╯                   │
│ [Sun] Iluminación insuficiente. Ubícate en un │  ← aviso de luz existente
│       área más iluminada.                     │
│ Mira de frente, con tu rostro dentro del óvalo│
│ y buena luz. No hace falta moverte.           │
│                                               │
│ [        Tomar foto (lg ≥ 72 px)        ]     │
│ [ Cancelar (secundario) ]                     │
└───────────────────────────────────────────────┘
```

### C2. Resultado del marcaje en `/marcar` (H2)

Zona de mensaje actual (`Alert` bajo el pad), `role="status"`.

| Caso | Tono | Icono | Texto exacto |
|---|---|---|---|
| Aprobada | `success` | `CircleCheck` | «Entrada registrada con éxito.» (o Salida, Inicio de descanso, Fin de descanso) |
| En revisión por cualquier señal (antifraude, motor, tercer intento) | `warning` | `Clock` | «Marca registrada, en revisión. Tu hora quedó guardada: 8:02 a. m.» |
| En revisión con motivo público (geocerca, QR, reloj) | `warning` | `Clock` | Ver P-UX-1. Recomendación: «Marca registrada, en revisión. Tu hora quedó guardada: 8:02 a. m.» y, en segunda línea `text-sm`, «Fuera de la geocerca» solo si no hay señales antifraude. |
| Sin conexión | `info` | `WifiOff` | «Sin internet: guardado en el dispositivo, se enviará al reconectar.» (actual) |

- Se añade la hora a la frase de revisión: tranquiliza («no perdí mi hora»), que es el objetivo de H2. La hora viene del servidor.
- **Regla de contenido:** las banderas `LOCATION_SPOOF_SUSPECTED`, `WIFI_MISMATCH` y `SELFIE_REUSED` (y cualquier bandera antifraude futura) **no se muestran nunca** al colaborador. Hoy `publicFlags()` filtra por prefijo `FACE_|LIVENESS_`; las nuevas no lo comparten y se filtrarían mal (brecha G1, para el architect).
- No se muestra ningún texto con «inténtalo de nuevo» tras una marca registrada (evita marcas duplicadas).

### C3. Historial del portal (H2)

`recent-punches-accordion.tsx`, por fila:

| Estado | Badge (texto + icono, nunca solo color) | Línea extra |
|---|---|---|
| `PENDING` | «En revisión» (`warning`, `Clock`) | «Tu marca está guardada con su hora. Te avisaremos aquí cuando se revise.» (solo en la marca más reciente en revisión, para no repetir) |
| `APPROVED` tras revisión | «Aprobada» (`success`, `CircleCheck`) | — (la nota del revisor no se muestra si aprueba; ver P-UX-2) |
| `REJECTED` | «Rechazada» (`error`, `XCircle`) | «Nota de quien revisó: [nota]» y «Si no estás de acuerdo, habla con Gestión Humana.» |

- El badge pasa a `text-xs` (12 px) mínimo y tokens de `tones.ts` (hoy `text-[10px]` y `amber-*` fijos: brecha G4).
- La etiqueta del portal es «En revisión», no «Pendiente de aprobación»: el panel conserva la suya. Propuesta: variante de texto por contexto en `status-presentation.ts` (decisión de frontend).
- Ningún texto menciona señales ni motivos. Derecho de acceso: bajo la lista, enlace discreto «¿Quieres saber por qué una marca está en revisión? Pídelo a Gestión Humana.» (H6, P-5).

### C4. Nuevo aviso de consentimiento (H6)

Patrón de `biometric-consent-dialog.tsx` (`<dialog>` modal, hoja inferior en móvil `max-h-[85dvh]` con desplazamiento interno). Título y textos (borrador; **requiere revisión del abogado**, L10 del ADR 038):

```
┌ [FileSignature] Actualizamos el aviso de tus datos ─────────┐
│ Versión 2027.1 · [Empresa]                                  │
│                                                             │
│ Para proteger tus marcas, [Empresa] usará estos datos       │
│ nuevos cuando marques desde tu teléfono o el quiosco:       │
│                                                             │
│ • Resultado de la prueba de vida: si la selfie es de una    │
│   persona presente. Solo se guarda el resultado.            │
│ • Si la ubicación del teléfono parece real. Solo se guarda  │
│   sí o no; tu ubicación ya se guardaba al marcar.           │
│ • Un identificador del teléfono creado por CheckIn. No es tu│
│   número, ni el IMEI, ni datos del aparato.                 │
│ • Una huella de comparación de tu selfie, para detectar     │
│   fotos repetidas. Se borra con la selfie (90 días).        │
│ • Si estabas conectado a la red de la sucursal. Nunca se    │  ← solo si Wi-Fi es viable y está activo
│   guardan nombres de otras redes.                           │
│                                                             │
│ Para qué: solo para el control de asistencia y para evitar  │
│ que alguien marque por otra persona. No se usa para medir   │
│ tu productividad ni para seguirte: la ubicación se lee solo │
│ al marcar.                                                  │
│ Cuánto tiempo: igual que tus marcas (5 años), salvo la      │
│ huella de la selfie (90 días).                              │
│ Tus derechos: puedes pedir a Gestión Humana ver tus         │
│ resultados y tus fotos, corregirlos o retirar tu            │
│ consentimiento.                                             │
│ Ninguna de estas señales descuenta salario ni genera        │
│ sanciones: si algo no cuadra, una persona lo revisa.        │
│                                                             │
│ [ ] He leído el aviso y acepto el tratamiento de estos datos│
│                                                             │
│ [   Acepto (primario, deshabilitado hasta marcar casilla) ] │
│ [   No acepto (secundario)   ]                              │
│ Leer el texto completo ›  (abre la versión íntegra)         │
└─────────────────────────────────────────────────────────────┘
```

- La lista se arma solo con los controles que la empresa tenga activos (§7.1 de la spec). La retención de la huella usa el valor configurado (`selfieRetentionDays`).
- El botón **Acepto** deshabilitado lleva texto de motivo visible bajo él («Marca la casilla para continuar») y `aria-describedby`; con tokens de deshabilitado, sin `opacity`.
- **No acepto** abre una hoja de confirmación:
  «¿Seguro que no aceptas? Sin esta aceptación no podrás marcar con tu teléfono ni en el quiosco mientras estos controles estén activos. Gestión Humana recibirá un aviso para acordar contigo otra forma de marcar.» Botones **Volver al aviso** (primario) / **No acepto** (secundario, no `danger`: no es destructivo).
- Éxito: `Alert` `success` «Gracias. Guardamos tu aceptación del aviso versión 2027.1 el 10/12/2026 a las 8:02 a. m.»

### C5. Marcaje en pausa por no aceptar (H6)

Sustituye al `Alert` actual de rechazo dentro de `LivePunchCard` (mismo lugar, mismo patrón):

```
┌ [Alert warning · HandHelping] ────────────────────────────┐
│ No aceptaste el nuevo aviso de datos.                      │
│ Coordina con Gestión Humana tu forma de marcar; ya les     │
│ avisamos el 10/12/2026 a las 8:03 a. m.                    │
│ [ Leer el aviso otra vez ]                                 │
└────────────────────────────────────────────────────────────┘
```
Los botones de marcaje quedan deshabilitados con texto visible «Marcaje en pausa hasta aceptar el aviso» (no solo atenuados).

### K1. Quiosco (H1, H2)

- Cámara: igual que hoy. Texto de ayuda bajo el óvalo en `text-lg` (lectura a distancia): «Mira de frente a la cámara. No hace falta moverte.»
- Reintento: el aviso actual en `text-lg`, con código y PIN conservados.
- Confirmación (`KioskConfirmation`, sin cambios de estructura): nota ámbar «Marca registrada, en revisión» con `Info`. Se añade debajo, `text-base text-muted`: «Tu hora quedó guardada.» El temporizador de 3 s no cambia.
- La confirmación de revisión mantiene el borde `success` de la tarjeta porque **la marca sí se registró**; el ámbar solo en la nota. Así nadie en la fila del quiosco lee «error».
- Consentimiento pendiente en quiosco: ver P-UX-4.

### A1. Aprobación de marcajes: filtro y fila (H3)

Pantalla existente `/admin/asistencia` (pestaña de pendientes, `review-list.tsx`). Cambios:

- Filtro nuevo «Señales» (casillas, en la fila de filtros; en móvil dentro de la hoja «Filtros (N)»): «Rostro», «Prueba de vida», «Ubicación posiblemente no fiable», «Fuera de la red de la sucursal»*, «Selfie repetida», «Verificación no disponible».
- En la columna de motivos, `FlagList` actual con las etiquetas nuevas (§5.1). Si una marca pertenece a una alerta abierta, HR y ADMIN ven además `Badge` `info` «En una alerta» (`Link2`). El supervisor no lo ve (P-6).
- Sin cambios en lote: el lote sigue disponible, pero **las marcas con señal de prueba de vida, rostro, ubicación simulada o selfie repetida no tienen casilla de lote** (`aria-label` «Esta marca necesita revisión individual por su evidencia»). Ver P-UX-5.

### A2. Detalle de revisión con evidencia (H3, H4, H7)

`PunchDetailDialog` existente (`sm:max-w-[560px]`; en móvil pantalla completa). Orden de bloques:

```
┌ Detalle del marcaje ────────────────────────────────── [X] ┐
│ [Clock Pendiente de aprobación]                             │
│ [Av] Juan Rodríguez · Sucursal Piantini                     │
│ Entrada · lun 08/12 · 8:02 a. m. · Teléfono del colaborador │
│                                                             │
│ SEÑALES DE VERIFICACIÓN                                     │
│ ┌──────────────────────────────────────────────────────────┐│
│ │[ScanFace] Rostro        [CircleCheck Superado]           ││
│ │           Coincide con su foto de registro: 91 %         ││
│ │           (mínimo 80 %)                                  ││
│ │[UserCheck] Prueba de vida [TriangleAlert Sospechoso]     ││
│ │           Posible foto o pantalla frente a la cámara.    ││
│ │           Resultado 0.21 (por debajo de 0.50 se considera││
│ │           sospechoso)                                    ││
│ │[MapPin]   Ubicación     [CircleCheck Superado]           ││
│ │           A 35 m de la sucursal (radio 100 m, precisión  ││
│ │           ±12 m)                                         ││
│ │[Wifi]     Red de la sucursal [CircleDashed No disponible]││  ← solo si el factor existe
│ │           El teléfono no estaba conectado a ninguna red. ││
│ │           No cuenta como sospecha.                       ││
│ │[Smartphone] Teléfono    [CircleCheck Superado]           ││
│ │           Teléfono habitual de esta persona.             ││
│ └──────────────────────────────────────────────────────────┘│
│ [Alert info] Una señal no prueba por sí sola que alguien    │
│ marcó por otra persona. Mira la evidencia y, si hace falta, │
│ habla con el colaborador antes de decidir.                  │
│                                                             │
│ EVIDENCIA FACIAL                                            │
│ ┌ Foto de registro ┐  ┌ Selfie de esta marca ┐             │
│ │   [imagen]        │  │   [imagen]            │             │
│ └───────────────────┘  └───────────────────────┘             │
│ ▸ Detalles técnicos (motor, valor del modelo, tiempo)       │  ← <details>, cerrado
│                                                             │
│ HISTORIAL …                                                 │
│ Motivos rápidos: [Verificado con el colaborador] [La luz o  │
│ la cámara causaron el aviso] [Confirmado en sitio] …        │
│ Nota de aprobación (obligatoria, 5–500 caracteres)          │
│ [Rechazar]                         [Aprobar marcaje]        │
└─────────────────────────────────────────────────────────────┘
```

**Bloque «Señales de verificación»** (componente nuevo de composición `SignalList`, §5.2). Una fila por señal, siempre en el mismo orden: Rostro, Prueba de vida, Ubicación, Red de la sucursal, Teléfono. Cada fila: icono de la señal, nombre, `Badge` de estado (texto + icono) y una línea de explicación con valor medido y umbral en lenguaje llano.

| Estado | Tono | Icono | Cuándo |
|---|---|---|---|
| «Superado» | `success` | `CircleCheck` | La señal se midió y está bien |
| «Sospechoso» | `warning` | `TriangleAlert` | La señal se midió y no cuadra |
| «No disponible» | `neutral` | `CircleDashed` | No se pudo medir (luz, sin GPS, sin Wi-Fi, motor caído, marca diferida); nunca cuenta como sospecha (PR-4) |
| «No aplica» | `neutral` | `Minus` | El control no se aplica a esta marca (quiosco para ubicación y Wi-Fi; personal de campo para Wi-Fi; control desactivado) |
| «Exento» | `neutral` | `Minus` | Solo HR y ADMIN, prueba de vida con exención. **El supervisor ve «No aplica»** (P-6: la exención no es visible para supervisores) |
| «Solo informativo» (sufijo) | — | — | Si la señal está en modo informativo, el badge dice «Sospechoso · solo informativo» y no cuenta como motivo de revisión |

**Sospechoso en ámbar, no en rojo** (corrige G2): en CheckIn el rojo es «rechazado / ausente / error». Una sospecha no es una conclusión.

**Textos exactos por señal** (columna «explicación»):

| Señal | Superado | Sospechoso | No disponible | No aplica |
|---|---|---|---|---|
| Rostro | «Coincide con su foto de registro: 91 % (mínimo 80 %).» | «No coincide con su foto de registro: 42 % (mínimo 80 %).» | «No se pudo comparar: [la verificación facial no estaba disponible / no hay foto de registro / la foto de registro no se pudo leer / la foto no permitió ver el rostro].» | «Esta empresa no pide selfie en este tipo de marcaje.» |
| Prueba de vida | «Persona presente frente a la cámara.» | «Posible foto o pantalla frente a la cámara. Resultado 0.21 (por debajo de 0.50 se considera sospechoso).» | «No concluyente: la luz o la imagen no permitieron decidirlo. Resultado 0.55 (entre 0.50 y 0.70 no se decide).» | «No se evalúa en este marcaje.» (HR: «Exención de prueba de vida activa desde 10/12/2026.») |
| Ubicación | «A 35 m de la sucursal (radio 100 m, precisión ±12 m).» | «Ubicación posiblemente no fiable: [indicio en lenguaje llano, ver abajo]. Distancia informada: 35 m (radio 100 m).» | «El teléfono no envió ubicación.» / «Marca enviada sin conexión: la ubicación puede no ser la del momento.» | «Marcaje en quiosco: la ubicación es la de la sucursal.» / «Personal de campo: no se aplica la geocerca.» (la detección de ubicación simulada **sí** se muestra para campo, H4) |
| Red de la sucursal* | «Conectado a la red registrada «Piantini-Personal».» | «No estaba conectado a ninguna red registrada de la sucursal.» | «El teléfono no estaba conectado a ninguna red o no se pudo comprobar. No cuenta como sospecha.» / «Wi-Fi de la sucursal marcado fuera de servicio el 08/12.» | «Esta sucursal no usa este control.» |
| Teléfono | «Teléfono habitual de esta persona.» | «Este teléfono marcó también por otras 2 personas este día.» (HR/ADMIN añade enlace «Ver alerta») | «No se pudo identificar el teléfono.» | «Marcaje en quiosco.» / «Teléfono compartido autorizado hasta 08/03/2027.» |

Indicios de ubicación simulada (texto llano; el catálogo exacto lo fija el architect): «la ubicación saltó de forma imposible entre lecturas», «la precisión informada no es realista», «el navegador informó una ubicación de prueba». Si el indicio es desconocido: «se detectó un indicio de ubicación simulada». La advertencia literal de H4, «ubicación posiblemente no fiable», aparece también junto a la distancia en la fila de la tabla A1 (`Badge` `warning` `MapPinOff`).

**Evidencia facial**: `BiometricAuditSection` actual, con estos ajustes:
- Título «Verificación facial» (en lugar de «Auditoría biométrica facial»).
- Etiquetas «Foto de registro» y «Selfie de esta marca» (en lugar de «Foto de Enrolamiento» y «Selfie del Marcaje»: lenguaje no técnico).
- Selfie purgada (corrige G5): recuadro con `ImageOff` y «Imagen eliminada por política de retención el 08/03/2027». Mismo texto para la foto de registro si se borró por revocación: «Foto de registro eliminada el [fecha] (consentimiento retirado)».
- Se retira la ruta heredada con «Sospecha de Suplantación» (G3). Sin motor: «Coincidencia baja» en `warning`.
- «Motor», «Valor del modelo», puntaje bruto y milisegundos pasan a un `<details>` cerrado «Detalles técnicos» (G6). Siguen disponibles para soporte y derecho de acceso.
- Texto de reintento del motor (`recheckText`): se mantiene.
- Selfie repetida (H11): si la marca tiene `SELFIE_REUSED`, se añade una tercera miniatura «Selfie anterior parecida · 02/12 7:58 a. m.» (HR/ADMIN con enlace a la alerta; el supervisor la ve solo si la selfie anterior es de una marca de su alcance; ver P-UX-6).

**Pie y nota**: `ApproveBox`/`RejectForm` actuales (nota 5-500, chips). Se añaden chips de aprobación para este caso: «Verificado con el colaborador», «La luz o la cámara causaron el aviso», «Confirmado en sitio por el supervisor». Bajo los botones, texto fijo `text-sm text-muted`: «Tu decisión queda en la bitácora con las señales de esta marca. Rechazar no genera descuentos ni sanciones automáticas.»

**Rol supervisor:** ve todo el bloque salvo: la palabra «Exento» (ve «No aplica»), el badge «En una alerta» y los enlaces a alertas.

### A3. Ficha del colaborador: verificación facial (H5, H1 gemelos, H6 acceso)

Pestaña **Datos** de `employee-file-view.tsx`, nueva tarjeta visible **solo para HR y ADMIN** (al supervisor no se le renderiza; la autorización real va en servidor).

```
┌ Verificación facial ───────────────────────────────────────┐
│ Foto de registro   [Badge success Enrolado]                 │  ← ENROLL_VIEW existente
│ Aviso de datos     [Badge success Aceptado v2027.1 · 10/12] │
│                    ó [Badge warning No aceptado · 10/12]     │
│                                                             │
│ PRUEBA DE VIDA                                              │
│ (sin exención) Se aplica en sus marcas.                     │
│   [HandHelping] En los últimos 7 días: 3 resultados no      │  ← solo si hay aviso abierto
│   concluyentes. Puede necesitar una alternativa.            │
│   [ Asignar exención de prueba de vida ]                    │
│ (con exención) [Badge neutral Exención activa]              │
│   Motivo: Condición que afecta el rostro                    │
│   Desde 10/12/2026 · Asignada por Ana Pérez (HR)            │
│   [ Retirar exención ]                                      │
│                                                             │
│ PARECIDO CONOCIDO                                           │
│ Sin registro.  [ Registrar parecido conocido ]              │
│ ó Marcada con: Luis Rodríguez · desde 10/12/2026 [Quitar]   │
│                                                             │
│ EVIDENCIA PARA EL COLABORADOR                               │
│ [ Preparar evidencia de una marca ]  (derecho de acceso)    │
└─────────────────────────────────────────────────────────────┘
```

**Diálogo «Asignar exención de prueba de vida»** (`Dialog`):
- Texto: «La exención es un ajuste razonable. Sus marcas no pasarán por la prueba de vida; la selfie y las demás señales siguen igual. Los supervisores no verán la exención.»
- `radiogroup` obligatorio «Motivo general»: «Condición que afecta el rostro», «Movilidad reducida para encuadrar el rostro», «Discapacidad visual», «Otra condición». Sin valor por defecto.
- `NoteField` opcional «Nota interna (sin datos médicos)», 0-500, ayuda: «No escribas diagnósticos ni detalles de salud. Basta con el motivo general.»
- Botones **Asignar exención** (primario) / **Cancelar**.
- Éxito: `Alert` `success` «Exención asignada. Desde ahora sus marcas no pasan por la prueba de vida.»

**Retirar exención:** confirmación con nota obligatoria 5-500: «¿Retirar la exención? Sus próximas marcas volverán a pasar por la prueba de vida.»

**Registrar parecido conocido** (H1 gemelos): combobox de colaborador de la misma empresa + texto «Las marcas de una de estas personas desde un teléfono registrado a la otra generarán una alerta de teléfono compartido.» Guardar con nota opcional. Es recíproco: aparece en las dos fichas.

**Preparar evidencia de una marca** (H6 derecho de acceso): selector de marca (últimos 90 días con selfie disponible y todas las que tengan señales) → vista de solo lectura con las señales en el formato de A2 y su selfie, y botón **Descargar PDF** (ver P-UX-7). La foto de registro y las selfies de otras personas nunca se incluyen.

### A4. Alertas antifraude (H8-H12) · `/admin/alertas` (propuesta)

Nuevo ítem de sidebar «Alertas antifraude» en el grupo de auditoría, icono `ShieldCheck`, contador de abiertas en tono `warning`. **Solo HR y ADMIN**; el supervisor no lo ve en el menú y la ruta responde 403.

```
Alertas antifraude
Patrones que conviene mirar. Una alerta no cambia ninguna marca ni genera sanciones.

┌KPI──────────────┐┌KPI──────────────┐┌KPI───────────────────┐┌KPI──────────────┐
│Abiertas       7 ││Más de 7 días  2 ││Avisos de apoyo     1 ││Teléfonos        │
│                 ││sin decidir      ││                      ││autorizados    3 │
└─────────────────┘└─────────────────┘└──────────────────────┘└─────────────────┘

[Abiertas (7)] [Confirmadas] [Descartadas] [Avisos de apoyo (1)] [Teléfonos autorizados]
[Buscar colaborador…] [Tipo ▾] [Sucursal ▾] [Desde–Hasta]

┌Tipo────────────────────────┬Personas───────────────┬Detalle────────────────────┬Creada──────┬─────────┐
│[Smartphone] Mismo teléfono,│[Av][Av][Av] Juan R.,   │3 personas el 08/12 entre  │08/12       │[Revisar]│
│varias personas             │Pedro D. y 1 más        │7:51 y 8:03 a. m.          │8:03 a. m.  │         │
│[Repeat] Hora idéntica      │[Av] María Gómez        │Entrada a las 7:59:12 en 4 │05/12       │[Revisar]│
│repetida                    │                        │de 5 días · cargada por    │            │         │
│                            │                        │supervisor: Pedro Díaz     │            │         │
│[Route] Desplazamiento      │[Av] Luis Pérez         │42 km en 9 min (280 km/h)  │07/12       │[Revisar]│
│imposible                   │                        │                           │            │         │
│[Copy] Selfie repetida      │[Av][Av] Ana T., Rosa M.│Selfie casi idéntica a la  │08/12       │[Revisar]│
│                            │                        │del 02/12                  │            │         │
└────────────────────────────┴────────────────────────┴───────────────────────────┴────────────┴─────────┘
```

- Orden: de la más antigua a la más reciente (como la bandeja de revisión). Badge `warning` «Más de 7 días» con `Hourglass` en las abiertas antiguas.
- El tipo es texto + icono; ningún tipo usa rojo.
- **Confirmadas:** columna extra «Decisión» con quién, cuándo y nota. **Descartadas:** columna «Se elimina el» con la fecha (decisión + 12 meses, P-7) y texto de cabecera «Las alertas descartadas se eliminan a los 12 meses para que no queden en el historial de nadie.»
- **Avisos de apoyo** (no son fraude, tono `info`, icono `HandHelping`):
  - «Prueba de vida no concluyente 3 veces en 7 días: [nombre]» → **Abrir ficha** / **Atender** (nota).
  - «[nombre] no aceptó el nuevo aviso de datos (10/12, 8:03 a. m.)» → **Abrir ficha** / **Atender** (nota: «Se acordó marcar con…»).
  Cabecera de la pestaña: «Estos avisos no son alertas de fraude: indican personas que pueden necesitar otra forma de marcar.»
- < 640 px: tarjetas con el mismo contenido; filtros en hoja «Filtros (N)».

### A5. Detalle de alerta (drawer `xl`; pantalla completa en móvil)

Cabecera común:
```
┌ Mismo teléfono, varias personas ───────────────────────── [X] ┐
│ [Badge warning Abierta] Creada 08/12/2026 8:03 a. m.           │
│ Una alerta no cambia ninguna marca ni genera sanciones. Si     │
│ decides actuar, hazlo por la vía ordinaria de Gestión Humana.  │
```

Cuerpo por tipo:

**H8 · Mismo teléfono, varias personas** (`Smartphone`)
```
│ Teléfono: «Teléfono 4F2A» (identificador interno de CheckIn)   │
│ Umbral: 2 personas en un día o 3 en 7 días                     │
│ MARCAS DESDE ESTE TELÉFONO                                     │
│ [Av] Juan Rodríguez · Entrada · 08/12 7:51 a. m. ·             │
│      [Clock Pendiente] [Abrir revisión ›]                      │
│ [Av] Pedro Díaz · Entrada · 08/12 7:58 a. m. · [Aprobado] [›]  │
│ [Av] Rosa Mena · Entrada · 08/12 8:03 a. m. · [Aprobado] [›]   │
│ Teléfono registrado a: Juan Rodríguez                          │
│ (si aplica) [Badge info Parecido conocido entre Juan y Luis]   │
│ [BadgeCheck Marcar teléfono como compartido autorizado]        │
```

**H9 · Hora idéntica repetida** (`Repeat`)
```
│ [Av] María Gómez · Entrada a las 7:59:12                       │
│ Días: lun 01/12 · mar 02/12 · mié 03/12 · vie 05/12 (4 de 5)   │
│ Origen de las marcas: 4 cargadas por Pedro Díaz (supervisor)   │  ← si SUPERVISOR
│ [Alert info] Estas marcas las cargó una persona del panel; el  │
│ patrón puede venir de la carga manual y no de la colaboradora. │
│ Lista de las 4 marcas con [Abrir revisión ›]                   │
```

**H10 · Desplazamiento imposible** (`Route`)
```
│ [Av] Luis Pérez                                                │
│ 1. Entrada · 07/12 7:40 a. m. · Sucursal Piantini (quiosco)    │
│ 2. Inicio de descanso · 07/12 7:49 a. m. · teléfono, a 42 km   │
│    de Piantini (precisión ±30 m)                               │
│ Distancia: 42 km · Tiempo: 9 min · Velocidad necesaria:        │
│ 280 km/h (límite 150 km/h). Ya se descontó la precisión.       │
│ [Abrir revisión ›] en cada marca                               │
```
Sin mapa (ver P-UX-9); las ubicaciones se describen por sucursal más cercana y distancia.

**H11 · Selfie repetida** (`Copy`)
```
│ ┌ Selfie del 08/12 8:02 a. m. ┐ ┌ Selfie del 02/12 7:58 a. m. ┐ │
│ │ Ana Torres · [imagen]        │ │ Rosa Mena · [imagen]         │ │
│ └──────────────────────────────┘ └──────────────────────────────┘ │
│ Las dos imágenes son casi idénticas (98 % de parecido).        │
│ (si purgada) Imagen eliminada por política de retención el …   │
```

Pie común (HR y ADMIN):
```
│ Nota (obligatoria, 5–500 caracteres)          0/500            │
│ [Descartar alerta]                       [Confirmar alerta]    │
│ Confirmar no cambia el estado de ninguna marca. Descartar      │
│ elimina la alerta a los 12 meses.                              │
```
- Ambos botones son `secondary` y `primary` respectivamente; ninguno `danger`. Chips de nota rápidos: «Préstamo puntual verificado», «Error de configuración», «Se habló con las personas implicadas».
- Tras decidir: anuncio `role="status"` «Alerta confirmada. Quedan 6 abiertas.» y foco a la fila siguiente.

### A6. Teléfono compartido autorizado (H8)

Diálogo desde A5 y lista en la pestaña «Teléfonos autorizados».
- Campos: «Nombre para reconocerlo» (por ejemplo «Teléfono de la cuadrilla 2», obligatorio, 3-60), «Válido hasta» (`date`, por defecto hoy + 90 días, máximo hoy + 90 días; ayuda «Máximo 90 días. Después hay que renovarlo.»), «Motivo» (nota 5-500).
- Texto: «Mientras esté autorizado, varias personas pueden marcar con este teléfono sin generar alertas. Las demás señales siguen aplicando.»
- Lista: nombre, identificador corto, válido hasta (`Badge` `warning` «Vence en 5 días» si faltan ≤ 7), quién autorizó, **Renovar** y **Retirar autorización** (nota obligatoria).
- Vencida: pasa a «Vencidas» con texto «Autorización vencida el 08/03/2027. Las alertas vuelven a generarse.»

### A7. Configuración → Antifraude (H13)

Nueva pestaña en `/admin/configuracion`, icono `ShieldCheck`, tras «Privacidad y Ley 172-13». **Editable por ADMIN; HR la ve en solo lectura** (ver P-UX-8). SUPERVISOR no la ve.

```
┌ Cómo funciona ─────────────────────────────────────────────────────┐
│ Ninguna señal rechaza ni sanciona una marca. En modo «Revisión» la │
│ marca queda pendiente para que una persona decida; en modo         │
│ «Informativo» solo queda anotada.                                  │
├ Señales en cada marca ──────────────────────────────────────────────┤
│ Control                         Activo   Modo                       │
│ [UserCheck] Prueba de vida      [● Sí]   (•) Revisión ( ) Informativo│
│   Detecta si la selfie es de una persona presente o de una foto o  │
│   pantalla. Requiere selfie.                                        │
│ [MapPinOff] Ubicación simulada  [○ No]   ( ) Revisión ( ) Informativo│
│   Detecta aplicaciones que falsean el GPS. No aplica en quiosco.    │
│ [Copy] Selfie repetida          [○ No]   ...                        │
│ [Wifi] Red de la sucursal*      Se configura en cada sucursal ›     │
├ Alertas de patrones (para Gestión Humana) ──────────────────────────┤
│ [Smartphone] Mismo teléfono, varias personas [● Sí]                 │
│   Alertar con [2] personas en un día o [3] en [7] días              │
│ [Repeat] Hora idéntica repetida             [● Sí]                  │
│   Alertar con [4] de los últimos [5] días laborables                │
│ [Route] Desplazamiento imposible            [● Sí]                  │
│   Alertar por encima de [150] km/h                                  │
│ [Copy] Selfie repetida                      [● Sí]                  │
├ Aviso de datos (consentimiento) ────────────────────────────────────┤
│ [Alert warning] Activar estos controles exige la versión 2027.1    │
│ del aviso. 37 de 52 colaboradores aún no la aceptan: se les pedirá │
│ al marcar.                                                          │
├─────────────────────────────────────────────────────────────────────┤
│ Nota del cambio * [.........................................] 0/500 │
│                                          [ Guardar configuración ]  │
│ Último cambio: 10/12/2026 · Ana Pérez (ADMIN) · "Activación inicial"│
└─────────────────────────────────────────────────────────────────────┘
```

- **Activo** es un interruptor accesible (`role="switch"`, `aria-checked`, etiqueta con el nombre del control, ≥ 44 px de área), con el texto «Sí/No» visible junto a él (estado no solo por color ni por posición).
- **Modo** es un `radiogroup` por control; deshabilitado (con motivo visible «Activa el control para elegir el modo») mientras el control esté apagado. Al activar un control, el modo **preseleccionado es «Revisión»** (P-4).
- Al cambiar algo aparece, encima del botón, el resumen: «Cambios: Ubicación simulada pasa a Activo · Revisión. Rige para las marcas siguientes; las anteriores no cambian.»
- Umbrales: `Input type="number"` con `inputmode="numeric"`, mínimos y máximos validados junto al campo (por ejemplo «Entre 2 y 20 personas»).
- **Prueba de vida sin selfie obligatoria:** el interruptor queda deshabilitado con «Para activar la prueba de vida, pide selfie en Privacidad y Ley 172-13» y enlace a esa pestaña.
- **Empresas existentes** (H13): tras el despliegue, todo aparece en «No», con `Alert` `info` «Los controles nuevos están apagados hasta que los actives. Ninguna marca cambió de estado.»

### A8. Ficha de sucursal: modo propio y Wi-Fi (H13, H7 condicionado)

En la ficha o drawer de sucursal (`/admin/sucursales`), nueva sección «Antifraude de esta sucursal»:
- `radiogroup`: «Usar la configuración de la empresa» (por defecto) / «Personalizar para esta sucursal». Al personalizar, la misma tabla de «Señales en cada marca» de A7, prellenada con los valores de la empresa; cada fila diferente lleva `Badge` `info` «Distinto de la empresa».

**Bloque «Red Wi-Fi de la sucursal» — CONDICIONADO a la viabilidad que confirme el architect (P-2). Si no es viable sin app nativa, este bloque no se construye (H7 pasa a Won't).**
```
┌ Red de la sucursal (segundo factor de presencia) ────────────────┐
│ [○ No] Usar la red de la sucursal                                 │
│ Redes registradas (1 a 5):                                        │
│  • Piantini-Personal · registrada 10/12 por Ana Pérez  [Quitar]   │
│ [+ Registrar la red a la que estoy conectado ahora]               │
│   Hazlo desde un equipo conectado a la red de la sucursal.        │
│ Modo: (•) Informativo ( ) Revisión   (por defecto Informativo, H7)│
│ [ ] Wi-Fi fuera de servicio hoy (10/12/2026)                      │
│     Hoy ninguna marca de esta sucursal se marcará por la red.     │
└───────────────────────────────────────────────────────────────────┘
```
- El registro «desde la red a la que estoy conectado» evita pedir datos técnicos (nombres de red, direcciones) al administrador. Si el architect elige comprobar «la conexión a internet de la sucursal», el texto de la lista pasa a «Conexión de la sucursal registrada el 10/12» y no se muestra un nombre de red.
- Nota: H7 fija el modo por defecto **Informativo** para el Wi-Fi, a diferencia de P-4; ver P-UX-10.
- «Fuera de servicio hoy» se desmarca solo al día siguiente; queda en la bitácora.

### A9. Reporte antifraude mensual (H14, Could)

Categoría nueva «Antifraude» en `/admin/reportes` (solo ADMIN y HR).

```
Reporte antifraude · [Noviembre 2026 ▾] [Sucursal: Todas ▾]   [Exportar CSV]

┌KPI─────────────┐┌KPI──────────────┐┌KPI───────────────┐┌KPI──────────────────┐
│Marcas en       ││Aprobadas tras   ││Rechazadas      6 ││Falsos positivos     │
│revisión     84 ││revisión      71 ││                  ││ 92 % de las revisadas│
│1,6 % del total ││                 ││Pendientes      7 ││(aprobadas/revisadas)│
└────────────────┘└─────────────────┘└──────────────────┘└─────────────────────┘

┌ Marcas por control (barras agrupadas, recharts) ───────────────────┐
│ Prueba de vida   ▇▇▇▇▇ aprobadas ▇ rechazadas ▇ pendientes          │
│ Ubicación        ...                                                │
│ Selfie repetida  ...                                                │
│ [Ver datos en tabla]                                                │
└─────────────────────────────────────────────────────────────────────┘
┌ Alertas por tipo ─────────────────────────────────────────────────┐
│ Tipo                       Confirmadas  Descartadas  Abiertas       │
│ Mismo teléfono…                     2            5         1        │
└─────────────────────────────────────────────────────────────────────┘
```
- Barras agrupadas (resultado del buscador: «Compare Categories → Bar Chart»), serie por estado con tono `success`/`error`/`warning` **y patrón o etiqueta directa** de valor en cada barra; leyenda con texto. Tabla equivalente debajo, con encabezados ordenables (Enter/Espacio, `aria-sort`).
- Un falso positivo alto se muestra con texto de ayuda: «Si supera el 50 %, el control puede estar demasiado sensible.» (sin color de alarma).
- Las marcas de colaboradores con exención no cuentan como «prueba de vida no superada» (H5).
- Sin nombres de personas en este reporte (es para calibrar, no para señalar).

---

## 5. Especificación de componentes ricos

### 5.1 Etiquetas de banderas (`FLAG_LABEL`, nuevas y ajustadas)

| Código | Texto para el revisor | Visible al colaborador |
|---|---|---|
| `LIVENESS_FAILED` | «Posible foto o pantalla (prueba de vida)» (hoy «Falló la prueba de vida») | No |
| `LOCATION_SPOOF_SUSPECTED` | «Ubicación posiblemente no fiable» | No |
| `WIFI_MISMATCH` | «Fuera de la red de la sucursal» | No |
| `SELFIE_REUSED` | «Selfie repetida» | No |
| `FACE_MISMATCH` | «El rostro no coincide» (sin cambio) | No |
| `OUT_OF_GEOFENCE`, `NO_LOCATION`, `QR_INVALID`, reloj | Sin cambio | Según P-UX-1 |

Todas en `Badge` `warning` con icono propio (como `FlagList` hoy).

### 5.2 `SignalList` (componente nuevo de composición, sin librería)

- `<ul aria-label="Señales de verificación">`; cada `<li>` es una rejilla `grid-cols-[auto_1fr]` (icono `size-5` en recuadro `rounded-md bg-surface-muted p-2` | nombre `font-semibold` + `Badge` + explicación `text-sm text-muted tabular-nums`).
- En ≥ 640 px el badge va a la derecha del nombre; en < 640 px, debajo. La explicación siempre envuelve.
- El orden y los nombres de las señales son fijos (consistencia entre marcas).
- Se reutiliza en A2, en «Preparar evidencia» (A3) y en el PDF de derecho de acceso.

### 5.3 KPI de la bandeja de alertas (`KpiCard` existente)

| KPI | Icono (recuadro `rounded-md bg-*-soft`) | Tono | Enlace |
|---|---|---|---|
| Abiertas | `ShieldCheck` | `warning` | pestaña Abiertas |
| Más de 7 días sin decidir | `Hourglass` | `warning` | filtro antigüedad |
| Avisos de apoyo | `HandHelping` | `info` | pestaña Avisos |
| Teléfonos autorizados | `BadgeCheck` | `neutral` | pestaña Teléfonos |

Sin deltas ni sparklines: una tendencia de alertas en la bandeja invita a «cazar» y no ayuda a decidir; la tendencia vive en el reporte A9. Cifra `text-3xl font-semibold tabular-nums`.

### 5.4 Avisos a Gestión Humana (H5, H6) en `NotificationBell`

- «[Nombre] tuvo 3 pruebas de vida no concluyentes en 7 días. Puede necesitar otra forma de marcar.» (`HandHelping`)
- «[Nombre] no aceptó el nuevo aviso de datos. Acuerda con él o ella cómo marcará.» (`FileSignature`)
- «Nueva alerta: Mismo teléfono, varias personas (3 personas).» (`ShieldCheck`, solo HR/ADMIN)
- «Un teléfono compartido autorizado vence en 5 días: Teléfono de la cuadrilla 2.»
Ninguno usa «fraude», «sospechoso» ni nombres en notificaciones del supervisor.

### 5.5 Fila de alerta de alta fidelidad

Avatares apilados (`DenseAvatar` `sm`, máximo 3 y «+N»), nombres en texto («Juan R., Pedro D. y 1 más»), tipo con icono, detalle con cifras `tabular-nums`, antigüedad. Toda la fila es enlace al drawer, con el botón **Revisar** como objetivo explícito de 44 px.

---

## 6. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| C1 Cámara | Spinner «Abriendo cámara…» (actual) | — | Permiso denegado: mensaje actual del modal; aviso de reintento (422) | Envía y cierra | Botón captura deshabilitado mientras envía (`loading`) |
| C2 Resultado | Botón «REGISTRANDO…» (actual) | — | «No se pudo registrar el marcaje.» / «Sesión vencida, vuelve a entrar.» (actuales); nunca error por señal antifraude | «Entrada registrada con éxito.» / «Marca registrada, en revisión. Tu hora quedó guardada: 8:02 a. m.» | Pad en pausa por consentimiento (C5) |
| C3 Historial | Esqueleto actual | «Aún no tienes marcas este periodo.» | «No pudimos cargar tus marcas.» + **Reintentar** | — | — |
| C4 Consentimiento | Botón **Acepto** con `loading` «Guardando…» | — | Red: «No pudimos guardar tu respuesta. Revisa tu conexión e inténtalo de nuevo.» | «Gracias. Guardamos tu aceptación…» | **Acepto** hasta marcar la casilla, con motivo visible |
| C5 Pausa | — | — | — | — | Botones de marcaje con «Marcaje en pausa hasta aceptar el aviso» |
| K1 Quiosco | «Verificando…» (actual) | — | Errores actuales de PIN y bloqueo | Confirmación 3 s con o sin nota de revisión | — |
| A1 Bandeja revisión | `skeleton-loaders` | «No hay marcajes por revisar.»; con filtro de señales: «Ninguna marca con estas señales.» + **Quitar filtros** | `error-alert` + **Reintentar** | Anuncio actual y foco a la siguiente | Casilla de lote deshabilitada en marcas con señal facial, ubicación o selfie repetida |
| A2 Detalle | «Cargando detalle…» (actual); imágenes con esqueleto cuadrado `size-36` | Sin señales: «Sin alertas» (actual) | Detalle: actual; imagen: «No pudimos cargar la foto. La decisión puede tomarse con el resto de la evidencia.» + **Reintentar**; conflicto: actual | Cierra y anuncia | Propia / periodo cerrado: textos actuales |
| A3 Ficha | Esqueleto de tarjeta | «Sin exención» / «Sin registro» | Junto al campo; conflicto: «Otra persona cambió este dato. Te mostramos el valor actual.» | `Alert` `success` con fecha | Colaborador inactivo: acciones ocultas con «Colaborador inactivo» |
| A4 Alertas | `skeleton-loaders` | Abiertas: `EmptyState` `ShieldCheck` «No hay alertas abiertas.» «Cuando un patrón se repita, aparecerá aquí.»; control apagado: «Las alertas de patrones están apagadas.» + **Ir a Configuración** (solo ADMIN); filtros: «Ninguna alerta coincide.» + **Limpiar filtros** | `error-alert` + **Reintentar**; SUPERVISOR: 403 «Esta sección es solo para Gestión Humana y administradores.» | «Alerta confirmada. Quedan 6 abiertas.» | Decididas: sin pie de decisión, solo lectura |
| A5 Detalle alerta | Esqueleto en el drawer | — | Conflicto: «Otra persona decidió esta alerta mientras la veías…» + **Entendido** | Cierra y anuncia | Botones con `loading`; nota vacía → error junto al campo «Escribe una nota de 5 a 500 caracteres» |
| A6 Teléfonos | Esqueleto | «No hay teléfonos compartidos autorizados.» | Fecha > 90 días: «La autorización dura como máximo 90 días.» | «Teléfono autorizado hasta 08/03/2027.» | — |
| A7 Configuración | Esqueleto del formulario | — | Umbral fuera de rango junto al campo; guardado: `Alert` error | `Alert` `success` «Configuración guardada. Rige para las marcas siguientes.» | Modo sin control activo; prueba de vida sin selfie; HR en solo lectura con «Solo un administrador puede cambiar esta configuración.» |
| A8 Sucursal | Esqueleto | Sin redes: «Aún no hay redes registradas.» | Más de 5: «Puedes registrar hasta 5 redes.»; sin conexión de red detectable: «No pudimos detectar la red de este equipo. Conéctate a la red de la sucursal e inténtalo de nuevo.» | «Red registrada.» | Bloque entero oculto si P-2 no es viable |
| A9 Reporte | Esqueleto de KPI y gráfico | Mes sin datos: «No hubo marcas en revisión ni alertas en noviembre de 2026.» | `error-alert` + **Reintentar** | — | Mes en curso: «El mes aún no cierra; las cifras pueden cambiar.» (`info`) |

---

## 7. Design system aplicado

- **Fuente:** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/MASTER.md`. No hay override de página. Diales: densidad 4 en `/marcar` y quiosco, 8 en `/admin`; variance 3; motion 2.
- **Color:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `border-border`, `border-input`, `bg-brand`/`text-brand-contrast`, `bg-brand-soft`, `outline-ring`; tonos `success`, `warning`, `error`, `info`, `neutral` de `tones.ts`. Sin hex, sin `dark:`. **Ningún par de color nuevo**: `contrast.test.ts` no cambia. El rojo (`error`) queda solo para «Rechazada»; ninguna señal ni alerta lo usa.
- **Tipografía:** Hanken Grotesk; título de página `text-2xl font-extrabold`; título de tarjeta `text-lg font-bold`; cuerpo `text-base`; secundario `text-sm`; mínimo `text-xs` (12 px; corrige los 10 px del historial); KPI `text-3xl font-semibold`; `tabular-nums` en horas, fechas, distancias, porcentajes y umbrales. Hora 12 h «a. m./p. m.», fecha `DD/MM/AAAA`, zona `America/Santo_Domingo`. Quiosco: textos de ayuda `text-lg`.
- **Forma:** campos y botones `rounded-md` (10 px); tarjetas, drawer, diálogos `rounded-lg` (16 px); botones de marcaje `rounded-xl` (24 px, sin cambio); badges y avatares `rounded-full`.
- **Sombra:** `shadow-card` en tarjetas; en oscuro, borde.
- **Espaciado:** portal `space-y-5`; panel `space-y-6` entre bloques, `gap-4` entre KPI, `p-4`/`p-5` en tarjetas; filas de `SignalList` `gap-3`, `py-3`, separador `border-border`.
- **Nota de coherencia:** el portal y `live-punch-card.tsx` usan `slate-950`, `emerald-*`, `amber-*` fijos fuera de `MASTER.md` (ya señalado en P-UX-10 de la UX #25c). Las piezas nuevas del portal (C4, C5, C3) usan `Alert`/`Badge` con tokens, como ya hace el `Alert` de rechazo de consentimiento.

---

## 8. Checklist de accesibilidad WCAG 2.1 AA

- [ ] **Contraste ≥ 4.5:1** en todo texto (pares de `MASTER.md` §1 verificados por `contrast.test.ts`, incluido `warning` `#8A4B00` sobre `#FDF1DC` y `neutral` `--muted` sobre `--surface-muted`); bordes de campos, interruptores y foco ≥ 3:1 (`--input`, `--ring`). Barras del gráfico ≥ 3:1 contra el fondo.
- [ ] **Estado nunca solo por color:** cada señal lleva texto («Superado», «Sospechoso», «No disponible», «No aplica») e icono distinto (`CircleCheck`, `TriangleAlert`, `CircleDashed`, `Minus`); los interruptores muestran «Sí/No»; el gráfico tiene etiquetas directas y tabla.
- [ ] **Objetivos ≥ 44 × 44 px:** botones `md`; interruptores con etiqueta clicable de 44 px; chips de nota ≥ 44 px de alto con 8 px de separación (los chips actuales de `ApproveBox` miden ~30 px: ajustar `py`); fila de alerta con botón **Revisar** explícito; botón de captura del quiosco `lg`.
- [ ] **Foco visible** `:focus-visible` (2 px `--ring`, separación 2 px) en interruptores, radios, chips, enlaces «Abrir revisión», `<details>` «Detalles técnicos» y miniaturas de imagen ampliables.
- [ ] **Teclado:** Tab en orden visual; flechas en `radiogroup` y `Tabs`; Espacio alterna el interruptor; Enter/Espacio en botones; Escape cierra diálogo, hoja y drawer y devuelve el foco al disparador. Al abrir A2 desde A5 (diálogo sobre drawer), Escape cierra solo el diálogo y el foco vuelve al enlace «Abrir revisión».
- [ ] **Anuncios:** resultado del marcaje y aviso de reintento en `role="status"` (un único anunciador por zona); errores con `role="alert"`; decisiones de bandeja con el `Announcer` existente; confirmación del quiosco `aria-live="assertive"` (actual).
- [ ] **Foco en el reintento:** al reabrir la cámara tras un 422, foco en **Tomar foto**; el aviso se lee por `role="status"`.
- [ ] **Imágenes:** `alt` descriptivo sin juicio: «Selfie de la marca de Juan Rodríguez del 08/12 a las 8:02 a. m.», «Foto de registro de Juan Rodríguez». Nunca «posible foto falsa» en el `alt`.
- [ ] **Formularios:** etiqueta visible, `aria-describedby` para ayudas y contadores, `aria-invalid`, error junto al campo; casilla del consentimiento con etiqueta completa.
- [ ] **Tiempo:** ningún paso tiene límite, salvo los 3 s del quiosco (existente y esencial al uso compartido; el mensaje se anuncia de inmediato). El aviso de consentimiento no expira.
- [ ] **Zoom 200 % y 360 px:** sin desplazamiento horizontal de página; `SignalList` apila badge y explicación; tablas pasan a tarjetas.
- [ ] **Movimiento reducido:** sin animación de entrada en la confirmación del quiosco con `prefers-reduced-motion` (hoy usa `zoom-in-95`; ya anulado globalmente por `globals.css`).
- [ ] **Lenguaje:** frases cortas; el colaborador nunca lee «fraude», «suplantación», «sospechoso», «falso»; el revisor lee lenguaje llano y la jerga técnica queda tras «Detalles técnicos».

---

## 9. Responsive

| Ancho | Portal y quiosco | Panel |
|---|---|---|
| 360-639 px | Modal de cámara a pantalla completa (actual); C4 como hoja inferior `max-h-[85dvh]` con desplazamiento interno y botones fijos al pie con safe-area; C5 dentro de la tarjeta | A1 y A4 en tarjetas; KPI en 2 columnas (`grid-cols-2`); A2 y A5 a pantalla completa; `SignalList` con badge bajo el nombre; imágenes de evidencia apiladas a ancho completo (`max-w-full`); A7 con cada control como tarjeta (interruptor arriba, modo debajo); filtros en hoja «Filtros (N)» |
| 640-1023 px | Igual, centrado | Tablas; KPI en 4 columnas; drawer `lg`; imágenes lado a lado |
| ≥ 1024 px | Quiosco en su tableta (sin cambio); portal centrado | Sidebar 240 px; drawer `xl`; A7 en tabla de tres columnas (control, activo, modo) |

Ningún dato se oculta al bajar de ancho: las tarjetas muestran las mismas señales, cifras y enlaces que la tabla.

---

## 10. Decisiones visuales para README

1. **Sin palabras de acusación ante el colaborador.** El portal y el quiosco solo dicen «Marca registrada, en revisión» con la hora guardada; los motivos los conoce quien revisa y se entregan a petición.
2. **Sospecha en ámbar, no en rojo.** Las señales y alertas usan el tono de aviso con texto e icono; el rojo queda para una marca rechazada por una persona.
3. **Cuatro estados por señal.** Superado, Sospechoso, No disponible y No aplica, con valor y umbral en lenguaje llano; lo que no se pudo medir nunca cuenta como sospecha.
4. **La prueba de vida no cambia la cámara.** Se reutilizan el óvalo, el aviso de luz y los dos reintentos del ADR 038; no se piden gestos.
5. **Alertas solo para Gestión Humana.** Las alertas de patrones viven en su propia sección, separadas de los avisos de apoyo, y confirmar una alerta no toca ninguna marca.
6. **Exención discreta.** La exención de prueba de vida solo la ven Gestión Humana y el administrador; el colaborador marca igual que todos y el supervisor ve «No aplica».

---

## 11. Necesidades de datos para el arquitecto (sin contratos)

- **C2/K1:** si la marca va a revisión (`review`, ya existe) y la hora registrada por el servidor; lista de banderas públicas **sin** las antifraude nuevas.
- **C3:** estado de cada marca, nota del revisor solo si fue rechazada (y si aprobada, según P-UX-2).
- **C4/C5:** versión vigente del aviso exigida por la configuración de la empresa, controles activos que recogen datos nuevos (para armar la lista), retención configurada de selfies, versión aceptada o rechazada por el colaborador con fecha, y si HR ya fue avisado.
- **A1:** banderas por marca, pertenencia a alertas abiertas (solo HR/ADMIN), elegibilidad para lote.
- **A2:** por señal: estado (superado, sospechoso, no disponible, no aplica, exento), valor medido, umbral, modo (revisión o informativo), motivo de «no disponible» o «no aplica»; indicio de ubicación simulada en categoría legible; distancia, radio y precisión; red registrada coincidente (si H7); identificador corto del teléfono y si es habitual, compartido autorizado o usado por otras personas; selfie y foto de registro con fecha de purga si aplica; selfie anterior parecida (H11); rol del usuario para ocultar «Exento» y alertas.
- **A3:** estado de enrolamiento (existe), versión de aviso aceptada, exención (motivo general, desde, autor), conteo de «no concluyente» en 7 días, parecido conocido (pares), marcas disponibles para el derecho de acceso.
- **A4/A5:** alertas con tipo, estado, personas, marcas implicadas con estado actual, evidencia por tipo (umbral aplicado, horas, distancias, velocidad, precisión descontada, origen y cargador de las marcas, imágenes con purga), decisión y nota, fecha de eliminación de descartadas, avisos de apoyo con su estado.
- **A6:** teléfonos autorizados: nombre, identificador corto, vigencia, autor, motivo.
- **A7/A8:** configuración vigente por empresa y sucursal (activo, modo, umbrales), último cambio, número de colaboradores sin la versión vigente del aviso, si la selfie es obligatoria, redes registradas y «fuera de servicio» del día (si H7).
- **A9:** por mes, control y sucursal: sospechosas, aprobadas, rechazadas, pendientes; alertas por tipo y decisión; exclusión de exentos.
- **Auditoría:** decisiones, exenciones, autorizaciones de teléfono, cambios de configuración y consultas de evidencia para derecho de acceso.

---

## 12. Trazabilidad

| Comando `search.py` (ui-ux-pro-max) | Resultado elegido |
|---|---|
| `"status indicator color" --domain ux -n 2` | Color Only (texto e icono además del color) → estados de `SignalList`, interruptores con «Sí/No»; Submit Feedback → carga y éxito en C4 y A5 |
| `"evidence comparison review" --domain ux -n 2` | 0 resultados → reintento `"image comparison"`: Image Scaling (`max-width: 100%`) e Image Optimization (WebP, ya en ADR 038) → imágenes de evidencia apiladas en móvil |
| `"alert triage inbox" --domain ux -n 2` | 0 resultados → reintento `"notification list"`: 0 resultados. **Fallback sin coincidencia**: se reutiliza el patrón de `review-list.tsx` y de la bandeja de la UX #25c |
| `"consent form" --domain ux -n 2` | Form Labels + Submit Feedback → casilla con etiqueta completa y confirmación con fecha en C4 |
| `"toggle settings" --domain ux -n 2` | 0 resultados → reintento `"switch toggle"`: 0 resultados. **Fallback sin coincidencia**: interruptor con `role="switch"` y texto visible, patrón de la pestaña Privacidad |
| `"camera retry" --domain ux -n 2` | 0 resultados. **Fallback sin coincidencia**: se reutiliza el reintento guiado del ADR 038 (`captureRetryNotice`) |
| `"error message" --domain ux -n 2` | Error Messages (`role=alert`/`aria-live`) y Error Placement (junto al campo con `aria-describedby`) → §6 y §8 |
| `"stacked bar comparison" --domain chart -n 1` | Bar Chart / Grouped Bar, etiquetas directas, sin color como única codificación, tabla de respaldo ordenable → A9 |

No se ejecutó `--design-system --persist` porque ya existe `MASTER.md`.

---

## 13. Preguntas abiertas

**Para el dueño**

| # | Pregunta | Recomendación |
|---|---|---|
| P-UX-1 | Hoy el colaborador ve motivos públicos entre paréntesis («Marca registrada, en revisión (Fuera de la geocerca).»). Con P-5, ¿se mantienen esos motivos públicos (geocerca, QR, reloj) o desaparecen todos? | Mantenerlos **solo si la marca no tiene ninguna señal antifraude**; si la tiene, mostrar solo la frase base. Así el colaborador puede corregir lo accionable (acercarse a la sucursal) sin revelar qué control saltó. |
| P-UX-2 | Si una marca en revisión se **aprueba**, ¿el colaborador ve la nota del revisor? H2 solo exige mostrarla al rechazar. | No mostrarla al aprobar: la nota puede mencionar la señal y contradice P-5. Solo «Aprobada». |
| P-UX-3 | Texto del nuevo aviso (C4): es un borrador de producto. | Pasarlo al abogado junto con L10 del ADR 038 antes de usarlo; mantener la estructura «qué, para qué, cuánto tiempo, derechos, sin sanciones». |
| P-UX-5 | ¿Se impide aprobar en lote las marcas con señal facial, ubicación simulada o selfie repetida? | Sí: obliga a mirar la evidencia una por una, coherente con PR-3. Las marcas con solo «no disponible» o motor caído sí admiten lote (ADR 038 Q6 lo previó). |
| P-UX-6 | En «Selfie repetida», ¿el supervisor puede ver la selfie anterior de **otra** persona si es de otra sucursal? | No: solo si esa marca está en su alcance; si no, ve «La selfie se parece a otra anterior de la empresa» sin imagen y HR completa la revisión. |
| P-UX-7 | Derecho de acceso: ¿HR entrega la evidencia en PDF descargable o solo en pantalla? | PDF de una página con señales y selfie del propio colaborador, registrado en la bitácora; sin foto de registro ni datos de terceros. |
| P-UX-8 | ¿Quién edita la configuración antifraude: solo ADMIN (H13) o también HR? | Solo ADMIN edita; HR la ve en solo lectura, porque cambia el rigor para toda la empresa. |
| P-UX-9 | ¿Hace falta un mapa en la evidencia de ubicación y de desplazamiento imposible? | No en esta iteración: no hay librería de mapas, añadiría un proveedor externo con datos de ubicación y la distancia en texto basta para decidir. |
| P-UX-10 | P-4 fija «modo revisión desde el inicio», pero H7 dice que el Wi-Fi arranca en «informativo» por defecto. ¿Cuál prevalece para el Wi-Fi? | Informativo para el Wi-Fi (es el factor con más casos de «no disponible»); Revisión preseleccionado para los demás controles al activarlos. |
| P-UX-11 | H13 dice que en empresas existentes todo queda apagado o informativo tras el despliegue, y P-4 pide revisión desde el inicio. ¿Se confirma que la combinación es «apagado tras el despliegue; al activar, Revisión preseleccionado»? | Sí: nadie ve marcas en revisión por un despliegue y el administrador decide cuándo empezar. |

**Para el arquitecto**

| # | Pregunta | Recomendación |
|---|---|---|
| P-UX-4 | En el **quiosco**, ¿cómo acepta el nuevo aviso un colaborador que solo marca allí? El quiosco es compartido y no debe mostrar decisiones personales a la fila. | Pantalla de aviso en el quiosco tras código + PIN, con **Acepto** / **Ahora no**; «Ahora no» registra la marca sin los datos nuevos y avisa a HR, en vez de bloquear delante de otros. Requiere confirmar que es legal recoger la marca sin los controles nuevos (abogado). |
| P-UX-12 | `publicFlags()` filtra por prefijo `FACE_|LIVENESS_`. Las banderas nuevas no comparten prefijo. | Cambiar a una lista explícita de banderas **públicas** (lista blanca) para que ninguna bandera futura se filtre por error al colaborador (brecha G1). |
| P-UX-13 | Etiqueta «En revisión» en el portal frente a «Pendiente de aprobación» en el panel: hoy hay una única fuente (`punchStatusView`). | Variante de contexto (`portal`/`panel`) en `status-presentation.ts`; no duplicar textos en componentes. |
| P-UX-14 | Umbral y valor de la prueba de vida (§A2): ¿se exponen al revisor `livenessScore` y los umbrales `FACE_PAD_THRESHOLD_FAIL`/`PASS` del motor? | Sí, como texto «Resultado 0.21 (por debajo de 0.50 se considera sospechoso)»; H3 exige valor y umbral. Si el architect prefiere no exponer cifras del motor, usar solo el estado y la frase. |
| P-UX-15 | Viabilidad del Wi-Fi (P-2): el diseño de A8 propone «registrar la red a la que estoy conectado ahora» para no pedir datos técnicos. ¿Es compatible con el método que elijas? | Si no es viable sin app nativa, se elimina A8 (bloque Wi-Fi), la fila «Red de la sucursal» de `SignalList`, la línea del aviso C4 y el filtro de A1. |
| P-UX-16 | Rutas propuestas: `/admin/alertas` (alertas antifraude), pestaña `antifraude` en `/admin/configuracion`, categoría `antifraude` en `/admin/reportes`; ítem de sidebar con icono `ShieldCheck` en `icons.ts`. | Confirmar nombres y grupo de menú. |
| P-UX-17 | Abrir la revisión de una marca (diálogo) encima del drawer de alerta: ¿se permite el apilado o se navega a `/admin/asistencia?marca=…`? | Apilar diálogo sobre drawer (ambos `<dialog>` nativos, foco gestionado) para no perder el contexto de la alerta; si el architect prefiere evitar apilado, abrir en la misma pestaña con «Volver a la alerta». |

---

Diseño UX listo para el arquitecto
