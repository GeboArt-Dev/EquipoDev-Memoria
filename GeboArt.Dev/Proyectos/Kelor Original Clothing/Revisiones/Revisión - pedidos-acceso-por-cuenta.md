---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: APROBADO
fecha: 2026-11-02
---
# Revisión: pedidos y estado de pago con acceso por cuenta (ADR 017)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]] · Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - pedidos-acceso-por-cuenta|Spec - pedidos-acceso-por-cuenta]] (8 bis) · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]] (manda la sección 13) · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - pedidos-acceso-por-cuenta|QA - pedidos-acceso-por-cuenta]] · Entrega: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Entrega - backend ADR 017|Entrega - backend ADR 017]]

> El orquestador guarda esta nota con el contenido del code-reviewer, que trabaja en solo lectura.

## Veredicto: APROBADO

- **0 bloqueantes**, 4 mayores, 8 menores y 6 sugerencias.
- Los mayores no bloquean el merge a `development` y staging, pero son **puerta de producción**: tienen que estar resueltos o verificados antes de desplegar el backend 2.0.0 en producción.
- Se recomienda corregir M-3 en esta rama antes del paso 0 del despliegue.

## Evidencia

- Rama `feature/pedidos-acceso-por-cuenta`, sin commit. Revisada con `git diff origin/development` y `git status`, incluidos los archivos sin seguimiento, en `worktrees/backend-pedidos` (16 modificados y 23 nuevos) y `worktrees/frontend-pedidos` (23 modificados y 16 nuevos).
- `dotnet test`, ejecutado por el reviewer: 739 aprobadas, 0 falladas, 11 omitidas (`Real_*`, necesitan BD). Coincide con QA.
- Jest de las 7 suites nuevas, ejecutado por el reviewer: 48/48. La suite completa, según QA: 930/930.
- Límites de la revisión:
  - Los SP de E-1 y E-2 no están en `DataBaseMs`; solo se verificó que la capa de datos los llama con `CODIGO` parametrizado.
  - Sin acceso a staging, IIS, Cloudflare ni Azul.

## Puntos revisados

### 1. Autorización
- **Verbos y lecturas crudas:**
  - E-2 y E-5 quedan solo en `[HttpPost]`.
  - Desaparecen las lecturas `Request[...]` crudas de E-2 y E-5.
  - En E-7 el `Request[...]` sigue, pero es inocuo, porque `ClienteEfectivoCatalogo` exige ser el propietario.
- **Alias y rutas:** no hay `ActionName` y `RouteConfig` solo añade rutas `api/public/*`.
- **Query string:** `ConsultaSegura` bloquea los 10 nombres sin distinguir mayúsculas, en E-1 a E-6, E-8 y bonos.
- **Identidad:**
  - El `sub` sale solo del JWT de acceso validado.
  - E-8 ya no lee la cookie `CLIENTE_ID` ni `CLIENTE_ID`, `CustomOrderId` o `IDEMPOTENCY_KEY` del request.
  - `APP_PAGO_INTENT_WEB_BUSCAR(orderNumber, "")` desactiva la rama `CUSTOM_ORDER_ID`.
- **Doble validación:**
  - Se valida el `CLIENTE_ID` del request y se filtra cada fila (`EsPropietario`; `CartAccountGuard.Allows` en E-6).
  - E-2 autoriza el código antes de buscar productos.
- **Ajeno = inexistente:** en E-1 y E-2 se responde `{data:[]}`; E-8 responde `NO_DISPONIBLE` con el mismo coste.
- **Otros llamadores de los `CN_*`:** son métodos privados sin entrada directa, y el admin usa la capa de negocio. Camino alternativo fuera del ADR: M-4.

### 2. Criptografía
- **Credencial de estado de pago:**
  - Formato `^v1\.[0-9]{10}\.[A-Za-z0-9_-]{43}\z`, idéntico en el BFF.
  - `exp` dentro de `ahora`…`ahora + 3600 + 60`.
  - HMAC-SHA256 con prefijo propio, ligado al `ORDER_NUMBER`.
  - Comparación en tiempo constante.
