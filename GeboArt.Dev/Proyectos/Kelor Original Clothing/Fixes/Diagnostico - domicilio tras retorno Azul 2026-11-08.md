---
tipo: diagnostico
proyecto: Kelor Original Clothing
fecha: 2026-11-08
estado: causa-runtime-pendiente
---
# Entrega a domicilio tras retorno de AZUL

## Solicitud y alcance
El usuario reporta el error de costo de envío tras volver de AZUL y lo compara con fix/provincia-terminal-intent-azul. La captura muestra subtotal RD$400 y total estimado RD$650; la diferencia RD$250 no acredita tarifa validada. Diagnóstico de lectura, sin pagos, SQL, modificación de código, commits ni despliegues.

## Conclusión
Hay similitud temática (destino y checkout), pero NO está demostrada la misma causa. El texto literal de la captura corresponde a ramas de prepare de AZUL o creación COD en el código local; el callback confirm no lo construye. Hay que identificar la solicitud que produjo el error después del retorno antes de trasladar el parche de envío nacional.

## Evidencia técnica actual
- Frontend limpio, rama fix/provincia-terminal-azul-envio, HEAD 7a2c77d, versión 1.4.3. Backend limpio, rama fix/provincia-terminal-intent-azul, HEAD b8f3c5a, versión 2.0.2. Son checkouts locales; no demuestran versión desplegada.
- CartCheckoutView.tsx:6884 muestra shippingCostError ante respuesta de insertarOrdenDelivery; :7065 ante respuesta prepare; :7170 ante excepción prepare. El literal vive en src/lib/cart-pricing-copy.ts:35.
- Callback de retorno :7342-7382 arma confirmPayload; :7591-7607 usa mensaje de respuesta o toApiErrorMessage. Este último (:1315) no remapea errores de envío.
- Confirm solo recupera borrador de EnvioNacional (src/lib/azul-shipping-payload.ts:79-111). No reenvía zona/destino de entrega a domicilio.
- Prepare domicilio sí envía ZONA/DESTINO originales (:6703-6721) y guarda dirección compuesta. backend CarritoController.cs:4676-4704 arma el snapshot; :4868 valida costo por zona/destino. El confirm no vuelve a llamar a TryResolveDestinationShipping.
- COD usa la misma validación en TiendaController.cs:1957-1978. CheckoutAmounts.cs:127-155 compara descripciones con trim y case-insensitive, requiere zona/destino activos. Su wrapper :171-185 convierte cualquier excepción en false, indistinguible de un destino no encontrado para el cliente.
- Pago_Intent_Web guarda provincia/terminal IDs y dirección del fix anterior, pero no campos específicos ZONA/DESTINO. Esa limitación no prueba que cause este mensaje; domicilio conserva información también en dirección compuesta y confirm no recalcula esta tarifa.

## Comparación con el antecedente
El fix nacional resolvía falta de PROVINCIA_ID/TERMINAL_ID al materializar el pedido después del cobro, persistiendo destino en intent y usando éste como canónico. No basta añadir esos IDs a domicilio: su tarifa usa otro catálogo y el error investigado aparece en otra fase en el checkout actual.
Referencia: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - PROVINCIA_ID retorno Azul]]. Se verificó implementación local actual, sin asumir vigentes los estados históricos de despliegue.

## Perspectivas de negocio y analítica
- strategy-consultant/account-lead: el producto separa COD (Monto a pagar, sin cobro online) de tarjeta AZUL (Monto pagado tras aprobación). Captura no demuestra método seleccionado. Conservar el relato del usuario y reconstruir método real del intento, sin interpretarlo como incompatible.
- data-analyst: el mensaje compartido no identifica endpoint ni estado del cobro. Callback consulta status en ausencia de cliente o timeout, no automáticamente por toda respuesta fallida. No inferir que no hubo cobro a partir del texto.
- El importe del envío visible y la disponibilidad de un destino en UI no prueban que el servidor resolviera el catálogo en la solicitud fallida.

## Propuesta concreta para cerrar causa
1. Identificar la transacción por OrderNumber y hora del intento, sin registrar AuthHash, cookies ni datos de tarjeta. Correlacionar confirm, prepare y creación COD; comprobar método seleccionado y cualquier reintento posterior al retorno.
2. Verificar versión desplegada de frontend/backend y respuesta exacta del endpoint que falla.
3. Si falla prepare/COD: comprobar ZONA y DESTINO enviados frente al catálogo activo y errores internos de lectura; distinguir ausencia de coincidencia de excepción de infraestructura.
4. Si falla confirm: revisar intent y temporal/pedido del mismo OrderNumber para demostrar qué dato falta antes de ampliar persistencia de domicilio. Mantener intent como fuente canónica y no aceptar un destino mutable del navegador para una operación cobrada.
5. Crear test de regresión del recorrido demostrado, aplicar parche mínimo y pasar QA y revisión independientes. No replicar por analogía el fix nacional ni reintentar un cobro para investigar.

