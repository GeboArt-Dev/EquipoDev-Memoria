---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
---

# Spec - Auto-Onboarding con OCR de Cédula Dominicana (Módulo 10 JCE) y Enrolamiento de Quiosco por OTP de 6 Dígitos

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]

---

## 1. Objetivo

Eliminar la carga manual y errores de digitación de datos de identidad en el alta de colaboradores mediante captura fotográfica asistida y validación algorítmica de la Cédula Dominicana (Módulo 10 JCE) en el wizard móvil de bienvenida, y resolver la imposibilidad física de escanear códigos QR en tablets de quiosco empotradas o de baja resolución mediante un mecanismo de enrolamiento alternativo por código OTP numérico de 6 dígitos [Seguro]. Los beneficiarios directos son colaboradores de nuevo ingreso, supervisores de sucursal y administradores de Recursos Humanos en República Dominicana.

---

## 2. Historias de Usuario

- **HU-01 (Must)**: Como Colaborador de nuevo ingreso, quiero capturar fotográficamente el anverso de mi Cédula de Identidad y Electoral dominicana dentro del asistente móvil de bienvenida (`/onboarding/[token]`), para que el sistema procese la imagen vía OCR, verifique su validez matemática y extraiga mis datos biográficos sin necesidad de digitarlos manualmente.
- **HU-02 (Must)**: Como Colaborador de nuevo ingreso, quiero visualizar una pantalla de confirmación asistida con mis datos pre-rellenados y campos editables en un solo toque, para rectificar cualquier discrepancia y avanzar fluidamente hacia la configuración de mi PIN de 4 dígitos, la firma del consentimiento Ley 172-13 y mi primera selfie con prueba de vida pasiva.
- **HU-03 (Must)**: Como Administrador de RRHH o Seguridad, quiero generar desde la pantalla de gestión de dispositivos (`/admin/dispositivos`) un código OTP numérico de 6 dígitos asociado a una sucursal específica con vigencia de 10 minutos (TTL 600 segundos), para autorizar una terminal de quiosco física que no pueda mover su cámara o escanear un código QR.
- **HU-04 (Must)**: Como Supervisor de Sucursal o Técnico instalador, quiero disponer en la pantalla de emparejamiento (`/pair`) de un selector para "Ingresar Código de 6 dígitos" con casillas numéricas segmentadas, para vincular y activar la tablet como quiosco oficial de asistencia de forma instantánea sin requerir lectura visual de QR.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Captura Asistida y Procesamiento OCR con Módulo 10 JCE

```gherkin
Escenario: Extracción OCR exitosa y validación matemática de Cédula Dominicana válida
  Dado que el colaborador accede al wizard móvil en "/onboarding/[token]" con un token válido y no expirado
  Cuando enfoca el anverso de su cédula dominicana y captura la imagen asistida
  Y el cliente envía la imagen comprimida a "POST /api/onboarding/[token]/ocr"
  Entonces el endpoint analiza el documento, extrae "cedula", "firstName", "lastName" y "birthDate"
  Y ejecuta la función de validación Módulo 10 JCE "validateDominicanCedula(cedula)"
  Y al ser el dígito verificador matemáticamente correcto, retorna HTTP 200 con:
    """json
    {
      "ok": true,
      "cedula": "402-XXXXXXX-X",
      "firstName": "JUAN CARLOS",
      "lastName": "PEREZ ROSARIO",
      "birthDate": "1994-08-15",
      "isValid": true
    }
    """

Escenario: Detección de número de cédula con suma de verificación Módulo 10 errónea
  Dado que la imagen capturada presenta un número de cédula legible pero su dígito verificador no coincide según los pesos [1, 2, 1, 2, 1, 2, 1, 2, 1, 2]
  Cuando el endpoint procesa la solicitud
  Entonces retorna HTTP 200 con el payload de datos extraídos indicando "isValid: false"
  Y el frontend despliega una advertencia preventiva en tono ambar: "El número de cédula detectado no supera la validación matemática de la JCE. Por favor verifica el documento físico."
  Y habilita la edición del campo numérico para corrección manual.

Escenario: Imagen ilegible o captura sin documento reconocible
  Dado que el colaborador envía una imagen borrosa, desenfocada o sin presencia de cédula
  Cuando el procesador OCR no logra identificar patrones de documento de identidad dominicano
  Entonces retorna HTTP 422 con código de error "OCR_DOCUMENT_UNREADABLE"
  Y la interfaz ofrece de inmediato el botón "Reintentar Captura" y la opción de contingencia "Completar datos manualmente".
```