- **Clave:**
  - Dedicada (32 caracteres o más) o derivada de `JWT_SECRET` con etiqueta propia, con aviso en el log.
  - Falla cerrado.
- **Token de WhatsApp:**
  - `FixedTimeEquals`, con comparación contra un código ficticio si el carrito no existe.
  - Vigencia de 30 días (rango 1-90).
  - Un token en la query responde `TOKEN_INVALIDO`.
  - Límite por IP, sin bloquear por código (Q-01).

### 3. IP y límites
- **Backend:**
  - Orden de confianza: BFF con clave de 24 caracteres o más → `CF-Connecting-IP` solo desde los 22 CIDR de Cloudflare → `UserHostAddress`.
  - Sin clave válida, se registra un aviso como mucho una vez por minuto.
- **Frontend:**
  - `readClientIp` usa `cf-connecting-ip` y, si falta, la última entrada de XFF.
  - `withTrustHeaders` borra las cabeceras previas y valida la IP con `isIP`.
  - El proxy no reenvía `x-kelor-*`.

### 4. Limitador en memoria
- **Concurrencia:** `AddOrUpdate` con función pura y test de 100 hilos.
- **Crecimiento acotado:**
  - Solo los fallos crean claves.
  - Tope de 50.000 claves, limpieza cada 1.000 escrituras, unos 10 MB en el peor caso.
- No usa `HttpRuntime.Cache`. Ver m-2.

### 5. Registro de accesos (B-13)
- **Sin datos personales:** listas cerradas, y `ip`/`codigoHash` solo en hexadecimal de un HMAC truncado.
- **Ubicación y protección:** `logs-tienda/`, con `hiddenSegments` (`Web.config` L135-143) y `-skip` en los dos jobs del workflow (L340, L419).
- **Rotación y retención:** un archivo diario, 5 MB por día, 30 días. Ver m-3.

### 6. Frontend
- **Cookie `kelor_pago_estado`:**
  - `HttpOnly; Secure; SameSite=Lax; Path=/api/payments/azul; Max-Age=3600`.
  - Se retira de `data.control` y de `diagnostic.control`.
  - Nunca va en la URL. Ver S-1.
- **F-03:** sin sesión propietaria, `confirm` responde recortado, con `diagnostic: null` y `no-store`.
- **Checkout y retorno:** con la sesión propietaria nada cambia. El timeout y el retorno sin `clienteId` pasan a `status`.
- **WCAG AA:**
  - `role="status"`/`alert` con `aria-live`, `aria-busy`, `h2` y CTA de 44 px como mínimo.
  - Sin regresiones detectadas.

### 7 y 8. Calidad, README y SemVer
- Las 14 excepciones nuevas de `.secretscan-allow` son legítimas y van ligadas a su hash.
- Backend 2.0.0, con la excepción 1.3.1 documentada; frontend 1.4.0.
- Ver m-1, m-8 y S-2 a S-5.

## Hallazgos

