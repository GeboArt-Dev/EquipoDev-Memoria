---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: APROBADO (con 1 observación Media no bloqueante)
fecha: 2026-10-29
---

# QA: identidad del cliente por CODIGO = teléfono (ADR 016)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]] · Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - whatsapp-cliente-existente-filas-anuladas|Spec - whatsapp-cliente-existente-filas-anuladas]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 016 - identidad-cliente-por-codigo-telefono|ADR 016]]

## Veredicto final: **APROBADO**

Los criterios HU-01 a HU-10 y las decisiones D-01 a D-13 tienen test que los cubre y todos pasan. No hay bugs Bloqueantes ni Altos. Queda 1 observación **Media** (QA-B1: validación del teléfono solo en el cliente fuera de WhatsApp), con test de reproducción en `[Ignore]`, y 3 observaciones Bajas. El reviewer decide si QA-B1 se corrige en esta iteración o pasa a pendiente. Lo que solo puede validarse en staging está en la sección 7.

## 1. Alcance y evidencia

Fecha de la validación: 2026-10-29. Estado del código: sin commit.
- backend: rama `fix/secretos-dentro-del-sitio`, 1.3.0.
- frontend: rama `feature/rendimiento-imagenes-catalogo-portada`, 1.3.0.
- DataBaseMs: rama `feature/identidad-cliente-por-codigo-telefono`, 1.1.0.
- BD de desarrollo: `db_aa1fe7_kelordevelopment`. Solo `SELECT` y `EXEC` del SP de solo lectura `CLIENTE_IDENTIDAD_CANDIDATOS_WEB`. Cero escrituras: los seams de alta, confirmación, activación y correo estaban sustituidos por contadores.

## 2. Resultados de los checks (re-ejecutados)

| Check | Resultado |
|---|---|
| backend: `MSBuild KelorMVC.sln -restore` | Compila: 0 errores (solo warnings previos) |
| backend: `dotnet test` (suite del dev) | **553/553** en verde antes de mis tests |
| backend: `dotnet test` con mis tests nuevos, con BD de dev | **575 pasan, 0 fallan, 2 omitidos** (total 577) |
| backend: `dotnet test` sin variables de BD (CI) | 565 pasan, 0 fallan, 12 omitidos (11 de BD en `Inconclusive` y 1 `[Ignore]` de QA-B1) |
| frontend: `npm run lint` | 0 errores, 3 warnings en archivos que el ADR 016 no toca |
| frontend: `npm run typecheck` | 0 errores |
| frontend: `npx jest` | **719/719** (100 suites) |
| frontend: `npm run build` | OK. 1 warning previo en `src/server/downtime-storage.ts` |
| frontend: `npx react-doctor@latest --scope changed --base development` | 92/100, 0 errores, 2 warnings en `BannerGallery.tsx:261` y `ProductCardImage.tsx:28` (complejidad). Son archivos del trabajo de imágenes (ADR 015), no del ADR 016 |
| DataBaseMs: `tests/cliente_identidad_candidatos_web.sql` | Ejecutado **por el dueño** en dev tras aplicar la migración: "cliente_identidad_candidatos_web: OK (transaccion revertida)", 2026-10-29T22:03:37-04:00, asserts 1a a 10d en verde. Yo no lo ejecuté. |
| BD dev, función `CLIENTE_ESTADO_IDENTIDAD_WEB()` | 39 pendientes de activación (35 con CODIGO DO y 4 con CODIGO no DO), 4 bajas reales DO, 3 anuladas DO, 40 CODIGO DO con más de una ficha vigente |

