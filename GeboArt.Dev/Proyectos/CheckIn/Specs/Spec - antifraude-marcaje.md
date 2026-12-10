---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: aprobada
fecha: 2026-12-09
backlog: "#25b"
---
# Spec - Antifraude Reforzado del Marcaje

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]] · Backlog: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]] (fila #25b)
Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-con-selfie-y-validacion-facial|Spec - Marcaje con Selfie]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 015 - Unificacion Vinculacion Dispositivo QR-OTP|ADR 015]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019 (biometría 1:N)]]
Estado: **aprobada por el dueño (2026-12-10)**

---

## 1. Objetivo

**Problema.** El marcaje de CheckIn confía hoy en tres señales: la selfie comparada con la foto de enrolamiento, la geocerca por GPS y el QR dinámico de la sucursal. Las tres se pueden engañar sin herramientas sofisticadas: mostrar a la cámara una foto impresa o en otra pantalla, usar una aplicación que simula la ubicación del teléfono, o que un compañero marque por otro con su propio teléfono [Seguro: ninguna de estas tres vías tiene hoy control específico, ver §2]. Además, nadie mira el conjunto: un fraude repetido (el mismo teléfono marcando por cinco personas, o la misma foto reutilizada) solo aparece si un supervisor lo nota por casualidad [Seguro].

**Valor de negocio.** El fraude de marcaje se paga dos veces: en horas cobradas sin trabajar y en recargos de horas extra calculados sobre esas horas (Arts. 203 y 204 CT) [Probable]. El antifraude es argumento de venta frente a los relojes biométricos de hardware que CheckIn sustituye (ADR 012) [Probable]. El límite es legal y de confianza: cualquier señal se equivoca a veces. Por eso esta spec no rechaza ni sanciona en automático: **una marca sospechosa se registra siempre, va a revisión humana con su evidencia y no tiene efecto automático sobre el salario ni el estado laboral** (invariante de no penalización vigente, Arts. 42, 132 y 201 CT; ADR 020 §2.5) [Seguro].

**Beneficiarios.** Gestión Humana y supervisores, que ven menos fraude y revisan con evidencia; el dueño de la empresa, que paga solo tiempo trabajado; y el colaborador honesto, al que no se le castiga por un falso positivo.

---

## 2. Estado actual (qué hace ya el sistema)

Verificado en el código del repositorio (`D:\GeboArt.Dev\CheckIn`, rama `development`) y en los ADR 011, 012, 013, 015, 018 y 019.

| Capacidad | Qué existe hoy | Certeza |
|---|---|---|
| Selfie en el marcaje móvil (`/marcar`) | Obligatoria según `Company.requireSelfieMobile` y `Branch.requireSelfieMobile`. Sin consentimiento biométrico el marcaje se bloquea (403 `BIOMETRIC_CONSENT_REQUIRED`). La foto se guarda en almacenamiento privado. | [Seguro] |
| Selfie en el quiosco (`/kiosk`) | Código + PIN + selfie, según `requireSelfieKiosk` de empresa y sucursal. Bloqueo de 60 s tras 3 PIN fallidos. | [Seguro] |
| Comparación facial 1:1 | Umbral 0.80. Por debajo, bandera `FACE_MISMATCH` y estado `PENDING`. | [Seguro] |
| **Motor facial real** | **No existe.** El servicio biométrico activo es el simulado (`MockFaceBiometricService`): devuelve 0.94 con plantilla y 0.85 sin ella, y `livenessOk = true` salvo en imágenes de prueba. No se encontró un adaptador de producción ni su registro al arrancar el servidor. En la práctica, hoy `FACE_MISMATCH` no salta con fotos reales. | [Seguro] en `src/lib/domain/biometrics`; [Probable] para todo el repositorio |
| **Prueba de vida** | **No existe.** El campo `Punch.livenessOk` y la bandera `LIVENESS_FAILED` existen, pero solo los alimenta el simulador. La spec de selfie dejó la vivacidad activa (parpadeo o giro) como **Won't** (H8). Una foto de una foto o de una pantalla hoy pasa. | [Seguro] |
| Aviso de iluminación | Cálculo de luminancia en el cliente con avisos «iluminación insuficiente» o «contraluz». Solo orienta al colaborador; no es antifraude. | [Seguro] |
| Geocerca | Distancia a la sucursal, con un margen de hasta 50 m por la precisión que informa el teléfono. Fuera del radio: `OUT_OF_GEOFENCE`; sin ubicación: `NO_LOCATION`; ambos van a `PENDING`. El radar de `/marcar` es solo informativo; la decisión la toma el servidor. | [Seguro] |
| **GPS falso** | **No se detecta.** El sistema acepta la coordenada que envía el teléfono. | [Seguro] |
| QR dinámico de sucursal | Código que cambia cada 30 s. Un QR válido prueba presencia y exime de la geocerca; uno inválido marca `QR_INVALID`. | [Seguro] |
| Personal de campo | `Employee.fieldWorker = true` exime de la geocerca. La selfie sigue aplicando. | [Seguro] |
| Quiosco | Ligado a un dispositivo registrado (`Device`, revocable) y a una sucursal. La marca toma las coordenadas de la sucursal (`distanceM = 0`). | [Seguro] |
| **Dispositivo por marca** | **No se registra.** `Punch` no guarda qué dispositivo hizo la marca móvil. `Device` tiene `deviceFingerprint` (BYOD, ADR 013), pero `/api/punches` no lo usa. Hoy no se puede detectar «un teléfono, varias personas». | [Seguro] |
| **Wi-Fi de sucursal** | **No existe.** `Branch` no tiene campo de red. | [Seguro] |
| Reloj y marcas diferidas | `CLOCK_SKEW` y `FUTURE_TIMESTAMP` (desfase de más de 5 min) y `DEFERRED_TOO_OLD` (más de 72 h sin conexión). | [Seguro] |
| **Alertas de patrones** | **No existen.** Cada marca se evalúa aislada; no hay detección de selfies repetidas, horas idénticas ni desplazamientos imposibles. | [Seguro] |
| Revisión humana | Bandeja de marcajes `PENDING` con aprobación o rechazo y **nota obligatoria**, registrada en `AuditLog`. | [Seguro] |
| Biometría 1:N en quiosco | Propuesta en el ADR 019 (§2.3); no se encontró implementación. | [Probable] |
| Retención de selfies | Existe `Company.selfieRetentionDays` (90 días por defecto), pero no se encontró el proceso de purga. | [Probable] |

