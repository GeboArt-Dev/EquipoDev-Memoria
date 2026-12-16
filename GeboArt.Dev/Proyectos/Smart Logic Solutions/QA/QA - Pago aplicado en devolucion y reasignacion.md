---
tags: [smart-logic-solutions, qa]
---

# QA - Pago aplicado en devolución y reasignación (issue #287, ADR 020)

Enlace: [[Proyectos/Smart Logic Solutions/Inicio]]
Entrada: Spec - Pago aplicado en devolucion y reasignacion; ADR 020 (sección 0 y mapa 9.4); rama `feat/287-pago-aplicado-devolucion` (árbol de trabajo, sin commit).

## Ronda 1 (15/12/2026)

**Veredicto: RECHAZADO** (1 hallazgo Alto: regresión de permisos en la asignación de ENVÍOS). Todo lo demás está en verde.

### Ejecución

| Suite | Resultado |
|---|---|
| C# (`pruebas.ps1`) | RESULTADOS QA: 3292 APROBADOS, 0 FALLIDOS (EXIT=0) |
| JS (`node --test Tests/`) | 1315 pass, 0 fail |
| Migración 062 (`migracion_062.ps1`, base `qa062_q` con 001-061 y sin 062) | 16 OK, 0 FALLAS: up, up repetido, down, 18 objetos restaurados textualmente (`*.pre062.sql`), up, columnas de los SP, compuerta 51443 con datos, compuerta 51442 en base vacía |
| Casos SQL `062_pago_aplicado_casos.sql` (base limpia) | CASOS 062: 62 OK, 0 FALLAS (S-01 a S-26, S-28, S-31) |
| Concurrencia S-27 (nuevo `Tests/PagoAplicado/Integracion/concurrencia_062.ps1`, 6 vueltas por escenario, dos sesiones con barrera `WAITFOR TIME`) | 3 OK, 0 FALLAS: A Recibir contra «No recibida»; B Asignar contra Asignar; C Asignar contra Devolver al comercio |

Nota de entorno: los casos 062 no se pueden repetir en la misma base (lo declara el propio script). Para esta ronda se restauró una copia, se limpiaron los datos de corridas previas y se corrieron en limpio.

