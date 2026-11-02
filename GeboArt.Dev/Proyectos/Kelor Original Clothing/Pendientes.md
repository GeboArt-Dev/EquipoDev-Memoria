---
tags: [kelor, pendientes]
tipo: pendientes
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Pendientes - Kelor Original Clothing

Trabajo identificado y aplazado por el dueño (2026-10-23). En curso aparte: C-2 (vaciar carrito ajeno), registro web que duplica clientes y regresiones de React Doctor.

## Tienda MVC antigua (decisión del dueño 2026-10-25)
- Fix restablecer clave (2026-10-26): `CLIENTE_MODIFICAR_CLAVE_TIENDA_WEB`, `CLIENTE_BUSCAR_CORREO_WEB` y `SendEmail_Restablecer_Clave` pasan a `[NonAction]` (toma de cuenta, enumeración y spam). El modal "olvidé mi contraseña" de la tienda MVC (`Scripts/Kelor/Clientes.js`) queda inoperante; la recuperación válida es la del Next con token de un solo uso.
- La tienda MVC (`CapaPresentacionTienda` vistas/JS jQuery, `CapaClienteTienda`) está **en desuso**: la sustituye el repo `frontend` (Next). Tras el C-2, un cliente con cuenta ya no puede usar su carrito ahí (sin JWT); como invitado sí. Planificar su retirada o redirección a la tienda Next y eliminar sus endpoints/JS muertos (incluye C-8).

