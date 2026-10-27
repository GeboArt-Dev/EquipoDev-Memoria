---
tags: [kelor, qa]
tipo: qa
fecha: 2026-10-26
rama: fix/restablecer-clave-autenticado
proyecto: "Kelor Original Clothing"
estado: no determinado
adaptado: 2026-10-26
---

# QA - fix-restablecer-clave-autenticado

Proyecto: [[KOC]]

## Veredicto: APROBADO (versión final del árbol)

El fix cumple su objetivo y cierra los hallazgos M-1 y M-3 del informe anterior. Quedan hallazgos Mayores no bloqueantes que debe decidir el dueño: M-A (borrado de FECHA_NACIMIENTO por el checkout) y M-2 (credencial SMTP).

## Validación final (PR #230)
Veredicto final: **APROBADO**. Sin hallazgos Bloqueantes.

- **Estado del repo:** el árbol local ya estaba en `development`, HEAD `454784c` ("Merge pull request #230"), con el árbol limpio. El PR #230 ya estaba fusionado; `f8f9bdd` es ancestro de HEAD y `git diff f8f9bdd HEAD` está vacío, así que el contenido validado es idéntico a `f8f9bdd`. No cambié de rama. No había tareas en segundo plano de mi sesión que cerrar (las dos que quedaban habían terminado).
- **Suite completa:** **396 pasan, 0 fallan, 0 omitidos (396 en total)**, una sola ejecución, como se esperaba.
- **Regresión:** se quitaron las dos líneas de `AplicarIdentidadDeCuenta` que fuerzan CORREO y CELULAR. `SesionPropia_CorreoYCelularDelCuerpoNoSePersisten_SeUsanLosDeLaCuenta` FALLA (1 fallo, 25 pasan en el subconjunto de 26). Se restauró con `git checkout -- CapaPresentacionTienda/Controllers/ClienteController.cs` y `git status` quedó limpio.
- **OTP del #229 junto a este fix:** `AccesoLoginJwtOtpServidorTests`, `ClientePerfilSesionTests`, `AccesoRestablecerClaveTests` y `ClienteEndpointsRecuperacionHeredadosTests` juntos: **32 pasan, 0 fallan**. `AccesoController.cs` integrado sin conflictos.
- **Checkout del Next (`CartCheckoutView.tsx` l.3382 a 3393):** sin cambios respecto a la ronda 5. Con sesión se actualizan NOMBRE, CONTACTO y FECHA_NACIMIENTO; CORREO y CELULAR salen de la cuenta de la sesión y no se tocan. DIRECCION no se guarda.
- **Hallazgos abiertos (no bloqueantes):** M-A (el Next envía `FECHA_NACIMIENTO: ""` y borra la fecha de la cuenta), M-2 (credencial SMTP en texto plano) y los Menores ya listados.

## Ronda 5 (versión final, actualización)
- Suite completa: **387 pasan, 0 fallan, 0 omitidos (387 en total)**, igual que dev.
- Regresión de `SesionPropia_CorreoYCelularDelCuerpoNoSePersisten_SeUsanLosDeLaCuenta`: se quitaron temporalmente de `AplicarIdentidadDeCuenta` las asignaciones de `CORREO` y `CELULAR`. Sin el parche el test FALLA (1 fallo, 5 pasan en `ClientePerfilSesionTests`); con el parche pasa. Archivo restaurado: md5 de `ClienteController.cs` idéntico antes y después (334883d9...) y `git status` sin cambios.
- Impacto en el checkout (`CartCheckoutView.tsx` l.3382 a 3393): con sesión, el backend toma CODIGO, CODIGO_ID, CORREO y CELULAR de la cuenta, así que el correo y el celular del checkout (incluido el de un destinatario distinto) ya no pueden sobrescribir el perfil. Cierra m-4 y el riesgo latente sobre el CORREO de recuperación y login. Sí se actualizan NOMBRE, CONTACTO y FECHA_NACIMIENTO. DIRECCION sigue sin guardarse.
- Efectos residuales: (1) **M-A sigue abierto**: el Next envía `FECHA_NACIMIENTO: ""` y se borra la fecha de la cuenta. (2) El nombre sale primero de la sesión; si la sesión no lo trae, se usa el del formulario, que puede ser el de un destinatario. (3) La validación corre con el correo y celular de la cuenta: una cuenta con datos antiguos inválidos o restringidos hace fallar el guardado, en silencio (mejor esfuerzo). (4) El checkout ya no puede añadir un teléfono a una cuenta que no lo tenga.