| ID | Severidad | Ubicación | Hallazgo | Solución |
|---|---|---|---|---|
| M-1 (QA-M1) | Mayor (puerta de producción; checklist de staging para el merge a `development`) | `frontend/src/server/rate-limit.ts:48-54`; `frontend/src/server/legacy-upstream.ts:135-147` | `readClientIp` acepta `cf-connecting-ip` venga de donde venga. Si el origen IIS de Next se alcanza sin pasar por Cloudflare, se pueden rotar IPs falsas para esquivar los límites de P-05, o fijar la IP de una víctima para bloquearla. La confidencialidad no se ve afectada. | Preferente: una Transform Rule de Cloudflare que fije `X-Kelor-Origen: <secreto>`, más la variable `CF_ORIGIN_SECRET`. `readClientIp` solo usa `cf-connecting-ip` si esa cabecera coincide (`timingSafeEqual`); si no, usa la clave fija `origen-no-cf` y no envía `X-Kelor-Cliente-Ip`. Complemento: `ipSecurity` con los rangos de Cloudflare. Documentar en el README. Lo decide el punto 6 de la checklist de QA. |
| M-2 | Mayor (puerta de producción) | `backend/CapaPresentacionTienda/Infrastructure/IpClienteResolver.cs:101-104`, `:145-172`; `frontend/src/server/rate-limit.ts:48` | La clave del limitador es la IPv6 completa. Con un /64 se pueden rotar 2^64 direcciones pasando legítimamente por Cloudflare, y los límites dejan de servir. | Normalizar IPv6 al prefijo /64 en el backend y en las claves del BFF. Tests: mismo /64 da la misma clave; /64 distintos dan claves distintas. |
| M-3 | Mayor (corregir antes del paso 0; recomendado en esta rama) | `backend/config/secretos-tienda.example.config:18`; `IpClienteResolver.cs:69-71`, `:263-267` | El marcador `__BFF_CONFIANZA_SECRET__` mide 24 caracteres y pasa el mínimo. `SecretosConfig.TryObtener` no rechaza los marcadores, así que cualquiera acreditaría una IP con un valor publicado en el repo. | Rechazar `^__[A-Z0-9_]+__$` en `SecretosConfig.TryObtener` para todas las claves y registrar la falta. Subir el mínimo de `BFF_CONFIANZA_SECRET` a 32. Test con el marcador literal. |
| M-4 | Mayor (preexistente y fuera del ADR; `/fix` prioritario antes de producción) | `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:4553-4640` | `CLIENTE_REVIEW_INVITACION_ESTADO_WEB` y `CLIENTE_NOTIFICACION_EVENTO_CONSULTA_WEB` devuelven `PEDIDO_CODIGO`, `CORREO`, eventos y estados de cualquier `CLIENTE_ID` sin sesión. `…_MARCAR_LEIDA_WEB`, `…_MARCAR_TODAS_LEIDAS_WEB` y `…_ELIMINAR_WEB` modifican las notificaciones de otra cuenta. | `/fix` que aplique `PedidoAccesoPolicy.EvaluarListado` + `DenegacionCanonica` + `ConsultaSegura` a los 5 endpoints. Matizar la frase del README. |
| m-1 (QA-m1) | Menor | `frontend/README.md:290`, `:347` | Hay dos líneas "Versión actual" con órdenes de despliegue contrarios, y falta una sección de SemVer completa. | Dejar L290 como dato histórico y crear una sola sección "Versionado (SemVer)". |
| m-2 | Menor | `backend/CapaNegocio/Limites/AlmacenIntentosMemoria.cs:69`, `:104-126` | Al llenarse el almacén se expulsan primero las entradas bloqueadas, así que un atacante puede borrar su bloqueo. `_entradas.Count` toma todos los candados en cada escritura. | Expulsar primero las no bloqueadas, por `Expira`. Conteo con `Interlocked`. Test con el tope lleno. |
| m-3 | Menor | `backend/CapaPresentacionTienda/Infrastructure/ArchivoRegistroAcceso.cs:85-117` | Un atacante puede llenar el tope de 5 MB al día y dejar ciego el registro. Un `ACCESO_LOG_DIRECTORIO` relativo con otro nombre queda fuera de `hiddenSegments` y del `-skip`. | Al llegar al tope, escribir un resumen por minuto. Validar o documentar `ACCESO_LOG_DIRECTORIO`. |
| m-4 | Menor | `backend/CapaPresentacionTienda/Infrastructure/IpClienteResolver.cs:285-304` | La clave del HMAC de las IP es `BFF_CONFIANZA_SECRET` en bruto y su salida va al log. | Derivarla como `HMAC(secreto, "kelor:ip-clave:v1")`. |
| m-5 | Menor | `backend/CapaNegocio/PedidoAccesoPolicy.cs:262-285` | `ClaveCuenta` reduce a dígitos los códigos de 6 dígitos o más, así que dos fichas que solo difieran en letras serían la misma cuenta (R-10). | El dueño hace un `SELECT` de solo lectura de colisiones en staging. |
| m-6 (QA-m2) | Menor (aceptado) | `backend/.../TiendaController.cs:2599-2690` | E-2 ya no resuelve `CT…` directo. | Una línea en el README del backend. |
| m-7 (QA-m3) | Menor (aceptado) | `backend/.../EstadoPagoConsulta.cs:54-58` | Un propietario detrás de una IP bloqueada (CGNAT) espera 10 min. | Vigilarlo; M-2 lo reduce en IPv6. |
| m-8 | Menor | `backend/.../TiendaController.cs:1658-1672`, `:2694-2708` | E-6 y bonos repiten la guarda; el mapeo de E-2 está duplicado. | `DenegarQuery(endpoint)` y `MapearOrdenProducto`. |
| S-1 | Sugerencia | `frontend/app/api/payments/azul/{status,prepare,confirm}/route.ts` | La credencial viaja en la cabecera `Cookie` reenviada al backend. | Quitar `kelor_pago_estado` de la cookie reenviada. |
| S-2 | Sugerencia | `frontend/components/cart/CartCheckoutView.tsx` | Los efectos del retorno siguen en el componente gigante. | Hook `usePaymentReturnStatus` (deuda). |
| S-3 | Sugerencia | `backend/.../TiendaController.cs:54-66` | Hay seams `static` mutables. | `[DoNotParallelize]` o un `IDisposable` de restauración. |
| S-4 | Sugerencia | `backend/tools/secretos/reglas.psd1:33` | 9 de las 14 excepciones son nombres de clave. | Que S03 ignore los valores iguales a un nombre de clave conocido. |
| S-5 | Sugerencia | `backend/.../IpClienteResolver.cs:44-51` | Los rangos de Cloudflare están fijos en el código. | Revisar `CLOUDFLARE_IP_RANGES` cada semestre. |
| S-6 | Sugerencia | `frontend/components/cart/PaymentReturnStatus.tsx:59-62` | El `role` cambia de `status` a `alert` sobre el mismo nodo. | `role="status"` fijo y un hijo con `role="alert"`. |

