---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
numero: "034"
estado: propuesto
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-19
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]]"
---

# ADR 034: Estandarización PWA Modo Quiosco Fullscreen (manifest.webmanifest + Service Worker para terminales físicas)

- **Estado**: Propuesto para aprobación del dueño
- **Fecha**: 2026-11-19
- **Proyecto**: [[CheckIn]]
- **Dominio**: Frontend, PWA, Service Workers, Seguridad de Terminales Físicas y Resiliencia Offline

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] Las terminales físicas de asistencia desplegadas en sucursales sobre tablets comerciales (iPadOS / Safari y Android / Chrome) en `/kiosk` y `/pair` operan dentro de navegadores web convencionales, exponiendo barras de navegación del explorador, controles de historial, gestos de desplazamiento vertical que disparan recargas involuntarias (`pull-to-refresh`) y botones de cierre accidental que interrumpen la continuidad operativa del punto de marcaje.

[Seguro] Ante micro-cortes temporales de conectividad Wi-Fi o datos móviles en sucursales (latencias superiores al timeout de petición o desconexiones de 10 a 60 segundos), los navegadores web móviles presentan la pantalla nativa de error ("Sin conexión a internet" / dinosaurio de Chromium), derribando el DOM interactivo de la terminal y requiriendo la intervención presencial de un supervisor para recargar la aplicación una vez restablecido el enlace de red.

[Probable] La estandarización de CheckIn como Progressive Web App (PWA) de pantalla completa mediante un manifiesto web canónico (`manifest.ts`), metadatos de integración para Apple iOS/iPadOS y Chromium, un Service Worker determinista y ligero (< 5 KB) con estrategia de cacheo Stale-While-Revalidate para el App Shell y el blindaje CSS de gestos táctiles erradicará el 100% de las salidas involuntarias y mantendrá visible la interfaz del quiosco con indicador de reconexión automática en menos de 3 segundos tras el restablecimiento del enlace.

[Especulando] La provisión de un asistente de instalación visual interactivo basado en la primitiva estándar `<dialog>` HTML5 en las rutas `/kiosk`, `/pair` y `/admin/dispositivos` permitirá que más del 95% de los supervisores y administradores de sucursal fijen correctamente las terminales en pantalla de inicio en menos de 2 minutos sin requerir soporte presencial de TI ni licencias MDM de terceros.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de Progressive Web App (PWA) determinista, desacoplada y de cero dependencias externas pesadas, basada en cuatro componentes estructurales:

```mermaid
flowchart TD
    subgraph Browser ["Navegador / Tablet de Sucursal"]
        UI["Interfaz Quiosco (/kiosk, /pair)"]
        SW["Service Worker (public/sw.js)"]
        CACHE["Cache Storage (App Shell v1)"]
        CSS["Blindaje CSS Táctil"]
        HOOK["usePwaInstall Hook"]
        BANNER["PwaInstallBanner & Modal <dialog>"]
    end

    subgraph Server ["Next.js App Router & API Server"]
        MANIFEST["src/app/manifest.ts\n(manifest.webmanifest)"]
        LAYOUT["src/app/layout.tsx\n(appleWebApp + Viewport)"]
        API_KIOSK["POST /api/kiosk/punch\n(Network-Only, No Cache)"]
    end

    MANIFEST -->|Genera metadata JSON| UI
    LAYOUT -->|Inyecta meta tags iOS / Android| UI
    UI -->|Registra ciclo de vida| SW
    CSS -->|Bloquea pull-to-refresh y zoom| UI
    HOOK -->|Evalúa display-mode: standalone| BANNER
    BANNER -->|Guía instalación iPadOS / Android| UI

    SW -->|Cache-First para CSS, JS, Fonts, Icons| CACHE
    SW -->|Network-First / Stale-While-Revalidate| UI
    UI -->|Petición de Marcaje / API| API_KIOSK
    SW -.->|BYPASS ESTRICTO: Prohibido cachear| API_KIOSK
```

### 2.1. Pilares de la Solución Arquitectónica

1. **Manifiesto Tipado de App Router (`src/app/manifest.ts`)**:
   - Generación dinámica del archivo `manifest.webmanifest` mediante la API nativa de Next.js `MetadataRoute.Manifest`.
   - Configuración explícita: `display: "standalone"`, `start_url: "/kiosk"`, `scope: "/"`, `orientation: "any"`, `background_color: "#0F172A"` y `theme_color: "#0F172A"`.
   - Definición de catálogo de iconos estándar y adaptativos (maskable) en 192x192 y 512x512 píxeles (`/icons/icon-192.png`, `/icons/icon-512.png`, `/icons/icon-maskable.png`).

