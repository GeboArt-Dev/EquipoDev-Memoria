---
tags:
  - juegocontrol.com
  - ux
  - ui
  - seguridad
  - admin
  - cliente
  - quiet-luxury-fintech
proyecto: juegocontrol.com
fecha: 2026-12-14
estado: listo-para-arquitecto
spec_referencia: "[[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]]"
---

# UX - Plataforma Integral: Sitio Seguro, Interfaz Cliente y Panel Administrativo

> **Proyecto:** [[juegocontrol.com]] (`JuegoControl`)  
> **Documento Fuente:** [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]]  
> **Design System Base:** `design-system/lotto-analyzer/MASTER.md` y `design-system/lotto-analyzer/pages/commercial-portal.md`  
> **Decisiones Vinculantes:** `DEC-20261104-01` (Marca única `JuegoControl`), `DEC-20261104-02` (Plan Pro `$3.99 USD/mes`), `DEC-20261104-03` (Ley 172-13 y Exención Hacienda), `DEC-20261104-04` (Roadmap Multi-Juego 15+), `DEC-20261104-05` (Lenguaje humano *Quiet Luxury Fintech*).

---

## 1. Historias Cubiertas

Este diseño cubre la totalidad de las historias especificadas en [[Specs/Spec - Plataforma Integral Admin Seguridad Cliente]]:

- **Pilar 1 — Sitio Web Seguro y de Confianza:** `HU-SEG-01` (Trust Center y copy *Quiet Luxury Fintech*), `HU-SEG-02` (Unificación canónica `JuegoControl`), `HU-SEG-03` (UX de bloqueo temporal, rate limiting `429` y erradicación de acceso demo simulado), `HU-SEG-04` (Cierre visual de suscripción falsa en cliente y control de acceso).
- **Pilar 2 — Interfaz para el Usuario Cliente:** `HU-CLI-01` (App Shell limpio sin `SettingsDrawer` técnico y rutas URL reales), `HU-CLI-02` (Vista `Mi Cuenta`: perfil, contraseña, protección/actividad y derechos ARCO Ley 172-13), `HU-CLI-03` (Suscripción real `$0` vs `$3.99 USD/mes` e historial de pagos), `HU-CLI-04` (Contexto Multi-Juego visible con Power Lotto activo y roadmap 15+), `HU-CLI-05` (Finanzas personales por juego y Pausa Consciente), `HU-CLI-06` (Cierre remoto de otras sesiones activas).
- **Pilar 3 — Panel Administrativo (`role === 'admin'`):** `HU-ADM-01` (Segregación RBAC en UI y rutas `/admin`), `HU-ADM-02` (Gestión de usuarios y protección del último `admin`), `HU-ADM-03` (Operación de sorteos, monitor `SyncLog` y catálogo `LotteryMatrixConfig`), `HU-ADM-04` (Consola de suscripciones/transacciones y coherencia `$3.99 USD/mes`), `HU-ADM-05` (Bitácora inmutable `AdminAuditLog`), `HU-ADM-06` (Dashboard Ejecutivo con KPIs y Apache ECharts).

---

## 2. Recomendación y Justificación de Stack Visual

En cumplimiento de la evaluación técnica sobre el repositorio existente (`frontend/package.json`):

| Capa Visual | Stack Recomendado (Ya Presente / Nativo) | Justificación Técnica y de Caso de Uso |
|---|---|---|
| **Estilos y Layout** | **Tailwind CSS v3.4** + CSS Custom Properties (`:root` / `.dark`) | Ya configurado en `frontend/src/index.css` con soporte dual Claro (`#F8FAFC`/`#0F172A`) y Oscuro (`#0B0F17`/`#F8FAFC`). Permite construir el Bento Grid de alta densidad para `/admin`, App Shell cliente y portal mobile-first sin añadir peso de bundle. |
| **Componentes Modales y Diálogos** | **Patrones nativos `<dialog>` HTML5 + Primitivas Tailwind accesibles** | Evita instalar suites pesadas (Ant Design, Mantine, MUI) incompatibles con la estética *Quiet Luxury Fintech* y React 19; garantiza trap de foco, cierre con `Escape` y accesibilidad nativa en confirmaciones destructivas (eliminación de cuenta, suspensión de usuarios). |
| **Visualización de Datos** | **Apache ECharts (`echarts ^5.5.1` + `echarts-for-react ^3.0.2`)** | Ya instalado y probado en el proyecto (`AnalyticsView`, `BacktestingView`). Ideal para las gráficas de alta densidad del Panel Administrativo (tendencia de registros, donut de suscripciones y barras apiladas de salud de sincronización) con adaptabilidad automática de paleta Claro/Oscuro. |
| **Iconografía Vectorial** | **Lucide React (`lucide-react ^0.475.0`)** | Consistencia total en los 3 pilares: sellos de confianza (`ShieldCheck`, `Lock`, `Scale`, `KeyRound`), navegación cliente/admin y recuadros pastel semánticos en tarjetas KPI. |

> **Nota para el Arquitecto:** No se requieren nuevas dependencias UI externas. Toda la solución se apoya en el stack actual (`React 19 + Tailwind CSS + Apache ECharts + Lucide React`).

