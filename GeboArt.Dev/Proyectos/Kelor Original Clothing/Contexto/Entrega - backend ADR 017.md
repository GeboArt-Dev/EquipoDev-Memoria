---
tags: [kelor, entrega]
tipo: entrega
proyecto: "Kelor Original Clothing"
fecha: 2026-11-02
estado: pendiente de QA y reviewer
---

# Entrega: backend del ADR 017 (pedidos con acceso por cuenta)

- Proyecto: [[KOC]]
- ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]] (sección 13 manda sobre la 12). Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - pedidos-acceso-por-cuenta|Spec - pedidos-acceso-por-cuenta]].
- Repo y rama: `backend/` (worktree `worktrees/backend-pedidos`), rama `feature/pedidos-acceso-por-cuenta` desde `origin/development` 4eda838. Sin commit ni push. Versión del README: 2.0.0.
- Sin cambios de BD (verificado: el SP de `PEDIDOS_PEDIDO_BUSCAR_WEB` devuelve `CLIENTE_ID` como código y `CLIENTE` como nombre; `APP_CLIENTE_WHATSAPP_CONTACTO` ya trae `FECHA_REGISTRO` y `ACTIVO`).

## Tareas hechas

B-01 a B-13 del ADR. B-12: `AZUL_PAGO_CONFIRMAR_WEB` no se tocó (el diff del controlador no entra en ese método) y sus pruebas existentes siguen en verde.

## Evidencia

- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 730 aprobadas, 0 falladas, 11 omitidas (las `Real_*` que necesitan BD; las mismas 11 de antes). Línea base antes del cambio: 567 aprobadas, 11 omitidas. Pruebas nuevas: 163.
- Build Debug y Release del proyecto de pruebas (compila Datos, Entidad, Negocio y Tienda): 0 errores.
- Escáner de secretos (`-Modo arbol`): 0 hallazgos, con 14 excepciones nuevas en `.secretscan-allow` (constantes con nombre de clave o motivo y valores ficticios de pruebas, cada una con su hash).
- Límites de la verificación: no se probó contra IIS, staging ni Azul. El `-skip` de msdeploy para `logs-tienda` no se ejecutó. No se comprobó en staging el número de procesos por pool ni qué cabecera de IP llega (parte de B-11).

## Pendiente para el dueño y QA

- Antes de desplegar: crear `BFF_CONFIANZA_SECRET` y `PAGO_ESTADO_TOKEN_SECRET` en el archivo externo de secretos y `LEGACY_BFF_TRUST_SECRET` (mismo valor que el primero) en el frontend.
- Puerta de despliegue Q-08: confirmar consumidores externos (Cloudflare o logs W3C de IIS).
- Comprobar en staging la ruta `logs-tienda` (escritura y que el despliegue no la borre) y el número de procesos por pool.
- H-06 (rutas BFF de evidencia y destino que llaman a un controlador `Pedidos` inexistente en la tienda) y el `/fix` de `AZUL_PAGO_CONFIRMAR_WEB` (Q-04) siguen fuera de esta entrega.

## Ronda 2 (correcciones de la revisión, 2026-11-02)

Worktree `worktrees/backend-pedidos`, sin commit ni push. M-1 y M-4 quedan en Pendientes; m-5, m-7, m-8 y las sugerencias no se tocaron.

| Hallazgo | Cambio | Archivo |
|---|---|---|
| M-2 | La clave del limitador agrupa IPv6 por su /64 (4 primeros hextetos); IPv4 igual; IPv4 mapeada como IPv4. `ClaveRegistro` sigue con la IP completa. | `CapaPresentacionTienda/Infrastructure/IpClienteResolver.cs` |
| M-3 | `SecretosConfig.TryObtener` rechaza `^__[A-Z0-9_]+__$` como faltante y lo registra una vez por clave, sin el valor. `LongitudMinimaConfianza` pasa de 24 a 32. Ningún test ni config de desarrollo dependía de un marcador. | `CapaDatos/Secretos/SecretosConfig.cs`, `IpClienteResolver.cs` |
| m-2 | Se expulsan primero las entradas no bloqueadas por `Expira`; las bloqueadas no se expulsan nunca (si todo está bloqueado y lleno, la clave nueva no se registra). Conteo con `Interlocked`; `Actualizar` pasa a bucle `TryGetValue/TryUpdate/TryAdd`. | `CapaNegocio/Limites/AlmacenIntentosMemoria.cs` |
| m-4 | Clave HMAC de las IP = `HMAC(secreto, "kelor:ip-clave:v1")`, también con el respaldo de `JWT_SECRET`. | `IpClienteResolver.cs` |
| m-6 | Línea en el README. | `README.md` |
| m-3 (config) | `ACCESO_LOG_DIRECTORIO` relativo distinto de `logs-tienda` se ignora, se usa `logs-tienda` y se deja un aviso (Trace). Documentado. El resumen por minuto al llegar al tope (parte de registro) NO se hizo. | `CapaPresentacionTienda/Infrastructure/ArchivoRegistroAcceso.cs`, `README.md` |