2. **Metadatos Globales de Integración Móvil y Viewport (`src/app/layout.tsx`)**:
   - Inyección en `layout.tsx` de metadatos especializados para Apple Web App:
     * `appleWebApp: { capable: true, statusBarStyle: "black-translucent", title: "CheckIn Quiosco" }`.
     * `viewportFit: "cover"` en la exportación de `Viewport` para garantizar aprovechamiento de pantalla completa sin franjas blancas en esquinas redondeadas o notch de iPads.
     * Enlaces `apple-touch-icon` en cabecera HTML.

3. **Service Worker Determinista y Resiliente (`public/sw.js` y `src/lib/pwa/register-sw.ts`)**:
   - Implementación pura en Vanilla JavaScript (peso < 5 KB sin librerías intermedias tipo Workbox).
   - **Estrategia de Cacheo**:
     * *Cache-First* para assets estáticos inmutables (`/_next/static/*`, `/icons/*`, `/fonts/*`, `/logos/*`).
     * *Network-First con Fallback a App Shell* para rutas de navegación del quiosco (`/kiosk`, `/pair`). Si la red falla, se sirve la estructura visual ya cargada sin mostrar la pantalla de caída del explorador.
     * *Network-Only Estricto* para todas las peticiones a la API (`/api/*`).
   - **Invariante de Seguridad y Privacidad (Ley 172-13)**: Queda terminantemente prohibido almacenar en CacheStorage o IndexedDB del Service Worker fotos de marcaje, selfies, hashes faciales, tokens de sesión o datos salariales.

4. **Hook React y Asistente de Instalación en UI (`src/lib/pwa/use-pwa-install.ts`)**:
   - Detección reactiva de modo de ejecución: consulta `window.matchMedia('(display-mode: standalone)').matches` y `window.navigator.standalone` (específico de Safari en iOS).
   - Captura y retención del evento Chromium `beforeinstallprompt` para disparo diferido con un solo clic.
   - Detección de dispositivos Apple iPadOS / iOS mediante User Agent y ausencia de `beforeinstallprompt`.
   - Componentes UI:
     * `PwaInstallBanner.tsx`: Alerta no intrusiva en cabecera de quiosco cuando se detecta ejecución dentro del explorador.
     * `PwaInstallModal.tsx`: Modal interactivo accesible implementado sobre la primitiva nativa `<dialog>` HTML5 (`[HV-FE-001]`), con guía visual paso a paso para iPadOS ("Compartir" ➔ "Agregar a pantalla de inicio") y botón directo para Android.

5. **Blindaje Táctil de Terminal en Quiosco (`src/app/kiosk/`)**:
   - Anulación estricta de gestos accidentales en terminales físicas de mostrador y pared:
     * `overscroll-behavior-y: none;` (erradica el pull-to-refresh).
     * `touch-action: manipulation;` (elimina el retardo de 300 ms y previene ampliaciones de zoom no deseadas por doble toque sucesivo).
     * `-webkit-touch-callout: none;` y `user-select: none;` (impide el despliegue de menús contextuales de copiado/pegado y selecciones de texto en pantalla).
   - Indicador de estado de red en vivo: detección de eventos `online` y `offline` de `window` para mostrar un distintivo sutil: *"Modo sin conexión temporal — Reconectando..."*, regresando automáticamente a *"En línea"* sin recargar la página.

---

## 3. Decisión de Stack Visual, UI y Contratos Baseline (`[HV-FE-001]`)

En estricto cumplimiento de la hipótesis validada `[HV-FE-001]` registrada en la memoria empresarial:

1. **Adopción de Primitiva Nativa HTML5 `<dialog>`**:
   - El componente `PwaInstallModal.tsx` se implementa exclusivamente utilizando el elemento nativo `<dialog>`, gestionado mediante `.showModal()` y `.close()`.
   - Se erradican librerías pesadas de modales (como `@radix-ui/react-dialog` o soluciones custom basadas en `portal` con múltiples listeners JS).
   - Garantiza el confinamiento de foco accesible nativo, cierre mediante tecla Escape y estilización del fondo vía pseudo-elemento estándar `::backdrop`.

