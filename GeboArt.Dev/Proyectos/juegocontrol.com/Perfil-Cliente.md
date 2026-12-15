---
tipo: perfil-cliente
proyecto: "juegocontrol.com"
cliente: "juegocontrol.com"
marca: "JuegoControl"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-12-14"
plan_recomendado: "Hibrido-360"
plataformas_acordadas:
  - "Web App / PWA (juegocontrol.com)"
  - "Notificaciones Push en Navegador"
  - "Correo Electrónico Transaccional y Digest Semanal"
  - "Redirección B2B Autorizada (Bancas Licenciadas RD / EE.UU.)"
madurez_comercial:
  propuesta_valor: "Verde"
  canales_performance: "Rojo"
  embudos_conversion: "Amarillo"
  crm_retencion: "Amarillo"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Verde"
  calidad_seguridad: "Amarillo"
  rendimiento_escalabilidad: "Amarillo"
tags: ["juegocontrol-com", "revelacion", "perfil", "multi-juego", "quiet-luxury-fintech", "trinomio-estrategico"]
---

# Diagnóstico de Revelación: juegocontrol.com

> **Documento:** Perfil de Cliente, Auditoría 8 Ejes (Etapa R) y Plan Rector Estratégico  
> **Custodios:** `strategy-consultant` & `account-lead` — Tête Creative Agency  
> **Proyecto:** `juegocontrol.com` (JuegoControl — Smart Lotto Analytics & Multi-Game Platform)  
> **Fecha de Consolidación:** 2026-12-14  
> **Referencias en Memoria:** [[juegocontrol.com]], [[Historial-Decisiones]], [[Revelacion/Auditoria-Tecnica]], [[Pendientes]], [[Aprendizajes/Hipotesis-Validadas]]

---

## 1. Resumen Ejecutivo, Pre-Flight y Línea Base Empírica

`[Seguro]` **Diagnóstico Estratégico:** `juegocontrol.com` (JuegoControl) posee una propuesta de valor altamente diferenciada como plataforma cuantitativa y de finanzas personales multi-lotería (+15 juegos con **Power Lotto Loteka 6+2** como Flagship MVP), respaldada por una UI *Quiet Luxury Fintech* (`Obsidian Dark Luxe`) y un modelo SaaS de alto margen bruto (~92% sobre $3.99 USD/mes). Sin embargo, el cuello de botella actual es **doble**: (1) en el plano comercial, la cuenta opera en fase pre-campaña ($0.00 USD de pauta) sin telemetría de atribución ni históricos de CAC/CVR, y (2) en el plano de producto y confianza, el ecosistema requiere articular formalmente el **Trinomio Estratégico** solicitado por el dueño (**Sitio Web Seguro y de Confianza**, **Interfaz para el Usuario Cliente** y **Panel Administrativo**) sobre una arquitectura multi-juego desacoplada.

### 1.1 Pre-Flight Check en Memoria Institucional
- `[Seguro]` **Consulta a `Aprendizajes/Hipotesis-Validadas.md`:** Se integra `HV-FE-001` (*Google Chrome Modern Web Guidance*). Para el portal público y el Centro de Confianza (`LandingPortalView`, modales y draw drawers), se exige el uso de primitivas web nativas *Baseline* (`<dialog>`, Popover API, CSS nativo) evitando bloat de JavaScript que degrade el objetivo `<16 ms` de interacción o el LCP `<2.5 s`. No existen hipótesis comerciales fallidas previas registradas para el nicho en la bóveda.
- `[Seguro]` **Restricciones de Gobernanza Vinculantes:**
  - `DEC-20261104-01`: Identidad única, definitiva e inmutable bajo **`juegocontrol.com`** (JuegoControl).
  - `DEC-20261104-02`: Estructura de monetización Freemium ($0/mes) vs Analista Pro ($3.99 USD/mes "All-Access" multi-juego) + afiliación B2B autorizada.
  - `DEC-20261104-03`: Exención ante el Ministerio de Hacienda (cero captación/intermediación de apuestas, cero promesas de ganancia) y cumplimiento de la **Ley No. 172-13** de Protección de Datos Personales (RD).
  - `DEC-20261104-04`: Estrategia multi-juego (+15 loterías nacionales y diáspora EE.UU.) con Power Lotto como Flagship MVP.
  - `DEC-20261104-05`: Erradicación absoluta de tecnicismos criptográficos y siglas algorítmicas en toda la UI pública y de usuario final.

