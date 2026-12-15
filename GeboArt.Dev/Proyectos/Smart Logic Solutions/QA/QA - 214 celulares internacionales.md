---
tags: [smart-logic-solutions, qa]
---
# QA - 214 celulares internacionales
[[Proyectos/Smart Logic Solutions/Inicio]]

Veredicto: **APROBADO** (re-verificación tras la corrección de B1-B5).

## Verificación
| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| +351 939 213 660, 00351939213660 -> 351939213660 | Cel214_02, celulares-internacionales.test.js | OK |
| RD 10 dígitos sigue (8095551234 -> 18095551234) | Cel214_01 | OK |
| NANP 11 dígitos con 1 | Cel214_01 | OK |
| <8 / >15 dígitos o país inexistente rechazados con mensaje | Cel214_03, _05 | OK |
| Registro de órdenes y Completar datos aceptan internacionales con ayuda visible | JS + vistas (ayuda en Delivery, Envíos, Completar datos) | OK (ver B1) |
| Aviso Datos incompletos distingue formato no reconocido | WA_Traza motivoCelular NO_RECONOCIDO | OK |
| Pruebas unitarias TelefonoE164 y ValidacionOrden | CelularesInternacionalesTests (8) + JS | OK |
| Novedades 2.20.8 (Notas_Version.js, Tutor.js 2026-12-v2208) | Tests Notas | OK |
| Reintento de órdenes en Datos incompletos | operativo | OK: el planificador reevalúa DATOS_INCOMPLETOS cada DatosRevisionMin con la regla lenient; un "351939213660" guardado se acepta solo; si está fuera de ruta (EM-D19271) queda omitida; Completar datos con "+351939213660" también sirve |

## Ejecución (como el CI)
MSBuild Debug: 0 errores, 0 advertencias. DbMigrator validate: OK. C#: 2691/2691. node --test: 985/985. Repetido tras pasar a 2.20.8.
Paridad C# / JS / SQL: 4067 casos (RD, NANP, internacionales, inválidos, fuzz, NULL, espacios, guiones, 00, +1, wa_id solo dígitos) con arnés efímero (SQL portado a mano, no hay BD): 1 divergencia, solo tabulador (C# lo ignora, SQL no; severidad baja). JS = C# también en mensajes de error. Tabla de países SQL = C# = JS (test existente).
Idempotencia/comparaciones: wa_id y valor guardado dan el mismo E.164 (ProcesadorEntrada/Webhook/Orden usan Normalizar lenient). No se añadieron tests.

## Bugs
- B1 (media) CapaPresentacionAdmin/Js/WhatsAppBot/WA_Traza.js:15 MAX_CELULAR=25 pero CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs:112 MaxCelular=20 (y el parámetro/columna es 20). Un celular de 21-25 caracteres con espacios pasa en pantalla y el servidor responde "El celular no es valido." genérico. Esperado: mismo límite o normalizar antes de guardar.
- B2 (media, coordinación) Migración 047 choca en número con 047_novedades_ultima_vista (worktree fix/208, sin commit) y 045 (#212) y 046 (#202) están pendientes; DbMigrator no lo detecta hasta que coincidan. Renumerar según el orden de despliegue.
- B3 (baja) README.md: la entrada v2.20.3 cambió "ahora 2631 pruebas" a "ahora 2691" (reemplazo masivo; es histórico).
- B4 (baja) wa_id de Meta con prefijo móvil antiguo de México (521 + 10) o similares quedaría Invalido (tabla 52: 10 dígitos). Verificar con Meta.
- B5 (baja) SQL no ignora tabuladores como C#/JS.

## Otros
Solo celular-orden cambió en las 2 vistas de órdenes (maxlength 25, + solo al inicio); ningún otro formulario perdió solo-numeros. Versión: origin/development = 2.20.5; 2.20.8 sin uso en ramas remotas.

## Re-verificación (tras corrección backend-dev)
B1 OK (MaxCelular=25 en C# y JS; CelularParaGuardar normaliza antes del SP). B2 OK (migración renumerada a 046; validate OK, sin choque). B3 OK (README 2.20.3 restaurado). B4 OK (52:10:11). B5 OK (SQL ignora tab, CR, LF).
MSBuild Debug 0 errores/0 advertencias; DbMigrator validate OK; C# 2712/2712; node 985/985; paridad C#/JS/SQL 4067 casos, 0 divergencias.
