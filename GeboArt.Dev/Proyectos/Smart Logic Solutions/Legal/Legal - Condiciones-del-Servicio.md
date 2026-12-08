---
tags: [smart-logic-solutions, legal]
tipo: legal
estado: BORRADOR (pendiente de revision del dueño y revision legal)
fecha: 2026-12-07
---

# Legal - Condiciones del Servicio (SLS)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

> **NOTA PARA EL DUEÑO (no publicar):** este texto es un borrador redactado a partir de la Política de Privacidad publicada y de la documentación interna del proyecto. **No sustituye la revisión de un abogado**. Todo lo marcado `[CONFIRMAR: ...]` son datos que no se pudieron verificar en las fuentes y deben completarse o eliminarse antes de publicar. Esta nota y los marcadores deben quitarse del HTML final. Fuentes: `CapaPresentacionAdmin/politicas-de-privacidad/index.html` (razón social, contacto, dirección), Spec WhatsApp-Envio-Automatico (plantillas, opt-out aún no implementado).

---

# CONDICIONES DEL SERVICIO DE LA PLATAFORMA Y BOT DE WHATSAPP
**SMART LOGISTIC SOLUTION M&D SRL (SLS)**

**Última actualización:** 07 de diciembre de 2026

## 1. IDENTIFICACIÓN DEL PRESTADOR Y ACEPTACIÓN

1.1. Estas Condiciones del Servicio (en adelante, las "Condiciones") regulan el acceso y uso de la plataforma de logística y entregas de SMART LOGISTIC SOLUTION M&D SRL (en adelante, "SLS", "nosotros" o "la empresa"), incluido su panel web, su API y las comunicaciones enviadas por WhatsApp.

1.2. Datos del prestador:
- Razón social: SMART LOGISTIC SOLUTION M&D SRL.
- RNC: 133-64566-1.
- Domicilio: Calle Presidente Vasquez #29, Ens. Ozama, Santo Domingo Este, República Dominicana.
- Correo de contacto: contacto@slsrd.com.
- Teléfono: +1-849-571-0999.
- Sitio web de la plataforma: https://slsrd.com

1.3. Al crear una cuenta, usar la plataforma, usar la API o recibir mensajes de SLS a través de WhatsApp, usted declara haber leído y aceptado estas Condiciones. Si no está de acuerdo, no debe usar el servicio.

1.4. Quien acepte en nombre de una empresa declara tener autoridad para obligarla.

## 2. DESCRIPCIÓN DEL SERVICIO Y TIPOS DE USUARIO

2.1. SLS presta servicios de logística y entrega de paquetes y mercancía en la República Dominicana, y opera una plataforma tecnológica para gestionar facturas o pedidos, asignar entregas, dar seguimiento al estado de los envíos, calcular anticipos y liquidaciones y comunicarse con los destinatarios.

2.2. La plataforma reconoce los siguientes tipos de usuario:
- **Empresas clientes:** negocios que registran facturas o pedidos para que SLS los entregue, consultan su estado y su información de liquidaciones y anticipos, y pueden integrar sus sistemas mediante un token de API.
- **Mensajeros:** personas autorizadas por SLS que realizan la entrega física y registran su resultado.
- **Personal interno de SLS:** administra la operación, las empresas, los mensajeros, las liquidaciones y la facturación.
- **Destinatarios finales:** personas que reciben un paquete y a quienes SLS contacta por WhatsApp para coordinar la entrega. No necesitan cuenta en la plataforma.

2.3. Las funciones disponibles para cada usuario dependen de su rol y pueden cambiar con el tiempo.

## 3. CUENTAS, CREDENCIALES Y TOKENS DE API

3.1. El acceso a la plataforma se hace mediante cuenta personal o invitación enviada por SLS. Los datos de registro deben ser verdaderos y mantenerse actualizados.

