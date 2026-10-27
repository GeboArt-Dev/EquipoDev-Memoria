---
tipo: contexto
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, contexto]
adaptado: 2026-10-26
---

# Respuesta al proveedor de pagos (evidencias)

Fecha: 13 de abril de 2026
Comercio: KELOR ORIGINAL CLOTHING
Dominio: https://kelororiginalclothing.com

## Texto sugerido para enviar

Estimados,

Compartimos las evidencias de cumplimiento de los requerimientos solicitados para el comercio **KELOR ORIGINAL CLOTHING**:

| # | Requerimiento | Evidencia / URL |
|---|---|---|
| 1 | Nombre comercial claro | Se muestra como **KELOR ORIGINAL CLOTHING** en pagina de nosotros y secciones de cumplimiento. URL: `https://kelororiginalclothing.com/es/nosotros` |
| 2 | Descripcion completa y clara de productos y servicios | En "Nosotros" se describe catalogo de ropa y accesorios, checkout web, recogida, delivery y envios nacionales. URL: `https://kelororiginalclothing.com/es/nosotros` |
| 3 | Logos Visa y MasterCard | Se muestran en el footer (inicio y demas paginas) y en checkout. URLs: `https://kelororiginalclothing.com/es` y `https://kelororiginalclothing.com/es/carrito` |
| 4 | Politicas claras de devoluciones, reembolsos y cancelaciones | Politica publicada con condiciones de cancelacion antes de facturacion, reembolsos y tiempos. URL: `https://kelororiginalclothing.com/es/devoluciones-reembolsos-cancelaciones` |
| 5 | Contacto de Servicio al Cliente (correo y telefono) | Pagina de contacto y footer con correo y telefono. URL: `https://kelororiginalclothing.com/es/contacto` |
| 6 | Politica clara de entrega | Politica de envios y entregas publicada (cobertura, tiempos y responsabilidades). URL: `https://kelororiginalclothing.com/es/envios-entregas` |
| 7 | Direccion permanente del comercio (incluye pais) | Publicada en contacto y secciones de cumplimiento: Av. Sabana Larga #60, Ensanche Ozama, Santo Domingo Este, Republica Dominicana. URL: `https://kelororiginalclothing.com/es/contacto` |
| 8 | Moneda de compra representada en RD$ o DOP$ | Se muestra como **RD$ / DOP** en politicas, checkout y comprobante. URLs: `https://kelororiginalclothing.com/es/nosotros`, `https://kelororiginalclothing.com/es/carrito`, `https://kelororiginalclothing.com/es/modelo-comprobante` |
| 9 | CheckBox en checkout para aceptar terminos y condiciones | Se muestra y es obligatorio antes de continuar al cobro. URL: `https://kelororiginalclothing.com/es/carrito` |
| 10 | Modelo de recibo/comprobante enviado tras pago | Se publica el modelo y el checkout muestra comprobante de pago al aprobarse la transaccion. URL: `https://kelororiginalclothing.com/es/modelo-comprobante` |
| 11 | Politicas de privacidad | Politica publicada. URL: `https://kelororiginalclothing.com/es/politica-privacidad` |
| 12 | Politicas de seguridad para transmision de datos de tarjeta | Politica de seguridad de pagos publicada, incluyendo pasarela segura y no almacenamiento de tarjeta en frontend. URL: `https://kelororiginalclothing.com/es/seguridad-pagos` |
| 13 | Logos Verified by Visa y MasterCard ID Check en inicio, seguridad y checkout | Se muestran en: inicio (footer), politica de seguridad y checkout. URLs: `https://kelororiginalclothing.com/es`, `https://kelororiginalclothing.com/es/seguridad-pagos`, `https://kelororiginalclothing.com/es/carrito` |

Adjuntamos capturas de pantalla y quedamos atentos a cualquier validacion adicional.

Saludos cordiales,  
KELOR ORIGINAL CLOTHING

## Checklist de capturas para adjuntar

- C01 - `Inicio` (`/es`): footer con logos Visa, MasterCard, Verified by Visa y MasterCard ID Check.
- C02 - `Nosotros` (`/es/nosotros`): nombre comercial y descripcion del comercio.
- C03 - `Contacto` (`/es/contacto`): correo, telefono y direccion completa.
- C04 - `Politica de entrega` (`/es/envios-entregas`).
- C05 - `Devoluciones/Reembolsos/Cancelaciones` (`/es/devoluciones-reembolsos-cancelaciones`).
- C06 - `Privacidad` (`/es/politica-privacidad`).
- C07 - `Seguridad de pagos` (`/es/seguridad-pagos`) con logos 3D Secure visibles.
- C08 - `Checkout` (`/es/carrito`) mostrando logos y checkbox de aceptacion.
- C09 - `Checkout` (`/es/carrito`) mostrando mensaje de validacion si no se marca el checkbox.
- C10 - `Modelo de comprobante` (`/es/modelo-comprobante`).
- C11 - `Comprobante post-pago` (pantalla real luego de una transaccion aprobada en ambiente de prueba/produccion).

## Evidencia tecnica interna (referencia de implementacion)

- Perfil comercial, contacto, direccion, moneda y textos de cumplimiento: `frontend/src/data/compliance.ts`.
- Logos Visa/MasterCard/Verified by Visa/MasterCard ID Check: `frontend/components/compliance/PaymentMarks.tsx`.
- Render de marcas en inicio (footer): `frontend/components/SiteFooter.tsx`.
- Render de marcas en politica de seguridad y contenido de cumplimiento: `frontend/components/compliance/CompliancePage.tsx`.
- Render de marcas en checkout: `frontend/components/cart/CartCheckoutView.tsx`.
- Checkbox obligatorio de aceptacion en checkout: `frontend/components/cart/CartCheckoutView.tsx`.
- Modelo de comprobante y vista de comprobante post-pago: `frontend/components/compliance/CompliancePage.tsx` y `frontend/components/cart/CartCheckoutView.tsx`.
- Rutas publicas de politicas y checkout: `frontend/lib/routes.ts`.
