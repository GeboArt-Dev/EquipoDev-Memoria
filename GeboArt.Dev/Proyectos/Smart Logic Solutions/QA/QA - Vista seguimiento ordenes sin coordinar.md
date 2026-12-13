---
tags: [Smart Logic Solutions, qa]
tipo: qa
proyecto: Smart Logic Solutions
feature: vista-seguimiento-ordenes-sin-coordinar
issue: 165
entrega: 1 (MVP, hotfix a production, version destino 2.12.6)
vuelta: 1
fecha: 2026-12-13
veredicto: APROBADO
---

# QA - Vista seguimiento ordenes sin coordinar (issue #165, entrega 1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Vista seguimiento ordenes sin coordinar|Spec]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 016 - Vista seguimiento ordenes sin coordinar|ADR 016]] · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Vista seguimiento ordenes sin coordinar|UX]]

Worktree validado: `D:\GeboArt.Dev\SLS-wt-165` (rama `feat/165-vista-sin-coordinar`, base `origin/production` 2.12.5). Sin commit ni push. `VERSION` y `Web.config` sin tocar.

## Veredicto: APROBADO

0 bugs bloqueantes. Observaciones no bloqueantes al final. Las pruebas E2E en navegador (2 puestos, 200 filas, usuario sin ASIGNAR) quedan para development tras el despliegue (regla del dueño: las hace Claude con el navegador interno).

## 1. Ejecucion

