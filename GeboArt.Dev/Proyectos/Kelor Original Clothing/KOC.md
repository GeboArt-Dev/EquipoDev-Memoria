---
tags:
  - kelor
  - indice
GeboArt: Kelor Origina Clothing
tipo: indice
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---
# Kelor Original Clothing

- **Cliente / Dominio**: kelororiginalclothing.com
- **Tipo**: E-commerce Web / PWA (Next.js + C# ASP.NET MVC Backend + SQL Server)
## 📌 Registros y Diagnósticos
- [[Diagnostico-Checkout-Envio-RCA|Diagnóstico y RCA: Fallo de Validación de Costo de Envío en Checkout (2026-11-08)]]
- [[Fix - checkout-validacion-costo-envio|Fix: Remediación de Validación de Costo de Envío en Checkout]]
- [[Diagnostico-Privacidad-Precios-Sesion-Carrito|Diagnóstico y Propuesta: Protección de Privacidad Comercial en Mensajes de Carrito (2026-11-08)]]
- [[Diagnostico-Falso-Alerta-Total-Cambio|Diagnóstico y RCA: Falsa Alerta 'El total cambió' en Checkout y Discrepancia con Envío (2026-11-08)]]
- [[Fix - privacidad-y-alerta-total|Fix: Privacidad Comercial y Supresión de Falsa Alerta en Checkout]]
- [[PRs-Despliegue-Checkout-Envio-y-Precios|Pull Requests de Despliegue en GitHub (PR #16, #243, #246)]]
- [[Diagnostico-Fallo-Deploy-Backend-MachineKey|Diagnóstico y RCA: Fallo en Generación de admin.zip en GitHub Actions (2026-11-08)]]
- [[Despliegue-Final-Exitoso-Checkout-y-Backend|Certificado de Despliegue Exitoso: Backend, Frontend y Base de Datos (2026-11-08)]]
- [[Diagnostico-Bloqueo-Completar-Orden-ContraEntrega|Diagnóstico y RCA: Bloqueo en Checkout con Pago Contra Entrega al pulsar 'Completar orden' (2026-11-09)]]
- [[Fix - desbloqueo-checkout-contra-entrega|Fix: Desbloqueo de Checkout con Pago Contra Entrega y Reconciliación de Total]]
- [[Despliegue-Desbloqueo-Checkout-Contra-Entrega|Certificado de Despliegue: Desbloqueo de Checkout Contra Entrega en Staging (PR #247)]]


Repositorio: `D:\GeboArt.Dev\kelororiginalclothing.com`

Índice de la documentación del proyecto. El vault es la fuente de verdad (ya no existe `docs/` en el repo).

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]] — trabajo identificado y aplazado.
- [[GeboArt.Dev/Guía de trabajo para agentes|Guía de trabajo para agentes]] — reglas para agentes de GeboArt.Dev.

## Documentación por categoría

Rutas adaptadas el 2026-10-26. Los estados de entrega siguen siendo los indicados por cada documento histórico.

### ADR

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 001 - mejorar-mensaje-conexion-backend|ADR 001 - mejorar-mensaje-conexion-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 002 - checkout-whatsapp-distribucion-equitativa|ADR 002 - checkout-whatsapp-distribucion-equitativa.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 003 - optimizacion-rendimiento-carga-catalogo-producto|ADR 003 - optimizacion-rendimiento-carga-catalogo-producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 004 - optimizacion-cuellos-botella-lentitud-frontend|ADR 004 - optimizacion-cuellos-botella-lentitud-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 005 - optimizacion-endpoints-frontend-backend|ADR 005 - optimizacion-endpoints-frontend-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 006 - optimizacion-avanzada-rendimiento-web|ADR 006 - optimizacion-avanzada-rendimiento-web.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 007 - cache-servidor-backend-busqueda-optimizada|ADR 007 - cache-servidor-backend-busqueda-optimizada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 008 - formato-mensaje-carrito-whatsapp|ADR 008 - formato-mensaje-carrito-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 009 - checkout-registro-cliente-existente-estado|ADR 009 - checkout-registro-cliente-existente-estado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 010 - onboarding-tour|ADR 010 - onboarding-tour.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 011 - carrito-checkout-whatsapp|ADR 011 - carrito-checkout-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token|ADR 012 - carrito-compartido-flag-volumen-y-token.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 013 - precio-nivel-cliente-carrito|ADR 013 - precio-nivel-cliente-carrito.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014 - externalizar-secretos-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015 - rendimiento-imagenes-catalogo-portada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 016 - identidad-cliente-por-codigo-telefono|ADR 016 - identidad-cliente-por-codigo-telefono.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017 - pedidos-acceso-por-cuenta.md]] (2026-11-02, aprobado por el dueño)

### Aprendizajes
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - react doctor local|Aprendizaje - react doctor local]] (2026-11-02): ejecutar React Doctor en local antes de subir.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - tls desactivado en env versionado|Aprendizaje - tls desactivado en env versionado]] (2026-10-30): no desactivar TLS en un .env desplegable; usar NODE_EXTRA_CA_CERTS.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]] (2026-10-30): primera carga de 12 s por pool dormido; AlwaysRunning no disponible; 64 bits revisado.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - cdn ignora vary accept en next image|Aprendizaje - cdn ignora vary accept en next image]] (2026-10-30): Cloudflare ignora Vary Accept en /_next/image; fijar Accept en proxy.ts.

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - control de acceso por cuenta en carrito|Aprendizaje - control de acceso por cuenta en carrito.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - deteccion de cliente existente|Aprendizaje - deteccion de cliente existente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - https local en next dev|Aprendizaje - https local en next dev.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - site4now permisos y smoke tras Cloudflare|Aprendizaje - site4now permisos y smoke tras Cloudflare.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - precio del carrito por sesion y cobro en servidor|Aprendizaje - precio del carrito por sesion y cobro en servidor.md]]

### Arquitectura

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Arquitectura/Frontend/Wiki frontend - Desarrollo|Frontend/Wiki frontend - Desarrollo.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Arquitectura/Planes/2026-04-05-frontend-cache-freshness-policy|Planes/2026-04-05-frontend-cache-freshness-policy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Arquitectura/Planes/2026-04-09_frontend_cuenta_bff_datos_cliente|Planes/2026-04-09_frontend_cuenta_bff_datos_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Arquitectura/Planes/2026-04-18_idempotencia_pedidos_frontend|Planes/2026-04-18_idempotencia_pedidos_frontend.md]]