**Consecuencia.** Esta feature depende de que exista un motor facial real (ver P-1). Sin él, la prueba de vida y las selfies repetidas no se pueden validar con datos reales [Seguro].

---

## 3. Principios de producto (aplican a todas las historias)

- **PR-1. Nunca un rechazo silencioso.** Toda marca sospechosa se guarda, con su hora real, en estado `PENDING` y con su evidencia. El colaborador recibe en pantalla «Marca registrada, en revisión», nunca un error que le impida marcar por una señal antifraude [Seguro: es el comportamiento actual de `PENDING`, que se mantiene].
- **PR-2. Sin penalización automática.** Ninguna señal ni alerta descuenta salario, genera amonestación, cambia el estado laboral ni bloquea al colaborador. Solo una persona decide, con nota obligatoria [Seguro: invariante del ADR 020].
- **PR-3. Evidencia explicable.** Cada sospecha muestra al revisor qué señal la provocó, el valor medido y la evidencia guardada, en lenguaje no técnico.
- **PR-4. «No concluyente» no es «sospechoso».** Si una señal no se puede medir (mala luz, sin Wi-Fi, sin GPS, cámara de mala calidad), se registra como «no disponible» y no cuenta como indicio de fraude por sí sola.
- **PR-5. Configurable y opcional.** Cada control se activa por empresa y, cuando aplica, por sucursal. **Decisión del dueño 2026-12-09:** sin piloto; los controles nuevos operan directamente en modo **revisión** (ver P-4). Los umbrales se calibran con pruebas internas antes del lanzamiento.
- **PR-6. Minimización (Ley 172-13).** Solo se guarda lo necesario para explicar la decisión, con retención definida (§7).

---

## 4. Historias de usuario

| # | MoSCoW | Historia |
|---|---|---|
| H1 | Must | Como Gestión Humana, quiero que el sistema detecte cuando la selfie es una foto de una foto o de una pantalla, para que nadie marque por otro mostrando una imagen a la cámara. |
| H2 | Must | Como colaborador, quiero que una marca sospechosa quede registrada y en revisión, con un mensaje claro, para no perder mi hora de entrada ni ser sancionado por un error del sistema. |
| H3 | Must | Como supervisor o Gestión Humana, quiero revisar cada marca sospechosa con su evidencia y el motivo de la sospecha, para decidir con fundamento y dejar constancia. |
| H4 | Must | Como Gestión Humana, quiero que el sistema detecte cuando la ubicación del teléfono es simulada, para que la geocerca no se burle con una aplicación de GPS falso. |
| H5 | Must | Como colaborador con una discapacidad o condición que me impide completar la prueba de vida, quiero que Gestión Humana me asigne una alternativa documentada, para marcar en igualdad de condiciones. |
| H6 | Must | Como colaborador, quiero saber qué datos nuevos se recogen al marcar y para qué, y dar mi consentimiento informado, para que se respeten mis derechos bajo la Ley 172-13. |
| H7 | Should | Como administrador de la empresa, quiero registrar la red Wi-Fi de una sucursal como segundo factor de presencia, opcional por sucursal, para reforzar la geocerca donde el GPS es impreciso o se manipula. |
| H8 | Should | Como Gestión Humana, quiero una alerta cuando un mismo teléfono se usa para marcar por varias personas, para detectar marcas por terceros. |
| H9 | Should | Como Gestión Humana, quiero una alerta cuando un colaborador marca a la misma hora exacta día tras día, para detectar marcas automatizadas o registros manipulados. |
| H10 | Should | Como Gestión Humana, quiero una alerta cuando dos marcas consecutivas de una persona vienen de lugares imposibles de recorrer en el tiempo transcurrido, para detectar ubicaciones falsas o teléfonos prestados. |
| H11 | Should | Como Gestión Humana, quiero una alerta cuando una selfie es idéntica o casi idéntica a otra anterior, para detectar fotos reutilizadas. |
| H12 | Should | Como Gestión Humana, quiero una bandeja de alertas de patrones donde confirmar o descartar cada alerta con motivo, para dar seguimiento sin tocar automáticamente las marcas. |
| H13 | Should | Como administrador de la empresa, quiero activar cada control y elegir su modo (informativo o revisión) por empresa y sucursal, para adaptar el rigor a cada operación. |
| H14 | Could | Como dueño de la empresa, quiero un reporte mensual de señales antifraude (sospechas, confirmadas, descartadas y falsos positivos por control), para calibrar los controles y medir su efecto. |
| H15 | Won't | Bloqueo o rechazo automático de marcas; sanción, descuento o amonestación automática; reconocimiento 1:N nuevo; aplicación nativa o gestión del sistema operativo del teléfono (MDM); hardware dedicado. |

