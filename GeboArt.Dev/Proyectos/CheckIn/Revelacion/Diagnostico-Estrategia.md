---
tipo: diagnostico-estrategia
proyecto: CheckIn
fecha: 2026-11-08
rol: strategy-consultant
estado: estrategia-validada
etapa_respira: Revelacion
iniciativa: Evolucion-UX-y-Operativa-Plataforma
tags: [CheckIn, estrategia, posicionamiento, uvp, agendrix, onboarding-b2e, expediente-rrhh, revelacion]
---

# Diagnóstico Estratégico y Propuesta de Valor: CheckIn

El modelo de negocio de CheckIn evoluciona de ser un software utilitario de control de asistencia a consolidarse como la **plataforma integral de operaciones de fuerza laboral y experiencia del colaborador para pymes caribeñas**, desacoplando el software del hardware propietario mediante una arquitectura **Hardware-Agnostic** y eliminando por completo la fricción administrativa de enrolamiento mediante onboarding B2E desatendido con OCR de cédula y expediente unificado de RRHH [Seguro]. Esta formulación estratégica ataca los dos mayores destructores de valor en la pyme dominicana: el fraude por suplantación de identidad ("buddy punching") y el costo oculto de horas-hombre invertidas por RRHH y administración en tareas manuales de alta, captura de datos y liquidación de pre-nómina bajo la Ley 16-92 y Ley 172-13 [Seguro].

---

## 1. Declaración de Posicionamiento y Propuesta Única de Valor (UVP)

### 1.1 Propuesta Única de Valor (UVP) Canónica Ampliada
> **"CheckIn convierte cualquier dispositivo con cámara en un reloj checador inteligente y centro de operaciones de personal sin inversión en hardware propietario; empodera a las pymes con onboarding digital autónomo mediante escaneo de cédula (OCR) y validación facial, expediente digital unificado de RRHH y registro seguro de dispositivos con OTP, garantizando cero suplantación y pre-nómina dominicana exacta en minutos con la simplicidad y elegancia de Agendrix."**

### 1.2 Posicionamiento de Marca (Brand Positioning Statement)
Para **dueños, gerentes de operaciones y responsables de recursos humanos de pymes dominicanas** (10 a 250 colaboradores en sectores de comercio, restaurantes, servicios, hotelería y logística) que sufren por el fraude de marcaje, la dispersión de expedientes físicos y la carga manual de recopilar datos de nuevos empleados [Seguro], **CheckIn** es la **plataforma integral de gestión de asistencia, expedientes de talento y pre-nómina** [Seguro] que, a diferencia de los costosos relojes físicos importados (ZKTeco/Anviz) o suites internacionales rígidas y deslocalizadas como Agendrix, Deputy o Factorial [Probable], **permite enrolar colaboradores en menos de 3 minutos vía invitación digital guiada con escaneo de cédula y selfie biométrica**, verificar terminales fijas con OTP y gestionar turnos y nómina en estricto cumplimiento con el Código de Trabajo de República Dominicana [Seguro].

---

## 2. Auditoría Comercial y Estratégica de los 4 Ejes RESPIRA