### Contexto

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Contexto - produccion sin frontend Next|Contexto - produccion sin frontend Next.md]] (2026-11-03): **producción tiene la tienda MVC, no el Next**; el backend de `development` no va a producción sin el Next
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/2026-04-11_backend_readme_separacion_tecnica_uso|2026-04-11_backend_readme_separacion_tecnica_uso.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/2026-04-11_frontend_readme_separacion_tecnica_uso|2026-04-11_frontend_readme_separacion_tecnica_uso.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/2026-05-08_actualizacion_readme_backend|2026-05-08_actualizacion_readme_backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/2026-05-08_actualizar_documentacion_backend_estado_hoy|2026-05-08_actualizar_documentacion_backend_estado_hoy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Frontend/Wiki frontend - Home|Frontend/Wiki frontend - Home.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Kelor - Status handover|Kelor - Status handover.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/respuesta-proveedor-pasarela-2026-04-13|respuesta-proveedor-pasarela-2026-04-13.md]]

### Decisiones

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/2026-03-29_decision_edicion_pedidos_locales_facturados|2026-03-29_decision_edicion_pedidos_locales_facturados.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - checks locales antes de push|Decisión - checks locales antes de push.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - deploy y checks de PR frontend|Decisión - deploy y checks de PR frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - regla de precios por cliente|Decisión - regla de precios por cliente.md]]