---

## 5. Criterios de aceptación (Gherkin)

### H1. Prueba de vida contra foto de foto o pantalla (Must)

```gherkin
Escenario: Selfie de una persona real
  Dado un colaborador con consentimiento vigente y la prueba de vida activa en su empresa
  Cuando marca entrada mostrando su rostro real a la cámara, con iluminación dentro del rango que hoy acepta el aviso de luz
  Entonces la marca queda con prueba de vida "superada"
  Y si no hay otras banderas, la marca queda "APPROVED"
  Y el tiempo total del marcaje no supera en más de 1 segundo (p95) al tiempo actual sin prueba de vida

Escenario: Foto impresa o imagen en otra pantalla
  Dado la prueba de vida activa en modo "revisión"
  Cuando alguien presenta a la cámara una foto impresa o una pantalla que muestra el rostro del colaborador
  Entonces la marca se registra con su hora real y estado "PENDING"
  Y lleva la bandera "LIVENESS_FAILED" con el motivo "posible foto o pantalla"
  Y la selfie queda guardada como evidencia
  Y la pantalla muestra "Marca registrada, en revisión"
  Y no se muestra un error ni se impide la marca

Escenario: Mala iluminación (caso límite de falso positivo)
  Dado un colaborador en un lugar con poca luz o a contraluz
  Cuando la prueba de vida no puede concluir
  Entonces antes de enviar se le muestra el aviso de iluminación y se le permiten hasta 2 reintentos de captura
  Y si tras los reintentos sigue sin concluir, la marca se registra con la prueba de vida "no concluyente", no con "LIVENESS_FAILED"
  Y una marca con resultado "no concluyente" y sin otras banderas no pasa a "PENDING" en modo informativo

Escenario: Gemelos o personas muy parecidas (límite conocido)
  Dado dos colaboradores gemelos en la misma empresa
  Cuando uno marca por el otro con su propio rostro real
  Entonces la prueba de vida se supera, porque el rostro es real
  Y esta spec no promete detectar ese caso solo con la cara
  Y Gestión Humana puede marcar a ambos como "parecido conocido" en sus fichas
  Y desde entonces cualquier marca de uno de los dos con un teléfono registrado al otro genera una alerta (H8)

Escenario: Aplica también en el quiosco
  Dado un quiosco con selfie obligatoria
  Cuando alguien presenta una foto o una pantalla a la cámara del quiosco tras introducir código y PIN válidos
  Entonces la marca se registra en "PENDING" con "LIVENESS_FAILED"
  Y la pantalla del quiosco vuelve al estado de espera en 3 segundos, igual que hoy
```

### H2. Marca sospechosa: registro y mensaje, sin rechazo silencioso (Must)

```gherkin
Escenario: Cualquier señal antifraude en modo revisión
  Dado una marca que activa una o más banderas antifraude en modo "revisión"
  Cuando el sistema la evalúa
  Entonces la marca se guarda en "PENDING" con su hora real, todas sus banderas y su evidencia
  Y el colaborador ve "Marca registrada, en revisión" en menos de 4 segundos desde que pulsa marcar
  Y en su historial de /marcar la marca aparece como "En revisión"
  Y no recibe ningún mensaje que acuse fraude

Escenario: Señal en modo informativo
  Dado una señal antifraude configurada en modo "informativo"
  Cuando una marca la activa
  Entonces la marca conserva el estado que le darían las demás reglas
  Y la señal queda registrada y visible para Gestión Humana
  Y no cuenta como motivo de revisión

Escenario: Ninguna consecuencia automática
  Dado cualquier marca en "PENDING" por una señal antifraude o cualquier alerta de patrones
  Cuando pasa el tiempo sin decisión humana
  Entonces el sistema no la rechaza, no genera amonestación, no descuenta salario y no bloquea al colaborador
  Y la marca sigue pendiente hasta que una persona decida

Escenario: El colaborador conoce el resultado
  Dado una marca en revisión
  Cuando un revisor la aprueba o la rechaza
  Entonces el colaborador ve el nuevo estado en su historial de /marcar
  Y si fue rechazada, ve la nota del revisor
```

