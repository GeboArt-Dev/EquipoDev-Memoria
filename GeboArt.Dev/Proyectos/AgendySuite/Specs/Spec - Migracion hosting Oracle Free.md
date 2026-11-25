---
tags: [AgendySuite, spec]
proyecto: AgendySuite
fecha: 2026-11-21
rol: product-owner
estado: Pendiente de aprobacion del dueno
---

# Spec - Migracion hosting Oracle Free

Indice: [[Proyectos/AgendySuite/Inicio]] | Ficha: [[Proyectos/AgendySuite/AgendySuite]]
Insumos: [[Revelacion/Revelacion - Hosting gratuito produccion]], [[Revelacion/Revelacion - Auditoria tecnica cPanel y portabilidad]]

Diagnostico: `[Seguro]` produccion en cPanel es inestable por causas estructurales (proceso huerfano con watchdog, health acoplado a BD, tunel de BD, CD roto) y no existe una via controlada para publicar solo lo aprobado en local; esta iteracion deja listo un entorno destino en Oracle Cloud Always Free a costo $0 y un pipeline con compuerta del dueno, sin mover datos de produccion ni cambiar el DNS.

Nota de memoria: la herramienta `graph_query_related` no estuvo disponible en esta sesion; el contexto se tomo por lectura directa de las notas del vault citadas arriba.

---

## 1. Objetivo

Resolver la inestabilidad de produccion y el riesgo de publicar cambios no validados. Beneficiarios: el dueno (control total de que llega a produccion), las empresas emisoras usuarias (servicio sin reinicios en cascada) y la continuidad fiscal (XML e-CF conservados 10 anos). Restriccion dura: costo $0 estricto.

## 2. Decisiones del dueno ya tomadas (insumo, no se rediscuten)

| # | Decision | Estado |
|---|---|---|
| D1 | Oracle Cloud Always Free, 1 VM, Docker Compose (Caddy, Next.js, Go) y Postgres propio en la VM; backups a cargo del equipo | Aprobado |
| D2 | Repo GitHub privado, plan Free: sin required reviewers; compuerta = disparo manual + aprobacion por otro medio (issue o tag) | Aprobado |
| D3 | Se mantiene `agendysuite.tetecreativaagency.com`; DNS en Cloudflare | Aprobado |
| D4 | BD ~170 MB; `storage/xml` no existe hoy; `uploads` ~4 KB; XML se conservan minimo 10 anos | Dato confirmado |
| D5 | Costo $0 estricto. Tarjeta en Oracle / Pay As You Go: **Nivel 3, SIN aprobar** | Pendiente |
| D6 | Sin volcado de la BD de cPanel ni ventana de corte. Nada se ejecuta contra la BD de produccion | Restriccion vigente |
| D7 | Reemplazar `.github/workflows/cd.yml` por `deploy-prod.yml` y retirar el `.p12` de la raiz del flujo de despliegue (sin leerlo ni exponerlo) | Aprobado |
| D8 | La DGII no exige IP fija, solo dominio | Dato confirmado |

Consecuencia `[Seguro]`: como D6 excluye la migracion de datos, al cierre de esta iteracion la VM es un **entorno destino listo** (BD vacia o con datos sinteticos) y no emite e-CF reales. cPanel sigue siendo produccion hasta que el dueno autorice datos, ventana y DNS.

---

## 3. Historias de usuario, criterios de aceptacion y prioridad

### Epica A - Portabilidad del backend

**HU-01 - Escucha en todas las interfaces en modo remoto** - Prioridad: **Must**
Como dueno, quiero que el backend en modo remoto acepte conexiones de la red de contenedores, para que el proxy pueda alcanzarlo.
- Dado `STARTUP_ENVIRONMENT=REMOTO` y una direccion de escucha `0.0.0.0:8089` configurada por variable, Cuando arranca el backend, Entonces escucha en `0.0.0.0:8089` y responde 200 en `/api/live` desde otro contenedor de la misma red.
- Dado `STARTUP_ENVIRONMENT=REMOTO` sin direccion de escucha configurada, Cuando arranca, Entonces conserva el comportamiento actual (127.0.0.1) y lo registra en el log.
- Dado el cambio, Cuando se ejecutan los tests, Entonces existe al menos 1 test unitario por cada caso anterior y todos pasan.

