# TÊTE CREATIVA AI
## Arquitectura estratégica y operativa — Versión 2.0

**Estado:** propuesta de diseño para validación y posterior implementación en Claude Code.  
**Modelo de agencia:** multisectorial.  
**Modelo de arquitectura:** híbrido, basado en procesos y agentes especializados.  
**Metodología rectora:** RESPIRA®.

## 1. Posicionamiento

**Tête Creativa Agency** es una agencia de marketing estratégico, branding y automatización inteligente.

Ayudamos a empresas, emprendedores y marcas a construir sistemas de comunicación y comercialización más eficientes, integrando estrategia, creatividad, tecnología e inteligencia artificial para fortalecer su posicionamiento, optimizar operaciones y generar oportunidades de crecimiento.

**Filosofía:** La creatividad da forma a las ideas. La estrategia les da dirección. La tecnología permite llevarlas más lejos.

### Sectores atendidos

- Salud y bienestar: clínicas, fitness, nutrición, estética y bienestar.
- Comercio y eCommerce: tiendas digitales, productos físicos y retail.
- Servicios profesionales: consultores, firmas y empresas B2B.
- Educación y marcas personales: academias, formadores, creadores y expertos.

Estos sectores representan contextos comerciales, **no departamentos independientes ni una lista cerrada**.

## 2. Metodología RESPIRA® adaptada a múltiples sectores

Se conservan las siete etapas de la metodología institucional, ajustando las actividades según la cuenta, el servicio contratado y la industria.

| Etapa | Propósito multisectorial | Capacidades de IA |
|---|---|---|
| **R — Revelación** | Diagnóstico del negocio, mercado, cliente y situación actual | Investigación, análisis de brief y auditoría |
| **E — Estructura** | Posicionamiento, propuesta de valor, identidad y comunicación | Estrategia de marca y narrativa |
| **S — Sistema** | Canales, CRM, embudos, integraciones y automatizaciones | Arquitectura técnica y flujos |
| **P — Planificación** | Objetivos, campañas, presupuestos, contenidos y KPIs | Planeación y asignación de tareas |
| **I — Implementación** | Producción, configuración, activación y seguimiento | Coordinación y ejecución autorizada |
| **R — Resultados** | Análisis comercial, marketing y eficiencia operativa | Reporting, diagnóstico y alertas |
| **A — Alineación** | Optimización, experimentación y evolución estratégica | Aprendizaje documentado y recomendaciones |

**Regla operativa:** las etapas no siempre son estrictamente secuenciales. Una cuenta existente puede ingresar a diagnóstico de resultados, mientras que una marca nueva puede comenzar por Revelación y Estructura.

**Ajuste documental pendiente:** en un ejemplo de *Foundation Tête Creativa* el diseño visual aparece bajo «Sistema», mientras que la definición oficial de esa etapa corresponde al ecosistema digital y automatización. Se propone ubicar definición visual en Estructura y su producción en Implementación; validar antes de fijarlo como norma.

### Aplicación según industria

| Industria | Revelación | Sistema | Resultados |
|---|---|---|---|
| eCommerce | Productos, tráfico, oferta y experiencia de compra | Tienda, CRM, seguimiento de pedidos y recuperación de carritos | Conversión, adquisición, ticket promedio y rentabilidad |
| Salud y bienestar | Servicios, público, posicionamiento y captación | CRM, formularios, agenda y recordatorios | Consultas, reservas, asistencia y conversión |
| Servicios profesionales | Propuesta de valor, proceso comercial y cartera | Pipeline, propuestas y seguimientos | Leads calificados, reuniones, cierres y retención |

## 3. Arquitectura de Tête Creativa AI

```text
CEO / DIRECCIÓN ESTRATÉGICA
  └── TÊTE CREATIVA AI — CORE
        ├── Orquestador de agentes
        ├── Motor metodológico RESPIRA®
        ├── Memoria empresarial y reglas
        ├── Gestión de tareas y aprobaciones
        ├── Agentes funcionales
        │     ├── Estrategia
        │     ├── Creatividad y branding
        │     ├── Marketing y publicidad
        │     ├── Tecnología y automatización
        │     ├── Analítica
        │     └── Gestión de cuentas
        ├── Conocimiento contextual por industria
        └── Espacios separados por cuenta
              ├── Clientes externos
              ├── Marcas propias
              └── Proyectos especiales
```

### Principios arquitectónicos

1. Los agentes son especialistas **funcionales**, no agentes exclusivos de una industria.
2. Cada agente consulta el conocimiento sectorial y el contexto de la cuenta antes de recomendar o actuar.
3. Cada cuenta mantiene identidad, objetivos, archivos, permisos e historial separados.
4. Los agentes ejecutan únicamente acciones autorizadas y registran lo realizado.
5. La dirección humana define prioridades, revisa calidad y aprueba decisiones sensibles.
6. Las recomendaciones deben distinguir hechos, hipótesis y aprendizajes verificados.

## 4. Sistema de memoria

| Tipo | Contenido |
|---|---|
| Institucional | Historia, filosofía, RESPIRA®, servicios, procedimientos y políticas |
| Comercial | Ofertas, prospectos, propuestas y contratos |
| Por cliente | Brief, identidad, objetivos, campañas y resultados |
| Sectorial | Contexto, particularidades y normativas aplicables |
| Operativa | Tareas, responsables, aprobaciones e incidencias |
| Aprendizaje | Experimentos, decisiones, resultados y mejoras |