### H3. Revisión con evidencia (Must)

```gherkin
Escenario: Detalle de una marca sospechosa
  Dado una marca en "PENDING" con banderas antifraude
  Cuando el supervisor con alcance sobre esa sucursal o Gestión Humana abre su detalle
  Entonces ve, para cada bandera, el nombre de la señal en lenguaje no técnico, el valor medido y el umbral configurado
  Y ve la selfie junto a la foto de enrolamiento, mientras no se haya cumplido la retención de selfies
  Y ve si la prueba de vida, la ubicación, el Wi-Fi y el dispositivo resultaron "superado", "sospechoso" o "no disponible"
  Y para aprobar o rechazar debe escribir una nota de 5 a 500 caracteres, como hoy

Escenario: Trazabilidad de la decisión
  Dado una decisión sobre una marca sospechosa
  Cuando se guarda
  Entonces queda en la bitácora de auditoría quién decidió, cuándo, con qué nota y qué banderas tenía la marca

Escenario: Evidencia purgada
  Dado una marca cuya selfie ya fue eliminada por la retención configurada
  Cuando se abre su detalle
  Entonces se muestran el resultado y las banderas, y en lugar de la imagen el texto "Imagen eliminada por política de retención el <fecha>"
```

### H4. Detección de ubicación GPS simulada (Must)

```gherkin
Escenario: Ubicación simulada detectada
  Dado la detección de ubicación simulada activa en modo "revisión"
  Cuando un colaborador marca desde un teléfono cuya ubicación presenta indicios de simulación
  Entonces la marca se registra en "PENDING" con la bandera "LOCATION_SPOOF_SUSPECTED"
  Y el detalle muestra al revisor qué indicio se detectó
  Y la distancia a la sucursal se muestra con la advertencia "ubicación posiblemente no fiable"

Escenario: Ubicación real dentro de la geocerca
  Dado un colaborador físicamente en la sucursal con la ubicación del teléfono activa
  Cuando marca
  Entonces no se agrega la bandera "LOCATION_SPOOF_SUSPECTED"
  Y en el piloto, como máximo el 1 % de las marcas legítimas recibe esa bandera

Escenario: Sin señal o con precisión baja
  Dado un colaborador cuyo teléfono no entrega ubicación o la entrega con precisión baja
  Cuando marca
  Entonces se aplican las reglas actuales ("NO_LOCATION" o el margen de precisión de la geocerca)
  Y la falta de señal no se trata como ubicación simulada

Escenario: Personal de campo
  Dado un colaborador con "fieldWorker = true"
  Cuando marca fuera de cualquier sucursal
  Entonces la geocerca sigue sin aplicarse, como hoy
  Y la detección de ubicación simulada sí se aplica, porque su ubicación es la única prueba de dónde estaba

Escenario: Quiosco
  Dado una marca hecha en un quiosco registrado
  Cuando se evalúa
  Entonces no se aplica la detección de ubicación simulada, porque el quiosco está anclado a la sucursal
```

### H5. Alternativa por discapacidad o condición (Must)

```gherkin
Escenario: Gestión Humana asigna una alternativa
  Dado un colaborador que no puede completar la prueba de vida por una discapacidad o condición (por ejemplo, parálisis facial, movilidad reducida para encuadrar el rostro o discapacidad visual)
  Cuando Gestión Humana registra en su ficha la exención de la prueba de vida con un motivo general
  Entonces sus marcas no se evalúan con prueba de vida
  Y siguen aplicando las demás señales que la empresa tenga activas
  Y la exención, su autor y su fecha quedan en la bitácora de auditoría
  Y la ficha no guarda diagnóstico médico, solo el motivo general (minimización, Ley 172-13)

Escenario: Sin trato desfavorable
  Dado un colaborador con exención
  Cuando se calculan las métricas, alertas o reportes antifraude
  Entonces sus marcas no cuentan como "prueba de vida no superada"
  Y su exención no es visible para los supervisores, solo para Gestión Humana y el administrador

Escenario: Fallo repetido sin exención
  Dado un colaborador sin exención cuya prueba de vida resulta "no concluyente" en 3 o más marcas en 7 días
  Cuando ocurre la tercera
  Entonces Gestión Humana recibe un aviso para revisar si necesita una alternativa
  Y el aviso no es una alerta de fraude
```

### H6. Transparencia y consentimiento de los datos nuevos (Must)

