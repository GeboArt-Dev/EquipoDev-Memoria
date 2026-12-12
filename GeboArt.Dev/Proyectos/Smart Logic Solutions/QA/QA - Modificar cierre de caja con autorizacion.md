---
tipo: qa
proyecto: Smart Logic Solutions
feature: modificar-cierre-de-caja-con-autorizacion
issue: "#122"
fecha: 2026-12-12
veredicto: APROBADO (Re-QA Anexo A 12/12/2026)
tags: [Smart Logic Solutions, qa]
---

# QA - Modificar cierre de caja con autorización

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Modificar cierre de caja con autorizacion|Spec]] · ADR 011 (APROBADO) · UX · Notas: [[Decisiones/Decision - Backend cierre con autorizacion]], [[Decisiones/Decision - Frontend cierre con autorizacion]]

Código revisado: worktree `D:\GeboArt.Dev\SLS-wt-122`, rama `fix/122-cierre-caja-unico`, cambios sin commit (`git diff origin/development`). Sin commit ni push. La carpeta principal y las bases reales no se tocaron. SQL solo en LocalDB (bases `qa122_*` desechables, borradas al terminar y LocalDB detenido) con los temporales en `D:\tmp-qa-122`.

## Veredicto: **RECHAZADO**

El resto de la funcionalidad cumple. El rechazo se debe a **1 criterio Must incumplido** (H-1, concurrencia sin auditar). H-2 también incumple un criterio (RN-15 / HU-11, Should) y necesita una decisión del dueño. Los dos arreglos son solo de SQL (migración 031, aún sin aplicar en ningún entorno) y no cambian ningún contrato.

## 1. Números