## Verificación y límites
- Jest focalizado: npm test -- --runInBand __tests__/components/CartCheckoutPriceGuard.test.tsx -t 'C-5|costo de envio|ZONA y DESTINO': 1 suite, 7 tests pasados, 20 omitidos; 5.908 s. Prueba respuestas mock COD y prepare AZUL y payloads, NO reproduce retorno real ni integración BD/pasarela.
- /start --check: Windows, Node v26.13.0, vault D:/EquipoDev-Memoria vía entorno; REST conectada, filesystem autorizado. No creó .tete360-init.json.
- Sin logs de la transacción, consulta BD, prueba Safari ni verificación de cobro. Sin aprobación formal QA/reviewer de solución porque aún no hay parche.
- Persistencia física verificada; no se afirma actualización del índice del grafo.

## Interacción por agente
- /root: AI COO/orquestador.
- /root/diagnostico: architect/backend-dev, inspección y contraste histórico, tests focalizados y consolidación.
- /root/analitica: data-analyst, trazabilidad del retorno y límites de telemetría.
- /root/impacto: strategy-consultant/account-lead, semántica comercial y consecuencias del mensaje.
- QA y code-reviewer quedan para la remediación; no se simula su aprobación.

## Matriz de regresión propuesta por analítica
- Domicilio CARD: prepare → retorno aprobado → confirm, con borrador y sin borrador.
- Domicilio COD: insertarOrdenDelivery, sin redirección AZUL.
- Retorno CARD seguido de cambio a COD y nuevo envío del formulario.
- Zona/destino válido, incompleto y obsoleto. Afirmar endpoint esperado, identidad del intent, ausencia de doble pedido y texto financiero respaldado por estado verificado.
- Tests actuales CartCheckoutPaymentReturnStatus cubren ausencia de cliente, timeout y login; no acreditan este escenario reportado.
- El orquestador consultó si el error aparece automáticamente al volver o después de otro clic; respuesta pendiente al guardar este diagnóstico.

## Aclaración y segunda comprobación: retorno automático
El usuario confirmó que el error aparece AUTOMÁTICAMENTE al volver de AZUL, sin un segundo clic. Esta aclaración sustituye la duda anterior y descarta tratar el caso reportado como un reintento manual.

### Rutas automáticas verificadas
- paymentNotice inicia en null (CartCheckoutView.tsx:2013); no se restaura desde localStorage. La hidratación del draft restaura modalidad, dirección y consentimiento, no ese aviso.
- onProceedToPayment solo está asociado al botón y al efecto priceRetry (:7240). setPriceRetry solo se activa en onConfirmNewTotal (:6057-6066), acción humana de confirmar nuevo total. No se encontró un prepare/COD automático en el efecto de retorno.
- Con azul=declined, el retorno muestra literalmente ResponseMessage/responseMessage/mensaje de la query (:7281-7291).
- Con azul=approved, muestra el mensaje de la API confirm o del error HTTP (:7593-7607). Ninguna de estas rutas traduce por sí misma el error al literal largo de la captura.
- Backend local configura URLs de retorno directo al frontend (CarritoController.cs:5084-5124); no se encontró un handler que traduzca allí el error shipping al literal de la captura.

### Comprobación pública actual de staging
Se leyó sin autenticar https://tiendafrontendtest.kelororiginalclothing.com/es/carrito (HTTP 200), junto con sus scripts públicos, sin ejecutar pagos ni solicitudes transaccionales.
- Asset checkout: /_next/static/chunks/0m5bjz_iclkml.js.
- SHA-256: AED3126B9DA5C0DBFB7FC81DC7DC79F60ED385C54974B07DB9415C2B2BFD5E93.
- Asset de texto: /_next/static/chunks/3za543v5z6cfb.js.
- En el checkout servido se verificaron las mismas tres referencias a shippingCostError (COD, respuesta prepare, excepción prepare) y las mismas ramas de retorno declined/approved. No hay evidencia de una lógica pública actual diferente en esos puntos.
- Esta lectura no identifica la versión exacta usada por el Safari de la captura ni demuestra la versión del backend desplegado.