### Fixes

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-catalogo-y-pem|Fix - cache-catalogo-y-pem]] (2026-11-02, v1.3.6): catálogo y categorías servidos desde la copia mientras se refrescan, calentados por el keepalive; iis_express.pem fuera del repo y del despliegue.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - metadatos-portada|Fix - metadatos-portada]] (2026-11-02, v1.3.7): los metadatos de la portada usan la copia vencida y ya no bloquean el HTML ~13 s (retroceso de Lighthouse tras 1.3.6).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada|Fix - primera-carga-portada]] (2026-11-01, v1.3.5): portada por streaming, consultas en paralelo, sin llamadas 404 y node.log elegido por fecha del FTP.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - automatizar-post-despliegue|Fix - automatizar-post-despliegue]] (2026-10-30, v1.3.4): deploy.yml conserva la caché de imágenes, limpia y purga Cloudflare solo si cambia la configuración, y calienta y comprueba tras cada despliegue.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - tls-verificacion-produccion|Fix - tls-verificacion-produccion]] (2026-10-30, v1.3.3): quita NODE_TLS_REJECT_UNAUTHORIZED=0 de .env.production (MITM en llamadas del servidor).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - keepalive-pool-iis|Fix - keepalive-pool-iis]] (2026-10-30, v1.3.2): ping interno a /api/keepalive para que IIS no apague el pool compartido (primera carga de 12 s).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-formato-imagen-lcp-movil|Fix - cache-formato-imagen-lcp-movil]] (2026-10-30, v1.3.1): formato único WebP en /_next/image vía proxy, README ADR 015 a v1.2.1, logos del pie lazy.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - backend-first-product-metadata|Fix - backend-first-product-metadata.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - checkout-whatsapp-direccion-referencia|Fix - checkout-whatsapp-direccion-referencia.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - comprobantes-monto-a-pagar|Fix - comprobantes-monto-a-pagar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cupon-sesion-y-acceso-carrito-cuenta|Fix - cupon-sesion-y-acceso-carrito-cuenta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - enlace-carrito-compartido-whatsapp|Fix - enlace-carrito-compartido-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - fix-catalogo-deadlock-timeouts|Fix - fix-catalogo-deadlock-timeouts.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - fix-mojibake-mensaje-registro|Fix - fix-mojibake-mensaje-registro.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - fix-proyeccion-productos-backend|Fix - fix-proyeccion-productos-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - menu-recorte-opciones-izquierda|Fix - menu-recorte-opciones-izquierda.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - optimizacion-renderizado-frontend|Fix - optimizacion-renderizado-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - otp-login-servidor|Fix - otp-login-servidor.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - productcard-colors-sizes-ratings|Fix - productcard-colors-sizes-ratings.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - registro-web-cliente-duplicado|Fix - registro-web-cliente-duplicado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|Fix - restablecer-clave-autenticado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - activacion-sin-token|Fix - activacion-sin-token.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - reset-datareader-y-log-login|Fix - reset-datareader-y-log-login.md]] (2026-11-03, backend 2.0.1: Rollback con DataReader abierto en reset y catch vacío del login; PR #240 fusionado; cerrado y verificado)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-tras-restablecer-clave|Fix - login-tras-restablecer-clave.md]] (2026-11-03, frontend 1.4.2: el BFF no enviaba el service token de Cloudflare Access; PR #244 fusionado; cerrado y verificado)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - notificaciones-acceso-por-cuenta|Fix - notificaciones-acceso-por-cuenta.md]] (2026-11-03, M-4 del ADR 017, integrado en backend 2.0.0; QA y revisión APROBADO)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - vigencia-enlace-whatsapp|Fix - vigencia-enlace-whatsapp.md]] (2026-11-03, sobre #236: el enlace de WhatsApp usa CART_LIFETIME_DAYS del admin)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - eliminar-cliente-sin-sesion|Fix - eliminar-cliente-sin-sesion.md]] (2026-11-03, `CLIENTE_ELIMINAR_TIENDA_WEB` a `[NonAction]`, integrado en 2.0.0; QA y revisión APROBADO; PR #239)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - PROVINCIA_ID retorno Azul|Fix - PROVINCIA_ID retorno Azul]] (2026-11-07, frontend 1.4.3, backend 2.0.2, DataBaseMs 1.2.0): pago Azul de envío nacional cobrado sin pedido. El prepare ahora guarda el destino en el intent y este es canónico en el confirm. Regresión del PR #183 en el frontend. QA y revisión APROBADO; pendiente de commit y despliegue.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - perfil-checkout-no-borrar-datos|Fix - perfil-checkout-no-borrar-datos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_fix_menu_movil_sesion_backend|Planes/2026-03-27_fix_menu_movil_sesion_backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_fix_usuario_modificar_invalid_columns|Planes/2026-03-27_fix_usuario_modificar_invalid_columns.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_fix_usuario_sin_fallback_sp_real|Planes/2026-03-27_fix_usuario_sin_fallback_sp_real.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_hotfix_eliminar_bundles_render_layouts|Planes/2026-03-27_hotfix_eliminar_bundles_render_layouts.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_hotfix_layoutblanco_bundles_cookies|Planes/2026-03-27_hotfix_layoutblanco_bundles_cookies.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_hotfix_null_cookie_layout_tienda|Planes/2026-03-27_hotfix_null_cookie_layout_tienda.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-27_hotfix_styles_render_null_layout_tienda|Planes/2026-03-27_hotfix_styles_render_null_layout_tienda.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_fix_breakpoint_ipad_landscape_pedido_registros|Planes/2026-03-28_fix_breakpoint_ipad_landscape_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_fix_jquery_404_admin_layouts|Planes/2026-03-28_fix_jquery_404_admin_layouts.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_fix_overlay_scroll_resumen_pedido|Planes/2026-03-28_fix_overlay_scroll_resumen_pedido.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_hotfix_ipad_responsive_pedido_registros|Planes/2026-03-28_hotfix_ipad_responsive_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_modalidad-desfasada-pedido-consulta|Planes/2026-03-28_modalidad-desfasada-pedido-consulta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_p49537_pedido-agregar-atascado|Planes/2026-03-28_p49537_pedido-agregar-atascado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-28_sync-cliente-nombre-pedido-consulta|Planes/2026-03-28_sync-cliente-nombre-pedido-consulta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_admin_ecommerce_vendedor_activo_sin_estado|Planes/2026-03-29_fix_admin_ecommerce_vendedor_activo_sin_estado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedido_codigo_derivado_codigoid|Planes/2026-03-29_fix_pedido_codigo_derivado_codigoid.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedido_registros_cliente_sync_agregar_producto|Planes/2026-03-29_fix_pedido_registros_cliente_sync_agregar_producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedido_registros_modalidad_obligatoria_agregar|Planes/2026-03-29_fix_pedido_registros_modalidad_obligatoria_agregar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedido_registros_modalidad_obligatoria_y_layout_panel|Planes/2026-03-29_fix_pedido_registros_modalidad_obligatoria_y_layout_panel.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedidos_vendedor_mostrar_borrador_estado8|Planes/2026-03-29_fix_pedidos_vendedor_mostrar_borrador_estado8.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_pedidos_vendedor_todos_los_estados|Planes/2026-03-29_fix_pedidos_vendedor_todos_los_estados.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-29_fix_vendedor_modificar_columnas_reales_sin_fallback|Planes/2026-03-29_fix_vendedor_modificar_columnas_reales_sin_fallback.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_agregar_telefono_a_celular_sin_fallback|Planes/2026-03-30_fix_agregar_telefono_a_celular_sin_fallback.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_ffb_responsive_1200_1800_overflow|Planes/2026-03-30_fix_ffb_responsive_1200_1800_overflow.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_lista_agregar_visible_consulta_y_recuperable|Planes/2026-03-30_fix_lista_agregar_visible_consulta_y_recuperable.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_login_clave_incorrecta_admin|Planes/2026-03-30_fix_login_clave_incorrecta_admin.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_modalidad_delivery_pagada_agregar_producto|Planes/2026-03-30_fix_modalidad_delivery_pagada_agregar_producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_object_reference_delivery_pagada_pedido_registros|Planes/2026-03-30_fix_object_reference_delivery_pagada_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_consulta_agregar_regla_recuperado_resaltado|Planes/2026-03-30_fix_pedido_consulta_agregar_regla_recuperado_resaltado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_consulta_v2_btn_view_bridge|Planes/2026-03-30_fix_pedido_consulta_v2_btn_view_bridge.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_consulta_v2_pendiente_envio_celular|Planes/2026-03-30_fix_pedido_consulta_v2_pendiente_envio_celular.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_recuperado_no_caer_agregar|Planes/2026-03-30_fix_pedido_recuperado_no_caer_agregar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_registros_header_buscar_cliente_sin_cta_legacy|Planes/2026-03-30_fix_pedido_registros_header_buscar_cliente_sin_cta_legacy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_registros_lista_pedidos_vendedor_todos_estados|Planes/2026-03-30_fix_pedido_registros_lista_pedidos_vendedor_todos_estados.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_pedido_registros_recuperar_celular_cliente|Planes/2026-03-30_fix_pedido_registros_recuperar_celular_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_recuperacion_facturado_solo_local|Planes/2026-03-30_fix_recuperacion_facturado_solo_local.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_recuperacion_recogida_facturada_lista_pedidos|Planes/2026-03-30_fix_recuperacion_recogida_facturada_lista_pedidos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_fix_recuperado_completado_a_agregar_v2|Planes/2026-03-30_fix_recuperado_completado_a_agregar_v2.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-30_pedido_registros_fix_aria_hidden_modal_configuracion|Planes/2026-03-30_pedido_registros_fix_aria_hidden_modal_configuracion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_agregar_board_excluir_local_incluir_delivery_pagada|Planes/2026-03-31_fix_agregar_board_excluir_local_incluir_delivery_pagada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_agregar_board_require_nfactura|Planes/2026-03-31_fix_agregar_board_require_nfactura.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_agregar_highlight_false_positive_cantidad|Planes/2026-03-31_fix_agregar_highlight_false_positive_cantidad.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_agregar_highlight_reglas_producto|Planes/2026-03-31_fix_agregar_highlight_reglas_producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_lista_pedidos_sin_nfactura_a_pendiente|Planes/2026-03-31_fix_lista_pedidos_sin_nfactura_a_pendiente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-03-31_fix_pedido_registros_sync_cantidad_catalogo_bidireccional|Planes/2026-03-31_fix_pedido_registros_sync_cantidad_catalogo_bidireccional.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-01_fix_board_local_orden_desc_cliente|Planes/2026-04-01_fix_board_local_orden_desc_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-01_fix_modal_config_modalidad_nota_default_punto|Planes/2026-04-01_fix_modal_config_modalidad_nota_default_punto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-01_fix_orden_por_fecha_hora_desc_pedido_consulta_v2|Planes/2026-04-01_fix_orden_por_fecha_hora_desc_pedido_consulta_v2.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-05-fix-localemenu-globe-dark-theme|Planes/2026-04-05-fix-localemenu-globe-dark-theme.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-05-fix-nullreference-tipoid-catalog|Planes/2026-04-05-fix-nullreference-tipoid-catalog.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-05_fix_pedido_registro_invalid_column_codigo|Planes/2026-04-05_fix_pedido_registro_invalid_column_codigo.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-05_fix_pedido_registros_historial_estado0|Planes/2026-04-05_fix_pedido_registros_historial_estado0.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-06-fix-catalog-color-size-filters-empty|Planes/2026-04-06-fix-catalog-color-size-filters-empty.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-06-fix-filtro-talla-hydration|Planes/2026-04-06-fix-filtro-talla-hydration.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-08-fix-otp-console-warnings|Planes/2026-04-08-fix-otp-console-warnings.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-08_fix_carrito_apro_asociado_bloqueo_estricto|Planes/2026-04-08_fix_carrito_apro_asociado_bloqueo_estricto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-08_fix_hydration_sitefooter|Planes/2026-04-08_fix_hydration_sitefooter.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_capausuario_mensaje_tuple_compilacion|Planes/2026-04-11_fix_capausuario_mensaje_tuple_compilacion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_correo_whatsapp_carrito_sin_productos|Planes/2026-04-11_fix_correo_whatsapp_carrito_sin_productos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_materializacion_cod_delivery_y_visibilidad_consulta|Planes/2026-04-11_fix_materializacion_cod_delivery_y_visibilidad_consulta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_pedido_consulta_v2_board_rebote_local|Planes/2026-04-11_fix_pedido_consulta_v2_board_rebote_local.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_pedido_consulta_v2_entrega_domicilio_visibilidad|Planes/2026-04-11_fix_pedido_consulta_v2_entrega_domicilio_visibilidad.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-11_fix_pedido_consulta_visibilidad_frontend_delivery_envio|Planes/2026-04-11_fix_pedido_consulta_visibilidad_frontend_delivery_envio.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-12_analisis_forense_pedido_consulta_entrega_domicilio|Planes/2026-04-12_analisis_forense_pedido_consulta_entrega_domicilio.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-12_fix_acceso_controller_login_sintaxis|Planes/2026-04-12_fix_acceso_controller_login_sintaxis.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-12_fix_usuariocontroller_task_negocio_olista|Planes/2026-04-12_fix_usuariocontroller_task_negocio_olista.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-15_diagnostico_pedido_registros|Planes/2026-04-15_diagnostico_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-15_diagnostico_pedido_registros_refinado|Planes/2026-04-15_diagnostico_pedido_registros_refinado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-15_fix_checkout_builddireccionsnapshot|Planes/2026-04-15_fix_checkout_builddireccionsnapshot.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-16-react418-remoto-fix-esdo|Planes/2026-04-16-react418-remoto-fix-esdo.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17-fix-checkout-duplicado-v3|Planes/2026-04-17-fix-checkout-duplicado-v3.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17-fix-duplicado-checkout-cod|Planes/2026-04-17-fix-duplicado-checkout-cod.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17-frontend-fix-404-stock|Planes/2026-04-17-frontend-fix-404-stock.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17_fix_home_carrito_404_rating_stock|Planes/2026-04-17_fix_home_carrito_404_rating_stock.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17_fix_pdp_404_backend_frontend|Planes/2026-04-17_fix_pdp_404_backend_frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-17_fix_pdp_404_detalle_stock_inconsistente|Planes/2026-04-17_fix_pdp_404_detalle_stock_inconsistente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-18-fix-checkout-sync-block|Planes/2026-04-18-fix-checkout-sync-block.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-04-18_fix_checkout_cart_sync_empty_order|Planes/2026-04-18_fix_checkout_cart_sync_empty_order.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-05-fix-destino-comprobante-envio-nacional|Planes/2026-05-05-fix-destino-comprobante-envio-nacional.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-05_factura_envios_consulta_fix_plan|Planes/2026-05-05_factura_envios_consulta_fix_plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-06_fix_envio_destino_azul_confirm|Planes/2026-05-06_fix_envio_destino_azul_confirm.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-10-fix-destino-terminal-etiqueta-pedido-consulta|Planes/2026-05-10-fix-destino-terminal-etiqueta-pedido-consulta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-16_fix_destino_envio_whatsapp_etiqueta|Planes/2026-05-16_fix_destino_envio_whatsapp_etiqueta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-22-fix-azul-confirm-provincia-web|Planes/2026-05-22-fix-azul-confirm-provincia-web.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-22_fix_pedido_registros_banco_modalidad|Planes/2026-05-22_fix_pedido_registros_banco_modalidad.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-26-plan-fix-envio-nacional-azul-ids|Planes/2026-05-26-plan-fix-envio-nacional-azul-ids.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/20260415-104724-mojibake-ortografia-frontend-f4b|Planes/20260415-104724-mojibake-ortografia-frontend-f4b.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/20260528-224916-fix-mojibake-frontend|Planes/20260528-224916-fix-mojibake-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/frontend-react-doctor-16-plan-20260529|Planes/frontend-react-doctor-16-plan-20260529.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/pickup-codigo-factura-fuente|Planes/pickup-codigo-factura-fuente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/plan_fix_delivery_consulta|Planes/plan_fix_delivery_consulta.md]]

### Operaciones

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/DataBaseMs/Plan de Modernización Data Access + Database CI-CD|DataBaseMs/Plan de Modernización Data Access + Database CI-CD.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/2026-04-11_frontend_publish_exclusiones_minimalista|Entregas/2026-04-11_frontend_publish_exclusiones_minimalista.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/2026-04-16-frontend-webdeploy-verificacion|Entregas/2026-04-16-frontend-webdeploy-verificacion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/2026-04-16-frontend-zip-deploy|Entregas/2026-04-16-frontend-zip-deploy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/2026-04-16-webdeploy-frontend-exacto-zip|Entregas/2026-04-16-webdeploy-frontend-exacto-zip.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/2026-04-18_frontend_dev_runtime_node_lts|Entregas/2026-04-18_frontend_dev_runtime_node_lts.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/release_backend_v1.1.0|Entregas/release_backend_v1.1.0.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Entregas/release_frontend_v1.1.0|Entregas/release_frontend_v1.1.0.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Frontend/Wiki frontend - Despliegue.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Instalacion|Frontend/Wiki frontend - Instalacion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Mantenimiento|Frontend/Wiki frontend - Mantenimiento.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Uso|Frontend/Wiki frontend - Uso.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Guía - secretos backend|Guía - secretos backend.md]]