| Suite | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | 0 errores, 0 advertencias (el log de compilación quedó en `D:\qa122_build.log`) |
| `DbMigrator validate` | correcto (031 incluida) |
| C# `WhatsAppUnitTests.exe` (compilado igual que el workflow) | **2061 aprobadas, 0 fallidas** (2058 del dev + 3 de QA) |
| Node `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | **512 aprobadas, 0 fallidas** |
| SQL del dev `031_cierre_caja_autorizacion_casos.sql` (LocalDB) | **68 de 68** |
| QA integración `031_cierre_caja_qa_integracion.ps1` (LocalDB, 2 conexiones reales) | 85 comprobaciones: **83 OK, 2 FALLA** (H-1 y H-2), repetido en 2 bases distintas con el mismo resultado |
| QA migración `031_cierre_caja_qa_migracion.ps1` (con `DbMigrator.exe`, igual que el CI) | **18 de 18** |

Pruebas nuevas escritas por QA (solo archivos de test):
- `Tests/CierreCaja/CierreCajaAutorizacionTests.cs` (se añadieron 3 pruebas, ya registradas en el CI porque ese archivo ya estaba en el workflow). Ejecutan el filtro real de los controladores con una sesión de cada tipo:
  - `QA HU-1`: Delivery, Cliente, interno sin permiso y sin sesión contra las 6 acciones JSON, el Historial JSON, las 2 vistas y la Conciliación. Con permiso y administrador pasan.
  - `QA`: la contraseña no se recorta, solo viaja como hash del servidor, un hash enviado por el cliente se reemplaza y no se serializa.
  - `QA HU-11`: la Torre solo responde a un administrador Interno.
- `mssql_database/tests/031_cierre_caja_qa_integracion.ps1` (se ejecuta a mano en LocalDB; no está en el CI porque necesita SQL Server).
- `mssql_database/tests/031_cierre_caja_qa_migracion.ps1` (a mano, con `DbMigrator.exe`).

Cómo repetir las pruebas SQL: restaurar un respaldo del esquema de `development` anterior a la 031, aplicar `DbMigrator up` y ejecutar `powershell -File 031_cierre_caja_qa_integracion.ps1 -Base qa122_x` (el script rechaza cualquier base que no se llame `qa122_*` o que no esté en LocalDB).

## 2. Matriz de trazabilidad (criterio Gherkin → prueba → resultado)

Leyenda de pruebas: `CS` = C# (`Tests/CierreCaja/CierreCajaAutorizacionTests.cs`), `JS` = Node (`Tests/CierreCaja/*.test.js` y `Tests/Recepcion`), `C#` = caso del dev en `031_cierre_caja_autorizacion_casos.sql`, `QA-` = `031_cierre_caja_qa_integracion.ps1`, `MIG-`/`P9-` = `031_cierre_caja_qa_migracion.ps1`. «Manual» = lo cubre la lista de la sección 6.

| Criterio | Test asociado | Resultado |
|---|---|---|
| HU-1 Interno sin permiso (menú y vista 403) | CS `QA HU-1` (vistas), CS S2 (menú), JS S10; menú visual: manual | OK |
| HU-1 Delivery/Cliente llaman al servidor (100 % rechazadas) | CS `QA HU-1` (6 acciones JSON + historial + Conciliación para Delivery y Cliente con todos los permisos), QA-HU1-audita-denegado | OK |
| HU-1 …y queda registrado el intento | QA-HU1-audita-denegado (el SP registra 1 por usuario y acción cada 60 s); el disparo desde el controlador es una tarea sin esperar: manual M1 | OK (parcial: ver manual) |
| HU-1 Sin sesión | CS `QA HU-1` (redirige a Acceso) | OK |
| HU-1 Usuario con permiso | CS `QA HU-1`, QA-HU13-sinfaltante | OK |
| HU-1 Asignar el permiso | CS S12, C#20/C#26, JS S10; pantalla con un no administrador: manual M8 | OK (parcial: ver manual) |
| HU-1 Permisos iniciales al desplegar (P9) | P9-vista-previa, P9-aplicar, P9-stiven-admin, P9-nombre-repetido, P9-falta-nombre, P9-no-existe, P9-mismo-usuario | OK |
| HU-1 Stiven necesita autorización de otra persona | QA-AUT-operador-propia, C#12a, QA-RN4-motivo-10, QA-HU3-cadena | OK |
| HU-2 Fecha con cierre válido (aviso, datos, Guardar deshabilitado, acciones) | JS P9, JS R13, QA-HU2-a (RS4 vacío sin cierre); lo visual: manual | OK |
| HU-2 Totales distintos (recepciones tardías) | CS `Tardias`, QA-HU14-rehacer | OK |
| HU-2 Hoy sin cierre | QA-HU13-sinfaltante, JS P6 | OK |
| HU-3 Rehacer con autorización de otra persona (1 solo VÁLIDO, enlaces, auditoría) | QA-HU3-cadena, QA-RN4-motivo-10, C#6a-c | OK |
| HU-3 Autorización propia | QA-AUT-propia-con-permiso, QA-AUT-propia-admin, C#12b | OK |
| HU-3 Sin permiso no se autoriza a sí mismo (y queda como intento fallido) | QA-AUT-operador-propia, QA-AUT-intentos-con-indicado | OK |
| HU-3 Modificación tras recepciones tardías | QA-HU14-rehacer, C#8a | OK |
| HU-3 Fecha no editable (pantalla y servidor) | QA-RN8-fecha-no-editable (51144), C#6d, JS P4 | OK |
| HU-3 Contraseña incorrecta | QA-AUT-clave-mala, QA-AUT-intentos-con-indicado | OK |
| HU-3 Autorizador inactivo o sin permiso | QA-AUT-inactivo, QA-AUT-sin-permiso, QA-AUT-inactivo-admin, QA-AUT-inexistente | OK |
| HU-3 Motivo insuficiente | QA-RN4-motivo-vacio, QA-RN4-motivo-9, QA-RN4-motivo-10, JS R1 | OK (ver H-5, Menor) |
| HU-3 Modificación con faltante (con y sin observación) | QA-RN9-rehacer-sin-obs, -obs-espacios, -obs-9, QA-HU3-faltante-ok, QA-HU3-faltante-auditoria | OK |
| HU-3 Concurrencia: guardado de C rechazado con nombre y hora, 1 solo VÁLIDO | QA-CONC-serie, QA-HU3-concurrencia-rehacer (5 rondas con 2 conexiones a la vez: siempre 1 gana y el otro recibe 51132), C#7 | OK |
| HU-3 Concurrencia: «el intento de C queda registrado como rechazo por concurrencia» | QA-CONC-audita-rechazo (caso secuencial: C pulsa Guardar con el cierre ya reemplazado). En la carrera real sí se registra (QA-HU3-concurrencia-auditoria, 5 de 5) | **FALLA** (H-1) |
| HU-3 Datos cambiaron entre generar y guardar | QA-RN10-sello, C#8b | OK |
| HU-4 Día anterior autorizado por administrador | QA-HU4-ayer-guardar, QA-HU4-ayer-admin-propio, QA-HU4-31dias-rehacer | OK |
| HU-4 Administrador se autoriza a sí mismo | QA-HU4-ayer-admin-propio | OK |
| HU-4 Supervisor no administrador en día anterior (también con autorización propia) | QA-HU4-ayer-supervisor, QA-HU4-ayer-supervisor-propio, QA-HU4-ayer-ejecutor-sin-facultad, QA-HU4-pasada-supervisor | OK |
| HU-4 Límite de 31 días (31 sí, 32 no, crear/rehacer/anular) | QA-HU4-31dias-crear/-rehacer/-anular, QA-HU4-32dias-crear, QA-HU4-32dias-rehacer-anular, C#5b | OK |
| HU-4 Fecha pasada sin cierre (nunca hecha o anulada sin reemplazo) | QA-HU4-pasada-sin-motivo, QA-HU4-pasada-admin, QA-HU4-pasada-supervisor, QA-HU4-anulado-sin-reemplazo, QA-HU4-anular-pasada, C#4a-d | OK |
| HU-5 Anular con autorización y motivo | C#13c, QA-HU5-anular (la cadena de 5 cierres sigue consultable), QA-HU4-anular-pasada | OK |
| HU-5 Efecto en la Torre de control («No hay cierre de ayer») | QA-HU5-torre-ayer-valido, QA-HU5-torre-ayer-anulado | OK |
| HU-5 Cierre ya anulado (anular/rehacer no disponible y el servidor rechaza) | C#13d, QA-HU5-ya-anulado, QA-HU5-rehacer-anulado, JS R13 | OK |
| HU-6 Columna de estado y enlaces de reemplazo | QA-HU6-estados, JS R16 | OK (la etiqueta es «Cerrado», no «Bloqueado», por D-10 aprobado) |
| HU-6 Indicadores solo con VÁLIDOS (diferencia 0.00) | QA-HU6-indicadores (12 anulados en el rango, suma manual idéntica) | OK |
| HU-6 Filtro Válidos/Anulados/Todos | QA-HU6-filtro, JS R15 | OK |
| HU-6 Conciliación solo con el VÁLIDO; fecha con solo anulados | QA-HU6-conciliacion, C#18a. No hay etiqueta explícita «sin cierre»: la fecha no aparece (ver H-6) | OK |
| HU-7 Ver la auditoría (cadena, antes/después, mismo nombre si es propia) | QA-HU7-cadena, QA-HU7-antes-despues, JS R17, JS T6 | OK |
| HU-7 Intentos y bloqueos solo para administradores (y el servidor no los devuelve) | QA-HU7-seguridad-oculta (SP), CS S1 (controlador pasa `EsAdministrador()`), CS S1 (403 para quien no autoriza) | OK |
| HU-7 Inalterable | C#14b-c, C#24a-b, C#14a | OK |
| HU-8 Reimprimir anulado (ANULADO, fecha y hora, «Reemplazado por») | JS T3, QA-HU6-estados | OK (impresión real: manual M3) |
| HU-8 Cierre que reemplaza a otro (MODIFICADO, motivo, autorizó, firmas) | JS T4, T6 | OK |
| HU-8 Faltante autorizado | JS T5, QA-HU13-conciliacion | OK |
| HU-8 Válido original (igual al actual + desglose) | JS T1, T7 | OK |
| HU-8 Elegir el tipo de impresión («Solo resumen» por defecto) | JS R14, JS S4, JS P10 | OK |
| HU-8 Detalle de días anteriores del cierre recién generado (suma = total) | JS T8, JS P11, QA-HU14-lineas-nuevo (RS3 = 6 filas y suma = ANT_COBRADO) | OK |
| HU-8 Detalle completo depende del #124 (aviso y solo resumen) | C#23a/b, JS R14, JS T12. El texto es el del ADR (51149), no «estará disponible próximamente» | OK (texto aprobado en el ADR) |
| HU-9 Bloqueo al 5.º intento (15 min, ± 1 min) | QA-HU9-5to, QA-HU9-15min (exactos 15), QA-HU9-bloqueado-clave-buena, QA-HU9-14min, C#9b-c | OK |
| HU-9 Fin del bloqueo | QA-HU9-fin, C#9d | OK |
| HU-9 Éxito reinicia el contador | QA-HU9-exito-reinicia, C#9d | OK |
| HU-9 Autorización propia también cuenta | QA-HU9-propia-cuenta (2 fallos propios + 1 por nombre = 3 en el mismo contador) | OK |
| HU-9 El bloqueo no afecta el resto del sistema | QA-HU9-no-afecta-login (solo escribe en `CIERRE_CAJA_AUTORIZACION_INTENTOS`), QA-HU9-otro-autorizador | OK |
| HU-9 / spec RN-6 Sin enumerar usuarios | QA-HU9-sin-enumerar (mismos números y mensajes, incluido el bloqueo, para un usuario real y uno inexistente), C#10 | OK |
| HU-10 Anular el duplicado 1230/1231 | MIG-HU10-up-iguales, MIG-HU10-auditoria-y-indice, MIG-MIG-up-down-up | OK |
| HU-10 Ninguna otra fecha con más de un VÁLIDO | MIG-HU10-up-otra-fecha (51304 y no cambia nada), MIG-HU10-up-distintos (51303), MIG-MIG-up-fecha-ilegible (51302) | OK |
| HU-11 Aviso de 24 h con enlace | QA-HU11-aviso (12 de 12). Texto distinto al de la spec (H-4, Menor) | OK |
| HU-11 …tras modificar, anular, guardar con faltante **o crear en fecha pasada** | QA-RN15-fecha-pasada | **FALLA** (H-2) |
| HU-11 Vencimiento a las 24 h | QA-HU11-vence | OK |
| HU-11 Solo administradores | CS `QA HU-11` | OK |
| HU-12 Novedades (lenguaje sencillo, «Dónde:», solo Internos) | JS S11; el validador del skill no se pudo ejecutar (ver H-7) | OK |
| HU-13 Faltante autorizado en el primer cierre del día | QA-HU13-ok, C#3b-c | OK |
| HU-13 Faltante sin autorización o con autorización inválida | QA-HU13-sin-aut, QA-HU13-aut-invalida, C#2c | OK |
| HU-13 Faltante sin observación (vacía, espacios, 9 caracteres) | QA-HU13-sin-obs, C#2a-b | OK |
| HU-13 Faltante de un día anterior (solo administrador) | QA-HU4-pasada-* (D-9 con faltante y sin faltante exigen administrador), C#4 | OK |
| HU-13 Sin faltante no pide autorización (y las credenciales sobrantes no cuentan) | QA-HU13-sinfaltante | OK |
| HU-13 Impacto en la Conciliación | QA-HU13-conciliacion (FALTANTE con el monto guardado) | OK |
| HU-14 Desglose en pantalla (dos grupos, suma = total) | QA-HU14-a, QA-HU14-b, JS P11 | OK |
| HU-14 Cualquier fecha anterior, una línea por fecha | QA-HU14-d (hace 3 días y ayer, ordenadas), JS R7/R8 | OK |
| HU-14 Lista de facturas (N.º, fecha, mensajero, monto) | QA-HU14-e, JS P11 | OK |
| HU-14 Sin facturas de días anteriores («0 facturas · RD$ 0.00») | QA-HU14-f, JS T9 | OK |
| HU-14 Ticket (también con «Solo resumen») | JS T7, T8 | OK |
| HU-14 Historial (valores guardados) | QA-HU14-anulado-conserva, JS R16 | OK |
| HU-14 Al rehacer se recalcula (el anulado conserva el suyo; auditoría antes/después) | QA-HU14-rehacer, QA-HU14-lineas-nuevo, QA-HU14-anulado-conserva, QA-HU7-antes-despues | OK |
| HU-14 El desglose no cambia qué facturas entran | QA-HU14-a/-b, CS S6, JS cierre-fecha-recepcion | OK |
| Spec §6 / RN-16 factura con fecha de asignación ilegible (caso límite no previsto en la spec) | QA-HU14-c (cae en el grupo del día y se cuenta aparte) | OK |
| RN-1 Un solo VÁLIDO por fecha, incluso con dos guardados a la vez | QA-RN1-unico, QA-RN1-concurrencia-guardar (1 gana, 1 recibe 51127), C#15 | OK |
| RN-13 Todo en el servidor | CS `QA HU-1` y los casos de SQL: ninguna regla depende del navegador | OK |
| RN-17 «Detalle completo» depende del #124 | C#23b (51148) | OK |

**Criterios sin cobertura automática** (cubiertos solo por la lista manual): foco atrapado y retorno de foco de los modales, impresión térmica de 80 mm y ticket de unas 30 facturas, bloqueador de ventanas emergentes en la impresión, la pantalla de permisos con un no administrador, el menú lateral para un interno sin permiso, `maxDate` del selector de fecha, maquetación móvil y orden de carga de scripts con F5. Ningún criterio de la spec queda sin ninguna prueba.

## 3. Hallazgos

Clasificación: **Bloqueante** = criterio Must incumplido; **Importante** = criterio o requisito incumplido que exige decisión o arreglo antes de publicar; **Menor** = no impide publicar.

### H-1 (Bloqueante) Concurrencia secuencial: el rechazo de C no queda registrado
- **Dónde:** `mssql_database/Migrations/031_cierre_caja_autorizacion.up.sql` líneas 715-725 (`sp_Cierre_Caja_Rehacer`) y 909-910 (`sp_Cierre_Caja_Anular`); lo mismo en `mssql_database/Store Procedure/dbo.sp_Cierre_Caja_Rehacer.StoredProcedure.sql`.
- **Pasos:**
  1. A y C abren «Modificar / rehacer» del mismo cierre.
  2. A guarda con autorización válida y se crea el cierre nuevo.
  3. C guarda después con autorización válida.
- **Esperado (HU-3):** C recibe «Este cierre ya fue modificado por A a las HH:mm; vuelva a generarlo» **y** el intento de C queda registrado como rechazo por concurrencia (`RECHAZO_CONCURRENCIA`).
- **Obtenido:** el mensaje es correcto (51132 con nombre y hora; 1 solo VÁLIDO), pero **no se escribe ninguna fila de auditoría**. El SP lanza 51132 en la prevalidación (cierre ya `ESTADO='A'` con reemplazo), antes de la transacción y de `sp_Cierre_Caja_Auditoria_Registrar`. Solo se audita la carrera real de milisegundos (QA-HU3-concurrencia-auditoria: 5 de 5), que es la menos frecuente. Prueba que lo detecta: `QA-CONC-audita-rechazo`.
- **Arreglo sugerido:** registrar `RECHAZO_CONCURRENCIA` (con `CIERRE_ID`, ejecutor y `DETALLE = 'Rehacer'`) justo antes del `THROW 51132` de la línea 723 y en la rama equivalente de Anular, sin tocar los contadores de intentos fallidos.

### H-2 (Importante) Crear el cierre de una fecha pasada no genera aviso en la Torre de control
- **Dónde:** `mssql_database/Migrations/031_cierre_caja_autorizacion.up.sql` líneas 1467-1468 (`CIERRES_CAMBIADOS_24H` y `FALTANTES_AUTORIZADOS_24H`) y `CapaPresentacionAdmin/Js/Dashboard/Dashboard.js:136-137`.
- **Pasos:** un administrador autoriza el cierre de hace 9 días (sin faltante) y se abre la Torre dentro de las 24 h.
- **Esperado (RN-15 y HU-11):** «Toda modificación, anulación, guardado con faltante **o creación de fecha pasada**» genera aviso.
- **Obtenido:** `CREACION_FECHA_PASADA` sin faltante no suma a ninguno de los dos contadores (antes 16, después 16). Prueba: `QA-RN15-fecha-pasada`.
- **Contexto:** el ADR (D-6) solo menciona los faltantes y el dueño lo aprobó, pero la spec RN-15 sí incluye la fecha pasada. **El dueño decide**: corregir (añadir `CREACION_FECHA_PASADA` al primer contador) o dejarlo por escrito como excepción.

### H-3 (Menor) Las pruebas fijan el número de versión
- **Dónde:** `Tests/CierreCaja/cierre-caja-estatico.test.js:123` (`n.version === "2.12.0"`) y `:132` (`'2026-12-v2120'`).
- **Regla del proyecto:** los tests no deben fijar el número de versión. Basta con comprobar que la nota más reciente tenga las categorías, el «Dónde:» y `para: ["Interno"]`, y que la clave de `Tutor.js` cambie respecto a `origin/development`.

### H-4 (Menor) Texto del aviso distinto a la spec
- **Dónde:** `CapaPresentacionAdmin/Js/Dashboard/Dashboard.js:136`.
- **Esperado (HU-11):** «Cierres de caja modificados o anulados: N» con enlace al historial de cambios.
- **Obtenido:** «N cierre(s) de caja modificado(s) o anulado(s) en las últimas 24 horas», con enlace al Historial. Equivalente, solo cambia la redacción.

### H-5 (Menor) El motivo de solo tabuladores o saltos de línea pasa el mínimo de 10 caracteres
- **Dónde:** `up.sql` líneas 570-571, 735 y 913 (`LTRIM/RTRIM` solo recorta espacios) y `CapaNegocio/CN_Cierre_Caja.cs` (`Preparar` no valida el mínimo del motivo; solo lo hace el SP).
- **Obtenido:** 10 tabuladores se aceptan como motivo, mientras que `ReglasCierre.TextoValido` (C#) y el JS sí los recortarían.
- **Impacto:** bajo. Hoy cualquier texto de 10 caracteres vale. Conviene que `Preparar` use `ReglasCierre.TextoValido` para que el servidor quede con una sola regla.

### H-6 (Menor) La Conciliación no muestra «sin cierre» para una fecha con solo cierres anulados
- **Dónde:** `up.sql` líneas 1308-1359 y `Js/Factura_Reporte/Conciliacion_Pago.js`.
- **Obtenido:** la fecha simplemente no aparece. Es coherente con «solo VÁLIDOS» y no se considera fallo, pero la spec dice «aparece como sin cierre».

### H-7 (Menor) Validador del skill `release-notes` no se pudo ejecutar
- **Dónde:** `validar-nota.mjs` (versión 0.12.0 del plugin).
- **Obtenido:** devuelve «Subcomando desconocido "validar"» aunque se invoque con el subcomando documentado, también desde PowerShell.
- **Alternativa:** las 11 novedades de `Notas_Version.js` (2.12.0) se revisaron a mano. Tienen ≤ 120 caracteres, «Dónde:», `para: ["Interno"]`, sin términos prohibidos y las categorías en el orden de las notas anteriores. El dev informó que las validó.

### H-8 (Menor) El `down` repetido lanza error en vez de «no hace nada»
- **Dónde:** `mssql_database/Migrations/031_cierre_caja_autorizacion.down.sql` línea 4 (cabecera) frente a línea 9 (`THROW 51392`).
- **Obtenido:** la cabecera dice «si la 031 no está aplicada no hace nada», pero el script lanza 51392. Con `DbMigrator` no importa (solo ejecuta el `down` de lo aplicado), pero el comentario es inexacto.

### H-9 (Menor) README: recuento y referencia técnica
- **Dónde:** `README.md`.
- **Corregido por QA** (solo documentación):
  - el número de pruebas C# pasó de 2058 a 2061 en las 3 menciones;
  - se añadieron a la «Referencia técnica» las funciones del servidor (`ReglasCierre`, los SP de Guardar, Rehacer, Anular y Verificar, las funciones de totales, el script de permisos y los 2 scripts de QA), que solo documentaban el JS.

### Evaluación de las 6 desviaciones del frontend (ninguna incumple la spec)

| # | Desviación | Evaluación |
|---|---|---|
| 1 | Modales y ticket construidos desde JS, no con parciales `.cshtml` | No hay criterio funcional afectado. Los modales usan los mismos `id`, `aria-*` y botones. Foco y accesibilidad dependen del navegador: **manual M2**. |
| 2 | Cierre antiguo sin lista: se oculta la opción y hay un solo botón «Imprimir resumen» | Es lo que pide la spec («ofrece imprimir solo el resumen») y el ADR §2.6. Cubierta por JS R14 y C#23a. |
| 3 | Un solo modal de Bootstrap a la vez | No cambia ningún criterio. La UX pedía Anular encima del detalle; aquí se cierra el detalle primero. Revisar el flujo en **M2**. |
| 4 | Guardar y Rehacer muestran un aviso en línea y no un `swal` | Compatible con HU-3. El criterio exige que se guarde el cierre y se pueda imprimir. |
| 5 | Rehacer desde el Historial pasa por `SLS_CierreRehacerPendiente` | Interno. Probado por JS (pantalla). Revisar **M5**. |
| 6 | Colores AA en el ticket de la Conciliación | Mejora de contraste; no cambia la spec. |

### Revisión de la Definition of Done

| Punto | Resultado |
|---|---|
| Novedades 2.12.0 en `Notas_Version.js` (Nuevo/Mejorado/Corregido, «Dónde:», solo Internos) | OK (H-7 sobre el validador) |
| Clave `Interno: '2026-12-v2120'` en `Tutor.js` (cambió respecto a `v21111`) | OK |
| README con versión (v2.12.0 en el registro de cambios), número de pruebas, nota de despliegue (copia de seguridad, C-PRE-1 a C-PRE-4, migración 031 y script de permisos con `@CONFIRMAR = 0` primero) y sección 15 | OK tras corregir el recuento (H-9). La versión no se sube a mano: `VERSION` y `Web.config` siguen en 2.11.11 y los sube el CI con el commit `feat:` |
| Tests no fijan la versión | Casi: ver H-3 |
| Sin secretos | OK. Escaneo del diff y de los archivos nuevos sin `Password=`, tokens ni claves. Los scripts de QA usan solo `Integrated Security` en LocalDB. El script de permisos recibe nombres de usuario, no contraseñas. |
| Contraseña no se recorta | OK. `CS QA` verifica que el hash es el de la clave con espacios y que `HashClave` no la modifica. En el modal no hay `trim` sobre la clave (`Cierre_Caja_Autorizacion.js:223`). |
| Contraseña no va a logs ni a consola | OK. Sin `console.*`, `localStorage` ni `sessionStorage` en `Js/Cierre_Caja/`. `Clave` se pone en `null` tras convertirla en hash y no sale al serializar. El SP solo recibe el hash y lo pone en `NULL` tras copiarlo. La auditoría guarda el usuario indicado, nunca la clave. |
| Contraseña no se devuelve | OK. Ningún DTO de `Cierre_CajaVista` incluye clave ni hash (S9). |
| Hash enviado por el cliente | OK. Se descarta en el controlador y en CN y se reemplaza por el del servidor. |
| CI | OK. `backend-iis-deploy.yml` compila `CierreCajaAutorizacionTests.cs` y ejecuta `Tests/CierreCaja/*.test.js`. |

Observaciones que no son hallazgos:
- **Seguridad aceptada:** SHA-256 sin sal (R1) y sin token antiforgery (R7); el ADR ya los registró como riesgos con issue aparte.
- **Migración transaccional:** con `DbMigrator`, que es lo que usa el CI, es transaccional: ante 51302/51303/51304 no queda ninguna columna a medias. Con `sqlcmd` suelto no lo es, así que **no aplicarla a mano con `sqlcmd`**.
- **Compatibilidad R9:** `sp_Cierre_Caja_Insertar` (app anterior) permite guardar un faltante sin autorización durante la ventana de despliegue. Ya está documentado.

## 4. Pruebas de integración escritas (resumen de lo que cubren)

- **Autorización (`031_cierre_caja_qa_integracion.ps1`):**
  - clave incorrecta, autorizador inactivo (también administrador inactivo), sin permiso, usuario inexistente, y operador sin facultad que se autoriza a sí mismo; en todos 51130 genérico, intento registrado y cierre intacto;
  - autorización propia con permiso (supervisor y administrador) y sin permiso;
  - plazos: supervisor frente a administrador en el día anterior y en la fecha pasada sin cierre, y los límites de 31 y 32 días al crear, rehacer y anular;
  - fecha futura.
- **Bloqueo:** 5 fallos, 15 minutos exactos, 14 minutos transcurridos aún bloqueado, fin del bloqueo, éxito que reinicia, autorización propia que suma al mismo contador, y respuestas idénticas para un usuario real y uno inexistente.
- **Concurrencia real:** 2 conexiones a la vez, 5 rondas de rehacer (con el mismo autorizador y con distinto) y 1 ronda de guardar.
- **Faltante:** observación vacía, de espacios y de 9 caracteres frente a una de 10, tanto al guardar como al rehacer.
- **Desglose por fecha:** antes y después de rehacer; el anulado conserva el suyo; fecha de asignación ilegible.
- **Historial y Conciliación:** indicadores y filtros con 12 anulados en el rango, una fecha con solo anulados.
- **Torre:** 24 h, vencimiento (se envejeció la auditoría en la base desechable con el disparador apagado un instante), `CIERRE_AYER`.
- **Auditoría:** visibilidad por rol.
- **Acceso 403:** en C#, con el filtro real de los controladores.
- **Migración (`031_cierre_caja_qa_migracion.ps1`):**
  - duplicado 1230/1231 iguales, distintos, otra fecha duplicada y fecha ilegible;
  - up, down y up; el `down` restaura los 9 SP originales (comparación de texto normalizado) y se detiene si hay cierres hechos con la app;
  - el script de permisos: vista previa sin cambios, aplicar, Stiven administrador (51323), nombre repetido (51322), nombre faltante (51321), usuario ausente y dos nombres del mismo usuario (51324).

## 5. Qué debe corregir el dev para pasar a APROBADO

1. **H-1:** registrar `RECHAZO_CONCURRENCIA` antes del `THROW 51132` en Rehacer (y la rama equivalente de Anular). Reponer la migración y el volcado del SP. `QA-CONC-audita-rechazo` debe quedar en OK.
2. **H-2:** el dueño decide. Si se corrige: sumar `CREACION_FECHA_PASADA` al contador de la Torre. `QA-RN15-fecha-pasada` debe quedar en OK.
3. **H-3:** quitar `2.12.0` y `v2120` fijos del test JS.
4. Los Menores H-4 a H-8 pueden ir en el mismo cambio o quedar como pendientes.
5. Tras el arreglo, volver a ejecutar la suite completa y los dos scripts de QA.

## 6. Lista de pruebas manuales en navegador (para el dueño)

Preparación: base de pruebas con la migración 031 y el script de permisos aplicado. Tener a mano un usuario por cada perfil: Delivery (mensajero), Cliente (empresa), interno sin permiso, interno con «Cierre de caja» (como Stiven), supervisor (como Kelvin) y administrador.

**M1. Acceso (HU-1)**
1. Con el interno sin permiso: el menú no muestra «Cierre Caja». Abrir la dirección `/Cierre_Caja/Cierre_Caja` directamente muestra el aviso de acceso denegado.
2. Con Delivery y con Cliente, abrir esa dirección y la de Historial: acceso denegado. Después, el administrador abre el Historial y debe ver el acceso denegado registrado en la auditoría.

**M2. Modal de autorización (accesibilidad)**
1. Rehacer el cierre de hoy. Al abrir el modal el foco va al primer campo. Con Tab no sale del modal (foco atrapado) y Shift+Tab da la vuelta.
2. Escape cierra el modal y el foco vuelve al botón que lo abrió. Mientras envía, Escape no lo cierra.
3. Un lector de pantalla (o la lectura del navegador) anuncia el error «Autorización no válida» al fallar. Con 5 fallos se deshabilita el botón y se anuncia el bloqueo.
4. Revisar a 200 % de zoom y con teclado solo: los botones se alcanzan y miden al menos 44 px.
5. Abrir Anular desde el detalle del Historial. Debe cerrarse el detalle antes de abrir el modal (desviación 3) sin dejar la pantalla opaca ni el desplazamiento bloqueado.

**M3. Impresión de 80 mm (HU-8, HU-14, HU-15)**
1. Imprimir un cierre recién generado con «Solo resumen» (viene marcado) y con «Resumen con detalle de facturas». En una térmica de 80 mm el ticket cabe sin cortar columnas y el bloque «De días anteriores» muestra una línea por fecha de asignación.
2. Con unas 30 facturas de días anteriores, el ticket con detalle queda legible y la suma de las líneas coincide con el total.
3. Reimprimir un cierre anulado (marca ANULADO grande, fecha y hora, «Reemplazado por») y uno que reemplaza a otro (MODIFICADO, motivo y nombre de quien autorizó, con las dos firmas).
4. Reimprimir un cierre anterior a la 031: aparece el aviso y solo el botón «Imprimir resumen».
5. Confirmar que el navegador no bloquea la ventana de impresión (bloqueador de ventanas emergentes) al imprimir tras «Guardar e imprimir».

**M4. Bloqueo de 15 minutos (HU-9)**
1. Con 5 contraseñas incorrectas seguidas de Kelvin, el 5.º intento muestra el bloqueo.
2. Con la contraseña correcta, sigue rechazado. Otra persona autorizada puede autorizar y Kelvin puede iniciar sesión y usar el resto del sistema.
3. Pasados 15 minutos vuelve a funcionar.

**M5. Dos pestañas a la vez (HU-3)**
1. Abrir «Modificar / rehacer» del mismo cierre en dos pestañas con dos usuarios.
2. Guardar en la primera. Al guardar en la segunda debe aparecer «Este cierre ya fue modificado por … a las HH:mm; vuelva a generarlo».
3. Probar también «Rehacer» desde el Historial (desviación 5).

**M6. Días anteriores (HU-14)**
1. Con datos reales de al menos 2 fechas de asignación distintas, generar el cierre del día: el bloque muestra una línea por fecha, la lista desplegable y la suma cuadra con el total.
2. Guardar, abrir el Historial y comprobar que muestra los valores guardados y que la fila separa los días anteriores.
3. Rehacer tras una recepción tardía: el desglose se recalcula y el cierre anulado conserva el suyo.

**M7. Torre de control (HU-11)**
1. Con un administrador, tras anular o rehacer un cierre, abrir la Torre: aparece el aviso con enlace al Historial. Con un usuario no administrador no aparece.
2. Cuando se decida H-2, comprobar que crear un cierre de fecha pasada también lo muestra.

**M8. Permisos (HU-1, D-7)**
1. Con un administrador, en Opciones > Usuarios > ficha: las casillas «Cierre de caja» y «Autorizar cierres de caja» aparecen. «Marcar todo» no marca «Autorizar». «Autorizar» sin «Cierre de caja» no se puede guardar.
2. Con un usuario **no administrador** que pueda editar usuarios: esas dos casillas no se ven o salen deshabilitadas, y guardar un usuario no cambia sus permisos de cierre.
3. Tras guardar el permiso, el menú del usuario se actualiza en 2 minutos como máximo.

**M9. Pantalla de cierre y estados (UX)**
1. Estados de carga, vacío (fecha sin facturas), error (apagar la red al generar), éxito y deshabilitado (Guardar con cierre existente).
2. Falta una observación con faltante: no guarda y marca el campo.
3. El selector de fecha no permite fechas futuras.
4. Recargar con F5 sobre el módulo: todos los scripts cargan en orden y no hay errores de consola.
5. Vista móvil (ancho de 375 px) del cierre y del Historial.

**M10. Smoke test del despliegue (ADR §10)**
1. Después del despliegue, ejecutar el script de permisos con `@CONFIRMAR = 0` y luego con 1.
2. Stiven no puede autorizarse a sí mismo, y Kelvin sí autoriza.
3. El N.º 1231 aparece anulado y la Conciliación del 11/12 muestra un solo cierre.
4. Consulta de solo lectura: 0 fechas con más de un cierre válido.

## 7. Conclusión

La arquitectura del cierre es sólida (un solo VÁLIDO garantizado por índice y candado, autorización verificada en la base, bloqueo sin enumeración, auditoría inmutable, migración transaccional con compuertas y `down` exacto). El hallazgo H-1 impide aprobar. H-2 necesita la decisión del dueño, y el resto es menor. Se reabre el paso 5 del flujo (backend-dev) para corregir H-1, y después QA vuelve a ejecutar los 3 conjuntos de pruebas.

## 8. Re-QA (12/12/2026) - Veredicto final: **APROBADO**

Se volvió a ejecutar todo contra el worktree corregido por backend-dev, sin commit, en LocalDB con bases desechables `qa122_*` (reconstruí el respaldo del esquema anterior a la 031 porque lo había borrado en la limpieza).

| Suite | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | 0 errores |
| C# compilado como el CI | **2064 aprobadas, 0 fallidas** |
| Node, 8 carpetas con los globs del workflow | **513 aprobadas, 0 fallidas** |
| Casos SQL del dev (LocalDB, esquema anterior + 031) | **79 de 79** |
| Mi integración `031_cierre_caja_qa_integracion.ps1` | **87 de 87** (antes 83 de 85) |
| Mi migración `031_cierre_caja_qa_migracion.ps1` | **18 de 18** |
| Validador de notas (`validar --archivo --audiencia usuario --proyecto --version 2.12.0`) | válida, exit 0. Las 11 novedades del archivo coinciden con `Notas_Version.js` |

### Verificación de cada hallazgo

| Hallazgo | Estado | Evidencia |
|---|---|---|
| H-1 | Corregido | `up.sql` líneas 727 (Rehacer) y 923 (Anular) registran `RECHAZO_CONCURRENCIA` antes del 51132/51135. `QA-CONC-audita-rechazo` OK y los 5 perdedores de la carrera real siguen auditados. |
| H-2 | Corregido | `up.sql` línea 1493 suma `CREACION_FECHA_PASADA` y `FALTANTES_AUTORIZADOS_24H` queda solo con `CREACION` y faltante, sin doble conteo. `QA-RN15-fecha-pasada` y `QA-HU11-aviso` (16 de 16) OK. |
| H-3 | Corregido | Ya no hay `2.12.0` ni `v2120` fijos en `Tests/CierreCaja/*.js`. |
| H-4 | Corregido | `Dashboard.js:136` dice «Cierres de caja modificados o anulados: N». |
| H-5 | Corregido | `fn_Cierre_Caja_Largo_Texto` (línea 217) usada en Guardar, Rehacer y Anular, y `Preparar(... pideMotivo)` en C#. `QA-RN4-motivo-tabs` OK. |
| H-6 | Corregido | Fila `SIN CIERRE` (líneas 1375-1385). Prueba `QA-HU6-conciliacion-sin-cierre` OK. |
| H-7 | Corregido | El validador funciona con `--archivo` y `--audiencia`. |
| H-8 | Corregido | Cabecera del `down` dice que sin la 031 se detiene con 51392. |
| H-9 | Cerrado | README con 2064 pruebas C# y 513 de JS. |

### Las pruebas nuevas fallan sin la corrección (mutación)

Apliqué una copia de la migración (`D:\tmp-qa-122\mut.sql`, fuera del repo) sin las líneas 727 y 923, sin `CREACION_FECHA_PASADA` en la línea 1493 y con el recorte antiguo de espacios en el motivo (746 y 928), y ejecuté la integración. Resultado: **5 fallidas de 87**: `QA-CONC-audita-rechazo`, `QA-RN15-fecha-pasada`, `QA-HU11-aviso`, `QA-RN4-motivo-tabs` y `QA-RN4-motivo-10`. Con el código del dev: 0 fallidas. Es decir, H-1, H-2 y H-5 están protegidos por pruebas que sí detectan la regresión.

### Regresiones buscadas

- **`CK_CIERRE_CAJA_FALTANTE` (línea 400):** probé la restricción directamente con UPDATE en una transacción revertida, con la base ya migrada. Rechaza (547) 9 caracteres, 9 más espacios en los extremos, 9 más tabuladores, salto de línea y NBSP, y NULL. Acepta 10 caracteres, con y sin espacios alrededor. Es coherente con la función y con el JS.
- **Filas «SIN CIERRE» (`ESTADO = 'S'`, `CIERRE_ID = 0`, todo en cero):** no entran en los indicadores de la pantalla (`CalcularKPIs` las filtra) ni en «Total cierres» de la impresión y del Excel (filtro en 298 y 414). Los importes de impresión y Excel no cambian porque son 0. El botón de imprimir no se genera (id 0). Las demás consumidoras del SP (controlador y capa de datos) solo devuelven la lista.
- **Detalle Menor sin bloqueo (H-10):** la impresión y el Excel sí listan la fila «SIN CIERRE» (con «—» como número, ceros y la insignia), pero no la cuentan ni suman. Si el dueño no quiere verlas ahí, basta filtrarlas en `Conciliacion_Pago.js` líneas 249 y 323. No afecta al criterio de la spec.
- **Reversión:** `down` restaura los 9 SP originales (18 de 18) y elimina también la función nueva.
- **Migración transaccional:** sin cambios; con DbMigrator las compuertas siguen revirtiendo.

### Pendiente

Solo la lista manual de la sección 6 (foco del modal, 80 mm, permisos con un no administrador, móvil), que requiere navegador y le corresponde al dueño.

## 9. Re-QA Anexo A (duplicados históricos) - Veredicto final: **APROBADO**

Alcance: Anexo A del ADR 011 (la 031 no anula ni modifica ningún cierre; columna `LEGADO`; Rehacer con casilla; insignia y nota SA-2), spec P18 y sección 6 de la nota del backend. Sin commit, en LocalDB con bases `qa122_*` desechables (reconstruí el respaldo del esquema anterior a la 031). Comprobé cada punto con pruebas propias, no solo con las del dev.

### Ejecución completa

| Suite | Resultado |
|---|---|
| MSBuild Debug | 0 errores |
| C# como el CI | **2071 aprobadas, 0 fallidas** |
| Node, 8 carpetas | **533 aprobadas, 0 fallidas** |
| Casos SQL del dev | **106 comprobaciones, 0 fallidas** |
| Mi integración | **106 comprobaciones, 0 fallidas** (98 del dev más 8 mías `QA-ANEXOA-QA-*`) |
| Mi migración (DbMigrator) | **26 de 26** (incluye el patrón real de 88 filas, up/down/up) |
| Validador de notas (nota 2.12.0 regenerada desde `Notas_Version.js`, con la novedad nueva) | válida, 0 infracciones |

### Verificación por punto

1. **Migración con el patrón real.**
   - Con 88 filas (36 fechas duplicadas: 30 con 2 cierres y 6 con 3, más 1230/1231 iguales) el `up` marca 78 filas en 36 fechas.
   - Las fechas con un solo cierre quedan en `LEGADO=0`. Ningún cierre cambia de estado, tampoco el 1231, y la auditoría queda con 0 filas.
   - El índice se crea con el filtro `ESTADO='V' AND LEGADO=0`.
   - El `down` restaura los 9 SP de la 030 y quita la columna. El ciclo up/down/up da el mismo resultado y los datos quedan idénticos.
   - Con el índice de la 031 antigua, el `up` lo recrea con el filtro nuevo.
2. **Indicadores sin cambio.** Restauré el esquema anterior, inserté los duplicados, ejecuté los SP de antes de la 031 (Historial y Conciliación), apliqué la 031 con DbMigrator y los volví a ejecutar.
   - Las 86 filas de Historial y las 86 de Conciliación son idénticas (mismos N.º, totales, recibido y diferencia).
   - Los indicadores del Historial coinciden con la suma de esas filas: 431 292,00 de sistema, 430 431,00 recibido y -861,00 de diferencia, con 76 cierres con faltante.
3. **Guardar en una fecha con legados.** Devuelve 51127 y no cambia nada; el SP de compatibilidad `sp_Cierre_Caja_Insertar` también lo rechaza.
4. **Rehacer una fecha duplicada.**
   - Sin la casilla da 51142 con los N.º de los otros cierres, antes de verificar la autorización: no consume intentos y no cambia nada.
   - Con la casilla y un administrador, dentro de los 31 días (probado a 25): 1 VÁLIDO nuevo con `LEGADO=0`, los 3 anteriores ANULADOS con enlace al nuevo, 1 MODIFICACION y 2 ANULACION con autorizador (una por cada otro cierre).
   - A los 33 días, con casilla y administrador, da 51134 y no cambia nada; Anular fuera del plazo también.
   - Un supervisor no puede corregir una fecha antigua (51130) y no cambia nada.
   - Anular uno solo de dos cierres duplicados deja el otro VÁLIDO.
   - Cuando ya no quedan otros VÁLIDOS, no se exige la casilla.
   - **Concurrencia:** dos Rehacer a la vez sobre los legados de una fecha: 1 gana, el otro recibe 51132, queda 1 VÁLIDO y 1 sola fila de ANULACION por el perdedor.
5. **Pantalla (lectura de código y pruebas Node).**
   - La insignia «Duplicado anterior a 2.12.0» sale de una única constante y aparece en el Historial, el detalle, el aviso B-EXISTE y la Conciliación, solo en cierres VÁLIDOS con duplicado, nunca en el ticket.
   - La nota SA-2 (`lblNotaDuplicadosLegado`) está oculta por defecto y solo sale si el rango consultado trae `FECHAS_DUPLICADO_LEGADO > 0`; en el rango sin duplicados el servidor devuelve 0.
   - `accionesCierre` aplica el plazo primero: fuera de los 31 días solo Ver y Reimprimir; dentro, Rehacer y Anular por cada cierre. La casilla del modal es obligatoria y nombra los N.º que se anularán.
   - El servidor vuelve a validar todo (51134 y 51142), así que la pantalla no es la única barrera.

### Mutaciones (las pruebas del anexo fallan sin la corrección)

| Mutación aplicada en copia fuera del repo | Resultado |
|---|---|
| Quitar el 51142 de Rehacer (las dos comprobaciones) | 4 fallidas: `QA-ANEXOA-rehacer-51142` y 3 de las mías |
| Guardar ignora los legados (`AND LEGADO = 0` en el `EXISTS`) | 6 fallidas, entre ellas `QA-ANEXOA-guardar`, `generar-rs4`, `detalle`, `conciliacion`, `rehacer-ok` |
| No anular los otros VÁLIDOS | 4 fallidas: `rehacer-ok`, `concurrencia`, `anular` y la mía |
| No escribir la auditoría de cada otro anulado | 3 fallidas: `rehacer-ok` (3/0), `concurrencia` y la mía |
| `up` que marca todo como legado | detectado: 86 filas marcadas en vez de 78; la prueba del patrón real espera 78 filas en 36 fechas |
| `up` que no marca ninguno | detectado: falla con 51304 al crear el índice |
| Índice sin `LEGADO` en el filtro | detectado: no se pueden crear los legados (violación del índice) |
| JS: quitar el plazo de `accionesCierre` | 3 fallidas (A1, J-A2b, R13) |
| JS: nota SA-2 permanente | 1 fallida (A3) |
| JS: insignia también en anulados | 2 fallidas (A2, J-A3) |

Con el código del dev, todas pasan. No ejecuté mutaciones sobre las pruebas C# estructurales del anexo (U-A1, U-A2, S-A1), que ya pasan en la suite.

### Hallazgos nuevos

- **Menor (M-1):** `FECHAS_DUPLICADO_LEGADO` (`up.sql` líneas 1401-1403) no mira el filtro de estado. Con el filtro «Anulados» la nota SA-2 puede aparecer aunque la lista no incluya esos cierres. No cambia ninguna suma. Conviene mostrarla solo con «Válidos» o «Todos».
- Sin hallazgos Bloqueantes ni Importantes. README (2071 pruebas C#) y novedad de la 2.12.0 coherentes con la suite.

### Pendiente para el dueño (navegador)

Se mantiene la lista manual de la sección 6, más estas comprobaciones de la fecha duplicada, ya con datos reales de staging:
1. Abrir el Historial de un rango con fechas duplicadas: la nota SA-2 aparece una vez con el número de fechas y las filas llevan la insignia; en un rango sin duplicados, no aparece.
2. En una fecha duplicada de los últimos 31 días, pulsar Rehacer: la casilla pide aceptar los N.º que se anularán, y tras guardar queda un solo cierre válido.
3. En una fecha duplicada de más de 31 días, solo se ven Ver y Reimprimir.
4. Revisar la Conciliación de una fecha duplicada: dos o tres filas con la insignia y los totales iguales a los de antes de actualizar.
