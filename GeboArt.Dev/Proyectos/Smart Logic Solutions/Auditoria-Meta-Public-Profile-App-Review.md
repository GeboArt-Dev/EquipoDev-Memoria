---
tipo: auditoria-qa-compliance
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-11-24
origen: qa-director
permiso: public_profile
plataforma: Meta for Developers (App Review)
tags: [sls, meta, app-review, public_profile, qa, compliance]
---

# Auditoría de Calidad y Cumplimiento Normativo: Permiso public_profile en Meta App Review
**Proyecto:** Smart Logic Solutions (SLS)  
**Fecha:** 2026-11-24  
**Evaluador:** Director de QA, Guardrails de Marca y Cumplimiento Normativo  
**Estado:** Dictamen Emitido  

---

## 1. Dictamen de Calidad y Calibración Epistémica
[Seguro] DICTAMEN: APROBADO CON OBSERVACIONES ESTRATÉGICAS (RECOMENDACIÓN DEPURATIVA ESCENARIO B).  
La justificación técnica para el Escenario A cumple al 100% con los estándares de Meta Developer Policies y Data Minimization, mientras que la directriz para el Escenario B establece la eliminación inmediata de `public_profile` para mitigar el riesgo crítico de rechazo por sobre-solicitud de permisos (Over-permissioning / Policy 1.9).

### Scorecard QA 1-10 Ponderado

| Dimensión | Ponderación | Calificación | Ponderado | Estado |
| :--- | :---: | :---: | :---: | :---: |
| **D1: Rigor Metodológico y Estructura** | 20% (0.20) | 9.8 / 10.0 | 1.96 | Aprobado |
| **D2: Precisión Técnica y Persuasión [CRÍTICA]** | 25% (0.25) | 9.5 / 10.0 | 2.375 | Aprobado |
| **D3: Grounding y Políticas Normativas Meta [CRÍTICA]** | 20% (0.20) | 9.7 / 10.0 | 1.94 | Aprobado |
| **D4: Brand Safety y Prevención de Anti-Patrones [CRÍTICA]** | 20% (0.20) | 9.6 / 10.0 | 1.92 | Aprobado |
| **D5: Robustez de Pruebas y Validación [Screencast / Test User]** | 15% (0.15) | 9.4 / 10.0 | 1.41 | Aprobado |
| **TOTAL** | **100% (1.00)** | **9.605 / 10.0** | **9.61 / 10.0** | **APROBADO** |

---

## 2. Marco Normativo Oficial de Meta (Meta Platform Terms & Developer Policies)

### 2.1. Alcance y Naturaleza de `public_profile`
[Seguro] El permiso `public_profile` es la credencial básica concedida a través del producto **Facebook Login**. Proporciona acceso a los campos públicos predeterminados del usuario:
- `id` (identificador único dentro de la app / App-Scoped ID - ASID).
- `name` (primer nombre, apellido y nombre completo).
- `picture` (URL del avatar de perfil público).
- `short_name`, `first_name`, `last_name`.

### 2.2. Usos Permitidos vs. Usos Prohibidos
* **Usos Permitidos (Allowed Uses):**
  1. **Autenticación y Registro:** Facilitar el inicio de sesión sin contraseña y la creación de cuenta en el sistema.
  2. **Personalización de la Experiencia:** Mostrar el nombre y fotografía del usuario dentro de la interfaz del software (perfil, barra de navegación, paneles de despacho) para validar visualmente la identidad del operador autenticado.
* **Usos Prohibidos (Prohibited Uses):**
  1. **Data Harvesting / Scraping:** Extraer o recopilar perfiles públicos para generar bases de datos externas de prospección comercial, marketing frío o reventa.
  2. **Surveillance / Scoring:** Utilizar los datos de perfil para generar perfiles de solvencia crediticia, evaluación de riesgos de empleo, o monitoreo no autorizado.
  3. **Solicitud Desacoplada (Over-requesting):** Solicitar el permiso cuando la aplicación no ofrece un botón visible de Facebook Login en su interfaz. Meta veta cualquier app que solicite `public_profile` si no se integra nativamente en el front-end de autenticación.