```gherkin
Escenario: Nueva versión del aviso de consentimiento
  Dado un colaborador con consentimiento biométrico de una versión anterior a esta feature
  Cuando la empresa activa al menos un control nuevo que recoja datos personales nuevos (§7)
  Entonces en su siguiente acceso a /marcar ve el texto actualizado, que enumera los datos nuevos, su finalidad y su retención
  Y debe aceptarlo antes de marcar con esos controles
  Y se guardan la fecha, la hora y la versión aceptada

Escenario: El colaborador no acepta
  Dado un colaborador que rechaza la nueva versión
  Cuando intenta marcar
  Entonces se le informa que debe coordinar su forma de marcaje con Gestión Humana, igual que hoy ante el rechazo del consentimiento biométrico
  Y Gestión Humana recibe un aviso
  Y no se recogen los datos nuevos de ese colaborador

Escenario: Derecho de acceso
  Dado un colaborador que pide a Gestión Humana la evidencia de una marca suya en revisión
  Cuando Gestión Humana la consulta
  Entonces puede ver y entregar las banderas, el resultado de cada señal y su propia selfie, mientras no se haya purgado
```

### H7. Wi-Fi de la sucursal como segundo factor, opcional por sucursal (Should)

```gherkin
Escenario: Configuración por sucursal
  Dado un administrador en la ficha de una sucursal
  Cuando activa "Wi-Fi de la sucursal" y registra entre 1 y 5 redes de la sucursal
  Entonces la sucursal queda con el factor activo, en modo informativo por defecto
  Y las sucursales sin configurar siguen funcionando exactamente igual que hoy

Escenario: Marca desde la red de la sucursal
  Dado una sucursal con el factor activo
  Cuando un colaborador marca conectado a una de las redes registradas
  Entonces la señal de Wi-Fi queda como "superada"

Escenario: Marca fuera de la red de la sucursal en modo revisión
  Dado una sucursal con el factor en modo "revisión"
  Cuando un colaborador marca sin estar conectado a ninguna red registrada
  Entonces la marca se registra en "PENDING" con la bandera "WIFI_MISMATCH"

Escenario: Sin Wi-Fi o Wi-Fi caído (caso límite)
  Dado una sucursal con el factor activo
  Cuando el teléfono del colaborador no está conectado a ningún Wi-Fi, o no se puede comprobar la red
  Entonces la señal queda "no disponible"
  Y la marca se decide con las demás señales, sin agregar "WIFI_MISMATCH"
  Y si el administrador registró "Wi-Fi fuera de servicio" para esa sucursal y ese día, ninguna marca de ese día recibe "WIFI_MISMATCH"

Escenario: Quiosco y personal de campo
  Dado una marca de quiosco o de un colaborador con "fieldWorker = true"
  Cuando se evalúa
  Entonces el factor de Wi-Fi no se aplica
```

### H8. Alerta: un mismo teléfono para varias personas (Should)

```gherkin
Escenario: Teléfono compartido
  Dado la alerta activa con el umbral por defecto de 2 colaboradores distintos en un mismo día o 3 en 7 días
  Cuando se alcanza el umbral con marcas móviles desde un mismo teléfono
  Entonces se crea una alerta "Mismo teléfono, varias personas" en la bandeja de Gestión Humana
  Y la alerta lista los colaboradores, las marcas y sus horas
  Y el estado de esas marcas no cambia por la alerta

Escenario: Quiosco compartido (caso límite)
  Dado un quiosco registrado que por diseño usan muchas personas
  Cuando varios colaboradores marcan en él
  Entonces no se genera esta alerta

Escenario: Préstamo autorizado
  Dado un teléfono que Gestión Humana marcó como "compartido autorizado" (por ejemplo, el teléfono de una cuadrilla)
  Cuando varios colaboradores marcan desde él
  Entonces no se genera esta alerta durante la vigencia de la autorización, que caduca en un máximo de 90 días
```

### H9. Alerta: misma hora exacta a diario (Should)

```gherkin
Escenario: Patrón de hora idéntica
  Dado la alerta activa con el umbral por defecto
  Cuando un colaborador registra el mismo tipo de marca con hora idéntica al segundo en 4 o más de sus últimos 5 días laborables
  Entonces se crea una alerta "Hora idéntica repetida" con las marcas implicadas
  Y el estado de esas marcas no cambia

Escenario: Marcas cargadas por un supervisor
  Dado marcas con origen "SUPERVISOR"
  Cuando cumplen el patrón
  Entonces la alerta indica quién las cargó, porque el patrón puede venir de la carga manual y no del colaborador

Escenario: Puntualidad normal
  Dado un colaborador que marca entre las 07:58:00 y las 08:01:59 todos los días
  Cuando se evalúa el patrón
  Entonces no se crea alerta, porque las horas no son idénticas al segundo
```

### H10. Alerta: lugares imposibles (Should)

