---
tags: [smart-logic-solutions, qa]
---
# QA - Nota opcional en atencion resuelta (#169, v2.15.5)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - Fix: [[Fixes/Fix - Nota opcional en atencion resuelta]]
Rama fix/169-atencion-nota-opcional (desde origin/development v2.15.4), cambios sin commit.

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. 037.up = cuerpo 019 salvo validacion de nota; 037.down = 019 exacto; 019 intacta; validate OK | Diff textual del SP (solo difieren default `= NULL`, `NULLIF(...)` y condicion); Test_Atencion169_02_Migracion_037_Y_Su_Down; `DbMigrator validate` (037 listada, exit 0); `git status` sin cambios en 019/020 | OK |
| 2. Nota opcional solo en atencion resuelta | Test_Atencion169_01 (4 vacias OK; 501 chars, control y atencion 0 fallan; marcar gestionada y pausar exigen nota); T.validarNota(.., true) en JS | OK |
| 3. Errores success:false visibles, sin dobles alertas, exito OK | wa-atencion-nota-opcional.test.js (avisoErrorServidor, mostrarErrorServidor sin notificar_warning, ejecutar, plantillas) | OK |
| 4. CSS wa-swal centrado, boton envuelve, sin afectar otros swal | Test JS de reglas CSS; todas las reglas van bajo `.sweet-alert.wa-swal` | OK |
| 5. Novedades 2.15.5, Tutor v2155, README; VERSION/Web.config intactos | VERSION=2.15.4, sin diff en Web.config; tests Notas sin version fija | OK |
| 6. MSBuild Debug, C#, node | Build 0 errores; 2167 C# OK/0 fallos; 637 node OK/0 fallos | OK |

Los casos SQL (`mssql_database/tests/037_atencion_nota_opcional_casos.sql`) no se ejecutaron: requieren BD development (guarda DB_NAME, BEGIN TRAN/ROLLBACK); su contenido esta validado por A169-2.

## Detalle
- Migracion: no hay migracion posterior a la 019 que redefina el SP (020 solo lo cita en comentarios; origin/development llega a 036). La 037 parte de la ultima version. Compuerta up 51200 (falta 019), down con compuerta 51291 (no aplicada), ASCII sin BOM, CREATE OR ALTER repetible. E15 con nota NULL: `FOR JSON` omite la clave y la traza (`d.nota ? ...`) lo maneja.
- Aplicacion en development (`.github/workflows/backend-iis-deploy.yml`): el job de build corre `DbMigrator validate --dir mssql_database\Migrations` y empaqueta DbMigrator + Migrations como artefacto `db-migrator-bundle`; el job de deploy ejecuta `DbMigrator status` y `DbMigrator up --env <entorno> --timeout 600` (secret DB_MIGRACION_CONN del Environment) ANTES de Web Deploy. Es automatico al fusionar; no hay paso manual.
- Hipotesis del silencio (sweetalert.min.js 1.x): `swal.close()` hace fadeOut(5) y un `setTimeout(300)` que lee `data-custom-class` del modal en ese momento y le quita la clase; ademas `clearTimeout(modal.timeout)`. Un swal/aviso (timer 2 s de Global._showSwal) abierto mientras cierra la confirmacion comparte el mismo nodo y pierde estado/clase. Esperar 400 ms (> 300 ms del temporizador y > fadeOut) lo resuelve de forma determinista (timers ordenados por vencimiento); el error ahora es persistente con boton "Entendido". Robusto para el caso; sigue siendo basado en tiempo (aceptable).
- Prueba de que los tests detectan el bug: revertidos CSS, 3 JS y 037 (up/down) temporalmente: JS 6 de 8 fallan; C# 5 aserciones FALLAN (2162 OK/5 fallidas). Restaurado: git status y git diff identicos byte a byte, 037 identicas; 2167/637 verdes de nuevo.
- Junction packages creado y eliminado.

## Bugs encontrados
- B1 (Media, coordinacion, no del codigo): el Inicio del vault registra que el trabajo #162 (Dev - Rediseno mensajes de coordinacion v3) tambien usa la migracion **037** y no esta en origin; el segundo en fusionarse colisiona de numero (DbMigrator/validate o checksum). Renumerar uno antes de merge (la migracion nueva de #169 es independiente de #162: la 037 de #162 no toca este SP segun lo visible en origin).
- B2 (Baja): README cuenta 2167 pruebas, que son aserciones; los tests nuevos son 2 metodos C# (14 aserciones).
Sin bugs de severidad alta.

## Veredicto: **APROBADO** (con B1 a resolver al fusionar)