3.2. Cada usuario es responsable de custodiar su contraseña, sus enlaces de activación y, en el caso de las empresas, su token de API. No deben compartirse con personas no autorizadas ni incluirse en código, repositorios o sitios públicos.

3.3. Toda acción realizada con una cuenta o token se presume realizada por su titular. El titular debe avisar a SLS sin demora si sospecha de uso no autorizado, para que SLS pueda bloquear o regenerar la credencial.

3.4. El token de API solo puede usarse para registrar y consultar información de la propia empresa. Está prohibido usarlo para acceder a datos de otras empresas, saturar el servicio o eludir controles de seguridad.

3.5. SLS puede suspender o revocar cuentas y tokens, de forma temporal o definitiva, ante uso indebido, sospecha razonable de acceso no autorizado, incumplimiento de estas Condiciones o del acuerdo comercial, falta de pago o requerimiento de autoridad competente.

## 4. OBLIGACIONES DE LAS EMPRESAS CLIENTES

Las empresas clientes se obligan a:
- a) Proporcionar datos de envío veraces, completos y actualizados (nombre del destinatario, teléfono, dirección y referencias, montos a cobrar cuando aplique).
- b) No enviar mercancía ilegal, peligrosa, robada, falsificada o cuyo transporte esté prohibido o restringido por la ley, ni mercancía que SLS haya indicado expresamente que no transporta. `[CONFIRMAR: lista de mercancía no admitida por SLS, por ejemplo armas, sustancias controladas, perecederos, efectivo u objetos de valor excepcional]`.
- c) Embalar y etiquetar adecuadamente los envíos, salvo que el acuerdo comercial disponga otra cosa.
- d) Contar con el consentimiento o base legal necesaria de sus clientes para que SLS los contacte por teléfono y WhatsApp con la finalidad de coordinar la entrega, y para compartir sus datos con SLS.
- e) Responder por el contenido de las facturas y la información que registren, y por reclamaciones de terceros derivadas de datos o mercancía que hayan entregado a SLS.
- f) Cumplir sus obligaciones fiscales sobre los bienes que venden.

## 5. COMUNICACIONES POR WHATSAPP

5.1. **Finalidad.** SLS envía mensajes a los destinatarios para: coordinar y confirmar la entrega (incluyendo un botón de confirmación), solicitar la ubicación del destinatario cuando sea necesario, informar novedades del envío y, una vez entregado, invitar a responder una breve encuesta de satisfacción. SLS no usa estos datos de contacto para spam ni para publicidad masiva no autorizada, conforme a su Política de privacidad.

5.2. **Canal.** Los mensajes se envían mediante WhatsApp Business Platform (API de Meta Platforms, Inc.). El uso de WhatsApp también se rige por las condiciones y políticas de WhatsApp y Meta, que SLS no controla. SLS no responde por interrupciones, cambios o bloqueos atribuibles a Meta o a WhatsApp.

5.3. **Mensajes automatizados.** Parte de los mensajes se generan automáticamente según el estado del envío. Las respuestas de los destinatarios pueden ser procesadas por el sistema y revisadas por personal de SLS.

5.4. **Cómo darse de baja.** El destinatario puede dejar de recibir mensajes de SLS escribiendo la palabra **BAJA** en el chat de WhatsApp, o solicitándolo por el correo o teléfono de contacto de la sección 10. `[CONFIRMAR: la respuesta automática a "BAJA" aún no está implementada en el sistema (Spec WhatsApp-Envio-Automatico, pregunta abierta P1). Hasta que se implemente, redactar solo como "solicitándolo por correo, teléfono o respondiendo en el chat" y retirar la mención a BAJA.]` Tras una baja, SLS dejará de enviar mensajes de coordinación y encuesta al número afectado `[CONFIRMAR: plazo máximo para aplicar la baja]`, sin perjuicio de que la entrega pueda requerir contacto por otra vía (por ejemplo, llamada del mensajero).

5.5. Las empresas clientes no deben usar la plataforma para enviar a SLS números de personas que hayan pedido no ser contactadas.

