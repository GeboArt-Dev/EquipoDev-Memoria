---
tags: [Smart Logic Solutions, qa]
---

# QA - Retiro parcial de efectivo (issue #130)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Spec: [[Spec - Retiro parcial de efectivo]] · ADR 012 · UX · Dev: [[Dev - Retiro parcial de efectivo backend]] y [[Dev - Retiro parcial de efectivo frontend]]
Worktree `D:\GeboArt.Dev\SLS-wt-130`, rama `feat/130-retiro-parcial-efectivo` (sin commit). Fecha: 12/12/2026.

## Veredicto: **APROBADO**

Sin defectos de producción. Se encontraron 2 scripts de prueba heredados del #122 que la migración 033 dejaba en rojo; QA los corrigió (solo archivos de test) y quedaron en verde. Quedan sin probar los puntos que exigen navegador (ver "No se pudo probar").

## Resultados literales

| Prueba | Resultado |
|---|---|
| `MSBuild.exe SLS_MVC.sln /p:Configuration=Debug` | Compila: CapaEntidad, CapaDatos, CapaNegocio, CapaPresentacionAdmin y DbMigrator, 0 errores |
| Suite C# (`csc` con la lista del workflow) | `RESULTADOS QA: 2099 APROBADOS, 0 FALLIDOS` (compilación y ejecución con código 0) |
| `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | `tests 569, pass 569, fail 0` (564 del dev + 5 nuevos de QA) |
| Migración 033 en LocalDB desechable (031+032+033 con DbMigrator) | up OK; down OK (0 objetos, 0 columnas, CHECK original; los 10 objetos de la 031/032 idénticos a `Tests/Referencias/*.pre033.sql`: 10 de 10); up de nuevo OK; `up.sql` re-ejecutado a mano sobre base con datos OK (idempotente); down con un retiro existente se detiene con "Compuerta 033 (down): ya hay retiros registrados" |
| `033_retiro_parcial_efectivo_casos.sql` | `OK: casos 033 (65 comprobaciones).` |
| `032_cierre_caja_torre_faltante_casos.sql` (con 033 aplicada, y tras el down) | `Casos 032: todos correctos.` |
| `031_cierre_caja_autorizacion_casos.sql` (tras el down, estado 032) | `OK: casos 031 (106 comprobaciones).` |
| `031_cierre_caja_autorizacion_casos.sql` con 033 aplicada | ROJO antes de la corrección (hallazgo H1); tras la corrección: `OK: casos 031 (106 comprobaciones).` |
| `031_cierre_caja_qa_integracion.ps1` con 033 aplicada | Antes: `106 comprobaciones, 1 fallidas` (QA-HU14-a, hallazgo H1); tras la corrección: `QA 031: 106 comprobaciones, 0 fallidas` |
| **Nuevo** `033_retiro_parcial_efectivo_qa_integracion.ps1` (3 ejecuciones en bases nuevas) | `QA 033: 61 comprobaciones, 0 fallidas` (última ejecución; las anteriores 58 y 56 en el mismo estado) |
| **Nuevo** `Tests/CierreCaja/Integracion/ejecutar.ps1` (CapaNegocio + CapaDatos/Dapper + vista JSON contra la base real) | `RESULTADO INTEGRACION CAPAS: 26 OK, 0 FALLAS` |
| Validador `validar-nota.mjs validar --audiencia usuario --proyecto "Smart Logic Solutions" --version 2.13.0` (nota 2.13.0 de `Notas_Version.js`) | `Lista privada: cargada` ... `Resultado: válida`, código 0, 0 infracciones |
| `validar-nota.mjs escanear --dir D:\GeboArt.Dev\SLS-wt-130 --proyecto "Smart Logic Solutions"` | `Escaneo: 0 coincidencias` |

Invocación del validador (el error "Subcomando desconocido" del frontend se debe a no pasar `validar`/`escanear` como primer argumento y a que el CLI no admite `--help`): `node C:\Users\geboa\.claude\plugins\cache\tete360-local\tete360\0.12.0\skills\release-notes\scripts\validar-nota.mjs validar --archivo <nota.md> --audiencia usuario --proyecto "Smart Logic Solutions" --version 2.13.0`. La nota se construyó con las 5 entradas de 2.13.0 en el orden Mejorado, Nuevo (sin Corregido ni Optimizado vacíos).

## Matriz de trazabilidad (criterios de aceptación de la spec)

Fuentes de los tests: **SQL** = `033_..._casos.sql` (RCn); **INT** = `033_..._qa_integracion.ps1` (QA130-xx, nuevo, 2 conexiones reales cuando se indica); **CAP** = `RetiroCapasIntegracion.cs` (CAP-n, nuevo); **C#** = `RetiroEfectivoTests.cs` (RU/RS, estáticos y de reglas); **JS** = `cierre-caja-retiro.test.js` (RJn) y `cierre-caja-retiro-qa.test.js` (QA130-JSn, nuevo).

| Criterio (spec) | Tests que lo cubren | Resultado |
|---|---|---|
| HU-1 retiro autorizado por otra persona; hora y número del sistema; auditoría | SQL RC1a-RC1d, INT A6 (+auditoría RETIRO_REGISTRO), CAP-3 | OK |
| HU-1 autorización propia del supervisor | SQL RC5e, INT C3 | OK |
| HU-1 Stiven no se autoriza a sí mismo | SQL RC5c-RC5d, INT C1 (6 variantes, mismo texto, +6 intentos) | OK |
| HU-1 quién entrega por defecto | JS RJ8/RJ3 (formulario), C# RU10 | OK (pantalla solo estática) |
| HU-1 receptor externo (nombre y documento) | SQL RC5e, INT G1-G2, CAP-3/CAP-7 | OK |
| HU-1 destino de lista fija | SQL RC4f, C# RU3, JS RJ8 y QA130-JS4 | OK |
| HU-1 fecha y hora no editables; servidor rechaza fecha distinta de hoy | SQL RC4h, INT E8 (ayer y mañana), CAP-22, JS RJ3 y QA130-JS5 (el cuerpo nunca lleva fecha) | OK |
| HU-1 referencia y motivo opcionales | SQL RC1a (referencia recortada), INT A6 (sin motivo), CAP-3 | OK |
| HU-2 contraseña incorrecta, no se guarda, intento registrado | SQL RC5b, INT C1 | OK |
| HU-2 contador compartido con cierres, 5.º intento bloquea 15 min aun con clave correcta | INT C4 (4 fallos mezclando retiro y guardar cierre) y C5, C6 (registrar, anular y guardar bloqueados con clave correcta) | OK. El desbloqueo a los 15 min no se probó (el reloj no se puede adelantar) |
| HU-2 autorizador inactivo o sin facultad: mismo texto | SQL RC5d, INT C1, CAP-5 | OK |
| (adicional, S-1 del #122) 10 fallos del mismo ejecutor lo bloquean | INT C7 | OK |
| HU-3 montos inválidos (vacío, 0, negativo, 3 decimales, abc) | SQL RC4a-RC4b, C# RU1, JS RJ1/RJ2, CAP-23, INT M2 | OK |
| HU-3 campos obligatorios y receptor externo incompleto | SQL RC4c-RC4g, C# RU6, JS RJ2, INT M1 (textos largos 101/21/501/51 se rechazan, no se truncan) | OK |
| HU-4 retiro mayor que el disponible: bloquea y no consume intento | SQL RC2a-RC2c, INT A2 y A4 (clave mala y monto sobre el tope: se rechaza por el tope, sin intento), CAP-4 | OK |
| HU-4 ni un administrador lo autoriza | INT A2 (credenciales de administrador) | OK |
| HU-4 igual al disponible; un centavo por encima; sin efectivo | SQL RC3a-RC3b, INT A3 (10000.01), A7, A8 | OK |
| HU-4 disponible al instante (recepciones posteriores lo suben) | INT A5-A6 (18000 tras recibir 8000 más) | OK |
| HU-4 una anulación devuelve el disponible | SQL RC7e, INT A9 | OK |
| HU-4 el disponible se muestra antes de autorizar y el servidor lo recalcula | SQL RC14c-RC14d, CAP-1, JS RJ2 | OK (pantalla solo estática) |
| HU-5 imprimir comprobante: datos, firmas ENTREGA/RECIBE | JS RJ13, CAP-7, INT G2 | OK (impresión real 80 mm no probada) |
| HU-5 reimpresión COPIA y registro de quién y cuándo | SQL RC13a-RC13c, INT G2 y G4, CAP-7 | OK |
| HU-5 reimprimir anulado: ANULADO con fecha, hora y motivo | SQL RC13b, INT G3, CAP-20, JS RJ14 | OK |
| HU-5 sin permiso (también llamando al servidor) | SQL RC4i/RC14d, INT F1 (registrar, anular, disponible y comprobante con sin permiso, inactivo e inexistente), CAP-21, C# RU11 | OK en SP, capa de negocio y controlador (estático); el 403 HTTP real no se probó |
| HU-6 cierre cuadrado: esperado = efectivo − retiros; diferencia 0 sin autorización | INT H1, H5, CAP-8/9/10 | OK |
| HU-6 faltante real tras retiros: pide autorización y observación; con ellas diferencia −500 | INT H3 (sin autorización se rechaza, 51138), I10 (diferencia −500) | OK |
| HU-6 retiros anulados no restan; sin retiros = comportamiento actual | SQL RC7e, INT A9/H1, JS RJ12/RJ17, CAP-8 | OK |
| HU-6 transferencias sin cambios | INT H1 (2000 intactas), CAP-8 (2500) | OK |
| HU-7 retiro suelto con cierre guardado rechazado (texto con quién y hora) | SQL RC9, INT I1 (sin fila y sin intento fallido), CAP-11 | OK |
| HU-7 registrar retiro y rehacer: atómico, cierre nuevo con retiros, anterior conserva los suyos | SQL RC10, INT I5-I6, CAP-14/15 | OK |
| HU-7 falla de autorización no guarda nada | INT I4 | OK |
| HU-7 rehacer con retiro mayor que el disponible | SQL RC12, INT I3 (disponible+0.01) | OK |
| HU-7 cierre anulado sin reemplazo: día sin cierre | INT K1 | OK |
| HU-8 anular retiro de hoy sin cierre, auditoría | SQL RC7c, INT A9, B3 | OK |
| HU-8 motivo insuficiente | SQL RC7a, INT E1 (corto, 9 caracteres, 1 carácter entre espacios), CAP-13 | OK |
| HU-8 anular con cierre guardado: solo rehacer; crea cierre que ya no lo resta | SQL RC11, INT I2, I7, CAP-12/18 | OK |
| HU-8 día anterior: supervisor rechazado, administrador anula | INT E4, E5 (retiro insertado a mano con fecha de hace 5 días) | OK |
| HU-8 más de 31 días | INT E6 (31 días sí, 32 días 51157), C# RU5 | OK |
| HU-8 ya anulado | SQL RC7d, INT E7, I8 | OK |
| HU-9 fecha pasada rechazada; auditoría del intento | SQL RC4h, INT E8, CAP-22 | OK (la fila de auditoría del intento no se verificó) |
| HU-9 cambio de día: la fecha la fija el servidor al guardar | INT A6/E8 (sin fecha del cliente), JS QA130-JS5 | OK por diseño; no se simuló el cambio de medianoche |
| HU-10 retiro registrado mientras se genera: guardar con el sello viejo se rechaza | INT H2 (51133 DATOS_CAMBIARON) | OK |
| HU-10 cierre guardado mientras se registra | INT H4 (carrera real en 2 conexiones: nunca ambas con éxito; cierre vigente guarda exactamente la suma), I1 | OK. Solo se observó un orden de llegada en la carrera |
| HU-10 dos retiros a la vez que superan el disponible (candado) | INT B1 (2 conexiones: un éxito, un 51151 con disponible 1000.00; suma nunca excede) | OK |
| HU-10 dos retiros a la vez dentro del disponible | INT B2 (ambos, números consecutivos 4 y 5) | OK |
| HU-10 dos anulaciones a la vez | INT B3 (2 conexiones: una 0, otra 51156; una sola fila de auditoría) | OK |
| HU-11 lista del día con retiros válidos y anulados, total solo VÁLIDOS, disponible | SQL RC14a, CAP-6/6b/19, JS RJ6 | OK |
| HU-11 Historial: «Retiros: N — RD$» con los valores guardados | SQL RC17, INT J1, CAP-17, JS RJ20 | OK |
| HU-11 ticket «Solo resumen» y «con detalle» | JS RJ11/RJ12, CAP-16/16b (el detalle trae destino, referencia, entrega y recibe) | OK (impresión real no probada) |
| HU-11 Conciliación: «Retiros: RD$» y estado con esperado neto; diferencia coincide con el cierre | INT J2 (retiros 17565, diferencia −500, FALTANTE = la del cierre), JS RJ21 | OK |
| HU-11 cierres anteriores a esta versión: 0 y sin cambio de montos | JS RJ12/RJ20, C# RS4 (el up no toca datos; DEFAULT 0), up sobre base con cierres | OK |
| HU-12 acceso restringido (mensajero, cliente, sin permiso, inactivo, sin sesión) | INT F1 (SP), CAP-21, C# RU11 (control en `OnActionExecuting` para las 6 acciones nuevas, 403 + auditoría) | OK en servidor; 403 HTTP y sesión ausente no probados contra IIS |
| HU-13 novedades con «Dónde:», limitadas a Interno | Validador (válida, 0 infracciones), `Notas_Version.js` 2.13.0 (`para: ["Interno"]` en las 5), clave `NOVEDADES` Interno `2026-12-v2130`; tests `Tests/Notas` y `Test_Notas*` verdes | OK |
| HU-14 aviso de anulaciones 24 h; registrados no avisan; vence | SQL RC16, INT L1 (retiro registrado: 0 avisos), L2 (anulación de hace 30 h no suma), JS RJ22 | OK. El filtro «solo administradores» lo da la vista del Dashboard (mismo mecanismo del aviso de cierres del #122); no se probó con otro rol |
| HU-15 y HU-16 | Won't (fuera de alcance) | N/A |
| Reglas transversales: inmutabilidad (triggers), correlativo sin huecos, documento fuera de auditoría, hash nunca del cliente | SQL RC6/RC15/RC5f, INT D1-D2, H6, G5 (retiro, lista guardada y auditoría no se editan ni borran; documento 0 filas en auditoría), JS QA130-JS5 | OK |

No quedó ningún criterio sin prueba que lo cubra; los marcados "solo estático" o "no probado" requieren navegador o IIS (ver abajo).

## Pruebas añadidas por QA (solo archivos de test)

- `mssql_database/tests/033_retiro_parcial_efectivo_qa_integracion.ps1` (nuevo): 61 comprobaciones sobre una base `qa130_*`, con concurrencia real en 2 conexiones (tope, doble anulación, retiro contra guardado de cierre), bloqueo 5/15 y por ejecutor, plazos 31/32 días, inmutabilidad, permisos de todos los SP con ejecutor, rehacer atómico, Historial, Conciliación, aviso 24 h, textos largos y montos extremos.
- `Tests/CierreCaja/Integracion/RetiroCapasIntegracion.cs` y `ejecutar.ps1` (nuevos, fuera del CI): 26 comprobaciones de CapaNegocio + CapaDatos (Dapper asíncrono) + forma JSON contra la base real. Detectan lo que las pruebas estáticas no ven (mapeo de columnas y conjuntos). Necesitan la misma redirección de ensamblados del `Web.config` (el script la genera).
- `Tests/CierreCaja/cierre-caja-retiro-qa.test.js` (nuevo, entra solo al CI por el comodín): 5 pruebas; todos los códigos `RETIRO_*` del servidor tienen acción y texto en pantalla, ningún mensaje filtra detalles técnicos, textos de rehacer y de cierre guardado, destinos fijos, el cuerpo del retiro nunca lleva fecha, hash ni ejecutor.
- Corregidos (hallazgo H1): `031_cierre_caja_autorizacion_casos.sql` (líneas 309-312, 482-485, 513-516: tablas temporales de `INSERT ... EXEC` con las columnas nuevas de la 033) y `031_cierre_caja_qa_integracion.ps1` (línea 115: `Generar` devuelve ahora 7 conjuntos, no 5).

## Hallazgos

| ID | Severidad | Dónde | Descripción | Estado |
|---|---|---|---|---|
| H1 | Media (solo pruebas) | `mssql_database/tests/031_cierre_caja_autorizacion_casos.sql:309,482-485,513`; `mssql_database/tests/031_cierre_caja_qa_integracion.ps1:115` | La 033 añade columnas a `sp_Factura_Reporte_Conciliacion_Pagos` (`RETIROS_CANTIDAD`, `RETIROS_MONTO` tras `TOTAL_RECOLECTADO`) y a `sp_Cierre_Caja_Listar_Por_Rango` (antes de `DUPLICADO`) y dos conjuntos a `sp_Cierre_Caja_Generar`. Los scripts de regresión del #122 usan tablas temporales fijas y contaban 5 conjuntos: `Msg 213, ... dbo.sp_Factura_Reporte_Conciliacion_Pagos, Line 13` y `FALLA QA-HU14-a: 5 conjuntos`. El backend no los ejecutó tras la 033. Reproducir: aplicar 031-033 en LocalDB y ejecutar los scripts originales. | Corregido por QA; ambos en verde (106 y 106) |
| H2 | Baja (informativa) | `033_retiro_parcial_efectivo.up.sql:~418` (`sp_Cierre_Caja_Retiro_Validar_Interno`) | La guarda `@MONTO >= 10000000000000000` es inalcanzable: el parámetro `DECIMAL(19,4)` admite hasta 15 dígitos enteros y un monto de 1e15 llamado directo al SP falla en el cliente con 8114 (conversión numérica), no con 51150. Sin impacto real: la capa de negocio limita a 9,999,999,999,999.99 y el tope del disponible rechaza todo lo demás (51151). | Sin acción requerida |
| H3 | Informativa | `sp_Cierre_Caja_Retiro_Listar` | La máscara muestra los últimos 4 caracteres incluido el guion (`001-1234567-8` sale `••••67-8`). Cumple la nota del dev ("últimos 4"); se deja constancia por si el dueño prefería los últimos 4 dígitos. | Sin acción requerida |

Sin hallazgos Bloqueantes ni Altos.

## Revisión de reglas del proyecto

- Migración nueva sin editar las aplicadas: `git status` solo muestra `033_retiro_parcial_efectivo.up/down.sql` como nuevos; ninguna migración 001-032 modificada. OK.
- Tests sin fijar versión: `grep` de `2.13.0` y `2.12.2` en `Tests/` sin coincidencias; `VERSION` sigue en 2.12.2 y `Web.config` no se tocó (lo sube el CI). OK.
- Sin secretos: ningún `password/secret/apikey/Pwd=` en el diff ni en los archivos nuevos del retiro; la contraseña solo existe en texto hasta `PrepararAutorizacion` (se hashea y se borra; el controlador anula `ClaveHash` del cliente). La prueba de QA usa un hash de una clave ficticia. OK.
- Mensajes al usuario sin detalles técnicos: los 16 textos `THROW 511xx` y los mensajes de pantalla están en español llano; QA130-JS2 verifica que ninguna salida contiene SQL, excepción, procedimiento ni códigos. El error genérico "No se pudo completar la operación..." se usa para fallos no controlados. OK.
- Novedades y Tutor: `Notas_Version.js` 2.13.0 válida; `Tutor.js` `NOVEDADES.Interno = '2026-12-v2130'`. El README lo gestionó el frontend (no verificado por QA salvo el conteo 2099, que coincide).
- Hash/auditoría: el documento del receptor externo no aparece en la auditoría (0 filas con el documento completo).

## No se pudo probar

- Navegador y Visual Definition of Done: layout, tarjetas, los 5 estados (carga, vacío, error, éxito, deshabilitado), foco y teclado, WCAG 2.1 AA real (contraste, lectores), móvil por debajo de 576 px, y el modal de autorización en vivo. Solo hay cobertura estática/JS (RJ6, RJ8, RJ9, RJ10, RJ19).
- Impresión real del comprobante y del ticket en 80 mm.
- Pipeline real de ASP.NET/IIS: respuesta 403 de las acciones nuevas sin permiso y llamada sin sesión (probado en SP, capa de negocio y análisis del código del controlador).
- Desbloqueo a los 15 minutos y cambio de día a medianoche (el reloj no se puede adelantar sin alterar datos inmutables); ambos se cubren por diseño (hora del servidor).
- Visibilidad de la Torre de control para un usuario que no es administrador (depende de la vista del Dashboard, no del SP).
- Rendimiento con volúmenes reales.

## Limpieza

Todas las bases usadas (`qa130_a` a `qa130_m` y `qa122_q130`) se eliminaron de LocalDB; los archivos `.mdf/.ldf` temporales se borraron. No hubo commit, push ni cambio de rama. Las pruebas nuevas quedan sin commit en el worktree: `mssql_database/tests/033_retiro_parcial_efectivo_qa_integracion.ps1`, `Tests/CierreCaja/Integracion/`, `Tests/CierreCaja/cierre-caja-retiro-qa.test.js` y las correcciones de los dos scripts 031.