Tests que añadí (solo tests, sin tocar código de producción):
- `tests/KelorMVC.Tests/Services/IdentidadDevRealQaTests.cs`: 11 tests de integración con la salida real del SP en dev. Se omiten si faltan `KELOR_QA_DB_SERVER`, `KELOR_QA_DB_NAME`, `KELOR_QA_DB_USER` y `KELOR_DEV_DB_PWD`. No hay ningún valor de conexión en el repo. Categoría `QA_DB_DEV_SOLO_LECTURA`.
- `tests/KelorMVC.Tests/Services/IdentidadClienteQaComplementariosTests.cs`: 9 tests ejecutables más 1 `[Ignore]` (QA-B1).
- `tests/KelorMVC.Tests/Services/IdentidadAvisoAdminContractTests.cs`: 3 tests de contrato estático del aviso al asesor (HU-08).

## 3. Caso real 8097053899 con datos reales de dev (SP + resolutor)

Salida real del SP para T = 8097053899, C = kelvinsax2031@gmail.com (solo lectura):

| CODIGO_ID | CODIGO | NOMBRE | CORREO | Dónde está el teléfono | ACTIVO | ANULADO | CLAVE_WEB |
|---|---|---|---|---|---|---|---|
| 15672 | 8097053899 | KELVIN DE LOS SANTOS | `,.` | CELULAR y CONTACTO | 1 | 0 | 0 |
| 15653 | 17 | ANULADO | anulado | **RNC** (no CONTACTO) | 0 | 1 | 0 |
| 15379 | 17 | ANULADO | kelvinsax2031@gmail.com | CELULAR | 0 | 1 | 0 |

La fila 15653 **sí existe ya en dev** (la spec decía que no aparecía) y guarda el teléfono en RNC. Es el caso que la spec dejaba por confirmar: el SP lo recoge y el resolutor lo ignora, como pide D-01.

Resolución real: `SoloTelefono`, ficha 15672. Resultados por flujo con los 3 datos reales:

| Flujo | Resultado según el código, con filas reales | Esperado por el ADR 2.8 | Test | Resultado |
|---|---|---|---|---|
| WhatsApp, con casilla | `Continuar`, cliente = ficha 15672 (CODIGO 8097053899), `ActualizarFicha = false`, `RESULTADO = CLIENTE_EXISTENTE_SIN_CORREO`. Sin casilla: `RequiereClienteExistente` (P-1). | Pedido asociado a 8097053899, sin escritura | `Real_Whatsapp_CasoReal_…` | OK |
| "He comprado antes" (BUSCAR, SOLICITAR_OTP) | `ESTADO = VALIDACION_ASESOR_REQUERIDA`, sin OTP | igual | `Real_Registro_CasoReal_…` | OK |
| Registro web (alta) | `ACTIVAR_CUENTA_EXISTENTE`, 0 INSERT | igual | `Real_Registro_CasoReal_…` | OK |
| VERIFICAR OTP | No continúa ("CREAR CUENTA"), sin cuenta restringida | igual | `Real_Registro_CasoReal_…` | OK |
| Login con el correo de 15379 | `"Invalid credentials."` (no `ACCOUNT_DEACTIVATED_ADMIN`) | igual | `Real_Login_CasoReal_…` | OK |

Total del caso real: **4 de 4 flujos sin "cuenta restringida" ni conflicto**, con 0 INSERT, 0 confirmaciones y 0 correos de activación.

## 4. Trazabilidad: criterio Gherkin, test asociado y resultado