### QA

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Planes/2026-04-11_auditoria_readme_frontend_resultado|Planes/2026-04-11_auditoria_readme_frontend_resultado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Planes/2026-04-11_auditoria_readme_tecnico_resultado|Planes/2026-04-11_auditoria_readme_tecnico_resultado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Planes/2026-06-24_metricas_base_objetivos|Planes/2026-06-24_metricas_base_objetivos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - 012-carrito-compartido-flag-volumen-y-token|QA - 012-carrito-compartido-flag-volumen-y-token.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - cache-servidor-backend-busqueda-optimizada|QA - cache-servidor-backend-busqueda-optimizada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - carrito-checkout-whatsapp|QA - carrito-checkout-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - checkout-registro-cliente-existente-estado|QA - checkout-registro-cliente-existente-estado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - checkout-whatsapp-distribucion-equitativa|QA - checkout-whatsapp-distribucion-equitativa.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - externalizar-secretos-backend|QA - externalizar-secretos-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-c2-acceso-carrito-cuenta|QA - fix-c2-acceso-carrito-cuenta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-catalogo-latencia-deadlock-timeouts|QA - fix-catalogo-latencia-deadlock-timeouts.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-checkout-whatsapp-direccion-referencia|QA - fix-checkout-whatsapp-direccion-referencia.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-comprobantes-monto-a-pagar|QA - fix-comprobantes-monto-a-pagar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo|QA - fix-cupon-sesion-consumo.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-enlace-carrito-compartido-whatsapp|QA - fix-enlace-carrito-compartido-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-menu-items-nav-overflow-clipping|QA - fix-menu-items-nav-overflow-clipping.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-mojibake-mensaje-registro-cliente|QA - fix-mojibake-mensaje-registro-cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-otp-login-servidor|QA - fix-otp-login-servidor.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-reset-datareader-y-log-login|QA - fix-reset-datareader-y-log-login.md]] (2026-11-03, backend 2.0.1): APROBADO
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-bff-cloudflare-access-headers|QA - fix-bff-cloudflare-access-headers.md]] (2026-11-03, frontend 1.4.2): APROBADO
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-product-card-meta-ratings|QA - fix-product-card-meta-ratings.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-registro-cliente-duplicado|QA - fix-registro-cliente-duplicado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-rendering-memoization|QA - fix-rendering-memoization.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-restablecer-clave-autenticado|QA - fix-restablecer-clave-autenticado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-activacion-sin-token|QA - fix-activacion-sin-token.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - pedidos-acceso-por-cuenta|QA - pedidos-acceso-por-cuenta.md]] (2026-11-02, ADR 017): APROBADO, 0 bloqueantes, 2 medios (IP vía cf-connecting-ip si el origen de Next es accesible; validaciones de staging), 3 menores
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-notificaciones-acceso-por-cuenta|QA - fix-notificaciones-acceso-por-cuenta.md]] (2026-11-03, M-4, backend 2.0.1): APROBADO, 0 bloqueantes; medios: SemVer (decisión del dueño) y NotificationsHub (fuera de alcance)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-vigencia-enlace-whatsapp|QA - fix-vigencia-enlace-whatsapp.md]] (2026-11-03): APROBADO, 0 bloqueantes; 3 bajos; decisión del dueño sobre el valor de CART_LIFETIME_DAYS (2 días en dev)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - texto-vigencia-checkout-whatsapp|QA - texto-vigencia-checkout-whatsapp.md]] (2026-11-03, frontend #242): APROBADO; menores corregidos antes del commit; publicado en el PR #243 (v1.4.1)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-eliminar-cliente-sin-sesion|QA - fix-eliminar-cliente-sin-sesion.md]] (2026-11-03): APROBADO, 0 bloqueantes; 2 bajos (límites del detector de texto; fichas pendientes sin limpiar en la MVC)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-perfil-checkout-no-borrar-datos|QA - fix-perfil-checkout-no-borrar-datos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-tienda-productos-contract-n-mas-uno|QA - fix-tienda-productos-contract-n-mas-uno.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - formato-mensaje-carrito-whatsapp|QA - formato-mensaje-carrito-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - mejorar-mensaje-conexion-backend|QA - mejorar-mensaje-conexion-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - notas-backend-011|QA - notas-backend-011.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - onboarding-tour|QA - onboarding-tour.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - optimizacion-avanzada-rendimiento-web|QA - optimizacion-avanzada-rendimiento-web.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - optimizacion-cuellos-botella-lentitud-frontend|QA - optimizacion-cuellos-botella-lentitud-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - optimizacion-endpoints-frontend-backend|QA - optimizacion-endpoints-frontend-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - optimizacion-rendimiento-carga-catalogo-producto|QA - optimizacion-rendimiento-carga-catalogo-producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - precio-nivel-cliente-carrito|QA - precio-nivel-cliente-carrito.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - rendimiento-imagenes-catalogo-portada|QA - rendimiento-imagenes-catalogo-portada]] (2026-10-28): APROBADO en ronda 2 (0 precargas automáticas en portada, CLS 0, 96/96 suites y 671/671 tests). Lighthouse, medición en frío y calentamiento completo PENDIENTE DE DESPLIEGUE.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-formato-imagen-lcp-movil|QA - fix-cache-formato-imagen-lcp-movil]] (2026-10-30, v1.3.1): APROBADO. Los 5 Accept dan image/webp, w=1920 y host externo dan 400, el proxy no cambia redirecciones ni rutas protegidas, logos del pie lazy, test:ci 732 tests en verde.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-keepalive-pool-iis|QA - fix-keepalive-pool-iis]] (2026-10-30, v1.3.2): APROBADO. 749 tests en verde; pings repetidos y throttle de 30 s verificados; pendiente medir el efecto real en development-test.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-tls-verificacion-produccion|QA - fix-tls-verificacion-produccion]] (2026-10-30, v1.3.3): APROBADO. Sin NODE_TLS_REJECT_UNAUTHORIZED=0 en .env.production; 6 hosts con TLS válido; test:ci 105/756; datos reales del backend sin verificar en local (faltan credenciales de CF Access).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-automatizar-post-despliegue|QA - fix-automatizar-post-despliegue]] (2026-10-30, v1.3.4): APROBADO. Post-despliegue automatizado en deploy.yml; 805 tests en verde, actionlint OK, smoke y warm:images sin fallos en test.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-primera-carga-portada|QA - fix-primera-carga-portada]] (2026-11-01, v1.3.5): APROBADO en ronda 3 (caché y keepalive); 813 tests en verde; efecto real pendiente de medir en test.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-catalogo-y-pem|QA - fix-cache-catalogo-y-pem]] (2026-11-02, v1.3.6): APROBADO; 113 suites, 831 tests; tests de A y B fallan sin el parche; menor de calentamientos en paralelo corregido; efecto real del catálogo pendiente de medir en test.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-metadatos-portada|QA - fix-metadatos-portada]] (2026-11-02, v1.3.7): APROBADO; 115 suites, 844 tests; el test de regresión falla sin el parche; efecto real pendiente de medir en test.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - secretos-dentro-del-sitio|QA - secretos-dentro-del-sitio.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - identidad-cliente-por-codigo-telefono|QA - identidad-cliente-por-codigo-telefono]] (2026-10-29, ADR 016): APROBADO (0 bloqueantes; QA-B1 media en corrección). Backend 575 tests con BD dev, frontend 719/719, test SQL OK ejecutado por el dueño.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Requisitos/audit|Requisitos/audit.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Seguridad/github-issues-2026-02-18-auth-security|Seguridad/github-issues-2026-02-18-auth-security.md]]

### Recursos

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/artifacts/frontend-deploy-20260416-230048.zip|Evidencias/artifacts/frontend-deploy-20260416-230048.zip]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/artifacts/frontend-deploy-clean-20260416-230140.zip|Evidencias/artifacts/frontend-deploy-clean-20260416-230140.zip]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/artifacts/frontend-deploy-with-node_modules-20260416-231550.zip|Evidencias/artifacts/frontend-deploy-with-node_modules-20260416-231550.zip]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/capanegocio_diag.log|Evidencias/capanegocio_diag.log]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/frontend-start-prod.log|Evidencias/frontend-start-prod.log]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/frontend-start.log|Evidencias/frontend-start.log]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/lighthouse-result.json|Evidencias/lighthouse-result.json]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Evidencias/tmp_capanegocio_build.log|Evidencias/tmp_capanegocio_build.log]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Requisitos/Documento técnico - Página de Pago AZUL.pdf|Requisitos/Documento técnico - Página de Pago AZUL.pdf]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Requisitos/PDMW2600000003 - KELOR ORIGINAL CLOTHING.pdf|Requisitos/PDMW2600000003 - KELOR ORIGINAL CLOTHING.pdf]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Recursos/Requisitos/requirements.legacy.txt|Requisitos/requirements.legacy.txt]]