Efectos a vigilar:
- Cambia la clave HMAC de las IP, así que los hashes del registro de antes de esta ronda no se correlacionan con los nuevos.
- El BFF necesita `LEGACY_BFF_TRUST_SECRET` de 32 caracteres o más (el README del frontend aún dice 24: lo corrige la rama del frontend).
- Una plantilla con `__BFF_CONFIANZA_SECRET__` sin sustituir deja de acreditar IPs.

Evidencia: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 756 aprobadas, 0 falladas, 11 omitidas (antes 739 y 11; 17 pruebas nuevas en `Adr017Ronda2Tests.cs`). Build Release: 0 errores. Escáner `-Modo arbol`: 0 hallazgos (2 excepciones nuevas en `.secretscan-allow`, con hash). Se ajustaron dos pruebas de `QaContratoBffAdr017Tests.cs` al mínimo de 32.

## Ronda 3 (R2-r1, 2026-11-02)

Worktree `worktrees/backend-pedidos`, rama `feature/pedidos-acceso-por-cuenta`, sin commit ni push.

**RCA**
- `LimpiarCaducadas` y `HacerEspacio` evalúan una copia (`ToArray()`) y luego llamaban a `Quitar(llave)` con `TryRemove(llave)`, que borra sea cual sea el valor actual.
- Si entre la copia y el borrado otro hilo registraba el fallo que bloquea la clave (`TryUpdate`), el borrado eliminaba la entrada ya bloqueada.
- Se perdía el bloqueo y se rompía la garantía "una clave bloqueada nunca se expulsa".
- Causa: borrado por llave en lugar de por llave y valor.

**Parche** (`CapaNegocio/Limites/AlmacenIntentosMemoria.cs`)
- `Quitar` recibe el `KeyValuePair` evaluado y usa `((ICollection<KeyValuePair<string, EntradaIntentos>>)_entradas).Remove(par)`, atómico por valor (la entrada es un objeto inmutable, la comparación es por referencia). Si el valor cambió, no borra.
- `_cantidad` se decrementa con `Interlocked.Decrement` solo si el borrado tuvo éxito. Los dos llamadores pasan `par`.
- Seam interno `internal static Action<string> AntesDeQuitar` (se invoca entre la copia y el borrado; `null` en producción).

**Test** (`tests/KelorMVC.Tests/Services/AlmacenIntentosCarreraTests.cs`, 2 pruebas deterministas, sin hilos)
- `LimpiarCaducadas_ClaveQueSeBloqueaTrasLaCopia_NoSeExpulsa`: el hook bloquea la clave caducada antes del borrado; espera 0 quitadas, clave presente y bloqueada, `Cantidad == 1`.
- `HacerEspacio_ClaveQueSeBloqueaTrasLaCopia_NoSeExpulsaYElConteoEsExacto`: almacén lleno (tope 1), el hook bloquea la clave; espera clave bloqueada intacta, clave nueva no registrada, `Cantidad == 1`.

**Evidencia de fallo previo**: con solo el seam y los tests (borrado por llave) fallaron las 2: `Assert.AreEqual failed. Expected:<0>. Actual:<1>` y `La clave bloqueada fue expulsada.`. Con el parche pasan.

**Cifras**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 761 aprobadas, 0 falladas, 11 omitidas (antes 759 y 11; +2 pruebas). Escáner `tools/secretos/escanear-secretos.ps1 -Modo arbol`: 0 hallazgos.