Prefijos de test: `R` = `IdentidadClienteResolverTests`, `F` = `IdentidadClienteFlujosTests`, `QA` = `IdentidadClienteQaComplementariosTests`, `DEV` = `IdentidadDevRealQaTests`, `TR` = `TelefonoReglasTests`, `FE` = jest del frontend.

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 esc. 1: caso real 8097053899, pedido asociado a la ficha, sin bloqueos, sin fila nueva | R U01, R U02, R U03; F `MapearWhatsapp_SoloTelefonoConCasilla_NoEscribe…`; DEV `Real_Sp_…`, `Real_Resolutor_CasoReal…`, `Real_Whatsapp_CasoReal…`; QA `HU09_CasoReal_NingunFlujo…` | OK |
| HU-01 esc. 2: N = 1, 2 y 5 filas no identitarias posteriores | R U04; QA `HU01_FilasNoIdentitariasPosteriores_N1N2N5` | OK |
| HU-01 esc. 3: las filas 15379 y 15653 no se modifican | F `MapearWhatsapp_SinFichaConRastro…` y `…SoloTelefono…NoEscribe`; DEV (solo `SELECT` y `EXEC` del SP de solo lectura, 0 escrituras en 11 tests). El controlador de WhatsApp de extremo a extremo es manual (sección 7). | OK (a nivel de adaptador y resolutor) |
| HU-02 esc. 1: ficha sin correo válido (vacío, `,.`, sin-arroba, `nombre@`), correo conservado (D-12) | R U05; QA `HU02_FichaSinCorreoValido_CuatroEjemplos…`; F `MapearWhatsapp_SoloTelefonoConCasilla_NoEscribeNiGuardaElCorreo` | OK |
| HU-02 esc. 2: correo válido igual al escrito (sin regresión) | R U06; F `MapearWhatsapp_CoincidenciaConCasilla_FichaActiva…` | OK |
| HU-03: correo solo en filas con otro CODIGO | R U01, R U16, R U20; DEV `Real_Resolutor_CasoReal…` | OK |
| HU-04 esc. 1: baja real (inactiva, NOMBRE ANULADO, CORREO ANULADO) | R U07; F `HU04_…_12De12`; F `FichaEnBajaReal_EnLosSeisEndpoints…`; DEV `Real_BajasReales_…` (4 bajas reales de dev en los 4 flujos) | OK |
| HU-04 esc. 2: filas activas de otro CODIGO no desbloquean la baja | R U08, R U09 | OK |
| HU-05: teléfono sin ficha con rastro, pedido marcado, sin ficha | R U10; F `MapearWhatsapp_SinFichaConRastro_PedidoSinClienteNiEscritura…` | OK |
| HU-06 esc. 1: la ficha gana en 10 de 10 envíos | R U11 (10 órdenes); DEV `Real_DuplicadosVigentes_…` (15 CODIGO reales con duplicados, estable en 3 repeticiones) | OK |
| HU-06 esc. 2: ninguna con CODIGO = T, se aplica HU-05 | R U10, R U17 (P-3, CODIGO no telefónico → Legacy); QA `HU06_SinFichaConDosFilasActivas…` | OK |
| HU-07 esc. 1: correo válido distinto, conflicto | R U12; F `MapearWhatsapp_CorreoDeOtraFicha…Conflicto` | OK |
| HU-07 esc. 2: cliente nuevo (sin regresión) | R U13; F `MapearWhatsapp_Nuevo_UnSoloInsert` | OK |
| HU-08 esc. 1 y 2: el asesor ve el correo escrito, "ficha sin correo válido" y "validación de identidad" | `IdentidadAvisoAdminContractTests` (3 tests: `text()` sin `html()`, mensajes del ADR, `role="status"`, contraste, columna hasta el JSON); SQL del dueño, asserts 10a a 10d. No hay arnés de JavaScript en el admin. La vista real es manual (sección 7). | OK (contrato estático) |
| HU-09 esc. 1: paridad del caso real en los 4 flujos | F `CasoReal_Buscar…`, `…SolicitarOtp…`, `…Alta…`, `…VerificarOtp…`, `Login_CasoReal…`; DEV (los 5 contra datos reales); QA `HU09_CasoReal_NingunFlujo…` | OK |
| HU-09 esc. 2: baja real en los 4 flujos (12 de 12) | F `HU04_…_12De12` | OK |
| HU-09 esc. 3: alta con T solo en filas ANULADO (registro web y "He comprado antes") | F `HU09_TelefonoSoloEnFilasAnuladas_ElAltaLlegaAlInsert`; QA `HU09_HeCompradoAntes_TelefonoSoloEnFilasAnuladas…`; SQL del dueño, assert 8a | OK |
| HU-09 esc. 4: T en filas activas con otro CODIGO, alta normal | QA `HU09_Alta_TelefonoComoCelularDeFilasActivasConOtroCodigoDo_LlegaAlInsert` | OK |
| HU-09 esc. 5: CODIGO no telefónico (D-11) | R U17, R U18, R U19; F `D11_FilaLegacy_ConservaLaLogicaAnterior_EnBuscar`; DEV `Real_D11_…` (3 filas legacy reales de dev → `Legacy`) | OK |
| HU-10 esc. 1: formatos rechazados | TR `U25_RechazaSieteEntradas`; FE `phone-input.test.ts` (rechaza `809-705-3899`, `(829) 979-6586`, `+18097053899`, `18097053899`, `809705389` y otros); FE `AuthRegisterPhoneField`, `CartCheckoutExistingCustomerEstado` T21 a T25 | OK en el cliente. Servidor: ver **QA-B1** |
| HU-10 esc. 2: formato aceptado | TR `U25_AceptaCuatroEntradas…`; FE `phone-input.test.ts` | OK |
| D-01 | R U01 a U03, U07; DEV caso real | OK |
| D-02 | R U05, U26 | OK |
| D-03 | R U12 | OK |
| D-04 | F (los 4 flujos); DEV | OK |
| D-05 | R U10; F `MapearWhatsapp_SinFichaConRastro…` | OK |
| D-06 | R U11, U19; DEV `Real_DuplicadosVigentes_…` | OK |
| D-07 | TR (7 rechazos, 4 aceptados, prefijos 809/829/849); FE `phone-input` | OK |
| D-08 y D-09 | D-08 es operativa (los asesores cuentan reportes 30 días, ver sección 7). D-09: F `MapearWhatsapp_SinFichaConRastro…` (mismo comprobante, `CODIGO = ""`) | OK (D-08 queda para después del despliegue) |
| D-10 | R U14, R U15; F `D10_CorreoDeOtraFichaVigente_EnAltaYBuscar…`; DEV `Real_D10_CorreoDeOtraFichaVigente…` (OK); DEV `Real_D10_CorreoDeFichaEnBajaReal_…` (omitido: dev no tiene ese dato, la mitad "baja" la cubre R U15); SQL del dueño, asserts 2 y 8c | OK |
| D-11 | R U17, U18; F `D11_…`; DEV `Real_D11_…`; QA `Login_CorreoDeFilaLegacyActiva_SigueLaRamaLegacy`; SQL del dueño, assert 8d | OK |
| D-12 | F `MapearWhatsapp_SoloTelefonoConCasilla_NoEscribe…`; QA `HU02_…` | OK |
| D-13 | F `HU09_TelefonoSoloEnFilasAnuladas_ElAltaLlegaAlInsert`; QA `HU09_Alta_…`; SQL del dueño, assert 8a | OK |
| P-8 y P-12 a/b (pendiente frente a baja) | R U22, U23, U24, U30, U31; DEV `Real_PendientesDeActivacion_…` (hasta 10 pendientes reales → `Coincidencia` pendiente, `ACTIVACION_PENDIENTE`, sin INSERT); SQL del dueño, asserts 4a a 4f y 5a a 5d | OK |
| P-12 c: activación solo de fichas pendientes y token invalidado | `ActivacionConTokenTests` (8 tests, incluido `rejected_not_pending` con commit y segunda llamada "Token ya fue utilizado."); SQL del dueño, asserts 6a a 6d | OK |
| P-9: reenvío solo sin token vigente, un solo correo | `ActivacionReenvioTests` (9 tests: sin token, con token, vencido, concurrente, sin tabla, fallo de envío, fallo de token); F `P9_…`, `P2_…`; QA `P10_Whatsapp_FichaPendiente…` | OK |
| P-10: WhatsApp con ficha pendiente, sin escribir | F `MapearWhatsapp_CoincidenciaConCasilla_FichaPendiente…`; QA `P10_…`; DEV `Real_Pendientes…` | OK |
| P-11: duplicados | R U27, U28, U29; F `P11_Confirmar_ConDosFichas…`; DEV `Real_DuplicadosVigentes_…`; SQL del dueño, assert 7 | OK |
| Fallo cerrado (WhatsApp, alta) y login abierto | F `FalloCerrado_…`, `Login_SiLaConsultaFalla_NoBloquea` | OK |

