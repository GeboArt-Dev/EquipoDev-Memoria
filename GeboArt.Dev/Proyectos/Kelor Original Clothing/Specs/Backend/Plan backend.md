---
tags: [kelor, plan]
origen: "backend/docs/PLAN.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Investigación: Entrega a domicilio pagada

Fecha: 2026-09-25. Alcance: explicar la ausencia del selector en Pedidos; sin cambios funcionales, commit ni despliegue.

## Plan y verificación

- [x] Revisar selector, catálogo de modalidades y reconocimiento de pagos.
- [x] Comparar historial anterior/posterior al cambio.
- [x] Consultar PR, issues y comentarios en GitHub.
- [x] Contrastar documentación y migración SQL relacionada.
- [x] Documentar causa, alcance y explicación para el cliente.

## Resultado

El commit `0833cae960418e5300982018186d889529ab6693`, del 15 de abril de 2026, eliminó explícitamente la opción `DELIVERY_PAGADA` del selector de administradores y fusionó los permisos de vendedor `DELIVERY || DELIVERY_PAGADA` en una única opción `DELIVERY`, rotulada ENTREGA A DOMICILIO. Se integró mediante el [PR #99](https://github.com/Kelor-Original-Clothing/backend/pull/99), fusionado ese día a las 14:44:13 UTC. Esa es la fecha de integración, no una fecha de despliegue verificada.

La motivación técnica consta en el PR (unificar modalidades) y en `CapaEntidad/PedidoModalidadCatalogo.cs:54`: «Canonico: PAGADA no es modalidad distinta». El catálogo convierte las variantes pagadas a ENTREGA_A_DOMICILIO y persiste DELIVERY. El selector actual conserva la fusión en `CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.ui.js:483`; la rama de administrador tampoco incluye la opción pagada.

`PedidosController.cs:48-71` aún reconoce una entrega pagada por alias histórico, por PAGO + TRANSFERENCIA >= TOTAL con total positivo, o por ciertas notas de pago. Puede producir el rótulo ENTREGA A DOMICILIO PAGADA. Esto prueba que existe tratamiento de pedidos pagados, pero no acredita un reemplazo equivalente del selector manual ni valida el flujo completo de cobro.

## Issues y comentarios

- [Issue #24](https://github.com/Kelor-Original-Clothing/backend/issues/24): enumera DELIVERY y DELIVERY_PAGADA por separado; solicita actualización de permisos sin reiniciar sesión y no romper las demás modalidades. Sin comentarios al consultar. No solicita fusionarlas.
- [Issue #57](https://github.com/Kelor-Original-Clothing/backend/issues/57): exige distinguir entrega normal (total a recolectar) y pagada (nota Pagada, sin total a recolectar). El comentario del 23 de agosto indica que se adaptaron las etiquetas; no autoriza retirar el selector. Sigue abierto al consultar.
- PR #99: sin comentarios generales, revisiones ni comentarios de revisión al consultar. El commit tampoco tiene comentarios. No se encontró en las fuentes revisadas una aprobación comercial explícita para suprimir la selección manual.
- Se buscaron issues abiertos y cerrados por modalidad, pagada, DELIVERY_PAGADA y domicilio/paga. La conclusión sobre ausencia de aprobación se limita a las fuentes revisadas.

## Documentación y base de datos

Los README existentes no explicaban expresamente la retirada del selector. README.md sí documenta restricciones para pedidos a domicilio con pago aplicado.

`../DataBaseMs/migrations/2026-04-15_normalizacion_modalidades_pedidos_existentes.sql` propone convertir variantes históricas, incluida DELIVERY_PAGADA, a DELIVERY en PEDIDOS_WEB. Declara como propósito reducir variaciones que afectan visibilidad/coherencia. Su modo predeterminado es preview (`@APLICAR = 0`); no se verificó su ejecución en producción y no es necesario que se haya ejecutado para que desaparezca el selector.

## Explicación sugerida para el cliente

La opción se retiró como selección independiente en una actualización que unificó las modalidades de entrega. Desde ese cambio, ambas variantes aparecen como Entrega a domicilio y el sistema conserva lógica para identificar pedidos pagados a partir de sus datos. Sin embargo, ya no permite escoger directamente la variante Pagada en ese selector. La retirada está confirmada en el código y el historial; no encontramos una solicitud explícita del negocio para eliminar esa selección en las fuentes revisadas. Si la operación necesita indicar el pago anticipado al crear el pedido, se debe revisar y corregir ese flujo preservando la separación entre entrega y pago.

## Límites y estado

## Ampliación: recorridos de pago (2026-09-25)

- README.md:21 documenta la restricción: pedidos ENTREGA A DOMICILIO con pago aplicado no permiten Editar ni Recuperar; Anular solo para administradores. No es una instrucción para registrar pagos.
- Frontend: CartCheckoutView.tsx:7841 presenta COD o CARD para entrega a domicilio. CARD prepara el pago (línea 6012), envía a Azul (6102) y confirma el retorno (6436). Las rutas API prepare/confirm delegan en AZUL_PAGO_PREPARAR_WEB y AZUL_PAGO_CONFIRMAR_WEB.
- Backend web: CarritoController.cs:5759 verifica aprobación; materializa el pedido mediante PEDIDOS_PEDIDO_INSERTAR_DELIVERY_WEB (6924), sincroniza detalle y lo continúa (7222). La referencia Azul se construye en ordenFinal.TRANSFERENCIA (6192).
- Brecha por validar: la rama delivery del objeto pedidoContinuarAdmin (7206 en adelante) no asigna PAGO ni TRANSFERENCIA; CD_Pedidos.cs:2949 tampoco los envía al procedimiento de continuación local/delivery. La inserción delivery de la migración 2026-04-19 inicializa ambos en cero. No se encontró una nota automática PAGO WEB CONFIRMADO en el productor revisado. Por tanto, no se debe garantizar que una compra aprobada por Azul llegue identificada como pagada en Pedidos sin comprobar datos y procedimientos desplegados.
- Vendedor directo: el mismo commit 0833cae quitó DELIVERY_PAGADA de ContinuacionTipoRequiereTransferencia. Hoy pedido-registros.continuacion.js:109-112 abre captura de transferencia solo para ENVIOS y RECOGIDA. DELIVERY continúa sin ese formulario. No existe un reemplazo equivalente en este recorrido de creación de Pedidos.
- Factura Delivery conserva operaciones posteriores de transferencia y efectivo (Views/Factura_Delivery/Consulta.cshtml:2698,2914,2968), vinculadas a facturas/asignaciones. Su existencia no equivale a registrar un pedido prepagado desde Pedido_Registros; no se validó su disponibilidad para el rol vendedor ni su efecto completo en producción.

### Límite de verificación

Revisión estática sobre development, HEAD `44329c080726d789d8841e98d47fd6038f1eb582`, más consultas de GitHub. No se probó la UI desplegada, no se consultó producción ni se modificaron datos. No se ejecutaron pruebas funcionales porque no se cambió código. Se preservaron los cambios locales preexistentes en ClienteController.cs y el archivo no rastreado `exit`.


## Integracion development_2 hacia development ? 2026-10-02

La integracion tiene prioridad sobre la reintegracion de entregas pagadas, que queda pendiente como tarea separada.

- Base comun: 017c64d (2026-06-01). Destino: bb12081. Origen: 685798b (Daneury, 2026-09-25).
- 78 commits exclusivos del destino y 1 del origen; 431 archivos modificados por origen.
- Trabajo aislado: rama integration/development-2-20261002; las ramas originales permanecen intactas durante la validacion.
- [x] Actualizar referencias remotas y comprobar arbol limpio.
- [x] Ejecutar merge de tres vias sin commit: 17 archivos con conflictos.
- [x] Resolver conflictos preservando funcionalidades de ambos historiales.
- [x] Revisar equivalencia de pantallas refactorizadas y configuracion; inventariar contratos SQL.
- [ ] Confirmar en staging los seis procedimientos SQL sin definicion local y ejecutar pruebas funcionales.
- [x] Compilar Admin y Tienda, revisar scripts y referencias de publicacion.
- [x] Documentar evidencia y limites; integrar mediante merge local sin despliegue automatico.

### Resoluciones y evidencia de la integracion

- Se mantiene el historial de ambos padres mediante merge, sin squash ni reescritura del commit de Daneury.
- Se conservan sus pantallas parciales, scripts Js/CSS, metodos async/Dapper y operaciones nuevas.
- Vendedores: se combinan los metodos nuevos con el conteo de leads de WhatsApp de development.
- Pedidos: se conserva VendedorWebId, cliente generico solo para LOCAL, validacion de codigo cero, direccion y correcciones de carrito.
- Delivery: se conservan NFACTURA y ESTADO_FECHA y el parseo de fechas ampliado.
- Factura local: los filtros por estado pasan al script nuevo y se normalizan en mayusculas; no se repone la pantalla monolitica.
- Envios: se traslada la correccion que evita sumar envio al subtotal en el nuevo editor; se conserva la separacion de envio en impresion.
- Reporte de gastos: se preservan sus siete endpoints utilizados por la pantalla existente y ocho metodos de negocio/datos con sus SP originales; se conservan CODIGO en los DTO. Inventario, proveedores agotados y devoluciones apuntan a las consultas equivalentes nuevas.
- Se eliminan nueve entradas copiadas y no utilizadas de _ConfiguracionRutas que apuntaban a acciones inexistentes. Cuatro rutas de la pantalla Tienda ya estaban ausentes en development; se documentan sin ampliacion de alcance.
- Se mantiene la eliminacion de Web.Staging.config, la configuracion de destinos/conexiones y CORS de development, asi como customErrors=On. Se alinea Microsoft.Bcl.AsyncInterfaces con la version 10.0.8 requerida por las dependencias nuevas.
- Los recursos Logo_Blanco.webp y Logo_Horizontal.webp no fueron entregados en Git ni existen en el checkout original: las vistas utilizan LogoKelor.webp y LogoKelor_Etiqueta.jpg ya versionados. Se conserva el diseno de las pantallas.
- Se corrige la restauracion de sesion introducida por development_2: ID_Kelor/Usuario_Kelor no autentican ni crean administradores. Se requiere ticket firmado vigente y usuario coincidente/activo; AJAX devuelve 401 sin conversion a 302.
- La comparacion byte a byte (normalizando CRLF) preserva los archivos exclusivos de development salvo docs/PLAN.md y el ajuste intencional de Microsoft.Bcl.AsyncInterfaces en packages.config. CarritoController, ClienteController, servicios de notificaciones y workflow CI/CD permanecen iguales a development.

### Validacion ejecutada

- Restore de KelorMVC.sln con MSBuild /t:Restore /p:RestorePackagesConfig=true.
- Compilacion Release de CapaPresentacionAdmin y CapaPresentacionTienda: sin errores.
- Compilacion de vistas Admin con /p:MvcBuildViews=true: sin errores, incluida la repeticion final tras los ajustes.
- Empaquetado /t:Package de Admin y Tienda: correcto. Solo generacion local, no despliegue.
- node --check: 66 archivos JavaScript modificados por la rama origen, sin errores.
- node tests/merge-development-2-regressions.js: filtros/toggle de estados y subtotal sin doble envio correctos.
- tests/merge-development-2-regressions.cs: nueve comprobaciones de autenticacion reales, incluyendo cookie auxiliar falsificada, ticket malformado, ticket valido con vendedor, ticket vencido y HTTP 401 AJAX. Se compila con csc referenciando System.Web.dll y las DLL de Admin/CapaEntidad/CapaNegocio/System.Web.Mvc; ejecutable temporal retirado despues de probar.
- Los builds reportan advertencias de dependencias antiguas y llamadas async sin await ya presentes en la rama recibida; no se afirma una auditoria completa de esos modulos.

### SQL y salida a staging

El inventario docs/merge-development-2-sql.json registra 212 procedimientos nuevos referenciados por development_2 frente a la base comun. Actualizacion 2026-10-02: se encontraron las 212 definiciones locales. El usuario agrego los seis archivos antes faltantes:

1. sp_Compra_Devolucion_Buscar_Codigo
2. sp_Compra_Devolucion_Producto_Eliminar
3. sp_Compra_Reporte_Proveedor
4. sp_Compra_Reporte_Rango_Fecha
5. sp_Factura_Electronica_Modificar
6. sp_Gastos_Anular

El usuario confirmo posteriormente que los seis archivos fueron exportados desde la BD. No se ejecutaron migraciones ni consultas contra bases remotas, cobros ni envios de correo. Pendiente antes de publicar: validar login y permisos de vendedor/admin, pedidos/WhatsApp, cobro/facturacion local, envios y entregas/asignaciones, reportes y anulaciones. El workflow despliega con push a development: no realizar push hasta completar esa verificacion.

La reintegracion de ENTREGAS A DOMICILIO PAGADAS se realiza despues del merge, en la seccion de implementacion del 2026-10-02 al final de este documento.

Verificador reproducible: `powershell -File tests/verify-merge-development-2.ps1` (opcional `-MSBuild` para indicar la instalacion). Ejecucion final: restore, builds, pruebas JavaScript y nueve pruebas C# correctos.

### Verificacion de los seis SP agregados (2026-10-02)

- [x] Localizados los seis archivos y las 212 definiciones del inventario.
- [x] Los nombres de parametros de los seis SP coinciden con CapaDatos. RESULTADO/MENSAJE son OUTPUT en e-CF y gastos; gastos devuelve ademas Resultado/Mensaje como espera Dapper.
- [x] El usuario confirma que los seis SP fueron exportados de la BD.
- [ ] Ejecutar pruebas funcionales en el entorno de validacion.

Los seis archivos estan sin seguimiento en Git en DataBaseMs al revisar; no se hizo commit ni se ejecutaron scripts. La revision de contratos es estatica, no una certificacion funcional. En staging verificar especialmente conversion de importes formateados a decimal en consultas de compras y la longitud de HORA (NCHAR(7)) en eliminacion de productos de devolucion.


## Reintegracion de ENTREGA A DOMICILIO (Pagada) - 2026-10-02

El usuario confirma que la exclusion del catalogo del 15 de abril fue accidental. Se restaura la opcion explicita con el codigo historico `DELIVERY_PAGADA`. Los seis SP del merge fueron exportados de la BD, segun confirmacion del usuario; no se solicita reinstalarlos por haberlos agregado al repositorio.

- [x] Restaurar catalogo, permisos del vendedor, selector y direccion/costo de domicilio.
- [x] Solicitar referencia y pago completo al continuar; conservar borradores editables sin pago.
- [x] Persistir referencia como texto y monto como dinero; continuacion atomica con bloqueo y reconocimiento de reintentos identicos.
- [x] Propagar pago aprobado de Azul a Pedidos y usar facturacion de entrega prepagada, incluidas pantallas v3 y legacy.
- [x] Validar regresiones y compilacion de Admin/Tienda/vistas; actualizar README.
- [ ] Prueba funcional con BD y pago de prueba en entorno autorizado (sin ejecutar pagos reales).

La implementacion reutiliza las tablas existentes y la facturacion `PEDIDOS_PEDIDO_FINALIZADO_DELIVERY_PAGINA_WEB`; no agrega procedimientos ni modifica los seis exportados. La continuacion de entrega pagada usa una transaccion en CapaDatos para registrar `PEDIDOS_WEB.PAGO`, la referencia textual y `FACTURA_TRANSFERENCIA_WEB` juntos. Repetir la misma referencia y monto devuelve exito sin reinsertar; otro pago o una factura existente se rechazan. Un borrador de modalidad pagada con PAGO=0 no se considera cobrado.

Verificacion reproducible: `powershell -File tests/verify-entrega-prepagada.ps1 -IncludeSql` (requiere SQL LocalDB y el repositorio DataBaseMs junto a backend). Sin `-IncludeSql` ejecuta compilaciones y pruebas sin base de datos. Pasaron Admin/Tienda, Razor en carpeta aislada, regresiones de autenticacion, catalogo/permisos/modalidad, payload y validacion del pago. La prueba LocalDB con las tablas exportadas verifico persistencia, referencia alfanumerica/numerica, total vigente, reintentos simultaneos sin duplicados, rechazo de conflictos y rollback si falla la insercion de transferencia. No se consulto ni modifico la BD del cliente; no se ejecuto un cobro Azul. Validacion funcional pendiente: vendedor con permiso exclusivo DELIVERY_PAGADA, borrador/cancelacion del modal, pago completo con referencia alfanumerica, reintento, conflicto de referencia, factura/etiqueta sin saldo a cobrar, y compra web de prueba aprobada/rechazada.


### Verificacion historica del formulario de pago (2026-10-02)

El padre directo del commit que retiro DELIVERY_PAGADA (`0833cae960418e5300982018186d889529ab6693`) es `127b17eb98d2e9038f41b98cd412fadd42a73d1f`, del 15 de abril de 2026 a las 09:52:45 -04:00. Ese es el snapshot inmediatamente anterior a la retirada; conserva el selector independiente y la captura de transferencia al continuar. No es una prueba de despliegue ni de funcionamiento contra la BD de ese momento.

En ese snapshot, Pedido_Registros.cshtml contiene FormModal_Transferencia con Numero de Transaccion y Monto. No se encontro un selector de efectivo/tarjeta/transferencia en ese formulario ni en los scripts de Pedidos. Tambien se revisaron las versiones 7672a01 (21 de marzo) y 5fbba45 (19 de febrero, primera version encontrada de la vista), que capturan referencia y monto. La busqueda del historial disponible de esta vista/scripts por forma de pago no localizo el selector mencionado por el usuario. No se concluye que nunca existiera en otra pantalla, rama no disponible o version no registrada. La reintegracion actual recupera la captura de transferencia; no implementa eleccion de varias formas de pago.


### Referencia aceptada: version anterior al dia 15 de abril

El usuario solicita conservar el recorrido anterior al dia 15, sin agregar un selector nuevo de formas de pago. La ultima version encontrada en la ascendencia del cambio antes de 2026-04-15 00:00 -04:00 es `00f2a053deb00ac6ad2902a701755030ce0200ce` (13 de abril, 19:28:38 -04:00). Los cuatro archivos de UI del recorrido (vista Pedido_Registros y scripts init/ui/continuacion) no tienen diferencias entre ese commit y `127b17e`, del dia 15 previo a la retirada.

- [x] Comparar el modal actual contra `00f2a05`: ABRIR_CONFIGURACION_PEDIDO_MODAL es identica. Ambas modalidades comparten zona/destino, direccion, contacto, costo y nota.
- [x] Comparar Continuar_Pedido y ContinuacionTipoRequiereTransferencia: identicas a la referencia historica tras la reintegracion. El pago se captura al continuar el pedido con productos, separado del modal de configuracion.
- [x] Pruebas de apertura del modal: estados 1/7 abren FormModal_Transferencia, estado 4 abre FormModal_Transferencia_Procesado; DELIVERY normal continua sin captura anticipada.

No fue necesario reemplazar el modal ni mover el pago dentro de su configuracion. Se mantienen las correcciones de persistencia y validacion ya implementadas.


### Comparacion del diseno del modal contra 00f2a05 (13/abril)

Comparacion del arbol de trabajo actual con el snapshot historico, normalizando saltos de linea:

| Elemento | Resultado |
| --- | --- |
| Views/Pedidos/_PedidoRegistrosOverlays.cshtml | Archivo identico: contenedor modal-xl, centrado y desplazable; titulo/subtitulo; botones Cerrar/Continuar. |
| Pedido_Registros.cshtml: CLIENTES_DELIVERY | HTML identico: zona, destino y direccion; mismas clases de columnas y controles. |
| Pedido_Registros.cshtml: CLIENTES_ENVIOS2 | HTML identico: celular, Actualizar y costo; mismas clases de columnas y controles. |
| Pedido_Registros.cshtml: CLIENTES_DELIVERY2 | HTML identico: bloque de nota. |
| CSS especifico del modal, host y .pedido-mode-card | Reglas identicas: fondo, separacion de bloques, bordes, titulos, etiquetas y botones. |
| Content/Site.css | Archivo identico; conserva los estilos base. |
| ABRIR_CONFIGURACION_PEDIDO_MODAL | Funcion identica; DELIVERY y DELIVERY_PAGADA comparten bloques y titulo. |
| Layout y carga global de recursos | Cambiaron: antes site-styles.min.css; ahora bundle Content/css, variantes Bootstrap de DataTables, Font Awesome y CSS adicional de SweetAlert. El CSS adicional esta limitado a .sweet-alert, no al modal de configuracion. |

Conclusion: no se encontro un rediseno propio de este modal entre 00f2a05 y el codigo actual. Su estructura corresponde a la captura aportada. Los cambios de recursos globales pueden afectar detalles de presentacion (por ejemplo iconos), pero no agregaron ni retiraron campos en este formulario. No se realizo una comparacion pixel a pixel de dos versiones desplegadas; no se afirma identidad visual absoluta. No se modifico codigo funcional en esta comparacion.


### Ampliacion del historial de seleccion de pago - 2026-10-03

Ante la observacion del usuario, se actualizo origin (`git fetch origin`) y se amplio la busqueda a todas las referencias locales/remotas disponibles, versiones antiguas y copias .bak de Pedidos. Se examinaron 399 blobs historicos distintos de vistas/scripts de Pedidos: ninguno contiene un select relacionado con pago, efectivo, tarjeta o transferencia. La revision adicional de 242 blobs de Registro no encontro efectivo ni forma de pago; las coincidencias de tarjeta corresponden a tarjetas visuales del catalogo. Este alcance no incluye cambios nunca versionados ni ramas eliminadas cuyos objetos no sean alcanzables.

Hallazgo relacionado confirmado en `00f2a053deb00ac6ad2902a701755030ce0200ce`:
- `Views/Factura_Delivery_Pagina/Consulta.cshtml`: modal FormModal_PAGO_RECIBIR_TODAS, titulo Forma de Pago al Recibir Todas con una Transferencia (lineas 1128-1184), incluye importes de efectivo y transferencia. Pago_Efectivo (2967) llama FACTURA_DELIVERY_PAGINA_PAGO_EFECTIVO_WEB; el recorrido de recibir todas llama los endpoints de efectivo (3601) y transferencia (3664).
- `Views/Factura_Delivery/Consulta.cshtml`: formulario equivalente (1132-1188) y acciones de efectivo/transferencia.

Estos formularios operan sobre facturas/asignaciones, no sobre la configuracion inicial de Pedido_Registros. Su existencia confirma elementos de pago en pantallas de entregas anteriores al 15 de abril, pero no demuestra que sean el formulario recordado por el usuario. Se mantiene abierta esa identificacion; no se presenta la restauracion de transferencia como prueba de haber recuperado un selector multiforma. No se modifico codigo funcional durante esta investigacion.


### Rastreo del evento de seleccion en Pedido_Registros - 2026-10-03

En 00f2a05, el cambio de cmbTipo_Factura_Header copia el valor a cmbTipo_Factura, ejecuta SolicitarOverlayModalidad y llama TIPO_PEDIDO_MOSTRAR_OCULTAR_DIV_CLIENTES_PEDIDO. Su rama DELIVERY/DELIVERY_PAGADA invoca ABRIR_CONFIGURACION_PEDIDO_MODAL(modalidad), que monta CLIENTES_DELIVERY, CLIENTES_ENVIOS2 y CLIENTES_DELIVERY2. Son direccion/zona/destino, contacto/costo y nota. No hay una bifurcacion de formulario de pago para DELIVERY_PAGADA en ese evento.

Se localizaron dos variantes historicas del montaje del modal entre las versiones de Registro disponibles. La segunda esta en Pedido_Registros.20260319_114112.bak.cshtml: InicializarFormularioPedidoInline mueve todo #PEDIDOS_CREAR .card-body al modal, en vez de los tres bloques seleccionados. Por ello el formulario antiguo de esa copia contenia mas elementos, incluidos datos de cliente y selector de modalidad; contiene tambien un selector Banco dentro del bloque de envios. Esto corrige cualquier generalizacion de que todos los modales anteriores a abril eran identicos. No acredita seleccion de forma de pago para entrega pagada: la copia tampoco tiene controles de efectivo/tarjeta/forma de pago, y Banco pertenece al bloque de envios. No se ha localizado la variante exacta recordada por el usuario.


## Banco en entrega a domicilio pagada - 2026-10-05

El modal de DELIVERY_PAGADA comparte el selector cboBanco de envio nacional, ademas de zona, destino y direccion. Se reutiliza el mismo control y catalogo, sin duplicar IDs. Al cerrar vuelve a su ubicacion original para conservar el formulario de envios. BANCO_ID viaja en el payload existente y se guarda junto al pago en la transaccion de continuacion. Entrega normal no muestra el banco.

- [x] Reutilizar el selector de banco sin duplicar controles.
- [x] Restaurar su visibilidad al volver a envio nacional.
- [x] Conservar BANCO_ID en el payload y persistirlo con el anticipo.
- [x] Pruebas JS de cambios de modalidad y SQL LocalDB de banco persistido.
- [ ] Confirmar visualmente el modal en el entorno del usuario.


Actualizacion 2026-10-05: Entrega a domicilio pagada incluye Codigo de transferencia junto al banco (maximo 50 caracteres, admite letras y numeros). Se precarga en la confirmacion del anticipo; las correcciones alli se conservan al reabrir. Se limpia al reiniciar/cambiar de pedido. La referencia se persiste al confirmar el pago, junto al monto; completar la configuracion no registra un cobro.

- [x] Campo de referencia junto al banco, limitado a 50 caracteres.
- [x] Precarga y sincronizacion de correcciones en confirmacion de pedidos iniciados y procesados.
- [x] Limpieza al reiniciar/cargar otro pedido y aislamiento entre modalidades.
- [x] Validacion: verify-entrega-prepagada.ps1 -IncludeSql (compilacion Admin/Tienda, Razor, JS, C# y SQL LocalDB); prueba JS adicional de correccion/reapertura aprobada.
- [ ] Verificacion visual del nuevo campo en el entorno del usuario.

## Adaptacion visual del modal de entrega pagada - 2026-10-05

Referencia: tests/stitch_modal_visual_redesign/code.html y screen.png.
Tesis visual: superficie clara, tipografia legible y acento azul del administrador.
Contenido: direccion y nota a la izquierda; contacto, costo y transferencia a la derecha; acciones siempre accesibles.
Interaccion: transicion Bootstrap existente, foco visible y estados hover discretos; respetar movimiento reducido.
Se conservan IDs, catalogos, eventos y confirmacion de pago posterior. Sin Tailwind ni nuevas dependencias.

- [x] Aplicar distribucion adaptable al modal real conservando controles.
- [x] Verificar escritorio/movil y cambios de modalidad: render aislado Playwright a 1280 y 390 px sin desbordamiento; prueba JS aprobada.
- [x] Compilar vistas y actualizar README: verify-entrega-prepagada.ps1 aprobado (Admin/Tienda, JS, C# y Razor).
- [ ] Revision en sesion real del vendedor.

---
Proyecto: [[KOC]]