2. **Diseño Responsivo con Container Queries (`@container`)**:
   - El banner de instalación y el modal instructivo adaptan su layout (apilado vertical vs. columnas lado a lado) utilizando CSS Container Queries sobre el contenedor padre de la tablet, garantizando compatibilidad impecable en pantallas de 8", 10.2", 11" y 12.9" tanto en orientación vertical (portrait) como horizontal (landscape).

3. **Cero Dependencias Externas de Paquetes PWA**:
   - Se descarta formalmente el uso de `next-pwa`, `@ducanh2912/next-pwa` o paquetes de Workbox. El Service Worker `public/sw.js` se implementa en JavaScript nativo puro, garantizando compatibilidad total con Next.js App Router y eliminando riesgos de incompatibilidad en futuras actualizaciones del framework.

4. **Tokens Semánticos y Cero Prefijos `dark:`**:
   - Toda la interfaz del banner y modal utiliza los tokens CSS globales definidos en `src/app/globals.css` (`--bg`, `--surface`, `--surface-muted`, `--fg`, `--muted`, `--border`, `--brand`, `--warning`, `--warning-bg`). Se prohíbe el uso de prefijos `dark:`.

5. **Accesibilidad WCAG 2.1 Nivel AA y Ergonomía Táctil**:
   - Áreas táctiles de interacción (touch targets) con dimensiones mínimas de $44 \times 44\text{ px}$.
   - Anillos de foco visibles mediante `focus-visible:outline` y contraste de color superior a 4.5:1.

6. **Presupuesto de Rendimiento**:
   - Tamaño del script `sw.js`: $\le 5\text{ KB}$ sin comprimir ($\le 2\text{ KB}$ gzip).
   - Tiempo de render inicial interactivo en tablet (LCP): $\le 1.5\text{ segundos}$.

---

## 4. Alternativas Descartadas

### 4.1. Integración de `next-pwa` o `workbox-build`
- **Motivo de Descarte**: La librería `next-pwa` introduce más de 75 KB de scripts de runtime en el bundle del cliente, genera dependencias profundas de Webpack que entran en conflicto con las versiones modernas de Next.js (App Router y Turbopack) y oculta el ciclo de vida del Service Worker detrás de abstracciones complejas innecesarias para una aplicación de quiosco.
- **Grounding en Memoria**: Alineado con `[HV-FE-001]`, la utilización de la plataforma web nativa proporciona mayor control, menor tamaño de descarga y cero vulnerabilidades en dependencias transitivas.

### 4.2. Empaquetado Nativo Híbrido (Capacitor / Apache Cordova)
- **Motivo de Descarte**: Forzar la compilación en contenedores nativos para iOS y Android requeriría mantener proyectos separados en Xcode y Android Studio, gestionar firmas de certificados, sortear revisiones en App Store y Google Play Store para cada actualización y complicar el despliegue continuo. La PWA con `display: standalone` y `apple-mobile-web-app-capable` ofrece idéntica experiencia de pantalla completa sin sobrecarga operativa.

### 4.3. Cola de Marcajes y Fotos Biométricas Fuera de Línea en IndexedDB
- **Motivo de Descarte**: Almacenar selfies de marcaje y credenciales en el almacenamiento local del navegador para sincronización posterior expone información biométrica confidencial en dispositivos compartidos, contraviniendo las garantías de no-repudio y el principio de seguridad de la Ley 172-13. El quiosco mantendrá el DOM activo ante desconexiones, pero los marcajes requerirán enlace de red para su certificación criptográfica server-side inmediata.

---

## 5. Contratos Técnicos de API, Manifiesto y Esquemas de Datos

### 5.1. Contrato del Manifiesto Web: `src/app/manifest.ts`

El endpoint `/manifest.webmanifest` es resuelto por Next.js App Router exportando una función canónica `manifest()`:

```typescript
// Contrato TypeScript para src/app/manifest.ts
import type { MetadataRoute } from "next";

export default function manifest(): MetadataRoute.Manifest;
```