```gherkin
Escenario: Desplazamiento imposible
  Dado dos marcas consecutivas de un colaborador con ubicación
  Cuando la velocidad necesaria para ir de una ubicación a la otra en el tiempo transcurrido supera el umbral por defecto de 150 km/h
  Entonces se crea una alerta "Desplazamiento imposible" con ambas ubicaciones, la distancia y el tiempo transcurrido

Escenario: Quiosco y marcas diferidas
  Dado una marca de quiosco, cuya ubicación es la de su sucursal, o una marca enviada sin conexión
  Cuando se evalúa el patrón
  Entonces se usa la ubicación de la sucursal del quiosco y la hora en que ocurrió la marca
  Y si una de las dos marcas no tiene ubicación, no se evalúa el patrón

Escenario: Precisión baja
  Dado marcas con precisión informada peor que 500 m
  Cuando se evalúa el patrón
  Entonces se descuenta la precisión de ambas a la distancia antes de calcular la velocidad, para no alertar por imprecisión
```

### H11. Alerta: selfies repetidas (Should)

```gherkin
Escenario: Reutilización de la misma imagen
  Dado la alerta activa
  Cuando una selfie nueva es idéntica o casi idéntica a otra guardada de la misma empresa dentro del periodo de retención
  Entonces se crea una alerta "Selfie repetida" con ambas imágenes y sus marcas
  Y si la marca nueva aún no tiene decisión humana, pasa a "PENDING" con la bandera "SELFIE_REUSED" cuando el control está en modo revisión

Escenario: Fotos parecidas pero distintas
  Dado dos selfies del mismo colaborador tomadas en días distintos en el mismo lugar
  Cuando se comparan
  Entonces no se consideran repetidas
  Y en el set de prueba del piloto, como máximo el 0.5 % de los pares legítimos se marcan como repetidos
```

### H12. Bandeja de alertas de patrones (Should)

```gherkin
Escenario: Gestión de una alerta
  Dado una alerta abierta
  Cuando Gestión Humana o el administrador la abre
  Entonces ve su tipo, los colaboradores, las marcas implicadas y la evidencia
  Y puede "Confirmar" o "Descartar" con una nota obligatoria de 5 a 500 caracteres
  Y puede abrir la revisión de cada marca implicada desde la alerta
  Y la decisión queda en la bitácora de auditoría

Escenario: La alerta no decide la marca
  Dado una alerta confirmada
  Cuando se guarda
  Entonces no cambia el estado de ninguna marca
  Y no genera amonestación ni ajuste de nómina
  Y cualquier medida posterior la toma Gestión Humana por la vía ordinaria (Art. 42 CT)

Escenario: Acceso restringido
  Dado un usuario con rol SUPERVISOR
  Cuando intenta abrir la bandeja de alertas de patrones
  Entonces no tiene acceso, porque las alertas cruzan datos de varias personas
```

### H13. Configuración por empresa y sucursal (Should)

```gherkin
Escenario: Activación por control
  Dado un administrador en la configuración antifraude
  Cuando activa o desactiva cada control (prueba de vida, ubicación simulada, Wi-Fi, y cada alerta de patrones) y elige su modo
  Entonces el cambio rige solo para las marcas siguientes
  Y queda en la bitácora con el valor anterior y el nuevo

Escenario: Valores por defecto en empresas existentes
  Dado una empresa que ya usa CheckIn
  Cuando se despliega esta feature
  Entonces todos los controles nuevos quedan desactivados o en modo informativo hasta que el administrador los cambie
  Y ninguna marca cambia de estado por el despliegue
```

### H14. Reporte mensual antifraude (Could)

```gherkin
Escenario: Reporte del mes
  Dado un mes cerrado
  Cuando el administrador abre el reporte antifraude
  Entonces ve, por control y por sucursal, las marcas sospechosas, aprobadas tras revisión, rechazadas y pendientes
  Y la tasa de falsos positivos, calculada como sospechosas aprobadas entre sospechosas revisadas
  Y las alertas confirmadas y descartadas por tipo
```

---

## 6. Prioridad MoSCoW

- **Must**: H1 prueba de vida, H2 registro sin rechazo silencioso, H3 revisión con evidencia, H4 GPS simulado, H5 alternativa por discapacidad, H6 consentimiento y transparencia.
- **Should**: H7 Wi-Fi de sucursal, H8 a H11 alertas de patrones, H12 bandeja de alertas, H13 configuración.
- **Could**: H14 reporte mensual.
- **Won't (esta iteración)**: H15.

Orden sugerido: el motor facial real (prerrequisito, P-1) y después H6, H2, H3, H1, H5, H4. El paquete Should puede ir en una segunda entrega.

---

## 7. Privacidad y consentimiento (Ley 172-13)

### 7.1 Datos nuevos que se recogen