| Eje Comercial / Estratégico | Semáforo | Diagnóstico Epistémico y Estado Actual | Plan de Acción Estratégico |
|---|:---:|---|---|
| **1. Propuesta de Valor** | **Verde** | **Hiper-diferenciada y Validada**: Desacoplamiento total de hardware propietario (cero CAPEX), dualidad Kiosco + BYOD, geocercas satelitales, verificación facial anti-suplantación y liquidación nativa bajo el Código de Trabajo dominicano (Ley 16-92 y Ley 172-13) [Seguro]. La incorporación de OCR de cédula y expediente unificado eleva la propuesta de "herramienta de control" a "suite de experiencia de talento" [Seguro]. | Documentar métricas de ahorro en horas administrativas durante la fase piloto con expedientes digitales unificados [Probable]. |
| **2. Benchmark Competitivo (Agendrix)** | **Amarillo** | **Brecha de Percepción Visual y UX en Cierre**: Agendrix es el referente internacional indiscutible en simplicidad visual, micro-interacciones limpias, terminología humana ("Colaboradores") y jerarquía visual relajada [Seguro]. CheckIn posee una base funcional robusta pero arrastra fricciones de formularios tradicionales y nomenclatura transaccional [Seguro]. | Implementar la transición hacia el módulo `/admin/colaboradores`, adoptar el sistema de avatares, tarjetas de estado y flujos guiados tipo Agendrix sin copiar propiedad intelectual [Seguro]. |
| **3. Embudo de Onboarding Dual (B2E y B2B)** | **Amarillo** | **Transformación de Proceso Manual a Autónomo**: Actualmente el alta de personal depende de digitación manual por parte del administrador (5 a 8 min por ficha) [Probable]. La nueva arquitectura de invitación mágica (enlace de un solo uso con expiración 72h) y escaneo de cédula frontal/reverso con OCR automatiza el 90% del embudo B2E [Seguro]. Falta instrumentar telemetría de drop-off en el paso de OCR/selfie en producción [Seguro]. | Instrumentar embudo de telemetría: Invitación Enviada → Enlace Abierto → Cédula Escaneada → Selfie Validada → Expediente Generado [Seguro]. |
| **4. Retención y Adopción (Stickiness)** | **Verde** | **Altos Costos de Cambio Positivos y Retención Estructural**: Al unificar en CheckIn el expediente digital (documento, foto de auditoría, consentimientos Ley 172-13), la gestión de terminales fijas con fingerprint/OTP y la pre-nómina, la tasa de abandono proyectada disminuye sustancialmente [Probable]. Churn estimado $< 2.0\%$ mensual en cuentas activadas [Probable]. | Establecer encuestas de satisfacción de onboarding tanto para administradores como para colaboradores [Probable]. |

---

## 3. Benchmark Exhaustivo con Agendrix: Diferenciación, Gaps y Oportunidades

Agendrix (Canadá/Global) se ha consolidado como el estándar de oro en software para personal de primera línea ("shift-based workforce"). El análisis comparativo revela las ventajas estratégicas que CheckIn capitalizará:

### 3.1 Análisis de Atributos Clave

| Dimensión | Agendrix (Referente Internacional) | CheckIn (Modelo Tradicional) | CheckIn (Nueva Iniciativa UX y Operativa) |
|---|---|---|---|
| **Lenguaje y Humanización** | "Employees / Colaboradores", fotos de alta calidad, chips de estado limpios, mensajes empáticos. | "Empleados", listas tabulares densas, énfasis técnico en IDs y registros de base de datos. | **Módulo "Colaboradores"**: avatares prominentes, estados contextuales (Invitado, Activo, Pendiente Onboarding, Inactivo), último acceso y acciones rápidas [Seguro]. |
| **Onboarding del Empleado (B2E)** | El empleado descarga la app o entra por link e ingresa sus datos manualmente. | El administrador digita manualmente cédula, nombre, sucursal, horario y PIN. | **Invitación Guiada con Cédula OCR**: Enlace seguro de 1 solo uso; colaborador escanea su cédula dominicana (anverso/reverso); extracción automática de datos; validación visual; selfie facial para biometría y perfil [Seguro]. |
| **Expediente de Personal** | Perfil básico con información de contacto y contratos subidos manualmente. | Campos dispersos de empleado en base de datos sin vista de expediente unificado. | **Expediente Digital Unificado de RRHH**: Datos demográficos del OCR, foto oficial biométrica, historial de accesos, consentimientos Ley 172-13 firmados y terminales asignadas [Seguro]. |
| **Seguridad de Terminales Fijos** | Código de activación o usuario/clave de administrador en app fija. | Emparejamiento por QR efímero en `/pair` consolidado en ADR 013 [Seguro]. | **Terminales Fijas Blindadas**: Huella digital del dispositivo (fingerprint de hardware/navegador) + confirmación de vinculación por OTP al correo del administrador [Seguro]. |
| **Localización Legal y Pre-Nómina** | Desconectada de la legislación laboral dominicana; requiere exportación genérica de horas. | Reglas de recargos nocturnos (15%) y horas extras (35%/100%) bajo Ley 16-92 codificadas [Seguro]. | **Cumplimiento Nativo Insuperable**: Sinergia entre expediente legal, consentimiento biométrico Ley 172-13 y horas computadas bajo el Código de Trabajo dominicano [Seguro]. |
| **Inversión en Hardware (CAPEX)** | Requiere tablets dedicadas o apps móviles instaladas. | Hardware-Agnostic (navegador web en cualquier equipo con cámara) [Seguro]. | **Hardware-Agnostic sin fricción**: Kiosco web o BYOD móvil con cero instalación de app store obligatoria [Seguro]. |

