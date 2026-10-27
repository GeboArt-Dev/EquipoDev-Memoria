---
tags: [kelor, spec]
origen: "docs/specs/formato-mensaje-carrito-whatsapp.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Estética y Formato Enriquecido del Mensaje de Carrito Compartido por WhatsApp

## Diagnóstico y Calibración Epistémica
- `[Seguro]` En la versión actual de la tienda (`frontend/components/cart/CartCheckoutView.tsx`), el mensaje generado para compartir el carrito o confirmar el pedido por WhatsApp se ensambla como texto plano sin formato, careciendo de negritas de WhatsApp (`*texto*`), viñetas estilizadas, separadores visuales o jerarquía clara entre productos, subtotales y enlace interactivo.
- `[Seguro]` Existen dos flujos independientes en el checkout donde se construye el mensaje: `sharePayload` (utilizado al compartir por WhatsApp o correo) y `onSubmitWhatsappFlow` (utilizado al registrar el contacto y transferir al cliente a la conversación del asesor asignado).
- `[Seguro]` El sistema cuenta con arquitectura multilenguaje (español `es` e inglés `en`) y el mensaje debe internacionalizarse completamente respetando las etiquetas del diccionario y configuración regional.
- `[Probable]` La falta de formato visual y distinción de marca en el mensaje de WhatsApp reduce la percepción de sofisticación de la boutique Kelor y dificulta la lectura rápida del pedido por parte del asesor comercial y del comprador.
- `[Especulando]` Una estructura visualmente atractiva con desglose transparente de prendas y descuentos reduce en al menos un 15% las aclaraciones previas del cliente al iniciar el chat con el asesor de ventas.

---

## 1. Objetivo
Transformar el mensaje de texto generado para compartir y finalizar carritos por WhatsApp en una plantilla enriquecida, estructurada y de alto impacto visual acorde a la identidad boutique de Kelor, incorporando formato nativo de WhatsApp (negritas, viñetas, separadores limpios, desglose claro de prendas, cupones, subtotales y total destacado), con soporte bilingüe (español e inglés) y compatibilidad total con enlaces de asesor y tokens de seguridad preexistentes.

---

## 2. Historias de Usuario

### HU-01: Formato enriquecido y estructura visual del mensaje (Must)
**Como** cliente o asesor de Kelor que recibe el carrito por WhatsApp,  
**quiero** visualizar un mensaje organizado con negritas en datos clave, separadores limpios y emojis sutiles de boutique,  
**para** comprender rápidamente el resumen de mi compra con una presentación elegante y profesional.

### HU-02: Desglose claro de prendas y variantes (Must)
**Como** asesor comercial de WhatsApp,  
**quiero** ver en el mensaje cada prenda con su cantidad, nombre destacado, variante (color y talla) y monto subtotal por renglón,  
**para** verificar existencias en inventario de forma inmediata sin margen de error.

### HU-03: Bloque financiero transparente con cupones y envío (Must)
**Como** comprador de la tienda online,  
**quiero** que el mensaje desglose claramente el subtotal de artículos, el descuento por cupón (si aplica), el costo de envío o su condición de gratuidad y el total final destacado,  
**para** tener total transparencia sobre los montos acordados antes de coordinar el pago.

### HU-04: Soporte multilenguaje integral (Español e Inglés) (Must)
**Como** usuario angloparlante de Kelor,  
**quiero** recibir el mensaje formateado íntegramente en inglés según mi preferencia de idioma en el sitio,  
**para** contar con una experiencia consistente y sin términos mezclados en español.

### HU-05: Preservación y compatibilidad técnica de enlaces compartidos (Must)
**Como** sistema de ventas omnicanal,  
**quiero** que el enlace del carrito incluido en el mensaje conserve estrictamente los parámetros de carrito (`APRO`), token seguro (`token`), alias del asesor (`wa`, `wa_alias`) y origen de tráfico (`wa_src`),  
**para** mantener intacta la asignación comercial y permitir la reactivación instantánea del carrito sin romper flujos previos.