## Infraestructura y despliegue
- **Secretos backend (ADR 014), pendiente del dueño:** ~~commit/push y PR a `development`~~ (PR #232 fusionado, 2026-10-28); ~~T-01~~ (dio NO: [[Fix - secretos-dentro-del-sitio]]); ~~archivos dentro de cada sitio y variables con solo el nombre~~ (1.2.1, PR #233, desplegado y verificado por el dueño, 2026-10-29); smoke test de staging que no dé por buena la pantalla de Cloudflare Access (service token); borrar `_secretos\` del servidor cuando el fix esté desplegado; script T-SQL de desarrollo; limpiar `.pubxml` locales; rotación. **Fase 2 (producción) sin autorizar: no desplegar `development` en producción hasta entonces (R-PROD).** Pasos en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Guía - secretos backend|Guía - secretos backend]].
- **Logs de trazas de Admin borrados en cada despliegue**: el sync de msdeploy elimina `App_Data` (incluido `admin-trace-*.log`, que registra correos no enviados). Opción: `-skip` para `App_Data` en staging o mover el log. Hallado en [[Fix - secretos-dentro-del-sitio]] (2026-10-29).
- **Deuda técnica frontend (prioridad baja): complejidad de componentes de imagen.** React Doctor (`no-high-complexity-react-function`, PR frontend #232, commit `6831a08`) avisa en `components/home/ProductCardImage.tsx:28` y `components/BannerGallery.tsx:261` (`GalleryTileInner`). No es un bug: demasiados caminos condicionales en un solo componente. Propuesta, en un PR propio con `/fix` y sin cambiar lo que se ve: 1) tipar las 22 props `any` de `ProductCardImage` (lo más valioso); 2) extraer `ProductCardBadges` (stock bajo, etiqueta) y el bloque de imagen; 3) separar `GalleryTileProductCaption` y `GalleryTileCategoryCaption`. Verificar con `npx react-doctor@latest --scope changed --base development` y jest. Relacionado: [[Revisión - rendimiento-imagenes-catalogo-portada]] (2026-10-29).
- **Automatizar la ejecución de migraciones SQL** (DbUp o PowerShell + sqlcmd) con histórico `dbo.SCRIPTS_EJECUTADOS` (nombre, checksum SHA-256, fecha, entorno, commit) para no ejecutar dos veces; `rollback_*` solo manual; scripts marcados `-- @manual` (recálculos masivos) con aprobación; baseline de lo ya aplicado; dev automático y prod con aprobación (GitHub Environments). Decidir: workflow en DataBaseMs vs backend, rama por entorno (DataBaseMs solo tiene `master`) y si site4now admite IPs de GitHub Actions (si no, runner self-hosted).
- ~~**Token de purga de caché escrito en código** (`TiendaCacheNotificador.cs:32`) y versionado en `Web.config` / `Web.Staging.config`: quitar el valor por defecto, sacarlo de los `.config` versionados y rotarlo.~~ → resuelto en fase 1 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] (2026-10-28, sin commit aún).
- ~~**Contraseña SMTP en el código**: `backend/CapaPresentacionTienda/Controllers/AccesoController.cs` ~L37-38 (`DefaultOtpFromPassword`, remitente del OTP) y `ClienteController.cs` ~L3036 (`fromPassword`), versionada en el historial de git. Rotarla y moverla a variable de entorno o `appSettings` no versionado (hallado en el fix #27, 2026-10-26).~~ → resuelto en fase 1 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] (2026-10-28, sin commit aún).
- ~~**Cadena de conexión con usuario y contraseña en texto plano** en `CapaPresentacionTienda/Web.config` (versionado): sacarla del repo (transformaciones/variables del servidor o secretos del pipeline) y rotar la contraseña. Hallado durante el fix de registro duplicado (2026-10-25).~~ → resuelto en fase 1 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] (2026-10-28, sin commit aún).
- **ISR**: inicio (`revalidate=60`) y ficha (`30`) pueden tardar ~2 min en reflejar un cambio de política de ofertas; opción: `revalidatePath` desde el admin al guardar.
- Despliegue del lote ADR 012/013/C-5: aplicar en prod la migración 2026-10-25 (función de precio de invitado) y comprobar `SELECT CODIGO, PRECIO FROM CLIENTE WHERE RTRIM(LTRIM(CODIGO))='0'` (el invitado usa `'0'`).
- **Lote fusionado (2026-10-26)**: migraciones 2026-10-22…29 aplicadas y verificadas en la BD dev; DataBaseMs #12 y #13 (`master`); backend #227 (hotfix), #226 y #228; frontend #227, #229 (deploy y checks de PR separados) y #228 en `development` (deploy automático). Antes del merge se verificó en local el código combinado: lint 0 errores, typecheck, jest 634/634 y build. Alerta CodeQL `cs/user-controlled-bypass` de `ClienteController` descartada por el dueño como falso positivo. Pendiente: comprobar el resultado de los deploys y llevar a producción (migraciones en la BD de producción antes del backend).
- Ramas ya fusionadas que se pueden borrar (con confirmación del dueño): `fix/carrito-checkout-whatsapp`, `fix/riesgos-seguridad-registro`, `fix/lint-deploy-tests`, `hotfix/sql-injection-contador-carrito`; y `fix/riesgos-precio-carrito` (nunca se fusiona: contiene commits antiguos con atribución a Claude; su contenido está en `fix/riesgos-seguridad-registro`).
- `master` del backend y del frontend está parada desde 2026-05; el despliegue real sale de `development`. Definir el flujo de producción.

## Datos (verificaciones del dueño)
- **B-7 (QA ADR 013)**: auditar formatos de `PRODUCTO_OFERTA.FECHA_FINAL`; las ofertas fuera de `dd/MM/yyyy` dejan de aplicarse en el carrito.
- Checklists manuales pendientes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - 012-carrito-compartido-flag-volumen-y-token]] (Q-01/Q-03/Q-04/Q-06), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - precio-nivel-cliente-carrito]] (14 pasos, matriz §8.2) y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo]] (migración 2026-10-28, consulta de duplicados previos, `tests/cupon_consumo_atomico.sql`).
- Fila duplicada de prueba del cliente `18492019391` (CODIGO_ID 15769 renombrada a `-DUP` en dev): limpiar cuando se corrija el registro duplicado.

## Cupón (tras el fix de sesión y consumo atómico)
- **B-2**: en Azul, si falla entre crear el pedido y consumir el cupón, queda descuento sin cupón gastado → consulta de conciliación (pedidos con CUPON y DESCUENTO > 0 sin fila en `TIENDA_BONOS_CLIENTE_WEB`).
- **B-3**: el SP `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` no usa transacción; envolver con `BEGIN TRAN` + `XACT_ABORT`.
- **B-1**: el rollback de 2026-10-28 deja los mensajes del SP en ASCII (inocuo).
- Endpoints legacy `TIENDA_ORDEN_PEDIDO_INSERTAR_ENVIO_WEB` / `RECOGIDA_LOCAL_WEB` siguen marcando el cupón con `IF NOT EXISTS`; un perdedor de carrera recibiría error SQL.
- Cuando `PRECIO_CAMBIADO` llega por cupón rechazado, el resumen del checkout sigue mostrando el descuento local (`onConfirmNewTotal`).