#### Payload JSON emitido por `/manifest.webmanifest`:
```json
{
  "name": "CheckIn — Terminal de Asistencia",
  "short_name": "CheckIn",
  "description": "Terminal fija de control de asistencia y turnos en sucursales",
  "start_url": "/kiosk",
  "scope": "/",
  "display": "standalone",
  "orientation": "any",
  "background_color": "#0F172A",
  "theme_color": "#0F172A",
  "icons": [
    {
      "src": "/icons/icon-192.png",
      "sizes": "192x192",
      "type": "image/png",
      "purpose": "any"
    },
    {
      "src": "/icons/icon-512.png",
      "sizes": "512x512",
      "type": "image/png",
      "purpose": "any"
    },
    {
      "src": "/icons/icon-maskable.png",
      "sizes": "512x512",
      "type": "image/png",
      "purpose": "maskable"
    }
  ]
}
```

### 5.2. Contrato de Metadatos en Root Layout: `src/app/layout.tsx`

```typescript
// Fragmento de contrato para src/app/layout.tsx
import type { Metadata, Viewport } from "next";

export const metadata: Metadata = {
  title: "CheckIn",
  description: "Control de asistencia y nómina desde el celular",
  applicationName: "CheckIn",
  appleWebApp: {
    capable: true,
    statusBarStyle: "black-translucent",
    title: "CheckIn Quiosco",
  },
  formatDetection: {
    telephone: false,
  },
  icons: {
    apple: [
      { url: "/icons/icon-192.png", sizes: "192x192", type: "image/png" },
    ],
  },
};

export const viewport: Viewport = {
  themeColor: [
    { media: "(prefers-color-scheme: light)", color: "#4C3BCF" },
    { media: "(prefers-color-scheme: dark)", color: "#0F172A" },
  ],
  width: "device-width",
  initialScale: 1,
  maximumScale: 1,
  userScalable: false,
  viewportFit: "cover",
};
```

### 5.3. Contrato del Ciclo de Vida del Service Worker: `public/sw.js`

```javascript
// Constantes canónicas del Service Worker
const CACHE_NAME = "checkin-kiosk-v1";
const STATIC_ASSETS = [
  "/offline-kiosk.html",
  "/icons/icon-192.png",
  "/icons/icon-512.png",
  "/icons/icon-maskable.png"
];
```

#### Matriz de Enrutamiento y Cacheo de Peticiones:

| Patrón de Ruta URL | Método | Estrategia de Cacheo | Fallback Offline | Invariante de Seguridad |
|---|:---:|---|---|---|
| `/_next/static/*`, `/icons/*`, `/fonts/*` | GET | **Cache-First** con actualización en background | Servir versión previamente cacheada | Recursos públicos inmutables |
| `/kiosk`, `/pair` (Navegación HTML) | GET | **Network-First** (timeout 2.5s) | Servir Shell HTML cacheado con banner de reconexión | No almacena credenciales ni tokens |
| `/api/kiosk/punch` | POST | **Network-Only** | Error 503 JSON con mensaje accesible | **PROHIBIDO cachear en SW o IndexedDB** |
| `/api/*` (Otras APIs) | ANY | **Network-Only** | Fallo nativo de red | Cero cacheo de datos dinámicos |

### 5.4. Contrato de Interfaz del Hook React: `src/lib/pwa/use-pwa-install.ts`

```typescript
export interface PwaInstallState {
  /** Indica si la app ya se ejecuta en modo quiosco standalone o pantalla de inicio. */
  isStandalone: boolean;
  /** Indica si el navegador permite disparar el prompt de instalación nativo (Chromium). */
  canInstall: boolean;
  /** Indica si el dispositivo es un iPad o iPhone bajo navegador Safari. */
  isIos: boolean;
  /** Estado de apertura del modal instructivo accesible. */
  isModalOpen: boolean;
  /** Dispara el prompt nativo de instalación (Chromium) o abre el modal instructivo (iOS). */
  triggerInstall: () => Promise<void>;
  /** Abre manualmente el modal instructivo. */
  openModal: () => void;
  /** Cierra el modal instructivo. */
  closeModal: () => void;
  /** Oculta el banner informativo por la sesión actual del supervisor. */
  dismissBanner: () => void;
  /** Indica si el usuario descartó el banner temporalmente. */
  isDismissed: boolean;
}
```

### 5.5. Contratos de Componentes UI

#### `PwaInstallBannerProps`:
```typescript
export interface PwaInstallBannerProps {
  className?: string;
  /** Texto personalizado para contexto de sucursal. Por defecto: 'Terminal no fijada: Instalar como Quiosco'. */
  message?: string;
}
```