### Tabla de verificación

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-1 E1 Caso real K-FD19101057 (recibir conserva la C, DA borrada, EN ALMACEN, sin mensaje de bloqueo) | S-01 (misma cifra RD$ 1,000); JS `Devolucion_Reglas`; E65 | OK |
| HU-1 E2 Aviso «se conserva y pasará al mensajero que entregue» | JS `avisoRecibirPago` (`Devolucion_Reglas.js:375`) | OK |
| HU-1 E3 Sin transferencia igual que hoy | S-04, S-25 | OK |
| HU-1 E4 Historial «conservado al recibir» | S-01 (evento C + E65); JS `WA_Traza` E65 | OK |
| HU-2 E1 Pedro sin deuda ni cobro (reasignada) | S-12, S-16 | OK |
| HU-2 E1 matiz D-3 (devuelta al comercio: T sin efectivo para el mensajero de la devolución) | S-18, S-20 | OK |
| HU-2 E2 No entra al cierre del día de la recepción en almacén | S-01 + S-12, S-21 | OK |
| HU-3 E1 Asignar a otro: pago pasa a la orden, evento T y E66 | S-05, S-06 | OK |
| HU-3 E2 Asignar al mismo mensajero | S-05 con Pedro, S-16 | OK |
| HU-3 E3 Tarjeta «Pago aplicado (transferencia)» y pendiente 0, sin botones | JS `htmlPagoAplicado` (`Mensajero_Pago.js:102`) | OK |
| HU-3 E4 Consulta y asignación muestran pago y saldo | JS `WA_Pago_Aplicado`; C# `Pagos_Aplicados` | OK |
| HU-4 E1 Cubre todo: sin pregunta, entrega, queda registrado | S-10, S-15 | OK |
| HU-4 E2 Suma a Juan, Pedro sin cambios, no vuelve a «por confirmar» | S-12 | OK |
| HU-4 E3 Recepción, cierre una sola vez, origen «Pago aplicado…», liquidación | S-12, S-13; C# `TextoOrigen` | OK |
| HU-5 E1 Diferencia en efectivo (1,500 / 500 / 2,000) | S-11, S-12 | OK |
| HU-5 E2 y E4 Mixto y diferencia por transferencia (resueltos por P-2 y D-1) | S-11 (todo método termina en `M`, sin transferencia nueva) | OK |
| HU-5 E3 Cuadre pago + aplicado + efectivo = total | S-11 | OK |
| HU-6 E1 Bloqueo con mensaje claro | S-02; C# `MensajePorConfirmarAlmacen`; JS `TEXTO_POR_CONFIRMAR_RECIBIR` | OK |
| HU-6 E2 Se confirma después y se recibe | S-02 → S-01 | OK |
| HU-6 E3 «No recibida» y se recibe sin pago aplicado | S-03 | OK |
| HU-7 Dos devoluciones, una sola C, 1000 solo a Ana | S-16 | OK |
| HU-8 E1 Mensajero no toca el pago | S-07, S-08, S-09; trigger 51432/51433/51188 | OK |
| HU-8 E2 Otro mensajero no ve la orden | S-16; `sp_Mensajero_Facturas` solo las suyas | OK |
| HU-8 E3 Empresa o sin sesión | C# 403 `PuedeAsignar`, `Pagos_Aplicados` | OK |
| HU-8 E4 Interno sin permiso no asigna | C# 403 (D-5). **Con regresión en ENVÍOS: ver hallazgo 1** | FALLA |
| HU-9 Bot | Fuera de alcance (D-7); bot sin cambios | N/A |
| HU-10 E1 Recibir dinero y cierre con origen y fecha original | S-12, S-18; JS Caja/Transferencias; `TextoOrigen` | OK |
| HU-10 E2 Filtro «Con pago aplicado de devolución» | JS `WA_Pago_Aplicado` | OK |
| HU-11 Novedades (Interno y Delivery, con «Dónde:») | `notas-version` (entrada 2.32.0 y `NOVEDADES` 2026-12-v2320) | OK |
| D-2/D-3 Devuelta al comercio entra en «Recibir dinero» del mensajero de la devolución (efectivo 0), en su cierre y en la liquidación con envío | S-17, S-18, S-19, S-20, S-21 | OK |
| D-4 «No recibida» bloqueada (51415 / 51435) | S-22 | OK |
| Concurrencia (S-27) | `concurrencia_062.ps1` A, B y C | OK |
| Concurrencia: Devolver contra recepción abierta de Pedro (51172) | No probado (ver hallazgo 6) | FALLA |

### Caso real K-FD19101057

Reproducido con la misma estructura en base descartable (total 1,000, transferencia C 1,000, devolución PENDIENTE ALMACEN): recibir conserva la C y deja EN ALMACEN (S-01); reasignar traslada con un solo evento T (S-05); entregar suma 1,000 como transferencia al nuevo mensajero sin preguntar método (S-10, S-12); devolver al comercio crea la asignación de servicio de Pedro, entra en su «Recibir dinero» con pendiente 1,000 y efectivo 0, en el cierre del día de esa recepción y en la liquidación con su envío (S-17 a S-19). La orden real en una copia de development (S-29) no se pudo ejecutar.

### Bugs encontrados