Los 22 escenarios Gherkin de la spec y las decisiones D-01 a D-13 tienen al menos un test y **0 FALLA**.

### Matriz de la sección 7 del ADR (Q-1 a Q-6)

| Ítem | Resultado |
|---|---|
| Q-1 matriz de tests | OK, ver la tabla anterior |
| Q-2 conteo de `CLIENTE` antes y después | WhatsApp: 0 filas nuevas y 0 modificadas (el adaptador devuelve `Ninguno` o `Ficha` sin escritura, salvo la actualización best-effort de `Coincidencia` activa, por CODIGO_ID). Alta: 1 INSERT. `ACTIVACION_PENDIENTE`: 0. CONFIRMAR con duplicado: 1 fila, por CODIGO_ID (F `P11_Confirmar…`, SQL assert 9a). Activación con duplicado: 1 fila (SQL assert 6a/6b). El conteo contra BD real no se hizo porque tengo prohibido escribir. Lo cubre la prueba SQL del dueño en transacción. |
| Q-3 HU-04 12/12, HU-09 4/4, P-2, P-9, P-12 | OK, ver la tabla anterior. La parte "desactivar en el admin" de P-12 se verifica por SQL (asserts 5a a 5d); la integración con la pantalla del admin es manual |
| Q-4 conversión de pedidos y reactivar desde el admin | Manual en staging (sección 7) |
| Q-5 sin regresiones en ADR 009 y 011 | Suite completa en verde (`RegistroClienteExistenteTests`, `ClienteRegistroExistenteTranqueTests`, `WhatsappCartSeparationTests`, `CartAccountGuardTests` y el resto); jest 719/719 |
| Q-6 README de los tres repos y nota de QA | READMEs con versión SemVer, historial y secciones del ADR 016 (backend 1.3.0, frontend 1.3.0, DataBaseMs 1.1.0). Añadí los encabezados `📦 Nuevas Capacidades y Cambios (identidad-cliente-por-codigo-telefono)` y `🔧 Referencia Técnica de Funciones y Hooks (identidad-cliente-por-codigo-telefono)` al README del frontend, que no los tenía |