---

## 3. Flujos de Usuario y Arquitectura de Pantalla

### 3.1 Arquitectura Global de Navegación y Rutas URL (`HU-CLI-01`, `HU-ADM-01`)

- **Portal Público (Visitante no autenticado):** Enfoque **Mobile-First (< 640px)** escalado a desktop (`max-w-7xl`).
  - `/` (Landing + Simulador + Pilares + Precios `$0` / `$3.99 USD/mes` + Trust Center `#seguridad` + FAQ `#faq` + Footer Legal).
  - Modales: `AuthModalDrawer` (Login / Registro sin demo fallback) y `LegalTermsModal` (tabs en lenguaje humano).
- **Espacio Cliente (`role === 'user'` o `role === 'admin'` en Vista Cliente):**
  - Rutas sincronizadas en barra de direcciones (History API / Router): `/dashboard`, `/historial`, `/analitica`, `/generador`, `/mis-jugadas`, `/backtesting`, `/mi-cuenta`.
  - **Aislamiento de Controles Técnicos:** Si `role !== 'admin'`, el botón de engranaje (`SettingsDrawer` de nonce/URL Loteka) y el disparador manual de sync se omiten completamente del DOM. El cliente solo ve un indicador pasivo de estado de datos ("Datos al día • Último sorteo...").
  - **Conmutador de Rol:** Visible en el `Header` únicamente si `user.role === 'admin'` (`Vista Cliente` ↔ `Panel Admin`).
- **Panel Administrativo (`role === 'admin'` exclusivamente):**
  - **Layout Desktop:** **App Shell estructurado con Sidebar fija (`260px`) + Header superior (`64px`) + Área de contenido Bento (`grid-cols-12`)**.
  - Rutas: `/admin` (`Resumen`), `/admin/usuarios` (`Usuarios`), `/admin/sorteos` (`Sorteos & Juegos`), `/admin/suscripciones` (`Suscripciones`), `/admin/auditoria` (`Auditoría de Seguridad`).
  - **Guardia UI:** Si un `role !== 'admin'` accede manualmente a `/admin*`, renderiza vista limpia `AccessRestrictedView` ("Acceso restringido a administración" + CTA "Volver al Dashboard") sin realizar llamadas API privilegiadas.

### 3.2 Flujos Críticos y Caminos de Error

```mermaid
flowchart TD
    V["Visitante en juegocontrol.com"] --> TC["Consulta Trust Center (#seguridad) y Estado en Vivo"]
    TC -->|"Abre modal legal"| LTM["LegalTermsModal (Lenguaje Humano Ley 172-13 / Hacienda)"]
    V -->|"Click Iniciar Sesión / Crear Cuenta"| AUTH["AuthModalDrawer"]
    AUTH -->|"5 intentos fallidos"| LOCK["Aviso Bloqueo Temporal 15 min (sin revelar existencia de correo)"]
    AUTH -->|"Exceso tasa HTTP 429"| RL["Banner Rate Limit + Cuenta regresiva Retry-After"]
    AUTH -->|"Login Exitoso"| ROLE{"¿role === 'admin'?"}
    ROLE -->|"No (user)"| CLI["App Shell Cliente (/dashboard) + GameContextBar"]
    ROLE -->|"Sí (admin)"| SW["App Shell con Conmutador Vista Cliente <-> Panel Admin (/admin)"]
    CLI --> ACC["Mi Cuenta (/mi-cuenta): Perfil, Seguridad, Plan $3.99, ARCO Ley 172-13"]
    ACC -->|"Eliminar cuenta"| DEL["<dialog> Confirmación Explícita + Cancelación Pro"]
```

---

## 4. Pantallas, Wireframes y Componentes Modulares

### 4.1 Pilar 1 — Trust Center Público y Auth Gate (`TrustCenterSection`, `LegalTermsModal`, `AuthModalDrawer`)

#### A. Ajustes de Identidad y Lenguaje (`DEC-20261104-01` & `DEC-20261104-05`)
- Reemplazar toda mención de `Lotto Analyzer` / `LOTTOANALYZER PRO` por **`JuegoControl`** (`juegocontrol.com`) en:
  - `PublicCommercialNavbar`, `Header`, `SecurityAndFaqSection`, `LegalComplianceFooter`, `LegalTermsModal`, `index.html` `<title>`.
- En `LegalTermsModal` y `TrustCenterSection`, eliminar cualquier mención a algoritmos o siglas (`PBKDF2`, `HMAC`, `SHA256`, `Zero-IDOR`, `HS256`, `JWT`, `100,000 iteraciones`).

