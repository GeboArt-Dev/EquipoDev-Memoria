---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: Dev terminado, sin commit (falta QA y Reviewer)
fecha: 2026-11-03
---

# Fix: eliminar cliente sin sesión (`CLIENTE_ELIMINAR_TIENDA_WEB`)

Proyecto: [[KOC]]

- **Rama/worktree**: `fix/eliminar-cliente-sin-sesion` (`worktrees/backend-eliminar`, desde d16f54f). Sin commit.
- **Origen**: hallazgo del fix M-4, en Pendientes.

## 1. Usos encontrados (solo lectura)
- Acción: `CapaPresentacionTienda/Controllers/ClienteController.cs` L2696, `[HttpPost] CLIENTE_ELIMINAR_TIENDA_WEB(string CODIGO)`, pública, sin sesión ni comprobación de dueño.
- `CN_Clientes` L569 y `CD_Clientes` L3952 -> SP. Solo los llama esa acción.
- Tienda MVC (producción hoy):
  - `Views/Shared/_Layout.cshtml` L599 y `_LayoutBlanco.cshtml` L456 registran la URL `_CLIENTE_ELIMINAR_TIENDA_WEB`.
  - `CapaPresentacionTienda/Scripts/Kelor/Clientes.js` L295 y `CapaClienteTienda/Scripts/Kelor/Clientes.js` L309: botón `#Btn_Codigo_Cliente_Activacion_Revisar_Datos` ("Revisar Datos"), en `Views/Tienda/Home.cshtml` L1285 (panel `VALIDACION_NUEVO_CLIENTE`).
- Next (`frontend/`): sin referencias.
- Admin (`CapaPresentacionAdmin`): sin referencias. Usa `CLIENTE_ELIMINAR_WEB` / `Clientes/Cliente_Eliminar`, que es otro flujo.
- No existe otro flujo de "baja de cuenta" ni OTP para esto en la tienda.

## 2. Qué hace el SP
`DataBaseMs/store procedure/dbo.CLIENTE_ELIMINAR_TIENDA_WEB`: si existe una ficha con `CODIGO` (teléfono) y `ESTADO='False' AND ACTIVO='False'` (pendiente de activar), hace **`DELETE FROM CLIENTE`** real. Solo toca la tabla `CLIENTE`. Si no cumple, responde "El cliente no existe" (oráculo de existencia por teléfono). Nunca borra cuentas activas.

## 3. Decisión (actualizada tras la aclaración del dueño, 2026-11-03)
El único llamador es el botón "Revisar Datos" de la tienda MVC (cuenta pendiente: no puede tener sesión, así que la guarda E-3 no aplica). Como el Next sustituirá a la MVC al desplegar `development`, eso ya no impide el cierre. El Next y el admin no la usan. Decisión: **`[NonAction]`** (precedente de la activación) + dejar inoperante el JS de la MVC.

**Qué pierde la MVC:** el botón "Revisar Datos" ya no borra la ficha pendiente ni reabre el formulario; muestra un aviso ("Revisa tu correo... pulsa Reenviar"). "Reenviar" sigue funcionando. Quien se equivoque al registrarse con teléfono/correo erróneo queda con la ficha pendiente y debe contactar a la tienda. En el Next no hay efecto.

## 4. RCA
Acción pensada para un paso previo a la sesión, sin ningún secreto que pruebe que quien llama es el registrante (solo el teléfono). Mismo defecto que la activación sin token.

## 5. Riesgo
- Cualquiera borra la ficha pendiente de otra persona conociendo su teléfono (DoS del registro).
- Cadena de toma: borrar la ficha pendiente de la víctima, registrar ese teléfono con un correo del atacante y activarlo por el enlace con token que llega a su correo. Queda la cuenta con el teléfono de la víctima.
- Enumeración de teléfonos pendientes por el mensaje.
- Limitado a fichas `ESTADO=0 AND ACTIVO=0`; no afecta cuentas activas ni pedidos.

## 6. Parche aplicado
- `CapaPresentacionTienda/Controllers/ClienteController.cs`: `[NonAction]` en lugar de `[HttpPost]`.
- `Views/Shared/_Layout.cshtml` y `_LayoutBlanco.cshtml`: se retira el registro de la URL `_CLIENTE_ELIMINAR_TIENDA_WEB`.
- `CapaPresentacionTienda/Scripts/Kelor/Clientes.js` y `CapaClienteTienda/Scripts/Kelor/Clientes.js`: el botón muestra un `swal` informativo, sin llamada al servidor.
- `README.md`: integrado en la 2.0.0 sin publicar (como M-4).
- `tests/KelorMVC.Tests/Services/ClienteEndpointsRecuperacionHeredadosTests.cs`: `CLIENTE_ELIMINAR_TIENDA_WEB` en `EndpointHeredado_NoEsAccionHttp`, `TiendaMvcAntigua_NoLlamaEliminarClienteSinSesion` (2 capas) y `DetectorEliminarSinSesion_...`.
- Se conservan `CN_`/`CD_` y el SP (sin cambios de BD).

## 7. Verificación
- Con el código antiguo fallan 3 de 15 tests de la clase (acción sin `[NonAction]`, y referencias en 3 archivos de Presentacion y 1 de ClienteTienda).
- Suite completa: 788 pasan, 0 fallan, 11 omitidos (799). Escáner de secretos (`-Modo arbol`): 0 hallazgos.
- Límite: el JS se verificó por texto, no en navegador. Sin BD.

## Cierre (2026-11-03)
- QA: APROBADO ([[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-eliminar-cliente-sin-sesion|QA]]).
- Revisión: APROBADO ([[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-eliminar-cliente-sin-sesion|Revisión]]). Los menores m-1 y m-2 (README) y S-2 (comentarios) se corrigieron antes del commit.
- Commit `0bc45e1`, PR backend #239 hacia `development`. Suite completa: 788/0/11. Escáner: 0 hallazgos.
- **Pendiente relacionado:** `/fix` prioritario de `SendEmail_ACTIVACION_CLIENTE`, al que remite ahora el aviso de "Revisar Datos".