| Paso | Resultado |
|---|---|
| Compilacion `MSBuild SLS_MVC.sln /p:Configuration=Debug` | OK (DbMigrator, CapaEntidad, CapaDatos, CapaNegocio, CapaPresentacionAdmin) |
| `DbMigrator validate --dir mssql_database/Migrations` (paso del CI) | OK, 040 reconocida |
| `WhatsAppUnitTests.exe` compilado con la lista de archivos del workflow (incluye `BotSinCoordinarTests.cs`) | **2235 APROBADOS, 0 FALLIDOS** (base production: 2117) |
| `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | **592 pass, 0 fail** (base production: 559) |
| Migracion 040 en LocalDB descartable (esquema minimo con stubs; base eliminada al terminar) | up OK, up repetido OK, casos manuales OK (ver 3) |
| `validar-nota.mjs --proyecto "Smart Logic Solutions" --audiencia usuario` sobre el texto de la nota 2.12.6 | valida, 0 infracciones |
| Secretos / contrasenas / tokens Meta en el diff | ninguno |

## 2. Tabla de verificacion (criterios de la entrega 1)

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 Contenido de la lista (solo SIN_COORDINACION sin gestionar; columnas) | SC09 forma del contrato y claves por fila; SP en LocalDB (la gestionada sale de pendientes, la EN_RUTA nunca entra) | OK |
| HU-01 Motivo legible, nunca el codigo | `wa-sin-coordinar.test.js` textoMotivo (6 textos, plazo configurable, sin codigos) | OK |
| HU-01 Tiempo sin coordinar "2 h 30 min" y avance cada minuto | node textoTiempo (0 min, 59 min, 2 h 30 min, 1 d 3 h); tick 60 s revisado en `WA_Sin_Coordinar_Vista.js` | OK |
| HU-01 Semaforo con umbral 2 h | SC01 (09:30 Vencida, 11:30 Por vencer, 13:30 A tiempo, null Sin ruta; limites exactos) y node nivel | OK |
| HU-01 Lista vacia ("No hay órdenes sin coordinar pendientes", contadores en 0) | Revision de `pintarPendientes` y de los contadores | OK |
| HU-01 Carga de 200 en <= 3 s | No medible sin base real; DataTables `pageLength:50`, un solo GET sin N+1 | PENDIENTE E2E (no cuenta como FALLA de codigo) |
| HU-02 Interno con ASIGNAR ve menu y abre la vista | SC08 permisos; SC09 pagina con `PuedeModificar/PuedeHistorial/EsAdministrador`; `_Menu.cshtml` dentro del bloque Interno con `FACTURA_DELIVERY_ASIGNAR` | OK |
| HU-02 Sin permiso / Cliente / Mensajero: 403 y 0 datos | SC09 (pagina `_SinPermiso` 403, lista y token 403 sin leer la base, no internos 403) | OK |
| HU-02 Sin ASIGNAR no recibe tiempo real | SC12 (token de listas no abre el hub y viceversa, caducado y no interno rechazados, `AuthorizeHubMethodInvocation` = false); SC09 token solo con permiso | OK |
| HU-03 Orden B, A, C, D; vencidas primero; Sin ruta al final | SC04 (+ desempate por CodigoId y orden independiente de la hora) | OK |
| HU-04 Filtros ruta, empresa, motivo, fecha (sin "Sin ruta"), combinados, limpiar, orden conservado | node `aplicarFiltros`/`hayFiltros`; vista con `data-wa-sc-filtro` y "Limpiar filtros" | OK |
| HU-05 Contadores 12 = 3 vencidas, 4 por vencer, 3 a tiempo, 2 sin ruta; globales; cambio de nivel con el tiempo | SC05; node contadores globales; `refrescarTiempos` cada 60 s | OK |
| HU-06 Valor por defecto 2 h | Columna `DEFAULT (2)` + CHECK 1..12; SP lo devuelve en la cabecera (LocalDB) | OK |
| HU-06 Cambio valido con auditoria (usuario, anterior, nuevo, fecha) y efecto en vistas abiertas | SC10 (guarda con usuario y publica `config`); LocalDB: fila en `SLS_WA_CONFIG_HIST` (2 -> 3, usuario), mismo valor no audita | OK |
| HU-06 Valores no validos (0, 13, 2.5, texto) con el texto exacto | SC07, SC10, `wa-config-por-vencer.test.js`; LocalDB 51204 `VALIDACION:porVencerH` | OK |
| HU-06 Solo administradores | SC08 `PorVencerGuardar`; SC10 sin admin 403 y no lee ni guarda; `Config_Por_Vencer` bajo `Configuracion` | OK |
| HU-07 Historial desde la fila sin salir de la vista | `WAPanel.abrirTraza(id,{opener})` en `accionFila`; oculto si no hay `Historial`; SC09 | OK |
| HU-08 Contactar con celular valido (Llamar / WhatsApp, sin cambiar estado) | node `enlacesContacto` (`tel:+18095551234`, `https://wa.me/18095551234`; null y texto raro -> null) | OK |
| HU-08 Celular ausente o no valido deshabilitado "Celular no válido" | `htmlAcciones` (item `disabled`) | OK |
| HU-09 Completar datos con MODIFICAR; resultado en lenguaje sencillo; fila actualizada | SC09 `PuedeModificar`; SC10 publica `cambioMarca`; `WATraza.mensajeCompletar`; recarga tras guardar | OK |
| HU-09 Sin MODIFICAR: accion oculta y peticion directa rechazada | SC09 (solo ASIGNAR no completa); `htmlAcciones` solo con `completar`; endpoint existente `AccionPanelBot.CompletarDatos` | OK |
| HU-09 Dato que ya existe (no sobrescribe) | LocalDB: `YA_TIENE_DATO` (51209); SP identico a la 019 salvo `@setCel` | OK |
| HU-10 Marcar con nota 1 a 500, sale de la lista, aparece en Gestionadas hoy, evento E35 | LocalDB: E35, sale de pendientes y entra en el conjunto 3 con usuario y nota; SC10 publica `cambioMarca` | OK |
| HU-10 Nota vacia o > 500 | `T.validarNota` (cliente, "Escriba una nota de 1 a 500 caracteres"); LocalDB 51204 `VALIDACION:nota` | OK |
| HU-10 Ya gestionada desde otro puesto | SC11 (mensaje "a las 10:05 AM" en hora RD); LocalDB `YA_GESTIONADA:Ana|2026-12-13T..`; no hay segunda gestion | OK |
| HU-10 La orden ya no esta sin coordinar | LocalDB 51207 `NO_SIN_COORDINACION`; `mensajeConflicto` | OK |
| HU-11 Gestionadas hoy (solo de hoy, mas reciente primero, solo lectura, abre Historial) | SC09 rango de hoy RD en UTC; SP `ORDER BY GESTIONADA_UTC DESC`; tabla sin acciones de edicion | OK |
| HU-11 Cambio de dia | node `cambioDeDia`; `alTick` recarga | OK |
| HU-12 Entra una orden / asignada o cancelada / cliente vuelve a responder | SC14 (A1 cancelacion avisa `CambioMarca`; A2 texto del cliente con orden cerrada avisa sin cambio de orden y conserva E13); SC06 `UltimaRespuestaUtc` solo si es posterior | OK |
| HU-12 Gestionada desde otro puesto / datos completados desde otra pantalla | SC10 (A3 en `Factura_Completar_Datos` y `Factura_Delivery_Guardar_Modificar`); SC13 doble emision | OK |
| HU-12 Filtros y foco conservados, sin cerrar ventanas | `claveFoco/restaurarFoco`, `revisarModalGestionar` (no cierra el modal, avisa); `refrescarTiempos` no redibuja con foco o menu abierto | OK |
| HU-12 Perdida de conexion ("Sin conexión en vivo", Actualizar, recarga al reconectar) | `WAListas.crearTiempoReal` + `htmlConexion` + boton Actualizar | OK |
| HU-12 Latencia <= 10 s con 2 puestos | Requiere SignalR real | PENDIENTE E2E |
| HU-13 Novedades 2.12.6 solo Interno, "Dónde:", aviso de nuevo una vez | Ver seccion 5; test `2.12.6` y clave `Interno: '2026-12-v2126'` | OK |
| ADR 016 SC15 migracion 040 (compuerta, up repetible, down, nombres, sin indice filtrado) | `BotCapaDatosTests` y casos; revision manual (seccion 3) | OK |
| ADR 016 SC16 novedades sin fijar la version | Ver seccion 5 | OK (observacion O-2) |