#### B. Wireframe: Centro de Confianza Verificable (`#seguridad`)
```
+-----------------------------------------------------------------------------------+
| [TRUST CENTER — SEGURIDAD INSTITUCIONAL Y TRANSPARENCIA]                          |
| H2: Tus finanzas y jugadas protegidas con seguridad de grado bancario             |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | ESTADO OPERATIVO EN VIVO:  (●) Servicio Operativo                             | |
| | Última actualización de sorteos: 14 Dic 2026, 20:15 AST | Cobertura: PowerLotto| |
| +-------------------------------------------------------------------------------+ |
|                                                                                   |
| +------------------+ +------------------+ +------------------+ +----------------+ |
| | 🔒 Cifrado de    | | 🔑 Privacidad y  | | 🛡️ Confidenciali-| | ⚖️ Plataforma   | |
| | Grado Bancario   | | Bóveda Personal  | | dad Ley 172-13   | | Independiente  | |
| | Contraseñas      | | Entorno privado  | | Tus datos jamás  | | Exenta ante    | |
| | blindadas; nadie | | aislado para tus | | se venden ni     | | Hacienda; sin  | |
| | puede leerlas.   | | boletos y gastos.| | ceden a terceros.| | intermediación.| |
| +------------------+ +------------------+ +------------------+ +----------------+ |
|                                                                                   |
| +-------------------------------------------------------------------------------+ |
| | ⚠️ Transparencia Matemática (+18): Software analítico; sin promesas de        | |
| | ganancia garantizada. [ Ver Marco Legal y Privacidad Ley 172-13 -> ]          | |
| +-------------------------------------------------------------------------------+ |
+-----------------------------------------------------------------------------------+
```

#### C. `AuthModalDrawer` (Sin Demo Fallback)
- Eliminación total de botones o pistas de usuario demo precargado (`fallbackDemoUser`).
- Feedback específico de seguridad sin filtración de cuentas:
  - Credenciales erróneas (1–4): *"Correo o contraseña incorrectos. Verifica tus datos e intenta de nuevo."*
  - Cuenta bloqueada (5 intentos en 15 min): Banner Ámbar con escudo: *"Por tu seguridad, este acceso está pausado temporalmente por 15 minutos tras múltiples intentos fallidos."*
  - HTTP `429`: Banner Ámbar con temporizador `Retry-After` (*"Demasiadas solicitudes. Podrás reintentar en 45s"*).

---

### 4.2 Pilar 2 — Interfaz Cliente: App Shell, Contexto Multi-Juego y `Mi Cuenta`

#### A. App Shell Cliente Limpio (`Header.tsx` + `Navigation.tsx`)
```
Desktop (>= 768px):
+-----------------------------------------------------------------------------------+
| [Logo JuegoControl] | [Juego: ● Power Lotto (6+2) ▾] | [☀/🌙] [Plan] [P&L] [JC▾]|
| (Si role === 'admin': [⇄ Panel Admin] + [⚙ Config])                             |
+-----------------------------------------------------------------------------------+
| [Dashboard] [Historial] [Analítica] [Generador] [Mis Jugadas] [Backtesting] [Mi Cuenta]
+-----------------------------------------------------------------------------------+

Mobile (< 768px):
+-----------------------------------------------------------------------------------+
| [Logo JuegoControl]   [● Power Lotto ▾]                   [☀/🌙] [Plan] [Avatar▾] |
+-----------------------------------------------------------------------------------+
| (Contenido vista activa — padding-bottom 80px para barra inferior)                |
+-----------------------------------------------------------------------------------+
| [Inicio] [Historial] [Analítica] [Generador] [Jugadas] [Más / Mi Cuenta]          |
+-----------------------------------------------------------------------------------+
```
- **Nota Mobile Navigation:** Al añadir `Mi Cuenta` (y mantener `Backtesting`), la barra inferior móvil mantiene máximo **5-6 ítems táctiles** (`>= 44x44px`). Recomendación: `[Inicio] [Analítica] [Generador] [Mis Jugadas] [Mi Cuenta]` en bottom bar, con `Historial` y `Backtesting` accesibles vía pestañas rápidas en Analítica/Dashboard y desde el menú contextual del Avatar (o mantener 6 ítems con labels cortos si se conserva `Historial`, y `Mi Cuenta` siempre visible en Avatar + Bottom Bar).

#### B. Selector y Banner de Contexto Multi-Juego (`GameContextSwitcher` + `GameCatalogDrawer`)
- **Indicador Permanente en Header/Sub-header:** Muestra píldora `● Power Lotto (6/38 + 1) • Activo` con horario del próximo sorteo.
- **Al pulsar la píldora:** Abre `GameCatalogModal` con:
  1. **Disponible Hoy:** `Power Lotto (Loteka 6/38 + 2)` — badge Esmeralda `Activo` + botón `Seleccionado`.
  2. **Fase 2 — Ecosistema República Dominicana** (Leidsa, Nacional, Loteka, Real, La Primera, La Suerte) — badge neutro `Próximamente`.
  3. **Fase 3 — Diáspora EE.UU.** (NY, Florida, Powerball, Mega Millions) — badge neutro `Próximamente`.
- **Comportamiento al seleccionar un juego `Próximamente`:** No rompe vistas ni dispara errores 404; muestra una tarjeta informativa elegante (*"Loto Leidsa (6/38) llegará en Fase 2. Reglas de matriz listas — vuelve a Power Lotto para analizar hoy"* con CTA `Volver a Power Lotto Activo`).