### 1.2 Calibración Epistémica de la Cuenta
1. `[Seguro]` La plataforma no vende billetes ni intermedia dinero de apuestas; opera como software de análisis matemático, cobertura combinatoria (*Greedy Set Cover* con ahorro >97%) y control presupuestario personal (`DEC-20261104-03`).
2. `[Seguro]` El catálogo objetivo abarca más de 15 loterías en 3 fases: Power Lotto (Flagship MVP), ecosistema dominicano (Leidsa, Lotería Nacional, Loteka, Lotería Real, La Primera, La Suerte) y diáspora/EE.UU. (NY, Florida, Powerball, Mega Millions) (`DEC-20261104-04`).
3. `[Probable]` La transición hacia lenguaje humano *Quiet Luxury Fintech* en el Centro de Confianza y el Centro de Cuenta del Usuario (`DEC-20261104-05`) reducirá la fricción cognitiva en el registro (*Auth Gate*) y elevará la retención mensual del Plan Analista Pro al reforzar la percepción de bóveda privada institucional.
4. `[Especulando]` La incorporación de sorteos diarios dominicanos y de EE.UU. junto con liquidación automática y presupuesto unificado elevará la frecuencia de uso semanal (DAU/MAU) y justificará la conversión de usuarios Freemium al pase Pro multi-juego ($3.99 USD/mes), sujeto a validación empírica en la Etapa R (Resultados).

---

## 2. Auditoría Comercial (4 Ejes)

### 2.1 Propuesta de Valor, Posicionamiento y Buyer Persona (`Verde`)
- **Declaración Canónica de UVP:**
  > *"Transforma el azar desordenado en disciplina cuantitativa: centraliza más de 15 loterías en una sola terminal de optimización matemática y control financiero personal, sin promesas mágicas y con privacidad de grado bancario."*
- **Identidad y Personalidad de Marca:** Institucional, transparente, analítica (*Quiet Luxury Fintech*), empática y educativa. Tokens visuales: *Obsidian Dark Luxe* (`#0B0F17` / `#111827` / `#1E293B`), *Oro Champagne* (`#F59E0B`), *Esmeralda* (`#10B981`), *Índigo Zafiro* (`#6366F1`) y *Violeta Sabiduría* (`#8B5CF6`).
- **Buyer Persona Principal — "Rafael, el Jugador Recurrente Metódico":**
  - **Perfil:** 28 a 52 años, residente en República Dominicana o diáspora hispana en EE.UU. (NY/FL), jugador habitual de Loto/Power Lotto y sorteos diarios (Quinielas, Palé, NY/FL).
  - **Dolor Principal:** Gasta de forma dispersa en múltiples sorteos sin llevar control real de cuánto invierte ni cuánto recupera, y desconfía tanto de "vendedores de números mágicos" como de sitios poco serios que piden sus datos personales.
  - **Creencia Limitante / Objeción:** *"Las apps de lotería solo quieren venderme números milagrosos o quedarse con mis datos y tarjetas."*
  - **Solución Ganadora:** Mini-simulador gratuito sin registro inmediato, ruedas reducidas verificables, billetera de control presupuestario en `DOP`/`USD`/`EUR` y un Centro de Confianza transparente bajo Ley 172-13.

### 2.2 Canales de Performance y Atribución (`Rojo`)
- `[Seguro]` **Canales Acordados Activos:** Web App / PWA (`juegocontrol.com`), Notificaciones Push en navegador (<2s post-sorteo) y Correo electrónico transaccional/digest semanal.
- `[Seguro]` **Brecha Crítica:** Presupuesto de pauta actual en **$0.00 USD** (fase pre-campaña bajo Gobernanza Nivel 3) y ausencia total de instrumentación de analítica de producto/embudo (eventos de simulación -> registro -> upgrade Pro -> redirección B2B). No existe CAC histórico validado.