1. **[Alto] Regresión: la asignación de ENVÍOS queda bloqueada para quien solo tiene `FACTURA_ENVIOS_ASIGNAR`.**
   - Archivo: `CapaPresentacionAdmin/Controllers/Factura_AsignacionController.cs:51` y `:73`; mensaje genérico en `Js/Home_A/Home_A_F_E_Asignacion.js:274-276`.
   - Pasos: iniciar sesión como usuario interno con `FACTURA_ENVIOS_ASIGNAR` y sin `HOME_ADMINISTRATIVO` ni `FACTURA_DELIVERY_ASIGNAR`; en la pestaña Envíos (visible por `Views/Home/_Home_A_Envios_Asignacion.cshtml:53`) asignar una orden (`tipoFactura: 'ENVIOS'`, `funcion: '1'`), o usar la asignación masiva.
   - Esperado: se asigna como hoy; la regla D-5 (ADR §7.1) trata la asignación de delivery y el pago aplicado.
   - Obtenido: 403 `SIN_PERMISO`; la pantalla de Envíos muestra «Ocurrió un error interno en el servidor (500)». El controlador aplica `PuedeAsignar` (HOME_ADMINISTRATIVO o `FACTURA_DELIVERY_ASIGNAR`) a todos los `tipoFactura`.
   - Solución sugerida al dev: aplicar el 403 solo a `tipoFactura == "DELIVERY"` (el pago aplicado solo existe ahí) o aceptar también `FACTURA_ENVIOS_ASIGNAR` para `ENVIOS`, y agregar prueba C# del caso; que `Home_A_F_E_Asignacion.js` reuse `HA_Error_Asignar` para el 403.
2. **[Media] Fin de línea cambiado en todo el archivo `CapaPresentacionAdmin/Views/Home/Home_Administrador.cshtml`.** El archivo estaba en LF y quedó en CRLF (diff de 328 líneas insertadas y 327 borradas para 1 línea real). Incumple «respeta el final de línea de cada archivo» y ensucia el historial. Restaurar LF.
3. **[Baja] El evento E66 no trae el nombre del mensajero**; la traza dice «al nuevo mensajero» (spec HU-3 E1 pide «trasladado a Juan»). `WA_Traza.js` / `062_pago_aplicado_devolucion.up.sql` (JSON de E66). Añadir `mensajero` al JSON.
4. **[Baja] No existe pestaña «En almacén» ni endpoint Listar** (ADR F-1: «Pago aplicado» y «Saldo por cobrar» en almacén). Las columnas del SP quedan sin consumidor. El pago y el saldo se ven en Consulta y Asignación, que cubren los criterios de la spec; decidir si F-1 se difiere formalmente.
5. **[Baja] `Tests/Liquidacion/contratos-capas.test.js` acepta que el frontend envíe o no `NO_COBRADO_DEVOLUCION`**; ya se envía, así que debe exigirlo.
6. **[Baja / cobertura] S-27 solo cubre tres de los cuatro escenarios** (falta «Devolver contra una recepción abierta de Pedro → 51172»); en los escenarios A y C la carrera siempre la ganó el mismo lado, por lo que el resultado es consistente pero no prueba ambos órdenes. S-29 (copia de development) tampoco se ejecutó.
7. **[Info] Pendiente de entorno**: verificación visual y de accesibilidad en navegador (development.slsrd.com, flujos Q-5 a y b), estados de interfaz (carga, vacío, error, éxito y deshabilitado) y contraste WCAG 2.1 AA solo comprobados por pruebas estáticas JS (chips cian y gris sin rojo ni verde, `aria-live`, foco). Las pantallas afectadas no son analíticas, no requieren gráficas nuevas. El README no se actualizó en esta ronda por el rechazo; lo actualizará QA al aprobar.

### Archivos de prueba nuevos de esta ronda

- `Tests/PagoAplicado/Integracion/concurrencia_062.ps1` (solo LocalDB, bases `qa062_*`; no forma parte del CI).

### Línea para `Inicio.md`

`- [[QA - Pago aplicado en devolucion y reasignacion]] - ronda 1 RECHAZADO: regresión de permisos en asignación de ENVÍOS (#287)`

---

## Ronda 2 (15/12/2026)

**Veredicto: RECHAZADO** (1 hallazgo Alto nuevo: la regla `PuedeAsignarTipo` corregida en esta ronda se puede saltar con un `tipoFactura` terminado en tabulador o salto de línea). Todo lo demás está en verde y los hallazgos 1 (como regresión), 2, 3, 5 y 6 de la ronda 1 quedan cerrados.

### Ejecución

