# CheckIn (checkin.com.do)

PWA de asistencia, turnos y pre-nómina para pymes dominicanas.

La documentación canónica está en la memoria colectiva: [Inicio](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/CheckIn.md), [README completo](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Documentacion/README.md) y [pendientes](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Pendientes.md).

Versión del proyecto: **0.2.5**, fuente canónica `package.json`. La migración documental del 2026-11-07 no cambia la versión del software. Aplicar SemVer según el contrato público y registrar cambios del proyecto en el README canónico.

## Estructura

Código: `src/`. Datos y migraciones: `prisma/`. Pruebas: junto al código y en `tests/`. Documentación, ADR, specs, UX, QA y diseño: bóveda, bajo `Documentacion/` con la jerarquía original.

## Estado

Documentación trasladada y verificada por SHA-256 el 2026-11-07. El diagnóstico actual y las limitaciones de validación se registran en la bóveda.
El rediseño integral estilo FlyonUI (ADR 016) provee un shell administrativo moderno de 260px con navegación categorizada en mayúsculas, topbar flotante con buscador ⌘K e indicador en vivo, 6 tarjetas squircle de KPIs con acentos pasteles, gráfico bicolor Recharts de asistencia vs tardanzas, medidor radial de puntualidad y tabla de marcajes en tiempo real con accesibilidad WCAG 2.1 AA.
La autenticación adopta una arquitectura split-screen estilo Payoneer a pantalla completa sin letterboxing ni barras de desplazamiento, con mockup interactivo en SVG/CSS, aros orbitales y badge de la Ley 16-92 en el panel de autoridad, junto a un formulario en píldora con degradado dinámico y registro autónomo de empresas (ADR 017). Se implementa mitigación de timing attacks en el backend mediante un hash constante para consultas sin usuario existente.
El marcaje con selfie implementa captura frontal comprimida a WebP en cliente con análisis reactivo de luminancia y consentimiento bloqueante conforme a la Ley 172-13. La supervisión en panel audita comparativas lado a lado con badges de score de similitud y banderas de vivacidad.
La terminal de quiosco físico en `/kiosk` habilita marcaje compartido por código y PIN con visor de cámara continuo y temporizador determinista de 3,000 ms para purga automática de memoria. La estación se ancla a la sucursal mediante sesión criptográfica HttpOnly de 90 días con desvinculación protegida.
La gestión de dispositivos y onboarding (ADR 013) implementa emparejamiento por QR con cuenta regresiva circular visible de 120 segundos y enrolamiento BYOD mobile-first con consentimiento Ley 172-13. El inventario en `/admin/dispositivos` permite supervisar y revocar quioscos o smartphones en tiempo real, mientras `/admin/empleados` facilita emitir invitaciones mágicas de enrolamiento.

