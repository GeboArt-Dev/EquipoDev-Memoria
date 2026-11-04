---
tags: [kelor, qa]
---

# QA - Pedidos y estado de pago con acceso por cuenta (ADR 017)

Proyecto: [[KOC]] · Spec: [[Spec - pedidos-acceso-por-cuenta]] · ADR: [[ADR 017 - pedidos-acceso-por-cuenta]] (la sección 13 manda) · Entrega: [[Entrega - backend ADR 017]]

- **Fecha**: 2026-11-02
- **Rama**: `feature/pedidos-acceso-por-cuenta` (sin commit), worktrees `backend-pedidos` y `frontend-pedidos`.
- **Alcance**: Q-01 a Q-07 del ADR 017. Lo que no se puede probar en local (Azul, IIS, Cloudflare, secretos reales) queda en el checklist de staging (sección 9).
- **Límite**: no hay BD ni IIS en local. Los controladores se probaron con peticiones simuladas y proveedores de datos sustituidos (la política de propiedad, el limitador y las respuestas son código real).

## Veredicto: APROBADO

0 bloqueantes, 0 mayores, 2 medios (riesgo residual de IP y puntos solo de staging), 3 menores. Los criterios de la spec están cubiertos por tests en verde o por razonamiento sobre el código. Las pruebas que dependen de staging (sección 9) son condición de la puerta de despliegue, no de este veredicto.

## 1. Cifras reales de los checks

| Check | Resultado |
|---|---|
| Backend `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (suite del dev) | 730 aprobadas, 0 falladas, 11 omitidas (`Real_*`, necesitan BD) |
| Backend tras añadir mis 9 tests (`QaContratoBffAdr017Tests`) | **739 aprobadas, 0 falladas, 11 omitidas, 750 en total** |
| Escáner de secretos `escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |
| Frontend `npm run lint` | 0 errores, 2 avisos preexistentes (`MenuItemsNavRegression.test.tsx` L92 y `CatalogPageServer.tsx` L8, archivos que esta rama no toca) |
| Frontend `npm run typecheck` | 0 errores |
| Frontend `npm run test:ci` | 126 suites, **930 de 930 aprobadas** |
| Frontend `npm run build` | compila; 33 de 33 páginas estáticas generadas (un aviso de Turbopack sobre acceso dinámico al sistema de archivos, ajeno a esta feature) |
| SemVer | backend 2.0.0 (README L5, L10), frontend 1.4.0 (`package.json` L3, README L290 y L347) |

## 2. Tests de integración que añadí (QA)

Archivo nuevo: `backend-pedidos/tests/KelorMVC.Tests/Services/QaContratoBffAdr017Tests.cs` (9 tests, todos en verde):

1. `Contrato_Estado_Cuenta_...`: el cuerpo `CUENTA` trae `alcance`, `estado`, `codigoPedido`, `confirmado`, y ninguno de `clienteId`, `customOrderId`, `idempotencyKey`, `pedidoAdminCodigo`, importe.
2. `Contrato_Estado_Credencial_...`: el cuerpo `CREDENCIAL` tiene exactamente 7 campos (sin importe ni datos personales).
3. `Contrato_Denegaciones_...`: `SESION_REQUERIDA`, `NO_DISPONIBLE` y `LIMITE_INTENTOS` con `respuesta:false`, `data:[]`; solo el último lleva `reintentarEnSegundos`.
4. `Contrato_WhatsappBloqueo_...`: `estado:"LIMITE_INTENTOS"`, `tokenValido:false`, `reintentarEnSegundos`, sin `codigoPedido` ni `contacto`.
5. `Contrato_Prepare_...`: `data.control.CREDENCIAL_ESTADO` cumple `^v1\.\d{10}\.[A-Za-z0-9_-]{43}$` (57 caracteres), vence a los 3600 s y, sin clave, no se emite (falla cerrado).
6. `Contrato_Cabeceras_...`: nombres `X-Kelor-Bff-Clave`, `X-Kelor-Cliente-Ip`, `CF-Connecting-IP` y mínimo de 24 caracteres.
7. `Ip_LaClaveDelBff_ExigeVeinticuatroCaracteresOMas`: 23 caracteres no acredita (cae a la conexión); 24 sí.
8. `Ip_CloudflareSoloDesdeSusRangos_FronterasExactas`: 173.245.63.255 dentro y 173.245.64.0 fuera; IPv6 2606:4700::/32 dentro y 2606:4701:: fuera; `CF-Connecting-IP` desde fuera del rango se ignora.
9. `M1_SesionDeB_...`: con la sesión de B, la cookie `CLIENTE_ID` de A y los identificadores de A (en el cuerpo y en la query), E-1 a E-6 y bonos devuelven 0 datos de A (14 combinaciones).

En el frontend no añadí tests: los 930 existentes ya cubren las rutas con respuestas con la misma forma que emite el backend (comparado a mano, sección 3).

## 3. Contrato BFF ↔ backend (comparado en el código de los dos lados)