**HU-02 - Cadena de conexion unica a la BD** - Prioridad: **Should**
Como operador, quiero configurar la BD con una sola variable `DATABASE_URL`, para no depender del esquema de prefijos LOCAL_/REMOTE_ pensado para cPanel y tunel.
- Dado `DATABASE_URL` definida, Cuando arranca, Entonces se usa como unica fuente de conexion y tiene prioridad sobre las variables por partes.
- Dado `DATABASE_URL` no definida, Cuando arranca en local, Entonces el comportamiento actual no cambia (0 regresiones en `go test ./...`).
- Dado `DATABASE_URL` con parametro de SSL, Cuando conecta, Entonces se respeta el valor indicado en la URL.
- Dado cualquier log o respuesta de error, Cuando falla la conexion, Entonces no aparece la cadena de conexion, usuario ni contrasena (0 ocurrencias verificadas en test).

**HU-03 - Cookies y CORS configurables** - Prioridad: **Must**
Como dueno, quiero que el dominio de la cookie de sesion y los origenes permitidos se definan por variable de entorno, para no depender de valores fijos en el codigo.
- Dado `COOKIE_DOMAIN` vacio, Cuando un usuario inicia sesion, Entonces la cookie se emite sin atributo Domain (host actual).
- Dado `COOKIE_DOMAIN=tetecreativaagency.com`, Cuando inicia sesion, Entonces la cookie se emite con ese Domain, `Secure` y `HttpOnly` en produccion.
- Dado produccion sin `CORS_ALLOWED_ORIGINS`, Cuando arranca, Entonces el proceso termina con codigo distinto de 0 y mensaje que nombra la variable faltante.
- Dado un origen no listado, Cuando hace una peticion con credenciales, Entonces no recibe cabeceras CORS de permiso.

**HU-04 - Arranque bloqueado sin secretos** - Prioridad: **Must**
Como dueno, quiero que produccion no arranque si faltan `JWT_SECRET` o `ENCRYPTION_KEY`, para eliminar el secreto de respaldo fijo en el codigo.
- Dado produccion sin `JWT_SECRET` ni `ENCRYPTION_KEY`, Cuando arranca, Entonces termina con codigo distinto de 0 en menos de 5 s y el mensaje nombra la variable faltante sin mostrar valores.
- Dado el codigo fuente, Cuando se busca un secreto JWT literal de respaldo, Entonces hay 0 coincidencias.
- Dado produccion con ambas variables, Cuando arranca, Entonces las sesiones emitidas con la misma `ENCRYPTION_KEY` antes del reinicio siguen validas (comportamiento del commit 45c9dab preservado, cubierto por test).

**HU-05 - Liveness sin BD y readiness con BD** - Prioridad: **Must**
Como operador, quiero distinguir "el proceso vive" de "la BD responde", para que un fallo de BD no provoque reinicios en cascada.
- Dado la BD detenida, Cuando se consulta `GET /api/live`, Entonces responde 200 con `status` y `version` (formato `vX.Y.Z`) en menos de 200 ms.
- Dado la BD detenida, Cuando se consulta `GET /api/health`, Entonces responde 503 con `status=degradado` y un codigo de error, sin DSN, host ni trazas.
- Dado la BD operativa, Cuando se consulta `GET /api/health`, Entonces responde 200 con `db=ok` y el estado del esquema.
- Dado el orquestador de contenedores, Cuando evalua salud del backend, Entonces usa `/api/live` (no `/api/health`) para decidir reinicios.
- Dado 100 peticiones por minuto desde una misma IP a cualquiera de los dos endpoints, Cuando se supera el limite de peticiones, Entonces el exceso es rechazado (umbral exacto: pregunta abierta P7).