## 5. Revisión por lectura de la migración y del rollback

| Aspecto | Resultado |
|---|---|
| Idempotencia de la migración | OK. `CREATE` de la función solo si no existe y `ALTER` si existe (`OBJECT_ID(…,'IF')`). Cada SP se crea como stub si falta y se actualiza con `ALTER`. Se puede ejecutar varias veces. El dueño ya la aplicó y la prueba SQL pasó. |
| Compatibilidad con SQL Server 2014 | OK. Sin `CREATE OR ALTER`, `DROP … IF EXISTS`, `STRING_AGG`, `CONCAT_WS`, `TRY_*` ni `FORMAT`. Usa `OBJECT_ID`, `sp_executesql`, `EXEC (N'…')`, `CROSS APPLY`, `LTRIM(RTRIM())`. El texto del test SQL usa `THROW`, que existe desde 2012. |
| Sin `UPDATE` sobre filas existentes y sin esquema | OK. Los `UPDATE` están solo dentro de los cuerpos de los SP del admin y de activación. |
| Rama condicional para la tabla de tokens | OK (`@TokenPredicado`) |
| Rollback restaura las definiciones previas | **Verificado por comparación.** Comparé el cuerpo de los 6 SP del rollback con el `HEAD` de `store procedure/`. 5 son idénticos token por token. `sp_Cliente_Eliminar` solo difiere en que los acentos de los mensajes pasan a `CHAR(243)`, `CHAR(225)` y `CHAR(237)`: el mismo texto con otra codificación, y la migración hace igual. |
| Rollback elimina los objetos nuevos en el orden correcto | OK. Primero `CONFIRMAR_ID_WEB`, luego `CANDIDATOS_WEB` y por último la función, con `IF OBJECT_ID … IS NOT NULL`. Restaura `CLIENTE_ACTIVAR_TIENDA_WEB` antes de eliminar la función de la que dependía. |
| Los `PRIMER_INICIO = 0` escritos no se revierten | Documentado en la cabecera del rollback y en el README, y coherente con el ADR (R-10, 2.10) |
| `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_ID_WEB` | OK. Actualiza por `CODIGO_ID` y `ACTIVO = 1`. Conserva `FECHA_NACIMIENTO` si llega vacía. |
| `CLIENTE_ACTIVAR_TIENDA_WEB` | OK. Mismo mensaje `'El cliente no existe'`. Actualiza solo las filas con `PENDIENTE_ACTIVACION = 1`, por CODIGO_ID. |
| `CLIENTE_INSERTAR_TIENDA_WEB` | OK. Bloquea por `CODIGO = telefono` en cualquier estado, por correo salvo CODIGO no telefónico en baja real (D-10) y por CELULAR solo contra filas legacy activas (D-11). Los textos no cambian. |
| `sp_Cliente_Estado`, `sp_Cliente_Eliminar` y `CLIENTE_ELIMINAR_WEB` | OK. Añaden `PRIMER_INICIO = 0` solo al desactivar o anular. Reactivar no lo toca. |