| Elemento | Backend (emite) | Frontend (espera) | Resultado |
|---|---|---|---|
| `alcance` `CUENTA`/`CREDENCIAL` | `EstadoPagoPolicy.cs` `CuerpoCuenta`/`CuerpoCredencial` | `status/route.ts` L`scope` (sin `alcance` asume `CREDENCIAL`) | OK |
| `estado` `CONFIRMADO`/`PENDIENTE`/`NO_CONFIRMADO` | `EstadoPagoPolicy.NormalizarEstado` | `normalizeStatus` | OK |
| `codigoPedido` | `CuerpoCuenta`/`CuerpoCredencial` | `payload.codigoPedido`, patrón `[A-Za-z0-9-]{1,30}` | OK |
| `reintentarEnSegundos` | `DenegacionCanonica.Cuerpo` (solo `LIMITE_INTENTOS`) | `status/route.ts`: 429 con `retry-after` | OK |
| `SESION_REQUERIDA`, `NO_DISPONIBLE`, `LIMITE_INTENTOS` | `DenegacionCanonica.cs` | `src/server/legacy-denial.ts` (mismas 3 cadenas), `account/orders*` → 401 | OK |
| `CREDENCIAL_ESTADO` en `data.control` | `CarritoController.ConstruirControlPago` | `readCredentialFromControl(payload.data)` y `stripCredentialFields` (quita también `CREDENCIAL_ESTADO_EXPIRA` y la de `diagnostic`) | OK |
| Cookie `kelor_pago_estado` | no la toca el backend | `HttpOnly; Secure; SameSite=Lax; Path=/api/payments/azul; Max-Age=3600`; el body se reenvía como `CREDENCIAL_ESTADO` en el JSON, nunca en la URL | OK |
| Formato de la credencial | `^v1\.\d{10}\.[A-Za-z0-9_-]{43}\z` | `CREDENCIAL_PATTERN` idéntico | OK |
| `OrderNumber` | `^[0-9]{15}\z` | `^\d{15}$` (devuelve `not_available` sin llamar al backend) | OK |
| Cabeceras `X-Kelor-Bff-Clave` / `X-Kelor-Cliente-Ip` | `IpClienteResolver` (clave ≥ 24, tiempo constante) | `legacy-upstream.ts`: las borra y las pone solo si hay `LEGACY_BFF_TRUST_SECRET` e IP válida (`isIP`); 18 llamadas pasan por `fetchLegacyUpstream` | OK |
| Bloqueo de WhatsApp (ESTADO) | `estado:"LIMITE_INTENTOS"`, `tokenValido:false` | `whatsapp-cart-lifecycle.ts`: evalúa el límite antes del token (`isAttemptLimit`) | OK |
| Bloqueo de WhatsApp (REEMPLAZAR) | `motivo:"LIMITE_INTENTOS"` | `reason === "LIMITE_INTENTOS"` → `rate_limited` | OK |
| Campo `CREDENCIAL_ESTADO` del request | `AzulPagoEstadoRequest.CREDENCIAL_ESTADO` | body de `status` | OK |
| `CLIENTE_ID` de la sesión en `status` | se ignora | se envía solo para el backend antiguo | OK (transición) |

Rutas que llaman al MVC sin `fetchLegacyUpstream`: `keepalive.ts` y `image-download` (salud y recursos estáticos; no llevan datos de cuenta). Sin hallazgo.

## 4. Matriz de llamadas directas al backend (sin pasar por Next)

Evidencia: `PedidosAccesoPorCuentaTests.cs` (matriz sin sesión / caducada / firma inválida / token de refresco / manipulado / solo cookie `CLIENTE_ID` / cuenta A / cuenta B), `EstadoPagoTests.cs`, `WhatsappEnlaceAccesoTests.cs` y mi M-1.

| Endpoint | Sin sesión | Sesión ajena | `CLIENTE_ID`/`CODIGO` en la query | Códigos consecutivos | Cookie `CLIENTE_ID` sola |
|---|---|---|---|---|---|
| E-1 `TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` (L1616) | canónica sin buscar | `{data:[]}` igual que inexistente | canónica | 200 códigos OR/P: solo filas de A (test `Enumeracion_...`, M-2) | canónica |
| E-2 `…PRODUCTOS_CONSULTAR_WEB` (L2599) | canónica sin buscar | `{data:[]}`; no llega a buscar con un código no autorizado | canónica; sin alias `codigo`/`orden`; solo POST | idem | canónica |
| E-3, E-4 | canónica | canónica (el id del request no resuelve a la cuenta) + filtro por fila | canónica | n/a | canónica |
| E-5 (L1542) | canónica; solo POST | canónica | canónica | n/a | canónica |
| E-6 `TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB` (L1658) | canónica para cuentas; `CT…` legible (P-06) | canónica | canónica | n/a | canónica |
| E-7 catálogo (L1223) | precio de invitado, sin error, misma caché anónima | precio de invitado | sigue aceptando GET | n/a | precio de invitado |
| Bonos (L2694) | canónica para cuentas; invitado/`0`/`CT…` como hoy | canónica | canónica | n/a | canónica |
| E-8 `AZUL_PAGO_ESTADO_WEB` | `NO_DISPONIBLE` idéntico al inexistente | `NO_DISPONIBLE`; con credencial válida, `CREDENCIAL` | `NO_DISPONIBLE` (cuenta como fallo) | `OrderNumber` consecutivos sin credencial: `NO_DISPONIBLE`; tras 20 fallos, `LIMITE_INTENTOS` | no da identidad |

M-1: 0 de 8 endpoints devuelven datos de otra cuenta (mi test M-1, 14 combinaciones, y la matriz del dev). "Ajeno = inexistente": comparación byte a byte en `E1_Propio_...` y `E2_Ajeno_...`.

## 5. IP del cliente

**Backend** (`IpClienteResolver.cs`): orden 1) `X-Kelor-Cliente-Ip` solo con `X-Kelor-Bff-Clave` igual, en tiempo constante, a `BFF_CONFIANZA_SECRET` de 24 o más caracteres (mi test 7: 23 no, 24 sí); 2) `CF-Connecting-IP` solo si la conexión está en un rango de Cloudflare (22 CIDR por defecto, sustituibles con `CLOUDFLARE_IP_RANGES`; mi test 8, fronteras exactas); 3) `UserHostAddress`. Una IP declarada inválida cae al siguiente paso. Las claves guardadas son HMAC truncados.