## Condiciones antes de producción (además de la checklist de QA)
1. M-1 decidido con el punto 6 de la checklist de QA.
2. M-2 y M-3 corregidos y con tests.
3. M-4 con su `/fix` abierto o registrado en Pendientes con decisión del dueño.
4. Q-08 (consumidores externos) confirmado.

## Ronda 2 (2026-11-02): APROBADO

Entradas: sección "Ronda 2" de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - pedidos-acceso-por-cuenta|QA]] (APROBADO, R2-m1 a R2-m3) y de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Entrega - backend ADR 017|Entrega - backend ADR 017]].

- 0 bloqueantes y 0 mayores nuevos. De los 9 puntos revisados, 8 quedan resueltos y S-6 en parte. M-1 y M-4 siguen como puerta de producción.
- Evidencia:
  - backend: `dotnet test` 759/0/11, ejecutado por el reviewer;
  - frontend: suites de server, api y `PaymentReturnStatus`, 169/169, ejecutadas por el reviewer; suite completa 955/955 según QA;
  - `.secretscan-allow`: 2 entradas nuevas, legítimas.

### Estado de la ronda 1
| ID | Estado | Comprobación |
|---|---|---|
| M-2 | Resuelto | `IpClienteResolver.cs:105-129` (`BaseLimitador` /64, IPv4 mapeada como IPv4; `ClaveRegistro` con la IP completa); `rate-limit.ts:61-88` en los 6 límites del BFF. Backend y BFF agrupan igual. |
| M-3 | Resuelto | `SecretosConfig.TryObtener` rechaza los marcadores para todas las claves y lo registra sin el valor; mínimo de 32 caracteres (L70, L320). La documentación del frontend está alineada. |
| m-1 | Resuelto | `frontend/README.md:7-14`: sección SemVer única; L299 queda como dato histórico. |
| m-2 | Resuelto (ver R2-r1) | `AlmacenIntentosMemoria.cs:71-101` y `:130-156`. |
| m-3 (configuración) | Resuelto (ver R2-r3) | `ArchivoRegistroAcceso.cs:73-82`. El resumen por minuto sigue abierto. |
| m-4 | Resuelto | `IpClienteResolver.cs:310-337`. |
| m-6 | Resuelto | `backend/README.md:28`. |
| S-1 | Resuelto | `pago-estado-cookie.ts:53-59`, aplicado en status, prepare y confirm. |
| S-6 | Parcial | El mismo nodo cambia `role` a `alert` (ver R2-s1). No es una regresión. |

