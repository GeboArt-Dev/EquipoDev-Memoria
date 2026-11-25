---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
numero_adr: "034"
feature: "Estandarización PWA Modo Quiosco Fullscreen"
fecha: 2026-11-19
veredicto: "APROBADO"
legacy_web_scan: "PASSED"
bugs_abiertos: 0
referencia_spec: "[[Spec - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]]"
referencia_adr: "[[ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen]]"
---

# QA - Estandarización PWA Modo Quiosco Fullscreen (manifest.webmanifest + Service Worker)

Enlace al proyecto: [[CheckIn]] · [[Inicio]] · [[ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen]] · [[Spec - Estandarizacion-PWA-Modo-Quiosco-Fullscreen]] · [[Implementacion/Certificado-Doble-QA]]

---

## 1. Resumen de la Auditoría Técnica

Se ejecutó la auditoría exhaustiva de Aseguramiento de Calidad para la funcionalidad **Estandarización PWA Modo Quiosco Fullscreen (ADR 034)**, abarcando backend/infraestructura (manifiesto canónico Next.js, headers, metadatos iOS, Service Worker determinista y resiliencia offline) e interfaz de usuario (hook reactivo `usePwaInstall`, modal `<dialog>` nativo accesible, banner asistido y blindaje de gestos táctiles en `/kiosk`).

### Ejecución de Comandos de Calidad:
1. **Modern Web Guidance Legacy Scan**:
   - Comando: `npx modern-web-guidance@latest legacy-scan .`
   - Resultado: **PASSED** (0 violaciones en los componentes y librerías de ADR 034).
2. **Suites Específicas ADR 034**:
   - Backend/Infraestructura: `tests/qa-adr034-pwa-backend.test.ts` (22/22 pasadas, 100%).
   - Frontend/UI: `tests/qa-adr034-pwa-ui.test.tsx` (20/20 pasadas, 100%).
3. **Flight Test Suite**:
   - Comando: `npm run test:flight`
   - Resultado: **PASSED** (2 archivos pasados, 5/5 pruebas, 100%).
4. **Suite Global de Pruebas**:
   - Comando: `npm test`
   - Resultado: **PASSED** (190 archivos aprobados, 2,798 pruebas aprobadas, 0 fallidas, 43 omitidas, 100% de éxito).
   - Verificación de consistencia H2 en `tests/qa-rediseno.test.ts`: **PASSED** (42/42 pruebas aprobadas).

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Historia | Test Asociado | Resultado |
|---|---|:---:|
| **HU-01.1: Resolución de Manifiesto PWA (`manifest.ts`)**<br>Display standalone, start_url `/kiosk`, colores `#0F172A`, orientation `any`, iconos 192, 512 y maskable | `tests/qa-adr034-pwa-backend.test.ts` > *1. Manifiesto Canónico* | **OK** |
| **HU-01.2: Metadatos Apple iOS / iPadOS en `layout.tsx`**<br>`appleWebApp.capable: true`, `statusBarStyle: black-translucent`, `viewportFit: cover` | `tests/qa-adr034-pwa-backend.test.ts` > *6. Metadatos e Integración de Root Layout* | **OK** |
| **HU-02.1: Detección de Ejecución en Navegador Estándar**<br>Detección reactiva de standalone vía `matchMedia` y `navigator.standalone` en `usePwaInstall` | `tests/qa-adr034-pwa-ui.test.tsx` > *1. Hook usePwaInstall* | **OK** |
| **HU-02.2: Disparo de Instalación Nativa (Chromium)**<br>Captura y ejecución de prompt con evento `beforeinstallprompt` | `tests/qa-adr034-pwa-ui.test.tsx` > *1. Hook usePwaInstall* | **OK** |
| **HU-02.3: Modal Instructivo iPadOS / Safari**<br>Modal accesible `<dialog>` con guía gráfica de 3 pasos (Compartir, Agregar, Confirmar) | `tests/qa-adr034-pwa-ui.test.tsx` > *2. Modal Instructivo PwaInstallModal* & `tests/qa-rediseno.test.ts` | **OK** |
| **HU-02.4: Supresión de Banner en Modo Standalone**<br>Banner y modal permanecen ocultos cuando `isStandalone === true` | `tests/qa-adr034-pwa-ui.test.tsx` > *3. Banner de Instalación PwaInstallBanner* | **OK** |
| **HU-03.1: Registro de Service Worker (`/sw.js`)**<br>Registro no bloqueante en HTTPS/localhost, tamaño < 5 KB, `skipWaiting` y `clients.claim` | `tests/qa-adr034-pwa-backend.test.ts` > *3. Service Worker Determinista* & *5. Helper de Registro* | **OK** |
| **HU-03.2: Cacheo Determinista de Assets Estáticos**<br>Cache-First para `/_next/static/*`, `/icons/*`, `/fonts/*` y pre-cacheo de `/offline-kiosk.html` | `tests/qa-adr034-pwa-backend.test.ts` > *3. Service Worker Determinista* | **OK** |
| **HU-03.3: Invariante de Privacidad (Ley 172-13 RD)**<br>Network-Only estricto para `/api/*` (cero almacenamiento de biometría, selfies o credenciales) | `tests/qa-adr034-pwa-backend.test.ts` > *3. Service Worker Determinista* | **OK** |
| **HU-03.4: Resiliencia ante Micro-Cortes de Red**<br>Página `/offline-kiosk.html` con reconexión reactiva en evento `online` e indicador en cabecera | `tests/qa-adr034-pwa-backend.test.ts` > *4. Página Offline Institucional* | **OK** |
| **HU-04.1: Bloqueo de Pull-to-Refresh en Quiosco**<br>Contenedor de quiosco aplica `overscroll-behavior-y: none` (`overscroll-y-none`) | `tests/qa-adr034-pwa-ui.test.tsx` > *4. Blindaje Táctil de Quiosco* | **OK** |
| **HU-04.2: Supresión de Zoom Accidental por Toques Sucesivos**<br>Propiedad `touch-action: manipulation` (`touch-manipulation`) en layout de quiosco | `tests/qa-adr034-pwa-ui.test.tsx` > *4. Blindaje Táctil de Quiosco* | **OK** |
| **HU-04.3: Bloqueo de Selección y Menús Contextuales**<br>Propiedad `user-select: none` (`select-none`) en elementos de quiosco | `tests/qa-adr034-pwa-ui.test.tsx` > *4. Blindaje Táctil de Quiosco* | **OK** |
| **HU-05.1: Persistencia de Terminal tras Reinicio**<br>Carga directa de terminal activa en `/kiosk` mediante sesión HttpOnly `checkin_kiosk_session` | `tests/qa-adr034-pwa-ui.test.tsx` > *5. Reconexión Reactiva y Sesión de Terminal* | **OK** |
| **HU-05.2: Redirección Segura ante Terminal no Vinculada**<br>Redirección automática a `/pair` si no existe sesión de quiosco | `tests/qa-adr034-pwa-ui.test.tsx` > *5. Reconexión Reactiva y Sesión de Terminal* | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- [x] **Primitivas Nativas y Layout**: El modal utiliza la primitiva nativa `<dialog>` HTML5 con Container Queries `@container` adaptándose dinámicamente a tablets horizontales, verticales y smartphones.
- [x] **Tokens Semánticos y Tema**: Cero uso de clases fijas con prefijo `dark:`; integración con variables semánticas (`bg-surface`, `border-border`, `text-fg`, `bg-brand`, `bg-brand-soft`).
- [x] **Touch Targets Accesibles**: Botón de cierre "X", botones de instalación y descartar cumplen estrictamente con dimensiones $\ge 44 \times 44\text{ px}$ (`size-11` = 44px).
- [x] **Contorno de Foco Accesible (WCAG 2.1 AA)**: **OK**. Subsanado mediante la remoción de `focus:outline-none` en `src/components/pwa/pwa-install-modal.tsx`. El elemento `<dialog>` preserva su contorno de foco accesible reglamentario, superando la suite de diseño `tests/qa-rediseno.test.ts`.
- [x] **5 Estados de Interfaz**: Cubiertos estados de detección, apertura de modal, fallo offline, reconexión automática y deshabilitación durante la instalación.