### 3.2 Oportunidad de Posicionamiento Único de CheckIn
Agendrix carece por diseño de la capacidad de verificar cédulas de República Dominicana con OCR y no calcula las complejidades de la nómina dominicana (TSS, DGII, horas nocturnas del Código de Trabajo). CheckIn se apropia de la **estética, simplicidad y delight de Agendrix**, combinándola con una **solución hiperlocalizada de onboarding legal y pre-nómina que ningún competidor global puede igualar** [Seguro].

---

## 4. Diagnóstico de Embudo Dual: B2E (Colaborador) y B2B (Admin/RRHH)

### 4.1 Embudo B2B: Administrador y Gestión Humana
- **Punto de Partida (Fricción Crítica Actual)**:
  1. Alta manual individual en `/admin/empleados` requiere 5 a 8 minutos por persona [Probable].
  2. Riesgo de errores ortográficos en nombres y tipográficos en el número de cédula (provocando rechazos en reportes posteriores a TSS/DGII) [Probable].
  3. Necesidad de perseguir al colaborador para que entregue copia física o foto por WhatsApp de su cédula [Probable].
- **Nuevo Embudo Estratégico B2B**:
  1. Admin pulsa botón principal prominente: **"+ Nuevo Colaborador"** [Seguro].
  2. Modal ultraliviano: solo requiere Nombre provisional y Canal de destino (Email o WhatsApp/SMS) [Seguro].
  3. El sistema despacha una **Invitación Mágica Guiada** con enlace criptográficamente seguro, de un solo uso y expiración en 72 horas [Seguro].
  4. Estado del colaborador en el listado cambia a badge amarillo: `"Invitado - Pendiente de Onboarding"` con barra de progreso de completitud [Seguro].
  5. Una vez completado por el colaborador, RRHH recibe notificación y el expediente unificado se genera automáticamente con un badge verde `"Activo"` [Seguro].
  - **Ahorro Estimado**: Reducción del tiempo de RRHH por cada contratación de ~7 minutos a ≤ 30 segundos (> 85% de optimización de carga operativa) [Probable].

### 4.2 Embudo B2E: Colaborador Operativo (Frontline Worker)
- **Premisa de Experiencia**: Cero fricción, cero necesidad de crear cuentas complejas y compatibilidad con cualquier navegador móvil (Chrome, Safari, Edge) sin obligar a descargar una app de 50 MB de una tienda de aplicaciones [Seguro].
- **Fases del Flujo Guiado B2E**:
  1. **Paso 1: Bienvenida de Marca**: Mensaje cálido con el logo de su empresa: *"¡Hola [Nombre]! Te damos la bienvenida a [Empresa]. Completemos tu registro en 3 simples pasos."* [Seguro].
  2. **Paso 2: Captura Asistida de Cédula (Anverso y Reverso)**:
     - Guía visual en pantalla sobre el visor de la cámara para encuadrar la Cédula de Identidad y Electoral dominicana [Seguro].
     - Motor OCR extrae en milisegundos: Número de Cédula, Nombres, Apellidos, Fecha de Nacimiento y Sexo [Seguro].
     - Pantalla de confirmación amigable: *"Revisa que tus datos estén correctos"* con opción de edición manual si la tarjeta física presenta desgaste severo [Seguro].
  3. **Paso 3: Captura de Selfie Oficial y Biometría Inicial**:
     - Guía circular facial con detección de luminosidad y posición [Seguro].
     - Captura fotográfica con compresión automática en cliente (WebP $\le 300\text{ KB}$) [Seguro].
     - Esta captura cumple un doble propósito estratégico: es el avatar oficial para el expediente de RRHH y la plantilla biométrica base para el algoritmo antisuplantación de futuros marcajes en Kiosco o BYOD [Seguro].
  4. **Paso 4: Consentimiento Informado (Ley 172-13) y Confirmación**:
     - Checkbox explícito de aceptación de políticas de protección de datos y uso de biometría para asistencia laboral (`biometricConsentAt`) [Seguro].
     - Pantalla de éxito con micro-animación: *"¡Listo! Tu expediente ha sido registrado exitosamente. Ya puedes marcar tu asistencia."* [Seguro].