**Frontend** (`rate-limit.ts` L43-55): `readClientIp` usa `cf-connecting-ip` y, si falta, la **última** entrada de `x-forwarded-for`. `legacy-upstream.ts` solo acredita una IP que pase `isIP`.

**Riesgo residual (QA-M1, Medio)**: `readClientIp` no valida de dónde viene `cf-connecting-ip`. Si el origen de Next es alcanzable sin pasar por Cloudflare, un atacante puede enviar su propia `cf-connecting-ip` con una IP distinta en cada petición. Consecuencias: evade el límite del BFF y también los del backend (20 en 10 min del estado de pago y 5 en 15 min de WhatsApp), porque el backend confía en la IP que acredita el BFF; además puede fijar la IP de una víctima para bloquearla. La fuerza bruta sigue siendo inviable por entropía (HMAC de 256 bits y token de 96 bits), así que el impacto práctico es sobre la disponibilidad y los límites, no sobre la confidencialidad. Variante del fallback: si entre Cloudflare y Next hay otro proxy que añada su IP al final de XFF, la "última entrada" sería la de ese proxy y todos los clientes compartirían una clave. Cómo comprobarlo en staging: sección 9, puntos 6 a 8.

## 6. Matriz criterio → evidencia

OK = cubierto y en verde. "Razonamiento" = revisión del código sin test directo. "Staging" = ver sección 9.

| Criterio de la spec | Evidencia | Resultado |
|---|---|---|
| HU-01 esc. 1: la sesión decide los pedidos | `Listados_LaCuentaA_ConSuClienteId_...`, `Listados_LaCuentaA_ConElClienteIdDeB_...` | OK |
| HU-01 esc. 2: las tres consultas con la misma regla | `Listados_*` recorre E-3, E-4 y E-5 | OK |
| HU-01 esc. 3: sin regresión en Mis pedidos | `__tests__/api/account-orders-denial.test.ts` (mock) + `Listados_VarianteDeFormato...`; comparación real de conteo | OK en mock; Staging |
| HU-01 esc. 4: identificador resuelto | `PedidoAccesoPolicyTests`, `Listados_VarianteDeFormato...`, `Listados_VarianteQueResuelveALaCuentaB_Denegada` | OK |
| HU-02 esc. 1: pedido propio | `E1_Propio_...`, `E2_Propio_PorOrdenYPorPedido_...` | OK |
| HU-02 esc. 2: ajeno igual que inexistente | `E1_Propio_DaSusDatos_YAjeno...`, `E2_Ajeno_PorOrdenPedidoOCarrito_...` (JSON idéntico) | OK |
| HU-02 esc. 3: comprobación en el backend | llamadas directas de la matriz (sección 4) | OK |
| HU-02 esc. 4: enumeración de 200 códigos | `Enumeracion_DoscientosCodigosConsecutivos_...` (M-2 = 0) | OK |
| HU-03 esc. 1-2: sin sesión por código y por cliente | `E1_SinSesion...`, `E2_SinSesion...`, `Listados_SinSesionOSesionInvalida...` | OK |
| HU-03 esc. 3: sesión caducada o manipulada | matriz `SesionesSinAcceso` (caducada, firma inválida, token de refresco, manipulado) | OK |
| HU-03 esc. 4: la cookie `CLIENTE_ID` no da identidad | `Listados_YaNoLeen...`, `SesionesSinAcceso` (solo cookie), mi M-1; `SesionSub` sale solo del JWT | OK |
| HU-04 esc. 1: sin sesión, solo estado y código P | `CredencialValida_SinSesion_SoloEstadoYCodigoDelPedido`, `NoHayDatosPersonalesNiImporte...`; BFF `azul-status-route.test.ts` | OK |
| HU-04 esc. 2: pago pendiente | `PagoPendiente_ConCredencial_...`, `PaymentReturnStatus.test.tsx` | OK |
| HU-04 esc. 3: invitar a iniciar sesión y volver | `payment-return-status.test.ts` (`buildPaymentReturnLoginHref`, `?next=` que lee `AuthLoginForm` L398) | OK |
| HU-04 esc. 4: sin regresión en la confirmación (B-12) | el diff de `CarritoController.cs` no entra en `AZUL_PAGO_CONFIRMAR_WEB` (solo añade una propiedad a `AzulPagoEstadoRequest`); tests existentes en verde; pagos de prueba en Azul | OK en código; Staging |
| HU-05 esc. 1: credencial correcta | `CredencialEstadoPagoTests`, `CredencialValida_SinSesion...` | OK |
| HU-05 esc. 2: sin credencial, inventada o de otro intento | `SinNada_CredencialInventada_Caducada_OtroIntento_TodasIdenticasAlInexistente` | OK |
| HU-05 esc. 3: credencial caducada (60 min) | `CredencialEstadoPagoTests` (3601 s), mi test 5 (vigencia 3600) | OK |
| HU-05 esc. 4: el `CLIENTE_ID` del request no da acceso | `ElClienteIdLaClaveDeIdempotenciaYElCustomOrderId_NoDanAcceso`; `APP_PAGO_INTENT_WEB_BUSCAR(orderNumber, "")` desactiva la rama por `CUSTOM_ORDER_ID` (`CD_Pago_Intent_Web.cs` L230) | OK |
| HU-05 esc. 5: la clave de idempotencia no sirve | `IdempotencyKeyAjenoEnElRequest_NoCambiaElResultado` | OK |
| HU-05 esc. 6: credencial fuera de la URL | BFF: `azul-status-route.test.ts` (URL sin `?` ni credencial); `QUERY` con `CREDENCIAL_ESTADO` se rechaza; 0 apariciones en logs de IIS | OK en código; Staging |
| HU-05 esc. 7: límite en el backend | `Limite_VeinteFallos_...`, `LimitadorIntentosTests` (21.º bloqueado, libre a los 10 min, 100 hilos con conteo exacto) | OK |
| HU-06 esc. 1: sesión dueña ve el comprobante | `SesionPropietaria_DaAlcanceCuenta...`; BFF hidrata solo con `CUENTA` | OK |
| HU-06 esc. 2: sesión de otra cuenta | `SesionAjena_SinCredencial_EsNoDisponible_...` | OK |
| HU-06 esc. 3: credencial sin sesión no da comprobante | BFF: con `CREDENCIAL` no llama a E-1/E-2 | OK |
| HU-07 esc. 1-3: pedido temporal | `E6_CuentaSinSesionOConSesionDeOtra...`, `E6_PropiaSesion...`, `E6_CarritoInvitadoCT...` | OK |
| HU-07 esc. 2: checkout igual que antes | ningún componente Next llama a E-6 (ADR 3.1.6); pagos de prueba | Razonamiento; Staging |
| HU-08 esc. 1-3: catálogo | `E7_SinSesionConClienteIdDeNivel3_...`, `E7_ConLaSesionDeLaCuenta_...`, `E7_ClienteEfectivo_...` | OK |
| HU-09 esc. 1-3 (WhatsApp, P-04) | `WhatsappEnlaceAccesoTests` (30 días inclusivo, inactivo, procesado sin contacto, 5 fallos por IP, otra IP no afectada, sin segundo factor) | OK |
| HU-09 esc. 4: no sirve para pedidos de cuenta | `EsCodigoCarritoValido` solo `^CT\d{7,18}$`; E-1 a E-8 no aceptan el token | OK |
| HU-10 esc. 1: inventario | ADR 6.1; re-verificado: `CapaPresentacionAdmin` solo llama a `CN_Tienda_Orden...PRODUCTOS_CONSULTAR_WEB` por la capa de negocio (`Pedidos_CarritoController.cs` L228 y L316), 0 usos HTTP | OK |
| HU-10 esc. 2: admin sin regresión | no se modifica ningún `CN_*`/`CD_*` (diff) | Razonamiento; Staging |
| HU-11 esc. 1: tienda MVC sin 500 | respuesta canónica 200 con `data:[]`; `Orden_Compra.js` L13-19 hace `$.each(response.data, ...)` sobre `[]` sin excepción | OK por código; Staging (consola) |
| HU-11 esc. 2: decisión registrada | backend README L26 | OK |
| HU-12 esc. 1: forma única | `DenegacionCanonica_LosTresCodigos_...`, `LosDosDenyCartAccount_...` | OK |
| HU-12 esc. 2: sin códigos en la URL | `Listados_ConElIdentificadorEnLaQueryString...`, `E1_CodigoEnLaQuery...`, `E6_..`, bonos, E-8; `validarCuponCliente` por POST (`pedidos-acceso-api-contracts.test.ts`) | OK |
| HU-12 esc. 3: 50 denegaciones registradas sin datos personales | `Registro_CincuentaDenegaciones_...` (50 líneas, endpoint y motivo; sin `CLIENTE_ID`, código ni IP en claro) | OK |
| P-09 bonos | `Bonos_*` | OK |
| M-3 = 0 campos personales; M-8 = 0 | `NoHayDatosPersonalesNiImporte...`, `Limite_...` | OK |
| M-4, M-6, M-7 | solo medibles en staging | Staging |