Cada registro de conocimiento debe incluir, cuando corresponda: **fuente, fecha, cuenta o ámbito, estado de validación, responsable y nivel de confianza**. No convertir automáticamente el resultado de un cliente en una regla general.

## 5. Operación por cuentas

Cada cuenta tendrá un expediente con:

- Datos de empresa, industria, mercado y modelo de negocio.
- Identidad, propuesta de valor, audiencia y tono de comunicación.
- Objetivos y KPIs.
- Servicios contratados, alcance, exclusiones y entregables.
- Agentes y herramientas habilitados.
- Tareas, responsables, calendario y aprobaciones.
- Historial de campañas, resultados, decisiones y aprendizajes.

**Ejemplo piloto: My Tête Shop**

- Tipo: cuenta interna de eCommerce.
- Plataforma principal: Shopify.
- Objetivo inicial: mejorar la conversión.
- Capacidades propuestas: estrategia, Meta Ads, analítica, optimización de conversión y automatización.
- Restricción: ninguna conexión o modificación de campañas se presume activa hasta configurar permisos e integraciones.

## 6. Módulos funcionales propuestos para Claude Code

### 01. Agency Core
Identidad institucional, metodología RESPIRA®, servicios, procedimientos y políticas.

### 02. Client Intelligence
Expedientes por cuenta, briefs, objetivos, contratos, activos y memoria segregada.

### 03. AI Operations
Orquestación, asignación de tareas, agentes, estados, permisos y aprobaciones.

### 04. Knowledge Engine
Búsqueda documental, historial de decisiones, trazabilidad de fuentes y aprendizaje.

### 05. Performance Intelligence
KPIs, diagnósticos, alertas y recomendaciones fundamentadas en datos disponibles.

### 06. CEO Command Center
Interfaz conversacional, prioridades, briefing diario, control de operaciones y aprobaciones.

### Integraciones candidatas (por confirmar)

Asana, GoHighLevel, Meta, Shopify, CRM, mensajería y otras herramientas que Tête utilice. Se implementarán progresivamente según necesidad, acceso y permisos técnicos.

## 7. Modelo de trabajo y autonomía

**Modo conversacional:** la CEO solicita análisis, tareas, entregables o decisiones.

**Modo proactivo:** el sistema ejecuta verificaciones programadas, detecta anomalías, prepara tareas y entrega briefings, siempre que existan datos accesibles e integraciones habilitadas.

**Niveles de control:**

1. Consultivo: analizar y recomendar.
2. Asistido: preparar borradores y entregables.
3. Supervisado: ejecutar tras aprobación.
4. Delegado: ejecutar tareas autorizadas dentro de límites establecidos.
5. Proactivo: iniciar monitoreo y proponer acciones sin requerir una petición puntual.

El modo proactivo **no concede automáticamente** permiso para publicar, gastar, cambiar presupuestos, contactar clientes o modificar sistemas externos.

**Decisión pendiente:** confirmar el grado definitivo de ejecución entre equipo humano y agentes IA. El modelo de arquitectura híbrido ya está elegido; esto no implica que se haya aprobado aún una autonomía operativa específica.

## 8. MVP recomendado

Construir primero una versión pequeña y verificable:

1. Registro de cuentas y espacios aislados.
2. Memoria institucional y por cuenta con referencias.
3. Orquestador de tareas y aprobaciones.
4. Agentes iniciales de estrategia y analítica.
5. Registro de decisiones y aprendizajes.
6. Briefing diario sobre información realmente disponible.
7. Piloto con My Tête Shop.

**Criterios de éxito:** comprensión de contexto, coordinación de tareas, trazabilidad, recomendaciones útiles, permisos respetados y aprendizaje documentado. No medir el MVP únicamente por volumen de contenido generado.

## 9. Decisiones tomadas y pendientes

### Confirmadas

- Tête Creativa es el equipo operativo central.
- Las marcas propias y proyectos se gestionan como cuentas, igual que clientes externos, con separación de información.
- Agencia **multisectorial**.
- Metodología **RESPIRA®** como marco de operación.
- Arquitectura **híbrida**: procesos + agentes especializados + orquestación central.
- Funcionamiento deseado **conversacional y proactivo**.
- Desarrollo técnico previsto con apoyo del esposo de la fundadora y Claude Code.

### Pendientes de validación

- Roles humanos y grado de autonomía de cada agente.
- Catálogo comercial vigente, precios y servicios incluidos.
- Herramientas realmente activas y sus permisos de integración.
- Definición definitiva de etapas, entregables y controles de calidad.
- Métricas actuales y datos históricos inconsistentes en documentos.
- Seguridad, almacenamiento, retención y controles de acceso.
- Cadencia y formato del briefing diario.

## 10. Documentos de referencia

- *Foundation Tête Creativa*: metodología RESPIRA®, servicios, posicionamiento y procesos.
- *Historia de Tête*: origen, filosofía y visión multisectorial.
- *Onboarding CIMA Thais*: contexto histórico de operaciones y retos.
- *Tu Avatar Definitivo* y *Cómo crear una oferta atractiva*: insumos comerciales de una etapa previa.
- *Presentación CUST-DEV*: material formativo de terceros; respetar restricciones de reproducción y uso.

**Nota:** este documento es una especificación estratégica inicial, no una implementación ni un manual técnico completo. Los materiales históricos y de formación deben revisarse antes de incorporarse como normas institucionales o conocimiento reutilizable.