---

## 4. Registro y Cierre de Hallazgos

### BUG-CHECKIN-ADR034-001: Regresión de Accesibilidad por `focus:outline-none` en `PwaInstallModal`
- **Componente**: `src/components/pwa/pwa-install-modal.tsx` (Línea 102).
- **Severidad**: ALTA (Bloqueante de CI/CD / Violación de test de consistencia de diseño H2).
- **Estado**: **RESUELTO / CERRADO**.
- **Solución Aplicada**: El equipo de frontend removió la clase `focus:outline-none` en el elemento `<dialog>`.
- **Verificación QA**: Re-ejecución limpia de `tests/qa-rediseno.test.ts` (42/42 aprobadas) y de la suite global `npm test` (190/190 archivos aprobados, 2,798 pruebas exitosas).
- **Total de Bugs Abiertos**: **0**.

---

## 5. Veredicto Final

```
┌────────────────────────────────────────────────────────────────────────┐
│                        VEREDICTO QA: APROBADO                          │
│                                                                        │
│   [✔] Modern Web Guidance Scan: PASSED (0 violaciones en feature)      │
│   [✔] Suites Específicas ADR 034: 42/42 tests pasados (100%)           │
│   [✔] Flight Test Suite: 5/5 tests pasados (100%)                      │
│   [✔] Suite Global de Regresión (npm test): 190 suites / 2,798 tests OK│
│   [✔] Accesibilidad de Foco (WCAG 2.1 AA): 100% Conforme               │
│   [✔] Bugs Abiertos: 0                                                 │
└────────────────────────────────────────────────────────────────────────┘
```

**ESTADO**: **APROBADO**.  
La funcionalidad de **Estandarización PWA Modo Quiosco Fullscreen (ADR 034)** cumple rigurosamente con los criterios de aceptación Gherkin, las directrices de diseño semántico, accesibilidad WCAG 2.1 AA, invariantes legales de privacidad de datos (Ley 172-13) y la suite completa de pruebas unitarias, de integración y flight tests. Se emite certificación formal de software sin objeciones.
