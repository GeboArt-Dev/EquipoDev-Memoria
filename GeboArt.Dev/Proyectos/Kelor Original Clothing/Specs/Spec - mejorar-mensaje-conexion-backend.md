---
tags: [kelor, spec]
origen: "docs/specs/mejorar-mensaje-conexion-backend.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Mejora de Mensaje de Conexión y Notificación de Disponibilidad

## Diagnóstico y Calibración Epistémica
- `[Seguro]` El componente actual `frontend/components/ui/BackendAvailabilityBanner.tsx` despliega un mensaje rígido ("Problema de conexion / No pudimos conectar con la tienda...") que no asume con claridad la responsabilidad del inconveniente ni ofrece disculpas formales al cliente.
- `[Seguro]` Actualmente no existe mecanismo para capturar la intención de compra ni el contacto del visitante durante el tiempo de indisponibilidad técnica, perdiendo tráfico transaccional potencial.
- `[Probable]` Si el backend principal está caído, la captura del correo electrónico para notificación requiere una vía de recepción resiliente o desacoplada para garantizar que el registro no falle por la misma caída del backend de datos.
- `[Especulando]` Podría requerirse un correo transaccional con cupón de disculpa para mitigar el impacto comercial de la interrupción.

---

## 1. Objetivo
Transformar la pantalla de caída del backend en un punto de contacto empático y proactivo que pida disculpas explícitas, informe con transparencia que el equipo trabaja en resolver el inconveniente y capture el correo del usuario para avisarle automáticamente cuando la tienda vuelva a operar, preservando la confianza y reduciendo la tasa de rebote definitivo.

---

## 2. Historias de Usuario

### HU-01: Mensaje empático y transparente de inconvenientes técnicos (Must)
**Como** visitante de la tienda online kelororiginalclothing.com,  
**quiero** visualizar un mensaje claro que reconozca los inconvenientes técnicos en proceso activo de solución y ofrezca disculpas por las molestias causadas,  
**para** tener certidumbre sobre el estado del servicio y conservar una percepción positiva de la marca.

### HU-02: Soporte bilingüe en pantalla de indisponibilidad (Must)
**Como** cliente de la tienda navegando en español o en inglés,  
**quiero** leer los mensajes de disculpas, estados de avance y formularios en el idioma activo de mi navegación,  
**para** interactuar fluidamente sin confusión idiomática.

### HU-03: Captura de correo para aviso de restablecimiento (Must)
**Como** comprador interesado en los productos de la tienda,  
**quiero** ingresar mi dirección de correo electrónico en la pantalla de error,  
**para** recibir una alerta automática tan pronto como la tienda y sus productos vuelvan a estar disponibles.

### HU-04: Retroalimentación y validación del formulario de notificación (Must)
**Como** usuario que registra su correo,  
**quiero** recibir validación de formato en tiempo real y confirmación visual inmediata del registro o del error,  
**para** estar seguro de que mi solicitud fue aceptada sin ambigüedades.

### HU-05: Despacho automático de correo al restablecer el servicio (Should)
**Como** usuario suscrito a la alerta de contingencia,  
**quiero** recibir un correo electrónico en mi bandeja de entrada inmediatamente después de que el backend se encuentre operativo,  
**para** reanudar mi experiencia de compra en la tienda.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Mensaje empático y transparente de inconvenientes técnicos
```gherkin
Escenario: Visualización del mensaje de disculpa e inconvenientes en español
  Dado que el frontend detecta que el backend no responde o el healthcheck retorna falla
  Y el idioma activo es "es"
  Cuando se renderiza el banner/pantalla de indisponibilidad
  Entonces el título muestra: "Estamos experimentando inconvenientes"
  Y el cuerpo del mensaje contiene textualmente el reconocimiento de que estamos presentando problemas técnicos, que el equipo está trabajando activamente en su solución y pide disculpas sinceras por las molestias ocasionadas.

Escenario: Acción de verificación periódica y manual
  Dado que la pantalla de indisponibilidad está visible
  Cuando el usuario hace clic en el botón "Reintentar ahora"
  Entonces el sistema ejecuta la verificación de salud del servicio
  Y mantiene informado al usuario del estado ("Verificando...") durante la consulta.
```

### HU-02: Soporte bilingüe en pantalla de indisponibilidad
```gherkin
Escenario: Visualización de textos en inglés
  Dado que el frontend detecta indisponibilidad con idioma activo "en"
  Cuando se renderiza la pantalla de bloqueo
  Entonces el título, el mensaje de disculpas y proceso de resolución, las etiquetas del formulario de correo, el botón de envío y los mensajes de error/éxito se presentan en inglés equivalente.
```

