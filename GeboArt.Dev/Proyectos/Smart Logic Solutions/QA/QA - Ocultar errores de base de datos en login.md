---
tags: [smart-logic-solutions, qa]
---
# QA - Ocultar errores de base de datos en login (issue #95)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Rama: `fix/95-ocultar-errores-bd-login` (cambios sin commit). Versión de la nota: 2.11.3.

## Ejecución
- Build Release de `SLS_MVC.sln`: OK (solo warnings previos).
- Suite C# (comando de CI, `WhatsAppUnitTests.exe`): 1832 pruebas, 1830 OK, **2 FALLA**.
- `node --test Tests/Notas`: 26 de 26 OK.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Sin texto de excepción/usuario/servidor/BD en el camino CD→CN→AccesoController→Index.cshtml | `Test_Seguridad_Login_ErrorBD_NoExponeDetalle` (3 asserts) + revisión manual: CD y CN usan el mensaje genérico; el controlador solo devuelve `oLogin.Mensaje` o un texto fijo en su catch; la vista usa `response.message` o textos fijos | OK |
| 2. Detalle solo en servidor | `Trace.TraceError` en `MensajeServicioNoDisponible` (revisión de código; el test no verifica el log) | OK (sin test directo del log) |
| 3. Credenciales incorrectas y campos vacíos sin cambios | Sin cambios en `CD_Acceso`/`CN_Acceso` fuera de los catch; "Ingrese usuario/contraseña" y "Credenciales incorrectas" intactos (revisión de diff) | OK |
| 4. Test de regresión en verde y sin fijar versión | `Test_Seguridad_Login_ErrorBD_NoExponeDetalle` verde, sin número de versión | OK |
| 4b. Suite completa en verde | `Test_AnticipoEmpresa_Vista_Indicador_Y_Novedades` y `Test_BotPermitidos_Nota_Reciente_Puntos_Hasta_120` | **FALLA** |
| 5. Novedades/README coherentes con AGENTS.md | Nota 2.11.3 con "Dónde:", pero 146 caracteres (>120); README con conteo alterado en entrada histórica | **FALLA** |

## Bugs
1. **Alta (bloquea CI)** - `Test_BotPermitidos_Nota_Reciente_Puntos_Hasta_120` falla. Pasos: compilar y ejecutar la suite. Esperado: cada punto de la nota más reciente mide <=120 caracteres y usa la forma `{ para, texto }`. Obtenido: la nota 2.11.3 usa una cadena simple de 146 caracteres, el test no encuentra ningún `texto:` y falla (además incumple el límite de 120 de AGENTS/skill release-notes). Corrección: usar `{ para: [...], texto: "..." }` con <=120 caracteres (por ejemplo "Si el sistema no responde, el inicio de sesión muestra un aviso sencillo. Dónde: Inicio de sesión.").
2. **Alta (bloquea CI)** - `Test_AnticipoEmpresa_Vista_Indicador_Y_Novedades` falla. Esperado: sigue verde. Obtenido: exige `Cliente: '2026-12-v24[5-9]'` en `Tutor.js` y el fix cambió la clave Cliente a `2026-12-v2113`. Corrección: el dev decide entre conservar la clave de Cliente (si la nota no es para ellos, usar `para` explícito) o relajar el test para no fijar versión.
3. **Menor** - README: en el registro de cambios la entrada histórica v2.11.0 pasó de "1829 de C#" a "1832 de C#" (reemplazo global accidental). Debe quedar en 1829.
4. **Menor** - No hay test que verifique el registro con `Trace.TraceError` (el criterio 2 solo se valida por revisión).

## Veredicto
**RECHAZADO** - criterios 1, 3 y 4 cumplidos en código, pero la suite C# queda con 2 fallas causadas por el cambio (bugs 1 y 2) y el criterio 5 incumple el límite de 120 caracteres. Vuelve a backend-dev. Re-QA tras corregir.

## Re-QA
Ejecución propia: build Release OK; suite C# con comando de CI: 1833 pruebas, 1833 OK, 0 FALLA; `node --test Tests/Notas Tests/Mensajero`: 38 OK (131 OK sumando Etiquetas y Liquidacion).

| Hallazgo / criterio | Resultado |
|---|---|
| Bug 1: nota 2.11.3 con `{ para: ["Interno","Delivery"], texto }`, menos de 120 caracteres y "Dónde:" | OK |
| Bug 2: clave Cliente de Tutor.js sin cambios (v247); Interno y Delivery v2113; test de Anticipo verde | OK (coherente con las notas 2.11.1 y 2.11.2) |
| Bug 3: README, v2.11.0 en 1829 y versión actual, CI y v2.11.3 en 1833 | OK |
| Bug 4: test de `Trace.TraceError` | OK: `TextWriterTraceListener` temporal añadido y retirado en `finally` (con `Trace.Flush()`); no afecta a otros tests, que pasan todos |
| Criterios 1 a 5 | OK |

Nota: como la nota no es para Cliente, un fallo de BD en el login de un cliente ya no genera aviso de novedades para ese tipo; es el patrón vigente y no afecta al fix.

**Veredicto final: APROBADO.**