## Acceso por cuenta (resto del C-2)
- Frontend: las mutaciones del carrito (cart-store.ts ~L703, 717, 940, 1322, 1387, 1419, 1464) llaman a callWithSessionRetry sin usedCartCode; pasarles clientCode para no marcar sesión perdida cuando el código local es de otra cuenta.
- Backend: CD_Carrito.IsCtCode (L21) quedó sin uso; eliminarlo.
- `ensureCheckoutCartItemsSynchronized` (CartCheckoutView ~L5942-5958) borra el carrito remoto (`eliminarTodo`) y reinserta línea a línea; si la sesión caduca entre llamadas, el remoto queda vacío o a medias (el local se conserva y se resincroniza tras login). Sustituir por un reemplazo atómico en servidor.
- `TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` y `TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB` permiten leer cualquier pedido por su código. Los usa Next (`app/api/payments/azul/status/route.ts:240-243`, `app/api/account/orders/[orderCode]/products/route.ts:307`); el estado del pago Azul puede correr sin sesión. Requiere diseño: verificar en servidor que la orden pertenece a la cuenta y definir el estado del pago sin sesión.
- Aplicar `CartAccountGuard` (la cuenta exige su propia sesión) a las consultas que reciben `CLIENTE_ID`/`CLIENTE` del request en `TiendaController`: `TIENDA_ORDEN_PEDIDO_CONSULTA_WEB`, `PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB`, `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`, `TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB`, `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`.
- Frontend: una línea quitada con la sesión perdida reaparece al recuperar la sesión (el servidor la conserva); definir comportamiento. `/api/account/bootstrap` llama a `fetchCount` sin manejar `SESION_REQUERIDA`.
- Revisar `AZUL_PAGO_ESTADO_WEB` (estado del pago por `CLIENTE_ID` del request) y los callbacks `AZUL_PAGO_CONFIRMAR_WEB` / `_PRUEBA` (protegidos hoy por hash y pedido temporal).

## Precio y carrito (sugerencias del code-reviewer)
- Carrera en el recálculo: `PRECIO` y `CLIENTE_PRECIO` en dos `UPDATE` separados (migración 2026-10-26); unificar o bloquear con `UPDLOCK, HOLDLOCK`.
- Doble recálculo en el pago Azul (`CarritoController` ~L4080 y ~L4687).
- El registro de WhatsApp recalcula también un carrito ya compartido (`ClienteController` ~L1758); valorar respetar HU-09.
- `fetchItems` permite leer las líneas de cualquier carrito solo con el código (C-2 del ADR 012, lectura); oráculo residual de 1 bit en `ESTADO`.
- C-7: el catálogo muestra el nivel de cualquier `CLIENTE_ID` de la query (solo visualización).
- C-8: la tienda MVC antigua no tiene JWT y pasa a PRECIO1.
- Validar en servidor el `COSTO_ENVIO` del flujo WhatsApp (hoy solo se muestra en el correo).
- Código muerto: endpoint `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` (ignora `PRODUCTO_CODIGO`).

