---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# Revisión: fix `CLIENTE_ELIMINAR_TIENDA_WEB` sin sesión

Fecha: 2026-11-03. **Veredicto: APROBADO** (0 bloqueantes, 0 mayores; 2 menores de documentación y 3 sugerencias). Nota guardada por el orquestador, porque el code-reviewer trabaja en solo lectura.

Enlaces:
- Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - eliminar-cliente-sin-sesion|Fix - eliminar-cliente-sin-sesion]]
- QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-eliminar-cliente-sin-sesion|QA - fix-eliminar-cliente-sin-sesion]] (APROBADO)
- Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Contexto - produccion sin frontend Next|Contexto - produccion sin frontend Next]]
- Proyecto: [[KOC]]

Código revisado: worktree `worktrees/backend-eliminar`, rama `fix/eliminar-cliente-sin-sesion`, desde d16f54f. 7 archivos, +42/-72.

## Evidencia
| Comprobación | Resultado |
|---|---|
| `git diff` | leído completo |
| `dotnet test --filter ClienteEndpointsRecuperacionHeredadosTests` | 15/15 |
| Suite completa y escáner | cifras de QA (788/0/11; 0 hallazgos) |
| `SendEmail_ACTIVACION_CLIENTE` (`ClienteController.cs:4945-4975`) y `CD_Clientes.CLIENTE_ACTIVACION_TOKEN_CREAR_WEB` (`CD_Clientes.cs:2390-2490`) | ver el punto 2 |

## 1. Seguridad
- **Acción:** `ClienteController.cs:2696` pasa de `[HttpPost]` a `[NonAction]`. No hay `ActionName`, alias ni otro controlador que la reexponga, así que el `DELETE FROM CLIENTE` del SP deja de ser alcanzable por HTTP. Un test lo comprueba por reflexión.
- **Vías cerradas:** las tres del RCA. Ya no se pueden borrar fichas pendientes ajenas (DoS del registro), el mensaje del endpoint ya no sirve para saber qué teléfonos existen, y se corta la cadena de toma (borrar la ficha, registrar el teléfono con otro correo y activarlo).
- **Tienda MVC:** los layouts dejan de registrar la URL y los dos `Clientes.js` sustituyen el `$.ajax` por un `swal`. De paso desaparece un error previo: el manejador `error` usaba una variable `data` que no existía.
- **Capas `CN_` y `CD_` y SP:** se conservan, pero sin ningún uso HTTP.
- **Admin:** intacto (`ClientesController.Cliente_Eliminar`).

## 2. Relación con `SendEmail_ACTIVACION_CLIENTE`
- **No forma parte de la cadena cerrada.** El token se crea para la ficha que tiene ese correo y se envía a ese mismo correo (`CD_Clientes.cs:2432-2464`), así que no se puede desviar a otro buzón.
- **Relación indirecta:** el aviso nuevo remite a "Reenviar", así que ese endpoint recibirá más tráfico.
- **Sus defectos conocidos siguen igual** (mayor previo, en Pendientes):
  - mensajes distintos que dejan enumerar correos y teléfonos (`:2454`, `:2462`);
  - envía también a cuentas activas;
  - `UPDATE … USADO = 1` (`:2466-2476`) invalida el token legítimo en cada llamada (DoS de la activación);
  - no tiene límite de frecuencia.
- **Recomendación: `/fix` propio y prioritario.**
  - mensaje genérico;
  - solo fichas `ESTADO=0 AND ACTIVO=0`;
  - no invalidar un token vigente; se puede reutilizar `CLIENTE_ACTIVACION_REENVIAR_SI_NO_VIGENTE_WEB` (`ClienteController.cs:855-861`);
  - `LimitadorIntentos` por IP.

  No bloquea este merge.

## 3. B-1: límites del detector de texto
- **Confirmado:** `ClienteEndpointsRecuperacionHeredadosTests.cs:49-50` no detecta comillas simples, concatenaciones ni usos que queden detrás de `//` o `/* */` dentro de cadenas.
- **No afecta a la seguridad:** la protección es `[NonAction]`, que se verifica por reflexión.

## 4. Coherencia con el precedente de la activación
Es coherente: mismo atributo, misma clase de tests y mismo criterio. En versión, esta se integra en la 2.0.0 sin publicar, como M-4, y es lo correcto según la política del README.

## Hallazgos
| ID | Severidad | Archivo:línea | Hallazgo | Solución |
|---|---|---|---|---|
| m-1 | Menor | `README.md:17` | La garantía sigue listando `CLIENTE_ELIMINAR_TIENDA_WEB` como abierto en Pendientes. | Quitarlo de esa enumeración. |
| m-2 | Menor | `README.md:8` | El "Contrato público" no recoge la retirada de `Cliente/CLIENTE_ELIMINAR_TIENDA_WEB` (404). | Añadirla a los cambios de la 2.0.0. |
| S-1 (B-1) | Sugerencia | `ClienteEndpointsRecuperacionHeredadosTests.cs:49-50` | El detector no cubre comillas simples ni el nombre suelto. | Ampliar el patrón aquí y en el detector de la activación. Opcional. |
| S-2 | Sugerencia | `ClienteController.cs:2695`; `CapaPresentacionTienda/Scripts/Kelor/Clientes.js:297`; `CapaClienteTienda/Scripts/Kelor/Clientes.js:311` | El comentario del controlador no explica el cierre, y el del JS dice que "se reenvía" cuando el botón no reenvía nada. | Comentario como el del precedente y corregir el del JS. |
| S-3 (B-2) | Sugerencia | `Views/Tienda/Home.cshtml:1285, 1293` | Id duplicado (previo) y fichas pendientes erróneas sin limpiar. | Sin acción en la MVC. En el Next, flujo de corrección con OTP. |

## Pendiente
- `/fix` de `SendEmail_ACTIVACION_CLIENTE` (punto 2).
- **Staging:**
  - `POST /Cliente/CLIENTE_ELIMINAR_TIENDA_WEB` debe responder 404;
  - "Revisar Datos" y "Reenviar" deben funcionar sin errores de consola.

## Límites
Sin BD, IIS ni navegador. El SP de creación del token no está como script en `DataBaseMs`; se leyó en `CD_Clientes.cs`.
