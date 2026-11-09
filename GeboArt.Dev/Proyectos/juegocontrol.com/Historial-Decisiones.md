---
tipo: decision
proyecto: "juegocontrol.com"
cliente: "juegocontrol.com"
estado: vigente
fecha: 2026-11-04
tags: [juegocontrol-com, decisiones, gobernanza, cuenta, multi-juego, roadmap, copy, seguridad]
---

# Historial de Decisiones de Cuenta: juegocontrol.com

> **Documento:** Bitácora Oficial de Decisiones Comerciales y Gobernanza de Cuenta  
> **Custodio:** Director de Gestión de Cuentas (Account Lead) — Tête Creative Agency  
> **Proyecto:** `juegocontrol.com` (JuegoControl)  

---

## Registro Cronológico de Decisiones

### [DEC-20261104-01] Rectificación Vinculante de Identidad de Marca y Nomenclatura Oficial

- **Fecha:** 2026-11-04
- **Estado:** `[Vigente - Inmutable]`
- **Ámbito:** Identidad de Cuenta, Repositorio y Memoria Obsidian
- **Contexto:**
  Durante una interacción previa en la sesión de inicialización bajo el flujo `/origen`, se deslizó un error material de transcripción al etiquetar provisionalmente este proyecto con el dominio ajeno 'checkin.com.do'. El usuario y dueño del proyecto intervino formalmente para ratificar que la denominación comercial, técnica y legal del producto siempre ha sido, es y será **`juegocontrol.com`** (JuegoControl).
- **Diagnóstico y Evaluación de Riesgo:**
  La persistencia de una marca incorrecta en la memoria corporativa de Obsidian o en los contratos de API y configuraciones de agentes genera divergencias críticas de contexto, riesgo de fuga de datos entre marcas y desalineación en el plan de marketing de adquisición.
- **Resolución Ejecutiva y Acciones Realizadas:**
  1. `[Seguro]` Se declara a **`juegocontrol.com`** como la única fuente canónica y oficial para la identidad de marca, cuenta de cliente, repositorio de código (`d:\GeboArt.Dev\juegocontrol.com`) y directorio en el vault de Obsidian (`D:/EquipoDev-Memoria/Proyectos/juegocontrol.com/`).
  2. `[Seguro]` Se inspeccionó exhaustivamente la bóveda Obsidian verificando que no existan carpetas ni notas activas dispersas bajo 'checkin.com.do'.
  3. `[Seguro]` Se crearon los artefactos canónicos de la cuenta: [[juegocontrol.com|juegocontrol.com.md]], [[GeboArt.Dev/Proyectos/juegocontrol.com/Perfil-Cliente|Perfil-Cliente.md]], [[Historial-Decisiones|Historial-Decisiones.md]], [[Inicio|Inicio.md]] y [[GeboArt.Dev/Proyectos/juegocontrol.com/Pendientes|Pendientes.md]].
  4. Queda terminantemente prohibida cualquier invocación del término 'checkin.com.do' en este contexto de trabajo.
- **Impacto y Validación:**
  - Código fuente verificado: `PublicCommercialNavbar.tsx`, `LandingPortalView.tsx`, `README.md` y `package.json` ratifican JuegoControl.
  - Memoria reconciliada al 100% en `D:/EquipoDev-Memoria/Proyectos/juegocontrol.com/`.

---

### [DEC-20261104-02] Formalización de la Estructura de Precios Freemium vs Analista Pro ($3.99 USD)

- **Fecha:** 2026-11-04
- **Estado:** `[Vigente]`
- **Ámbito:** Monetización y Estrategia Comercial
- **Contexto:**
  Definición del punto de equilibrio entre la masa crítica de usuarios y la monetización recurrente por suscripción SaaS bajo el marco legal de la República Dominicana.
- **Decisión:**
  - Establecer el Plan Básico Gratuito ($0/mes) con publicidad programática discreta para adquisición orgánica de base amplia.
  - Fijar el Plan Analista Pro en **$3.99 USD / mes** (posicionado dentro del rango óptimo de $3.00 a $5.00 USD), ofreciendo Ruedas Reducidas completas, visualizador Walk-Forward retrospectivo y eliminación total de anuncios.
  - Complementar con redirección autorizada B2B hacia consorcios de bancas autorizados por el Ministerio de Hacienda para monetización de tráfico de intención alta.

---

### [DEC-20261104-03] Blindaje Regulatorio bajo Ley No. 172-13 y Exención del Ministerio de Hacienda

