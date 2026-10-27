---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# QA - fix-registro-cliente-duplicado

Proyecto: [[KOC]]

Alcance: validacion de no-regresion del fix "el registro web de un cliente existente creaba una segunda fila" (caso dev CODIGO 18492019391, CODIGO_ID 15769 inactiva y 15771 creada por el registro web). Contrato de referencia: ADR 009 y Spec `checkout-registro-cliente-existente-estado`. Repos `backend` y `DataBaseMs`, rama `fix/riesgos-precio-carrito`, cambios sin commit.

## Resultado de la suite

| Ejecucion | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (codigo del dev) | 353/353 en verde (antes 346) |
| Mismo comando con el filtro `ACTIVO` reintroducido en `ClassifyRegistroIdentidad` (equivale al comportamiento previo) | 5 FALLAN, 348 pasan |
| Mismo comando con el parche restaurado + 2 tests QA nuevos | 355/355 en verde |

Los 5 tests que fallan sin el parche: `ClienteInactivoConMismoTelefonoFormateado_NoEsNoEncontrado`, `ClienteInactivoConCorreoYTelefonoExactos_RequiereAsesorYNoOtp`, `ClienteInactivoConMismoCorreo_NoEsNoEncontrado`, `ClienteInactivoConClave_NoDevuelveCuentaWebExistente` y `RegistroWeb_ClienteInactivoExistente_NoInsertaYGuiaAActivarCuenta`. La regresion queda cubierta. El archivo se restauro desde copia y se verifico con md5 que quedo identico; el arbol de trabajo no cambio, salvo el archivo de test nuevo descrito abajo.

Archivo de test agregado por QA: `backend/tests/KelorMVC.Tests/Services/RegistroFailClosedQaTests.cs`. Cubre el fallo de BD, que el dev no habia probado: registro falla cerrado sin INSERT y con mensaje generico, y la busqueda conserva NO_ENCONTRADO.

## Verificacion contra ADR 009 y el contrato de estados

| Escenario | Esperado | Test asociado | Resultado |
|---|---|---|---|
| Activo con cuenta web | CUENTA_WEB_EXISTENTE, sin INSERT | `ExactoConClave...` y tests previos de la clase | OK |
| Activo sin cuenta web | OTP_REQUERIDO en busqueda/OTP. El registro responde ACTIVAR_CUENTA_EXISTENTE sin INSERT | tests previos y `ConVariasCoincidencias_PrefiereLaFilaActiva` | OK |
| Inactivo (telefono con otro formato, solo correo, o correo y telefono exactos) | VALIDACION_ASESOR_REQUERIDA, nunca OTP ni CUENTA_WEB_EXISTENTE. El registro responde ACTIVAR_CUENTA_EXISTENTE y no hace INSERT | 3 tests de inactivo, `ClienteInactivoConClave_...`, `RegistroWeb_ClienteInactivoExistente_...` | OK |
| Varias coincidencias (activa + inactiva) | Se prefiere la fila activa | `ConVariasCoincidencias_PrefiereLaFilaActiva` | OK |
| Cliente nuevo | NO_ENCONTRADO, llega al INSERT | `RegistroWeb_SinCoincidencias_SigueHastaElInsert` | OK |
| Fallo de BD en el registro | Falla cerrado: resultado 0, mensaje generico, sin ESTADO, sin INSERT | `RegistroWeb_FalloDeConsultaBD_FallaCerradoSinInsert` (QA) | OK |
| Fallo de BD en busqueda/OTP/vinculacion | Se conserva NO_ENCONTRADO (`catch when (!failClosed)`) | `BuscarExistente_FalloDeConsultaBD_ConservaNoEncontrado` (QA) | OK |
| Telefono con formato distinto (`+1 (849) 201-9391` frente a `18492019391`) | Se detecta como el mismo | `ClienteInactivoConMismoTelefonoFormateado_...` | OK |

Revision estatica: el cliente inactivo no pasa nunca por `tieneClaveWeb` ni habilita OTP. Los chequeos de `ACTIVO` en `celularConClave` y `correoConClave` estan bien aplicados. El texto de los mensajes no interviene en ninguna decision.

## Revision de la migracion y el SP

- `2026-10-29_cliente_consulta_identidad_web.sql`: `SET ANSI_NULLS ON` y `SET QUOTED_IDENTIFIER ON` van antes del SP. Usa `CREATE OR ALTER`, asi que es idempotente. Es solo un SELECT y no modifica datos. Requiere SQL Server 2016 SP1 o superior (el SP `CLIENTE_CONSULTA_ACTIVO_WEB` es mas antiguo, pero el servidor es compatible).
- Rollback: `DROP PROCEDURE` condicionado por `OBJECT_ID(..., 'P')`, tambien idempotente. Documenta que primero se debe volver al backend anterior.
- `store procedure/dbo.CLIENTE_CONSULTA_IDENTIDAD_WEB.StoredProcedure.sql`: cuerpo identico al de la migracion (comparado a mano, solo difiere el comentario). OK.
- `DataBaseMs/tests/cliente_consulta_identidad_web.sql`: usa transaccion con ROLLBACK y solo SELECT. No se ejecuto porque la migracion no esta aplicada en dev.
- `sp_helptext CLIENTE_CONSULTA_ACTIVO_WEB` en dev (solo lectura): confirma `WHERE CLIENTE.ACTIVO=1` y 3 INNER JOIN (TIPO_COMPROBANTE_FISCAL, VENDEDOR, CLIENTE_PRECIO). El RCA es correcto. En dev el SP nuevo todavia no existe (`OBJECT_ID` = NULL, esperado: lo aplica el dueño). Las filas 15769 (ACTIVO=0) y 15771 (ACTIVO=1) siguen presentes.