### 2.3 Embudos de Conversión y Monetización (`Amarillo`)
| Línea de Ingreso | Modalidad | Precio / Tarifa | Margen Bruto Estimado | Estado Actual |
|---|---|---|---|---|
| **Plan Básico Gratis** | Freemium | $0.00 / mes | N/A (Embudo) | Diseñado para Power Lotto (3 boletos/sem, estadísticas básicas, publicidad discreta). |
| **Plan Analista Pro** | Suscripción SaaS | **$3.99 USD / mes** ($39.90/año) | ~92% neto tras pasarela `[Probable]` | Modelo de datos implementado con modo Mock/PayPal v2; falta validación productiva y checkout end-to-end. |
| **Afiliación B2B** | CPA / RevShare | $1.50 - $3.00 USD `[Especulando]` | ~100% bruto | Pendiente de acuerdos formales con consorcios autorizados (`rel="noopener noreferrer"`). |

- **Diagnóstico del Embudo:** `[Seguro]` El recorrido *Simulador Gaussiano -> Auth Gate -> Freemium -> Paywall Ético* está bien conceptualizado para Power Lotto, pero carece aún del **Centro de Confianza verificable**, el **Centro de Cuenta/Seguridad self-service** y la vista de prueba con contexto multi-juego.

### 2.4 CRM, Retención y Gobernanza de Ciclo de Vida (`Amarillo`)
- `[Seguro]` Existen tablas y flujos conceptuales de `UserBudget` (alertas 80% Ámbar / 100% Coral, Pausa Consciente 7 días) y `UserNotificationPreference` (Push y digest semanal).
- `[Seguro]` Falta instrumentar cohortes de retención (churn mensual Freemium/Pro), automatizaciones de reactivación respetuosas (nunca coercitivas cuando el usuario está en Pausa Consciente) y herramientas administrativas de soporte para gestionar suscripciones y solicitudes de privacidad (Ley 172-13).

---

## 3. Pilares Estratégicos del Trinomio `juegocontrol.com`

Para consolidar la madurez comercial y técnica hacia las etapas **Estructura (E)** y **Sistema (S)**, toda la experiencia de producto y comunicación se organiza en **tres pilares inseparables**:

### Pilar 1: Sitio Web Seguro y de Confianza (*Trust Center & Posicionamiento Público*)
- **Objetivo Estratégico:** Convertir la transparencia legal y la protección de datos en el principal diferenciador competitivo frente a portales informales de lotería, disipando el miedo al fraude desde el primer scroll.
- **Arquitectura de Confianza (Lenguaje Humano *Quiet Luxury Fintech* — `DEC-20261104-05`):**
  - **Cifrado de Grado Bancario:** Comunicación clara de protección institucional de contraseñas y sesiones, **prohibiendo terminantemente** mencionar siglas técnicas (`PBKDF2`, `HMAC`, `SHA256`, `JWT`, `Zero-IDOR`, `HS256` o número de iteraciones) en la UI pública.
  - **Privacidad y Bóveda Personal:** Garantía visible de que boletos, números favoritos y presupuestos operan en un espacio privado al que solo accede el titular.
  - **Confidencialidad Absoluta (Ley No. 172-13):** Centro de Privacidad accesible en lenguaje claro que explica el cumplimiento de Habeas Data en República Dominicana: cero venta, cesión o comercialización de datos personales a terceros.
  - **Plataforma Analítica Independiente (`DEC-20261104-03`):** Señal permanente y verificable de exención ante el Ministerio de Hacienda: no captamos dinero de apuestas, no retenemos comisiones de premios y publicamos un *Disclaimer Matemático* honesto (optimizamos cobertura combinatoria y presupuesto, nunca prometemos premios garantizados).
  - **Señales Verificables de Operación:** Indicador de estado de sincronización con sorteos oficiales, políticas de cancelación de suscripción en 1 clic sin penalizaciones, y certificación de accesibilidad WCAG 2.1 AA (modos Claro/Oscuro y targets táctiles $\ge 44\text{px}$).