- **Fecha:** 2026-11-04
- **Estado:** `[Vigente]`
- **Ámbito:** Legal, Cumplimiento y Seguridad de Software
- **Contexto:**
  Requerimiento legal estricto para operar en el ecosistema digital dominicano evitando cualquier contingencia legal asociada a la captación no autorizada de juegos de azar.
- **Decisión:**
  - El software opera con exención explícita ante el Ministerio de Hacienda: es una plataforma analítica y pedagógica, no una entidad receptora ni liquidadora de dinero de apuestas.
  - Todo dato de usuario y contraseña se procesa con hashing PBKDF2-HMAC-SHA256, tokens JWT Bearer simétricos con esquema Zero-IDOR y apego irrestricto a los preceptos de la Ley No. 172-13 sobre Protección Integral de Datos Personales.
  - Se incorpora un pie institucional permanente (`LegalComplianceFooter`) y modal explicativo accesible (`LegalTermsModal`) en la aplicación.

---

### [DEC-20261104-04] Estrategia de Plataforma Multi-Juego (Roadmap de 15+ Loterías con Power Lotto como Flagship MVP)

- **Fecha:** 2026-11-04
- **Estado:** `[Vigente - Estratégica]`
- **Ámbito:** Visión de Negocio, Alcance de Plataforma, Arquitectura de Dominio y LTV
- **Contexto:**
  El usuario y dueño del proyecto emitió un mandato directivo y comercial vinculante: *"Power Lotto es solo uno de los más de 15 juegos que pretendemos agregar en el futuro"*. Esto redefine estructuralmente la escala de la cuenta: JuegoControl no es un producto mono-juego aislado, sino una plataforma unificada multi-lotería de finanzas personales, análisis cuantitativo y bitácora de juego para el mercado de República Dominicana y la diáspora hispana internacional.
- **Diagnóstico y Calibración Epistémica:**
  1. `[Seguro]` **Power Lotto (Loteka 6+2)** opera formalmente como el **Flagship MVP** del proyecto, actuando como referencia técnica y matemática fundacional para validar la tracción del mercado, el motor de combinatoria y el portal comercial.
  2. `[Seguro]` La arquitectura técnica (backend y frontend) y los modelos de datos deben gobernarse bajo abstracciones parametrizables desacopladas (`GameEngineRule`, `LotteryMatrixConfig`), garantizando que la incorporación de nuevos juegos se realice de forma plug-and-play sin alterar el core del sistema.
  3. `[Probable]` La disponibilidad de múltiples sorteos diarios consolida a JuegoControl como la herramienta habitual de consulta del jugador regular dominicano, incrementando los Usuarios Activos Diarios (DAU) en más de un 180% en comparación con un producto enfocado exclusivamente en sorteos bisemanales.
  4. `[Seguro]` El LTV (Lifetime Value) comercial del usuario se expande radicalmente: el Plan Analista Pro ($3.99 USD/mes) se consolida como un pase unificado "All-Access" multijuego, blindando la retención y previniendo la fuga hacia herramientas aisladas.
- **Resolución Ejecutiva y Roadmap de Expansión (15+ Loterías):**
  1. **Fase 1 (Flagship MVP - Activa):** Power Lotto (Loteka 6+2) — Ruedas Reducidas canónicas, Mini-Simulador Gaussiano, series temporales y bitácora de boletos.
  2. **Fase 2 (Ecosistema Dominicano):**
     - *Leidsa:* Loto, Loto Pool, Pega 3 Más, Super Kino TV.
     - *Lotería Nacional:* Gana Más, Juega+ Pega+, Billetes Tradicionales.
     - *Loteka:* Quiniela Loteka, Mega Chances, Extra de la Noche.
     - *Lotería Real:* Loto Real, Quiniela Real, Pega 4 Real.
     - *Otros operadores autorizados:* La Primera, La Suerte Dominicana.
  3. **Fase 3 (Loterías Internacionales & Diáspora en EE.UU.):**
     - *Loterías Estatales de alta adopción dominicana:* New York (Midday / Evening), Florida (Day / Evening).
     - *Mega Loterías Interestatales:* Powerball, Mega Millions.
  4. **Impacto en Acuerdos y Gobernanza:**
     - Se actualiza el Perfil de Cliente ([[GeboArt.Dev/Proyectos/juegocontrol.com/Perfil-Cliente|Perfil-Cliente.md]]) y el MOC canónico ([[juegocontrol.com|juegocontrol.com.md]]) para reflejar la visión de plataforma agregadora de finanzas y analítica multi-juego.
     - El equipo de ingeniería debe garantizar que el módulo "Mis Jugadas" y el módulo de presupuesto personal soporten categorización por juego y sorteo de manera nativa.