## Hallazgos

| # | Severidad | Hallazgo |
|---|---|---|
| H-1 | Mayor (operativo, no bloquea el codigo) | Dependencia del orden de despliegue. Si el backend sale antes de aplicar la migracion, el SP no existe: el registro web falla cerrado para todos (mensaje generico) y busqueda/OTP/vinculacion degradan a NO_ENCONTRADO. Aplicar la migracion en cada entorno ANTES de desplegar el backend. En dev hoy el SP no existe. |
| H-2 | Menor | Cambio de comportamiento en busqueda/OTP/vinculacion que difiere de "conservan su comportamiento". Un cliente inactivo ahora devuelve VALIDACION_ASESOR_REQUERIDA (antes NO_ENCONTRADO) y `CLIENTE_REGISTRO_EXISTENTE_SOLICITAR_VINCULACION_WEB` puede crear una solicitud sobre la fila inactiva (`identidad.Principal`). Es coherente con el ADR 009 (inactivo → asesor), pero confirmar con el dueño que el asesor puede tratar solicitudes sobre filas inactivas. |
| H-3 | Menor | El duplicado ya creado en dev (CODIGO_ID 15771 junto a 15769) no se corrige con el parche. Requiere limpieza o fusion manual de datos por el dueño. |
| H-4 | Menor | `RegistroIdentidadesProvider` es un setter estatico publico en un controlador de produccion (seam de prueba, igual que el existente `ClienteConflictoIdentidadProvider`). Riesgo bajo; considerar `internal` + `InternalsVisibleTo` en el futuro. |
| H-5 | Menor | La 2ª defensa en CapaDatos (`ClienteConflictoIdentidadExiste` y el NOT EXISTS del SP) sigue comparando cadenas crudas. Ya no es alcanzable para el caso reportado gracias al chequeo previo con `IsSamePhone`, pero una carrera entre dos registros simultaneos con formatos distintos seguiria pasando. Fuera del alcance del fix. |

Sin hallazgos Bloqueantes.

## Veredicto final

**APROBADO**

Condicion operativa: aplicar `2026-10-29_cliente_consulta_identidad_web.sql` en cada entorno antes de desplegar el backend (H-1), y luego ejecutar `DataBaseMs/tests/cliente_consulta_identidad_web.sql`.

---

## Ronda 2

Cambios revisados: `FindClienteByCorreoCelular` (verificar OTP y confirmar) pasa a `CLIENTE_CONSULTA_IDENTIDAD_WEB` mediante el helper `FindActiveExacto`; el SP proyecta `DIRECCION`; la busqueda previa al OTP ya no devuelve `DIRECCION`; el Exacto inactivo cede ante una fila activa por telefono o correo; `RegistroIdentidadesProvider` es `internal` con `InternalsVisibleTo("KelorMVC.Tests")`; las excepciones se registran con `Trace.TraceError`.

### Suite

| Ejecucion | Resultado |
|---|---|
| `dotnet test` con el codigo de la ronda 2 | 360/360 en verde (incluye los 2 tests QA de la ronda 1) |
| Con la logica antigua simulada en `FindClienteByCorreoCelular` (el cliente que solo existe en la lista de identidades no se encuentra, como con `CLIENTE_CONSULTA_ACTIVO_WEB` + 3 INNER JOIN) | 1 FALLA, 359 pasan: `Otp_ClienteActivoSoloEnListaDeIdentidades_CompletaElFlujo` |
| Parche restaurado | md5 identico al original; arbol de trabajo sin cambios |

### Verificacion

| Punto | Resultado |
|---|---|
| (1) Suite completa | OK, 360/360 |
| (2) El test del Mayor falla con el codigo previo y pasa ahora | OK |
| (3) Verificar OTP y confirmar: ambos usan el helper, que filtra `ACTIVO`, ordena por `CODIGO_ID` desc y compara correo y telefono (`IsSamePhone`). Inactivo → "CREAR CUENTA" sin ir a OTP (`Otp_ClienteInactivo_NoEsEncontrado`). La respuesta de verificar tras un OTP valido conserva `DIRECCION` (`ClienteController.cs`, linea ~1516) | OK por revision estatica. Ver H-6 |
| (4) Migracion frente al SP del repo | El `SELECT` (incluida `DIRECCION`) es identico; el SP del repo solo omite 2 lineas de comentario. Se mantienen `ANSI_NULLS`/`QUOTED_IDENTIFIER`, `CREATE OR ALTER` y solo lectura. El rollback no cambio y sigue siendo valido. `CD_Clientes` mapea `DIRECCION` y la prueba SQL (`@Ids`) incluye la columna | OK |
| (5) Datos personales en respuestas anonimas previas al OTP | `BUSCAR_WEB` ya no devuelve `DIRECCION` (`Buscar_RespuestaPreOtp_NoIncluyeDireccion`). Sigue devolviendo `CODIGO`, `NOMBRE`, `CORREO` y `CELULAR`, y `SOLICITAR_OTP_WEB` devuelve `CODIGO`. Ver H-7 | OK para `DIRECCION`; ver H-7 |