**HU-06 - Reintentos con espera creciente al conectar a la BD** - Prioridad: **Must**
Como operador, quiero que el backend reintente la conexion a la BD si no esta lista, para que un arranque desordenado de contenedores no lo mate.
- Dado la BD disponible 30 s despues que el backend, Cuando arranca, Entonces el backend conecta sin reinicio del contenedor y `/api/health` pasa a 200 en menos de 60 s.
- Dado la BD no disponible durante todo el periodo maximo de reintento, Cuando se agota, Entonces el proceso termina con codigo distinto de 0 y un log por intento con numero de intento y espera aplicada.
- Dado dos procesos arrancando a la vez, Cuando ejecutan tareas de esquema, Entonces solo uno las ejecuta (exclusion verificada por test de integracion).

**HU-07 - Esquema en modo verificacion en produccion** - Prioridad: **Must**
Como dueno, quiero que en produccion el arranque no ejecute cambios de esquema y que estos solo se apliquen en el paso de migracion del pipeline, para que un reinicio nunca altere la BD.
- Dado `SCHEMA_BOOTSTRAP_MODE=verify`, Cuando arranca, Entonces se ejecutan 0 sentencias DDL y se registran las diferencias detectadas.
- Dado `SCHEMA_BOOTSTRAP_MODE=apply` en local, Cuando arranca, Entonces el comportamiento actual se mantiene.
- Dado produccion sin `SCHEMA_BOOTSTRAP_MODE` definido, Cuando arranca, Entonces se asume `verify` (nunca `apply` por omision).
- Dado una migracion de `db/migrations/` ya aplicada cuyo contenido cambio, Cuando corre el paso de migracion, Entonces aborta sin aplicar nada y reporta el archivo.
- Dado una migracion nueva, Cuando corre el paso de migracion, Entonces se aplica una sola vez, en transaccion, y queda registrada con fecha y huella del archivo.
- Dado un esquema nuevo, Cuando cambie, Entonces `db/README.USO.md` y el bootstrap quedan actualizados en el mismo PR.

**HU-08 - Tiempo maximo en llamadas a la DGII** - Prioridad: **Should** - **BLOQUEADA: requiere aprobacion explicita del dueno (toca `internal/dgii/client.go`)**
Como emisor, quiero que una DGII lenta no deje peticiones colgadas indefinidamente, para que el servicio no se degrade.
- Dado la aprobacion escrita del dueno registrada en el vault, Cuando se implemente, Entonces toda llamada HTTP saliente a la DGII tiene un tiempo maximo configurable (valor: pregunta abierta P8).
- Dado un servicio DGII simulado que no responde, Cuando se supera el tiempo maximo, Entonces la operacion devuelve error controlado y el documento queda en un estado reintentable, sin perder el XML firmado.
- Dado el cambio, Cuando se revisa el diff, Entonces `internal/dgii/signer.go` tiene 0 lineas modificadas.

**Regla HU-09 - Firma XML intocable** - Prioridad: **Won't** (en esta iteracion)
Ningun cambio a `internal/dgii/signer.go` forma parte de esta spec. Si surge la necesidad, se detiene el trabajo y se pide aprobacion explicita del dueno.
- Dado cualquier PR de esta iniciativa, Cuando se revisa, Entonces `signer.go` tiene 0 lineas modificadas salvo aprobacion registrada.

### Epica B - Empaquetado

**HU-10 - Imagenes de backend y frontend sin secretos** - Prioridad: **Must**
Como dueno, quiero imagenes reproducibles para la arquitectura de la VM, para desplegar exactamente lo validado.
- Dado el repo, Cuando se construyen las imagenes para `linux/arm64`, Entonces la construccion termina sin errores en CI.
- Dado una imagen construida, Cuando se inspecciona su contenido, Entonces hay 0 archivos `.env*`, `*.p12`, `cert_base64.txt`, `semilla_firmada.xml`, `TunnelConectionPostgress/`, `.exe`, `api_cpanel` o `*.tar.gz`.
- Dado una imagen, Cuando se ejecuta, Entonces el proceso corre con usuario no root.
- Dado una imagen, Cuando se etiqueta, Entonces lleva el SHA del commit y la version `vX.Y.Z`.