#### C. Nueva Vista `ClientAccountView` (`/mi-cuenta`)
Organizada en **4 bloques modulares (tabs internos en móvil, Bento 2x2 o Sidebar lateral de 4 secciones en desktop)**:

```
+-----------------------------------------------------------------------------------+
| MI CUENTA Y SEGURIDAD                                    [← Volver al Dashboard]  |
+-----------------------------------------------------------------------------------+
| [👤 Perfil]  [🛡️ Seguridad y Sesiones]  [👑 Plan y Pagos]  [⚖️ Privacidad Ley 172-13] |
+-----------------------------------------------------------------------------------+
|                                                                                   |
|  1. PERFIL Y PREFERENCIAS                 |  2. PROTECCIÓN Y ACTIVIDAD            |
|  Nombre visible: [ Juan Carlos Pérez    ] |  Estado Bóveda: ● Protección Activa   |
|  Correo: juan@ejemplo.com (Verificado)    |  Cifrado de Grado Bancario vigente.   |
|  Moneda predeterminada: [ DOP (RD$) ▾   ] |  Último acceso exitoso:               |
|  [ Guardar Cambios ]                      |  14 Dic 2026, 17:42 AST               |
|                                           |  [ Cerrar sesión en otros equipos ]   |
|-------------------------------------------+---------------------------------------|
|  3. CAMBIO SEGURO DE CONTRASEÑA           |  4. PLAN Y SUSCRIPCIÓN                |
|  Contraseña actual: [•••••••••••]         |  Plan Actual: [ PLAN BÁSICO $0/mes ]  |
|  Nueva contraseña:  [•••••••••••]         |  Cuota semanal: 2 / 3 análisis usados |
|  Fortaleza: [███████░░] Fuerte            |  [ Actualizar a Analista Pro $3.99 ]  |
|  Requisitos: ✓ 8+ car. ✓ Mayús/Min ✓ Núm |  Historial de Pagos: (Estado vacío /  |
|  [ Actualizar Contraseña ]                |  tabla fecha, monto, estado)          |
|-------------------------------------------+---------------------------------------|
|  5. BIENESTAR Y DERECHOS ARCO (LEY 172-13)                                        |
|  • Pausa Consciente (7 días): Estado Inactivo  [ Ir a Mis Jugadas / Activar ]     |
|  • Exportar mis datos (JSON): [ Descargar Copia Personal (Ley 172-13) ]           |
|  • Zona Sensible: [ Eliminar Cuenta Definitivamente ] -> abre <dialog>            |
+-----------------------------------------------------------------------------------+
```
- **Regla de copy en Seguridad (`ClientAccountView`):** Indicador de fortaleza con etiquetas humanas (`Muy débil`, `Mejorable`, `Segura`, `Excelente`) y aviso al cambiar contraseña: *"Por tu seguridad, al actualizar tu contraseña cerraremos las sesiones abiertas en otros dispositivos."*
- **Modal `<dialog>` de Eliminación Definitiva:** Exige escribir `"ELIMINAR"` o confirmar contraseña actual, muestra advertencia clara sobre cancelación de suscripción Analista Pro si está activa y pérdida irreversible de boletos/presupuestos.

---

### 4.3 Pilar 3 — Panel Administrativo (`AdminConsoleView` en `/admin/*`)

#### A. App Shell Administrativo (Bento Grid Desktop + Adaptación Móvil)
```
+-----------------------------------------------------------------------------------+
| [Logo JuegoControl ADMIN] | [⇄ Vista Cliente] | [☀/🌙] [● Sync OK] [Admin JC ▾] |
+--------------------+--------------------------------------------------------------+
| SIDEBAR (256px)    | ÁREA PRINCIPAL (/admin — Resumen Ejecutivo)                  |
|                    |                                                              |
| OPERACIÓN          | +------------+ +------------+ +------------+ +-------------+ |
| [■ Resumen]        | | 👥 Usuarios| | 👑 Pro/MRR | | 🎰 Sorteos | | 🛡️ Seguridad| |
| [  Usuarios]       | | 1,248      | | 184 / $734 | | 412 sync   | | 3 bloqueos  | |
| [  Sorteos & Juegos| | +12.4% ▲   | | +8.2% ▲    | | ● Al día   | | 0 críticos  | |
|                    | +------------+ +------------+ +------------+ +-------------+ |
| COMERCIAL Y LEGAL  |                                                              |
| [  Suscripciones]  | +--------------------------+ +-----------------------------+ |
| [  Auditoría]      | | ECHARTS: Crecimiento de  | | ECHARTS: Distribución       | |
|                    | | Usuarios & Activos (30d) | | Planes Gratis vs Pro ($3.99)| |
|                    | | (Area/Line Chart)        | | (Donut Chart)               | |
|                    | +--------------------------+ +-----------------------------+ |
|                    | +----------------------------------------------------------+ |
|                    | | ECHARTS: Salud de Sincronización Reciente (Éxito/Error)  | |
|                    | | (Stacked Bar Chart últimas 14 ejecuciones)               | |
|                    | +----------------------------------------------------------+ |
+--------------------+--------------------------------------------------------------+
```
*(En móvil `< 1024px`: la sidebar se transforma en barra horizontal deslizable con snap o selector de sección arriba del contenido para mantener el acceso táctil `>= 44px`).*