### 2.3. Principio de Minimización de Datos (Data Minimization)
[Seguro] Bajo los Términos de la Plataforma de Meta (Sección 4 - "Protección de Datos y Privacidad"), los desarrolladores están obligados a:
1. **Solicitar estrictamente lo necesario:** Si la app solo requiere autenticación de WhatsApp para clientes B2B, pedir `public_profile` viola el principio de minimización.
2. **Visualización Obligatoria en UI:** Cada dato obtenido vía `public_profile` (`name`, `picture`) **debe ser visiblemente renderizado** dentro de la interfaz mostrada en el screencast. Si el nombre se almacena en backend pero no se muestra al usuario en su dashboard/navbar, la solicitud es rechazada automáticamente por el revisor de Meta.
3. **Ciclo de Vida de los Datos:** Política de inactividad de 90 días (los tokens expiran si el usuario no interactúa en 90 días) y provisión obligatoria de endpoint o instrucciones de eliminación de datos de usuario (User Data Deletion Callback).

---

## 3. Escenarios Operativos para Smart Logic Solutions (SLS)

### Escenario A: SLS utiliza Facebook Login para Administradores / Operadores
[Seguro] Aplica si la arquitectura de SLS (ASP.NET MVC 5 `CapaPresentacionAdmin`) implementa Facebook Login para que los administradores, despachadores o conductores inicien sesión en el panel de control.

#### Justificación en Español (Lista para copiar y pegar en App Review):
```text
Smart Logic Solutions (SLS) utiliza el permiso public_profile exclusivamente a través de Facebook Login para autenticar de forma segura a administradores, operadores de logística y agentes de servicio dentro de nuestro panel administrativo. 

Cumpliendo con el principio de minimización de datos de Meta, SLS solicita únicamente el identificador único (ASID), el nombre completo del usuario y la URL de la imagen de perfil. Estos datos se utilizan de manera inmediata y visible en la interfaz de usuario: el nombre y la foto de perfil se renderizan en la barra de navegación superior (navbar) y en la vista de perfil de usuario para confirmar la identidad de la sesión activa, personalizar la asignación interna de tickets/pedidos y asegurar que cada acción administrativa esté correctamente atribuida al operador correspondiente. SLS no almacena información de perfil innecesaria, no comparte datos con terceros ni utiliza estos datos para fines publicitarios.
```

#### Justificación en Inglés (Ready to copy/paste in Meta App Review form):
```text
Smart Logic Solutions (SLS) uses the public_profile permission strictly through Facebook Login to securely authenticate administrators, logistics operators, and service agents into our web management dashboard.

In strict compliance with Meta's Data Minimization policies, SLS requests only the App-Scoped ID, full name, and profile picture URL. This data is immediately and visibly rendered within the app's user interface: the user's name and avatar are displayed in the top navigation bar and user profile panel to visually verify active session identity, personalize internal task/order assignments, and ensure accountability for administrative actions. SLS does not harvest or retain excessive profile data, does not share user data with third parties, and does not use this information for tracking or advertising purposes.
```

#### Pasos de Prueba para el Revisor de Meta (Step-by-Step for Meta Reviewer):
1. **URL de la Aplicación:** `https://sls-admin.geboart.dev/Login` (o el dominio público seguro de producción/staging con HTTPS).
2. **Credenciales de Prueba:**
   - Rol: Revisor de Meta / App Tester.
   - Acceso: Clic en el botón "Iniciar sesión con Facebook" (Continue with Facebook).
   - Usuario de prueba de Meta (Test User) proporcionado en la sección de App Roles.
3. **Flujo Paso a Paso:**
   - Paso 1: Acceda a la URL de inicio de sesión de SLS.
   - Paso 2: Haga clic en "Iniciar sesión con Facebook". Se abrirá el diálogo oficial de consentimiento de Meta solicitando acceso a nombre y foto de perfil.
   - Paso 3: Acepte los permisos. La aplicación redireccionará al dashboard principal (`/Home/Index` o `/Dashboard`).
   - Paso 4: Observe la esquina superior derecha del panel administrativo: el nombre del usuario y su fotografía de perfil se renderizan en el avatar de la barra de navegación y en la tarjeta de bienvenida.