### Revisiones
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-reset-datareader-y-log-login|Revisión - fix-reset-datareader-y-log-login]] (2026-11-03, backend 2.0.1): APROBADO, 0 bloqueantes
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-bff-cloudflare-access-headers|Revisión - fix-bff-cloudflare-access-headers]] (2026-11-03, frontend 1.4.2): APROBADO, 0 bloqueantes
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - secretos-dentro-del-sitio|Revisión - secretos-dentro-del-sitio]] (2026-10-29, fix 1.2.1): APROBADO (0 bloqueantes; I-1, I-2, S-1 y S-2 aplicados; S-3 y S-4 pendientes del dueño)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - rendimiento-imagenes-catalogo-portada|Revisión - rendimiento-imagenes-catalogo-portada]] (2026-10-28, ADR 015 v1.2.0): APROBADO en ronda 2 (0 bloqueantes; resueltos el nombre accesible de la tarjeta diferida, las redirecciones y el tope de bytes del script de calentamiento; abiertos 2 menores: `sizes` del banner frente a D1 y `prefetch={false}` sin IntentLink)
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-cache-formato-imagen-lcp-movil|Revisión - fix-cache-formato-imagen-lcp-movil]] (2026-10-30, frontend 1.3.1): APROBADO, 0 bloqueantes, 3 menores (tests con internals de Next).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-keepalive-pool-iis|Revisión - fix-keepalive-pool-iis]] (2026-10-30, frontend 1.3.2): APROBADO en ronda 2, 0 bloqueantes; resueltos el mayor (log activo/inactivo en node.log), el 3xx y la documentación de IIS; siguen 2 menores.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-tls-verificacion-produccion|Revisión - fix-tls-verificacion-produccion]] (2026-10-30, frontend 1.3.3): APROBADO, 0 bloqueantes, 2 menores en el test de regresión.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-automatizar-post-despliegue|Revisión - fix-automatizar-post-despliegue]] (2026-10-30, frontend 1.3.4): APROBADO en ronda 2, 0 bloqueantes; resueltos los mayores (regex de exclusión de .next/cache y fetch superficial). Pendiente confirmarlo con lftp real en el primer despliegue.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-primera-carga-portada|Revisión - fix-primera-carga-portada]] (2026-11-01, frontend 1.3.5): APROBADO en ronda 3, 0 hallazgos.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-cache-catalogo-y-pem|Revisión - fix-cache-catalogo-y-pem]] (2026-11-02, frontend 1.3.6): APROBADO en ronda 2, 0 bloqueantes; mayor y 5 menores resueltos; 2 menores nuevos devueltos al dev; abiertos: moneda del calentamiento, claves sin desalojo, historial del .pem.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-activacion-sin-token|Revisión - fix-activacion-sin-token]] (2026-11-02, backend 1.3.1, frontend 1.3.7): APROBADO, 0 bloqueantes; 1 mayor previo fuera de alcance (`SendEmail_ACTIVACION_CLIENTE`), 4 menores, 2 sugerencias.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - pedidos-acceso-por-cuenta|Revisión - pedidos-acceso-por-cuenta]] (2026-11-02, ADR 017, backend 2.0.0 / frontend 1.4.0): APROBADO, 0 bloqueantes; 4 mayores como puerta de producción (M-1 IP vía Cloudflare, M-2 IPv6 /64, M-3 marcador de secreto aceptado, M-4 notificaciones de otra cuenta, preexistente).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-notificaciones-acceso-por-cuenta|Revisión - fix-notificaciones-acceso-por-cuenta]] (2026-11-03, M-4): APROBADO, 0 bloqueantes; menores R-1 (pasar el sub al SP), R-2 (SemVer en README) y R-3 (NotificationsHub, latente).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-vigencia-enlace-whatsapp|Revisión - fix-vigencia-enlace-whatsapp]] (2026-11-03): APROBADO en ronda 2 (ronda 1: texto del correo y enmienda del ADR 017).
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-eliminar-cliente-sin-sesion|Revisión - fix-eliminar-cliente-sin-sesion]] (2026-11-03): APROBADO, 0 bloqueantes; 2 menores de README. Recomienda un `/fix` prioritario para `SendEmail_ACTIVACION_CLIENTE`.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-metadatos-portada|Revisión - fix-metadatos-portada]] (2026-11-02, frontend 1.3.7): APROBADO, 0 bloqueantes y 0 mayores; 3 menores.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - identidad-cliente-por-codigo-telefono|Revisión - identidad-cliente-por-codigo-telefono]] (2026-10-29, ADR 016 v1.3.0): LISTO PARA MERGE (0 bloqueantes; pendientes de seguridad: acción pública de activación sin token y límite de frecuencia del correo de activación)

