---
tags: [kelor, pendientes]
---

# Pendientes - Kelor Original Clothing

Trabajo identificado y aplazado por el dueño (2026-10-23). En curso aparte: C-2 (vaciar carrito ajeno), registro web que duplica clientes y regresiones de React Doctor.

## Infraestructura y despliegue
- **Automatizar la ejecución de migraciones SQL** (DbUp o PowerShell + sqlcmd) con histórico `dbo.SCRIPTS_EJECUTADOS` (nombre, checksum SHA-256, fecha, entorno, commit) para no ejecutar dos veces; `rollback_*` solo manual; scripts marcados `-- @manual` (recálculos masivos) con aprobación; baseline de lo ya aplicado; dev automático y prod con aprobación (GitHub Environments). Decidir: workflow en DataBaseMs vs backend, rama por entorno (DataBaseMs solo tiene `master`) y si site4now admite IPs de GitHub Actions (si no, runner self-hosted).
- **Token de purga de caché escrito en código** (`TiendaCacheNotificador.cs:32`) y versionado en `Web.config` / `Web.Staging.config`: quitar el valor por defecto, sacarlo de los `.config` versionados y rotarlo.
- **ISR**: inicio (`revalidate=60`) y ficha (`30`) pueden tardar ~2 min en reflejar un cambio de política de ofertas; opción: `revalidatePath` desde el admin al guardar.
- Despliegue del lote ADR 012/013/C-5: aplicar en prod la migración 2026-10-25 (función de precio de invitado) y comprobar `SELECT CODIGO, PRECIO FROM CLIENTE WHERE RTRIM(LTRIM(CODIGO))='0'` (el invitado usa `'0'`).

## Datos (verificaciones del dueño)
- **B-7 (QA ADR 013)**: auditar formatos de `PRODUCTO_OFERTA.FECHA_FINAL`; las ofertas fuera de `dd/MM/yyyy` dejan de aplicarse en el carrito.
- Checklists manuales pendientes: [[QA - 012-carrito-compartido-flag-volumen-y-token]] (Q-01/Q-03/Q-04/Q-06), [[QA - precio-nivel-cliente-carrito]] (14 pasos, matriz §8.2) y [[QA - fix-cupon-sesion-consumo]] (migración 2026-10-28, consulta de duplicados previos, `tests/cupon_consumo_atomico.sql`).
- Fila duplicada de prueba del cliente `18492019391` (CODIGO_ID 15769 renombrada a `-DUP` en dev): limpiar cuando se corrija el registro duplicado.

## Cupón (tras el fix de sesión y consumo atómico)
- **B-2**: en Azul, si falla entre crear el pedido y consumir el cupón, queda descuento sin cupón gastado → consulta de conciliación (pedidos con CUPON y DESCUENTO > 0 sin fila en `TIENDA_BONOS_CLIENTE_WEB`).
- **B-3**: el SP `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` no usa transacción; envolver con `BEGIN TRAN` + `XACT_ABORT`.
- **B-1**: el rollback de 2026-10-28 deja los mensajes del SP en ASCII (inocuo).
- Endpoints legacy `TIENDA_ORDEN_PEDIDO_INSERTAR_ENVIO_WEB` / `RECOGIDA_LOCAL_WEB` siguen marcando el cupón con `IF NOT EXISTS`; un perdedor de carrera recibiría error SQL.
- Cuando `PRECIO_CAMBIADO` llega por cupón rechazado, el resumen del checkout sigue mostrando el descuento local (`onConfirmNewTotal`).

## Acceso por cuenta (resto del C-2)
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

## Calidad
- Tests que leen el código fuente como texto (`CheckoutAmountsTests.cs`, `Adr012QaContractTests.cs`): sustituir por tests de comportamiento o aislarlos como contract tests.
- `InlineNotice` sigue con `amber-700` (contraste no revisado).
- React Doctor (preexistente, 16 hallazgos; el lote ADR 012/013/C-5 no añadió ninguno): error `effect-needs-cleanup` en `NavigationFeedbackBar.tsx:34`; complejidad alta en `ProductCard.tsx` (~L314, 27/22) y `ProductDetailView.tsx` (~L238, 41/44) → extraer subcomponentes/hooks; avisos en `AuthLoginForm`, `AuthRegisterForm`, `NotificationCaptureForm`, `WhatsappPreviewSnippet`, `BackendAvailabilityBanner`, `ContentState`. El hook local `--staged` reporta archivos completos: usar `--scope changed`.
- `eslint` preexistente en `CartCheckoutEmailAliasRegression.test.tsx` (`prefer-const`, variable sin uso).

## Herramientas del equipo (uso de tokens)
- Asignar un modelo más barato a los subagentes `equipo-dev:frontend-dev` (21 % del uso).
- Revisar qué carga el plugin `equipo-dev` (73 % del uso) y desactivarlo en proyectos que no lo usen.
- Regla en el CLAUDE.md del proyecto: no leer entero `frontend/components/cart/CartCheckoutView.tsx`.
- La convención `Inicio.md` por proyecto colisiona en el grafo (identifica notas por nombre) cuando haya más de un proyecto.

Proyecto: [[Proyectos/Kelor Original Clothing/Inicio]]