### HU-02: Confirmación Asistida en 1 Toque y Continuidad de Wizard

```gherkin
Escenario: Confirmación de datos pre-rellenados y transición al PIN de marcaje
  Dado que el colaborador tiene en pantalla los datos extraídos por el OCR
  Cuando todos los datos son conformes y pulsa el botón principal "Confirmar Datos"
  Entonces el sistema registra temporalmente la información validada en el estado de sesión
  Y avanza inmediatamente al paso 2 del wizard ("Configuración de PIN de 4 dígitos")
  Y permite continuar secuencialmente hacia el paso 3 ("Consentimiento Ley 172-13")
  Y paso 4 ("Primera Selfie con prueba de vida pasiva por luminancia") sin pérdida de información.

Escenario: Edición manual asistida ante inconsistencias ortográficas o de fecha
  Dado que el OCR extrajo un carácter ambiguo en el apellido o fecha de nacimiento
  Cuando el colaborador pulsa sobre el campo editable en pantalla y ajusta el texto
  Y el campo de cédula se formatea en tiempo real con máscara dominicana "000-0000000-0"
  Y pulsa "Confirmar Datos"
  Entonces el sistema valida que ningún campo obligatorio quede vacío
  Y persiste los valores corregidos para el expediente del colaborador.
```

### HU-03: Generación Administrativa de OTP de 6 Dígitos para Quioscos

```gherkin
Escenario: Solicitud de código OTP desde el panel de dispositivos
  Dado que un administrador autenticado con rol "ADMIN" o "MANAGER" se encuentra en "/admin/dispositivos"
  Cuando abre el diálogo de vinculación de terminales, selecciona la sucursal de destino y pulsa "Generar Código OTP (6 Dígitos)"
  Entonces el sistema ejecuta "POST /api/devices/otp/request"
  Y genera un código numérico aleatorio criptoseguro de 6 dígitos (rango 100000 - 999999)
  Y almacena el hash del código con un TTL estricto de 10 minutos (600 segundos) asociado a la sucursal y empresa
  Y responde con HTTP 200 proyectando en pantalla el código formateado con separación visual (ej. "482 · 195")
  Y muestra un contador regresivo visible sincronizado con los 600 segundos de vigencia.

Escenario: Reemplazo o renovación de OTP previo
  Dado que existía un código OTP activo no vencido para la misma sucursal
  Cuando el administrador pulsa "Regenerar Código"
  Entonces el sistema invalida inmediatamente el código anterior
  Y emite uno nuevo con temporizador reiniciado a 10 minutos.
```

### HU-04: Enrolamiento Directo de Quiosco sin Cámara en `/pair`

```gherkin
Escenario: Vinculación exitosa de tablet fija mediante código OTP
  Dado que un supervisor accede a la ruta "/pair" en la tablet fija de sucursal
  Cuando pulsa la pestaña o selector "Ingresar Código de 6 dígitos"
  Y el sistema enfoca automáticamente el primer input de las 6 casillas numéricas segmentadas
  Y el operador digita el código de 6 dígitos generado por el administrador
  Y el cliente envía la petición a "POST /api/devices/otp/verify" con { otp, deviceName: "Quiosco Recepción" }
  Entonces el backend verifica la vigencia y correspondencia del código
  Y registra el dispositivo con tipo "KIOSK", estado "ACTIVE" y sucursal asignada
  Y responde con HTTP 200 estableciendo la cookie HTTP-Only persistente "checkin_kiosk_session"
  Y la tablet redirige automáticamente a la interfaz operativa de marcaje en "/kiosk".

Escenario: Código OTP incorrecto o vencido
  Dado que el operador ingresa un código que no coincide o cuyo tiempo de 10 minutos ha expirado
  Cuando se envía a "POST /api/devices/otp/verify"
  Entonces el servidor responde con HTTP 400 y código "INVALID_OR_EXPIRED_OTP"
  Y la interfaz vacía las casillas segmentadas, enfoca la primera posición y muestra la alerta: "Código inválido o expirado. Solicita un nuevo código al administrador."

Escenario: Protección anti fuerza bruta tras reintentos fallidos
  Dado que se registran 5 intentos consecutivos erróneos de verificación de OTP desde la misma terminal o IP
  Cuando se realiza el sexto intento
  Entonces el endpoint bloquea temporalmente la solicitud respondiendo con HTTP 429 "TOO_MANY_ATTEMPTS"
  Y exige un período de enfriamiento de 15 minutos antes de permitir nuevos intentos.
```