Los hallazgos H-2 a H-5 de la ronda 1 siguen igual, salvo H-4: el seam ahora es `internal`, queda cerrado. H-1 sigue vigente (aplicar la migracion antes del backend; ahora la migracion tambien incluye `DIRECCION`, por lo que debe aplicarse la version actualizada, y si ya se aplico la primera, la reaplicacion es segura por `CREATE OR ALTER`). En dev el SP no estaba creado en la ronda 1.

### Hallazgos ronda 2

| # | Severidad | Hallazgo |
|---|---|---|
| H-6 | Menor | No hay un test automatico de que la respuesta de verificar OTP valido devuelve `DIRECCION`, porque `CLIENTE_SEGURIDAD_OTP_VERIFICAR_WEB` consulta la BD. Cubierto solo por revision estatica. |
| H-7 | Menor | Las respuestas anonimas previas al OTP (`BUSCAR_WEB`, `SOLICITAR_OTP_WEB`) siguen devolviendo `CODIGO` y `NOMBRE` del cliente. Ya ocurria antes del fix y quien consulta debe conocer el correo y el telefono exactos, pero `CODIGO` suele ser el telefono. Valorar quitarlos si el frontend no los necesita antes del OTP. |

Sin hallazgos Bloqueantes ni Mayores nuevos.

### Veredicto ronda 2

**APROBADO**

---

## Ronda 3

Cambios revisados (solo `ClienteController.cs` y `RegistroClienteExistenteTests.cs`): (1) `TryFindClienteByCorreoCelular` en VERIFICAR_OTP y CONFIRMAR devuelve `{ resultado = 0, mensaje = RegistroMensajeConsultaFallida }` ante un fallo de BD, registra con `Trace.TraceError` y no expone datos; (2) un Exacto inactivo con solo el telefono o solo el correo activo en otra fila da VALIDACION_ASESOR_REQUERIDA con `Principal` = la fila activa; (3) test renombrado.

### Suite

| Ejecucion | Resultado |
|---|---|
| Codigo de la ronda 3 | 363/363 en verde |
| Con el comportamiento de la ronda 2 simulado (sin el bloque de Exacto inactivo + fila activa, y con `TryFind...` relanzando la excepcion) | 4 FALLAN, 359 pasan |
| Parche restaurado | md5 identico al original; `git status` sin cambios |

Tests que fallan con la ronda 2 y pasan ahora: `Otp_FalloDeBD_DevuelveJsonGenericoSinDetalles` (punto 1) y `ExactoInactivoConTelefonoActivoDeOtro_RequiereAsesorSobreLaFilaActiva`, `ExactoInactivoConCorreoActivoDeOtro_RequiereAsesorSobreLaFilaActiva`, `RegistroWeb_ExactoInactivoYTelefonoActivo_NoLlegaAlInsert` (punto 2).

### Verificacion

| Punto | Resultado |
|---|---|
| (1) Fallo de BD en VERIFICAR_OTP y CONFIRMAR: JSON generico, sin excepcion ni datos personales; el detalle va solo a `Trace` | OK |
| (2) Exacto inactivo + una sola fila activa por telefono o correo: VALIDACION_ASESOR_REQUERIDA; `Principal` prioriza la fila activa (revisado el getter) | OK |
| Ninguna fila inactiva habilita OTP ni CUENTA_WEB_EXISTENTE | OK. El Exacto inactivo se descarta antes de evaluar `tieneClaveWeb`, y `celularConClave`/`correoConClave` exigen `ACTIVO`. Cubierto por `ClienteInactivoConClave_NoDevuelveCuentaWebExistente` y `ClienteInactivoConCorreoYTelefonoExactos_RequiereAsesorYNoOtp` |
| Nada llega al INSERT desde estos casos | OK. El registro web trata VALIDACION_ASESOR_REQUERIDA y OTP_REQUERIDO como ACTIVAR_CUENTA_EXISTENTE; `RegistroWeb_ExactoInactivoYTelefonoActivo_NoLlegaAlInsert`, `RegistroWeb_ClienteInactivoExistente_NoInsertaYGuiaAActivarCuenta` y el fallo cerrado de la ronda 1 lo confirman |

### Hallazgos ronda 3

Sin hallazgos nuevos. H-1 (aplicar la migracion antes del backend), H-2, H-3, H-5, H-6 y H-7 siguen vigentes como Menores u operativos; H-4 sigue cerrado.

### Veredicto ronda 3

**APROBADO**