Ningún criterio queda sin test o razonamiento. Los marcados "Staging" tienen su prueba en el checklist.

## 7. Revisiones específicas

- **Credencial de pago (4)**: 60 min (`VigenciaSegundos = 3600`, tolerancia 60 s), HMAC-SHA256 con etiqueta `kelor:pago-estado:v1|`, comparación en tiempo constante (`ComparacionSegura`), clave dedicada ≥ 32 caracteres y derivación de `JWT_SECRET` solo como respaldo, con aviso en el registro (Q-03). Falla cerrado. No viaja en la URL (la query con `CREDENCIAL_ESTADO` se rechaza) y los registros solo llevan `ip` y `codigoHash` en HMAC. Con sesión dueña gana `CUENTA`; sin sesión solo `estado` y `codigoPedido`, sin importe (P-03).
- **WhatsApp (5)**: vigencia por `FECHA_REGISTRO` y `ACTIVO` (30 días por defecto, rango 1 a 90), procesado ⇒ `contacto: null`, sin token ⇒ sin `codigoPedido` ni `estado`, 5 fallos en 15 min por IP, y el código no se bloquea (Q-01; solo se registra su HMAC). Verificado en `WhatsappEnlaceConsulta.cs` y en `WhatsappEnlaceAccesoTests` (`NoSeBloqueaPorCodigo_...`).
- **B-12 e HU-10 (6)**: ver matriz. La tienda MVC antigua recibe la denegación canónica sin excepción.
- **B-13 (7)**: `RegistroAcceso` valida endpoint y motivo contra listas cerradas y solo escribe hexadecimal para `ip` y `codigoHash`; no registra `CLIENTE_ID`, teléfono, código, credencial ni token. Archivo `logs-tienda/acceso-tienda-AAAAMMDD.log`, tope de 5 MB al día, retención de 30 días. Estático: `Web.config` L135-143 añade `hiddenSegments` para `logs-tienda` (único `system.webServer` del archivo; `Web.Staging.config` y `Web.Release.config` no lo tocan) y `backend-iis-deploy.yml` L340 y L419 añaden `-skip:skipAction=Delete,absolutePath=\\logs-tienda(\\|$)` en los dos jobs.