### Pilar 2: Interfaz para el Usuario Cliente (*Terminal Analítica, Control Financiero y Centro de Seguridad*)
- **Objetivo Estratégico:** Entregar una experiencia sobria, rápida (<16 ms en interacciones locales) y empática que convierta la consulta de resultados en un hábito diario multi-juego y proteja el bolsillo del usuario.
- **Componentes Nucleares:**
  1. **Analítica Clara y Contexto Multi-Juego:** Conmutador inmediato (`GameSwitcherBar` / `GameSelectorModal`) para alternar entre Power Lotto (Flagship MVP) y el catálogo progresivo de +15 loterías, adaptando dinámicamente la Campana de Gauss, los bolos calientes/fríos, el Backtesting Walk-Forward y las Ruedas Reducidas.
  2. **Control Financiero Personal ("Mis Jugadas"):** Billetera consolidada multimoneda (`DOP`, `USD`, `EUR`) con registro de boletos, liquidación automática de aciertos, balance neto (P&L) por juego y global, umbrales progresivos al 80% (Ámbar) y 100% (Coral), y activación voluntaria de **Pausa Consciente de 7 días** asistida por el Asesor Cognitivo.
  3. **Centro de Cuenta y Seguridad del Usuario:** Panel self-service en lenguaje humano (*Quiet Luxury*) donde el cliente gestiona su perfil, cambio de contraseña, cierre de sesiones activas, preferencias de alertas (Push y digest semanal), suscripción Pro (facturación, historial y cancelación en 1 clic) y ejercicio directo de derechos Ley 172-13 (exportación y eliminación definitiva de su cuenta y bóveda).

### Pilar 3: Panel Administrativo (*Gobernanza Operativa, Auditoría y RBAC*)
- **Objetivo Estratégico:** Proveer al equipo operador de `juegocontrol.com` visibilidad total, trazabilidad regulatoria y control seguro para escalar de 1 a +15 loterías sin degradar la integridad de datos ni la privacidad de los usuarios.
- **Capacidades Mandatorias:**
  1. **Gobernanza Operativa Multi-Juego:** Gestión centralizada del catálogo de loterías y consorcios (`Game` / `GameConfig`), activación controlada por fases (MVP -> RD -> Internacional), y monitoreo de salud de los conectores de ingesta oficial (estado de sincronización, latencia y alertas de fallo por consorcio).
  2. **Auditoría de Integridad y Cumplimiento:** Registro inmutable de acciones administrativas, validación de resultados de sorteos antes/después de publicación, control de calidad sobre textos públicos para impedir promesas de ganancia (`DEC-20261104-03`) o jerga criptográfica (`DEC-20261104-05`), y verificación de auditoría de transacciones.
  3. **Monitoreo de Suscripciones y Sorteos:** Tablero ejecutivo de salud SaaS (usuarios activos Freemium vs Analista Pro, MRR, renovaciones, fallos de pasarela PayPal/Stripe, churn) y estado en tiempo real de cada sorteo programado.
  4. **Control de Acceso por Roles (RBAC):** Segregación estricta de privilegios (ej. *SuperAdmin*, *Operador de Sorteos/Datos*, *Soporte y Cumplimiento*) con principio de mínimo privilegio, aislamiento estricto de bóvedas personales de usuario (ningún rol operativo visualiza contraseñas ni accede a boletos privados sin trazabilidad de soporte auditada).

---

## 4. Auditoría Técnica e Infraestructura (4 Ejes)

*(Síntesis alineada con [[Revelacion/Auditoria-Tecnica]])*