**HU-11 - Composicion de servicios con TLS y BD interna** - Prioridad: **Must**
Como operador, quiero levantar proxy, frontend, backend y Postgres con un solo archivo de composicion, para operar la VM de forma repetible.
- Dado la VM con la composicion levantada, Cuando se escanean puertos publicos, Entonces solo 80, 443 y SSH estan abiertos; Postgres (5432) y backend (8089) no son accesibles desde Internet.
- Dado un acceso por HTTP en 80, Cuando llega la peticion, Entonces redirige a HTTPS con certificado valido.
- Dado `/api/*` y `/uploads/*`, Cuando llegan al proxy, Entonces se enrutan al backend; el resto al frontend.
- Dado un reinicio de la VM, Cuando vuelve, Entonces los 4 servicios quedan arriba sin intervencion manual en menos de 5 min.
- Dado la composicion, Cuando se revisa, Entonces los secretos se leen de un archivo en la VM con permisos 0600 y no estan en el repo.

### Epica C - Persistencia, retencion y respaldo

**HU-12 - XML y uploads persistentes** - Prioridad: **Must**
Como emisor, quiero que los XML firmados y los logos sobrevivan a despliegues y reinicios, para no perder evidencia fiscal.
- Dado 1 XML de prueba y 1 logo almacenados, Cuando se ejecutan 3 despliegues consecutivos y 1 reinicio de VM, Entonces ambos siguen disponibles con la misma huella SHA-256.
- Dado un RFCE con XML guardado, Cuando se descarga tras un despliegue, Entonces la descarga devuelve 200.

**HU-13 - Retencion de XML minimo 10 anos fuera de Oracle** - Prioridad: **Must**
Como dueno, quiero que cada XML e-CF tenga una copia fuera de Oracle conservada al menos 10 anos, para cumplir la obligacion fiscal aunque Oracle recupere la VM.
- Dado un XML firmado nuevo, Cuando pasa el ciclo de copia (frecuencia: pregunta abierta P3; propuesta 24 h), Entonces existe una copia off-site fuera de Oracle con la misma huella SHA-256.
- Dado el inventario de XML de la VM y el off-site, Cuando se ejecuta la verificacion mensual, Entonces el 100% de los XML de la VM estan en el off-site y la diferencia se registra en el vault.
- Dado un XML con antiguedad menor a 10 anos, Cuando corre cualquier proceso de limpieza, Entonces no se borra (0 eliminaciones).
- Dado un XML en el off-site, Cuando se restaura una muestra de 10 archivos al azar, Entonces el 100% coinciden en huella.

**HU-14 - Backups diarios de Postgres cifrados y fuera de Oracle** - Prioridad: **Must**
Como dueno, quiero un backup diario cifrado de la BD fuera de Oracle, para recuperar el servicio si la VM se pierde.
- Dado un dia de operacion, Cuando termina la ventana de backup, Entonces existe 1 backup cifrado fuera de Oracle con antiguedad menor a 24 h (RPO propuesto 24 h, a confirmar en P3).
- Dado un backup fallido, Cuando ocurre, Entonces el dueno recibe aviso por un canal $0 en menos de 1 h (canal: pregunta abierta P9).
- Dado la politica de retencion (propuesta del architect: 30 diarios y 12 mensuales; pendiente P3), Cuando se revisa el destino, Entonces el numero de copias coincide con la politica.
- Dado un backup, Cuando se inspecciona, Entonces no se puede leer sin la clave de cifrado, que no esta en el repo ni en GitHub.

**HU-15 - Restauracion probada** - Prioridad: **Must**
Como dueno, quiero restauraciones ensayadas, para saber que los backups sirven.
- Dado el backup mas reciente, Cuando se restaura en un entorno aislado (nunca sobre produccion), Entonces el conteo de filas de EM001, CL001, FA001, FA002, CO001, DG001 y PA001 coincide 100% con el origen y `/api/health` responde 200.
- Dado un mes calendario, Cuando cierra, Entonces existe 1 nota en el vault con fecha, backup usado, duracion y resultado del ensayo.
- Dado la perdida total de la VM, Cuando se ejecuta el procedimiento de reconstruccion con los backups off-site, Entonces el servicio vuelve en una VM nueva en menos del RTO acordado (propuesto 8 h, a confirmar en P3).