### HU-06: Firma y cortesía boutique de Kelor (Should)
**Como** cliente de Kelor,  
**quiero** leer una breve despedida de cortesía al final del mensaje con la firma de la marca,  
**para** reforzar la cercanía y el tono de atención personalizada de la boutique.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Formato enriquecido y estructura visual del mensaje
```gherkin
Escenario: Composición visual del mensaje en español
  Dado que un cliente tiene artículos agregados en su carrito
  Y se encuentra en la pantalla de checkout en idioma español
  Cuando se genera el texto para WhatsApp (por compartir o confirmar pedido)
  Entonces el mensaje inicia con un encabezado boutique destacado en negritas: "✨ *KELOR | Mi Carrito de Compras* ✨"
  Y la siguiente línea muestra el código del carrito en negrita: "🔖 *Código de carrito:* CT2608851"
  Y contiene líneas separadoras limpias compuestas por guiones o caracteres continuos ("──────────────────") delimitando las secciones.
```

### HU-02: Desglose claro de prendas y variantes
```gherkin
Escenario: Visualización de productos con variantes completas
  Dado que el carrito contiene el producto "BLUSA CRUZE TIRO" con cantidad 2, color "Rosado Fucsia", talla "OS" y precio unitario RD$540.00
  Cuando se construye el bloque de productos del mensaje
  Entonces el artículo se lista con viñeta elegante y formato:
    "▫️ *2x* BLUSAS CRUZE TIRO - _(Rosado Fucsia / OS)_: *RD$1,080.00*"
  Y cada producto sucesivo se enumera o lista con la misma jerarquía visual.

Escenario: Producto sin variante de color o talla
  Dado que un artículo no posee atributos de color ni talla (o son únicos)
  Cuando se genera su línea en el mensaje
  Entonces omite los paréntesis vacíos y muestra únicamente la cantidad, el nombre del artículo y el precio total de la línea.
```

### HU-03: Bloque financiero transparente con cupones y envío
```gherkin
Escenario: Carrito con cupón de descuento y costo de envío aplicado
  Dado que el carrito tiene subtotal de RD$2,000.00, cupón aplicado "VERANO10" con 10% de descuento (RD$200.00) y costo de envío de RD$350.00
  Cuando se procesa el bloque financiero del mensaje
  Entonces muestra:
    "Subtotal: RD$2,000.00"
    "Envío: RD$350.00"
    "🎟️ *Cupón (VERANO10):* -RD$200.00"
    "💰 *Total estimado:* *RD$2,150.00*"
  Y el monto total resalta mediante negritas en la etiqueta y en la cifra monetaria.

Escenario: Carrito sin cupón aplicado
  Dado que el cliente no aplicó ningún código promocional
  Cuando se genera el mensaje de WhatsApp
  Entonces no se renderiza ninguna línea referente a cupones ni valores vacíos.

Escenario: Retiro en tienda o envío gratuito
  Dado que la modalidad seleccionada tiene costo de envío RD$0.00
  Cuando se genera el mensaje
  Entonces el concepto de envío refleja la condición de costo cero ("Envío: Gratis" / "Shipping: Free") o se alinea con la modalidad seleccionada.
```

### HU-04: Soporte multilenguaje integral (Español e Inglés)
```gherkin
Escenario: Generación del mensaje con locale en inglés
  Dado que el usuario navega en el sitio con el idioma establecido en inglés ("/en/carrito")
  Cuando se genera el mensaje para WhatsApp
  Entonces el encabezado principal es: "✨ *KELOR | My Shopping Cart* ✨"
  Y las etiquetas financieras se expresan en inglés:
    | Etiqueta          | Texto Esperado        |
    | Código de carrito | *Cart code:*          |
    | Subtotal          | Subtotal:             |
    | Envío             | Shipping:             |
    | Cupón             | 🎟️ *Coupon (CODE):*  |
    | Total             | 💰 *Estimated total:* |
    | Enlace            | 🔗 *Shared link:*     |
  Y la despedida se redacta en inglés sin palabras residuales en español.
```

### HU-05: Preservación y compatibilidad técnica de enlaces compartidos
```gherkin
Escenario: Inclusión del enlace del carrito interactivo
  Dado que se genera el enlace para el carrito "CT2608851" con token "Y7a0q0KAGY5xFeNK" y asesor "kelvindelossantos"
  Cuando se inserta el bloque de enlace en el mensaje
  Entonces se antecede con un llamado a la acción claro: "🔗 *Enlace compartido:* " o "🔗 *Shared link:* "
  Y la URL contiene exactamente los parámetros:
    "https://{dominio}/{locale}/carrito?APRO=CT2608851&token=Y7a0q0KAGY5xFeNK&wa=kelvindelossantos&wa_alias=kelvindelossantos&wa_src=agent"
  Y no sufre truncamientos ni reemplazos indebidos de caracteres especiales.

Escenario: Compatibilidad de patrones de prueba automatizados
  Dado que la suite de pruebas verifica la existencia de la URL del carrito compartido en el texto de WhatsApp
  Cuando se ejecutan las pruebas de regresión
  Entonces la cadena satisface la expresión regular existente `/Enlace compartido.*http/` manteniendo la compatibilidad retroactiva.
```