## 6. Cambios de comportamiento declarados por el dev

| Cambio | Verificación | Resultado |
|---|---|---|
| `FECHA_NACIMIENTO` se conserva al confirmar | Por lectura de `CLIENTE_REGISTRO_EXISTENTE_CONFIRMAR_ID_WEB`: `CASE WHEN LTRIM(RTRIM(ISNULL(@FECHA_NACIMIENTO,'')))='' THEN FECHA_NACIMIENTO ELSE @FECHA_NACIMIENTO END`. En WhatsApp, `LeerFechaNacimientoFichaActiva` pasa el valor actual y, si no puede leerlo, no actualiza. Ninguna prueba automatizada comprueba la conservación con una fecha real (ver **QA-B3**). | OK por lectura |
| Login con el correo de una fila inactiva de CODIGO no telefónico → `"Invalid credentials."` | QA `Login_CorreoDeFilaInactivaConCodigoNoTelefonico_DaInvalidCredentials` | OK |
| Test de WhatsApp solo de adaptador | Confirmado: no hay test que llame a `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` de extremo a extremo (el controlador exige carrito, balanceador de asesores y varios SP). Lo cubro con adaptador, resolutor, lectura del controlador y los DEV contra datos reales. Queda en el checklist manual. | OK, con límite declarado |

Lectura del controlador de WhatsApp (`ClienteController.cs:2245-2440`): `SinFichaConRastro` deja `Cliente = Ninguno`, no cae en ninguna rama de INSERT ni de UPDATE y registra el contacto con `CODIGO = ""`. `SoloTelefono` no actualiza. `Coincidencia` pendiente no actualiza. Si falla la consulta de identidad, responde `RegistroMensajeConsultaFallida` sin crear nada.

## 7. Bugs y observaciones

Sin bugs Bloqueantes ni Altos.

