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
- **Automatizar la ejecución de migraciones SQL** (DbUp o PowerShell + sqlcmd) con histórico `dbo.SCRIPTS_EJECUTADOS` (nombre, checksum SHA-256, fecha, entorno, commit) para no ejecutar dos veces; `rollback_*` solo manual; scripts marcados `-- @manual` (recálculos masivos) con aprobación; baseline de lo ya aplicado; dev automático y prod con aprobación (GitHub Environments). Decidir: workflow en DataBaseMs vs backend, rama por entorno (DataBaseMs solo tiene `master`) y si site4now admite IPs de GitHub Actions (si no, runner self-hosted).
- **Token de purga de caché escrito en código** (`TiendaCacheNotificador.cs:32`) y versionado en `Web.config` / `Web.Staging.config`: quitar el valor por defecto, sacarlo de los `.config` versionados y rotarlo.
- **Contraseña SMTP en el código**: `backend/CapaPresentacionTienda/Controllers/AccesoController.cs` ~L37-38 (`DefaultOtpFromPassword`, remitente del OTP) y `ClienteController.cs` ~L3036 (`fromPassword`), versionada en el historial de git. Rotarla y moverla a variable de entorno o `appSettings` no versionado (hallado en el fix #27, 2026-10-26).
- **Cadena de conexión con usuario y contraseña en texto plano** en `CapaPresentacionTienda/Web.config` (versionado): sacarla del repo (transformaciones/variables del servidor o secretos del pipeline) y rotar la contraseña. Hallado durante el fix de registro duplicado (2026-10-25).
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

# Bloqueo en el flujo CONTINUAR POR WHATSAPP con cliente existen

 - Existe una logica de negocio en Kelor en donde el número de teléfono del cliente es el CODIGO_ID en el sistema aparte de que se guarda el mismo dato como Teléfono o nó. de contacto. Si el cliente existe más de una ves, aunque su código solo existe una vez como CODIGO_ID pero varias veces como CELULAR
   ![[Pasted image 20261028083120.png]]

	Al momento de utilizar el FLUJO DE CONTINUAR POR WHATSAPP se da este caso.
		![[Pasted image 20261028083138.png]]
Proyecto: [[KOC]]