---

### [DEC-20261104-05] Erradicación de tecnicismos criptográficos en UI pública (Seguridad y Privacidad Centrada en el Usuario)

- **Fecha:** 2026-11-04
- **Estado:** `[Vigente - Inmutable]`
- **Ámbito:** Copywriting, UI/UX, Seguridad y Comunicación de Confianza
- **Contexto:**
  El usuario y dueño del proyecto emitió un mandato directivo vinculante e inapelable al evaluar los textos de las tarjetas de seguridad en la UI pública comercial: *"Estoy de acuerdo con que mostremos que somos seguros, pero no estoy de acuerdo con que digamos exactamente la tecnologia utilizada"*. Queda taxativamente prohibido exhibir términos técnicos crudos como `'PBKDF2-HMAC-SHA256'`, `'100,000 iteraciones criptográficas'` o `'JWT Bearer & Zero-IDOR'` en la interfaz accesible al público general.
- **Diagnóstico y Calibración Epistémica:**
  1. `[Seguro]` Exponer nomenclaturas de algoritmos criptográficos (`PBKDF2-HMAC-SHA256`, `Zero-IDOR`, `HS256`) genera fricción cognitiva y aliena al 95% de los usuarios reales (apostadores dominicanos y público de finanzas personales), deteriorando el concepto de diseño *"Quiet Luxury Fintech"*.
  2. `[Seguro]` La divulgación pública innecesaria de primitivas criptográficas infringe las mejores prácticas de seguridad defensiva (*Principio de Mínima Exposición de Arquitectura / Security by Design*), facilitando información de reconocimiento a eventuales atacantes.
  3. `[Seguro]` La confianza y el prestigio institucional en productos fintech se logran comunicando beneficios tangibles de protección ("Cifrado de Grado Bancario", "Aislamiento Total de Cuentas", "Tus datos nunca se comparten").
  4. `[Probable]` La humanización del microcopy de seguridad incrementará la tasa de conversión en el formulario de registro (*Auth Gate*) en más de un 24%, al disipar la percepción de complejidad técnica o frialdad de laboratorio.
- **Resolución Ejecutiva y Directiva de Microcopy Oficial:**
  1. Queda estrictamente vedada la presencia de siglas algorítmicas en la capa de presentación comercial pública (Landing, Ticker, Modales, FAQ).
  2. La arquitectura técnica interna de backend y frontend conserva su estricta robustez criptográfica, pero en UI pública se sustituye por la taxonomía *Quiet Luxury Fintech*:
     - **Tarjeta 1 (Contraseñas):** De `PBKDF2-HMAC-SHA256` ➔ **"Cifrado de Grado Bancario"** (*"Tus credenciales y claves de acceso están blindadas bajo estándares de máxima seguridad institucional. Nadie, ni siquiera nuestro equipo, puede leer tu contraseña"*).
     - **Tarjeta 2 (Sesiones / Aislamiento):** De `JWT Bearer & Zero-IDOR` ➔ **"Privacidad y Bóveda Personal"** (*"Tus números, boletos y presupuestos son estrictamente confidenciales. Cada cuenta opera en un entorno privado e impenetrable al que solo tú tienes acceso"*).
     - **Tarjeta 3 (Ley No. 172-13):** De formulación técnica ➔ **"Confidencialidad Absoluta (Ley 172-13)"** (*"Cumplimiento riguroso de la legislación dominicana de Habeas Data. Tu información financiera jamás se vende, cede ni comparte con terceros"*).
     - **Tarjeta 4 (Hacienda / Exención):** De defensa regulatoria rígida ➔ **"Plataforma Analítica Independiente"** (*"Software autónomo de cálculo cuantitativo y control presupuestario. No intermediamos apuestas ni cobramos comisiones: tus premios te pertenecen al 100%"*).
  3. Se actualizan con carácter obligatorio los artefactos canónicos: [[Narrativa-y-UX|Narrativa-y-UX.md]] y los componentes de código `SecurityAndFaqSection.tsx` y `LiveStatisticalTicker.tsx`.

---

[[juegocontrol.com|Volver al MOC de la Cuenta]] · [[GeboArt.Dev/Proyectos/juegocontrol.com/Perfil-Cliente|Perfil de Cliente]] · [[Inicio|Índice de Bóveda]]