### HU-03 & HU-04: Captura, validación y estados del formulario de correo
```gherkin
Escenario: Validación de correo con formato inválido
  Dado que el usuario está en la pantalla de indisponibilidad
  Cuando ingresa un valor sin formato de correo válido (ejemplo: "juan.perez", "juan@", "@dominio")
  Y presiona el botón para solicitar notificación
  Entonces el formulario no realiza la petición de registro
  Y muestra un mensaje de error accesible indicando que debe ingresar un correo electrónico válido.

Escenario: Registro exitoso de correo electrónico
  Dado que el usuario ingresa un correo con formato válido (ejemplo: "cliente@ejemplo.com")
  Cuando presiona el botón para solicitar notificación
  Entonces el sistema procesa el registro en un tiempo menor a 2000 ms
  Y muestra un mensaje de éxito: "¡Gracias! Te avisaremos por correo en cuanto la tienda esté disponible nuevamente."
  Y el campo de entrada queda inhabilitado o reemplazado por la confirmación para evitar reenvíos accidentales.

Escenario: Falla temporal al registrar el correo
  Dado que el usuario envía un correo válido
  Cuando el canal de registro experimenta un timeout (> 5000 ms) o retorna error
  Entonces se muestra un mensaje de alerta: "No pudimos registrar tu correo en este momento. Por favor, intenta de nuevo."
  Y el botón permite reintentar el envío.

Escenario: Prevención de correos duplicados en el mismo incidente
  Dado que un correo ya fue registrado con éxito durante la sesión de indisponibilidad
  Cuando el usuario intenta ingresar la misma dirección de correo nuevamente
  Entonces el sistema confirma amablemente que la dirección ya se encuentra en la lista de aviso para este incidente.
```

### HU-05: Despacho automático de correo al restablecer el servicio
```gherkin
Escenario: Emisión de notificación tras recuperación confirmada
  Dado que se registraron correos válidos durante una ventana de indisponibilidad
  Cuando el healthcheck del backend responde exitoso y estable durante al menos 2 comprobaciones consecutivas
  Entonces el sistema despacha automáticamente el correo transaccional de "Tienda nuevamente disponible" a cada suscriptor registrado
  Y se marcan dichos registros como notificados para evitar envíos duplicados.
```

---

## 4. Prioridad MoSCoW
- **Must Have (Obligatorio en esta iteración)**:
  - Actualización del copy de error con reconocimiento expreso de inconvenientes, equipo en proceso de solución y disculpas formales al usuario (ES / EN).
  - Componente de captura de correo electrónico (input, validación de formato RFC 5322 básico, botón de acción).
  - Manejo integral de estados visuales: Reposo, Enviando/Cargando, Éxito y Error.
  - Soporte completo multiidioma (`es` y `en`) en todas las cadenas añadidas.
- **Should Have (Deseable de alto impacto)**:
  - Disparador automatizado de correo masivo a los suscriptores cuando se verifique la recuperación del backend.
  - Almacenamiento desacoplado o de contingencia para no depender del backend caído al momento de registrar el correo.
- **Could Have (Opcional si hay holgura)**:
  - Opción de agregar número de WhatsApp para notificación alternativa.
  - Envío de un código de descuento o cortesía en el correo de aviso como compensación comercial.
- **Won't Have (Fuera de esta iteración)**:
  - Panel administrativo visual para ver la lista de correos recolectados.
  - Integración a listas de mercadeo general o campañas promocionales masivas sin consentimiento expreso por separado.
  - Envío de notificaciones por SMS.

---

## 5. Fuera de Alcance
- Modificación del catálogo, checkout o flujos de navegación regulares cuando el backend está online.
- Rediseño estructural total del branding o de la página de error fuera del bloque informativo y formulario.
- Suscripción obligatoria a boletines publicitarios regulares de la marca.

---

## 6. Métricas de Éxito
- **Claridad del mensaje**: 100% de las pantallas de indisponibilidad presentan disculpas y estado de solución en el idioma activo del usuario.
- **Conversión de recuperación**: Al menos un 10% de los usuarios únicos que enfrenten una caída superior a 30 segundos registran su correo para ser notificados.
- **Tiempo de respuesta de registro**: Menos de 1.5 segundos para reflejar la confirmación de registro de correo al usuario.
- **Efectividad de notificación**: Más del 95% de los correos registrados reciben la notificación de regreso en los primeros 5 minutos tras el restablecimiento del backend.

---

## 7. Preguntas Abiertas
1. `[Especulando]` **Infraestructura de almacenamiento de contingencia**: Si el backend principal (API/Base de datos) está caído, ¿dónde se persistirá temporalmente la lista de correos (ej. endpoint serverless en Next.js, tabla ligera en servicio Cloud/Supabase/KV, o proveedor de email directo como Resend/SendGrid)?
2. `[Especulando]` **Confirmación inmediata**: ¿El usuario debe recibir un correo inmediato confirmando que fue suscrito a la alerta ("Hemos anotado tu correo..."), o únicamente el correo final cuando el servicio esté 100% restablecido?
3. `[Probable]` **Incentivo comercial**: ¿El negocio desea incluir un cupón de cortesía (ej. 10% de descuento o envío gratis) en el correo de reanudación para incentivar la compra que se vio frustrada?
4. `[Probable]` **Términos y Privacidad**: ¿Se requiere incluir una leyenda legal breve con enlace a la Política de Privacidad debajo del campo de correo para cumplimiento normativo de tratamiento de datos personales?

---
*Spec lista para aprobación del dueño.*

---
Proyecto: [[KOC]]