| Dato | Para qué | Minimización | Retención propuesta |
|---|---|---|---|
| Resultado de la prueba de vida por marca (superada, sospechosa, no concluyente) y motivo general | Explicar la decisión | Solo el resultado y el motivo, no los datos intermedios del análisis | Igual que la marca (5 años, criterio del dictamen legal de apoyo) |
| Resultado de ubicación simulada (sí o no) e indicio general | Explicar la decisión | Solo el resultado; las coordenadas ya se guardan hoy | Igual que la marca |
| Red Wi-Fi a la que estaba conectado el teléfono al marcar | Segundo factor de presencia | Solo se guarda si coincide con una red registrada de la sucursal y cuál; **nunca** se guardan los nombres de redes ajenas ni la lista de redes cercanas | Igual que la marca |
| Redes Wi-Fi registradas de la sucursal | Configuración | Dato de la empresa, no personal | Mientras la sucursal la use |
| Identificador del teléfono por marca móvil | Alerta de teléfono compartido | Identificador interno de CheckIn sin datos de hardware (no IMEI, MAC ni número de teléfono, coherente con el ADR 013 H8) | Igual que la marca |
| Huella de comparación de la selfie (para selfies repetidas) | Alerta de selfie repetida | Derivada de la imagen; se trata como dato biométrico | Se borra junto con la selfie (`selfieRetentionDays`, 90 días por defecto) |
| Alertas de patrones y su decisión | Seguimiento de Gestión Humana | Solo referencias a las marcas y la nota | Ver P-7 |
| Exención de prueba de vida | Ajuste razonable | Solo el motivo general, sin diagnóstico | Mientras dure la relación laboral, más el plazo de la marca |

### 7.2 Reglas

- **Consentimiento informado y previo**: nueva versión del texto de consentimiento que enumere los datos de §7.1, su finalidad (solo control de asistencia y prevención de fraude en el marcaje) y su retención (H6). El formulario actual ([[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Formulario Consentimiento de datos personales y sensibles|Formulario de consentimiento]]) menciona «registros biométricos de acceso o marcas de asistencia», pero no la red Wi-Fi, el identificador del teléfono ni la detección de ubicación simulada [Seguro]. Además tiene correcciones pendientes de antes (Pendientes §3.3) [Seguro].
- **Finalidad única**: estos datos no se usan para medir productividad, seguir al colaborador fuera de las marcas ni para ningún otro fin [Seguro: requisito del principio de finalidad].
- **Sin seguimiento continuo**: la ubicación y la red se leen solo en el momento de marcar, nunca en segundo plano [Seguro: coherente con el ADR 018].
- **Acceso**: la evidencia de marcas individuales la ven el supervisor con alcance, Gestión Humana y el administrador; las alertas de patrones y las exenciones solo Gestión Humana y el administrador.
- **Derechos ARCO**: el colaborador puede pedir a Gestión Humana sus resultados y evidencias (H6).
- **Revisión legal**: el texto nuevo del consentimiento requiere revisión de un abogado colegiado antes de su uso real, como el resto de plantillas legales [Seguro: criterio vigente del proyecto].

---

## 8. Fuera de alcance