## Registro de clientes (tras el fix de registro duplicado)
- Revisar los otros caminos que insertan clientes: `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` y alta desde el admin (mismo riesgo de duplicado con inactivos o formatos distintos).
- La segunda defensa (`ClienteConflictoIdentidadExiste` y el `NOT EXISTS` del SP de inserción) compara cadenas crudas; una carrera entre dos registros con formatos distintos de teléfono pasaría. Normalizar o índice único sobre el teléfono normalizado.
- `CLIENTE_CONSULTA_IDENTIDAD_WEB` carga toda la tabla CLIENTE en cada petición anónima: sustituir por un SP con `@CORREO`/`@CELULAR` normalizados.
- Limitar frecuencia (rate limit) de registro, búsqueda de cliente existente y OTP (enumeración).
- Texto `RegistroMensajeActivarCuenta` dice "con este teléfono" aunque la coincidencia sea por correo.
- Confirmar con asesores que pueden tratar solicitudes de vinculación sobre clientes inactivos (H-2 del QA).
- H-7 (QA): `CLIENTE_REGISTRO_EXISTENTE_BUSCAR_WEB` y `SOLICITAR_OTP_WEB` devuelven `CODIGO`/`NOMBRE` antes de verificar el OTP (preexistente; el frontend lo usa en `CartCheckoutView.tsx` ~L3660). Dejar de devolverlos antes del OTP.
- Caso límite (reviewer ronda 3, `ClienteController.cs` ~L913): dos o más filas inactivas del mismo cliente (exacto inactivo + otra inactiva solo con el teléfono) responden `CORREO_EN_OTRA_CUENTA` en vez de `VALIDACION_ASESOR`. Sin INSERT ni riesgo; opción: con el exacto inactivo descartado y ninguna activa, `VALIDACION_ASESOR` con `Principal` = el exacto.
- H-6 (QA): no hay test automático de `DIRECCION` en la respuesta de verificar OTP; falta un seam para `CLIENTE_SEGURIDAD_OTP_VERIFICAR_WEB`.
- `Trace.TraceError` solo deja rastro si hay un trace listener en `Web.config`; confirmar que existe en producción.
- Limpiar en dev el duplicado `18492019391` (15769 inactiva `-DUP` / 15771 activa): consolidar pedidos, carrito y nivel de precio.