**HU-16 - Decision sobre Google Drive como destino off-site** - Prioridad: **Should**
Como dueno, quiero un criterio objetivo para decidir si Google Drive sirve como respaldo de XML y backups, para no comprometerme con un destino que falle con varias empresas cliente.
Criterio de decision (se usa Drive si se cumplen TODOS; si falla alguno, se busca otro destino $0 y se escala al dueno):
1. Titularidad: la cuenta Drive destino pertenece a una cuenta controlada por el dueno de AgendySuite (no por cada empresa cliente), o el dueno decide explicitamente usar el Drive de cada empresa (P4).
2. Capacidad: el volumen proyectado a 10 anos (XML de todas las empresas + backups retenidos) es menor al 70% de la cuota gratuita disponible.
3. Separacion: los XML de cada empresa quedan en carpetas separadas por RNC y una empresa no puede ver los de otra.
4. Restauracion: la prueba de HU-15 se completa desde Drive en menos del RTO acordado.
5. Independencia: la autorizacion del Drive destino no depende de la VM de Oracle (si la VM se pierde, los archivos siguen accesibles).
- Dado el inventario actual y la proyeccion de volumen, Cuando se evalua el criterio, Entonces queda registrada en el vault una nota de decision con el resultado de los 5 puntos y los numeros usados.

### Epica D - Pipeline "solo lo aprobado"

**HU-17 - Pipeline de produccion que reemplaza `cd.yml`** - Prioridad: **Must** (aprobado por el dueno, D7)
Como dueno, quiero que solo llegue a la VM codigo que paso por Development, PR a Production con CI verde y tag de version, para que nada sin validar se despliegue.
- Dado el repo, Cuando se completa la historia, Entonces `cd.yml` ya no existe o no se dispara, y `deploy-prod.yml` es el unico workflow con acceso a la VM.
- Dado un push a cualquier rama, Cuando ocurre, Entonces no se despliega nada (0 ejecuciones del job de despliegue).
- Dado un tag `vX.Y.Z` cuyo commit no pertenece a `Production`, Cuando se dispara el pipeline, Entonces falla en la validacion antes de construir.
- Dado un tag cuyo commit no tiene CI en verde, Cuando se dispara, Entonces falla en la validacion.
- Dado un tag valido, Cuando corre la validacion, Entonces son bloqueantes: build, vet y tests de Go; build arm64; tipos, lint y build del frontend; chequeo de higiene de secretos; migraciones referenciadas versionadas en git.
- Dado la version del tag, Cuando se compara, Entonces coincide con la de `README.md` y `package.json`; si no, falla.
- Dado dos disparos simultaneos, Cuando ocurren, Entonces solo uno despliega a la vez (el segundo espera).

**HU-18 - Compuerta manual del dueno** - Prioridad: **Must**
Como dueno, quiero aprobar cada despliegue de forma explicita por un medio distinto al propio disparo, para que nadie mas pueda publicar en produccion.
- Dado un pipeline que paso la validacion, Cuando llega a la compuerta, Entonces se detiene y abre o actualiza una solicitud de aprobacion (issue) visible para el dueno.
- Dado que el dueno aprueba por el medio definido, Cuando se registra, Entonces el pipeline continua; si otra cuenta lo intenta, no continua.
- Dado que el dueno rechaza o no responde en el plazo maximo (pregunta abierta P6), Cuando vence, Entonces el pipeline termina sin tocar la VM.
- Dado cada despliegue, Cuando termina, Entonces queda trazabilidad de quien aprobo, cuando, que tag y que SHA.