### HU-06: Firma y cortesía boutique de Kelor
```gherkin
Escenario: Despedida al pie del mensaje
  Dado que el mensaje fue completado con artículos y totales
  Cuando se añade el bloque de cierre
  Entonces se agrega al final una línea de cortesía de marca en cursiva:
    "_*Gracias por elegir Kelor Original Clothing. Un asesor te atenderá en breve.*_"
  Y en inglés:
    "_*Thank you for choosing Kelor Original Clothing. An advisor will assist you shortly.*_".
```

---

## 4. Prioridad MoSCoW
- **Must Have (Obligatorio para la iteración):**
  - HU-01: Formato visual enriquecido con negritas de WhatsApp, viñetas y separadores.
  - HU-02: Desglose legible de prendas con variantes de color, talla y subtotales por renglón.
  - HU-03: Resumen económico transparente (subtotal, cupón condicional, envío, total destacado).
  - HU-04: Soporte multilenguaje completo en español e inglés.
  - HU-05: Preservación rigurosa de parámetros del enlace compartido (`APRO`, `token`, `wa`, `wa_alias`, `wa_src`).
- **Should Have (Deseable de alto valor):**
  - HU-06: Línea de cierre y cortesía institucional boutique Kelor.
- **Could Have (Opcional si no agrega complejidad):**
  - Indicador de la modalidad de entrega seleccionada previa a la confirmación (ej. `📦 *Modalidad:* Envío Nacional`).
- **Won't Have (Fuera de esta iteración):**
  - Envío automatizado de mensajes vía WhatsApp Business Cloud API o webhooks del servidor.
  - Generación y adjunto de archivos PDF o recibos descargables por mensajería.
  - Pasarela de pago nativa integrada dentro del chat de WhatsApp (WhatsApp Pay).

---

## 5. Fuera de Alcance
- Modificación en el flujo de asignación o balanceo de asesores de WhatsApp en backend.
- Cambios en el almacenamiento o vigencia de carritos en base de datos.
- Alteración de los endpoints de la API de clientes o pedidos.

---

## 6. Métrica de Éxito
- **100%** de los mensajes de WhatsApp generados (en compartir y en checkout) implementan el nuevo formato enriquecido visualmente sin errores de sintaxis markdown de WhatsApp.
- **100%** de coherencia idiomática en español e inglés según el locale activo, sin cadenas hardcodeadas ni mezcla de idiomas.
- **0 regresiones** en la preservación de parámetros de rastreo y seguridad del carrito compartido (`APRO`, `token`, `wa`, `wa_alias`, `wa_src`).
- **100%** de aprobación en los tests de regresión unitarios y de integración frontend existentes (`CartCheckoutViewWhatsapp.test.tsx`).

---

## 7. Preguntas Abiertas y Supuestos Adoptados (Modo Autónomo)
- **Supuesto 1 (Identidad visual):** Se adopta una estética sobria y sofisticada usando emojis discretos (`✨`, `🛍️`, `🔖`, `▫️`, `🎟️`, `💰`, `🔗`) y separadores de texto estándar compatibles con dispositivos iOS, Android y WhatsApp Web sin distorsión de caracteres.
- **Supuesto 2 (Mantenimiento de tests existentes):** Para garantizar que los tests unitarios automatizados que evalúan `expect(textParam).toMatch(/Enlace compartido:\s*http.../)` continúen pasando sin roturas, la etiqueta de enlace se estandariza con compatibilidad regex directa.
- **Supuesto 3 (Cupón condicional):** Si no hay cupón activo, la sección correspondiente se omite íntegramente para evitar líneas en blanco o valores en cero innecesarios en la mensajería.
- **Supuesto 4 (Modalidad de entrega):** Si el cliente seleccionó una modalidad de entrega específica (Envío Nacional, Entrega a Domicilio, Retiro en Tienda), se incluye de forma opcional y concisa en el bloque de resumen para facilitar la cotización inmediata por parte del asesor.

---

Spec lista para aprobación del dueño.

---
Proyecto: [[KOC]]