| Suite | Resultado |
|---|---|
| C# (`pruebas.ps1`) | RESULTADOS QA: 3293 APROBADOS, 0 FALLIDOS (EXIT=0) |
| JS (`node --test Tests/`) | 1315 pass, 0 fail |
| Migración 062 (`migracion_062.ps1`) sobre base limpia `qa062_c` (001-061, sin 062) | MIGRACION 062: 16 OK, 0 FALLAS (M0 a M8: up, up repetido, down, 18 objetos restaurados textualmente, up, columnas de los SP, casos SQL, compuertas 51443 y 51442) |
| Casos SQL `062_pago_aplicado_casos.sql` (dentro de M6) | CASOS 062: 62 OK, 0 FALLAS (S-01 a S-26, S-28, S-31) |
| Concurrencia `concurrencia_062.ps1` sobre `qa062_c` (6 vueltas por escenario) | CONCURRENCIA 062: 4 OK, 0 FALLAS (A, B, C y D) |

Entorno: no había base limpia 001-061. Se hizo una copia de `qa062_q` (`qa062_c`), se vaciaron las tablas transaccionales y los datos de prueba `*062*`, y se aplicó el down de la 062 (compuerta 51443 superada al no quedar historial). M0 confirmó 0 objetos nuevos y 0 columnas nuevas antes del up. Bases `qa062_a`, `qa062_q`, `qa062_n` y `qa062_c` son desechables (LocalDB). Las demás bases `qa1xx` de LocalDB pertenecen a otras sesiones y no se tocaron.

### Verificación de lo corregido en la ronda 1

| Hallazgo ronda 1 | Resultado ronda 2 |
|---|---|
| 1 [Alto] Envíos bloqueado para quien solo tiene `FACTURA_ENVIOS_ASIGNAR` | Corregido para el caso descrito (`PuedeAsignarTipo`, controlador individual y masivo, `HA_Error_Asignar` en `Home_A_F_E_Asignacion.js:275`). **La corrección introduce el hallazgo 1 de esta ronda.** |
| 2 [Media] Fin de línea de `Home_Administrador.cshtml` | Cerrado: diff de 1 línea insertada; ningún archivo con reescritura completa en `git diff --numstat`. |
| 3 [Baja] E66 sin mensajero | Cerrado: casos SQL en verde con `mensajero` en el JSON. |
| 4 [Baja] Pestaña «En almacén» (F-1) | Sigue abierto (hallazgo 2 de esta ronda). |
| 5 [Baja] Contrato JS `NO_COBRADO_DEVOLUCION` | Cerrado: `contratos-capas.test.js` exige `deepEqual` y el envío como texto. |
| 6 [Baja] S-27 cuarto escenario | Cerrado: escenario D (Registrar recepción contra Devolver al comercio) 6/6, siempre 51172 sin mezclar. Limitación: Devolver ganó siempre; el orden contrario no está probado. |

### Tabla de verificación (cambios respecto a la ronda 1)

Las filas no listadas conservan su resultado OK de la ronda 1 (suites y casos repetidos en verde en esta ronda).

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-8 E4 Interno sin permiso no asigna | C# `Test_PA062_01b`; **el filtro por tipo se salta con `ENVIOS` + tabulador (hallazgo 1)** | FALLA |
| HU-8 E1 Mensajero no toca el pago | S-07, S-08, S-09 (repetidos en limpio) | OK |
| Concurrencia: Devolver contra recepción abierta (51172) | `concurrencia_062.ps1` D | OK |
| D-2/D-3/D-4, HU-1 a HU-7, HU-10, HU-11 | S-01 a S-26, S-28, S-31 repetidos; JS y C# en verde | OK |
| HU-9 Bot | Fuera de alcance (D-7) | N/A |

### Caso real K-FD19101057

Repetido con la misma estructura en la base limpia (S-01, S-05, S-10, S-12, S-17 a S-19): recibir en almacén conserva la transferencia C; reasignar traslada con un solo evento T; entregar suma 1,000 como transferencia al nuevo mensajero; devolver al comercio crea la asignación de servicio, entra en «Recibir dinero» del mensajero de la devolución con efectivo 0, en su cierre y en la liquidación con su envío. S-29 (copia real de development) sigue pendiente de despliegue.

### Bugs encontrados