## Calidad
- **M-A CORREGIDO** (fix `perfil-checkout-no-borrar-datos`, 2026-10-26): el checkout ya no borra la fecha de nacimiento ni renombra la cuenta. Deuda: la llamada `modificarClienteTienda` del checkout ya no tiene efecto práctico (no envía fecha); valorar retirarla del frontend o crear un endpoint de perfil real con su pantalla. Hay 8 fechas de nacimiento legadas que no están en `dd/MM/yyyy`.
- Cambio de correo o celular de la cuenta: desde el fix de restablecer clave (2026-10-26), `CLIENTE_MODIFICAR_TIENDA_WEB` ya no los cambia (se fuerzan desde la cuenta). Cambiarlos requiere un flujo propio, con reautenticación y verificación del dato nuevo (`/feature`).
- `ResolveCodigoIdPorCodigo` usa `CLIENTE_BUSCAR_TIENDA_WEB` (filtra `PRECIO=3` y `RESTABLECER=1`): el perfil de las cuentas fuera de ese filtro no se sincroniza desde el checkout. Falla cerrado; valorar resolverlo con el criterio del login.
- `Views/Acceso/Restablecer.cshtml` quedó huérfana (sin GET con token): retirarla con la tienda MVC. Los mensajes de `CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB` distinguen token inválido, usado o expirado.
- Política de clave solo en el cliente: `CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB` (ruta de restablecimiento del Next) solo exige clave no vacía; el mínimo de 6 está en el frontend. Validarlo también en el servidor.
- **Hallazgos de seguridad del code-reviewer (fix #27, 2026-10-26; preexistentes):**
  - **Mayor**: `AccesoController.Restablecer` (~L1136-1170) cambia la contraseña de cualquier `Clienteid` sin autenticación ni token de restablecimiento, y además `int.Parse` sin validar lanza una excepción. Requiere `/fix` urgente.
  - **Mayor**: la cookie `CLIENTE_ID` no va firmada y se escribe sin `HttpOnly` ni `Secure` (`AccesoController` ~L648-653), pero se usa como identidad en `CarritoController` (~L4434, ~L5460).
  - **Menor**: `RefreshJwt` no revoca ni registra los refresh tokens rotados.
- Alertas CodeQL abiertas en la rama principal del backend desde 2026-10-22 (no son del lote de riesgos): #26 `cs/user-controlled-bypass` en `CarritoController.cs` (hoy L4390, `AZUL_PAGO_PREPARAR_WEB`) y #27 en `AccesoController.cs:795`. **#26 analizada (2026-10-26)**: falso positivo; la condición solo valida "CLIENTE_ID requerido". La autorización está en `DenyCartAccount` (L4456) y en la segunda comprobación (L4749) con el JWT (C-2). **Descartada por el dueño como falso positivo, con justificación (2026-10-26).** Se desaconsejó la propuesta de "rechazar si sesión y request difieren", porque rompería el pago de un carrito de invitado `CT…` con sesión iniciada y probablemente no cerraría la alerta. Refuerzo opcional: usar `PricingSub()` como `clienteId` con sesión y rechazar solo los códigos de otra cuenta. **#27 CORREGIDA (PR #229 fusionado; CodeQL la marcó como fixed el 2026-10-26).** Era un hallazgo real:, aunque fue descartada como "mitigated" el 2026-10-26: `otpRequired` sale del parámetro del request `OTP_REQUIRED` (L756). Llamando a `LoginJwt` directamente sin ese parámetro se obtiene el JWT con solo correo y clave, sin OTP. El BFF siempre manda "1", pero el backend es público. Recomendación: reabrir la alerta y hacer un `/fix` para que el servidor decida si el OTP es obligatorio (no el request), con test de regresión. El "navegador de confianza" (JWT firmado y ligado a sub y email) es correcto.
- Tests que leen el código fuente como texto (`CheckoutAmountsTests.cs`, `Adr012QaContractTests.cs`): sustituir por tests de comportamiento o aislarlos como contract tests.
- `InlineNotice` sigue con `amber-700` (contraste no revisado).
- React Doctor (preexistente, 16 hallazgos; el lote ADR 012/013/C-5 no añadió ninguno): error `effect-needs-cleanup` en `NavigationFeedbackBar.tsx:34`; complejidad alta en `ProductCard.tsx` (~L314, 27/22) y `ProductDetailView.tsx` (~L238, 41/44) → extraer subcomponentes/hooks; avisos en `AuthLoginForm`, `AuthRegisterForm`, `NotificationCaptureForm`, `WhatsappPreviewSnippet`, `BackendAvailabilityBanner`, `ContentState`. El hook local `--staged` reporta archivos completos: usar `--scope changed`.
- `eslint` preexistente en `CartCheckoutEmailAliasRegression.test.tsx` (`prefer-const`, variable sin uso).

## Herramientas del equipo (uso de tokens)
- Asignar un modelo más barato a los subagentes `equipo-dev:frontend-dev` (21 % del uso).
- Revisar qué carga el plugin `equipo-dev` (73 % del uso) y desactivarlo en proyectos que no lo usen.
- Regla en el CLAUDE.md del proyecto: no leer entero `frontend/components/cart/CartCheckoutView.tsx`.
- La convención `Inicio.md` por proyecto colisiona en el grafo (identifica notas por nombre) cuando haya más de un proyecto.

## Identidad del cliente por CODIGO = teléfono (ADR 016, tras la feature del 2026-10-29)
- **Despliegue (dueño):**
  - ~~Commit~~ hecho el 2026-10-29 en la rama `feature/identidad-cliente-por-codigo-telefono` de cada repo:
    - DataBaseMs `cb5160d` (desde `master`);
    - backend `c93753c` y frontend `c907359` (desde `origin/development`).
  - Push y PR hechos el 2026-10-29: DataBaseMs #14 (a `master`), backend #234 y frontend #233 (a `development`). Falta revisar los checks de CI y el merge, que autoriza el dueño.
  - Orden: BD → backend → frontend.
- **SP sin migración:** `CLIENTE_TIENE_CLAVE_WEB` y `CLIENTE_VINCULACION_SOLICITUD_INSERTAR/CONSULTA/RESOLVER_WEB` solo existen en `DataBaseMs/store procedure/`; ninguna migración los crea.
  - En dev los aplicó el dueño a mano el 2026-10-29.
  - Hay que aplicarlos en producción antes de la migración 2026-10-30, o añadirlos a una migración.
- **Checklist manual en staging:** 10 puntos en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - identidad-cliente-por-codigo-telefono|QA - identidad-cliente-por-codigo-telefono]]:
  - flujo completo de WhatsApp;
  - correo de activación;
  - desactivar y reactivar desde el admin;
  - `UPDLOCK` con peticiones simultáneas.