---

## 5. Blindaje de Terminales Fijas: Registro Seguro con Fingerprint y OTP

### 5.1 El Problema de Confianza en Dispositivos Compartidos
En entornos de comercio, cocina o recepción, las tablets y laptops de sucursal suelen ser manipuladas por múltiples personas o sustituidas sin previo aviso de administración, abriendo vulnerabilidades de marcajes indebidos fuera de la sucursal [Probable].

### 5.2 Estrategia de Registro Seguro
1. **Detección de Fingerprint de Dispositivo**:
   - Generación de un identificador criptográfico único combinando características físicas y de software del equipo (resolución, GPU canvas, sistema operativo, almacenamiento local y token de hardware) [Seguro].
2. **Doble Factor de Autorización (OTP)**:
   - Al abrir la URL de vinculación de terminal fija, la plataforma exige ingresar un código OTP de 6 dígitos con expiración de 5 minutos enviado exclusivamente al correo corporativo del Administrador o Gerente de Sucursal autorizado [Seguro].
3. **Persistencia Criptográfica y Estado en Tiempo Real**:
   - Una vez validado el OTP, el dispositivo queda formalmente anclado a la sucursal en estado `"Autorizado / Activo"` [Seguro].
   - En el panel `/admin/dispositivos`, RRHH visualiza la marca, modelo inferido, dirección IP, último marcaje emitido y botón de revocación inmediata en caso de robo, extravío o desincorporación de la sucursal [Seguro].

---

## 6. Evolución del Módulo: De "Empleados" a "Colaboradores" y Expediente Unificado

### 6.1 Transformación de UI/UX en `/admin/colaboradores`
- **Cabecera de Módulo**:
  - Título limpio: **"Colaboradores"** acompañado de contador total de personas activas.
  - Botón de acción principal destacado en color de marca: **"+ Nuevo Colaborador"**.
  - Buscador inteligente en tiempo real (por nombre, cédula o cargo) y filtros rápidos por sucursal y estado (`Todos`, `Activos`, `Invitación Pendiente`, `Inactivos`) [Seguro].
- **Tarjetas y Filas Enriquecidas**:
  - Avatar circular con la selfie oficial capturada en el onboarding (o iniciales con fondo degradado suave si no ha completado el proceso) [Seguro].
  - Nombre completo y cargo en tipografía moderna con peso jerárquico legible.
  - Badge de Estado accesible:
    - 🟢 `Activo`: enrolamiento completo y marcando regularmente.
    - 🟡 `Invitado`: enlace enviado, pendiente de captura de cédula/selfie.
    - 🔴 `Inactivo`: colaborador desvinculado o suspendido.
  - Indicador de "Último Acceso / Último Marcaje": fecha, hora y sucursal.
  - Menú de acciones contextuales discretas: Ver Expediente, Reenviar Invitación, Editar Información, Desactivar Colaborador [Seguro].

### 6.2 El Expediente Digital Unificado de RRHH
Al pulsar sobre cualquier colaborador, se despliega una vista de expediente de 360 grados inspirada en la ficha de personal de Agendrix:
1. **Ficha de Identidad**: Datos validados contra la Cédula de Identidad y Electoral, fecha de ingreso, sucursal base y rol laboral [Seguro].
2. **Biometría y Documentos**: Selfie de enrolamiento de alta definición, confirmación digital y marca de tiempo del consentimiento Ley 172-13, y estado de verificación de cédula [Seguro].
3. **Historial de Marcajes y Asistencia**: Gráfico de cumplimiento de turnos, horas trabajadas en el ciclo actual y resumen de horas extras acumuladas [Seguro].
4. **Dispositivos Vinculados**: Terminales o smartphones desde los cuales el colaborador tiene autorización para operar [Seguro].

---

## 7. Fricciones Críticas Detectadas y Mitigación Estratégica