1. **[Alto] Se salta el permiso D-5 con `tipoFactura` terminado en tabulador, salto de línea u otro espacio Unicode.**
   - Archivo: `CapaNegocio/ReglasPagoAplicado.cs:20` (usa `TrimEnd()` sin argumentos); consumido por `Controllers/Factura_AsignacionController.cs` (acción individual y masiva).
   - Pasos: iniciar sesión como usuario interno con solo `FACTURA_ENVIOS_ASIGNAR` (sin `HOME_ADMINISTRATIVO` ni `FACTURA_DELIVERY_ASIGNAR`) y enviar a la acción de asignar `tipoFactura = "ENVIOS\t"` (o `"ENVIOS\n"`, `"ENVIOS\u00A0"`) con `funcion = "1"` sobre una orden DELIVERY en almacén con pago aplicado.
   - Esperado: 403 `SIN_PERMISO`; la orden con pago aplicado solo se reasigna con el permiso de Delivery (D-5).
   - Obtenido: C# lo clasifica como ENVIOS y deja pasar; el SP recibe `@TIPO_FACTURA NCHAR(20)` y solo recorta espacios (`RTRIM`), así que `'ENVIOS' + CHAR(9)` no es igual a `'ENVIOS'` (comprobado en LocalDB: «distinto») y ejecuta la rama DELIVERY, que traslada el pago aplicado. El comentario de la regla y `Test_PA062_01b` solo cubren espacios.
   - Solución sugerida al dev: comparar con `TrimEnd(' ')` (solo espacios, igual que `RTRIM`), o mejor, aceptar únicamente los valores exactos «ENVIOS» y «DELIVERY» en el controlador y rechazar el resto con `VALIDACION`; añadir a `Test_PA062_01b` los casos `"ENVIOS\t"`, `"ENVIOS\n"` y `"ENVIOS\u00A0"` (deben exigir permiso de Delivery).
2. **[Baja] Pestaña «En almacén» / endpoint Listar (ADR F-1) sin implementar.** Las columnas `PAGO_APLICADO`, `POR_COBRAR`, `PAGO_CONFIRMADO_EN` y `MENSAJERO_SERVICIO` de `sp_Devolucion_Almacen_Listar` no tienen consumidor. Los criterios de la spec se verifican en Consulta y Asignación. Requiere aprobación explícita del dueño del diferimiento y nota en el ADR 020 (architect); no bloquea por sí solo.
3. **[Info] Pendientes de entorno:** S-29 (copia de development con K-FD19101057) y Q-5 (navegador: estados de interfaz, WCAG 2.1 AA, verificación visual) tras el despliegue. Las pantallas afectadas no son analíticas, no requieren gráficas.
4. **[Info] Orden de la carrera S-27 D:** Devolver ganó siempre; el orden contrario no está probado.
5. **[Info] README:** no actualizado en esta ronda por el rechazo; se actualizará al aprobar.

### Archivos de prueba

Sin archivos de prueba nuevos en esta ronda. Se reutilizaron `Tests/PagoAplicado/Integracion/migracion_062.ps1` y `concurrencia_062.ps1` (solo LocalDB, bases `qa062_*`, fuera del CI).

### Línea para `Inicio.md`

`- [[QA - Pago aplicado en devolucion y reasignacion]] - ronda 2 RECHAZADO: salto del permiso D-5 con tipoFactura terminado en tabulador (#287)`

---

## Ronda 3 (15/12/2026)

**Veredicto: APROBADO.** Los 3 Bloqueantes, los 2 Importantes de código y los 2 Menores de la revisión de la ronda 2 están cerrados y revalidados contra la spec y el ADR 020. Quedan solo pendientes de entorno (S-29, Q-5) y la enmienda del ADR por el architect.

### Ejecución