- **R-10:** antes de producción, ejecutar la consulta A-6 del ADR 016 (solo lectura). Lista las fichas que parecen pendientes de activar pero pueden ser bajas antiguas (35 DO en dev). El asesor vuelve a desactivar las que sean bajas, y así quedan marcadas.
- **Seguridad:**
  - La acción pública `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` (sin token) activa una ficha pendiente con solo CODIGO + CORREO. Cerrarla o exigir token.
  - Limitar la frecuencia de `SendEmail_ACTIVACION_CLIENTE` (revisión del ADR 016).
- **Normalizar CODIGO no telefónico:** 129 clientes activos en dev no tienen un CODIGO DO de 10 dígitos (11 dígitos, `+1…`, `+44…`, otros prefijos, `OFERTA`…). Funcionan como antes (D-11), pero no pueden usar registro ni OTP con la regla nueva.
- **Consolidar CODIGO duplicados:** 40 teléfonos DO con 2 fichas activas en dev (81 filas). Hoy decide P-11 y el asesor ve un aviso.
- **Perfil (P-4):** `CLIENTE_MODIFICAR_TIENDA_WEB` sigue bloqueando por filas ANULADO y valida el teléfono con 10 a 15 dígitos. `AuthCard.tsx` (sin uso) conserva la validación antigua.
- **Etiquetas del admin:** validar con el negocio los textos "Validar identidad" y "Cliente existente sin correo válido".
- **Copia local de secretos:** `_secretos\` en la carpeta raíz local del proyecto contiene la cadena de conexión de dev en texto plano. Borrarla o protegerla, y rotar esa contraseña.

## Rendimiento de imágenes (ADR 015 y fix 1.3.1, 2026-10-30)
Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-formato-imagen-lcp-movil|Fix - cache-formato-imagen-lcp-movil]]. Patrón en [[Aprendizaje - cdn ignora vary accept en next image]].
- ~~**Merge y despliegue (dueño):** frontend PR #234 (v1.3.1)~~ fusionado el 2026-10-30.
- ~~**Purga única al desplegar #234:**~~ hecho: el 2026-10-30 `BLTOMALANE-M.jpg` w=384 y el resto del catálogo salen en WebP desde Cloudflare (HIT), pidan JPEG o WebP. purgar `/_next/image*` en Cloudflare (o "Purge everything") para quitar los JPEG ya cacheados, entre ellos `BLTOMALANE-M.jpg` en `w=384` (prueba con curl del 2026-10-29). Después, seguir los pasos de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue §7]].
- ~~**Caché de imágenes borrada en cada despliegue**~~ y ~~**automatizar los pasos posteriores**~~: resueltos en la rama `fix/automatizar-post-despliegue` (v1.3.4, QA y revisión APROBADO, 2026-10-30). Ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - automatizar-post-despliegue|Fix - automatizar-post-despliegue]].
  - PR #237 (commit `53a7ba2`) abierto el 2026-10-30. Falta merge y despliegue. Configurar en GitHub `CF_API_TOKEN` (secreto de repo; token creado el 2026-10-30), `CF_ZONE_ID` (variable de repo) y `SITE_URL` (variable en `development` y `production`). En el primer despliegue real, confirmar que `.next/cache/images` sigue en el servidor (la exclusión por regex de lftp no se probó con lftp real) y revisar los avisos de los pasos nuevos en el log de Actions.
- **Medir:** repetir Lighthouse en la portada de test (mediana de 3) después de purgar y calentar. Referencia del 2026-10-30, antes de #234: móvil Perf 73, FCP 1,6 s, LCP 5,0 s, TBT 300 ms, CLS 0,017; escritorio Perf 99, LCP 0,8 s, CLS 0. Antes del ADR 015: móvil 47 / LCP 7,7 s; escritorio 82 / LCP 2,0 s / CLS 0,15.
- **Validación del dueño:** HU-05 y HU-08 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - rendimiento-imagenes-catalogo-portada|la spec]] siguen pendientes.
- **LCP móvil (mejoras no implementadas):** el LCP de 5,0 s es simulado; el observado es 1,1 s.
  - Evitar el redirect `/` → `/es` (~300 ms reales por entrada) con una regla en Cloudflare, revisando antes la negociación de idioma del proxy.
  - Optimizar los SVG del logo (~87 KB cada uno; svgo o PNG/WebP).
  - Añadir un ancho de ~320 px en `imageSizes`: con DPR 1,75 el tile necesita 318 px y se descargan 384. Contradice ADR 015 D1 y obliga a recalentar, así que pasa por el arquitecto.
  - Diferir las imágenes de los carruseles de la portada: 20 lazy arrancan a 836 ms y compiten con el LCP. Contradice ADR 015 D4 y cambia lo que se ve, así que pasa por el arquitecto.
- **Menores de revisión** ([[Revisión - fix-cache-formato-imagen-lcp-movil]] y [[Revisión - rendimiento-imagenes-catalogo-portada]]):
  - `__tests__/lib/next-image-accept.test.ts` usa la API privada `ImageOptimizerCache.validateParams` y las cabeceras `x-middleware-request-*`. Revisarlo al actualizar Next antes de tomar un fallo por regresión.
  - Reforzar la aserción de rutas que no son imagen (líneas 100-106): `x-middleware-override-headers` no debe contener `accept`.
  - Sacar "Versión actual del frontend" (README:236) de la sección de ADR 016 a un bloque común.
  - `AccountMenu.tsx:308`, `Breadcrumbs.tsx:54,77`, `LanguageToggle.tsx:96` y `ui/ContentState.tsx:64` usan `prefetch={false}` sin `IntentLink` y pierden la precarga por hover.
  - Las alturas `min-h` previas a la hidratación en `SiteHeader.tsx:984` deben volver a medirse si cambia el contenido del encabezado (filas, promo, buscador).
  - `scripts/warm-image-cache.mjs` no se ha probado aún contra un servidor real con redirecciones o cuerpos grandes; solo con tests del core.

## Primera carga y pool IIS (fix keepalive 1.3.2, 2026-10-30)
- **Diagnóstico 2026-11-01:** el ping funciona (IIS registra `/api/public/config` cada ~2 min y Node no se reinicia), pero la primera visita sigue en ~11 s por las llamadas de categorías de la portada (`TIENDA_PRODUCTO_BUSCAR_WEB` ×4 y dos más), que terminan 5-8 s después del resto. Pendiente: corregir la cadena de llamadas y la caché de la portada, los 404 de `/api/public/menu` y `/api/public/i18n/es`, y la elección del `node.log` en `deploy.yml` (los nombres no tienen 14 dígitos). Ver [[Aprendizaje - pool iis compartido se duerme]].
  - Fix preparado el 2026-11-01 y ampliado el 2026-11-02: rama `fix/primera-carga-portada` (v1.3.5), QA y revisión APROBADO; incluye la caché servida mientras se refresca y el calentamiento desde el keepalive. PR #238 (commit `6e30080`) abierto el 2026-11-02; React Doctor resuelto (commit `6c594ac`, 100/100 en local); falta merge y despliegue; después medir en test la primera visita tras más de 20 min sin tráfico. Ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada|Fix - primera-carga-portada]].
Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - keepalive-pool-iis|Fix - keepalive-pool-iis]] y [[Aprendizaje - pool iis compartido se duerme]].
- **Merge y despliegue (dueño):** frontend PR #235 (`fix/keepalive-pool-iis`, commit `b733aac`, v1.3.2) abierto hacia `development` el 2026-10-30. Falta revisar CI, fusionar y desplegar.
- ~~**Configurar el pool `development-test`:**~~ añadir `KEEPALIVE_URL` y `KEEPALIVE_ALLOWED_HOSTS` en sus variables de entorno, reciclar y confirmar `[keepalive] activo` en `node.log`. Pasos en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue §7]]. **Hecho 2026-10-30:** `node.log` muestra `[keepalive] activo (intervalo ~120 s).`, sin aviso TLS ni errores de build.
- **Medir el efecto real:** dejar test más de 20 min sin visitas y medir `/es`. Debe responder en ~0,4 s, no en ~12 s.
- **Cloudflare:** comprobar que Access, el WAF o las reglas de redirección no bloquean `/api/keepalive`.
- **Soporte del hosting:** preguntar por `idleTimeoutAction = Suspend` y `preloadEnabled = true` en `TiendaFrontendTest` y `tiendabackendtest`.
- **64 bits:** probar la generación de PDF del admin (IronPdf) en el pool ya pasado a 64 bits.
- **Pool compartido:** los 4 sitios comparten proceso y 3 GB de memoria. Valorar separarlos en producción si el hosting lo permite.
- **Seguridad: `NODE_TLS_REJECT_UNAUTHORIZED=0` en el frontend de test.** El `node.log` del 2026-10-30 11:54 (TiendaFrontendTest) muestra el aviso de Node. En el código solo se fija en desarrollo (`next.config.js:13-14`), así que viene de la configuración del servidor: variables del pool, `.env.production` o variables del sistema. Desactiva la verificación TLS de todas las llamadas del servidor Node (por ejemplo, al backend): riesgo de MITM. Localizar el origen, quitarlo y confirmar que el aviso desaparece de `node.log`.
  - Verificado el 2026-10-30 tras desplegar el PR #236: el `node.log` de TiendaFrontendTest ya no muestra el aviso de `NODE_TLS_REJECT_UNAUTHORIZED`. Queda confirmar que no aparecen errores de certificado en las próximas horas.
  - Origen localizado (2026-10-30): `.env.production` línea 2 (versionado, se copia en cada despliegue), introducido en el commit `d640a8a` (2026-06-18, Zero Trust y CORS). Los hosts a los que llama el servidor (`tiendabackendtest`, `www`, `tiendafrontendtest`) tienen certificado Let's Encrypt válido hasta 2027-01-11, y Node con verificación activa conecta sin error. Quitarlo es seguro. Tras desplegar, vigilar errores TLS en `node.log`.
  - Fix preparado (2026-10-30): PR #236 (`fix/tls-verificacion-produccion`, commit `1968194`, v1.3.3), QA y revisión APROBADO. Falta merge y despliegue. Tras desplegar: el aviso desaparece de `node.log`, sin errores TLS y la tienda muestra productos. Menores del test: regex tolerante a espacios en `KEY = 0` y exigir el archivo en CI. Ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - tls-verificacion-produccion|Fix - tls-verificacion-produccion]].
- **Menores de revisión (no bloquean):**
  - Tests del filtro de runtime de `register()`, del timeout de 5 s y de la llamada tras 30 s.
  - El test de `unref` depende de una sola llamada a `setTimeout`.
  - `README.md:236`: la versión actual está dentro de la sección de ADR 016 (también anotado en el bloque de ADR 015).

## Primer despliegue con post-despliegue automatizado (PR #238, 2026-11-02)
- **Verificado en el log de "Deploy frontend" #141:** el mirror no borró nada de `.next/cache` (0 de ~2.070 sustituciones); "Revisar node.log" encontró el log por fecha ("sin alertas y con keepalive activo"); smoke OK (`/es` 200, `/api/keepalive` `{"ok":true}`, WebP con `Accept: image/jpeg`); calentamiento 213/213. La purga se saltó porque no cambió la configuración de imágenes (correcto).
- **Confirmar en el siguiente despliegue** que el calentamiento da mayoría de `x-nextjs-cache: HIT`. En #141 salieron 199 MISS de 213, probablemente por la caché vacía desde el borrado manual de `.next` del 30/10.
- **Logs ilegibles por enmascarado:** GitHub sustituye cada `/` por `***` porque un secreto (casi seguro `FTP_SERVER_DIR`) vale `/`. Propuesta: pasar `FTP_SERVER_DIR` a variable de repositorio (no es sensible).
- **Seguridad: `iis_express.pem` versionado y desplegado** en la raíz del sitio (aparece en el mirror). Desde fuera responde 307 (no se sirve), pero un `.pem` no debe estar en el repo ni en el servidor. `/fix` propuesto: sacarlo del repo y del paquete de despliegue y, si contiene clave privada, regenerarlo. No se ha abierto el archivo.
- **Pendiente de medir:** primera visita a `/es` tras más de 20 min sin tráfico (objetivo ~1 s).