### QA-B1 (Media, backend): el servidor solo valida el teléfono con la regla del país en WhatsApp
- **Archivo:** `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:1656` (alta), `:1722` (BUSCAR), `:1905` (VINCULACIÓN) y `:137-142` (`IsValidPhone`). Solo WhatsApp usa `TelefonoReglas.EsTelefonoValido` (`:2156`).
- **Pasos para reproducir:** llamar a `Cliente/CLIENTE_INSERTAR_TIENDA_WEB` directamente, sin pasar por el formulario, con `CELULAR = "+18097053899"` (o `809-705-3899`, `(809) 705 3899`, `18097053899`) y un correo nuevo.
- **Esperado:** rechazo con "Teléfono inválido." y 0 INSERT, según ADR 016 5.3 ("el teléfono se valida con la regla de país").
- **Obtenido:** `NormalizePhone` quita los símbolos y `IsValidPhone` acepta de 10 a 15 dígitos. El alta llega al INSERT y crea una ficha con CODIGO de 11 dígitos, es decir, un CODIGO no telefónico (D-11), que es lo que este ADR quiere dejar de generar.
- **Evidencia:** `IdentidadClienteQaComplementariosTests.QA_B1_Alta_ConTelefonoConPrefijoOSimbolos_DeberiaRechazarseEnElServidor`. Lo ejecuté sin `[Ignore]` y falló: `Expected:<0>. Actual:<1>. no debe llegar al INSERT con '+18097053899'`. Lo dejé con `[Ignore]` para no romper la suite. El dev lo reactiva al corregir.
- **Por qué no bloquea:** el criterio HU-10 es del campo de la interfaz y el frontend lo cumple (jest). El ADR 4.1 solo exige validación de servidor en WhatsApp. Es una brecha de defensa en profundidad frente a la regla global "validar toda entrada externa". Alcance: solo llamadas directas a la API; el formulario no genera estos casos.
- **Sugerencia:** validar `TelefonoReglas.EsTelefonoValido(objeto.CELULAR)` sobre el valor crudo en el alta, BUSCAR, SOLICITAR_OTP, VERIFICAR, CONFIRMAR y VINCULACIÓN.

### QA-B2 (Baja, proceso): ramas que no corresponden a la feature
- El backend está en `fix/secretos-dentro-del-sitio` y el frontend en `feature/rendimiento-imagenes-catalogo-portada`. Solo DataBaseMs está en la rama de la feature.
- `react-doctor --base development` analiza archivos del trabajo de imágenes (ADR 015) junto con los del ADR 016. Hay que crear la rama de la feature antes del commit para no mezclar cambios. El orquestador y el dueño deciden.

### QA-B3 (Baja, cobertura): la conservación de `FECHA_NACIMIENTO` no tiene test automatizado
- **Archivo:** `DataBaseMs/tests/cliente_identidad_candidatos_web.sql:196-203` (assert 9a). Confirma la actualización por CODIGO_ID, pero siempre con `@FECHA_NACIMIENTO = '01/01/1990'`. No hay caso con fecha vacía que compruebe que se conserva la existente.
- Sugerencia: añadir un caso 9c con `@FECHA_NACIMIENTO = ''` y comprobar que la fecha no cambia. El dueño ejecuta el script.

### QA-B4 (Baja, cobertura): la mitad "baja real" de D-10 no se pudo comprobar con datos reales
- Dev no tiene una baja real no ANULADO con correo válido y único (`DEV Real_D10_CorreoDeFichaEnBajaReal_…` queda omitido). La cubre el unitario R U15. No hace falta acción.

### Observaciones informativas (no son bugs)
- **R-10 sigue vigente:** en dev, 35 fichas con CODIGO DO cumplen el criterio de "pendiente de activación" y no se puede distinguir cuáles eran altas sin activar y cuáles bajas del admin anteriores al despliegue. Recomiendo que el dueño ejecute la consulta A-6 del ADR antes de producción.
- **Acción pública `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` (`:2860`, sin token):** sigue activa, pero el SP la limita ahora a fichas pendientes. Es mejor que antes, aunque esas 35 fichas pueden activarse conociendo CODIGO y CORREO. El ADR lo deja en el pendiente de seguridad.
- **HU-08 y el enlace público `/c/`:** la spec menciona "el enlace del carrito compartido". El ADR 4.2 decide que `/c/` no muestra la marca y que el aviso vive solo en la pantalla del pedido del admin. Validar en staging que el asesor ve el aviso en el flujo que usa.
- **Lint:** 3 warnings (`MenuItemsNavRegression.test.tsx:92`, `CatalogPageServer.tsx:8`, `coverage/lcov-report/block-navigation.js`) en archivos que el ADR 016 no modifica.