**HU-19 - Backup previo y migraciones en el despliegue** - Prioridad: **Must**
Como dueno, quiero que cada despliegue haga un backup antes de migrar, para poder volver atras.
- Dado la aprobacion, Cuando inicia el despliegue, Entonces se crea un backup de BD y una instantanea de XML/uploads antes de cualquier migracion; si el backup falla, el despliegue se detiene sin cambios.
- Dado migraciones pendientes, Cuando se aplican, Entonces cada una corre en transaccion; si una falla, se revierte y el despliegue se detiene con la version anterior en servicio.
- Dado una migracion de la version N, Cuando se revisa en PR, Entonces es compatible con el binario N-1 (solo aditiva); si no lo es, el PR lo declara y exige aprobacion del dueno.

**HU-20 - Prueba de humo y rollback automatico** - Prioridad: **Must**
Como dueno, quiero que un despliegue fallido vuelva solo a la version anterior, para minimizar el tiempo de caida.
- Dado la nueva version levantada, Cuando corre la prueba de humo, Entonces verifica: `/api/live` 200 con la version esperada, `/api/health` 200, login con usuario de prueba no fiscal, pagina `/` 200.
- Dado que alguna verificacion falla, Cuando termina el humo, Entonces se restaura la imagen anterior en menos de 5 min y `/api/live` reporta la version previa.
- Dado un rollback automatico, Cuando ocurre, Entonces la BD no se restaura automaticamente; restaurar BD requiere aprobacion del dueno (Nivel 3).

**HU-21 - Rollback manual a una version anterior** - Prioridad: **Must**
Como dueno, quiero volver a un tag anterior bajo demanda, para revertir un problema detectado despues del despliegue.
- Dado un tag anterior existente, Cuando el dueno dispara el rollback y lo aprueba por la compuerta, Entonces la VM queda con esa version en menos de 5 min y la prueba de humo pasa.

**HU-22 - Retiro del `.p12` del flujo de despliegue** - Prioridad: **Must** (aprobado, D7)
Como dueno, quiero que ningun certificado viaje en el despliegue, para que el unico certificado sea el cifrado en BD por empresa.
- Dado el nuevo pipeline y las imagenes, Cuando se inspeccionan, Entonces hay 0 referencias a archivos `.p12` de la raiz del repo.
- Dado el trabajo de la historia, Cuando se ejecuta, Entonces ningun agente ni log lee, copia o muestra el `.p12`, `cert_base64.txt` ni su contenido.
- Dado `Script/deployment/deploy-cpanel.ps1`, Cuando se decide su futuro, Entonces se registra en el vault (ver P10); no se modifica sin aprobacion por la regla de `Script/deployment/`.

### Epica E - Continuidad a costo $0 y barreras

**HU-23 - Mitigacion del riesgo de recuperacion de la VM por Oracle** - Prioridad: **Must**
Como dueno, quiero detectar a tiempo el riesgo de que Oracle recupere la VM o recorte el plan, y poder reconstruir el servicio, sin pagar.
- Dado la VM en operacion, Cuando se mide semanalmente CPU p95, red y memoria, Entonces el valor queda registrado y se alerta al dueno si alguno queda por debajo del 25% durante 5 dias seguidos (margen sobre el umbral de 20% en 7 dias).
- Dado un aviso de Oracle de recuperacion o cambio de plan, Cuando llega, Entonces existe un procedimiento documentado en el vault que el dueno puede seguir.
- Dado los backups off-site (HU-13, HU-14), Cuando se pierde la VM, Entonces la reconstruccion cumple HU-15 sin depender de nada alojado en Oracle.
- Dado cualquier medida para mantener actividad, Cuando se proponga, Entonces se valida contra los terminos de Oracle antes de aplicarse (P2); no se genera carga artificial sin esa validacion.

**HU-24 - Reconstruccion en VM nueva** - Prioridad: **Should**
Como operador, quiero un procedimiento para recrear la VM desde cero, para no depender de una unica maquina.
- Dado una cuenta Oracle vacia o una VM nueva, Cuando un operador sigue el procedimiento del vault, Entonces el servicio queda operativo con el ultimo backup en menos del RTO acordado, ensayado al menos 1 vez antes de cualquier corte de DNS.

