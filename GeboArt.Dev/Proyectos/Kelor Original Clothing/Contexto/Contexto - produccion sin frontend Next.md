---
tags: [kelor, contexto]
tipo: contexto
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# Contexto: producción sin el frontend Next

Proyecto: [[KOC]]

**Hecho (dueño, 2026-11-03):** en producción **no existe** el frontend Next (Node.js) ni las integraciones del backend que se han hecho para él. En producción sigue funcionando la **tienda MVC antigua** (`CapaPresentacionTienda` con vistas y JS jQuery, más `CapaClienteTienda`), contra el backend de producción.

Al hablar de "producción", tener en cuenta lo que esto implica:
- Lo que figura como "en desuso" en la tienda MVC (ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]]) es lo que **usan hoy los clientes de producción**.
- `development` y staging tienen el Next. Producción tiene el MVC. Cualquier cierre de endpoints que use el MVC rompe producción si se despliega allí antes que el Next.
- Varios cambios ya hechos o en curso dejan inoperantes funciones del MVC para las cuentas:
  - [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - activacion-sin-token|activación sin token]] (#235, fusionado en `development`): la activación por enlace sin token y la autoactivación por URL del MVC.
  - [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]] (#236/#237): "Mis órdenes", detalle y productos de la orden y validación de cupón (`Orden_Compra.js`, `Carrito_Compra.js`). Responden con la denegación canónica.
  - [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|restablecer clave]] (2026-10-26): el modal "olvidé mi contraseña" del MVC.
- **Regla:** el backend de `development` (2.0.0 y lo que venga) **no se despliega en producción sin el frontend Next**, o sin una decisión explícita del dueño sobre qué funciones del MVC se pierden. Refuerza R-PROD de Pendientes.
- Las notas que hablan de "antes de producción" (Q-08, M-1, secretos, `CART_LIFETIME_DAYS`) se refieren a la **puesta en producción del Next con el backend nuevo**, no a un despliegue aislado del backend.

## Aclaración del dueño (2026-11-03)
- Cuando `development` se despliegue en producción, la tienda MVC de producción **quedará desfasada**. El despliegue a producción lleva el Next, que **sustituye a la tienda MVC**.
- **Consecuencia para los fixes:** que un endpoint lo use solo la tienda MVC no impide cerrarlo en `development`. Producción sigue con el backend antiguo hasta ese despliegue.
- **Pendiente para ese despliegue:** planificar el corte. Hay que decidir si se redirigen las URLs de la tienda MVC al Next o se retira, y qué pasa con los clientes que tengan sesión o carrito en la MVC. Junto con ese corte se aplican Q-08, los secretos y `CART_LIFETIME_DAYS` de producción.