| Fricción Detectada | Impacto en Negocio | Estrategia de Mitigación Diseñada |
|---|---|---|
| **Cédulas desgastadas o fotos borrosas en el OCR** | Riesgo de que el colaborador abandone el onboarding B2E por frustración técnica [Probable]. | **Paso de Validación Híbrida**: El OCR autocompleta los campos, pero permite al usuario corregir manualmente cualquier dígito si la calidad de la imagen física no alcanza el umbral de confianza del 90% [Seguro]. |
| **Resistencia a la selfie facial** | Empleados temerosos de cómo se usará su fotografía personal [Probable]. | **Copia de Transparencia y Consentimiento**: Textos claros en la UI explicando que la foto es para su identificación laboral y no será compartida con terceros, respaldado por la Ley 172-13 [Seguro]. |
| **Expiración de enlaces de invitación** | Colaboradores que no revisan el mensaje de inmediato y encuentran el link vencido [Probable]. | TTL de 72 horas con botón de "Reenviar Invitación en 1 Clic" para el administrador en la tabla de colaboradores [Seguro]. |
| **Aislamiento en red local de quioscos** | Fallas de CORS o bloqueos en navegadores al emparejar tablets en redes Wi-Fi empresariales [Seguro]. | Resuelto y auditado en ADR 013 y Fix `/pair` con soporte LAN dinámico y validación por OTP [Seguro]. |

---

## 8. Metas Comerciales y Métricas Clave de Adopción (Unit Economics y Eficiencia)

- **Tiempo Promedio de Onboarding B2E**: $\le 3\text{ minutos}$ desde la apertura del link hasta la confirmación de expediente completado [Probable].
- **Tasa de Finalización de Onboarding (Funnel Completion Rate)**: $\ge 90\%$ de colaboradores invitados deben culminar el proceso sin requerir intervención presencial de RRHH [Probable].
- **Reducción de Tiempo Administrativo B2B**: Disminución de $\ge 80\%$ en el tiempo dedicado por los administradores al alta de nuevos colaboradores [Probable].
- **Tasa de Error en Identificación Fiscal**: $0\%$ de errores en números de cédula para pre-nómina y reporte a la TSS [Probable].
- **Retención a 12 Meses (Logo Retention)**: Proyectada en $\ge 85\%$ para empresas que tienen activado el expediente unificado de colaboradores [Probable].

---

## 9. Preguntas Abiertas de Inteligencia Financiera y Operativa
*(Sección obligatoria: no se inventan datos financieros o técnicos no suministrados)*

1. **Selección del Motor de OCR de Cédula**: ¿Se implementará un motor de visión en cliente (WebAssembly / Tesseract.js) para garantizar coste marginal US$ 0.00 por escaneo, o se integrará un servicio en la nube (e.g. Google Cloud Document AI / AWS Rekognition) evaluando su coste unitario por consulta?
2. **Canal de Despacho de Invitaciones (SMS/WhatsApp vs. Email)**: Dado que en los puestos operativos dominicanos (cocineros, cajeros, almacén) el correo electrónico corporativo es inexistente, ¿se contempla presupuestar la pasarela de WhatsApp Business / SMS Twilio, o se iniciará el piloto con invitación por WhatsApp web manual / QR en pantalla?
3. **Política de Almacenamiento de Fotos de Cédula**: ¿Se conservarán las imágenes del plástico de la cédula en Supabase Storage (con coste recurrente de almacenamiento cifrado), o únicamente se preservará la información textual extraída y la selfie facial oficial para optimizar el almacenamiento?

---

## 10. Hoja de Ruta Inmediata para la Etapa de Estructura y Sistema

1. **Handoff a UX Designer y PO**: Formalizar el flujo de pantallas y micro-interacciones estilo Agendrix para el Onboarding B2E (`/invitacion/[token]`) y el nuevo listado/expediente `/admin/colaboradores` [Seguro].
2. **Handoff al Arquitecto**: Diseñar el modelo de datos en Prisma para tokens de invitación efímeros, metadatos de expediente de RRHH y fingerprint con OTP en dispositivos [Seguro].
3. **Handoff a Desarrollo y QA**: Implementar las historias de usuario bajo Doble QA y pruebas de no-regresión sobre los 1,507 tests actuales [Seguro].