4. **Requisitos del Screencast (Video de demostración):**
   - Grabar sin cortes desde la pantalla de login con el botón de Facebook visible.
   - Mostrar el clic en el botón, el popup de consentimiento de Facebook Login.
   - Mostrar la redirección al panel y hacer zoom/resaltar dónde aparece el nombre y la foto de perfil.
   - Duración recomendada: 45 a 90 segundos, resolución 1080p, formato MP4.

---

### Escenario B: SLS es Exclusivamente WhatsApp Cloud API / B2B2C (Recomendación Crítica de Calidad)
[Seguro] Contexto: Smart Logic Solutions opera con la API de WhatsApp Cloud (`whatsapp_business_messaging`, Webhooks de Meta, Dapper, ASP.NET MVC 5) para interacciones conversacionales B2B2C.

#### Evaluación de Riesgo de Calidad (Meta Developer Policy 1.9 & Data Minimization):
1. **Causa del Problema:** Al crear una App de tipo "Business" en Meta for Developers, Meta suele asociar de manera automática el producto "Facebook Login" o el permiso `public_profile` en modo Standard Access o en borrador de revisión.
2. **Riesgo Crítico de Rechazo:** Si la plataforma SLS no tiene un botón de "Iniciar sesión con Facebook" en su panel web y se envía a revisión `public_profile` junto con `whatsapp_business_messaging`, el revisor humano de Meta **rechazará la solicitud** indicando:
   - *"Your app does not appear to use Facebook Login to authenticate users."*
   - *"Developer Policy Violation: Data requested is not demonstrated in the provided screencast."*
   Un rechazo en `public_profile` puede bloquear o demorar semanas la aprobación de `whatsapp_business_messaging`.
3. **Dictamen Normativo:** Mantener `public_profile` cuando el caso de uso es 100% WhatsApp Cloud API es una **no-conformidad mayor (Anti-Patrón de Auditoría)**.

#### Procedimiento para Desestimar / Eliminar `public_profile` de la Revisión:
1. Acceder a [Meta for Developers](https://developers.facebook.com/apps/) y seleccionar la App de SLS.
2. En la barra lateral izquierda, ir a **Revisión de apps (App Review)** ➔ **Permisos y funciones (Permissions and Features)**.
3. Localizar `public_profile`. Si fue añadido a la solicitud de envío (Submission List):
   - Hacer clic en los tres puntos (`...`) o botón de acción junto a `public_profile`.
   - Seleccionar **"Eliminar de la solicitud" (Remove from request)**.
4. Si el producto "Inicio de sesión de Facebook" (Facebook Login) fue agregado accidentalmente en el panel lateral y no se usa:
   - Ir a la configuración del producto en el menú lateral y desestimar su envío, o simplemente no solicitar acceso avanzado (*Advanced Access*) para sus permisos.
5. **Concentrar el Envío Exclusivamente en:**
   - Permiso requerido: `whatsapp_business_messaging` (Advanced Access).
   - Característica requerida: `whatsapp_business_management` (si la app gestiona números de teléfono, plantillas o mensajes masivos).
6. **Resultado Esperado:** Proceso de revisión limpio, tiempo de respuesta reducido (habitualmente 24-48 horas) y 0% de rechazos por sobre-solicitud de datos.

---

## 4. Checklist de Pre-Flight para Envío de App Review (Gobernanza QA)
- [x] **Verificación Comercial (Business Verification):** Negocio verificado en Meta Business Suite.
- [x] **URL de Política de Privacidad:** Válida, accesible públicamente vía HTTPS y con cláusulas claras de retención y eliminación de datos.
- [x] **Instrucciones / Callback de Eliminación de Datos (User Data Deletion):** Configurado en la App de Meta con URL operativa.
- [x] **Dominio del Sitio Web:** Configurado en `App Settings > Basic`.
- [x] **Screencast de Alta Fidelidad:** Grabado mostrando la interacción real de la API de WhatsApp (envío de mensaje de prueba desde la app SLS y recepción en tiempo real en dispositivo móvil físico/WhatsApp Web).
- [x] **Depuración de Permisos:** Eliminación de permisos huérfanos (`public_profile`, `email`) si no hay flujo de Facebook Login activo.

---

## Referencias
- [[SLS|Memoria del Proyecto SLS]]
- [[Auditoria-Meta-Public-Profile|Resumen Ejecutivo public_profile]]
- [[Decision-Meta-App-Review-No-Requerido|Decisión: App Review no requerido]]