#### `PwaInstallModalProps`:
```typescript
export interface PwaInstallModalProps {
  isOpen: boolean;
  onClose: () => void;
  isIos: boolean;
  canInstall: boolean;
  onTriggerInstall: () => Promise<void>;
}
```

### 5.6. Contrato de Respuesta Offline para Peticiones en Quiosco: `GET /offline-kiosk.html`

```html
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <title>CheckIn — Terminal Desconectada</title>
  <style>
    body {
      margin: 0;
      background: #0F172A;
      color: #F8FAFC;
      font-family: system-ui, -apple-system, sans-serif;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      text-align: center;
      padding: 1.5rem;
      user-select: none;
      -webkit-user-select: none;
    }
    .badge {
      background: #3A2A0C;
      color: #F5B84A;
      border: 1px solid #8A4B00;
      padding: 0.5rem 1rem;
      border-radius: 9999px;
      font-size: 0.875rem;
      font-weight: 600;
      margin-bottom: 1rem;
    }
    h1 { font-size: 1.5rem; margin: 0 0 0.5rem; }
    p { color: #94A3B8; max-width: 400px; margin: 0 0 1.5rem; font-size: 0.95rem; }
  </style>
</head>
<body>
  <div class="badge">Reconectando con la sucursal…</div>
  <h1>Modo sin conexión temporal</h1>
  <p>La terminal física ha detectado una pausa en el enlace de red. El sistema se restablecerá de manera automática en cuanto regrese la conexión.</p>
  <script>
    window.addEventListener("online", function() {
      window.location.reload();
    });
  </script>
</body>
</html>
```

---

## 6. Seguridad, Privacidad (Ley 172-13) y Gobernanza Nivel 3

1. **Privacidad y Protección de Datos Biométricos (Ley 172-13 de República Dominicana)**:
   - El Service Worker opera bajo una política estricta de **aislamiento de datos sensibles**.
   - Ninguna fotografía de marcaje (selfie), vector biométrico, número de cédula, código de empleado, credencial OTP o cálculo salarial podrá ser interceptado o almacenado en CacheStorage o IndexedDB.
   - Todo endpoint bajo `/api/` pasa directamente a la red del servidor (`networkOnly`), conservando las garantías de integridad y confidencialidad.

2. **Seguridad y Persistencia de la Sesión de Terminal (`checkin_kiosk_session`)**:
   - La cookie de quiosco `checkin_kiosk_session` emitida en `/pair` o `/kiosk` posee atributos `HttpOnly`, `SameSite=Lax`, `Secure` y tiempo de vida prolongado (90 días).
   - Al instalarse como PWA en pantalla de inicio, el contenedor aislado de la PWA hereda el almacén de cookies del origen, permitiendo que la terminal reinicie o recupere energía sin perder la vinculación de sucursal.

3. **Invariante contra Suplantación de Hardware**:
   - La PWA no tiene acceso a identificadores de bajo nivel (IMEI / MAC). La identidad de la terminal se valida en el servidor mediante el identificador criptográfico `deviceId` registrado en la base de datos según lo establecido en el ADR 013.