Sin criterio de la entrega 1 sin test. Los dos PENDIENTE E2E (carga de 200 y latencia de 10 s) no tienen test automatizable sin infraestructura; se ejecutan en development tras desplegar.

## 3. Migracion 040

- Compuerta `51200` (036, 019 y `fn_SLS_WA_TelefonoE164`) y `GO` por lote. `IF COL_LENGTH` / `IF NOT EXISTS` para columna e indice (sin filtro); `CREATE OR ALTER` para los 4 SP: repetible. Confirmado ejecutando el up dos veces en LocalDB sin error.
- Comparacion textual con la 019: `sp_SLS_WA_Orden_Marcar_Gestionada` y `sp_SLS_WA_Factura_Completar_Datos` difieren de la 019 **solo** en lo que declara el ADR (variable `@porNombre` y mensaje `YA_GESTIONADA:nombre|fecha`; `@submotivo` y la clausula de `@setCel`). Ningun otro SP existente se redefine (no se pisa `Config_Guardar`/`Config_Obtener`; las migraciones 020 a 037 no redefinen estos dos SP).
- Down: compuerta `51291`, el cuerpo de `Factura_Completar_Datos` restaurado es **identico** a la 019 (diff vacio); borra los 2 SP nuevos, el indice y las constraints DF/CK antes de `DROP COLUMN`.
- Casos ejecutados en LocalDB sobre un esquema minimo (la base se elimino): lista con motivos distintos y celular vacio (`CELULAR_E164` NULL, `DATOS_FALTANTES`), rango invalido 51204, umbral 0 y 13 rechazados, 3 guardado con historial y 3 repetido sin auditar (CAMBIO 0), gestionar con E35, `YA_GESTIONADA` con detalle, `NO_SIN_COORDINACION`, nota en blanco, celular editable con `SIN_COORDINACION` + `SIN_WHATSAPP` y `YA_TIENE_DATO` con otro submotivo.
- `mssql_database/tests/040_sin_coordinar_vista_casos.sql` exige una base de development real (`@BD_ESPERADA`); no se ejecuto aqui. Se corre como parte de la prueba E2E en development.
- Aplicar la 040 en production requiere la compuerta del dueño (Nivel 3). La numeracion 040 debe reservarse; el ADR 015 pasa a 041/042.

## 4. Seguridad, tiempo real, orden, semaforo, nota obligatoria

- Permisos: pagina, lista y token = interno + `FACTURA_DELIVERY_ASIGNAR` (`AccionPanelBot.SinCoordinar`, anadido al final del enum); `Completar datos` = `FACTURA_DELIVERY_MODIFICAR` y la UI oculta la accion sin el permiso; umbral = administrador con `[ValidarAntiForgeryAjax]`; Cliente y Mensajero reciben 403 aunque traigan permisos (SC09).
- Hub `sinCoordinarHub`: clave derivada `"sin-coordinar"`; el token de listas no lo abre; el hub no admite invocaciones; el aviso no lleva datos personales; los datos personales solo viajan por HTTP con sesion y permiso (`SinCache()`).
- XSS: todo texto del servidor pasa por `C.esc`; contacto solo con `CelularE164` validado (11 digitos) y `rel="noopener"`.
- Orden: servidor (`tieneRuta`, `SalidaUtc`, `SinCoordUtc`, `CodigoId`), independiente de la hora; el recalculo de 60 s no reordena (SC04).
- Nota obligatoria: validada en cliente (`T.validarNota`), en el SP (`VALIDACION:nota`) y con el contador 0/500; el boton de confirmar es `submit` con validacion previa.

## 5. Novedades y version

- `Notas_Version.js`: entrada `2.12.6` (2026-12-13) con `nuevo` exacto del ADR F-8, mas `mejorado` (umbral) y `corregido` (celular sin WhatsApp); todos `para: ["Interno"]` con "Dónde:".
- `Tutor.js`: `NOVEDADES.Interno` cambia de `2026-12-v2125` a `2026-12-v2126`; Cliente y Delivery sin cambios.
- Prueba `2.12.6` en `Tests/Notas/notas-version.test.js`: comprueba formato, 120 caracteres, ausencia de terminos tecnicos y que no hay puntos para Cliente. No compara contra `VERSION` ni `Web.config` (consulta la nota por su numero, igual que las pruebas de notas anteriores).
- `VERSION` (2.12.5) y `AppVersion` sin modificar: el CI hace el bump. El commit debe ser `fix(whatsapp): ...` para obtener 2.12.6 (con `feat:` saldria 2.13.0).
- F-7 (tarjeta del umbral) **se entrego** (`WA_Config_Por_Vencer.js` + `Configuracion_Bot.cshtml`): HU-06 queda completa, sin el corte documentado en el ADR 2.6.

