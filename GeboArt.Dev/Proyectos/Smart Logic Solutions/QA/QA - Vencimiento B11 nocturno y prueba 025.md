---
tags: [smart-logic-solutions, qa]
---
# QA - Vencimiento B11 nocturno y prueba 025 (v2.10.3)

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]]
Referencia: [[ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago]] (B11, linea "B11 a las 22:00 con la ventana abierta")
Alcance: rama `fix/vencimiento-b11-y-prueba-025` (sin commit), 6 archivos.

## Tabla de verificacion

| Criterio | Test asociado | Resultado |
|---|---|---|
| B11 de noche, plazo vence antes de la siguiente apertura: la orden se revisa a la hora exacta del plazo | `Test_BotB9_Orden_B11_Noche_Recorta_Espera_Al_Plazo` (caso 1: plazo 05:00 UTC, apertura 12:00 UTC) | OK |
| B11 de noche, plazo posterior a la apertura: se revisa en la apertura (ADR 009 intacto) | mismo test (caso 2: plazo 12/12 16:00 UTC, revision 12:00 UTC) | OK |
| La prueba nueva detecta el defecto | linea revertida: `[FAIL]` caso 1 (revision 12:00 en vez de 05:00), 1822/1; restaurada: 1823/0 | OK |
| C6: el up repetido restituye PASO nulo, no toca v2 con PASO y no toca plantillas anteriores | caso C6 en `025_plantillas_si_no_pregunta_pago_casos.sql` en LocalDB `sls023_vh` | OK |
| C6 replica la sentencia del up 025 | `UPDATE ... CASE NOMBRE WHEN ... AND PASO IS NULL` identica a la del up (lineas 114-116) | OK |
| Migraciones 001-025 sin cambios | `git status` de `mssql_database/Migrations` vacio | OK |
| Novedad 2.10.3 y clave Tutor `2026-12-v2103` | `Test_Notas*` / "Novedades:" con bump CI emulado (VERSION y AppVersion = 2.10.3) | OK |

## Ejecucion

- MSBuild Debug de `SLS_MVC.sln`: 0 errores.
- Suite C# con la lista `csc` de `backend-iis-deploy.yml` y bump de CI emulado (VERSION y `AppVersion` 2.10.3, restaurados despues; `git diff` identico al original): **1823 aprobados, 0 fallidos**. Test_Notas (Notas 001-003, Etiquetas 003, Novedades:*): todos PASS, incluido "VERSION y AppVersion siguen coherentes".
- `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot`: **393 pasan, 0 fallan**.
- Sin el fix: 1822 aprobados, 1 fallido (el caso 1 del test nuevo). Fix restaurado, `git diff` identico al original, DLL reconstruidas.
- SQL casos 025 (`sqlcmd -I -f 65001`, copia temporal con `@BD_ESPERADA = sls023_vh`): `OK: casos 025`; tras el ROLLBACK las 3 v2 siguen en T1/T2/T3.

## Revision del fix contra ADR 009 B11

- Unica linea nueva en la rama nocturna: `if (vence.HasValue && vence.Value < SiguienteApertura) ProximaRd(vence)`, mismo patron que la rama de datos incompletos (linea 411).
- Sin plazo (`vence` nulo) o plazo igual o posterior a la apertura: no cambia nada (la comparacion es estricta; plazo igual a la apertura queda en la apertura). Se sigue sin enviar B11 y se programa a la apertura como pide el ADR.
- El envio de B11 con ruta de hoy, la reapertura con T2/T3 (`PasoRecoordinacion`) y el cierre por plazo vencido (`Ahora >= vence`) no se tocaron; con el recorte, la pasada a la hora del plazo cae en la rama de cierre `PLAZO_48H`.
- El ADR no menciona el plazo en esta rama; el recorte es coherente con la regla de cierre exacto y no la contradice.

## Bugs encontrados

Ninguno bloqueante.
- Menor (informativo): `SiguienteApertura(p.Ahora)` se calcula dos veces en la rama; sin impacto funcional.

## Veredicto final

**APROBADO**: 1823 C# y 393 node en verde; 0 bloqueantes, 1 observacion menor. Sin commit ni cambios en codigo de produccion por QA.