#### B. Sub-módulos Administrativos Detallados
1. **`AdminOverviewView` (`/admin`)**:
   - 4 KPI Cards ricos + 3 gráficos reales en Apache ECharts (ver Sección 5).
2. **`AdminUsersView` (`/admin/usuarios`)**:
   - Barra de herramientas: Input búsqueda (`correo` o `nombre`), selectores `Rol` (`Todos`, `user`, `admin`) y `Estado` (`Todos`, `Activo`, `Suspendido`, `Bloqueado`).
   - Tabla paginada (Desktop) / Tarjetas apiladas (Mobile): Usuario, Rol (chip), Plan (`Gratis` / `Pro $3.99`), Estado (chip semántico), Último acceso, Acciones (`Suspender/Reactivar`, `Desbloquear`, `Cambiar Rol`).
   - **Protección último `admin`:** Si es el propio usuario actual o el último admin activo, los controles `Cambiar a user` y `Suspender` muestran estado `disabled` con tooltip/nota inline *"No puedes suspender o degradar al último administrador activo"* (y respaldo ante respuesta HTTP `409`).
   - Toda mutación abre `<dialog>` de confirmación con resumen de impacto (*"¿Suspender acceso a maria@ejemplo.com? Esta acción quedará registrada en la bitácora de auditoría"*).
3. **`AdminDrawsSyncView` (`/admin/sorteos`)**:
   - Cabecera operativa: Estado actual conector Power Lotto, botón `Sincronizar Loteka Ahora` (deshabilitado durante ejecución con spinner), botón `Configurar Conector / Nonce` (abre `SettingsDrawer` solo aquí).
   - Tabla `SyncLog`: Fecha/Hora UTC, Fuente (`Loteka Power Lotto`), Estado (`Éxito` / `Error`), Sorteos procesados, Detalle resumido (sin tokens/secretos).
   - Pestaña/Bloque `Catálogo Multi-Juego (LotteryMatrixConfig)`: tabla/grid de los 15+ juegos con Power Lotto `Activo` y Fase 2 / Fase 3 `Próximamente`, mostrando matriz (`6/38+1`, `5/69+1`, etc.) y frecuencia.
4. **`AdminSubscriptionsView` (`/admin/suscripciones`)**:
   - Banner de coherencia comercial: Catálogo verificado (`Básico $0.00/mes` y `Analista Pro $3.99 USD/mes`).
   - Filtros por estado (`active`, `cancelled`, `past_due`, `trial`), tabla paginada de suscripciones y transacciones (Usuario, Plan, Monto `USD`, Estado, Proveedor, Próxima renovación / Fecha).
5. **`AdminAuditLogView` (`/admin/auditoria`)**:
   - Indicador superior de inmutabilidad: `🔒 Registro de Auditoría Inmutable (Solo Lectura — Ley No. 172-13)`. Cero botones de editar o borrar.
   - Filtros: Acción, Actor admin, Rango de fechas.
   - Tabla: Marca temporal UTC, Actor, Acción, Entidad (`user`, `sync`, `config`, `prizes`), Resumen (`anterior → nuevo`), IP origen.

---

## 5. Especificación de Componentes Ricos y Apache ECharts

### 5.1 Tarjetas de KPI Administrativas (`AdminKpiCard`)
- Contenedor: `rounded-2xl bg-surface border border-border-subtle p-5 shadow-card`.
- Iconografía en recuadro pastel semántico (`w-11 h-11 rounded-xl flex items-center justify-center`):
  - Usuarios: `bg-indigo-500/15 text-indigo-500 dark:text-indigo-400` (`Users`)
  - Suscripciones / MRR: `bg-amber-500/15 text-amber-600 dark:text-amber-400` (`Crown`)
  - Sorteos / Sync: `bg-emerald-500/15 text-emerald-600 dark:text-emerald-400` (`Activity`)
  - Alertas Seguridad: `bg-rose-500/15 text-rose-600 dark:text-rose-400` (`ShieldAlert`)
- Cifra principal en `tabular-nums text-2xl sm:text-3xl font-extrabold text-tx-primary`.
- Chip delta porcentual: positivo `bg-emerald/15 text-emerald` (`+12.4%`), negativo/alerta `bg-rose-500/15 text-rose-500`, neutro `bg-surface-elevated text-tx-secondary`.

### 5.2 Especificación de Gráficos Apache ECharts (`HU-ADM-06`)
Todos los gráficos usan `echarts-for-react` leyendo dinámicamente los colores del tema activo (Claro/Oscuro):

1. **Tendencia de Usuarios y Registros (`AdminUsersTrendChart` — Line/Area Dual):**
   - Eje X: Últimos 30 días (`DD MMM`). Eje Y: Conteo entero (`tabular-nums`).
   - Serie 1: `Registros nuevos` (`#F59E0B` con gradiente de área `rgba(245,158,11,0.20)` a `0.0`).
   - Serie 2: `Usuarios activos` (`#10B981`, línea suave).
   - Tooltip unificado (`trigger: 'axis'`) con fondo `--bg-surface-elevated` y borde `--border-default`.