## 8. Checklist manual para el dueño en staging (no automatizable aquí)

1. **WhatsApp completo con el caso real** (8097053899 / kelvinsax2031@gmail.com, casilla "He comprado antes" marcada): el pedido se registra, se muestra el comprobante, el asesor recibe el mensaje y el pedido queda asociado a la ficha 15672. Sin la casilla debe pedir marcarla (P-1).
2. **Teléfono sin ficha con rastro en filas ANULADO** (HU-05): el comprobante es el de un envío normal, el pedido queda sin cliente y el asesor ve el aviso "Pedido marcado para validación de identidad". Antes y después, `SELECT COUNT(*) FROM CLIENTE` no cambia.
3. **Asesor (HU-08, Q-4):** abrir en el admin los pedidos `VALIDACION_IDENTIDAD`, `FICHA_SIN_CORREO`, ficha pendiente y duplicado. Se ve el aviso, el nombre, el teléfono y el correo escritos, con contraste legible. Probar la conversión del pedido.
4. **Correo de activación (P-9):** con una ficha pendiente, registrarse o iniciar sesión con la clave correcta. Llega **un solo** correo de activación y se muestra `activationRequired`. Repetir dentro de los 30 minutos: no llega otro. Tras el vencimiento llega uno nuevo. El enlace activa solo esa ficha.
5. **P-12 con la pantalla del admin:** desactivar una ficha. Debe recibir "cuenta restringida" en los 4 flujos y un enlace de activación anterior debe devolver el error existente sin reactivarla. Reactivar desde el admin una ficha marcada y comprobar que el cliente inicia sesión con normalidad (ADR 2.10).
6. **Atomicidad (`UPDLOCK, HOLDLOCK`) del reenvío y del alta:** lanzar 2 a 5 solicitudes simultáneas de alta o de reenvío de la misma ficha (por ejemplo con un script contra staging) y comprobar 1 sola fila y 1 solo correo. Los tests unitarios simulan la concurrencia pero no ejercitan el bloqueo real de SQL Server.
7. **HU-10 en el navegador real:** en los tres campos (registro, panel de autenticación del checkout y WhatsApp), teclear `809-705-3899`, `(809) 705 3899`, `+18097053899`, `18097053899` y `809705389`. No se puede continuar y aparece el mensaje en ES y en EN. Comprobar con teclado, lector de pantalla (`aria-describedby`, `aria-invalid`) y objetivo táctil de 44 px en móvil.
8. **Orden de despliegue:** confirmar que la migración 2026-10-30 está aplicada en cada BD antes del backend, y el backend antes del frontend. Con el backend sin la migración, el alta y WhatsApp fallan cerrados.
9. **D-08:** los asesores cuentan los reportes de "cuenta restringida" durante 30 días tras el despliegue. Meta: 0 reportes de la población (a).
10. **Producción, solo lectura:** ejecutar las consultas de línea base (a) y (b) de la spec y el listado A-6 del ADR (R-10) antes del despliegue.

## 9. Resumen

| Concepto | Valor |
|---|---|
| Escenarios Gherkin de la spec con test | 22 de 22, 0 FALLA |
| Decisiones D-01 a D-13 con test | 13 de 13 |
| Tests backend (con BD de dev) | 575 pasan, 0 fallan, 2 omitidos (1 por QA-B1 y 1 por QA-B4) de 577 |
| Tests frontend | 719/719; lint, typecheck y build en verde |
| Bugs | 0 Bloqueantes, 0 Altos, 1 Media (QA-B1), 3 Bajas (QA-B2, QA-B3, QA-B4) |
| Veredicto | **APROBADO** |

---
Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]]