## 8. Hallazgos

Sin Bloqueantes, sin Mayores.

| ID | Severidad | Hallazgo | Ubicación | Esperado → obtenido |
|---|---|---|---|---|
| QA-M1 | Media | `readClientIp` toma `cf-connecting-ip` sin comprobar que la petición llegó desde Cloudflare; el backend confía en la IP que acredita el BFF. Si el origen de Next es accesible directamente, se pueden rotar IPs falsas para evadir los límites de 20/10 min y 5/15 min, o fijar la IP de una víctima. | `frontend/src/server/rate-limit.ts` L43-55; `src/server/legacy-upstream.ts` L120-127 | Esperado: la IP solo se acepta de un proxy de confianza. Obtenido: se acepta cualquier valor con forma de IP. Mitigar restringiendo el origen a los rangos de Cloudflare (o con Authenticated Origin Pulls) y comprobarlo en staging (sección 9). No bloquea: la fuerza bruta sigue siendo inviable por entropía. |
| QA-M2 | Media | El `-skip` de msdeploy, la ruta `logs-tienda` y el número de procesos por pool no se pueden validar en local; si el `-skip` no casa, cada despliegue borra el registro de accesos, y con varios procesos el límite se multiplica. | `.github/workflows/backend-iis-deploy.yml` L340 y L419 | Validar en staging (sección 9, puntos 9 y 10). |
| QA-m1 | Menor | La línea de versión de la sección "Identidad del cliente por código = teléfono (ADR 016, v1.3.0)" del README del frontend se subió a 1.4.0 y sigue diciendo "Orden de despliegue: BD, backend, frontend", lo contrario de la sección ADR 017 (secretos, frontend, backend). Dos líneas "Versión actual" distintas. | `frontend/README.md` L290 vs L347 | Una sola versión y el orden correcto en cada sección. |
| QA-m2 | Menor | E-2 ya no resuelve un código de carrito `CT…` propio pasado directamente (solo `OR…`/`P…` autorizados). Es coherente con el ADR 3.1.3 y no lo usa ningún llamador del frontend, pero es un cambio de comportamiento. | `backend/CapaPresentacionTienda/Controllers/TiendaController.cs` L2599-2690 (`EsPedidoDeLaCuenta` L135-147) | Documentarlo o aceptarlo; sin acción de código. |
| QA-m3 | Menor | El bloqueo `LIMITE_INTENTOS` del estado de pago se evalúa antes de mirar la sesión: un propietario con sesión válida detrás de la misma IP de un atacante (CGNAT) también queda bloqueado 10 min en esa consulta. Coincide con el ADR (3.2.2, paso 1) y con R-07. | `backend/CapaPresentacionTienda/Infrastructure/EstadoPagoConsulta.cs` L54-58 | Aceptado; vigilar en el registro. |

## 9. Checklist manual para el dueño (staging)

Previo al despliegue (orden: secretos → frontend → backend):

1. Crear `BFF_CONFIANZA_SECRET` (≥ 24 caracteres) y `PAGO_ESTADO_TOKEN_SECRET` (≥ 32) en el archivo externo de secretos del backend, y `LEGACY_BFF_TRUST_SECRET` con el mismo valor que el primero en el frontend. Reciclar el pool. El registro no debe mostrar el aviso de clave derivada de `JWT_SECRET`.
2. Q-08 (puerta de despliegue): confirmar que no hay consumidores externos de E-1 a E-8 y bonos, con Cloudflare (Events, 30 días, agrupado por User-Agent e IP) o con los logs W3C de IIS excluyendo la IP del servidor Next.

Con la feature desplegada:

3. Pagos de prueba en Azul: aprobado, rechazado y cancelado, con sesión, sin sesión (caducada a propósito) y en otro navegador. Materialización igual que antes (solo el aprobado crea el pedido) y estado correcto; 10 de 10 retornos legítimos del mismo navegador muestran el estado (M-6).
4. Con DevTools: la cookie `kelor_pago_estado` es `HttpOnly; Secure; SameSite=Lax; Path=/api/payments/azul` y caduca a 1 hora; la respuesta de `prepare` no trae `CREDENCIAL_ESTADO`; la URL de ida y de vuelta de Azul no la contiene.
5. Buscar la credencial (los 57 caracteres `v1.…`) en los logs de IIS y del proxy: 0 apariciones (M-4).
6. IP, origen: desde fuera de Cloudflare, `curl` directo a la IP o al hostname alternativo del origen de Next con una cabecera `cf-connecting-ip` inventada. Esperado: se rechaza o no llega (firewall al rango de Cloudflare). Si llega, QA-M1 es explotable y hay que cerrar el origen antes de producción.
7. IP, cabeceras reales: en `logs-tienda/acceso-tienda-*.log` comprobar que 3 peticiones desde navegadores distintos dan 3 valores `ip=` distintos (si todos coinciden, el BFF está agrupando por la IP de Cloudflare o del proxy: revisar `cf-connecting-ip`/XFF) y que una llamada directa al backend usa `CF-Connecting-IP` (origen CLOUDFLARE).
8. Llamada directa al backend con `X-Kelor-Cliente-Ip` y sin clave: no debe cambiar la IP registrada y debe aparecer el aviso limitado a una vez por minuto.
9. Despliegue: tras dos despliegues seguidos, `logs-tienda/` sigue existiendo y conserva los archivos (valida el `-skip`); la URL `/logs-tienda/acceso-tienda-AAAAMMDD.log` responde 404.
10. Procesos por pool: comprobar en IIS que el pool de la tienda corre con un solo proceso (sin web garden). Cada reciclaje reinicia los contadores del limitador.
11. Límites: 21 consultas de estado de pago con credencial inventada desde una IP (directo y vía BFF) → la 21.ª da `LIMITE_INTENTOS` y otra IP sigue funcionando; 6 aperturas de un enlace de WhatsApp con token erróneo → la 6.ª bloquea y el enlace correcto desde otra IP sigue valiendo (M-8).
12. Mis pedidos: el usuario de prueba ve el mismo número de pedidos que antes del cambio (HU-01 esc. 3; R-10).
13. Checkout: pago con Azul y contra entrega de prueba con sesión (HU-07 esc. 2; M-7).
14. Admin: pedidos web, detalle, facturación y asignación de delivery de 3 pedidos de prueba, iguales que antes (HU-10 esc. 2).
15. Tienda MVC antigua con una cuenta: "Mis órdenes", detalle y cupón vacíos, sin 500 ni excepción en la consola ni en el registro (HU-11 esc. 1).
16. Enlace de WhatsApp: uno de más de 30 días responde "enlace no válido"; uno vigente con pedido procesado no devuelve contacto.
17. Cloudflare: confirmar que los rangos por defecto de `IpClienteResolver` siguen vigentes (https://www.cloudflare.com/ips-v4 y ips-v6) o fijar `CLOUDFLARE_IP_RANGES`.

## 10. Pendientes que no entran en este veredicto

- `/fix` aparte de `AZUL_PAGO_CONFIRMAR_WEB` (comprobante completo y `diagnostic` hacia quien tenga los parámetros de Azul; Q-04, hoy recortado solo por el BFF).
- H-06: rutas BFF de evidencia y destino que llaman a un controlador `Pedidos` inexistente en la tienda.
- Códigos de pedido no secuenciales (P-07), teléfono en el `CustomOrderId` (P-08) y carritos `CT…` (P-06).

Proyecto: [[KOC]]


---

# Ronda 2 (correcciones de la revisión, 2026-11-02)

Entradas: [[Revisión - pedidos-acceso-por-cuenta]] y la sección "Ronda 2" de [[Entrega - backend ADR 017]]. Mismos worktrees, sin commit.

## Veredicto Ronda 2: APROBADO

0 bloqueantes, 0 mayores, 0 medios nuevos. Las correcciones M-2, M-3, m-1, m-2, m-3 (config), m-4, m-6, S-1 y S-6 hacen lo que dicen y no rompen nada. Quedan 3 menores nuevos (R2-m1 a R2-m3) y un punto de despliegue (secretos de 24 a 31 caracteres). QA-M1 y QA-M2 de la ronda 1 siguen igual: dependen de staging.

## 1. Cifras reales

| Check | Resultado |
|---|---|
| Backend `dotnet test` | **759 aprobadas, 0 falladas, 11 omitidas, 770 en total** (756 del dev + 3 míos en `QaRonda2Adr017Tests.cs`) |
| Escáner de secretos `-Modo arbol` | 0 hallazgos |
| Frontend `npm run lint` | 0 errores, los mismos 2 avisos preexistentes |
| Frontend `npm run typecheck` | 0 errores |
| Frontend `npm run test:ci` | 128 suites, **955 de 955 aprobadas** (941 del dev + 14 míos en `__tests__/server/rate-limit-ip-key-qa.test.ts`) |
| Frontend `npm run build` | compila; 33 de 33 páginas estáticas |
| Mis 9 tests de contrato de la ronda 1 (`QaContratoBffAdr017Tests.cs`) | 9 de 9 en verde |

## 2. Los tests nuevos fallan con el código de la ronda 1 (razonado, sin tocar el árbol)

El árbol no tiene commit de la ronda 1, así que no hay `git diff` contra ella. Lo razoné con el código de la ronda 1 que leí en la primera pasada (`IpClienteResolver.cs`, `SecretosConfig.cs`, `AlmacenIntentosMemoria`, `ArchivoRegistroAcceso.cs`). Un build de una copia de 1,9 GB no compensaba.

| Test de `Adr017Ronda2Tests.cs` | Con el código de la ronda 1 |
|---|---|
| Todo el archivo | No compila: usa `IpClienteResolver.BaseLimitador`, que no existía |
| `M2_DosDireccionesDelMismo64_...` | Falla: `ClaveLimitador` era `Hmac(ip)` sobre el texto, así que dos IPs del mismo /64 daban claves distintas |
| `M2_IPv4MapeadaEnIPv6_...` | Falla: `"::ffff:203.0.113.50"` y `"203.0.113.50"` daban claves distintas |
| `M3_ElMarcadorLiteralDelBff_...`, `M3_ElMarcadorDelTokenDePago_...`, `M3_ElMarcadorDelBff_NoAcreditaIpDeclarada`, `M3_NingunaClaveDeLaPlantilla...` | Fallan: `TryObtener` devolvía el marcador como valor válido |
| `M3_ElMinimoDelBffEs32` | Falla: la constante valía 24 |
| `M2b_ConElTopeLleno_...` y `M2b_ConTodoBloqueado_...` | Fallan: la ronda 1 expulsaba "las más antiguas" sin distinguir bloqueadas |
| `M4_LaClaveDelHmacEsHmacDelSecretoConLaEtiqueta` | Falla: la clave era el secreto sin derivar |
| `M3b_UnDirectorioRelativoQueNoSeLlamaLogsTienda_...` | Falla: se usaba el directorio relativo tal cual |
| `M2_64Distintos`, `M2_IPv4_Sigue...`, `M2_ElRegistroSigue...`, `M3_UnValorReal...`, `M2b_ElConteoEsExacto...`, `M3b_LogsTiendaRelativo...` | Pasarían: son de no regresión, no discriminan |

Los de frontend (`rate-limit` /64, `stripPagoEstadoFromCookieHeader`, `role` fijo) prueban funciones que no existían en la ronda 1.

## 3. Criterio /64 idéntico en backend y BFF

Escribí los mismos pares en los dos lados. Resultado: **todos coinciden**.

| Caso | Backend (`QaRonda2Adr017Tests`) | BFF (`rate-limit-ip-key-qa.test.ts`) |
|---|---|---|
| Mismo /64 con distinto final (`...:2::1` y `...:2:ffff:eeee:dddd:cccc`) | mismo grupo | mismo grupo |
| Mayúsculas y ceros explícitos (`2001:DB8:1:2::1` y `2001:db8:1:2:0:0:0:1`) | mismo grupo | mismo grupo |
| Corchetes `[2001:db8:1:2::1]` | mismo grupo (`IPAddress.TryParse` los admite) | mismo grupo |
| `::` y `0:0:0:0:0:0:0:0` | mismo grupo | mismo grupo |
| `::1` y `0:0:0:0:ffff:ffff:ffff:1` (mismo /64) | mismo grupo | mismo grupo |
| IPv4 mapeada con punto `::ffff:203.0.113.50` y `0:0:0:0:0:ffff:203.0.113.50` | igual que `203.0.113.50` | igual que `203.0.113.50` |
| IPv4 mapeada hexadecimal `::ffff:cb00:7132` | igual que `203.0.113.50` | igual que `203.0.113.50` |
| IPv4 `.50` frente a `::ffff:...51`; /64 distintos | grupos distintos | grupos distintos |
| Zona `%eth0` | **diverge** (R2-m2) | se recorta y agrupa |

La IP completa sigue viajando en `X-Kelor-Cliente-Ip` y `ClaveRegistro` usa la IP completa en el backend.

## 4. M-3: marcadores

- `SecretosConfig.cs`: rechaza `^__[A-Z0-9_]+__$` (tras `Trim`), lo registra una vez por clave sin incluir el valor (test `M3_ElMarcadorLiteralDelBff_...`).
- Plantilla `config/secretos-tienda.example.config`: las 10 claves con marcador de la plantilla (`DB_CONEXION`, `SMTP_FROM_EMAIL`, `SMTP_FROM_PASSWORD`, `CACHE_PURGE_TOKEN`, `JWT_SECRET`, las 3 `AZUL_AUTH_KEY*`, `PAGO_ESTADO_TOKEN_SECRET` y `BFF_CONFIANZA_SECRET`, más la de WhatsApp comentada) devuelven `false` en `TryObtener`; el test `M3_NingunaClaveDeLaPlantilla...` recorre el archivo con una expresión, así que cubre claves futuras.
- Sin regresión: un valor real en minúsculas (`__minuscula__`) o con guiones bajos a mitad (`a__B__`) se acepta; los 756 tests del dev y el escáner siguen en verde. Un secreto real que fuera exactamente `__MAYUSCULAS__` quedaría rechazado, caso irreal.
- Mínimo del BFF en 32: constante, rama de `Resolver` (`IpClienteResolver.cs` L70) y respaldo del HMAC (L320). El README y `.env.example` del frontend lo dicen (32, sin marcador). Plantilla de frontend `__LEGACY_BFF_TRUST_SECRET__`: Node la enviaría con 27 caracteres, y el backend la ignora por longitud y por marcador.

## 5. m-2: almacén bajo concurrencia y lleno de bloqueadas

- Código: bucle `TryGetValue/TryUpdate/TryAdd`, `Interlocked` para el conteo, y `HacerEspacio` bajo candado que expulsa solo entradas con `BloqueadoHasta <= ahora`.
- Mis tests (verdes):
  - 16 hilos, 20000 claves nuevas y tope 200 con 50 bloqueadas previas: las 50 siguen bloqueadas y el almacén no pasa de `tope + 16`.
  - Almacén lleno de bloqueadas y 5000 claves nuevas en paralelo: `Cantidad` se queda en el tope y ninguna bloqueada se pierde.
- Tests del dev: conteo exacto de 500 claves con 2000 escrituras en paralelo.
- Límite conocido (R2-m3): con el almacén lleno de bloqueadas, la clave nueva no se registra (falla abierto para esa clave). Requiere 50.000 IPs bloqueadas a la vez, y las bloqueadas expiran solas.

## 6. Revisiones del frontend

- **S-1:** `stripPagoEstadoFromCookieHeader` filtra por nombre exacto del par y conserva el resto. Se aplica en status (L113 y L261), prepare (L149) y confirm (L219 y L243). Las otras rutas BFF no reciben esa cookie por su `Path=/api/payments/azul`.
- **S-6:** `<section role="status" aria-live="polite">` fijo y un `<div role="alert">` hijo solo en el estado de error. Nunca cambia el rol del contenedor.
- **m-1:** README con "Versionado (SemVer)" (versión 1.4.0, fuente `package.json`, política, contrato, orden, historial); la línea de ADR 016 ya dice "Dato histórico de la versión 1.3.0". Cierra QA-m1 de la ronda 1.
- **`rateLimitIpKey`** aplicada en login, refresh, prepare, status, confirm y downtime-notify (los 6 límites).

## 7. Los 2 tests ajustados por el dev

`Ip_LaClaveDelBff_ExigeVeinticuatroCaracteresOMas` y `Contrato_Cabeceras_...` ahora usan 31 y 32 y `LongitudMinimaConfianza == 32`. Es el ajuste correcto: 31 no acredita (cae a la conexión) y 32 sí; no se debilitó ninguna aserción. Los otros 7 de contrato no cambiaron.

## 8. Hallazgos nuevos

| ID | Sev. | Hallazgo | Ubicación |
|---|---|---|---|
| R2-m1 | Menor | `rateLimitIpKey` devuelve la IP sin agrupar si algún grupo no es hexadecimal puro (por ejemplo `64:ff9b::1.2.3.4`, cola con puntos que no es `::ffff:`), mientras el backend sí la agrupa por /64. Acepta además entradas mal formadas como `1::2::3`. Cloudflare no envía esas formas, así que el impacto práctico es nulo. | `frontend/src/server/rate-limit.ts` (`rateLimitIpKey`) |
| R2-m2 | Menor | Una IP con zona (`fe80::1%eth0`) pasa `isIP` en Node y viaja al backend, que la rechaza (`NormalizarIp`) y usa la IP de la conexión (la del servidor Next). Solo ocurriría con clientes con zona en la cabecera, que no llegan por Internet. | `legacy-upstream.ts` L120-135 y `IpClienteResolver.cs` `NormalizarIp` |
| R2-m3 | Menor | Almacén con tope blando (el exceso es de a lo sumo el número de hilos) y sin registro de claves nuevas si todo está bloqueado. Documentado en el código. | `CapaNegocio/Limites/AlmacenIntentosMemoria.cs` |

## 9. Añadidos al checklist de staging (ronda 2)

18. Confirmar que el `BFF_CONFIANZA_SECRET` de staging tiene 32 caracteres o más y que `LEGACY_BFF_TRUST_SECRET` es el mismo valor. Con 24 a 31 el backend deja de acreditar la IP sin avisar de forma visible: busca en el registro el aviso de cabeceras sin clave válida.
19. Comprobar que el archivo externo de secretos no conserva ningún `__X__` sin sustituir: el registro de errores de configuración mostrará "conserva el marcador" con el nombre de la clave (sin valor). Una clave que antes funcionaba "por casualidad" con un marcador ahora falla.
20. Los hashes `ip=` y `codigoHash=` de `logs-tienda` cambian con esta ronda (clave derivada, m-4): no los correlaciones con los de antes del despliegue.
21. Si se define `ACCESO_LOG_DIRECTORIO` relativo distinto de `logs-tienda`, se ignora y se escribe en `logs-tienda` con aviso.


---

# Ronda 3 (R2-r1, 2026-11-02)

Solo el hallazgo R2-r1 de la revisión: carrera entre `LimpiarCaducadas`/`HacerEspacio` y el bloqueo de una clave. Cambios en `worktrees/backend-pedidos`, sin commit.

## Veredicto Ronda 3: APROBADO

0 hallazgos nuevos. El borrado por par clave-valor cierra la carrera y conserva el conteo exacto.

## Cifras reales

| Check | Resultado |
|---|---|
| Backend `dotnet test` | **761 aprobadas, 0 falladas, 11 omitidas (`Real_*`), 772 en total** (759 de la ronda 2 + 2 pruebas nuevas de `AlmacenIntentosCarreraTests.cs`) |
| Escáner de secretos `-Modo arbol` | 0 hallazgos |
| Frontend | sin cambios en esta ronda; no se repitió (ronda 2: lint 0 errores, typecheck 0, 955 de 955, build 33 de 33) |

## Comprobaciones

1. **Igualdad del par por referencia sobre una entrada inmutable.** `((ICollection<KeyValuePair<string, EntradaIntentos>>)_entradas).Remove(par)` compara el valor con `EqualityComparer<EntradaIntentos>.Default`. La clase no sobrescribe `Equals` ni `GetHashCode`, así que la comparación es por referencia. Las cuatro propiedades tienen `private set` y solo se asignan en el constructor; no hay ninguna asignación a `Fallos`, `VentanaInicio`, `BloqueadoHasta` ni `Expira` fuera de él (grep en `CapaNegocio` y `CapaPresentacionTienda`). `LimitadorIntentos.RegistrarFallo` devuelve siempre una instancia nueva o la `actual` sin tocarla. Ningún camino muta una entrada en sitio, por lo que un `TryUpdate` concurrente cambia la referencia y el `Remove` del par obsoleto falla.
2. **Seam.** `internal static Action<string> AntesDeQuitar` no tiene inicializador, o sea que es `null` en producción, y `Quitar` solo lo invoca si no es `null`. Las dos pruebas se auto-limpian dentro del gancho y `[TestCleanup]` lo vuelve a poner a `null`. El único uso fuera de la clase está en `AlmacenIntentosCarreraTests.cs`.
3. **Conteo exacto.** `_cantidad` se decrementa solo si `Remove(par)` devuelve `true`. `Actualizar` incrementa solo cuando `TryAdd` tiene éxito. La prueba `HacerEspacio_...` comprueba `Cantidad == 1` tras el intento de expulsión, y mis pruebas de concurrencia de la ronda 2 (`QaRonda2Adr017Tests.cs`: 16 hilos con tope y bloqueadas, almacén lleno de bloqueadas) siguen en verde dentro de las 761.
4. **Las 2 pruebas nuevas** son deterministas (el gancho simula el `TryUpdate` entre la copia y el borrado). Con el borrado por llave de la ronda 2, `TryRemove(llave)` habría eliminado la entrada ya bloqueada y las dos fallarían (razonado: es el mecanismo exacto del hallazgo; no ejecutado contra el código anterior).

Sin hallazgos nuevos. R2-m3 (tope blando y falla abierto con el almacén lleno de bloqueadas) sigue igual y documentado.