2. **Distribución de Planes (`AdminPlansDonutChart` — Pie/Donut):**
   - Radios `['56%', '78%']` con total de cuentas en el centro.
   - Segmentos: `Básico Gratis ($0)` (`#64748B`), `Analista Pro ($3.99)` (`#F59E0B`).
3. **Salud de Sincronizaciones (`AdminSyncHealthChart` — Bar Chart Apilado):**
   - Eje X: Últimas 14 ejecuciones o días.
   - Barras redondeadas (`borderRadius: [4, 4, 0, 0]`): `Exitosas` (`#10B981`) vs `Con error` (`#EF4444`).

---

## 6. Estados de UI (5 Estados Obligatorios por Componente Crítico)

| Componente / Vista | 1. Carga (Skeletons) | 2. Vacío | 3. Error (con Reintento) | 4. Éxito | 5. Deshabilitado |
|---|---|---|---|---|---|
| **Trust Center (`#seguridad`)** | Skeleton pill en barra de estado en vivo + cards con texto estático resiliente. | Si no hay última fecha de sync, muestra `"Primera sincronización pendiente"`. | Banner discreto `"Estado en tiempo real no disponible"` + botón `Reintentar`. | Píldora esmeralda `"Servicio Operativo"` + 4 sellos visibles. | N/A (lectura pública). |
| **`AuthModalDrawer`** | Botón submit con spinner + label `"Verificando acceso..."`, inputs bloqueados. | Inputs limpios con placeholders claros. | Banner rojo/ámbar sin fuga de existencia de cuenta + `Retry-After` en `429`. | Cierre suave + redirección a `/dashboard` o `/admin`. | Botón submit deshabilitado (`opacity-50 cursor-not-allowed`) hasta completar campos o mientras dure lockout/`429`. |
| **`GameCatalogModal` & Contexto** | Skeleton de 4 tarjetas en modal catálogo. | `"No se encontraron juegos con ese filtro"` + botón `Limpiar filtro`. | `"No pudimos cargar el catálogo de juegos"` + botón `Reintentar` (fallback Power Lotto activo). | Badge Esmeralda `Activo` en Power Lotto; banner informativo limpio en juegos `Próximamente`. | Juegos Fase 2/3 muestran botón de análisis deshabilitado con etiqueta `Próximamente`. |
| **`ClientAccountView` (`/mi-cuenta`)** | Skeletons por bloque (2 líneas perfil, 3 pills actividad, tabla pagos 3 filas). | En historial de pagos: `"Aún no tienes pagos registrados"` + CTA `Conocer Analista Pro ($3.99/mes)`. | Card de error contextual por sección con botón `Reintentar carga`. | Toast/banner inline Esmeralda (`"Perfil actualizado"`, `"Contraseña actualizada y sesiones cerradas"`, `"Descarga iniciada"`). | Botón `Guardar` deshabilitado sin cambios sucios (`!isDirty`); confirmación de eliminación deshabilitada hasta escribir `"ELIMINAR"`. |
| **`AdminOverviewView` (`/admin`)** | 4 KPI skeletons pulsantes (`animate-pulse`) + 3 contenedores skeleton de altura fija (`h-72`) para ECharts. | En gráficos sin historia suficiente: overlay centrado `"Sin registros suficientes en este período"`. | Card de fallo en resumen ejecutivo + botón `Reintentar consulta`. | Renderizado completo de KPIs y animación fluida de ECharts. | Exportaciones o acciones rápidas deshabilitadas mientras dura recarga global. |
| **Tablas Admin (`Usuarios`, `SyncLog`, `Suscripciones`, `Auditoría`)** | 6 filas skeleton con ancho proporcional por columna (sin layout shift). | Ilustración lineal Lucide + mensaje específico (ej. `"Ningún usuario coincide con los filtros"`) + CTA `Restablecer filtros`. | Fila/panel de error con mensaje humano + botón `Reintentar`. | Tabla paginada con conteo total y badges de estado. | En `Usuarios`, acciones `Suspender` / `Cambiar rol` deshabilitadas sobre el último `admin` o sobre sí mismo. |

---

## 7. Design System Aplicado (Temas Claro y Oscuro)

Adherencia estricta a `design-system/lotto-analyzer/MASTER.md` y variables CSS de `frontend/src/index.css`:

- **Superficies y Texto:**
  - **Tema Claro (`:root`):** Canvas `#F8FAFC`, Surface `#FFFFFF`, Elevated `#F1F5F9`, Texto Primario `#0F172A`, Texto Secundario `#475569`, Borde sutil `#E2E8F0`.
  - **Tema Oscuro (`.dark`):** Canvas `#0B0F17`, Surface `#111827`, Elevated `#1E293B`, Texto Primario `#F8FAFC`, Texto Secundario `#94A3B8`, Borde sutil `rgba(255, 255, 255, 0.08)`.