| Eje Técnico | Semáforo | Estado Empírico Auditado (`[Seguro]`) | Brechas hacia Etapas E / S |
|---|---|---|---|
| **1. Stack y Arquitectura** | **Amarillo** | Stack moderno (React 19 + TypeScript + Vite + Tailwind / FastAPI + SQLAlchemy 2.0 + NumPy). | DDL rígido acoplado a Power Lotto (`n1..n6 + p1..p2`); sin migraciones Alembic; falta modelo polimórfico multi-juego y módulos de Panel Administrativo. |
| **2. UX y Usabilidad** | **Verde** | *Obsidian Dark Luxe*, WCAG 2.1 AA, temas Claro/Oscuro, simulación cliente `<16 ms`, ECharts. | Integrar vistas del Trust Center, Centro de Cuenta/Seguridad de usuario, conmutador multi-juego y consola Admin. |
| **3. Calidad y Seguridad** | **Amarillo** | Autenticación robusta con aislamiento por usuario (`Zero-IDOR` interno) y suites de test en backend/frontend. | Eliminar fallback por defecto de `jwt_secret_key` en `config.py`, parametrizar CORS para `juegocontrol.com`, implementar RBAC administrativo y auditar cero jerga criptográfica en UI pública (`DEC-20261104-05`). |
| **4. Rendimiento y Escalabilidad** | **Amarillo** | SQLite WAL permite lecturas rápidas en nodo único (~295 KB). | SQLite bloquea escrituras concurrentes; ingesta acoplada a 1 scraper Loteka; sin caché Redis para cálculos de +15 juegos. Migrar a PostgreSQL + Strategy Pattern + Redis. |

---

## 5. Diagnóstico Consolidado por Semáforo (Matriz 8 Ejes) y Cuellos de Botella

| Dimensión | Eje Evaluado | Semáforo | Cuello de Botella / Hallazgo Principal | Acción Rectora Prioritaria |
|---|---|---|---|---|
| **Comercial** | Propuesta de Valor | **Verde** | UVP sólida y diferenciada en RD/diáspora; roadmap de 15+ juegos y precio $3.99 USD/mes claro. | Mantener coherencia *Quiet Luxury Fintech* en todo el trinomio. |
| **Comercial** | Canales de Performance | **Rojo** | Pauta en $0.00 USD (pre-campaña); sin analítica de embudo/atribución ni CAC medido. | Definir KPIs de embudo orgánico y tracking respetuoso de privacidad antes de activar pauta. |
| **Comercial** | Embudos de Conversión | **Amarillo** | Falta Trust Center público, centro de cuenta self-service y checkout productivo verificado. | Diseñar en Etapa E el flujo completo Portal Confianza -> App -> Checkout Pro real. |
| **Comercial** | CRM y Retención | **Amarillo** | Base de presupuestos y notificaciones existente, sin flujos de ciclo de vida multi-juego ni consola soporte. | Estructurar retención multi-sorteo y gobernanza administrativa de suscripciones. |
| **Técnica** | Stack y Arquitectura | **Amarillo** | Esquema relacional y motor analítico hardcodeados a Power Lotto 6/38+2; sin Alembic ni RBAC Admin. | Definir ADR Híbrido (Etapa S): esquema polimórfico `Game`/`GameConfig` + RBAC. |
| **Técnica** | UX y Usabilidad | **Verde** | Estética *Obsidian Luxe* y rendimiento `<16 ms` validados en MVP. | Extender sistema de diseño al Trinomio (Trust Center, Perfil/Seguridad, Admin) con HTML Baseline (`HV-FE-001`). |
| **Técnica** | Calidad y Seguridad | **Amarillo** | Secreto JWT por defecto en `config.py` y CORS local; falta RBAC y auditoría de copy público. | Endurecer secretos/CORS en producción y validar `DEC-20261104-05` en QA. |
| **Técnica** | Rendimiento y Escalabilidad | **Amarillo** | Concurrencia limitada por SQLite en escritura y falta de caché para 15+ loterías. | Planificar migración a PostgreSQL, caché Redis por `game_slug` e ingesta Strategy Pattern. |

---

## 6. Marco Econométrico Base y Preguntas Abiertas para el Dueño