### Specs

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Backend/Plan backend|Backend/Plan backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Frontend/Plan frontend - 2026-03-27_mejoras_ui_pedidos_cliente|Frontend/Plan frontend - 2026-03-27_mejoras_ui_pedidos_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Frontend/Plan frontend - 2026-03-27_pedidos_todos_estados|Frontend/Plan frontend - 2026-03-27_pedidos_todos_estados.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Frontend/Plan frontend|Frontend/Plan frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-27_mejoras_ui_pedidos_cliente|Planes/2026-03-27_mejoras_ui_pedidos_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-27_pedidos_todos_estados|Planes/2026-03-27_pedidos_todos_estados.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-27_quitar_fallback_tienda_orden|Planes/2026-03-27_quitar_fallback_tienda_orden.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-27_saneamiento_auth_usuario_vendedor|Planes/2026-03-27_saneamiento_auth_usuario_vendedor.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-28_pedido-registros-telefono-header-recuperar|Planes/2026-03-28_pedido-registros-telefono-header-recuperar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-29_campos_frontend_backend_sin_fallback|Planes/2026-03-29_campos_frontend_backend_sin_fallback.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-29_impl_bloqueo_edicion_local_facturado|Planes/2026-03-29_impl_bloqueo_edicion_local_facturado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_impl_versionado_assets_admin_pedidos|Planes/2026-03-30_impl_versionado_assets_admin_pedidos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_migracion_pedido_consulta_v2_sin_legacy|Planes/2026-03-30_migracion_pedido_consulta_v2_sin_legacy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_pedido_consulta_v2_estilo_legacy_factura_etiqueta|Planes/2026-03-30_pedido_consulta_v2_estilo_legacy_factura_etiqueta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_pedido_consulta_v2_facturar_doble_preview|Planes/2026-03-30_pedido_consulta_v2_facturar_doble_preview.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_pedido_registros_buscar_cliente_header_vacio_abre_lista|Planes/2026-03-30_pedido_registros_buscar_cliente_header_vacio_abre_lista.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_pedidos_consulta_facturar_etiqueta_luego_factura|Planes/2026-03-30_pedidos_consulta_facturar_etiqueta_luego_factura.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-03-30_unificacion_pedidos_celular_sin_fallback|Planes/2026-03-30_unificacion_pedidos_celular_sin_fallback.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01-consulta-pedido-sin-impresion-automatica|Planes/2026-04-01-consulta-pedido-sin-impresion-automatica.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_ajuste_obligatorios_cliente|Planes/2026-04-01_ajuste_obligatorios_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_bloqueo_pedido_consulta_en_sp|Planes/2026-04-01_bloqueo_pedido_consulta_en_sp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_normalizar_local_retiro_agregar_a_pendiente|Planes/2026-04-01_normalizar_local_retiro_agregar_a_pendiente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_pedido_consulta_eliminar_vista_actual_default_v2|Planes/2026-04-01_pedido_consulta_eliminar_vista_actual_default_v2.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_pedido_consulta_local_dedupe_y_orden_desc|Planes/2026-04-01_pedido_consulta_local_dedupe_y_orden_desc.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_pedido_consulta_lock_temporal_en_proceso|Planes/2026-04-01_pedido_consulta_lock_temporal_en_proceso.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_pedido_consulta_notificacion_todos_boards|Planes/2026-04-01_pedido_consulta_notificacion_todos_boards.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_pedido_consulta_ocultar_recuperados_solido|Planes/2026-04-01_pedido_consulta_ocultar_recuperados_solido.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_permitir_recuperar_local_facturado|Planes/2026-04-01_permitir_recuperar_local_facturado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_regla_bloqueo_recuperar_modificar_pedido_asignado_mensajero|Planes/2026-04-01_regla_bloqueo_recuperar_modificar_pedido_asignado_mensajero.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-01_validaciones_globales_formulario_cliente|Planes/2026-04-01_validaciones_globales_formulario_cliente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-02_fuente-impuesto-mantenimiento-plan|Planes/2026-04-02_fuente-impuesto-mantenimiento-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-02_issue-54_criterios_recuperacion_pedidos|Planes/2026-04-02_issue-54_criterios_recuperacion_pedidos.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-05-frontend-catalog-filtros-precio-color-talla|Planes/2026-04-05-frontend-catalog-filtros-precio-color-talla.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-06-catalog-performance-plan|Planes/2026-04-06-catalog-performance-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-06-catalogo-color-filter-heredar-colores-existentes|Planes/2026-04-06-catalogo-color-filter-heredar-colores-existentes.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-06-home-promociones-marquee|Planes/2026-04-06-home-promociones-marquee.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-06_analisis_mejora_filtro_color_catalogo|Planes/2026-04-06_analisis_mejora_filtro_color_catalogo.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-07_etapa1_1_carga_carrito_sin_modalidad|Planes/2026-04-07_etapa1_1_carga_carrito_sin_modalidad.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-07_etapa1_regresion_carrito_whatsapp|Planes/2026-04-07_etapa1_regresion_carrito_whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-08-frontend-mis-pedidos-collage-items|Planes/2026-04-08-frontend-mis-pedidos-collage-items.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-08_carrito_apro_procesado_bloqueo_por_sesion|Planes/2026-04-08_carrito_apro_procesado_bloqueo_por_sesion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-08_checkout_whatsapp_solo_desde_enlace_agente|Planes/2026-04-08_checkout_whatsapp_solo_desde_enlace_agente.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-08_frontend_cuenta_direcciones_modalidad|Planes/2026-04-08_frontend_cuenta_direcciones_modalidad.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11-whatsapp-agentes-multiples|Planes/2026-04-11-whatsapp-agentes-multiples.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_auditoria_readme_tecnico_realidad_hoy|Planes/2026-04-11_auditoria_readme_tecnico_realidad_hoy.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_azul_heredar_dominio_permitido_ecommerce|Planes/2026-04-11_azul_heredar_dominio_permitido_ecommerce.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_issue-110_contra-entrega_paridad_confirmacion_correo_board|Planes/2026-04-11_issue-110_contra-entrega_paridad_confirmacion_correo_board.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_issue-110_followup_board_cod_delivery_pedido_consulta|Planes/2026-04-11_issue-110_followup_board_cod_delivery_pedido_consulta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_issue-110_frontend_checkout_delivery_pago_contra_entrega|Planes/2026-04-11_issue-110_frontend_checkout_delivery_pago_contra_entrega.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_mejora_flujo_completar_whatsapp_sin_paso_duplicado|Planes/2026-04-11_mejora_flujo_completar_whatsapp_sin_paso_duplicado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-11_resolucion_url_retorno_azul|Planes/2026-04-11_resolucion_url_retorno_azul.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-15-pedido-consulta-optimizacion|Planes/2026-04-15-pedido-consulta-optimizacion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-15_normalizacion_sql_modalidades_pedidos_existentes|Planes/2026-04-15_normalizacion_sql_modalidades_pedidos_existentes.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-15_optimizacion_pedido_consulta_velocidad_notificaciones|Planes/2026-04-15_optimizacion_pedido_consulta_velocidad_notificaciones.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-15_stock-validacion-carrito|Planes/2026-04-15_stock-validacion-carrito.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-16-frontend-zip-with-node-modules|Planes/2026-04-16-frontend-zip-with-node-modules.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-16-no-stock-inaccesible-y-reduccion-errores-consola|Planes/2026-04-16-no-stock-inaccesible-y-reduccion-errores-consola.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-16_frontend_detalle_url_sin_stock_404|Planes/2026-04-16_frontend_detalle_url_sin_stock_404.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-16_frontend_no_mostrar_sin_inventario|Planes/2026-04-16_frontend_no_mostrar_sin_inventario.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-16_frontend_search_no_stock_fadocogrm|Planes/2026-04-16_frontend_search_no_stock_fadocogrm.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-17-frontend-csp-nonce|Planes/2026-04-17-frontend-csp-nonce.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-04-18_checkout_guardar_direccion_domicilio|Planes/2026-04-18_checkout_guardar_direccion_domicilio.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-05_azul-timeout-confirm-status-plan|Planes/2026-05-05_azul-timeout-confirm-status-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-09_alinear_pedido_registros_timezone_rd|Planes/2026-05-09_alinear_pedido_registros_timezone_rd.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-11-issue-157-factura-whatsapp-asignacion-plan|Planes/2026-05-11-issue-157-factura-whatsapp-asignacion-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-12-frontend-checkout-ocultar-direccion-referencia|Planes/2026-05-12-frontend-checkout-ocultar-direccion-referencia.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-12-issue-156-correo-comprobante-envio-plan|Planes/2026-05-12-issue-156-correo-comprobante-envio-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-27-localemenu-no-theme-toggle-plan|Planes/2026-05-27-localemenu-no-theme-toggle-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-29-frontend-reactividad-no-adjust-state-on-prop-change|Planes/2026-05-29-frontend-reactividad-no-adjust-state-on-prop-change.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-29_frontend_seo_tecnico_textual_plan|Planes/2026-05-29_frontend_seo_tecnico_textual_plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-05-30_notificaciones_review_email|Planes/2026-05-30_notificaciones_review_email.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/2026-06-01-notificaciones-retiro-tienda|Planes/2026-06-01-notificaciones-retiro-tienda.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/20260513-comprobante-cod-delivery-etiqueta-plan|Planes/20260513-comprobante-cod-delivery-etiqueta-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/20260515-190009-banner-home-auto-sustitucion|Planes/20260515-190009-banner-home-auto-sustitucion.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/20260525-110406-envio-nacional-destino-etiqueta|Planes/20260525-110406-envio-nacional-destino-etiqueta.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/20260528-182431-whatsapp-comprobante-monto-a-pagar|Planes/20260528-182431-whatsapp-comprobante-monto-a-pagar.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/20260529-193100-recentes-persistencia-plan|Planes/20260529-193100-recentes-persistencia-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Planes/issue-55-plan|Planes/issue-55-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Requisitos/requirements|Requisitos/requirements.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - cache-servidor-backend-busqueda-optimizada|Spec - cache-servidor-backend-busqueda-optimizada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - carrito-checkout-whatsapp|Spec - carrito-checkout-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - checkout-registro-cliente-existente-estado|Spec - checkout-registro-cliente-existente-estado.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - checkout-whatsapp-distribucion-equitativa|Spec - checkout-whatsapp-distribucion-equitativa.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - externalizar-secretos-backend|Spec - externalizar-secretos-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - formato-mensaje-carrito-whatsapp|Spec - formato-mensaje-carrito-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - mejorar-mensaje-conexion-backend|Spec - mejorar-mensaje-conexion-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - onboarding-tour|Spec - onboarding-tour.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-avanzada-rendimiento-web|Spec - optimizacion-avanzada-rendimiento-web.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-cuellos-botella-lentitud-frontend|Spec - optimizacion-cuellos-botella-lentitud-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-endpoints-frontend-backend|Spec - optimizacion-endpoints-frontend-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-rendimiento-carga-catalogo-producto|Spec - optimizacion-rendimiento-carga-catalogo-producto.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - rendimiento-imagenes-catalogo-portada|Spec - rendimiento-imagenes-catalogo-portada.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - precio-nivel-cliente-carrito|Spec - precio-nivel-cliente-carrito.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - whatsapp-cliente-existente-filas-anuladas|Spec - whatsapp-cliente-existente-filas-anuladas.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - pedidos-acceso-por-cuenta|Spec - pedidos-acceso-por-cuenta.md]] (2026-11-02, aprobada por el dueño)