- **Acentos Compartidos:** Oro Champagne `#F59E0B` (`#D97706` dark), Esmeralda `#10B981`, Zafiro Power `#6366F1`, Violeta Sabiduría `#8B5CF6`, Coral/Rojo Alerta `#F43F5E` / `#EF4444`.
- **Tipografía:** `Outfit` (títulos y encabezados), `Inter` con `tabular-nums` obligatorio en cifras financieras, KPIs, fechas y contadores; `JetBrains Mono` reservado únicamente para etiquetas de consola admin (`SyncLog` / `AdminAuditLog`) y nunca para jerga criptográfica en UI pública.
- **Radios y Sombras:** Cards `rounded-2xl` (`16px`), botones/inputs `rounded-xl` (`12px`) o `rounded-lg` (`8px`), sombras `--shadow-card` y `--shadow-modal`.

---

## 8. Checklist de Accesibilidad WCAG 2.1 AA

- [x] **Contraste Cromático:** Texto primario sobre canvas (`#0F172A` sobre `#F8FAFC` > 16:1; `#F8FAFC` sobre `#0B0F17` = 17.5:1); texto secundario >= 4.5:1 en ambos modos; botones dorados con texto oscuro `#0B0F17` (10.4:1). En tema claro, usar `text-amber-700` para textos/badges dorados sobre fondo blanco/claro para asegurar >= 4.5:1.
- [x] **Áreas Táctiles (`>= 44x44px`):** Todos los botones, tabs de navegación, pills de conmutación (`Vista Cliente` / `Panel Admin`), botones de acciones en tablas, inputs y controles de paginación tienen `min-h-[44px]` y `min-w-[44px]`.
- [x] **Foco Visible:** Anillo dorado global `:focus-visible` (`outline: 2px solid #F59E0B; outline-offset: 2px`) en enlaces, botones, tabs, inputs y controles de gráficos.
- [x] **Navegación por Teclado y Lectores de Pantalla:**
  - `tablist` / `tab` con `aria-selected` y flechas o `Tab` lógico en navegación y pestañas de `Mi Cuenta` / `Admin`.
  - Diálogos modales y confirmaciones usando `<dialog>` nativo o `role="dialog" aria-modal="true"` con atrapado de foco y cierre mediante `Escape`.
  - Gráficos Apache ECharts con `aria-label` descriptivo y resumen textual alternativo de las métricas principales.
- [x] **Reducción de Movimiento (`prefers-reduced-motion`):** Deshabilitar animaciones de pulso en indicador en vivo, transiciones de modales y animaciones de series en ECharts (`animation: !prefersReducedMotion`).

---

## 9. Adaptación Responsiva (Desktop, Tablet, Móvil)

- **Portal Público (`LandingPortalView` + `TrustCenterSection`):** Mobile-first 1 columna (`< 640px`), 2 columnas en tablet (`sm:grid-cols-2`), 4 columnas en desktop (`lg:grid-cols-4`).
- **App Shell Cliente:** Header compacto en móvil con ocultamiento de labels largos; Bottom Bar táctil fija (`pb-20 md:pb-8`); `ClientAccountView` pasa de tabs en scroll horizontal en móvil a grilla de 2 columnas en desktop.
- **Panel Admin (`/admin`):**
  - `>= 1024px` (`lg`): Sidebar fija `256px` + Bento Grid de 12 columnas (4 KPI cards de 3 cols + gráficos de 6/6 y 12 cols).
  - `768px - 1023px` (`md`): Barra superior de pestañas administrativas + KPIs 2x2 + gráficos apilados.
  - `< 768px` (`sm` / mobile): Tabs compactos con scroll horizontal (`snap-x`), KPIs 1-2 columnas y **tablas convertidas a tarjetas apiladas (`Card List`)** para evitar scroll horizontal forzado manteniendo todas las acciones `>= 44px`.

---

## 10. Decisiones Visuales para README

1. **Identidad Única y Lenguaje *Quiet Luxury Fintech*:** Se unifica toda la interfaz pública y privada bajo la marca `JuegoControl` (`juegocontrol.com`), sustituyendo tecnicismos criptográficos por lenguaje humano verificable y sellos legales bajo Ley No. 172-13.
2. **Segregación Estricta de Espacio Cliente y Consola Admin:** Los controles técnicos de operador (`SettingsDrawer`, sync manual) se aíslan exclusivamente al Panel Admin (`role === 'admin'`), ofreciendo al cliente un App Shell limpio con rutas URL reales, selector multi-juego y vista `Mi Cuenta`.
3. **Observabilidad Administrativa con Apache ECharts y Tema Dual:** El Panel Administrativo adopta un App Shell con Bento Grid de KPIs y tres gráficos interactivos en Apache ECharts integrados nativamente al sistema de tokens Claro/Oscuro y WCAG 2.1 AA.

---

## 11. Necesidades de Datos para el Arquitecto

*(Sin definir endpoints ni contratos; exclusivamente requerimientos de información por pantalla)*