| Suite | Resultado |
|---|---|
| C# (`pruebas.ps1`) | RESULTADOS QA: 3293 APROBADOS, 0 FALLIDOS (EXIT=0) |
| JS (`node --test Tests/`) | 1319 pass, 0 fail |
| Migración 062 (`migracion_062.ps1`) sobre `qa062_r3`, restaurada del respaldo limpio 001-061 sin 062 | MIGRACION 062: 16 OK, 0 FALLAS (M0 a M8: up, up repetido, down, 19 objetos restaurados textualmente incluido `sp_Entrega_Domicilio_Liquidacion_Detallada`, up, columnas de los SP, casos SQL, compuertas 51443 y 51442) |
| Casos SQL `062_pago_aplicado_casos.sql` (dentro de M6) | CASOS 062: 70 OK, 0 FALLAS (S-01 a S-32 con S-20i, S-20j y S-32 a-f) |
| Concurrencia `concurrencia_062.ps1` sobre `qa062_r3` (6 vueltas por escenario) | CONCURRENCIA 062: 4 OK, 0 FALLAS (A, B, C y D) |

Entorno: `qa062_r3` es una base nueva restaurada de `%TEMP%\qa062_limpia.bak` (no se reutilizó la copia del dev). `git diff --numstat`: ningún archivo con reescritura completa por finales de línea.

### Salto del permiso D-5 (comprobado explícitamente)

Se invocó `ReglasPagoAplicado` compilada con un usuario interno que solo tiene `FACTURA_ENVIOS_ASIGNAR`:

| tipoFactura | TipoAsignacionValido | Permiso |
|---|---|---|
| `ENVIOS`, `envios`, `ENVIOS` + espacios finales | válido, normalizado a `ENVIOS` | concedido (Envíos no mueve pago aplicado) |
| `ENVIOS` + `\t`, `\n`, `\r\n`, NBSP, U+2003 | inválido | `VALIDACION` "Tipo de factura no válido." antes del permiso |
| espacio inicial + `ENVIOS`, `DELIVERY` + `\t` o NBSP, `null`, `X` | inválido | `VALIDACION` |
| `funcion`: `1`, `1 `, `1\t` | válidas, el SP recibe `1` | |
| `funcion`: `1x`, `11`, vacía, nula, `0`, `4` | inválidas | `VALIDACION` "Función no válida." |

El controlador (individual y masiva) pasa al SP el tipo normalizado; C# y SQL toman la misma rama. Test_PA062_01b lo cubre y está en verde.

### Verificación de hallazgos previos