### 📦 Nuevas Capacidades y Cambios (tutorial-interactivo-contextual-como-se-hace)
El subsistema de tours interactivos contextuales (`(?) ¿Cómo se hace?`) asiste paso a paso en pantallas administrativas clave (`/admin/turnos`, `/admin/colaboradores`, `/admin/sucursales`, `/admin/nomina`, `/admin/cortes`, `/admin/dispositivos`) mediante un modal con botón superior **X** accesible, sin botones textuales redundantes y con selección dual entre práctica simulada sin mutaciones y asistencia guiada en vivo (ADR 023). Integra resalte visual de DOM mediante SVG spotlight, banner informativo de práctica y persistencia en `localStorage` bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (recibo-de-pago-oficial-dominicano-2-copias)
Se implementa el diálogo accesible `PrintPayslipsDialog` para la emisión y descarga en lote de recibos de pago quincenales en modo 2 copias (Copia Empresa + Copia Colaborador conforme al Art. 222 del Código de Trabajo RD). La vista de nómina (`/admin/nomina/[id]`) incorpora selección de colaboradores, descarga individual directa y acceso destacado en el volante y drawer de pre-nómina bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (etapa-1-cimientos-colaborador-cedula-auditoria)
Se incorpora el validador algorítmico oficial de Cédula Dominicana (Módulo 10 JCE con vector de pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]` y filtro numérico en vivo) y se amplía la ficha del colaborador con correo electrónico opcional, fecha de nacimiento, sexo (`M`/`F`) y soporte integral de periodicidades salariales (`MONTHLY`, `BIWEEKLY`, `WEEKLY`, `HOURLY`). Además, se exige nota obligatoria de 5 a 500 caracteres al aprobar marcajes (individual o masivamente) y se expone directamente la columna `Nota / Justificación` en la vista y exportación CSV de la bitácora de auditoría.

### 📦 Nuevas Capacidades y Cambios (devfix-emparejar-dispositivo-cta)
Se restituye `allowedDevOrigins` dinámico en `next.config.ts` y la sincronización reactiva de tokens en `PairClient` sin `setState` sincrónico en efectos, garantizando la hidratación completa de los botones CTA tras escanear el QR desde dispositivos en red LAN. Se unifican los manejadores de teclado `Enter`, el payload BYOD y los tokens semánticos de alto contraste en temas claro y oscuro conforme a WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (devfix-tema-oscuro-dashboard)
Se corrige la tematización en el App Shell y Dashboard administrativo sustituyendo fondos duros fijos (`bg-white` y `bg-[#F8F7FA]`) por tokens semánticos adaptativos (`bg-bg`, `bg-surface`, `bg-surface-muted`, `shadow-card`), garantizando un lienzo `#101218` con tarjetas `#1a1d26` en tema oscuro y `#f8f7fa` con tarjetas blancas en tema claro. Las gráficas de Recharts y micro-contenedores pasteles adaptan automáticamente sus ejes, grillas y contrastes sin desincronización visual bajo WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (modernizacion-interfaz-grafica)
Se modernizan integralmente las interfaces administrativas y el quiosco físico bajo el sistema FlyonUI con Bento Grids modulares, paleta pastel y cobertura sistemática de los 5 estados de UI (ADR 019). Incorpora planificación semanal de turnos con detección visual preventiva de jornadas mayores a 44h semanales (Art. 147 CT dominicano) y desglose individual de nómina en SlideDrawer accesible.

### 📦 Nuevas Capacidades y Cambios (portal-colaborador-marcar-moderno)
El portal de autoservicio del colaborador en `/marcar` adopta una arquitectura dark-mode inmersiva con reloj digital en vivo, radar de geocerca en tiempo real por Haversine y botón contextual inteligente (ADR 018). Incorpora visualización de 6 burbujas de asistencia semanal (L a S) con cálculo de puntualidad y contador de horas acumuladas con barra de avance hacia la jornada legal de 44h (Código de Trabajo RD).

### 📦 Nuevas Capacidades y Cambios (devfix-auth-viewport-adaptive-scaling)
Se incorpora escalado adaptativo vertical y contención elástica en `PhoneMockup` y `AuthHeroPanel` (`max-h-[38vh]`, `shrink-0` y padding proporcional) para garantizar visibilidad total al 100% de zoom del badge legal y controles en pantallas de 768p a 1080p. Se añaden salvaguardas anti-recorte con `min-h-0` y scroll vertical de respaldo en el panel derecho para viewports ultrabajos.

### 📦 Nuevas Capacidades y Cambios (devfix-auth-fullwidth-layout)
Se optimizan las vistas de autenticación (`/login` y `/registro`) eliminando el encajonamiento tipo carta (*letterboxing*) y barras de scroll no deseadas mediante un layout full-width de borde a borde (`w-full min-w-full m-0 p-0`, `lg:h-dvh`, `overflow-hidden` en desktop y `overflow-x-hidden` en móvil).

### 📦 Nuevas Capacidades y Cambios (auth-split-screen-payoneer)
La autenticación adopta una arquitectura split-screen flotante inspirada en Payoneer con chasis de smartphone interactivo en SVG/CSS puro, aros orbitales y badge legal Ley 16-92 en el panel hero, junto a formularios ergonómicos en tarjeta derecha con medidor de fortaleza de contraseña, consentimiento Ley 172-13 y registro corporativo autónomo (ADR 017).

### 📦 Nuevas Capacidades y Cambios (rediseño-visual-flyonui)
El rediseño integral estilo FlyonUI (ADR 016) moderniza la experiencia de administración con un sidebar fijo de 260px organizado en grupos semánticos en mayúsculas, estados de selección en cápsula suave y topbar flotante con buscador global ⌘K, reloj de Santo Domingo e indicador reactivo en vivo. El dashboard operativo incorpora 6 tarjetas squircle de KPIs en paleta pastel, gráficos bicolores con Recharts, medidor radial de puntualidad y tabla interactiva de marcajes en vivo con tabla oculta para lectores de pantalla conforme a WCAG 2.1 AA.

### 📦 Nuevas Capacidades y Cambios (gestion-dispositivos-y-onboarding-qr)
El módulo de Gestión de Dispositivos y Onboarding QR (ADR 013) centraliza la administración y auditoría de terminales quiosco y teléfonos móviles BYOD con kill-switch de revocación inmediata en un clic. Permite el emparejamiento de estaciones mediante códigos QR dinámicos con cuenta regresiva circular de 120 segundos y habilita el autoservicio de enrolamiento para colaboradores vía invitaciones por correo electrónico (Magic Links con TTL de 48h) con configuración de PIN, firma digital bajo la Ley 172-13 y cifrado simétrico AES-256-GCM para la selfie de referencia base.

### 📦 Nuevas Capacidades y Cambios (modo-quiosco-dispositivo-empresa)
El Modo Quiosco Físico y Terminal de Sucursal (ADR 012) convierte cualquier tablet, laptop o smartphone corporativo con cámara frontal en un reloj checador colectivo para sucursales sin costos de hardware propietario. Permite a los colaboradores identificarse en menos de 3.5 segundos con su código y PIN protegido con máscara, capturando selfie frontal obligatoria con georreferencia fija a la sucursal (`distanceM = 0`), purga total de datos de memoria en pantalla a los 3,000 ms exactos y protección anti-fuerza bruta de 60 segundos tras 3 fallos de PIN.

### 📦 Nuevas Capacidades y Cambios (marcaje-con-selfie-y-validacion-facial)
El Marcaje con Selfie y Validación Facial Antisuplantación (ADR 011) erradica el buddy punching exigiendo captura fotográfica frontal comprimida en cliente (WebP $\le 300\text{ KB}$) con retroalimentación reactiva de luminancia y consentimiento previo mandatorio bajo la Ley 172-13. El motor antifraude clasifica automáticamente marcajes con score $\ge 80\%$ como aprobados y desvía coincidencias inferiores a revisión humana en `/admin/asistencia` con comparativa visual lado a lado y signed URLs efímeras de 15 minutos.

### 🔧 Referencia Técnica de Funciones y Hooks
| Identificador | Ubicación | Descripción |
|---|---|---|
| `useGuidedTour` | `src/lib/guided-tour/tour-store.tsx` | Hook consumidor del contexto de tutorial interactivo para controlar apertura, modo y avance de pasos. |
| `getTourForPathname` | `src/lib/guided-tour/tour-catalog.ts` | Resuelve la definición canónica del tutorial correspondiente a una ruta administrativa activa. |
| `GuidedTourModal` | `src/components/ui/guided-tour/guided-tour-modal.tsx` | Diálogo modal accesible con botón superior X y opciones de práctica o ejecución en vivo. |
| `GuidedTourTrigger` | `src/components/ui/guided-tour/guided-tour-trigger.tsx` | Botón contextual integrado en cabeceras para invocar la asistencia interactiva de la pantalla. |
| `GuidedTourSpotlight` | `src/components/ui/guided-tour/guided-tour-spotlight.tsx` | Resalte perimetral y tooltip flotante interactivo para guiar al usuario sobre el DOM real. |
| `GuidedTourPracticeBanner` | `src/components/ui/guided-tour/guided-tour-practice-banner.tsx` | Banner superior que previene mutaciones en base de datos y notifica el modo práctica activo. |
| `AdminGuidedTourWrapper` | `src/components/ui/guided-tour/admin-tour-wrapper.tsx` | Contenedor proveedor de contexto e inyección de modales de asistencia en el App Shell. |
| `formatMontoEnLetrasRD` | `src/lib/domain/payroll/number-to-words-do.ts` | Convierte deterministamente un importe numérico a letras en mayúsculas con centavos y desglose oficial en pesos dominicanos. |
| `computeSalaryParameters` | `src/lib/domain/payroll/payslip-data-engine.ts` | Calcula parámetros salariales dominicanos (Valor Día con divisor 23.83, VHN, horas extras 35% y feriado 100%) bajo Art. 34 Regl. 258-93. |
| `getPayslipData` | `src/lib/domain/payroll/payslip-data-engine.ts` | Consolida la grilla diaria de 15 días, haberes, retenciones TSS/ISR y aportes patronales informativos para un colaborador. |
| `getPayslipBatchData` | `src/lib/domain/payroll/payslip-data-engine.ts` | Extrae y consolida en lote los datos de comprobantes de pago de múltiples colaboradores para un período de nómina. |
| `generatePayslipPdf` | `src/lib/domain/payroll/payslip-pdf.ts` | Genera el documento PDF vectorial Letter de comprobante de pago quincenal en modo 1 o 2 copias con hash criptográfico SHA-256. |
| `PrintPayslipsDialog` | `src/app/admin/nomina/components/print-payslips-dialog.tsx` | Diálogo modal accesible para configurar e iniciar la descarga en lote o individual de recibos oficiales en PDF. |
| `calculateDailyCut` | `src/lib/domain/daily-cut/daily-cut-engine.ts` | Calcula métricas consolidadas, tardanzas, horas ordinarias y extras a partir de marcajes y turnos en fecha AST. |
| `generateBranchDailyCut` | `src/lib/domain/daily-cut/daily-cut-engine.ts` | Orquesta la extracción de datos, ejecución del motor, persistencia transaccional y despacho de notificación. |
| `generateDailyCutPdf` | `src/lib/domain/daily-cut/daily-cut-pdf.ts` | Genera el documento PDF formal vectorizado con membrete corporativo, Bento KPIs y hash SHA-256. |
| `maskCedula` | `src/lib/domain/daily-cut/daily-cut-pdf.ts` | Anonimiza la cédula dominicana al formato `***-****123-4` conforme a la Ley 172-13. |
| `sendDailyCutEmail` | `src/lib/domain/daily-cut/daily-cut-mailer.ts` | Despacha el correo transaccional con la plantilla HTML y el documento PDF adjunto. |
| `generateDailyCutAction` | `src/app/admin/cortes/actions.ts` | Server Action para solicitar la generación o recálculo manual del corte de una sucursal. |
| `resendDailyCutEmailAction` | `src/app/admin/cortes/actions.ts` | Server Action para reintentar el despacho del informe por correo recuperando o regenerando el PDF. |
| `updateBranchCutConfigAction` | `src/app/admin/cortes/actions.ts` | Server Action para actualizar la lista de correos destinatarios, horario y estado activo del corte diario. |
| `verifyCronSecret` | `src/app/api/cron/daily-cut/route.ts` | Valida la cabecera Bearer del cron mediante comparación en tiempo constante para mitigar timing attacks. |
| `validateDominicanCedula` | `src/lib/domain/cedula-rd.ts` | Valida una Cédula de Identidad y Electoral Dominicana de 11 dígitos según el algoritmo oficial Módulo 10 de la JCE. |
| `computeDominicanCedulaCheckDigit` | `src/lib/domain/cedula-rd.ts` | Calcula el dígito verificador esperado para los primeros 10 dígitos de una cédula aplicando los pesos `[1,2,1,2,1,2,1,2,1,2]`. |
| `formatDominicanCedula` | `src/lib/domain/cedula-rd.ts` | Formatea una cadena de 11 dígitos numéricos al patrón estándar dominicano `XXX-XXXXXXX-X`. |
| `soloNumeros` | `src/lib/domain/cedula-rd.ts` | Elimina cualquier carácter no numérico de una cadena y la recorta al límite máximo de dígitos especificado. |
| `onlyDigitsKeyFilter` | `src/lib/domain/cedula-rd.ts` | Filtra eventos de teclado permitiendo únicamente dígitos numéricos, teclas de control y atajos del sistema. |
| `extractAuditNote` | `src/lib/domain/reports-engine.ts` | Extrae la nota, motivo o justificación registrada en los metadatos `before`/`after` de un evento de `AuditLog`. |
| `ApproveForm` | `src/app/admin/asistencia/reject-form.tsx` | Formulario modal accesible para aprobar un marcaje individual con nota obligatoria de 5 a 500 caracteres y chips rápidos. |
| `BentoCard` | `src/components/ui/bento-card.tsx` | Tarjeta modular Bento con contenedor squircle pastel, cifras tabular-nums, badges delta y barra de capacidad. |
| `SlideDrawer` | `src/components/ui/slide-drawer.tsx` | Panel lateral deslizable accesible con trampa de foco y bloqueo de scroll para desglose analítico sin perder contexto. |
| `CommandPalette` | `src/components/admin/command-palette.tsx` | Buscador y paleta de comandos reactiva accesible activable con atajo global ⌘K o Ctrl+K. |
| `DenseTable` | `src/components/ui/dense-table.tsx` | Contenedor de tabla de alta densidad con filas de 52px, avatares deterministas y tipografía tabular-nums. |
| `DenseAvatar` | `src/components/ui/dense-table.tsx` | Avatar determinista con iniciales sobre fondo pastel que garantiza contraste accesible en listas masivas. |
| `CollaboratorBreakdownDrawer` | `src/components/payroll/collaborator-breakdown-drawer.tsx` | Desglose individual de prenómina con horas ordinarias, extras (35%/100%), TSS (AFP 2.87%, SFS 3.04%) e ISR DGII. |
| `NotificationsDrawer` | `src/components/admin/notifications-drawer.tsx` | Panel lateral de alertas operativas en tiempo real para supervisión sin recarga del App Shell. |
| `EmptyState` | `src/components/ui/empty-state.tsx` | Componente estándar para vistas sin datos con icono temático, descripción clara y llamada a la acción. |
| `ErrorAlert` | `src/components/ui/error-alert.tsx` | Alerta accesible para el estado de error de interfaz con acción de reintento idempotente no destructiva. |
| `BentoCardSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto de carga con dimensiones fijas para tarjetas Bento que garantiza CLS ≤ 0.05. |
| `DenseTableSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto pre-renderizado de filas de 52px para prevenir parpadeos en tablas operativas. |
| `ShiftGridSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto estructural de 7 columnas diarias para el planificador semanal de turnos. |
| `PayrollBentoSkeleton` | `src/components/ui/skeleton-loaders.tsx` | Esqueleto de 5 columnas para el bloque financiero superior de pre-nómina. |
| `PhoneMockup` | `src/components/auth/phone-mockup.tsx` | Mockup interactivo en SVG/CSS de smartphone que simula la interfaz móvil activa de CheckIn con geocerca y asistencia semanal. |
| `AuthHeroPanel` | `src/components/auth/auth-hero-panel.tsx` | Panel institucional izquierdo con degradado atmosférico, aros orbitales SVG, mockup y badge de cumplimiento Ley 16-92. |
| `AuthHeader` | `src/components/auth/auth-header.tsx` | Cabecera del formulario de autenticación con logo responsivo y botón píldora alternador entre login y registro. |
| `AuthFooter` | `src/components/auth/auth-footer.tsx` | Pie de página con copyright institucional 2026, enlace de soporte y selector de huso horario oficial GMT-4. |
| `AuthShell` | `src/components/auth/auth-shell.tsx` | Contenedor principal split-screen responsivo full-width edge-to-edge de 12 columnas sin scroll horizontal ni vertical en desktop. |
| `LoginForm` | `src/components/auth/login-form.tsx` | Formulario dual accesible de inicio de sesión para administradores y colaboradores con tabs y toggle interactivo de contraseña. |
| `RegisterForm` | `src/components/auth/register-form.tsx` | Formulario de alta corporativa con medidor dinámico de robustez de contraseña y aceptación mandatoria de Ley 172-13. |
| `registerCompany` | `src/app/registro/actions.ts` | Server Action que provisiona atómicamente la empresa, sucursal principal, usuario administrador y sesión activa. |
| `generateCompanySlug` | `src/lib/auth/slug.ts` | Genera y normaliza un slug único y seguro a partir del nombre comercial de la empresa. |
| `Sidebar` | `src/app/admin/shell/sidebar.tsx` | Menú lateral administrativo de 260px con navegación agrupada en categorías mayúsculas, badges vivos y perfil de usuario. |
| `Topbar` | `src/app/admin/shell/topbar.tsx` | Barra superior flotante con buscador global ⌘K, indicador reactivo en vivo, fecha local y selector de usuario. |
| `NavItem` | `src/app/admin/shell/nav-item.tsx` | Enlace de navegación con estado activo en cápsula suave, badge de contador y soporte accesible aria-current. |
| `KpiCard` | `src/app/admin/dashboard/kpi-card.tsx` | Tarjeta squircle de métricas operativas con acento pastel, indicador de tendencia, progreso y micro-interacciones hover. |
| `AttendanceChart` | `src/app/admin/dashboard/attendance-chart.tsx` | Gráfico de barras bicolores con Recharts para asistencia e incidencias a 14 días con tabla oculta para lectores de pantalla. |
| `AdherenceGaugeCard` | `src/app/admin/dashboard/adherence-gauge-card.tsx` | Medidor semicircular radial de adherencia a turnos con porcentaje de puntualidad y desglose de horas regulares y extras. |
| `LiveTable` | `src/app/admin/dashboard/live-table.tsx` | Tabla interactiva de marcajes en vivo con avatares, chips de método y estado, y filtro rápido por categoría de evento. |
| `createEnrollmentToken` | `src/lib/devices/enrollment.ts` | Genera un token efímero de 32 bytes con hash SHA-256 y TTL estricto de 120 segundos para emparejamiento. |
| `consumeEnrollmentToken` | `src/lib/devices/enrollment.ts` | Canjea de forma atómica el token de emparejamiento registrando el dispositivo y previniendo reusos con código 410. |
| `revokeDevice` | `src/lib/devices/revocation.ts` | Kill-switch administrativo que revoca de inmediato el dispositivo físico expulsando sesiones activas. |
| `isDeviceActive` | `src/lib/devices/revocation.ts` | Consulta en tiempo real si un dispositivo mantiene su estado activo para autorizar operaciones de marcaje. |
| `createEmployeeInvitation` | `src/lib/devices/invitations.ts` | Emite un enlace mágico de uso único con TTL de 48 horas con token hash en SHA-256 para onboarding. |
| `validateEmployeeInvitation` | `src/lib/devices/invitations.ts` | Valida vigencia y no-reusabilidad de un enlace de invitación mágica antes de desplegar el wizard de onboarding. |
| `completeEmployeeInvitation` | `src/lib/devices/invitations.ts` | Registra PIN, consentimiento Ley 172-13, dispositivo BYOD y resguarda la selfie cifrada con AES-256-GCM. |
| `PairQrModal` | `src/app/admin/dispositivos/pair-qr-modal.tsx` | Modal con código QR SVG dinámico, anillo circular animado y cuenta regresiva de 120 segundos. |
| `DeviceTable` | `src/app/admin/dispositivos/device-table.tsx` | Tabla interactiva accesible de inventario de hardware con telemetría y diálogo de revocación inmediata. |
| `OnboardingWizardView` | `src/app/onboarding/[token]/page.tsx` | Wizard móvil en 4 pasos para PIN, términos de la Ley 172-13, primera selfie con óvalo guía y confirmación. |
| `PairView` | `src/app/pair/page.tsx` | Interfaz de selección de modalidad (Quiosco o BYOD) tras escanear el QR con redirección automática. |
| `PairClient` | `src/app/pair/pair-client.tsx` | Componente cliente con resolución reactiva de tokens, navegación LAN, alto contraste claro/oscuro y atajos de teclado Enter. |
| `getLocalDevOrigins` | `next.config.ts` | Resuelve dinámicamente interfaces IPv4 locales para autorizar peticiones LAN en desarrollo Next.js 16 y habilitar la hidratación de CTAs en `/pair`. |
| `signKioskSession` | `src/lib/auth/kiosk-session.ts` | Firma criptográficamente el token JWT de sesión de quiosco con rol KIOSK y 90 días de TTL. |
| `readKioskSession` | `src/lib/auth/kiosk-session.ts` | Valida y decodifica la cookie HttpOnly `checkin_kiosk_session` verificando integridad y expiración. |
| `kioskRateLimiter` | `src/lib/auth/kiosk-rate-limit.ts` | Limita intentos fallidos de PIN en memoria por ventana deslizante de 60s por sucursal y empleado. |
| `KioskTerminalView` | `src/app/kiosk/terminal-view.tsx` | Componente de estación de marcaje con visor continuo de cámara, pad numérico y temporizador de 3,000 ms. |
| `KioskActivationView` | `src/app/kiosk/activation-view.tsx` | Formulario accesible de anclaje inicial de terminal mediante slug empresarial y secreto de sucursal. |
| `KioskDeactivationModal` | `src/app/kiosk/deactivation-modal.tsx` | Diálogo modal accesible protegido por contraseña de sucursal para revocar y liberar la estación de trabajo. |
| `compareFaces` | `src/lib/domain/biometrics/service.ts` | Compara una selfie contra la referencia biométrica y calcula el puntaje de similitud y vivacidad. |
| `encryptBiometricTemplate` | `src/lib/domain/biometrics/crypto.ts` | Cifra la plantilla biométrica o fotografía de referencia con algoritmo AES-256-GCM. |
| `decryptBiometricTemplate` | `src/lib/domain/biometrics/crypto.ts` | Descifra de forma autenticada los datos biométricos en reposo con AES-256-GCM. |
| `calculatePixelLuminance` | `src/lib/domain/biometrics/luminance.ts` | Calcula la luminancia perceptual de un píxel RGB bajo la norma ITU-R BT.601. |
| `analyzeLuminance` | `src/lib/domain/biometrics/luminance.ts` | Analiza el mapa de bits del canvas y clasifica las condiciones de iluminación del entorno. |
| `uploadSelfiePrivate` | `src/lib/domain/storage/supabase-storage.ts` | Sube la imagen de la selfie a un bucket privado multi-tenant en Supabase Storage. |
| `createSignedSelfieUrl` | `src/lib/domain/storage/supabase-storage.ts` | Genera una URL firmada de lectura con expiración efímera de 15 minutos para auditoría. |
| `BiometricConsentDialog` | `src/app/marcar/biometric-consent-dialog.tsx` | Componente modal accesible que gestiona el consentimiento informado de datos biométricos conforme a Ley 172-13. |
| `CameraCaptureModal` | `src/app/marcar/camera-capture-modal.tsx` | Componente modal de cámara frontal con óvalo guía, feedback de luz y compresión WebP en cliente. |
| `BiometricAuditSection` | `src/app/admin/asistencia/punch-parts.tsx` | Renderiza la comparativa visual lado a lado y badge de similitud en el diálogo de detalle de marcaje. |
| `PortalShell` | `src/app/marcar/portal-shell.tsx` | Contenedor principal orquestador del portal de autoservicio móvil del colaborador. |
| `EmployeeHeader` | `src/app/marcar/employee-header.tsx` | Cabecera del portal con saludo personalizado, sucursal asignada y botón de cierre de sesión. |
| `LivePunchCard` | `src/app/marcar/live-punch-card.tsx` | Tarjeta dark-mode esmeralda con reloj digital en vivo, sensor Haversine y botón contextual dinámico. |
| `WeeklyAttendanceBubbles` | `src/app/marcar/weekly-attendance-bubbles.tsx` | Visualizador de 6 burbujas de asistencia semanal (L-S) con porcentaje de cumplimiento y puntualidad. |
| `AccumulatedHoursBadge` | `src/app/marcar/accumulated-hours-badge.tsx` | Indicador de horas semanales acumuladas con barra de avance hacia las 44h del Código de Trabajo RD. |
| `RecentPunchesAccordion` | `src/app/marcar/recent-punches-accordion.tsx` | Historial colapsable accesible de los últimos marcajes con estados y horas en Santo Domingo. |
| `GeoRadar` | `src/app/marcar/geo-radar.tsx` | Sensor reactivo en cliente que calcula la distancia Haversine a la sucursal asignada. |
| `buildWeeklyBubbles` | `src/app/marcar/attendance-metrics.ts` | Calcula el estado puntual, tardanza o ausencia de las 6 burbujas semanales y porcentaje de asistencia. |
| `calculateWeeklyWorkedMinutes` | `src/app/marcar/attendance-metrics.ts` | Totaliza los minutos trabajados en la semana a partir de los pares de marcajes y turnos en curso. |
| `haversineDistanceM` | `src/app/marcar/attendance-metrics.ts` | Calcula la distancia ortodrómica en metros entre las coordenadas del usuario y la sucursal. |

### 📦 Cambios 0.2.1: devfix quiosco ligado a dispositivo y nómina con bajas
- **Quiosco (H-5):** la sesión del quiosco ahora lleva `deviceId`; `punch`, `session` y `deactivate` verifican en cada petición que el Device exista, pertenezca a la empresa y sucursal y no esté revocado. Si no, responden 401 (`KIOSK_DEVICE_REVOKED` o `KIOSK_DEVICE_INVALID`), borran la cookie y la terminal vuelve a la pantalla de emparejamiento. `/api/kiosk/activate` ahora registra un Device. **Impacto operativo:** los quioscos con sesión anterior (sin `deviceId`) quedan desvinculados y deben re-emparejarse una vez.
- **Enumeración de códigos (H-6):** el rechazo por colaborador inactivo ocurre después de validar el PIN; con PIN incorrecto la respuesta es idéntica a credenciales inválidas.
- **Nómina (H-4):** el cálculo incluye colaboradores inactivos con marcajes aprobados dentro del periodo y los marca "Requiere ajuste manual (baja dentro del periodo)"; sin prorrateo nuevo.

### 📦 Cambios 0.2.5: devfix ajuste de feriados, DAILY con exceso semanal y redondeo a favor del colaborador
- **Se revierte I-5 (decisión del dueño 2026-11-12, dictamen de apoyo):** las horas de feriado vuelven a la tarifa plana del Art. 205 (2.00 diurno, 2.30 nocturno = 2.00 × 1.15): no cuentan para el tope semanal ni la escala de 68 h y su exceso sobre la jornada no acumula el 35 % del Art. 203. Las horas de feriado que exceden la jornada del día de inicio siguen cobrando base + recargo completo (H5-1; paridad DAILY, HOURLY y asalariados). Se mantiene I-4 (feriado remunerado proporcional). Se eliminan `holidayExtra`, `holidayExtraNight` y `extraNightHours`; vuelve `PeriodHours.holidayExcess`. Sin SURCHARGE_CALCULATION_MODE (ya no aplica). Ej. (VHN 100): lun feriado 08:00-20:00 pasa de 2 540 a 2 400 (DAILY y HOURLY); MONTHLY 23 830 (VHN 125) de 26 005 a 25 830; lun feriado 14:00 a mar 06:00 de 3 102 a 3 021.50; feriado lun 8 h + mar-sáb 40 h, DAILY 800, de 6 140 a 5 600.
- **I-7, DAILY con exceso semanal:** el jornal ya paga la base de las horas extra por tope semanal que caen dentro de la jornada diaria; ahora solo cobran el recargo (0.35 hasta la hora 68, 1.00 por encima) y no 1.35 o 2.00 completos. Las horas extra por exceso diario (más allá de la jornada) siguen cobrando 1.35 o 2.00. `PeriodHours.overtimeCovered`, `calculateOvertimePay(..., coveredHours)`, `EmployeePayrollInput.overtimeCoveredHours` y `fixedOvertimeAmounts` (`saveAdjustmentAction` conserva los importes extra ya calculados). Solo DAILY: los asalariados y HOURLY no cambian. Ej. (VHN 100, DAILY 800): lun-vie 8 h + sáb 8 h pasa de 5 340 a 4 940 (= HOURLY 4 940); lun-sáb 12 h, de 8 840 a 8 440 (= HOURLY 8 440); lun-vie 8 h + sáb 6 h, de 5 070 a 4 870 (HOURLY 4 670; la diferencia de 200 es el jornal íntegro del sábado, Art. 193). Lectura adoptada del dictamen ("2 h extra a VHN 100 = 270 sobre un jornal de 800"): 270 = 2 × 135 es el pago completo de horas que NO están en el jornal (exceso diario, p. ej. 10 h el lunes: 800 + 270 = 1 070, sin cambio); las horas que sí están en el jornal solo cobran el recargo (2 h cubiertas: 70, no 270).
- **Redondeo a favor del colaborador (I-NP-7, Arts. 192, 201 y 203 CT):** se elimina `roundTo` (al minuto más cercano; salida 17:02 con 5 min pasaba a 17:00). Ahora la entrada y el fin de descanso bajan y la salida y el inicio de descanso suben al múltiplo configurado (`roundDown`, `roundUp` en `hours.ts`), sin contar dos veces el tiempo de un tramo con el siguiente. Aplica a nómina, reportes y horas trabajadas de turnos (`workedMinutes`); la tolerancia de puntualidad sigue siendo solo informativa. Ej.: 08:07 a 17:02 con 15 min pasa de 9 h a 9.25 h (08:00 a 17:15); con 5 min, 17:02 sube a 17:05. Cambian los textos de Ajustes de asistencia y de turnos.
- **Operación:** sin migración y sin cambios de BD; Recalcular los periodos abiertos. Sigue sin descuentos ni multas por tardanza o falta.

### 📦 Cambios 0.2.4: devfix feriados I-4 e I-5 (hallazgos del CR 0.2.3 ronda 4, confirmados por el dueño)
- **I-4, feriado tocado solo por la cola del turno anterior (Art. 165 CT):** un feriado que solo recibe la cola de un turno iniciado el día anterior (dom 18:00 a lun 02:00, lunes feriado) ya no pierde su jornal remunerado. Regla: el feriado remunerado se paga proporcionalmente, `max(jornada - horas de cola, 0)` horas a valor hora (DAILY y HOURLY); las horas de la cola ya cobraron su base con el jornal del día de inicio, por lo que no hay doble base. Sin cola es el jornal completo; con cola de una jornada o más, cero; con turno iniciado en el feriado, ese día ya tiene su jornal y no suma resto; domingo y fuera de contrato, sin pago. Ej. DAILY 800: dom 18:00-lun 02:00 pasa de 1 105 a 1 705 (dom 16:00-24:00 con lunes feriado cobra 1 645). `holidayRestHours` (`period-hours.ts`) y `PeriodHours.holidayTailHours`; MONTHLY, BIWEEKLY y WEEKLY no cambian.
- **I-5 (REVERTIDO en la 0.2.5; ver arriba), horas de feriado en la jornada, el tope semanal y la escala de 68 h (Arts. 203-205 CT):** las horas de feriado ya cuentan como trabajadas para la jornada diaria, el tope semanal y la escala de 68 h. Las que resultan extra (exceden la jornada o el tope) pagan 1.35 (o 2.00 sobre 68 h) y además el recargo de feriado (1.00 diurno): 2.35 diurno, 2.7025 nocturno (2.35 x 1.15) y 3.00 / 3.45 sobre 68 h; el plus nocturno de la extra va en el recargo nocturno de las extra y el de feriado es 1.15. Sin doble conteo: `PeriodHours.total` suma las ordinarias, las extra y las horas de feriado ordinarias; `holidayExtra` y `holidayExtraNight` identifican las horas de feriado que ya están en overtime35/100. Reemplaza `holidayExcess` (H5-1). Ej.: lun feriado 14:00 a mar 06:00, DAILY 800 y HOURLY 100 pasan de 3 021.50 a 3 102; lun feriado 08:00-20:00, DAILY 800 pasa de 2 400 a 2 540.
- **Engine y reportes:** `calculateHolidayPay(..., { extraNightHours })`, `periodBaseBeforeHoliday` y `fixedHolidayBaseAmount` (la base de feriado de HOURLY y el resto remunerado se derivan de `regularAmount` en `saveAdjustmentAction`, sin migración). `buildHoursReport` usa la misma función de horas, así que las horas extra y los recargos coinciden con la nómina (las horas extra de feriado aparecen en las columnas de extra y de feriado; `totalHours` no las duplica).
- **Operación:** sin migración y sin cambios de BD; los periodos ya calculados no cambian hasta usar Recalcular. Sigue sin descuentos ni multas por tardanza o falta.

### 📦 Cambios 0.2.3: devfix valor hora por jornada y horas extra semanales
- **Horas extra por semana (H-14):** el corte de 44 y 68 h ya no se aplica a todo el periodo. Se cuenta por semana lunes a domingo (hora de Santo Domingo), en dos capas sin doble conteo: lo que pasa de la jornada diaria pactada es extra y las ordinarias que pasan del tope semanal pasan a extra; las extra van al 35 % hasta las 68 h trabajadas de la semana y al 100 % desde ahí. Los límites del periodo, la fecha del feriado y la semana usan hora local; el redondeo de marcajes es el mismo al crear y al recalcular. Un mes de 176 h en semanas de 44 h ya no genera extra.
- **Valor hora (H-13):** `salario / (factor × horas de la jornada)` con factores 23.83, 11.91 y 5.5 (Reglamento 258-93, Art. 34), sin redondeo intermedio. Quincena de RD$ 15 000: día 1 259.45 y hora 157.43.
- **Recargos:** nocturna +15 %, extra nocturna 1.5525 y 2.30 sobre 68 h, feriado 2.00 (nocturno 2.30). Las horas de feriado no entraban en el conteo ordinario/extra (la 0.2.4 las contó, I-5; la 0.2.5 lo revirtió). El descanso semanal no se paga automáticamente: la vista del periodo avisa a Gestión Humana de las horas trabajadas entre el sábado 12:00 y el domingo 24:00.
- **Jornada por colaborador:** nuevos campos `dailyNormalHours` (8 por defecto, máximo 10) y `weeklyOrdinaryCap` (44 por defecto, máximo 60) en el alta y la edición de colaboradores. Migración aditiva `20261112014256_employee_jornada_normal`; en la 3A (M1) pasan a `EmploymentContract`.
- **Modalidad de pago Diario (jornal):** nuevo valor `DAILY` en `SalaryType` (migración aditiva `20261112030000_salary_daily_item_jornada`). Salario diario = S y valor hora = S / horas de la jornada; la base del periodo es días laborados × S (un día laborado = día local en que empezó un turno, feriados incluidos; un turno que cruza la medianoche cuenta una vez). Las horas extra y los recargos usan ese valor hora. Disponible en el formulario de colaborador, el volante, el detalle del periodo y el CSV de costos de nómina (columna "Modalidad de Pago"). Criterio de días laborados pendiente de confirmar con el dueño.
- **Semana entre dos periodos (CR B-1):** un periodo que empieza en lunes ahora carga la semana completa del domingo anterior (marcajes y feriados), en nómina y en el reporte de horas; antes un turno nocturno del domingo perdía el contador semanal.
- **Pago por hora y feriado (CR I-1):** el colaborador por hora cobra siempre la base (1.00 × valor hora) por las horas de feriado, sin esperar aprobación; la novedad propuesta lleva solo el recargo.
- **Novedades sobre un item (CR I-2):** el item guarda `dailyNormalHours` y `workedDays` (columnas aditivas en `PayrollItem`) y `saveAdjustmentAction` reevalúa con la jornada con la que se calculó, no con la actual del colaborador.
- **Feriado no trabajado remunerado (CR B-2, Art. 165 CT):** el feriado dentro del periodo y del contrato vigente (ingreso y fin inclusive), que no sea domingo y no se haya trabajado, se paga como un jornal: DAILY suma `paidHolidayDays` a los días laborados (base = (workedDays + paidHolidayDays) × S) y HOURLY suma valor hora × jornada por cada uno; el sábado cuenta completo y el feriado trabajado no paga base doble. Nueva columna `PayrollItem.paidHolidayDays` (migración aditiva `20261112040000_payroll_item_paid_holiday_days`, aplicada solo a la BD local de desarrollo; falta staging).
- **Turno nocturno que cruza a o desde un feriado (decisión del dueño):** el feriado se cuenta por día calendario civil exacto (00:00 a 23:59, America/Santo_Domingo), por tramos de horas (Art. 205 CT). Solo las horas dentro del día feriado llevan el recargo de feriado (2.00 en total; nocturnas 2.30 = 2.00 × 1.15); las horas fuera del feriado son día ordinario (víspera dom 22:00 a lun 06:00 con lunes feriado: 2 h ordinarias nocturnas y 6 h de feriado nocturnas; lun feriado 22:00 a mar 06:00: 2 h de feriado y 6 h ordinarias). El límite diario de 8 h sigue imputándose a la fecha de inicio del turno, y las horas del tramo feriado consumen esa jornada (lo que pasa de 8 h en el turno sigue siendo extra). Un día feriado con horas trabajadas dentro de él cuenta como trabajado (`PeriodHours.hoursDates`) y no genera `paidHolidayDays`; sin horas dentro y sin ser domingo, sigue pagándose como jornal (Art. 165). DAILY: un jornal por la fecha de inicio del turno (el turno que cruza no paga dos jornales) más solo el recargo de las horas del feriado; HOURLY: horas a la base más recargo. Sin migración.
- **Horas de feriado fuera de la jornada (H5-1, Ronda 6; la 0.2.4 la reemplazó por I-5 y la 0.2.5 la restituye):** las horas de feriado que exceden la jornada diaria de la fecha de inicio del turno no son ordinarias ni extra; DAILY y asalariados las pagaban solo con el recargo y ahora cobran base + recargo (paridad con HOURLY, sin doble conteo). Ej.: lun feriado 14:00 a mar 06:00 (16 h): DAILY 800 pasa de 2 821.50 a 3 021.50 (HOURLY 100 sin cambio, 3 021.50). `PeriodHours.holidayExcess`; la base se suma a `regularAmount` (sin migración; `saveAdjustmentAction` la conserva derivándola de `regularAmount`).
- **Pendientes:** jornada corrida pactada (Arts. 157 y 162) y día de descanso por contrato (3A). Sigue sin descuentos ni multas por tardanza o falta.

#### 🔧 Referencia técnica 0.2.3 (funciones nuevas)
| Identificador | Ubicación | Descripción |
|---|---|---|
| `exactHourlyRate` | `src/lib/domain/payroll-engine.ts` | Valor hora exacto de la jornada pactada, sin redondeo intermedio. |
| `exactDailySalary` | `src/lib/domain/payroll-engine.ts` | Salario diario exacto según factor del tipo de salario. |
| `summarizePeriodHours` | `src/lib/domain/hours.ts` | Reparte horas en ordinarias, extra 35 %, extra 100 %, nocturnas y feriado por semana lunes-domingo. |
| `payrollWindow` | `src/lib/payroll/period-hours.ts` | Calcula la ventana local del periodo y el contexto de marcajes de su semana. |
| `employeePeriodHours` | `src/lib/payroll/period-hours.ts` | Ruta única de horas del periodo al crear y recalcular nómina. |
| `employeeJornada` | `src/lib/payroll/period-hours.ts` | Devuelve la jornada del colaborador (8/44 si falta el dato) y lanza error si es 0, negativa o no numérica. |
| `payrollHoursInput` | `src/lib/payroll/period-hours.ts` | Adapta las horas del periodo a la entrada de `evaluatePayrollItem`. |
| `getPeriodAlerts` | `src/lib/payroll/payroll-queries.ts` | Avisa de horas trabajadas entre sábado 12:00 y domingo 24:00. |
| `SALARY_TYPE_LABEL` | `src/lib/domain/payroll-engine.ts` | Etiquetas de la modalidad de pago (incluye Diario) para volante y reportes. |
| `jornadaField` | `src/lib/admin/validation.ts` | Valida la jornada (mayor que 0 tras redondear a 2 decimales, con máximo). |
| `holidayPayable` | `src/lib/domain/payroll-engine.ts` | Devuelve solo el recargo de feriado, porque la base ya se paga en el salario o en las horas. |
| `restWindowWork` | `src/lib/domain/hours.ts` | Cuenta las horas trabajadas en la franja supletoria de descanso para alertar a Gestión Humana. |
| `paidHolidayDays` | `src/lib/payroll/period-hours.ts` | Cuenta los feriados sin horas trabajadas dentro del día calendario, no domingo y dentro del contrato, que se pagan como jornal (Art. 165 CT). |
| `PeriodHours.hoursDates` | `src/lib/domain/hours.ts` | Días calendario con horas trabajadas dentro del periodo, por tramo (un turno que cruza la medianoche aporta sus dos días). |
| `holidayRestHours` | `src/lib/payroll/period-hours.ts` | Horas del jornal de un feriado tocado solo por la cola de un turno anterior: `max(jornada - cola, 0)` (I-4). |
| `PeriodHours.holidayTailHours` | `src/lib/domain/hours.ts` | Horas de feriado que vienen de un turno iniciado el día anterior, por fecha. |
| `PeriodHours.holidayExcess` | `src/lib/domain/hours.ts` | Horas de feriado que exceden la jornada del día de inicio y cobran base más recargo (H5-1). |
| `PeriodHours.overtimeCovered` | `src/lib/domain/hours.ts` | Horas extra por tope semanal que ya están dentro del jornal diario (I-7, DAILY). |
| `roundDown` | `src/lib/domain/hours.ts` | Baja la hora al múltiplo de redondeo anterior (entrada y fin de descanso, a favor del colaborador). |
| `roundUp` | `src/lib/domain/hours.ts` | Sube la hora al múltiplo de redondeo siguiente (salida e inicio de descanso, a favor del colaborador). |
| `periodBaseBeforeHoliday` | `src/lib/domain/payroll-engine.ts` | Base del periodo antes de la base de feriado; permite derivar `fixedHolidayBaseAmount` de un item guardado. |

### 📦 Cambios 0.2.2: devfix sin descuentos por tardanza y hallazgos del code review 0.2.1
- **Sin descuentos por tardanza (requisito legal, Arts. 42, 132, 192 y 201 del Código de Trabajo):** el sistema solo registra el tiempo trabajado y nunca calcula, propone ni aplica descuentos o multas por tardanza o falta. Se eliminan `calculateLateDeduction` y `calculateMinuteRate`, las propuestas `LATE_DEDUCTION` al crear el periodo y la suma de las aprobadas al recalcular. `lateDeduction` queda en 0 en todo cálculo nuevo; los minutos de tardanza son solo informativos. `lateDeduction` no se muestra nunca (volante, drawer, detalle, diálogo de novedades, exportaciones y reportes), el neto no lo resta al leer y las novedades `LATE_DEDUCTION` heredadas ni se listan ni se pueden editar (no existe BD de producción que conservar). El enum y la columna se retiran en M1 de la 3A (ADR 020). El recálculo ahora también recalcula a quien ya tenía item en el periodo aunque haya dejado de cumplir el filtro de bajas.
- **Quiosco (CR I-2, M-1):** desvincular revoca el Device de la sesión (REVOKED, `revokedAt`) antes de destruir la cookie; un código inexistente o sin PIN ejecuta `verifySecret` contra un hash ficticio para igualar el tiempo de respuesta.
- **Nómina (CR I-1):** "Requiere ajuste manual" ya no aparece en periodos CLOSED.

### 📦 Cambios 0.2.0: Etapa 2, tablas, modales y procesamiento por lote
- **Colaboradores** (antes Empleados, ruta `/admin/colaboradores`; `/admin/empleados` sirve la misma vista) y **Sucursales** inician en tabla con buscador y CTA "+ Agregar" en modal; Editar y Eliminar por fila. Eliminar protege la integridad: colaborador con historial (marcajes, turnos, solicitudes, nómina o ajustes) recibe baja lógica con limpieza de turnos futuros; sucursal con colaboradores, marcajes, dispositivos o supervisores se bloquea con mensaje accionable. Todo auditado y acotado por empresa.
- **Turnos** (`/admin/turnos`) abre en tabla de colaboradores (horario, sucursal, estado) con filtros, hover con CTAs y modal de edición rápida; selector Tabla/Calendario. Procesamiento por lote transaccional y todo o nada: asignar turno, día libre, horario contractual y cambio de sucursal, con validación de solapes, nómina cerrada y publicación inmediata de fechas pasadas para ADMIN/RRHH.
- Decisión de diseño: los contratos no se reabren; un contrato cerrado solo se reemplaza asignando una plantilla (contrato nuevo desde la semana visible). Quitar un contrato cierra su vigencia para conservar el historial de reportes.
- Calidad: lint sin errores, suite completa en verde, helper compartido de baja y revalidación fuera de la transacción.
- **Limitaciones conocidas:** el directorio de Turnos se limita a 500 colaboradores (sin paginación en servidor); el cambio de estado Activo/Inactivo en lote y el versionado de contratos (reabrir sin perder historial previo) están pendientes; sin control de concurrencia optimista en la edición rápida.

## Trabajo local

Consultar [instrucciones del proyecto](D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Documentacion/CLAUDE.md) para instalación, variables, comandos y arquitectura. Validar todo en local antes de subir a la nube. No ejecutar migraciones de base de datos, commits, push o despliegues sin la autorización correspondiente.