### UX

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-28_mejora_ux_responsive_pedido_registros|Planes/2026-03-28_mejora_ux_responsive_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-28_optimizacion_responsive_pedido_registros|Planes/2026-03-28_optimizacion_responsive_pedido_registros.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-28_pedido-registros-imagenes-homogeneas|Planes/2026-03-28_pedido-registros-imagenes-homogeneas.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-28_reubicar_resumen_arriba_colapsable|Planes/2026-03-28_reubicar_resumen_arriba_colapsable.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-29_ux_mover_acciones_principales_al_resumen_lateral|Planes/2026-03-29_ux_mover_acciones_principales_al_resumen_lateral.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-03-29_ux_pedido_registros_prerequisitos_agregar_estado_paneles|Planes/2026-03-29_ux_pedido_registros_prerequisitos_agregar_estado_paneles.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-04-06-catalogo-filtros-range-unico-swatches-chips|Planes/2026-04-06-catalogo-filtros-range-unico-swatches-chips.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-04-08_pedidos_replicar_estructura_visual|Planes/2026-04-08_pedidos_replicar_estructura_visual.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-04-10_frontend_pedidos_alineacion_visual|Planes/2026-04-10_frontend_pedidos_alineacion_visual.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Planes/2026-05-18-checkout-mobile-item-card-space-plan|Planes/2026-05-18-checkout-mobile-item-card-space-plan.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Sistema de diseño/kelor/MASTER|Sistema de diseño/kelor/MASTER.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Sistema de diseño/kelor/pages/backend-downtime|Sistema de diseño/kelor/pages/backend-downtime.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Sistema de diseño/kelor/pages/cart-whatsapp-share|Sistema de diseño/kelor/pages/cart-whatsapp-share.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Sistema de diseño/kelor/pages/catalog|Sistema de diseño/kelor/pages/catalog.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/Sistema de diseño/kelor/pages/product-detail|Sistema de diseño/kelor/pages/product-detail.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/UX - checkout-whatsapp-distribucion-equitativa|UX - checkout-whatsapp-distribucion-equitativa.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/UX - formato-mensaje-carrito-whatsapp|UX - formato-mensaje-carrito-whatsapp.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/UX - mejorar-mensaje-conexion-backend|UX - mejorar-mensaje-conexion-backend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/UX - optimizacion-cuellos-botella-lentitud-frontend|UX - optimizacion-cuellos-botella-lentitud-frontend.md]]
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/UX/UX - optimizacion-rendimiento-carga-catalogo-producto|UX - optimizacion-rendimiento-carga-catalogo-producto.md]]

[[Proyectos|Todos los proyectos]] · [[GeboArt.Dev/Estructura de proyectos|Estructura común]]

- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Diagnostico - domicilio tras retorno Azul 2026-11-08|Diagnóstico domicilio tras retorno AZUL (2026-11-08)]] — contraste con fix nacional; causa runtime pendiente.