| Hallazgo | Resultado |
|---|---|
| R2-1 [Alto] salto D-5 con tabulador, salto de línea, NBSP | Cerrado (tabla anterior). |
| R2-2 [Bloq. reviewer] D-6: entregar, quitar, asignar a otro, entregar daba `METODO_YA_REGISTRADO` | Cerrado: índice FINAL solo `TIPO='D'`, nuevo índice ENTREGA para `E`; S-32 a-f en verde. |
| R2-3 [Bloq. reviewer] objeto 26 `sp_Entrega_Domicilio_Liquidacion_Detallada` sin redefinir | Cerrado: redefinido (TOTAL descuenta NO_COBRADO, columnas DEVUELTA_COMERCIO y NO_COBRADO), restaurado textualmente por el down, S-20i y S-20j en verde; la tabla de Registrar liquidación rotula "Devuelta al comercio" y "No cobrado". |
| F-1 pestaña «En almacén» | Cerrado como modal en Consulta (la pantalla `/Almacen_Devoluciones` ya no existe desde #231): endpoint `Home/Devoluciones_En_Almacen` (POST, antiforgery, permiso de recibir en almacén, 403 sin permiso), modal con `aria-live`, `aria-busy`, carga, vacío, error y sin permiso; 3 tests JS. |
| Menor: Devolver al comercio exige último evento `C` | Cerrado (casos SQL en verde). |
| Menor: README 3293 | Cerrado: 3293 en los 3 sitios, 1319 JS y cifras de LocalDB (16, 70, 4) coinciden con esta ronda. No se modificó. |

### Tabla de verificación (cambios respecto a la ronda 2)

Las filas no listadas conservan OK (S-01 a S-26, S-28, S-31, JS y C# repetidos en limpio).

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-8 E4 Interno sin permiso no asigna (D-5, sin salto por caracteres) | C# `Test_PA062_01b`; verificación directa de la tabla anterior | OK |
| HU-3 E1/E2 y D-6 reasignación tras entrega previa | S-05, S-06, S-32 a-f | OK |
| HU-3 E4 y F-1 Consulta muestra pago aplicado y saldo; paquetes en almacén | JS `F-1` (3 tests), `WA_Pago_Aplicado`; C# `Pagos_Aplicados` | OK |
| D-2/D-3 Devuelta al comercio en liquidación con envío (pantalla Registrar incluida) | S-17 a S-21, S-20i, S-20j; JS "Detallada" | OK |
| Concurrencia S-27 A a D | `concurrencia_062.ps1` | OK |
| HU-9 Bot | Fuera de alcance (D-7) | N/A |

### Bugs encontrados

Ninguno nuevo bloqueante.

1. **[Info] Pendientes de entorno:** S-29 (copia de development con K-FD19101057) y Q-5 (navegador: verificación visual, 5 estados de interfaz y WCAG 2.1 AA, incluido el modal nuevo) tras el despliegue a development. Las pantallas no son analíticas, no requieren gráficas.
2. **[Info] Orden de la carrera S-27 D:** Devolver ganó siempre; el orden contrario no está probado.
3. **[Info] ADR 020 por enmendar (architect):** el índice FINAL pasa a solo `D`, existe el índice ENTREGA, F-1 se resolvió como modal de Consulta y el objeto 26 sí aplica.
4. **[Info] Decisión del dueño por confirmar:** `FACTURA_ENVIOS_ASIGNAR` basta para asignar ENVIOS (heredado de la ronda 2).

### Archivos de prueba

Sin archivos de prueba nuevos en esta ronda; se reutilizaron `migracion_062.ps1` y `concurrencia_062.ps1` (solo LocalDB, bases `qa062_*`, fuera del CI). README sin cambios: las cifras ya coinciden.

### Línea para `Inicio.md`

`- [[QA - Pago aplicado en devolucion y reasignacion]] - ronda 3 APROBADO: 3293 C#, 1319 JS, 062 en limpio 16 OK, casos 70 OK, concurrencia 4 OK (#287)`

---

## Ronda 4 (15/12/2026)

**Veredicto: APROBADO.** Revalidado todo contra la spec y el ADR 020 (sección 0 y Enmienda 1) sobre el código actual sin cambios de producción desde la ronda 3. Sin bugs nuevos. Pendientes solo de entorno (S-29, Q-5) y de ratificación de la Enmienda 1.

### Ejecución

| Suite | Resultado |
|---|---|
| C# (`pruebas.ps1`) | RESULTADOS QA: 3293 APROBADOS, 0 FALLIDOS (EXIT=0) |
| JS (`node --test Tests/`) | 1319 pass, 0 fail |
| `migracion_062.ps1` sobre `qa062_r4`, restaurada de `%TEMP%\qa062_limpia.bak` (001-061, sin 062; verificado 0 objetos de la 062 antes) | MIGRACION 062: 16 OK, 0 FALLAS (M0 a M8: up, up repetido, down, 19 objetos restaurados textualmente, up, columnas de los SP, casos, compuertas 51442 y 51443) |
| Casos SQL (dentro de M6) | CASOS 062: 70 OK, 0 FALLAS (S-01 a S-32) |
| `concurrencia_062.ps1` sobre `qa062_r4` (6 vueltas por escenario) | CONCURRENCIA 062: 4 OK, 0 FALLAS (A, B, C, D) |

`git diff --numstat`: ningún archivo con reescritura completa; `Home_Administrador.cshtml` con 1 línea insertada.

### Salto del permiso D-5 (verificación directa contra `CapaNegocio.dll` compilada)

Usuario interno solo con `FACTURA_ENVIOS_ASIGNAR`:

| tipoFactura | TipoAsignacionValido | Permiso |
|---|---|---|
| `ENVIOS`, `envios`, `ENVIOS` + espacios finales | válido, normalizado `ENVIOS` | concedido |
| `ENVIOS` + TAB, LF, CRLF, NBSP, U+2003 | inválido | no llega al permiso; el controlador responde `VALIDACION` |
| espacio + `ENVIOS`, `DELIVERY` + TAB o NBSP, `null`, `X` | inválido | `VALIDACION` |

`funcion`: `1`, `1 `, `1<TAB>`, `1<LF>`, `1<NBSP>` se normalizan a `1` (al SP llega `1`); `1x`, `11`, vacía, nula, `0`, `4` son inválidas. El controlador valida `funcion` y `tipoFactura` antes del 403, y pasa los valores normalizados al SP en la acción individual y en la masiva. Test_PA062_01b cubre estos casos y está en verde.

### Verificación de hallazgos previos

| Hallazgo | Resultado |
|---|---|
| R2-1 salto D-5 por tabulador, salto de línea, NBSP | Cerrado (tabla anterior). |
| R2-2 D-6 entregar, quitar, asignar, entregar | Cerrado: índice FINAL solo `D`, índice ENTREGA para `E`; S-32 a-f OK. |
| R2-3 objeto 26 `sp_Entrega_Domicilio_Liquidacion_Detallada` | Cerrado: redefinido y restaurado textualmente por el down; S-20i y S-20j OK. |
| F-1 | Cerrado como modal en Consulta, endpoint `HomeController.Devoluciones_En_Almacen` (POST, antiforgery); documentado en la Enmienda 1 del ADR y en las notas de frontend. |
| Devolver al comercio exige último evento `C` | Cerrado. |
| README | 3293 C# y 1319 JS coinciden con esta ronda; no se modificó. |

### Tabla de verificación

Todas las filas de las rondas 2 y 3 se repitieron sobre base limpia y conservan OK (S-01 a S-32, concurrencia A-D, C#, JS).

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-1 Recibir en almacén conservando el pago; P-6 K-FD19101057 (estructura) | S-01 a S-04 | OK |
| HU-2 / D-3 El mensajero de la devolución no debe; recibe el pago como transferencia si se devuelve al comercio | S-17 a S-19 | OK |
| HU-3 Reasignar con el pago aplicado; D-6 | S-05, S-06, S-32 a-f; C# `Pagos_Aplicados` | OK |
| HU-4 / HU-5 Entregar con pago aplicado, total y parcial (D-1, P-2) | S-09 a S-14 | OK |
| HU-6 Transferencia por confirmar al devolver | S-07, S-27 A | OK |
| HU-7 Varias devoluciones, una sola transferencia | S-08, S-27 B | OK |
| HU-8 Accesos indebidos, D-5 en el servidor | S-15, S-16; C# `Test_PA062_01b`; verificación directa | OK |
| HU-10 Visibilidad en Caja; F-1 Consulta | S-22 a S-26; JS `F-1`, `WA_Pago_Aplicado` | OK |
| D-2 Devuelta al comercio en liquidación con envío | S-20, S-20i, S-20j, S-21; JS "Detallada" | OK |
| D-4 «No recibida» sin cambios (51415 / 51435) | S-28, S-31 | OK |
| Concurrencia S-27 A a D | `concurrencia_062.ps1` | OK |
| HU-9 Bot | Fuera de alcance (D-7) | N/A |

### Bugs encontrados

Ninguno nuevo.

1. **[Info] Pendientes de entorno:** S-29 (copia de development con K-FD19101057) y Q-5 (navegador: verificación visual, 5 estados de interfaz, WCAG 2.1 AA, incluido el modal de F-1). Pantallas no analíticas, sin gráficas.
2. **[Info] S-27 D:** solo se probó el orden en que Devolver gana; el contrario no está probado.
3. **[Info] Enmienda 1 del ADR 020** pendiente de ratificación del architect y del dueño.
4. **[Info] Decisión del dueño por confirmar:** `FACTURA_ENVIOS_ASIGNAR` basta para asignar ENVIOS.

### Archivos de prueba

Sin archivos nuevos. README sin cambios: las cifras ya coinciden.

### Línea para `Inicio.md`

`- [[QA - Pago aplicado en devolucion y reasignacion]] - ronda 4 APROBADO: 3293 C#, 1319 JS, 062 en limpio 16 OK, casos 70 OK, concurrencia 4 OK, salto D-5 cerrado (#287)`