4. **Gobernanza Nivel 3**:
   - Esta implementación no incurre en costes de infraestructura de nube adicionales ($0 USD/mes), al utilizar las capacidades nativas del navegador cliente y el servidor Next.js existente.
   - No ejecuta mutaciones destructivas en el esquema de base de datos PostgreSQL.

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev` / DevOps:
- [ ] **Tarea 1 (Manifiesto Canónico)**: Implementar `src/app/manifest.ts` exportando `MetadataRoute.Manifest` con las propiedades requeridas (`standalone`, `/kiosk`, colores institucionales y catálogo de iconos).
- [ ] **Tarea 2 (Metadatos Apple y Viewport)**: Actualizar `src/app/layout.tsx` incorporando `appleWebApp`, `viewportFit: "cover"` y enlaces `apple-touch-icon`.
- [ ] **Tarea 3 (Service Worker Ligero)**: Crear `public/sw.js` con estrategias deterministas (Cache-First para static assets, Network-First para App Shell, Network-Only para APIs) y la página de resiliencia `public/offline-kiosk.html`.
- [ ] **Tarea 4 (Helper de Registro de SW)**: Crear `src/lib/pwa/register-sw.ts` para registrar el Service Worker de manera segura únicamente en entornos de producción o clientes compatibles sin bloquear el arranque.
- [ ] **Tarea 5 (Iconos de la Aplicación)**: Verificar la existencia y generar assets correspondientes en `public/icons/` (`icon-192.png`, `icon-512.png`, `icon-maskable.png`).

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea 6 (Hook de Detección Standalone)**: Desarrollar `src/lib/pwa/use-pwa-install.ts` con soporte para eventos `beforeinstallprompt`, detección de Safari iPadOS e inspección de `display-mode: standalone`.
- [ ] **Tarea 7 (Modal Instructivo con `<dialog>` Nativo)**: Desarrollar `src/components/pwa/pwa-install-modal.tsx` utilizando la primitiva nativa `<dialog>` HTML5 conforme a `[HV-FE-001]`, con guía visual para iPadOS y disparador para Android.
- [ ] **Tarea 8 (Banner de Instalación)**: Desarrollar `src/components/pwa/pwa-install-banner.tsx` con estilos basados en tokens semánticos (sin prefijos `dark:`) y touch targets $\ge 44 \times 44\text{ px}$.
- [ ] **Tarea 9 (Blindaje Táctil en Quiosco)**: Integrar reglas de bloqueo táctil (`overscroll-behavior-y: none`, `touch-action: manipulation`, `user-select: none`) en el contenedor principal de `src/app/kiosk/terminal-view.tsx`.
- [ ] **Tarea 10 (Indicador de Reconexión de Red)**: Añadir en `src/app/kiosk/terminal-view.tsx` el listener reactivo de `navigator.onLine` para desplegar el distintivo de reconexión sin desmontar la cámara ni el pad numérico.
- [ ] **Tarea 11 (Integración en Vistas de Emparejamiento y Administración)**: Incluir el banner de instalación en `src/app/pair/pair-client.tsx` y una tarjeta informativa de ayuda en `src/app/admin/dispositivos/device-client-view.tsx`.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea 12 (Tests Unitarios de Manifiesto y Registro)**: Crear `src/test/pwa-manifest.test.ts` validando la estructura del JSON emitido por `manifest.ts` y las aserciones de `register-sw.ts`.
- [ ] **Tarea 13 (Tests Unitarios de Hook de Instalación)**: Crear `src/test/use-pwa-install.test.ts` simulando eventos `beforeinstallprompt` y User Agents de iPadOS / Chromium.
- [ ] **Tarea 14 (Auditoría de Accesibilidad del Modal `<dialog>`)**: Verificar confinamiento de foco (`inert`), cierre con Escape y touch targets $\ge 44 \times 44\text{ px}$ en el modal instructivo.
- [ ] **Tarea 15 (Auditoría de Rendimiento y Lighthouse PWA)**: Certificar puntuación de 100% en categoría PWA en Lighthouse y tiempo de arranque en tablet $\le 1.5\text{ s}$.
- [ ] **Tarea 16 (Certificación Baseline con `legacy-scan`)**: Ejecutar de manera obligatoria `npx modern-web-guidance@latest legacy-scan .` garantizando cero violaciones a los estándares web modernos (`[HV-FE-001]`).

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
|---|:---:|---|
| Desactualización de código frontend por assets cacheados en tablets fijas | Alto | El Service Worker utiliza Stale-While-Revalidate para el App Shell y purga versiones antiguas del caché en el evento `activate`. Se programa una verificación de actualización en cada ciclo de inactividad de la terminal. |
| Restricciones de pantalla completa en Safari iPadOS (persistente barra de estado superior) | Medio | Configuración de `apple-mobile-web-app-status-bar-style: black-translucent` combinada con `viewport-fit: cover` y padding seguro (`env(safe-area-inset-top)`), integrando la barra de estado en el fondo oscuro (#0F172A) del quiosco. |
| Incompatibilidad de Service Worker en entornos de desarrollo local HTTP no seguros | Bajo | El helper `register-sw.ts` valida que `location.protocol === 'https:'` o `location.hostname === 'localhost'`, evitando lanzar excepciones no controladas en desarrollo. |
| Exposición involuntaria de datos de empleados en memoria caché del navegador | Crítico | Se establece una regla arquitectónica bloqueante: la ruta `/api/` cuenta con exclusión total en `sw.js` (`Network-Only`), respaldada por pruebas de integración automatizadas en QA. |
