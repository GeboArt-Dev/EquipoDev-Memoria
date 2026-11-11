---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-08
referencia_planificacion: "[[Planificacion/Historias-de-Usuario-y-Sprints]]"
referencia_sistema: "[[Sistema/ADR-Hibrido]]"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
---

# Spec - Auto-Onboarding, Biometría Facial, Enrolamiento Kiosco OTP y Módulo Colaboradores

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[Planificacion/Historias-de-Usuario-y-Sprints]] · [[Sistema/ADR-Hibrido]]

## 1. Objetivo
Automatizar el alta de colaboradores en CheckIn mediante auto-enrolamiento móvil con extracción OCR de Cédula Dominicana y biometría facial antisuplantación Ley 172-13, junto con el enrolamiento rápido de terminales quiosco por OTP de 6 dígitos y la evolución semántica al módulo `/admin/colaboradores` con cero downtime en base de datos `[Seguro]`. Beneficia a administradores de RRHH, supervisores de sucursal y colaboradores en República Dominicana.

## 2. Historias de Usuario

- **HU-01**: Como Administrador de RRHH, quiero generar y enviar un enlace de invitación con vigencia de 48 horas (hash SHA-256), para que el colaborador inicie su auto-enrolamiento sin carga manual de datos.
- **HU-02**: Como Colaborador invitado, quiero canjear mi invitación de forma idempotente desde el enlace web, para acceder al asistente de bienvenida sin riesgo de reintentos duplicados.
- **HU-03**: Como Colaborador, quiero capturar fotográficamente mi cédula con guías visuales y compresión en Canvas, para procesar una imagen nítida de bajo consumo de datos móviles ($\le 300\text{ KB}$).
- **HU-04**: Como Sistema, quiero extraer datos del documento mediante Cloud OCR y verificar la autenticidad matemática con el algoritmo Módulo 10 de la JCE, para prevenir números adulterados o erróneos.
- **HU-05**: Como Colaborador, quiero confirmar y corregir en un toque los datos extraídos de mi cédula en pantalla, para rectificar cualquier discrepancia antes de continuar.
- **HU-06**: Como Colaborador, quiero otorgar mi consentimiento explícito según la Ley 172-13, para proteger legalmente el tratamiento de mi biometría.
- **HU-07**: Como Sistema, quiero capturar una selfie con liveness pasivo y cifrar el vector biométrico con AES-256-GCM, para posibilitar el marcaje facial seguro sin exponer datos crudos.
- **HU-08**: Como Administrador de RRHH, quiero auditar documentos de colaboradores mediante URLs firmadas con expiración a 15 minutos, para evitar filtraciones en enlaces públicos de storage.
- **HU-09**: Como Administrador, quiero generar un desafío OTP de 6 dígitos numéricos con TTL de 10 minutos (hash SHA-256), para autorizar terminales quiosco sin compartir contraseñas maestras.
- **HU-10**: Como Supervisor de Sucursal, quiero digitar el código de 6 dígitos en la tablet del quiosco, para vincularla a la sucursal y recibir una cookie de sesión permanente `checkin_kiosk_session`.
- **HU-11**: Como Desarrollador Backend, quiero que el ORM Prisma exponga `model Collaborator { @@map("Employee") }`, para evolucionar semánticamente el dominio sin alterar la tabla física ni romper las 9 tablas foráneas existentes.
- **HU-12**: Como Administrador, quiero acceder a la ruta `/admin/colaboradores` con redirección permanente 308 desde `/admin/empleados`, para mantener continuidad sin enlaces rotos.
- **HU-13**: Como Administrador de RRHH, quiero gestionar colaboradores en una tabla de alta densidad con filtros instantáneos y drawer lateral de detalle, para operar ágilmente sin recargar pantalla.

## 3. Criterios de Aceptación (Gherkin)