1. **Portal Público (`TrustCenterSection`):** Estado operativo agregado del sistema (`Operativo` / `Degradado` / `Mantenimiento`), marca temporal del último sorteo sincronizado, catálogo resumido de planes vigentes (`$0.00` y `$3.99 USD/mes`).
2. **Auth Gate (`AuthModalDrawer`):** Señal de estado de bloqueo temporal / límite de tasa (`retry_after_seconds`) sin revelar existencia de correo; perfil mínimo con `role` (`user` | `admin`) tras autenticar.
3. **Espacio Cliente y Multi-Juego:** Lista de juegos configurados con bandera de estado (`active` vs `coming_soon`), matriz (`6+2`, etc.), horario y fase; estado de Pausa Consciente activa (fecha fin).
4. **Vista `Mi Cuenta` (`/mi-cuenta`):**
   - Perfil (`display_name`, `email`, `moneda preferida`, fecha último acceso exitoso).
   - Suscripción real (`plan_tier`, `precio`, `estado`, `próxima renovación`, cuotas semanales consumidas/límite) + historial de transacciones de pago.
   - Acciones: actualización de perfil, cambio de contraseña (con revocación de otras sesiones), cierre global de otras sesiones, exportación JSON de datos personales (Ley 172-13) y eliminación definitiva de cuenta.
5. **Panel Administrativo (`/admin/*`):**
   - Resumen Ejecutivo: conteos de usuarios totales/activos, suscriptores Pro, MRR estimado USD, total sorteos y estado último sync, conteo de alertas de seguridad, y series temporales para los 3 gráficos (usuarios 30d, distribución de planes, historial de salud de sync).
   - Usuarios: listado paginado y filtrable (correo, nombre, rol, plan, estado activo/suspendido/bloqueado, último acceso) + mutaciones con protección de último admin.
   - Sorteos & Juegos: historial `SyncLog` paginado, estado de conector, disparo manual controlado y lista `LotteryMatrixConfig`.
   - Suscripciones: listado paginado y filtrable de suscripciones y transacciones + planes activos del catálogo.
   - Auditoría: listado paginado e inmutable `AdminAuditLog` (actor, acción, entidad, resumen antes/después, IP, timestamp UTC).

---

## 12. Trazabilidad y Preguntas Abiertas

### Trazabilidad
- **Herramienta `ui-ux-pro-max` (`search.py`):** Se verificó la ruta `~/.gemini/config/plugins/**/ui-ux-pro-max/scripts/search.py` y `~/.agents/**/search.py` mediante búsqueda en el entorno local (`NOT_FOUND`). Las decisiones visuales se fundamentan directamente en el Design System maestro existente del proyecto (`design-system/lotto-analyzer/MASTER.md` y `pages/commercial-portal.md`), el código actual (`frontend/src/index.css`, `frontend/package.json`) y las decisiones vinculantes de [[Historial-Decisiones]].
- **Google Stitch MCP:** No hay herramientas MCP de Stitch conectadas en la sesión ni `Preferencias-Diseno.md` previo; se continúa sin bloqueo con el Design System maestro del proyecto.

### Preguntas Abiertas (para validación en Etapa S / Arquitectura)
1. **Navegación móvil con 7 rutas cliente:** ¿Se prefiere mantener 5 ítems principales en la barra inferior móvil (`Inicio`, `Analítica`, `Generador`, `Mis Jugadas`, `Mi Cuenta`) moviendo `Historial` y `Backtesting` a sub-tabs/accesos dentro de `Dashboard`/`Analítica`, o mantener 6 ítems en el bottom bar y `Mi Cuenta` en el Avatar del Header? *(Recomendación UX: 5 ítems en bottom bar + `Mi Cuenta` accesible tanto en Avatar como en bottom bar para garantizar `>= 44px` cómodos).*
2. **Cancelación Pro al eliminar cuenta (Ley 172-13):** Confirmar en Etapa S el copy exacto del diálogo de eliminación cuando el usuario tiene suscripción Pro activa (si se cancela automáticamente en PayPal antes de borrar/anonimizar).

---

Diseño UX listo para el arquitecto


## Decisiones por consenso
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-1|D-1: Estrategia de Persistencia y Migración de Base de Datos]] — Migración SQLite no destructiva (`PRAGMA table_info` + `ALTER TABLE ADD COLUMN`, cero `DROP TABLE`) ahora + roadmap PostgreSQL/Alembic en Fase 2.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-2|D-2: Estrategia de Sesión y Autenticación]] — JWT Bearer endurecido con `token_version` + lockout 5/15 min + cabeceras OWASP ahora; diferir cookie `HttpOnly`+CSRF al corte productivo HTTPS.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-4|D-4: Coherencia Comercial y Seguridad Cliente]] — Precios `$0` y `$3.99 USD/mes` (`$39.90/año`), erradicación de `DemoQuant2026`/`fallbackDemoUser`/fake Pro en `localStorage` y `getAuthHeaders()` obligatorio en `api.ts`.
- [[Acta de Consenso - plataforma-integral-admin-seguridad-cliente#D-5|D-5: Aprobación Etapa P ($0.00) y Compuertas Nivel 3]] — Etapa P aprobada por consenso a `$0.00 USD` para ejecución local; `git commit`/`push`, producción/secretos reales y pauta `> $0` retenidos bajo Nivel 3.