## 6. Visual Definition of Done (revision estatica del codigo; verificacion visual en navegador pendiente en development)

- Layout: App Shell existente (`_Layout` + menu lateral con enlace `ajax-link` y icono `fa-circle-pause`); vista operativa en tabla `wa-tabla-mov` por decision del ADR 016 (sin Bento Grid, sin libreria nueva). Aceptable: pantalla operativa, no analitica.
- KPI: 3 tarjetas con fondo pastel (`bg-secondary/warning/danger bg-opacity-10`), icono vectorial Font Awesome y numero; sin delta porcentual (los contadores son conteos, no metricas comparativas; ADR 016 §3 y UX §2.2).
- Graficos: no aplica; pantalla no analitica y el ADR descarta librerias de graficos.
- Estados: carga (esqueleto con `role=status` y `aria-busy`), vacio ("No hay órdenes sin coordinar pendientes", "Ninguna orden cumple los filtros" con boton Limpiar, "Todavía no se gestionó ninguna orden hoy"), error (alerta con Reintentar; conserva los ultimos datos si ya habia), exito (notificaciones y resalte de filas nuevas) y deshabilitado ("Contactar · Celular no válido", Limpiar filtros sin filtros, boton ocupado con spinner).
- Movil: filtros plegados tras boton "Filtros" con contador, `modal-fullscreen-sm-down`, celdas con `data-label`, acciones a ancho completo.
- Accesibilidad WCAG 2.1 AA: nivel con texto ademas del color, `caption` visible solo a lectores, `scope="col"`, tabs con `role=tablist` y teclado (flechas, Home, End), foco visible de 3 px, objetivos de 44 px, `aria-live` con anuncios espaciados 5 s, modales con foco inicial y retorno al disparador, contraste #4b5563 y #1d4ed8 en los controles propios.

## 7. Bugs encontrados

Ninguno bloqueante.

## 8. Observaciones no bloqueantes

| # | Rol | Observacion | Severidad |
|---|---|---|---|
| O-1 | backend | `sp_SLS_WA_Sin_Coordinar_Listar` devuelve `DATOS_FALTANTES` con coma final (`CLIENTE,DIRECCION,CELULAR,`); el ADR dice "sin la ultima coma". El cliente lo tolera (`faltantes()` filtra vacios) y no afecta al comportamiento. Corregir solo si se vuelve a abrir la 040 antes de aplicarla en production | Baja |
| O-2 | frontend | La prueba de novedades usa `notaDe("2.12.6")`, es decir fija el numero de la nota. Es el patron de todas las pruebas de notas previas (2.2.0 ... 2.4.8, J12) y no depende de `VERSION`; si el bump del CI diera otra version la prueba sigue valida porque busca la nota por su numero | Baja |
| O-3 | frontend | "Completar datos" se muestra en todas las filas con MODIFICAR aunque no falte ningun dato; el formulario abre sin campos editables y el servidor responde `YA_TIENE_DATO` con el motivo (comportamiento aceptado por HU-09 "Dato que ya existe") | Baja |
| O-4 | backend | Como anticipa el ADR §2.2, con datos reales casi todas las filas seran Vencida o Sin ruta; revisar P-01 (umbral de 2 h) tras una semana de uso. Es decision de regla, no un defecto | Informativa |
| O-5 | backend | HU-08 dice "10 digitos o mas" y la implementacion usa `fn_SLS_WA_TelefonoE164` (RD 809/829/849 o NANP con 1), mas estricta; deviacion documentada en el ADR §8 | Informativa |

## 9. Pendiente para la prueba en development (tras desplegar)

1. HU-12 con 2 puestos (<= 10 s para entrada, gestion, asignacion/cancelacion, respuesta del cliente y datos completados).
2. HU-01 con 200 pendientes (<= 3 s).
3. HU-02 con un usuario interno sin `FACTURA_DELIVERY_ASIGNAR`, uno Cliente y uno Mensajero (menu, URL directa y hub).
4. Ejecutar `040_sin_coordinar_vista_casos.sql` sobre la base de development con la 040 aplicada.
5. Revision visual de escritorio y movil.

## 10. README

`README.md` actualizado: numero de pruebas (2235 de C#), entrada v2.12.6 en el registro de cambios y seccion 16 con `### 📦 Nuevas Capacidades y Cambios` y `### 🔧 Referencia Técnica de Funciones y Hooks`. La version en `VERSION`/`Web.config` la sube el CI.