- Bloqueo, rechazo o anulación automática de marcas; descuentos, amonestaciones o cambios de estado laboral automáticos.
- Aplicación nativa, gestión de dispositivos (MDM), detección de teléfonos con el sistema alterado mediante permisos del sistema operativo, y lectura de IMEI, MAC o número de teléfono.
- Hardware dedicado (lectores de huella, relojes biométricos, balizas).
- Reconocimiento facial 1:N nuevo (sigue en el ADR 019) y seguimiento de ubicación continuo o en segundo plano.
- Reglas de nómina: esta feature no cambia ningún cálculo de horas ni de salario.
- Marcaje sin conexión en el quiosco (#24), que tiene su propia spec. Aquí solo se define cómo se evalúan las señales en una marca diferida (H10 y P-11).
- Construir el motor facial real: es prerrequisito (P-1) y requiere su propia decisión.

---

## 9. Métricas de éxito

Se miden en un piloto de 30 días naturales en al menos 2 sucursales y en un set de prueba controlado. Los umbrales son propuesta del product-owner, pendientes de que el dueño los apruebe (P-3) [Especulando].

1. **Detección de foto o pantalla**: al menos el 95 % de 200 intentos controlados (100 con foto impresa y 100 con pantalla) terminan en `LIVENESS_FAILED`.
2. **Falsos positivos de la prueba de vida**: como máximo el 2 % de las marcas legítimas del piloto terminan en `LIVENESS_FAILED`, y como máximo el 5 % en «no concluyente».
3. **Ubicación simulada**: al menos el 90 % de 50 intentos controlados con simulación de ubicación quedan marcados; como máximo el 1 % de marcas legítimas lo reciben.
4. **Costo de tiempo**: el marcaje con los controles activos tarda como máximo 1 segundo más (p95) que hoy, y la confirmación en pantalla sigue por debajo de 4 segundos (meta de la spec de selfie).
5. **Cero rechazos silenciosos**: el 100 % de las marcas con señal antifraude quedan guardadas y visibles en revisión; 0 marcas rechazadas o modificadas sin decisión humana (verificable en la bitácora).
6. **Cero penalizaciones automáticas**: 0 ajustes de nómina, amonestaciones o cambios de estado laboral originados por una señal o alerta.
7. **Carga de revisión**: las marcas que pasan a `PENDING` por señales nuevas no superan el 3 % de todas las marcas del piloto.
8. **Tiempo de resolución**: la mediana entre la creación de una marca sospechosa y la decisión humana es de 2 días hábiles o menos.
9. **Utilidad de las alertas**: al menos el 30 % de las alertas de patrones revisadas en el piloto se confirman (si es menor, el umbral está muy bajo).

---

## 10. Preguntas abiertas para el dueño

| # | Pregunta | Recomendación del product-owner |
|---|---|---|
| P-1 | El motor facial que funciona hoy es el simulado: con fotos reales nunca detecta una cara distinta ni una foto falsa (§2). ¿Se exige un motor facial real como condición previa de esta feature? | **Sí.** Sin él, H1 y H11 no se pueden validar y el `FACE_MISMATCH` de hoy da una falsa sensación de seguridad. Recomiendo tratarlo como primer paso del ADR de esta feature, o en un ADR propio, e informar a los clientes actuales. |
| P-2 | Un navegador o una PWA probablemente no puede leer el nombre de la red Wi-Fi del teléfono [Probable]. ¿Aceptamos como «Wi-Fi de la sucursal» la comprobación de que la marca llega por la conexión a internet de la sucursal, si el architect demuestra que es fiable? | **Sí**, con viabilidad confirmada por el architect antes de aprobar el ADR. Si no es viable sin app nativa, H7 pasa a Won't en esta iteración en vez de construir una app. |
| P-3 | ¿Apruebas las metas de §9 y los umbrales por defecto (2 personas en un día o 3 en 7 días por teléfono; 4 de 5 días con hora idéntica al segundo; 150 km/h)? | **Sí, como valores iniciales** y configurables, a recalibrar con los datos del piloto (H14). |
| P-4 | ¿Los controles nuevos empiezan en modo informativo o en modo revisión? | **DECIDIDO 2026-12-09: modo revisión desde el inicio, sin piloto (proyecto en desarrollo; calibración con pruebas internas).** Recomendación original: informativo durante el piloto de 30 días, y modo revisión solo cuando la tasa de falsos positivos de §9 se cumpla. Así no se llena de golpe la bandeja de revisión. |
| P-5 | ¿Qué ve el colaborador cuando su marca queda en revisión: solo «en revisión» o también el motivo? | **Solo «en revisión»** en pantalla, para no enseñar a esquivar los controles; el motivo y la evidencia completos se entregan a petición por Gestión Humana (derecho de acceso). |
| P-6 | ¿Quién revisa? | **Marcas sospechosas individuales**: el flujo actual (supervisor con alcance, Gestión Humana y administrador). **Alertas de patrones y exenciones**: solo Gestión Humana y administrador. |
| P-7 | ¿Cuánto tiempo se conservan las alertas de patrones, sobre todo las descartadas? | **Confirmadas: 5 años**, como las marcas. **Descartadas: 12 meses** y después se eliminan, porque una sospecha descartada no debe quedar en el historial del colaborador. |
| P-8 | ¿Nueva aceptación del consentimiento o basta un aviso informativo? | **Nueva versión con aceptación expresa** antes de marcar con los controles nuevos (H6), revisada por un abogado colegiado. |
| P-9 | Para la alternativa por discapacidad (H5), ¿qué método de marcaje sustituye a la prueba de vida? | **Exención de la prueba de vida decidida por Gestión Humana** con motivo general, manteniendo selfie, geocerca y demás señales. Si el colaborador tampoco puede usar la cámara, marcaje con tarjeta o QR personal (backlog #32) o carga por supervisor. |
| P-10 | ¿Aceptas que la cara no distinga a dos gemelos y que la mitigación sea el aviso de «parecido conocido» más la alerta de teléfono? | **Sí**; documentarlo como límite conocido en el material comercial. |
| P-11 | En una marca enviada sin conexión (diferida), Wi-Fi y ubicación pueden no ser los del momento de la marca. ¿Cómo se evalúan? | **Las señales no medibles quedan «no disponible»** y no cuentan como sospecha (PR-4); se mantiene la regla actual de 72 h. Coordinar con la spec #24. |
| P-12 | ¿Cómo trata hoy la nómina una marca que sigue en `PENDING` al cerrar el periodo? No se verificó en esta spec [Especulando]. | Que el architect lo confirme. **Recomendación**: la marca en revisión no debe restar horas sin decisión humana y el cierre del periodo debe avisar de las marcas pendientes, coherente con la no penalización. |
| P-13 | ¿El antifraude reforzado entra en todos los planes o solo en un plan superior? | Decidirlo al definir los planes comerciales (Pendientes, backlog futuro); no bloquea la spec. Recomiendo que la prueba de vida y la revisión con evidencia (Must) vayan en todos los planes, porque protegen al colaborador, y que las alertas de patrones sean del plan superior. |

---

**Aprobada por el dueño el 2026-12-10**, con todas las recomendaciones del product-owner en las preguntas abiertas.