```gherkin
Escenario: Despacho y canje de invitación digital con token SHA-256
  Dado que RRHH despacha una invitación desde "/admin/colaboradores"
  Cuando el sistema genera un token de 32 bytes y guarda su hash SHA-256 con TTL de 48 horas
  Y el colaborador abre el enlace dentro del plazo
  Entonces el sistema valida el token de forma idempotente en una transacción serializable
  Y si el token ya fue utilizado o venció, responde con HTTP 410 "INVITATION_EXPIRED" o "INVITATION_ALREADY_USED".

Escenario: Extracción OCR y validación matemática Módulo 10
  Dado que el colaborador captura el anverso de su cédula
  Cuando el Canvas la normaliza a ancho máximo de 1200px y la envía a "/api/onboarding/[token]/ocr"
  Entonces el parser regex captura la cédula continua o formateada
  Y evalúa la ponderación [1,2,1,2,1,2,1,2,1,2] Módulo 10
  Y si el dígito validador es correcto, devuelve HTTP 200 con { cedula, nombres, apellidos, esValida: true }
  Y en caso de fallo, alerta con código "INVALID_CEDULA_CHECKSUM".

Escenario: Captura biométrica con liveness pasivo y cifrado AES-256-GCM
  Dado que el colaborador acepta el consentimiento de la Ley 172-13
  Cuando la cámara frontal detecta liveness pasivo y presencia de rostro único
  Entonces genera el descriptor facial y lo envía al backend
  Y el servidor cifra el vector con AES-256-GCM almacenando cipherText, IV y authTag en base de datos
  Y rechaza cualquier intento de suplantación con fotografías impresas o pantallas.

Escenario: Enrolamiento de Quiosco por OTP de 6 dígitos
  Dado que el administrador genera un OTP en "/admin/dispositivos" para una sucursal
  Cuando el supervisor digita el código de 6 dígitos en la tablet "/kiosk/pair" dentro de los 10 minutos
  Entonces el backend compara el hash SHA-256 del OTP
  Y emite la cookie HTTP-only "checkin_kiosk_session" permanente vinculada a la sucursal
  Y tras 5 intentos fallidos bloquea la IP por 15 minutos con HTTP 429.

Escenario: Evolución semántica con mapeo Prisma @@map("Employee")
  Dado que el archivo schema.prisma define "model Collaborator { ... @@map("Employee") }"
  Cuando se compila el proyecto y se ejecutan las pruebas
  Entonces las operaciones de base de datos se ejecutan transparentemente sobre la tabla física "Employee"
  Y las 1,507 pruebas automatizadas pasan en verde al 100%.
```

## 4. Prioridad MoSCoW
- **Must Have**: HU-01, HU-02, HU-03, HU-04, HU-05, HU-06, HU-07, HU-08, HU-09, HU-10, HU-11, HU-12, HU-13 (Pilares troncales de auto-onboarding, OCR, biometría, quiosco y módulo colaboradores).
- **Should Have**: Despacho automático por WhatsApp Business API con plantillas verificadas.
- **Could Have**: Exportación del expediente digital de RRHH a PDF firmado criptográficamente.
- **Won't Have (iteración actual)**: Reenrolamiento biométrico desatendido sin supervisión de RRHH, escaneo de huella digital, y conexión directa a la base de datos de la Junta Central Electoral.

## 5. Fuera de Alcance
- Integración en tiempo real con el padrón electoral de la JCE `[Seguro]`.
- Modificación estructural de la tabla física PostgreSQL `Employee` `[Seguro]`.
- Dispersión bancaria host-to-host `[Seguro]`.

## 6. Métrica de Éxito
- Reducción del tiempo de registro por colaborador de 20 minutos a $\le 3$ minutos `[Seguro]`.
- Tasa de efectividad de lectura OCR de Cédula Dominicana $\ge 92\%$ en primer intento `[Probable]`.
- Tiempo de vinculación de tablets quiosco $\le 30$ segundos por sucursal `[Seguro]`.
- 0 regresiones en marcajes existentes (1,507 tests aprobados al 100%) `[Seguro]`.

## 7. Preguntas Abiertas
1. ¿Cuál cuenta de proveedor Cloud (Google Cloud Vision o AWS Textract) será la predeterminada para el conector OCR en producción? `[Especulando]`
2. ¿Se requiere almacenar indefinidamente las imágenes de cédula o purgar el bucket pasados 30 días del alta confirmada? `[Especulando]`

---

Spec lista para aprobación del dueño.