## 6. ENTREGAS, PLAZOS, INCIDENCIAS, DEVOLUCIONES Y ANULACIONES

6.1. SLS realizará las entregas en el área de cobertura y con los tiempos establecidos en el acuerdo comercial con cada empresa. Los plazos son estimados y pueden verse afectados por factores fuera del control de SLS (clima, tránsito, seguridad, ausencia o falta de respuesta del destinatario, datos incorrectos, fuerza mayor).

6.2. La entrega se considera realizada cuando el mensajero la registra en la plataforma como entregada, o cuando el destinatario la confirma por los medios habilitados. `[CONFIRMAR: Al momento exacto de la entrega el mensajero entrega fisicamente el paquete y escaneo un codigo QR en presencia del cliente.]`.

6.3. Si la entrega no es posible (destinatario ausente, dirección incorrecta o inexistente, rechazo del paquete), SLS registrará la incidencia y aplicará lo que disponga el acuerdo comercial: reintento, reprogramación, devolución a la empresa u otra medida. Los costos adicionales por reintentos o devoluciones se rigen por dicho acuerdo.

6.4. Las anulaciones o cambios de un envío deben solicitarse a SLS lo antes posible; podrán aceptarse solo si el envío no ha salido a ruta o conforme al acuerdo comercial.

6.5. Las reclamaciones por daño, pérdida o retraso deben comunicarse por escrito a SLS dentro del plazo y con la documentación que indique el acuerdo comercial. `[CONFIRMAR: plazo para reclamar y procedimiento]`.

## 7. PAGOS, ANTICIPOS Y LIQUIDACIONES

7.1. Las tarifas, cargos por servicio, condiciones de cobro contra entrega, anticipos, comisiones, calendario de liquidación y facturación se establecen en el acuerdo comercial con cada empresa. Estas Condiciones no fijan precios.

7.2. La plataforma puede registrar anticipos de la empresa y aplicarlos a cargos de servicio o deudas pendientes, y generar liquidaciones y facturas de los servicios de SLS. La información mostrada en la plataforma es de apoyo; en caso de discrepancia, se resolverá con base en los registros contables de SLS y el acuerdo comercial.

7.3. La empresa debe revisar sus liquidaciones y notificar objeciones dentro del plazo acordado `[CONFIRMAR: plazo de objeción de liquidaciones]`.

7.4. La falta de pago puede dar lugar a suspensión del servicio y a la compensación de los saldos pendientes con montos a favor de la empresa, conforme al acuerdo comercial y a la ley.

7.5. Cada parte es responsable de sus propios impuestos. SLS emite comprobantes fiscales conforme a la normativa dominicana aplicable.

## 8. PROPIEDAD INTELECTUAL, USO ACEPTABLE, DISPONIBILIDAD Y RESPONSABILIDAD

8.1. **Propiedad intelectual.** La plataforma, su código, diseño, marcas y contenidos son de SLS o de sus licenciantes. Estas Condiciones solo otorgan un derecho limitado, personal, no exclusivo e intransferible de uso mientras la cuenta esté activa. Los datos que las empresas registran siguen siendo suyos, y SLS los usa para prestar el servicio.

8.2. **Uso aceptable.** Está prohibido: usar la plataforma con fines ilícitos o fraudulentos; intentar acceder a cuentas o datos ajenos; vulnerar o sobrecargar los sistemas; copiar, descompilar o revender la plataforma; introducir código malicioso; usar el servicio para acosar o enviar mensajes no solicitados.

8.3. **Disponibilidad.** SLS procura mantener la plataforma disponible, pero no garantiza un funcionamiento continuo ni libre de errores. Puede haber interrupciones por mantenimiento, fallos técnicos o fallas de proveedores externos (hosting, correo, Meta/WhatsApp). `[CONFIRMAR: si existe algún compromiso de disponibilidad en el acuerdo comercial]`.