**HU-25 - Barreras contra tocar produccion por accidente** - Prioridad: **Must**
Como dueno, quiero que sea imposible apuntar a la BD de produccion desde desarrollo, para proteger los datos fiscales.
- Dado cualquier maquina de desarrollo o GitHub, Cuando se busca la cadena de conexion de produccion, Entonces hay 0 ocurrencias; solo existe en la VM.
- Dado el backend con perfil de produccion fuera de la VM autorizada, Cuando arranca, Entonces termina con codigo distinto de 0.
- Dado la BD de cPanel, Cuando se ejecuta cualquier tarea de esta iniciativa, Entonces hay 0 conexiones o comandos contra ella (D6).
- Dado GitHub, Cuando se revisan los secretos, Entonces solo existen los de acceso de despliegue a la VM y registro de imagenes; los secretos de aplicacion no estan en GitHub.

---

## 4. Fuera de alcance

- Migracion de datos de cPanel (volcado de BD, copia de XML/uploads, conteo y verificacion): requiere autorizacion explicita futura del dueno (D6).
- Ventana de corte y cambio del DNS en Cloudflare hacia la VM.
- Registro de tarjeta en Oracle o paso a Pay As You Go (Nivel 3, sin aprobar).
- Cualquier gasto, incluido el presupuesto de contingencia de USD 5-7/mes.
- Emision de e-CF reales desde la VM.
- Cambios en `internal/dgii/signer.go`; cambios en `internal/dgii/client.go` salvo HU-08 con aprobacion.
- Plan B (Cloud Run + Neon) y almacenamiento en objeto como cambio de codigo.
- Mas de una instancia del backend (limitadores y WebSocket compartidos).
- Retiro de cPanel y baja del hosting actual.
- Endpoints de receptor electronico para la DGII.

## 5. Riesgos

| Riesgo | Certeza | Impacto | Mitigacion $0 |
|---|---|---|---|
| Oracle recupera la VM por bajo uso (CPU p95, red y memoria < 20% en 7 dias) | [Seguro] existe la regla | Critico: caida total | HU-23 monitoreo y alerta; backups y XML fuera de Oracle (HU-13/14); reconstruccion ensayada (HU-24); dimensionar la VM para subir el porcentaje de uso [Especulando] |
| Oracle recorta o retira el plan gratis (precedente: recorte A1 jun-2026) | [Seguro] | Alto | Composicion portable a otra VM; backups off-site; alternativa de pago solo documentada |
| Sin capacidad A1 en la region al aprovisionar | [Probable] | Medio: retrasa | Reintentos de aprovisionamiento; escalar al dueno si pasa de 14 dias |
| La region home de Oracle no se puede cambiar | [Seguro] | Medio | Elegir region antes de crear la cuenta (P1) |
| Postgres autogestionado sin backup valido | [Probable] | Critico | HU-14 y HU-15 obligatorias antes de cualquier uso real |
| Google Drive no escala o mezcla datos de varias empresas | [Especulando] | Alto | Criterio de HU-16; destino alternativo si falla |
| Generar actividad artificial viola los terminos de Oracle | [Especulando] | Alto | Validar terminos antes (P2) |
| Perdida o cambio de `ENCRYPTION_KEY` | [Seguro] | Critico: certificados y contrasenas en BD ilegibles | Custodia por el dueno fuera del repo; misma clave en la migracion futura |
| Sin datos reales, la VM no prueba carga ni casos fiscales reales | [Seguro] | Medio | Datos sinteticos; prueba real queda para la iteracion de migracion |
| Conectividad DGII desde la VM sin certificado de prueba cargado | [Probable] | Medio | Solo operaciones no fiscales y certificado de prueba si el dueno lo provee (P5) |
| Lint del frontend hoy informativo con deuda pendiente | [Seguro] | Medio: el pipeline bloqueante podria impedir despliegues | Limpiar la deuda o acordar excepcion (P11) |
| Nucleo SQL y cliente DGII sin tests | [Seguro] | Medio | Tests de integracion de bootstrap contra Postgres limpio |

## 6. Dependencias

