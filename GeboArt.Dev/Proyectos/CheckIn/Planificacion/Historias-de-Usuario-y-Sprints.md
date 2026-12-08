---
tipo: planificacion-backlog-sprints
proyecto: CheckIn
etapa_respira: Planificación
estado: propuesto
fecha: 2026-11-08
referencia_sistema: "[[Sistema/ADR-Hibrido]]"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
referencia_revelacion: "[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]"
tags:
  - CheckIn
  - planificacion
  - backlog
  - user-stories
  - sprints
  - moscow
---

# Backlog Integral de Historias de Usuario Técnicas y Secuenciación de Sprints — CheckIn

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[Sistema/ADR-Hibrido]] · [[Estructura/Narrativa-y-UX]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-08  
Autor: Product Owner TÊTE 360  

---

## 1. Diagnóstico y Calibración Epistémica de Producto

El crecimiento operativo de CheckIn exige transformar radicalmente el alta de colaboradores y el aprovisionamiento de terminales quiosco, erradicando la carga manual de digitación en RRHH y la fricción de configuración en sucursales mediante un flujo de auto-onboarding móvil asistido por OCR, biometría antisuplantación Ley 172-13 y enrolamiento OTP de 6 dígitos `[Seguro]`.

1. **Riesgo de Regresión en Base de Datos**: La tabla PostgreSQL `Employee` sostiene claves foráneas con 9 tablas transaccionales activas (`Punch`, `ShiftAssignment`, `PayrollItem`, etc.). Un renombre físico destruiría la integridad de marcajes en producción, por lo que la evolución semántica a `Collaborator` debe ejecutarse a nivel ORM con `@@map("Employee")` preservando las 1,507 pruebas automatizadas `[Seguro]`.
2. **Realidad Operativa del Mercado Dominicano**: Más del 85% de la fuerza laboral en pymes dominicanas utiliza smartphones con WhatsApp y posee baja alfabetización digital o nulo uso de correo electrónico laboral. Las invitaciones deben ser enlaces directos con tokens URL-safe de un solo uso (TTL 48h) y el OCR debe tolerar cédulas deterioradas o con reflejos `[Probable]`.
3. **Restricción Serverless (Netlify)**: La arquitectura en funciones AWS Lambda con límite de bundle (50 MB) y timeout de 10-26s descarta librerías C++ nativas pesadas (Tesseract) en backend; el preprocesamiento debe ocurrir en Canvas del cliente y el reconocimiento delegarse a un proxy cloud liviano `[Seguro]`.

---

## 2. Desglose de Historias de Usuario por Épica

### Épica 1: Auto-Onboarding Guiado de Colaboradores
**Objetivo**: Permitir a RRHH invitar colaboradores vía enlace digital (WhatsApp/SMS/Email) para que el trabajador complete su registro de forma autónoma, segura e idempotente `[Seguro]`.

#### HU-01: Generación y Despacho de Invitación Digital
- **Historia**: Como Administrador de RRHH, quiero generar y enviar un enlace de invitación seguro con vigencia de 48 horas mediante WhatsApp, SMS o correo electrónico, para que el nuevo colaborador inicie su auto-enrolamiento sin requerir digitación manual de mi parte.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Despacho exitoso de invitación con token criptográfico
    Dado que el Administrador de RRHH se encuentra en "/admin/colaboradores"
    Cuando ingresa el nombre, apellido, teléfono/email y rol del nuevo colaborador y presiona "Enviar Invitación"
    Entonces el sistema genera un token criptográfico de 32 bytes (64 caracteres hex)
    Y almacena en la tabla "EmployeeInvitation" únicamente el hash digest SHA-256 del token con un TTL de 48 horas
    Y devuelve la URL segura "https://app.checkin.do/onboarding/<token>"
    Y presenta un diálogo interactivo para copiar el enlace o despacharlo directamente a WhatsApp Web/App.

  Escenario: Prevención de invitaciones duplicadas activas
    Dado que existe una invitación no expirada ni canjeada para un mismo número de teléfono o correo
    Cuando el Administrador intenta enviar una nueva invitación para ese destinatario
    Entonces el sistema revoca la invitación previa marcándola como revocada
    Y genera un nuevo token SHA-256 reiniciando la vigencia de 48 horas.
  ```

#### HU-02: Validación y Canje Idempotente del Token de Onboarding
- **Historia**: Como Colaborador invitado, quiero abrir el enlace recibido en mi smartphone para validar mi acceso e iniciar mi expediente de forma inmediata y protegida contra reintentos duplicados.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Apertura de invitación válida y no expirada
    Dado que el colaborador accede a "/onboarding/<rawToken>" dentro de las 48 horas de emisión
    Cuando el sistema computa el hash SHA-256 de "<rawToken>" y consulta "EmployeeInvitation"
    Entonces verifica que "usedAt" sea nulo y "expiresAt" sea mayor a la fecha/hora actual
    Y renderiza el asistente paso a paso de bienvenida con los datos básicos de la empresa contratante.

  Escenario: Rechazo de invitación expirada (TTL agotado)
    Dado que han transcurrido más de 48 horas desde la generación de la invitación
    Cuando el colaborador intenta acceder al enlace "/onboarding/<rawToken>"
    Entonces el sistema responde con estado HTTP 410 (Gone) y código "INVITATION_EXPIRED"
    Y muestra una pantalla amigable indicando que el enlace venció y debe contactar a RRHH.

  Escenario: Canje idempotente en transacción serializable
    Dado que el colaborador completa todos los pasos del auto-onboarding
    Cuando se envía la solicitud de finalización a "/api/onboarding/[token]/complete"
    Entonces el sistema ejecuta la actualización dentro de "prisma.$transaction(isolationLevel: Serializable)"
    Y marca "usedAt = now()" vinculando el colaborador creado
    Y cualquier solicitud concurrente idéntica es rechazada con "INVITATION_ALREADY_USED".
  ```

---

### Épica 2: Integración de OCR para Cédula Dominicana
**Objetivo**: Automatizar la extracción de datos de identidad (número de cédula, nombres, apellidos, fecha de nacimiento) desde capturas fotográficas de la Cédula Dominicana, validando su autenticidad algorítmica mediante Módulo 10 `[Seguro]`.

#### HU-03: Captura y Preprocesamiento de Cédula en Navegador Móvil
- **Historia**: Como Colaborador, quiero fotografiar el anverso y reverso de mi cédula física desde la cámara de mi teléfono con guías visuales en pantalla, para que el sistema procese una imagen nítida sin consumir excesivos datos móviles.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Captura asistida con visor rectangular
    Dado que el colaborador está en el Paso 1 del onboarding
    Cuando se activa la cámara del dispositivo móvil
    Entonces se superpone un recuadro guía con relación de aspecto 85.6mm x 53.98mm (estándar CR80)
    Y la interfaz indica centrar el anverso del documento evitando brillos y sombras.

  Escenario: Normalización y compresión en Canvas HTML5
    Dado que el usuario toma o confirma la fotografía de su cédula
    Cuando el navegador captura el fotograma en alta resolución
    Entonces se escala dinámicamente a un ancho máximo de 1,200 píxeles
    Y se comprime en formato WebP/JPEG con calidad 0.85 garantizando un peso de archivo menor o igual a 300 KB
    Y se transmite en Base64 o Multipart a la API de inferencia.
  ```

#### HU-04: Extracción OCR, Parser Regex y Validación Módulo 10 JCE
- **Historia**: Como Sistema, quiero extraer los caracteres del documento mediante un proxy Cloud OCR liviano y validar la integridad matemática de la cédula mediante el algoritmo oficial Módulo 10, para rechazar documentos adulterados o números erróneos.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 8 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Extracción exitosa y verificación de dígito validador
    Dado que la imagen comprimida llega al endpoint "POST /api/onboarding/[token]/ocr"
    Cuando el servicio procesa el texto con el parser regex "^(?:(?<serie>\d{3})-?(?<secuencia>\d{7})-?(?<verificador>\d{1}))|\b(?<cedula>\d{11})\b$"
    Y ejecuta la función "validateCedulaDominicana(cedula)" aplicando ponderación [1,2,1,2,1,2,1,2,1,2] Módulo 10
    Entonces si el dígito verificador coincide exactamente con el residuo del cálculo
    Y descarta números fraudulentos con 11 dígitos idénticos (ej. 00000000000)
    Y retorna HTTP 200 con el objeto normalizado { cedula: "402-XXXXXXX-X", nombres, apellidos, fechaNacimiento, esValida: true }.

  Escenario: Detección de cédula inválida por Módulo 10
    Dado que el documento extraído posee un dígito verificador matemáticamente inconsistente
    Cuando la función "validateCedulaDominicana" evalúa el string
    Entonces retorna "esValida: false" con código "INVALID_CEDULA_CHECKSUM"
    Y la API notifica la discrepancia sugiriendo reintentar la captura o verificar los datos.
  ```

#### HU-05: Interfaz de Revisión y Corrección Asistida en UI
- **Historia**: Como Colaborador, quiero ver los datos extraídos de mi cédula en un formulario editable de confirmación rápida, para corregir fácilmente cualquier caracter que el OCR no haya leído a la perfección.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 3 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Confirmación de datos extraídos con 1 toque
    Dado que el OCR procesó la cédula con éxito
    Cuando el colaborador pasa a la pantalla de confirmación
    Entonces los campos Nombres, Apellidos y Cédula aparecen precargados y editables
    Y el campo Cédula aplica una máscara automática "000-0000000-0"
    Y un indicador visual verde confirma "Cédula dominicana verificada por JCE"
    Y al pulsar "Continuar" valida que ningún campo obligatorio esté vacío.
  ```

---

### Épica 3: Captura Biométrica Facial y Expediente RRHH
**Objetivo**: Enrolar la plantilla biométrica del colaborador mediante selfie interactiva con prueba de vida pasiva, protegiendo los datos bajo cifrado AES-256-GCM conforme a la Ley 172-13, y crear el repositorio documental seguro de RRHH `[Seguro]`.

#### HU-06: Consentimiento Informado de Datos Biométricos (Ley 172-13)
- **Historia**: Como Colaborador, quiero revisar y aceptar de manera explícita los términos de tratamiento de mis datos personales y biométricos bajo la Ley 172-13, para tener plena certeza jurídica sobre el uso de mi imagen.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 3 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Aceptación obligatoria de política de privacidad
    Dado que el colaborador llega a la sección de validación facial
    Cuando se presenta la cláusula de consentimiento de la Ley 172-13 sobre protección de datos biométricos
    Entonces el botón de "Habilitar Cámara y Continuar" permanece deshabilitado hasta que marque la casilla de aceptación expresa
    Y se registra en base de datos la marca de tiempo "consentGivenAt: ISO8601" y la dirección IP del colaborador.
  ```

#### HU-07: Selfie con Liveness Pasivo y Extracción de Vector Facial Cifrado
- **Historia**: Como Sistema, quiero capturar una fotografía de rostro asegurando que corresponde a una persona viva (sin fotos estáticas ni pantallas) y derivar un vector facial descriptor cifrado con AES-256-GCM, para posibilitar el marcaje biométrico seguro en terminales.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 8 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Captura biométrica con verificación de liveness pasivo
    Dado que la cámara frontal del colaborador se activa con la máscara ovalada en pantalla
    Cuando el motor biométrico en cliente detecta presencia de rostro único, alineación neutra y micro-parpadeo o variación natural
    Entonces captura la imagen del selfie con ratio de confianza mayor al 85%
    Y computa el descriptor biométrico facial de 128 o 512 dimensiones
    Y antes de persistirlo en base de datos, el servidor lo cifra mediante AES-256-GCM utilizando la clave secreta institucional
    Y almacena el vector cifrado, IV y authTag en la columna "Collaborator.biometricData".

  Escenario: Rechazo de intento de spoofing o rostro no detectado
    Dado que el usuario coloca una fotografía impresa o hay más de un rostro frente al lente
    Cuando el detector analiza los fotogramas
    Entonces bloquea la captura emitiendo la advertencia "Por favor colócate frente a la cámara en un espacio iluminado sin fotos ni intermediarios"
    Y no permite avanzar hasta superar el umbral mínimo de calidad biométrica.
  ```

#### HU-08: Expediente Digital de RRHH y Visualización con Signed URLs (15 min)
- **Historia**: Como Administrador de RRHH, quiero visualizar los documentos adjuntos (fotos de cédula, foto de perfil) desde el expediente del colaborador en la plataforma mediante enlaces firmados temporales de 15 minutos, para garantizar máxima privacidad y evitar filtraciones de URLs públicas.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Almacenamiento seguro en bucket privado
    Dado que el colaborador completa su onboarding
    Cuando se guardan los archivos de la cédula y la selfie de perfil
    Entonces se almacenan en un bucket privado de Cloud Storage (Supabase Storage) en la ruta protegida "/tenant-{id}/collaborators/{id}/"
    Y se registran registros en la tabla "CollaboratorDocument" con metadatos y estado "VERIFIED".

  Escenario: Generación de enlace de lectura efímero (Signed URL)
    Dado que el Administrador de RRHH abre el drawer de detalle de un colaborador en "/admin/colaboradores"
    Cuando pulsa la pestaña "Documentos y Cédula"
    Entonces el backend genera una URL firmada con firma criptográfica HMAC y expiración estricta de 900 segundos (15 minutos)
    Y la imagen se renderiza en el visor privado
    Y al expirar los 15 minutos, cualquier solicitud a dicha URL es rechazada por el storage con error 403 Forbidden.
  ```

---

### Épica 4: Enrolamiento de Terminales Kiosco por OTP
**Objetivo**: Permitir a supervisores y gerentes de sucursal vincular tablets o terminales físicos compartidos mediante un código numérico efímero de 6 dígitos (TTL 10 min), sin exponer credenciales administrativas `[Seguro]`.

#### HU-09: Generación de Desafío OTP de 6 Dígitos desde el Panel Central
- **Historia**: Como Administrador o Gerente de Sucursal, quiero generar un código numérico de 6 dígitos desde el panel de dispositivos para autorizar una nueva terminal física en una sucursal específica con vigencia de 10 minutos.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Creación de desafío OTP con hash seguro
    Dado que el Administrador accede a "/admin/dispositivos" y pulsa "Vincular Quiosco por OTP"
    Cuando selecciona la sucursal de destino y confirma la solicitud
    Entonces el sistema genera un código criptográfico de 6 dígitos numéricos (ej. "482910")
    Y almacena en la tabla "KioskChallenge" únicamente el hash digest SHA-256 del OTP junto al "branchId" y "expiresAt = now() + 10 min"
    Y muestra el código en pantalla grande con un contador regresivo visual de 10:00 minutos.

  Escenario: Caducidad del desafío OTP
    Dado que transcurren los 10 minutos sin que el código sea ingresado en la terminal
    Cuando el temporizador llega a 00:00
    Entonces el desafío se marca automáticamente como expirado
    Y cualquier intento posterior de canje con dicho código devuelve HTTP 410 "OTP_EXPIRED".
  ```

#### HU-10: Canje de OTP en Terminal Quiosco y Emisión de Cookie Segura
- **Historia**: Como Operador o Supervisor de Sucursal, quiero digitar el código de 6 dígitos en la pantalla de la tablet del quiosco para dejar la terminal autorizada de manera permanente y lista para recibir marcajes de asistencia.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Enrolamiento exitoso de la terminal
    Dado que una tablet abre la ruta "/kiosk/pair"
    Cuando el operador digita el código de 6 dígitos correcto
    Entonces el endpoint "POST /api/devices/otp/verify" valida el hash SHA-256 del OTP y verifica que no esté usado ni expirado
    Y crea o vincula el registro "Device" asignándolo a la sucursal correspondiente
    Y emite una cookie HTTP-only segura "checkin_kiosk_session" con token de dispositivo firmado y expiración a 365 días
    Y redirige automáticamente a la pantalla de marcaje colectivo "/kiosk" en modo pantalla completa.

  Escenario: Bloqueo por intentos fallidos reiterados
    Dado que se ingresa un código erróneo en la terminal
    Cuando se acumulan 5 intentos fallidos consecutivos desde la misma dirección IP
    Entonces el sistema bloquea temporalmente las solicitudes de esa IP por 15 minutos con HTTP 429 "TOO_MANY_REQUESTS"
    Y notifica al panel administrativo sobre el intento de enrolamiento sospechoso.
  ```

---

### Épica 5: Evolución Semántica del Módulo 'Colaboradores'
**Objetivo**: Migrar de forma transparente la terminología y experiencia de usuario desde el concepto legado de "Empleados" hacia el estándar corporativo moderno de "Colaboradores" (`/admin/colaboradores`), garantizando cero downtime en base de datos mediante el mapeo `model Collaborator { @@map("Employee") }` `[Seguro]`.

#### HU-11: Mapeo de Abstracción en Capa de Datos Prisma (Cero Downtime)
- **Historia**: Como Arquitecto de Software y Desarrollador Backend, quiero que el ORM Prisma exponga el modelo `Collaborator` mapeado a la tabla física `"Employee"`, para desacoplar el dominio del código sin romper las relaciones con las 9 tablas dependientes ni alterar la base de datos de producción.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Generación y compatibilidad de Prisma Client
    Dado que el esquema "schema.prisma" declara "model Collaborator { ... @@map("Employee") }"
    Cuando se ejecuta "npx prisma generate"
    Entonces el cliente genera todos los métodos "prisma.collaborator.findMany", "create", "update"
    Y las consultas SQL emitidas siguen operando sobre la tabla física "Employee"
    Y la suite completa de 1,507 pruebas unitarias e integración se ejecuta y aprueba al 100% sin regresiones.
  ```

#### HU-12: Redirección y Ruteo Semántico `/admin/colaboradores`
- **Historia**: Como Administrador de RRHH, quiero acceder a la URL amigable `/admin/colaboradores` y contar con redirecciones automáticas desde las rutas legacy `/admin/empleados`, para mantener continuidad operativa y marcadores de navegador sin errores 404.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 3 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Navegación y redirección permanente
    Dado que un usuario ingresa a la URL legacy "/admin/empleados" o "/admin/empleados/[id]"
    Cuando el router de Next.js procesa la petición
    Entonces emite un redirect HTTP 308 permanente hacia "/admin/colaboradores" o "/admin/colaboradores/[id]"
    Y preserva todos los parámetros de búsqueda en la query string (?search, ?branch, ?page).
  ```

#### HU-13: Tabla de Alta Densidad, Filtros Rápidos y Drawers de Detalle
- **Historia**: Como Administrador de RRHH, quiero visualizar la nómina completa en una tabla interactiva de alta densidad con filtros por sucursal, estado de onboarding y búsqueda en tiempo real, abriendo el expediente completo en un drawer lateral sin perder mi contexto de trabajo.
- **Prioridad MoSCoW**: Must Have
- **Story Points**: 5 SP
- **Criterios de Aceptación (Gherkin)**:
  ```gherkin
  Escenario: Filtrado dinámico y renderizado de alta densidad
    Dado que el administrador consulta la tabla en "/admin/colaboradores"
    Cuando escribe un nombre, cédula o código en el buscador o selecciona una sucursal
    Entonces la lista se filtra en menos de 100 ms mostrando badges de estado ("Activo", "Onboarding Pendiente", "Biometría Lista")
    Y muestra avatares de perfil con miniaturas optimizadas.

  Escenario: Apertura de expediente en Drawer lateral
    Dado que el usuario hace clic sobre una fila de la tabla
    Cuando se activa la acción de detalle
    Entonces se desliza un drawer lateral desde el borde derecho con pestañas: "Datos Generales", "Biometría y Cédula", "Turnos y Horarios", "Historial de Asistencia"
    Y permite realizar cambios o revocar accesos sin recargar la página.
  ```

---

## 3. Matriz de Priorización MoSCoW y Story Points

| ID | Historia de Usuario | Épica | Prioridad MoSCoW | Story Points | Certeza |
|:---|:---|:---:|:---:|:---:|:---:|
| **HU-01** | Generación y Despacho de Invitación Digital (SHA-256 TTL 48h) | Épica 1 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-02** | Validación y Canje Idempotente del Token de Onboarding | Épica 1 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-03** | Captura y Preprocesamiento de Cédula en Navegador Móvil | Épica 2 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-04** | Extracción OCR, Parser Regex y Validación Módulo 10 JCE | Épica 2 | **Must Have** | 8 SP | `[Seguro]` |
| **HU-05** | Interfaz de Revisión y Corrección Asistida en UI | Épica 2 | **Must Have** | 3 SP | `[Seguro]` |
| **HU-06** | Consentimiento Informado de Datos Biométricos (Ley 172-13) | Épica 3 | **Must Have** | 3 SP | `[Seguro]` |
| **HU-07** | Selfie con Liveness Pasivo y Extracción de Vector Cifrado (AES-256-GCM) | Épica 3 | **Must Have** | 8 SP | `[Seguro]` |
| **HU-08** | Expediente Digital de RRHH y Visualización con Signed URLs (15 min) | Épica 3 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-09** | Generación de Desafío OTP de 6 Dígitos desde el Panel Central | Épica 4 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-10** | Canje de OTP en Terminal Quiosco y Emisión de Cookie Segura | Épica 4 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-11** | Mapeo de Abstracción en Capa de Datos Prisma (`@@map("Employee")`) | Épica 5 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-12** | Redirección y Ruteo Semántico `/admin/colaboradores` | Épica 5 | **Must Have** | 3 SP | `[Seguro]` |
| **HU-13** | Tabla de Alta Densidad, Filtros Rápidos y Drawers de Detalle | Épica 5 | **Must Have** | 5 SP | `[Seguro]` |
| **HU-14** | Notificación Automatizada vía WhatsApp Business Cloud API | Épica 1 | **Should Have** | 5 SP | `[Probable]` |
| **HU-15** | Exportación de Expediente de RRHH en Formato PDF Certificado | Épica 3 | **Could Have** | 3 SP | `[Probable]` |
| **HU-16** | Reenrolamiento Biométrico Autónomo sin Intervención de RRHH | Épica 3 | **Won't Have** (Esta iteración) | 5 SP | `[Seguro]` |

**Total Esfuerzo Comprometido (Must Have)**: 60 Story Points.

---

## 4. Secuenciación de Sprints

### Sprint 1: Fundación de Datos, Enrolamiento OTP Kiosco y Evolución Semántica
- **Objetivo del Sprint**: Habilitar el módulo semántico `/admin/colaboradores` con Prisma ORM mapeado a `"Employee"` sin tocar la estructura física de la base de datos, implementar la tabla de alta densidad y desplegar el sistema de enrolamiento de terminales quiosco por OTP de 6 dígitos `[Seguro]`.
- **Historias Incluidas**:
  - `HU-11`: Mapeo de Abstracción en Capa de Datos Prisma (`@@map("Employee")`) [5 SP]
  - `HU-12`: Redirección y Ruteo Semántico `/admin/colaboradores` [3 SP]
  - `HU-13`: Tabla de Alta Densidad, Filtros Rápidos y Drawers de Detalle [5 SP]
  - `HU-09`: Generación de Desafío OTP de 6 Dígitos desde el Panel Central [5 SP]
  - `HU-10`: Canje de OTP en Terminal Quiosco y Emisión de Cookie Segura [5 SP]
- **Capacidad Total**: 23 Story Points.
- **Entregable Clave**: Panel de colaboradores plenamente operativo y tablets sucursales enlazadas por código de 6 dígitos en menos de 30 segundos.

### Sprint 2: Motor de OCR Cédula Dominicana y Flujo de Auto-Onboarding
- **Objetivo del Sprint**: Construir la infraestructura de invitaciones efímeras (SHA-256 TTL 48h) y el micro-conector de inferencia OCR para Cédula Dominicana con validación matemática Módulo 10 y corrección asistida en interfaz móvil `[Seguro]`.
- **Historias Incluidas**:
  - `HU-01`: Generación y Despacho de Invitación Digital [5 SP]
  - `HU-02`: Validación y Canje Idempotente del Token de Onboarding [5 SP]
  - `HU-03`: Captura y Preprocesamiento de Cédula en Navegador Móvil [5 SP]
  - `HU-04`: Extracción OCR, Parser Regex y Validación Módulo 10 JCE [8 SP]
  - `HU-05`: Interfaz de Revisión y Corrección Asistida en UI [3 SP]
- **Capacidad Total**: 26 Story Points.
- **Entregable Clave**: Enlace de onboarding funcional en smartphone que extrae y valida la cédula en menos de 2.5 segundos con confirmación del colaborador.

### Sprint 3: Biometría Facial Ley 172-13, Expediente Seguro e Integración E2E
- **Objetivo del Sprint**: Completar el proceso biométrico con detección de liveness pasivo y cifrado AES-256-GCM, formalizar el consentimiento legal Ley 172-13, asegurar el almacenamiento de documentos con signed URLs (15 min) y ejecutar pruebas E2E integrales de marcaje en quiosco `[Seguro]`.
- **Historias Incluidas**:
  - `HU-06`: Consentimiento Informado de Datos Biométricos (Ley 172-13) [3 SP]
  - `HU-07`: Selfie con Liveness Pasivo y Extracción de Vector Cifrado [8 SP]
  - `HU-08`: Expediente Digital de RRHH y Visualización con Signed URLs (15 min) [5 SP]
  - Integración End-to-End: Verificación de marcaje en Quiosco Enrolado por OTP utilizando el nuevo colaborador auto-enrolado.
- **Capacidad Total**: 16 Story Points.
- **Entregable Clave**: Flujo completo de punta a punta: Invitación -> OCR Cédula -> Selfie Biométrica -> Alta en Nómina -> Marcaje en Quiosco en < 3.5 segundos.

---

## 5. Definition of Done (DoD) Estricto de la Iniciativa

Para que cualquier Historia de Usuario se considere formalmente terminada, debe cumplir sin excepción:
1. **Calidad de Código**: 100% de cumplimiento con ESLint y TypeScript sin supresiones artificiales (`@ts-ignore` o `any` injustificado) `[Seguro]`.
2. **Cobertura de Pruebas Automatizadas**:
   - Pruebas unitarias de lógica crítica (Módulo 10, hash SHA-256 de tokens, cifrado AES-256-GCM, expiración TTL) con cobertura mínima del 90% `[Seguro]`.
   - Pruebas de integración de endpoints API (`/api/collaborators/invite`, `/api/devices/otp/verify`, `/api/onboarding/[token]/complete`) pasando en verde `[Seguro]`.
   - Cero regresiones en los 1,507 tests del proyecto base.
3. **Seguridad y Criptografía**:
   - Cero almacenamiento de tokens o códigos OTP en texto claro (únicamente digest SHA-256) `[Seguro]`.
   - Cifrado autenticado AES-256-GCM para vectores biométricos en base de datos `[Seguro]`.
   - Signed URLs temporales con TTL máximo de 15 minutos (900 s) para documentos de identidad `[Seguro]`.
4. **Experiencia de Usuario y Accesibilidad**:
   - Navegación responsive mobile-first adaptada a pantallas desde 360 px de ancho `[Seguro]`.
   - Soporte estricto para teclado, foco accesible y retroalimentación visual clara ante errores `[Seguro]`.
5. **Aprobación de QA y Code Review**: Certificación formal por el QA Engineer y Code Reviewer antes de fusionar a la rama `development`.

---

## 6. Fuera de Alcance (Exclusiones de esta Fase)

1. Enrolamiento biométrico de huellas dactilares o escaneo de iris (foco 100% en biometría facial y cédula física) `[Seguro]`.
2. Integración de API directa gubernamental con el padrón de la Junta Central Electoral (JCE) en tiempo real (requiere autorización institucional de Estado dominicano) `[Seguro]`.
3. Dispersión bancaria host-to-host sin archivos TXT `[Seguro]`.
4. Reenrolamiento biométrico desatendido por parte del empleado sin autorización de RRHH `[Seguro]`.

---

## 7. Métricas de Éxito Cuantitativas

| Métrica | Situación Base | Meta con la Iniciativa | Método de Verificación | Certeza |
|:---|:---:|:---:|:---|:---:|
| **Tiempo de onboarding por colaborador** | 15 - 25 min (manual por RRHH) | $\le$ 3 minutos (auto-servicio) | Telemetría en `/onboarding/[token]` | `[Seguro]` |
| **Tasa de extracción exitosa OCR de Cédula** | 0% (manual) | $\ge$ 92% en primer intento | Logs del conector Cloud OCR | `[Probable]` |
| **Tiempo de vinculación de terminal Quiosco** | 3 - 5 min (configuración técnica) | $\le$ 30 segundos (OTP 6 dígitos) | Cronometraje en prueba asistida | `[Seguro]` |
| **Regresiones en marcajes y nómina legacy** | 0 incidentes | 0 incidentes (1,507 tests OK) | Suite Vitest en CI/CD | `[Seguro]` |
| **Cumplimiento legal Ley 172-13** | Parcial | 100% con consentimientos registrados | Auditoría en base de datos | `[Seguro]` |

---

## 8. Preguntas Abiertas de Negocio

1. **Proveedor Cloud de OCR Primario**: ¿Se utilizará Google Cloud Vision API Document Text Detection o AWS Textract para el parser de documentos dominicanos en la cuenta corporativa activa? `[Especulando]`
2. **Canal de Envío SMS/WhatsApp**: ¿Se provisionará Twilio / WhatsApp Business Cloud API para el despacho automático de links, o inicialmente el Administrador copiará el enlace directo al portapapeles para enviarlo por WhatsApp manual? `[Probable]`
3. **Retención de Fotos de Cédula**: ¿Las fotos de anverso y reverso de cédula deben conservarse permanentemente en el storage cifrado o eliminarse una vez el colaborador es verificado por RRHH? `[Especulando]`

---

Spec lista para aprobación del dueño.