## Alcance verificado (versión final)
Repo `backend`, rama `fix/restablecer-clave-autenticado`, sin commit. Modificados: `AccesoController.cs`, `ClienteController.cs`, `Views/Acceso/Restablecer.cshtml`. Tests nuevos: `AccesoRestablecerClaveTests.cs`, `ClienteEndpointsRecuperacionHeredadosTests.cs`, `ClientePerfilSesionTests.cs`.

Cambios añadidos tras la primera pasada: `[NonAction]` en `CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB`, sesión JWT obligatoria en `CLIENTE_MODIFICAR_TIENDA_WEB` (`TryResolveProfileTarget`) y `NormalizeText` sobre la clave en `EjecutarRestablecer`.

## 1. Suite completa
`dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: **386 pasan, 0 fallan, 0 omitidos (386 en total)**. Coincide con dev. En la primera pasada daba 379/379. `RegistroClienteExistenteTests` (cubre `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_WEB`) está dentro y en verde.

## 2. Regresión contra el código previo (primera pasada)
| Test | Código previo | Parche |
|---|---|---|
| `ClienteEndpointsRecuperacionHeredadosTests` | 3 de 5 FALLAN (`EndpointHeredado_NoEsAccionHttp` de `CLIENTE_MODIFICAR_CLAVE_TIENDA_WEB`, `CLIENTE_BUSCAR_CORREO_WEB`, `SendEmail_Restablecer_Clave`) | pasan |
| `AccesoRestablecerClaveTests` | no compila (CS0117, falta `EjecutarRestablecer` y el parámetro `Token`) | pasan |

Árbol restaurado con md5 idéntico tras la prueba. Limitación: los tests de Acceso demuestran fallo por compilación, no de comportamiento. No repetí la regresión para los tests añadidos después (`ClientePerfilSesionTests`, endpoint heredado nuevo, normalización) para no volver a pisar un árbol compartido.

## 3. Flujo de recuperación del Next (revisión de código y BD)
| Paso | Evidencia | Resultado |
|---|---|---|
| Vista | `AuthPasswordRecoveryView.tsx` llama `requestPasswordReset` (l.190) y `resetPasswordWithToken` (l.239) | OK |
| Solicitud | `auth-store.ts:771` → `clienteApi.solicitarRestablecerClave` → `Cliente/CLIENTE_RECUPERAR_CLAVE_SOLICITAR_WEB` con `{CORREO}` | OK |
| Confirmación | `auth-store.ts:791` → `clienteApi.restablecerClaveConToken` → `Cliente/CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB` con `{TOKEN, CLAVE}` | OK |
| Backend | Ambas acciones siguen públicas y sin `[NonAction]`; el enlace del correo apunta a `/es/restablecer-clave?token=` | OK |
| BD dev (solo SELECT) | Existe la tabla `APP_CLIENTE_PASSWORD_RESET_TOKEN` (CODIGO_ID, CLIENTE_CODIGO, CORREO, TOKEN_HASH, FECHA_CREACION, FECHA_EXPIRACION, FECHA_USO, USADO, RESULTADO_USO). No hay SP: `CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB` (CD_Clientes.cs:2617) usa consultas inline con transacción, `UPDLOCK`, hash SHA-256, rechazo de usado y expirado | OK |

## 4. `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_WEB` con `TIENDA_TIENDA_WEB` en `[NonAction]`
OK. `[NonAction]` solo bloquea la invocación HTTP. `CONFIRMAR_WEB` llama directamente a `CN_Clientes.CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB`, sin pasar por el enrutado. Los tests de `RegistroClienteExistenteTests` siguen en verde. Ese flujo queda como la única vía que cambia correo y clave, protegida por OTP.

## 5. Cambio de comportamiento: `CLIENTE_MODIFICAR_TIENDA_WEB` con sesión
Backend: el cliente sale de la sesión (`ResolveAuthenticatedAccountCode`). Sin sesión, con `CODIGO` o `CODIGO_ID` ajeno o no resoluble, responde `SESION_REQUERIDA` y no escribe. Cubierto por `ClientePerfilSesionTests`. La clave no se toca por esta ruta (el SP no la actualiza).

Qué actualizaría el checkout (`syncCheckoutProfileForAuthenticatedUser`, `CartCheckoutView.tsx` l.3361 a 3436). El SP `CLIENTE_MODIFICAR_TIENDA_WEB` de la BD dev hace `UPDATE CLIENTE SET NOMBRE, CELULAR, FECHA_NACIMIENTO, CONTACTO, CORREO`.

| Campo | Origen (orden de prioridad) | Efecto |
|---|---|---|
| NOMBRE y CONTACTO | override, luego `session.user.name`, luego `checkoutAuthName`, `whatsappForm.name`, usuario local | Sobrescribe. Si la sesión trae nombre, gana el de la sesión |
| CORREO | override, luego `session.user.email`, luego `checkoutAuthEmail`, `whatsappForm.email`, usuario local | Los dos llamadores (l.6922 y l.7398) pasan el correo de la sesión como override, así que en la práctica reescribe el mismo correo. Solo cambiaría si el correo de sesión viniera vacío |
| CELULAR | override (nunca se pasa), luego `session.user.phone`, luego `checkoutAuthPhone`, `whatsappForm.phone`, usuario local | Si la sesión tiene teléfono, no cambia. Si no lo tiene, el celular escrito en el checkout (por ejemplo, de quien recibe el pedido) pasa a ser el celular de la cuenta |
| FECHA_NACIMIENTO | El Next envía `""` siempre | **Se borra la fecha de nacimiento** en cada sincronización (ver M-A) |
| DIRECCION | El Next la envía, pero ni el controlador ni el SP la guardan | Se ignora, sin efecto |

Unicidad: `CD_Clientes.CLIENTE_MODIFICAR_TIENDA_WEB` ejecuta `ClienteConflictoIdentidadExiste` (busca CELULAR, CODIGO o CORREO en otros clientes, excluyendo la cuenta propia) y hace rollback con mensaje de conflicto. Un celular o correo ya usado por otra cuenta no se sobrescribe; la llamada falla en silencio por ser de mejor esfuerzo. El controlador además rechaza correo o teléfono inválidos y cuentas restringidas.

Riesgo funcional:
- Antes la llamada siempre fallaba en silencio (enviaba `CODIGO` sin `CODIGO_ID`). Ahora escribe de verdad, así que los defectos latentes pasan a ser reales.
- CORREO (recuperación y login): riesgo bajo, porque el override trae el correo de la sesión. Es latente si en algún flujo la sesión no tiene correo.
- CELULAR: riesgo medio, solo cuando la sesión no tiene teléfono y el checkout lleva el de otra persona.

## 6. Hallazgos
### Bloqueantes
Ninguno.

### Mayor
- **M-A. El checkout borra `FECHA_NACIMIENTO`.** Pasos: iniciar sesión con una cuenta que tenga fecha de nacimiento y completar un checkout con nombre, correo, teléfono y dirección. Esperado: la fecha se conserva. Obtenido por lectura de código: el Next envía `FECHA_NACIMIENTO: ""` y el SP hace `SET FECHA_NACIMIENTO=@FECHA_NACIMIENTO` sin condición, así que queda vacía. Es efecto nuevo, consecuencia de que la llamada ahora funciona. Sugerencia para dev: conservar el valor existente si llega vacío, o que el Next no envíe el campo. No lo reproduje contra la BD (solo SELECT).
- **M-2. Credencial SMTP en el código fuente.** `ClienteController` define `fromPassword` con una contraseña de aplicación de Gmail en texto plano. Preexistente, fuera del diff. Hay que rotarla y pasarla a configuración. No se reproduce el valor.
- M-1 anterior (`CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB` público): CERRADO con `[NonAction]`.
- M-3 anterior (edición concurrente): resuelto; eran los cambios de las rondas 3 y 4, y el árbol final es estable.

### Menor
- **m-1.** `Views/Acceso/Restablecer.cshtml` queda huérfana: no hay acción GET que reciba el token.
- **m-2.** El endpoint del Next solo exige clave no vacía; la política de 6 a 128 caracteres rige solo en la ruta MVC. También distingue "Token invalido / ya fue utilizado / expirado".
- **m-3.** `CLIENTE_CAMBIAR_CLAVE_TIENDA_WEB` queda sin llamadores en el controlador.
- **m-4.** CERRADO en la ronda 5: el celular y el correo salen de la cuenta de la sesión.
- **m-5.** Los endpoints `CLIENTE_REGISTRO_EXISTENTE_*` y `CLIENTE_SEGURIDAD_*_OTP_PERFIL_WEB` no se auditaron a fondo.

## Límites de la verificación
No se ejecutó el Next ni se hicieron llamadas HTTP reales. La BD se consultó solo con SELECT (metadatos y definición del SP). Sin commit, push ni SQL de escritura. No se tocó `next dev` del puerto 3000.