- Aprobacion de esta spec y luego del ADR de despliegue del architect.
- Cuenta Oracle Cloud Always Free creada por el dueno (sin tarjeta mientras D5 siga pendiente) y region home elegida. `[Probable]` la creacion de la cuenta Oracle exige verificar una tarjeta aun en Always Free; si es asi, esta dependencia choca con D5 y bloquea la iniciativa (P2).
- Acceso del equipo al DNS de Cloudflare solo para crear un subdominio de pruebas, si el dueno lo autoriza (P12); el registro principal no se toca.
- Cuenta o destino off-site $0 fuera de Oracle (HU-16).
- Custodia de secretos de aplicacion por el dueno para cargarlos en la VM.
- Aprobacion explicita del dueno para HU-08 (`client.go`).
- `ci.yml` operativo en `Development` y `Production`.

## 7. Metricas de exito

| Metrica | Meta verificable |
|---|---|
| Despliegues a la VM fuera del pipeline con compuerta | 0 |
| Despliegues con aprobacion del dueno registrada | 100% |
| Archivos sensibles en imagenes publicadas | 0 |
| Supervivencia de XML/uploads tras 3 despliegues y 1 reinicio | 100% con huella identica |
| XML de la VM con copia off-site verificada | 100% mensual |
| Antiguedad del ultimo backup off-site | menor a 24 h el 100% de los dias medidos |
| Ensayos de restauracion exitosos | 1 por mes, 100% exitosos |
| Tiempo de rollback automatico o manual | menor a 5 min |
| Reinicios del backend causados por fallos de BD | 0 (liveness independiente) |
| DDL ejecutado en arranques de produccion | 0 |
| Costo mensual Oracle y servicios asociados | USD 0,00 |
| Disponibilidad de `/api/live` en la VM durante 14 dias de prueba | mayor o igual a 99,5% (umbral a confirmar, P3) |

## 8. Preguntas abiertas y decisiones pendientes del dueno

Decisiones pendientes (lista corta):
1. **P2 - Tarjeta / Pay As You Go en Oracle (Nivel 3): SIN aprobar.** Si Oracle exige tarjeta para crear la cuenta Always Free, la iniciativa queda bloqueada hasta esta decision.
2. **P-DATA - Autorizacion de migracion de datos de cPanel** (volcado, copia de XML y uploads) y ventana de corte.
3. **P-DNS - Autorizacion del corte de DNS** en Cloudflare.
4. **P-DGII - Aprobacion de HU-08** (timeouts en `internal/dgii/client.go`).

Preguntas abiertas:
- P1. Region home de Oracle (us-ashburn-1 propuesta o LatAm)?
- P2. Ademas de la tarjeta: es aceptable cualquier medida para mantener actividad minima de la VM, o solo carga real del negocio?
- P3. Confirmar RPO 24 h, RTO 8 h, disponibilidad 99,5%, frecuencia de copia de XML y retencion de backups de BD (30 diarios + 12 mensuales propuestos). La BD contiene datos fiscales: su retencion tambien debe ser 10 anos?
- P4. Google Drive: cuenta unica del dueno de AgendySuite o Drive de cada empresa cliente? Las empresas cliente deben consentir que sus XML queden en un Drive del proveedor?
- P5. Hay certificado y ambiente de pruebas DGII (TesteCF) para validar conectividad desde la VM sin emitir e-CF reales?
- P6. Plazo maximo de espera de la compuerta de aprobacion antes de cancelar (propuesta: 24 h)?
- P7. Limite de peticiones por minuto para `/api/live` y `/api/health`?
- P8. Tiempo maximo de llamada a la DGII (si HU-08 se aprueba)?
- P9. Canal $0 de alertas al dueno (correo, issue, otro)?
- P10. Se archiva o se retira `Script/deployment/deploy-cpanel.ps1` mientras cPanel sigue siendo produccion?
- P11. El lint del frontend pasa a bloqueante en el pipeline de produccion desde el primer despliegue, o se acepta una excepcion temporal?
- P12. Se autoriza un subdominio de pruebas en Cloudflare apuntando a la VM para validar TLS y humo antes del corte?
- P13. Medio exacto de aprobacion: comentario en issue, tag firmado por el dueno o ambos?

---

Spec lista para aprobacion del dueno.