### Hallazgos nuevos
| ID | Severidad | Ubicación | Hallazgo | Solución |
|---|---|---|---|---|
| R2-r1 | Menor | `AlmacenIntentosMemoria.cs:107-109`, `:117-126`, `:146-152` | `TryRemove(llave)` sobre una copia puede borrar una clave que otro hilo acaba de bloquear (ventana estrecha). | Borrar por par clave-valor (`ICollection<KeyValuePair>.Remove`), con un test de reloj. |
| R2-r2 | Menor | `IpClienteResolver.cs:288-292`, `:70` | Con un secreto de 24 a 31 caracteres solo sale el aviso genérico, que no dice la causa. | Avisar una vez por proceso de que la longitud es menor de 32, solo con el nombre de la clave. |
| R2-r3 | Menor | `ArchivoRegistroAcceso.cs:74-77` | Una ruta absoluta dentro del sitio con otro nombre queda fuera de `hiddenSegments` y del `-skip`. | Aplicar la misma regla que a las relativas, o documentarlo. |
| R2-m1 | Menor (aceptado) | `rate-limit.ts:61-88` | Formas IPv6 raras quedan sin agrupar. | Opcional: `isIP` y clave `"invalid"`. |
| R2-m2 | Menor (aceptado) | `legacy-upstream.ts`; `NormalizarIp` | Una IP con zona `%` pasa en Node pero el backend la rechaza. | Opcional: recortar `%…` en el BFF. |
| R2-m3 | Menor (aceptado) | `AlmacenIntentosMemoria.cs:85-94` | Tope blando y falla abierto si todo está bloqueado. | Aceptado; documentado. |
| R2-s1 | Sugerencia | `PaymentReturnStatus.tsx:66` | Cierre completo de S-6. | Montar un nodo nuevo con `role="alert"` (con `key`). |
| R2-s2 | Sugerencia | Checklist de staging | Los hashes del registro cambian con m-4. | Anotar la fecha de despliegue de la ronda 2. |

Sigue abierto de la ronda 1: M-1 y M-4 (puerta de producción, en Pendientes), m-3 (resumen por minuto), m-5, m-7, m-8 y S-2 a S-5.

## Ronda 3 (2026-11-02, R2-r1): APROBADO

Entradas: sección "Ronda 3" de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - pedidos-acceso-por-cuenta|QA]] (APROBADO, sin hallazgos) y "Ronda 3 (R2-r1)" de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Entrega - backend ADR 017|Entrega - backend ADR 017]]. Sin commit.

- Resultado: 0 bloqueantes, 0 mayores y 0 menores nuevos.
- `dotnet test`, ejecutado por el reviewer: 761/0/11 (772 en total).
- Escáner de secretos sin hallazgos, según el dev.

| ID | Estado | Comprobación |
|---|---|---|
| R2-r1 | Resuelto | `AlmacenIntentosMemoria.cs`, `Quitar(KeyValuePair)`: borrado atómico por valor con `ICollection<KeyValuePair>.Remove` (`EntradaIntentos` es inmutable y no redefine `Equals`). `Interlocked.Decrement` solo si el borrado tiene éxito. Lo usan `LimpiarCaducadas` y `HacerEspacio`. |
| Test de regresión | Válido | `AlmacenIntentosCarreraTests.cs`: 2 casos deterministas con `AntesDeQuitar`. Fallaban con `TryRemove(llave)`. |
| Seam `AntesDeQuitar` | Aceptado | `internal static`, solo para tests; `null` en producción y restaurado en `[TestCleanup]`. |

Siguen abiertos: M-1 y M-4 (puerta de producción), m-3 (resumen por minuto), m-5, m-7, m-8, R2-r2, R2-r3, R2-m1 a R2-m3 y las sugerencias.

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]]