---

## 4. Prioridad MoSCoW

| Historia / Módulo | Prioridad MoSCoW | Justificación de Negocio |
|---|:---:|---|
| **HU-01: Extracción OCR y Módulo 10 JCE** | **Must Have** | Erradica la fricción de digitación y previene adulteración o error en el documento legal primario dominicano. |
| **HU-02: Pantalla de Confirmación Asistida** | **Must Have** | Garantiza la exactitud humana de los datos previos a la configuración de credenciales y biometría. |
| **HU-03: Generación Administrativa de OTP (10 min)** | **Must Have** | Desbloquea la operación de quioscos físicos en sucursales donde la cámara está fija, rota o inaccesible para QR. |
| **HU-04: Enrolamiento por Input Segmentado en `/pair`** | **Must Have** | Permite completar el anclaje de la terminal en menos de 20 segundos sin hardware adicional. |
| **Alertas SMS / WhatsApp con el código OTP al supervisor** | **Could Have** | Despacho automático del OTP al móvil del supervisor en sucursal vía mensajería instantánea. |
| **Lectura del reverso de la cédula y código de barras PDF417** | **Won't Have (Iteración Actual)** | Excluido de la presente entrega; la captura del anverso satisface el 100% de los datos requeridos para el enrolamiento inicial. |
| **Conexión directa por WebService a padrón de la JCE** | **Won't Have** | Fuera de alcance regulatorio; la verificación se fundamenta en la validación algorítmica matemática Módulo 10. |

---

## 5. Fuera de Alcance

1. Integración con APIs gubernamentales privadas o consultas de antecedentes penales en la JCE / Procuraduría General de la República.
2. Escaneo del reverso de la cédula o decodificación de código de barras 2D (PDF417).
3. Modificación del esquema de base de datos relacional para el enrolamiento de quioscos (se reutiliza la arquitectura de sesiones de dispositivo existente `Device` / `DevicePairingSession`).
4. Reenrolamiento biométrico automático desatendido sin supervisión de Recursos Humanos.

---

## 6. Métricas de Éxito

- **Tiempo medio de completitud de onboarding**: Reducción del tiempo de alta del colaborador de $\sim 4.5\text{ minutos}$ a $\le 90\text{ segundos}$ en el 90% de los enrolamientos asistidos.
- **Tasa de precisión en extracción de Cédula y Módulo 10**: $\ge 98.5\%$ de acierto en lecturas de documentos sin deslumbramiento severo.
- **Tasa de éxito en vinculación de quioscos fijos**: $100\%$ de terminales de pared enroladas exitosamente por OTP sin reportes de soporte por incapacidad de escaneo QR.
- **Tiempo de vinculación en `/pair` por OTP**: $\le 20\text{ segundos}$ desde la visualización del código en el panel hasta la activación del quiosco.

---

## 7. Preguntas Abiertas

1. *[Probable]* ¿Se requiere limitar la cantidad máxima de códigos OTP activos simultáneos que una empresa puede generar para una misma sucursal (por ejemplo, máximo 3 OTP concurrentes para despliegues múltiples)?
2. *[Especulando]* En caso de error reiterado del OCR por iluminación deficiente en el móvil del colaborador, ¿se debe permitir omitir la captura fotográfica del documento tras 2 intentos fallidos para pasar directo a carga manual con advertencia de auditoría para RRHH?

---

## 8. Definition of Done (DoD)

- [ ] Especificación funcional revisada y aprobada formalmente por el Dueño del Producto (`GeboArt.Dev`).
- [ ] Endpoints implementados con validación estricta de esquemas:
  - `POST /api/onboarding/[token]/ocr`
  - `POST /api/devices/otp/request`
  - `POST /api/devices/otp/verify`
- [ ] Función algorítmica `validateDominicanCedula` reutilizada y probada con casos límite oficiales de la JCE.
- [ ] Interfaz de captura fotográfica del anverso integrada en el wizard móvil de `/onboarding/[token]` con pre-rellenado y edición en 1 toque.
- [ ] Modal de `/admin/dispositivos` y pantalla `/pair` con soporte para selector de código OTP segmentado de 6 dígitos.
- [ ] Pruebas unitarias y de integración pasando al 100% con cero regresiones en la suite general de pruebas (`vitest`).
- [ ] Directrices Baseline cumplidas: cero clases `dark:`, uso de tokens semánticos CSS y atributos de accesibilidad WCAG 2.1 AA en inputs numéricos.

---
*Spec lista para aprobación del dueño.*