8.4. **Limitación de responsabilidad.** En la máxima medida permitida por la ley, SLS no responde por daños indirectos, lucro cesante o pérdida de oportunidades, ni por hechos atribuibles a la empresa cliente, al destinatario, a terceros, a datos incorrectos o a fuerza mayor. La responsabilidad de SLS por pérdida o daño de mercancía se limita a lo previsto en el acuerdo comercial. `[CONFIRMAR: tope o criterio de indemnización (valor declarado, monto máximo) con asesoría legal]`. Nada de esto limita responsabilidades que la ley no permita limitar.

8.5. **Suspensión y terminación.** SLS puede suspender o terminar el acceso de un usuario por incumplimiento de estas Condiciones o del acuerdo comercial, uso indebido, riesgo de seguridad o requerimiento legal. La empresa puede terminar la relación conforme al acuerdo comercial `[CONFIRMAR: preaviso y forma de terminación]`. Al terminar, se mantienen las obligaciones de pago pendientes, las de confidencialidad y las que por su naturaleza deban subsistir. Los envíos en curso se atenderán conforme al acuerdo comercial.

## 9. PROTECCIÓN DE DATOS

9.1. El tratamiento de datos personales se rige por nuestra [Política de privacidad](/politicas-de-privacidad/index.html), que forma parte de estas Condiciones.

9.2. Las empresas clientes, al registrar datos de sus clientes, declaran que están autorizadas para ello y que los datos son los necesarios para la entrega.

9.3. Para solicitar acceso, rectificación o eliminación de datos personales, o revocar el consentimiento a recibir notificaciones, se debe escribir a los medios de contacto de la sección 10 `[CONFIRMAR: URL de la página pública de "Eliminación de datos" si se crea una; hoy la Política de privacidad solo indica correo o chat]`.

## 10. MODIFICACIONES, LEY APLICABLE, JURISDICCIÓN Y CONTACTO

10.1. **Modificaciones.** SLS puede actualizar estas Condiciones. La versión vigente se publica en esta página con su fecha de última actualización. Los cambios sustanciales se informarán por los canales oficiales o en la propia plataforma. El uso continuado del servicio después del cambio implica su aceptación.

10.2. **Acuerdo comercial.** Si hay conflicto entre estas Condiciones y el acuerdo comercial firmado con una empresa, prevalece el acuerdo comercial en lo que se refiere a esa empresa, salvo en lo relativo a seguridad, uso aceptable y protección de datos.

10.3. **Ley aplicable y jurisdicción.** Estas Condiciones se rigen por las leyes de la República Dominicana. Las controversias se someterán a los tribunales competentes de `[CONFIRMAR: jurisdicción, por ejemplo Santo Domingo Este / Distrito Nacional]`, sin perjuicio de los derechos que la ley reconozca a los consumidores.

10.4. **Nulidad parcial.** Si alguna cláusula fuera declarada inválida, las demás seguirán vigentes.

10.5. **Contacto:**
- Empresa: SMART LOGISTIC SOLUTION M&D SRL
- Correo: contacto@slsrd.com
- Teléfono: +1-849-571-0999
- Domicilio: Calle Presidente Vasquez #29, Ens. Ozama, Santo Domingo Este, República Dominicana.

---

## Anexo para frontend-dev (no publicar)
Ruta sugerida: `CapaPresentacionAdmin/condiciones-del-servicio/index.html`, URL `/condiciones-del-servicio/index.html`, mismo patrón que la política de privacidad (HTML estático con CSS inline, `<Content Include="condiciones-del-servicio\index.html" />` en el .csproj, enlace cruzado en `Views/Acceso/Index.cshtml` junto al de privacidad). Observación: en la política existente los `<link>` de Google Fonts apuntan a `https://googleapis.com/...` (sin `fonts.`), por lo que la fuente Poppins probablemente no carga; no copiar el error (usar `fonts.googleapis.com` y `fonts.gstatic.com`).