### 6.1 Unit Economics de Referencia (Sin Proyecciones Mágicas)
- `[Seguro]` **Precio Plan Analista Pro:** `$3.99 USD / mes` (o `$39.90 USD / año`, equivalente a `$3.33 USD / mes`).
- `[Probable]` **Contribución Marginal Estimada:** Con ~92% de margen neto tras comisiones estándar de pasarela (~8% estimado en micro-transacciones), cada suscriptor mensual aporta aproximadamente **`~$3.67 USD / mes`** de margen bruto antes de impuestos y costos fijos de infraestructura.
- `[Especulando]` **Umbral de Recuperación (Payback) para Futura Adquisición:** Para sostener un payback de adquisición $\le 3$ meses cuando se active pauta pagada, el **CAC máximo admisible** no debe superar **`~$11.00 USD`** por suscriptor Pro pago (sujeto a validación real de tasas de pasarela y retención en Etapa R — Resultados).

### 6.2 Preguntas Abiertas para el Cliente / Dueño (Bloqueantes antes de Pauta / Producción)
1. **Presupuesto de Adquisición y Canales Pagos:** Cuando se levante la compuerta Nivel 3 ($0.00 USD actual), ¿qué presupuesto mensual máximo y qué canales de pauta (ej. Meta Ads, Google Search) autorizará para validar el CAC real?
2. **Pasarela de Pago Definitiva:** Para el cobro de `$3.99 USD/mes` en RD y diáspora EE.UU., ¿se priorizará PayPal, Stripe o un procesador local dominicano (ej. Azul / CardNet), y cuáles son sus comisiones fijas + porcentuales exactas para micro-pagos?
3. **Priorización de Consorcios en Fase 2 (Multi-Juego):** De las 15+ loterías del roadmap, ¿cuáles son los 3 primeros juegos tras Power Lotto a integrar en producción y cuáles fuentes oficiales de resultados cuentan con autorización/estabilidad operativa?
4. **Roles del Panel Administrativo:** ¿Qué personas o perfiles reales ocuparán los roles del Panel Administrativo (SuperAdmin, Auditor de Sorteos, Soporte/Cumplimiento Ley 172-13)?
5. **Afiliación B2B:** ¿Existen conversaciones iniciadas con algún consorcio de bancas autorizado para validar la tarifa CPA real ($1.50 - $3.00 USD estimados)?

---

## 7. Recomendación Formal de Plan y Handoffs de Siguiente Etapa

- **Plan Recomendado:** **`Hibrido-360`** (articulación conjunta de ingeniería de software multi-juego/RBAC y arquitectura de conversión/confianza *Quiet Luxury Fintech*, manteniendo presupuesto de pauta en `$0.00 USD` hasta completar la Etapa I y certificar el Trinomio).
- **Handoffs Directos:**
  1. **A Etapa E (`ux-designer` & `copywriter`):** Actualizar `Estructura/Narrativa-y-UX.md` incorporando los flujos y wireframes del **Trust Center** (con validación estricta `DEC-20261104-05`), el **Centro de Cuenta y Seguridad del Usuario** (gestión de perfil, sesiones, suscripción 1-clic y derechos Ley 172-13) y el **Panel Administrativo RBAC**.
  2. **A Etapa S (`architect`):** Especificar en `Sistema/ADR-Hibrido.md` la arquitectura polimórfica multi-juego (PostgreSQL + Alembic + Redis + Strategy Pattern), el esquema RBAC administrativo, la auditoría de integridad de sorteos/suscripciones y la externalización de secretos/CORS productivos.
  3. **A `data-analyst`:** Definir el diccionario de eventos de producto (sin exposición de PII bajo Ley 172-13) para medir la conversión del Trinomio (`Simulación -> Registro -> Pro -> Retención`) y erradicar el semáforo **Rojo** de `canales_performance`.
  4. **A `qa-director`:** Auditar en todas las entregas el cumplimiento estricto de `DEC-20261104-01`, `DEC-20261104-03` y `DEC-20261104-05`.

---

[[juegocontrol.com|Volver al MOC de la Cuenta]] · [[Historial-Decisiones|Historial de Decisiones]] · [[Revelacion/Auditoria-Tecnica|Auditoría Técnica]] · [[Pendientes|Backlog y Pendientes]]