### Verificación adicional y límite preciso
El agente data-analyst ejecutó CartCheckoutPaymentReturnStatus: 12/12 tests pasados; cubren retornos simulados existentes, no la transacción del usuario. No hubo modificación de código ni nueva prueba con pasarela.

Conclusión actual: la vuelta automática está confirmada por el usuario; la ruta exacta que originó ese literal aún no se puede atribuir con los artefactos disponibles. El código público actual permite mostrar un mensaje recibido en la query o en confirm, pero no se capturaron esos datos de la operación real. No corresponde aplicar el parche nacional ni anunciar una causa raíz confirmada.

Dato operativo siguiente: fecha/hora aproximada y OrderNumber del intento para correlacionar retorno/intent y respuesta real. No solicitar URL completa del callback, AuthHash, cookies ni datos de tarjeta. No reintentar el cobro para investigar. El mensaje de pantalla sigue sin probar que no hubo un cargo.

Hora de registro de la comprobación pública (America/Santo_Domingo): 2026-11-08 10:52:25 -04:00.

## Rectificación vigente: canal de origen aún no confirmado
El usuario reconsideró el relato del reportante: cree que pudo usar «Continuar por WhatsApp» y confundirse respecto a AZUL. Por tanto, el retorno automático de AZUL ya NO se trata como un hecho operativo firme. WhatsApp es una hipótesis del usuario, no una ruta confirmada. Las secciones anteriores conservan la historia del análisis, pero esta rectificación gobierna la conclusión actual.

### Qué ofrece realmente cada canal
**WEB sí admite entrega a domicilio con pago contra entrega en el código actual.**
- src/lib/checkout-modes.ts:66 añade siempre ENTREGA_A_DOMICILIO a las modalidades resueltas, incluso si no viene en configuración pública.
- CartCheckoutView.tsx:3235 habilita la sección de pago para WEB autenticado que no viene de enlace compartido; :9047 muestra los radios COD y CARD al seleccionar domicilio. COD llama insertarOrdenDelivery (:6855), sin pasar por AZUL. CARD prepara el pago AZUL.
- Se verificó que el asset público ya descargado de staging, 0m5bjz_iclkml.js, contiene ese selector COD/CARD y las mismas condiciones de modalidad. Esto es inspección de código servido, no una compra real.

**WhatsApp admite domicilio, pero usa otro recorrido.**
- onSubmitWhatsappFlow registra el contacto/carrito con registrarClienteWhatsappPedido (:6299-6330), recibe el vínculo y abre WhatsApp (:6448 aprox.). No llama insertarOrdenDelivery ni prepararPagoAzul en esa ruta.
- El payload pasa modalidad, DIRECCION, CIUDAD, PROVINCIA y COSTO_ENVIO; el backend CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB (:2123) no recibe ZONA/DESTINO separados y no invoca TryResolveDestinationShipping. No se atribuye a eso el incidente sin evidencia.
- Los errores de este envío se muestran mediante whatsappFeedback (:6350), no mediante el literal shippingCostError usado por prepare/COD.

### Lo que aporta la captura
La captura tiene los tres pasos «Revisión y envío», «Cuenta» y «Pago». CartCheckoutView.tsx:3247-3276 muestra tres pasos para WEB; WHATSAPP muestra únicamente Revisión y envío. Junto con el literal del error en paymentNotice, esto apunta al checkout WEB que estaba visible al capturar. No demuestra el canal inicial si hubo una transición anterior, ni el método de pago seleccionado, ni que se haya visitado AZUL.

### Conclusión vigente y siguiente acción
La evidencia disponible encaja mejor con **WEB, entrega a domicilio, validación del envío al crear orden COD o preparar tarjeta** que con el envío directo por WhatsApp. La premisa «WEB no ofrece contra entrega» no coincide con la implementación actual ni con su bundle público. No trasladar el fix de persistencia nacional ni implementar un supuesto fix WhatsApp todavía.

Para cerrar el incidente, verificar en el intento real el botón final utilizado («Completar orden», «Proceder al pago» o envío por WhatsApp) y el endpoint que respondió. Si fue COD, revisar ZONA/DESTINO contra catálogo activo y errores de consulta de CheckoutAmounts. Si fue prepare CARD, la misma resolución se ejecuta antes de redirigir. Si fue envío WhatsApp, correlacionar el carrito compartido y sus respuestas, pues el flujo directo no produce el literal observado por sí mismo.

No se ejecutaron más pruebas repetidas: los 7 tests focalizados ya pasados cubren COD, payload de zona/destino y el literal; los 12 de retorno cubren simulaciones distintas. Sin código modificado, pagos ni despliegue. No se afirma cargo, ausencia de cargo ni causa raíz del intento real.
