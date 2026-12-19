---
tipo: spec
proyecto: "MoneyLive"
etapa_respira: "Planificacion"
estado: "pendiente_aprobacion"
fecha: "2026-12-19"
tags: ["MoneyLive", "spec", "mvp"]
---

# Spec: MVP de Gestión Financiera Personal — MoneyLive

**Diagnóstico inicial:** `[Seguro]` MoneyLive es un proyecto greenfield sin código, infraestructura ni datos históricos, con presupuesto estricto de `$0.00 USD` en infraestructura y pauta para el lanzamiento inicial. `[Probable]` El mayor riesgo de negocio es diluir la propuesta *"menos complejidad visible, más control financiero real"* exponiendo capacidades de Fases 3–6 antes de estabilizar el núcleo contable, el aislamiento de usuarios y la experiencia móvil del MVP. `[Seguro]` Se detecta una diferencia de numeración entre documentos previos: `[[Perfil-Cliente]]` y `[[Sistema/ADR-Hibrido]]` denominan al MVP como "Fase 1", mientras la planificación de entrega lo nombra **MVP (Fase 2)**; esta especificación adopta **MVP (Fase 2)** y mantiene el mapeo explícito en Preguntas abiertas.

Referencias: [[MoneyLive]] | [[Perfil-Cliente]] | [[Estructura/Narrativa-y-UX]] | [[Sistema/ADR-Hibrido]] | [[Datos/Catalogo-Categorias-y-Reglas-Piloto]]

---

## 1. Objetivo

Resolver la falta de control financiero confiable y privado de personas que rechazan entregar sus credenciales bancarias y abandonan aplicaciones saturadas o con saldos inconsistentes. Beneficia al usuario adulto digitalmente activo que necesita registrar y entender su dinero diario con exactitud decimal desde el móvil, bajo el principio rector **"menos complejidad visible, más control financiero real"**.

---

## 2. Historias de usuario

### Alcance MVP (Fase 2)

- **HU-01 (Acceso seguro y sesiones):** Como usuario nuevo o recurrente, quiero registrarme, verificar mi correo, iniciar y cerrar sesión, recuperar mi acceso y activar verificación en dos pasos opcional, para proteger mis datos financieros sin entregar credenciales bancarias.
- **HU-02 (Aislamiento estricto):** Como usuario autenticado, quiero que únicamente yo pueda consultar o modificar mis cuentas, movimientos, categorías, reglas y registros de actividad, para evitar cualquier exposición ante terceros.
- **HU-03 (Múltiples cuentas):** Como usuario, quiero crear, consultar, editar y archivar múltiples cuentas (bancaria, efectivo, wallet, tarjeta de crédito, ahorro y préstamo) indicando moneda, saldo, estado y propietario, para reflejar con fidelidad todo lo que tengo y lo que debo.
- **HU-04 (Saldos exactos):** Como usuario, quiero que el saldo de cada cuenta se calcule con precisión decimal exacta a partir de mis movimientos, para confiar en que no existen desvíos por redondeo.
- **HU-05 (Transferencias entre cuentas propias):** Como usuario, quiero mover dinero entre dos cuentas propias mediante una transferencia interna neutra, para no duplicar ingresos ni gastos en mis resúmenes.
- **HU-06 (Trazabilidad de movimientos):** Como usuario, quiero registrar ingresos y gastos conservando autor, fecha y hora en mi zona horaria (y poder corregir errores sin perder el historial), para auditar qué ocurrió y cuándo.
- **HU-07 (Categorías iniciales y reglas básicas):** Como usuario, quiero contar con 11 categorías iniciales, crear o consultar categorías propias y aplicar reglas deterministas básicas de clasificación, para ordenar mis gastos sin esfuerzo repetitivo.
- **HU-08 (Dashboard Liquidez vs. Patrimonio):** Como usuario, quiero visualizar un resumen inicial que separe con claridad mi **Saldo disponible** (cuentas activas líquidas) de mi **Patrimonio neto** (Activos − Pasivos), para tomar decisiones con verdad financiera.
- **HU-09 (Persistencia entre sesiones):** Como usuario, quiero que mis cuentas, movimientos, categorías, reglas y preferencias persistan intactos entre sesiones y dispositivos, para retomar mi gestión sin pérdida de datos.
- **HU-10 (Moneda explícita y redondeo):** Como usuario, quiero ver cada monto acompañado de su código de moneda explícito y reglas de redondeo consistentes, para evitar confusiones cuando manejo centavos o distintas divisas.
- **HU-11 (Auditoría de operaciones sensibles):** Como responsable de seguridad y dueño del producto, quiero que toda operación sensible quede registrada de forma inmutable con actor, acción, entidad, identificador, fecha/hora UTC, resultado y motivo (sin exponer secretos ni importes), para investigar incidentes con trazabilidad.
- **HU-12 (Experiencia móvil y accesible):** Como usuario móvil, quiero operar la aplicación cómodamente desde pantallas pequeñas en modo claro u oscuro, con modo discreto para ocultar saldos y cumplimiento de accesibilidad, para revisar mis finanzas en cualquier lugar.
- **HU-13 (Pruebas críticas automatizadas):** Como dueño del producto, quiero que las validaciones críticas de negocio, seguridad y experiencia estén cubiertas por pruebas automatizadas antes de publicar cambios, para impedir regresiones contables o fugas de datos.
- **HU-14 (Despliegue reproducible):** Como responsable operativo, quiero que los entornos de prueba y producción se publiquen mediante un procedimiento repetible con aprobación previa y verificación de salud, para lanzar cambios sin errores manuales.
- **HU-15 (Respaldo y recuperación probados):** Como dueño del producto, quiero contar con respaldos periódicos cifrados y un procedimiento de restauración probado, para recuperar la información financiera ante incidentes graves.

### Hoja de ruta resumida (Fases 3–6)

- **HU-16 (Fase 3 — OCR con confirmación humana y duplicados):** Como usuario, quiero capturar una foto o imagen de un comprobante para recibir una propuesta de gasto con detección de posibles duplicados y confirmación manual obligatoria, para acelerar el registro sin aceptar errores automáticos.
- **HU-17 (Fase 3 — Categorización determinista avanzada):** Como usuario, quiero reglas combinables por comercio, palabra clave e historial consistente (con prioridad absoluta a mi edición manual y sin alterar silenciosamente movimientos pasados), para reducir la clasificación repetitiva con control total.
- **HU-18 (Fase 3 — Presupuestos y alertas):** Como usuario, quiero definir presupuestos mensuales (globales o por categoría) que excluyan transferencias internas y recibir avisos serenos al alcanzar el `80%` y el `100%`, para anticiparme a excesos de gasto.
- **HU-19 (Fase 3 — Metas de ahorro):** Como usuario, quiero crear metas de ahorro con monto y fecha objetivo registrando aportes vinculados o manuales, para dar seguimiento a mis objetivos sin distorsionar mis ingresos o gastos.
- **HU-20 (Fase 3/MVP — Exportación CSV autorizada):** Como usuario autenticado, quiero descargar únicamente mis movimientos en formato CSV protegido contra fórmulas maliciosas y con aviso de copia sin cifrar, para respaldar o analizar mis datos fuera de la aplicación.
- **HU-21 (Fase 4 — Analítica y proyecciones transparentes):** Como usuario con al menos `3` meses cerrados de historial, quiero consultar comparativas y proyecciones que distingan explícitamente `Histórico real`, `Supuestos` y `Estimado`, para planificar entendiendo que el futuro no es una garantía.
- **HU-22 (Fase 5 — Familia con 2 roles):** Como usuario que comparte hogar, quiero crear un espacio familiar con exactamente 2 roles (`Administrador familiar` y `Miembro`) y decidir de forma explícita y sin premarcar qué cuentas comparto y cuáles permanecen privadas, para gestionar gastos comunes sin perder privacidad individual.

---

## 3. Criterios de aceptación (Gherkin)

### Criterios obligatorios del MVP (CA-01 a CA-15)

#### CA-01 — Registro e inicio de sesión seguro (HU-01)
```gherkin
Escenario: Registro, verificación de correo y acceso con soporte de gestores
  Dado que un visitante sin cuenta completa el formulario con correo válido y contraseña aceptada
  Cuando envía el registro permitiendo pegado y uso de gestores de contraseñas
  Entonces el sistema crea la cuenta en estado no verificado, emite un enlace de verificación de un solo uso y no solicita credenciales bancarias
  Y al confirmar el enlace, el usuario puede iniciar sesión con cookie protegida no accesible desde el navegador

Escenario: Gestión, revocación de sesión y recuperación de acceso
  Dado que un usuario tiene una sesión activa en dos dispositivos
  Cuando cierra sesión o revoca una sesión desde su configuración
  Entonces esa sesión deja de aceptar peticiones protegidas y los datos privados se limpian del dispositivo
  Y si solicita recuperación de contraseña, recibe una respuesta neutra sin confirmar si el correo existe y un enlace de un solo uso con vencimiento

Escenario: MFA opcional y limitación de intentos
  Dado que un usuario activa el segundo factor opcional (MFA)
  Cuando inicia sesión con contraseña válida
  Entonces el sistema exige el código temporal antes de abrir la sesión
  Y si una misma dirección o cuenta supera el umbral de intentos fallidos definido en la ventana de control, el sistema bloquea temporalmente nuevos intentos devolviendo aviso con tiempo de reintento
```

#### CA-02 — Aislamiento estricto entre usuarios (HU-02)
```gherkin
Escenario: Bloqueo de consulta y modificación sobre datos ajenos
  Dado que existen el Usuario A con cuentas y movimientos propios y el Usuario B autenticado
  Cuando el Usuario B intenta consultar, listar, editar o revertir un recurso perteneciente al Usuario A usando su identificador
  Entonces el sistema deniega la operación sin revelar si el recurso existe
  Y ninguna consulta agregada del Usuario B incluye registros del Usuario A
```

#### CA-03 — Múltiples cuentas con atributos completos (HU-03)
```gherkin
Escenario: Alta y gestión de los 6 tipos de cuenta admitidos
  Dado que un usuario autenticado accede a la sección Cuentas
  Cuando crea cuentas de tipo bancaria, efectivo, wallet, tarjeta de crédito, ahorro y préstamo con nombre, código de moneda ISO 4217 y saldo inicial
  Entonces cada cuenta almacena tipo, naturaleza (activo o pasivo), moneda, saldo, estado (activa o archivada), condición de liquidez y propietario
  Y al archivar una cuenta conserva su historial sin permitir nuevos movimientos operativos hasta reactivarla
```

#### CA-04 — Saldos calculados con precisión decimal exacta (HU-04)
```gherkin
Escenario: Suma de movimientos decimales sin error de coma flotante
  Dado que una cuenta bancaria en USD inicia con saldo "0.00"
  Cuando el usuario registra un ingreso de "0.10", otro de "0.20" y un gasto de "0.05"
  Entonces el saldo mostrado y persistido es exactamente "0.25 USD" (sin residuos como "0.25000000000000006")
  Y tras 100 movimientos decimales repetidos de "0.01", el saldo coincide en "0.00" de diferencia contra el cálculo decimal exacto
```

#### CA-05 — Transferencias entre cuentas propias sin duplicar ingresos ni gastos (HU-05)
```gherkin
Escenario: Transferencia interna en la misma moneda
  Dado que el usuario posee Cuenta A (activo líquido, "1000.00 USD") y Cuenta B (ahorro, "200.00 USD")
  Cuando registra una transferencia interna de "300.00 USD" desde A hacia B tras ver la vista previa de impacto
  Entonces Cuenta A pasa a "700.00 USD", Cuenta B pasa a "500.00 USD"
  Y los totales de Ingresos del período, Gastos del período y Patrimonio neto varían exactamente en "0.00 USD"

Escenario: Transferencia interna entre monedas distintas
  Dado que el usuario transfiere desde una cuenta en USD hacia una cuenta en EUR
  Cuando ingresa el monto de origen
  Entonces el sistema exige indicar explícitamente el monto acreditado en destino antes de confirmar
  Y no inventa ni aplica tasas de cambio ocultas
```

#### CA-06 — Conservación de autor y fecha (HU-06)
```gherkin
Escenario: Almacenamiento UTC y visualización en zona horaria del usuario
  Dado que el usuario tiene configurada una zona horaria IANA específica
  Cuando registra un movimiento indicando fecha y hora local
  Entonces el sistema conserva el identificador del autor, guarda el instante en UTC junto con la zona horaria original y lo presenta convertido a la zona horaria del usuario sin desfasar el día

Escenario: Corrección sin pérdida de historial
  Dado que existe un movimiento confirmado con un error de monto
  Cuando el usuario lo corrige desde la interfaz
  Entonces el sistema preserva el registro original compensado por un reverso trazable y crea el movimiento corregido conservando autor y fecha de cada operación
```

#### CA-07 — Creación y consulta de categorías iniciales y reglas básicas (HU-07)
```gherkin
Escenario: Disponibilidad de 11 categorías iniciales y creación personalizada
  Dado que un usuario completa su alta inicial
  Cuando consulta el catálogo de categorías
  Entonces dispone de 11 categorías iniciales activas y puede crear, consultar o archivar sus propias categorías de ingreso o gasto

Escenario: Regla determinista básica y precedencia manual
  Dado que el usuario tiene una regla básica que asocia un comercio o palabra clave a una categoría
  Cuando registra un movimiento coincidente sin elegir categoría manual
  Entonces el movimiento queda clasificado según la regla y muestra cuál regla se aplicó
  Y si el usuario selecciona manualmente otra categoría, prevalece siempre la elección manual sin reclasificar retroactivamente movimientos pasados
```

#### CA-08 — Dashboard diferencia Patrimonio Neto vs. Saldo Disponible (HU-08)
```gherkin
Escenario: Separación estricta de liquidez y patrimonio neto
  Dado que el usuario tiene cuentas activas líquidas por "3240.50 USD", ahorro no líquido por "11959.50 USD" y una deuda/pasivo por "2750.00 USD"
  Cuando abre la pantalla Inicio tras registrar movimientos
  Entonces el Saldo disponible muestra exactamente "3240.50 USD" y el Patrimonio neto muestra exactamente "12450.00 USD" (Activos "15200.00" − Pasivos "2750.00")
  Y las transferencias internas no suman en ingresos ni gastos, los importes de monedas distintas no se mezclan sin conversión explícita y el mes en curso se marca como "Mes parcial en curso"
```

#### CA-09 — Persistencia entre sesiones (HU-09)
```gherkin
Escenario: Continuidad íntegra tras cerrar sesión o cambiar de dispositivo
  Dado que el usuario creó cuentas, movimientos, transferencias, categorías, reglas y configuró modo oscuro y modo discreto
  Cuando cierra sesión, vuelve a iniciar sesión o accede desde otro navegador o dispositivo
  Entonces el 100% de sus datos y preferencias se recuperan sin pérdida ni duplicación
```

#### CA-10 — Precisión decimal, moneda explícita y redondeo (HU-10)
```gherkin
Escenario: Moneda explícita y política uniforme de redondeo
  Dado que el sistema muestra o procesa cualquier importe monetario en cuentas, movimientos, transferencias o resúmenes
  Cuando valida un alta o calcula un agregado
  Entonces exige un código ISO 4217 válido (0.00% de registros monetarios sin moneda), muestra siempre la moneda junto al monto y aplica redondeo uniforme (cálculo intermedio a 4 decimales, presentación a escala oficial de la moneda y reparto de prorrateos sin residuo huérfano)
```

#### CA-11 — Auditoría de operaciones sensibles (HU-11)
```gherkin
Escenario: Registro inmutable sin exposición de datos financieros ni secretos
  Dado que ocurre una operación sensible (registro, inicio/cierre de sesión, cambio de contraseña o MFA, creación/reverso de movimiento, archivo de cuenta, exportación CSV o intento denegado)
  Cuando finaliza la operación
  Entonces existe un registro de auditoría no modificable con actor, acción, tipo de entidad, identificador de entidad, fecha/hora UTC, resultado (éxito, denegado o fallido) y motivo
  Y el registro no contiene contraseñas, tokens, importes ni saldos
```

#### CA-12 — Funcionamiento móvil, claro/oscuro y WCAG 2.2 AA (HU-12)
```gherkin
Escenario: Uso fluido en pantalla móvil y accesibilidad verificada
  Dado que un usuario accede desde un viewport móvil de 360px de ancho (y en reflow mínimo de 320px o zoom al 200%)
  Cuando navega por Inicio, Movimientos, Cuentas y el botón central de registro en modo claro y modo oscuro
  Entonces no existe scroll horizontal de lectura, los botones táctiles miden al menos 44×44px, el contraste cumple al menos 4.5:1 en texto normal y 3.0:1 en controles/foco, el foco es visible por teclado y la navegación respeta preferencias de movimiento reducido

Escenario: Modo discreto estable
  Dado que el usuario activa el Modo Discreto desde la cabecera
  Cuando los saldos se enmascaran con "•••••"
  Entonces el desplazamiento de diseño (CLS) es 0.00 y el valor real no queda expuesto en etiquetas emergentes ni registros
```

#### CA-13 — Pruebas automatizadas críticas en verde (HU-13)
```gherkin
Escenario: Compuerta de calidad antes de publicar cambios
  Dado que se propone una versión candidata para despliegue
  Cuando se ejecuta el conjunto automatizado de pruebas críticas (cálculo decimal, aislamiento entre usuarios, transferencias neutras, auditoría, sanitización de entradas y flujos principales en navegador)
  Entonces el 100% de las pruebas críticas finaliza en verde antes de habilitar el paso a producción
```

#### CA-14 — Despliegue reproducible (HU-14)
```gherkin
Escenario: Publicación repetible con aprobación y verificación de salud
  Dado que una versión aprobada supera las validaciones previas
  Cuando se ejecuta el flujo automatizado de publicación hacia entorno de pruebas y producción
  Entonces la versión se construye y despliega de manera idéntica y versionada, exige aprobación humana explícita para producción, valida las comprobaciones automáticas de disponibilidad y permite volver a la versión anterior si falla alguna verificación
```

#### CA-15 — Procedimiento probado de respaldo y recuperación (HU-15)
```gherkin
Escenario: Restauración verificada en entorno aislado
  Dado que existe un respaldo cifrado reciente generado según la cadencia programada
  Cuando se ejecuta el procedimiento documentado de recuperación sobre un entorno aislado
  Entonces el sistema restaura cuentas, movimientos, categorías, reglas y auditoría con 100% de cuadre en saldos y patrimonio neto dentro de la ventana objetivo (RPO <= 24 horas en respaldo externo / <= 6 horas en historial de plataforma; RTO <= 60 minutos)
```

### Criterios verificables resumidos para hoja de ruta (Fases 3–5)

- **HU-16 (OCR Fase 3):** *Dado* un comprobante en imagen JPG, PNG o WebP de hasta `5 MB`, *cuando* se procesa de forma asíncrona sin bloquear la pantalla, *entonces* presenta campos extraídos, resalta los inciertos con `"Revisar dato"`, alerta posibles duplicados y **no crea ningún movimiento** (`0.00%` auto-confirmación) hasta que el usuario confirme explícitamente.
- **HU-17 (Categorización avanzada Fase 3):** *Dado* un comercio con al menos `3` ocurrencias previas y consenso `>= 80%`, *cuando* entra un movimiento nuevo sin categoría manual ni regla de comercio, *entonces* sugiere/asigna según historial guardando la regla aplicada, respetando siempre `manual > comercio > historial > palabra clave > sin categorizar`.
- **HU-18 (Presupuestos y alertas Fase 3):** *Dado* un presupuesto mensual activo, *cuando* el gasto computable (excluyendo transferencias internas) alcanza `80%` o `100%`, *entonces* muestra el aviso sereno correspondiente (`"Cerca del límite"` / `"Límite superado"`) con saldo restante o acción `"Ajustar presupuesto"`.
- **HU-19 (Metas de ahorro Fase 3):** *Dado* una meta activa, *cuando* el usuario registra un aporte vinculado o manual, *entonces* actualiza el porcentaje de avance con precisión decimal exacta sin duplicar ingresos ni gastos.
- **HU-20 (Exportación CSV autorizada):** *Dado* un usuario autenticado, *cuando* solicita exportar su rango de movimientos, *entonces* solo incluye registros autorizados, neutraliza celdas que inicien con caracteres de fórmula (`=`, `+`, `-`, `@`, tabulador, retorno de carro), muestra aviso de copia sin cifrar y deja registro de auditoría.
- **HU-21 (Analítica y proyecciones Fase 4):** *Dado* un historial de `< 3` meses cerrados, *cuando* abre proyecciones, *entonces* explica que se requieren al menos `3` meses cerrados; con `>= 3` meses cerrados, separa visualmente y en tabla accesible `Histórico real`, `Supuestos` y `Estimado` excluyendo meses parciales.
- **HU-22 (Familia Fase 5):** *Dado* un espacio familiar, *cuando* se invita a un segundo integrante, *entonces* solo existen 2 roles (`Administrador familiar` y `Miembro`), toda cuenta nace privada y compartirla exige consentimiento explícito sin premarcar; solo `Administrador familiar` gestiona invitaciones y ajustes del espacio.

---

## 4. Prioridad MoSCoW

| Historia | Descripción breve | Prioridad | Fase |
| :--- | :--- | :---: | :--- |
| HU-01 | Registro, verificación, sesiones, revocación, recuperación, MFA opcional y límite de intentos | **Must** | MVP (Fase 2) |
| HU-02 | Aislamiento estricto por usuario | **Must** | MVP (Fase 2) |
| HU-03 | Múltiples cuentas (6 tipos con moneda, saldo, estado, propietario) | **Must** | MVP (Fase 2) |
| HU-04 | Cálculo exacto de saldos con precisión decimal | **Must** | MVP (Fase 2) |
| HU-05 | Transferencias entre cuentas propias neutras | **Must** | MVP (Fase 2) |
| HU-06 | Autor y fecha en movimientos (UTC / zona horaria usuario) e historial trazable | **Must** | MVP (Fase 2) |
| HU-07 | 11 categorías iniciales, creación/consulta y reglas deterministas básicas | **Must** | MVP (Fase 2) |
| HU-08 | Dashboard diferenciando Patrimonio Neto vs. Saldo Disponible | **Must** | MVP (Fase 2) |
| HU-09 | Persistencia entre sesiones y dispositivos | **Must** | MVP (Fase 2) |
| HU-10 | Precisión decimal, moneda explícita ISO 4217 y redondeo consistente | **Must** | MVP (Fase 2) |
| HU-11 | Auditoría inmutable de operaciones sensibles | **Must** | MVP (Fase 2) |
| HU-12 | Móvil mobile-first, claro/oscuro, Modo Discreto y WCAG 2.2 AA | **Must** | MVP (Fase 2) |
| HU-13 | Pruebas automatizadas críticas en verde | **Must** | MVP (Fase 2) |
| HU-14 | Despliegue reproducible con aprobación y verificación | **Must** | MVP (Fase 2) |
| HU-15 | Procedimiento probado de respaldo y recuperación | **Must** | MVP (Fase 2) |
| HU-16 | OCR de comprobantes con confirmación humana y duplicados | **Should** | Fase 3 |
| HU-17 | Categorización determinista avanzada (historial `n >= 3`, consenso `>= 80%`) | **Should** | Fase 3 |
| HU-18 | Presupuestos mensuales y alertas `80%` / `100%` | **Should** | Fase 3 |
| HU-19 | Metas de ahorro con aportes vinculados o manuales | **Should** | Fase 3 |
| HU-20 | Exportación CSV autorizada y sanitizada *(ver Pregunta abierta 7)* | **Should** | Fase 3 / MVP |
| HU-21 | Analítica y proyecciones transparentes (`>= 3` meses cerrados) | **Should** | Fase 4 |
| HU-22 | Espacio familiar con 2 roles (`Administrador familiar` y `Miembro`) | **Could** | Fase 5 |
| — | Conexión bancaria, scraping, Open Banking y credenciales bancarias | **Won't** | Excluido |
| — | IA/ML predictiva opaca o servicios LLM de pago | **Won't** | Excluido |
| — | Incorporación de Rust en el MVP | **Won't** | Excluido |
| — | Apps nativas iOS / Android | **Won't** | Excluido |
| — | Caché offline de datos financieros o comprobantes OCR en MVP | **Won't** | Excluido |
| — | Pauta publicitaria y rastreadores de anuncios en la app autenticada | **Won't** | Excluido |

---

## 5. Fuera de alcance

Exclusiones explícitas para el MVP (Fase 2) y la iteración actual:

- `[Seguro]` Conexión bancaria directa, *scraping*, agregadores financieros u Open Banking.
- `[Seguro]` Solicitud, transmisión o almacenamiento de contraseñas o credenciales bancarias.
- `[Seguro]` Inteligencia artificial / aprendizaje automático predictivo opaco o modelos generativos de pago (cualquier evaluación futura requiere `>= 1,000` transacciones/mes, techo determinista `< 80%` de cobertura o `> 15%` de corrección manual, mejora offline `>= +10 pp` y aprobación expresa del dueño).
- `[Seguro]` Componentes o reescrituras en Rust dentro del MVP.
- `[Seguro]` Aplicaciones nativas para iOS o Android.
- `[Seguro]` Almacenamiento/caché offline de datos financieros sensibles, movimientos, saldos o comprobantes OCR en el dispositivo en el MVP (al cerrar sesión o expirar, todo dato privado se purga del cliente).
- `[Seguro]` Pauta digital, campañas pagadas, píxeles publicitarios, CRM externo o rastreadores de terceros dentro de la aplicación autenticada (`$0.00 USD` en marketing pagado).
- `[Seguro]` Roles familiares adicionales fuera de `Administrador familiar` y `Miembro`, y soporte PDF multipágina en la primera entrega de OCR (Fase 3).

---

## 6. Métrica de éxito

`[Probable]` Al ser un producto greenfield sin línea base empírica, los indicadores de uso y rendimiento operan como hipótesis iniciales hasta acumular **`n >= 30`** registros/usuarios durante **`>= 7 días` continuos** (evitando decisiones prematuras). Todos los indicadores son compatibles con telemetría privacy-first (cero importes, saldos, comercios ni datos personales en analítica agregada; mínimo **`k >= 10`** usuarios por segmento).

### Integridad técnica y seguridad (obligatorias desde Día 1)
- `[Seguro]` Error de redondeo o coma flotante en cálculos monetarios: **`0.00%`**.
- `[Seguro]` Registros monetarios sin código de moneda ISO 4217 explícito: **`0.00%`**.
- `[Seguro]` Marcas de tiempo almacenadas en UTC con zona horaria IANA asociada: **`100%`**.
- `[Seguro]` Movimientos OCR auto-confirmados sin revisión humana (cuando aplique Fase 3): **`0.00%`**.
- `[Seguro]` Rastreadores publicitarios en la aplicación autenticada: **`0`**.
- `[Seguro]` Pruebas automatizadas críticas en verde antes de despliegue: **`100%`**.
- `[Seguro]` Accesibilidad verificada en móvil claro/oscuro: contraste **`>= 4.5:1`** (texto normal), **`>= 3.0:1`** (controles/foco), `CLS = 0` en Modo Discreto, áreas táctiles **`>= 44×44px`**.
- `[Seguro]` Disponibilidad y rendimiento objetivo (hipótesis inicial): lecturas `p95 <= 300 ms`, escrituras/exportación `p95 <= 1,000 ms`, tasa de errores de servidor `< 0.5%`, disponibilidad `>= 99.5%`, `INP < 150 ms`, `LCP < 2.5 s`.
- `[Seguro]` Recuperación ante incidente (plan gratuito): `RPO <= 24 h` (respaldo externo cifrado) / `<= 6 h` (historial de plataforma) y `RTO <= 60 min`, con **`1`** prueba de restauración completada con `100%` de cuadre.

### Activación y uso privacy-first (hipótesis iniciales)
- `[Probable]` Tiempo mediano de onboarding (crear primera cuenta + primer movimiento): **`<= 3 minutos`**.
- `[Probable]` Tasa de usuarios pilotos que completan primera cuenta + primer movimiento en su primera sesión: **`>= 70%`** (validar con `n >= 30` / `>= 7 d`).
- `[Especulando]` Retención de revisión en segunda semana (sin alertas externas pagadas, apoyado en resumen dentro de la app): **`>= 35%`** tras los primeros `14 días` de piloto.
- `[Probable]` Tasa de errores por usuario al registrar transferencias internas sin duplicar gastos: **`< 5%`** de reversiones en las primeras `24 h` posteriores al registro.

---

## 7. Preguntas abiertas

Decisiones de negocio pendientes de resolución por el dueño antes de iniciar desarrollo (Etapa I):

1. ~~**Moneda base por defecto y alcance multimoneda:**~~ **✅ RESUELTA — `D-01` (2026-12-19):** `[Seguro]` Moneda base por defecto **`DOP`** (`RD$`, ISO 4217, escala `2` decimales) y moneda secundaria **`USD`** (`US$`, ISO 4217, escala `2` decimales). Bajo regla multimoneda **`RA-01`**, el Dashboard presenta subtotales nativos separados por `DOP` y `USD` por defecto; la conversión consolidada es opcional y únicamente con tasa explícita `DOP <-> USD` registrada en `fx_rates` (sin APIs FX pagas).
2. ~~**Política de retención y eliminación de imágenes OCR (Fase 3):**~~ **✅ RESUELTA — `D-03` (2026-12-19):** `[Seguro]` Se adopta la **política híbrida de retención y custodia**:
   - **Imágenes OCR (Fase 3):** comprobantes **confirmados (`confirmed`) permanentes** (hasta que el usuario elimine el adjunto o su cuenta), con compresión obligatoria **WebP (`<= 200 KB`, máx. `1200 px`, strip EXIF/GPS)** y alerta de cuota al `80%` (`[Probable]` `~5,000` facturas en Supabase Storage Free `1 GB` o `~50,000` en Cloudflare R2 `10 GB`); borradores **descartados / fallidos (`discarded` / `failed`) con TTL automático `24 h`** (no se conserva PII descartada sin valor contable).
   - **Auditoría (`audit_events`):** **permanente** en PostgreSQL activo (`[Probable]` `~10 MB/año` para `10,000` eventos/hogar ≈ `1%` de Neon Free `1 GB`), con gatillo de archivado frío cifrado (`JSONL.zst`) únicamente si supera **`200 MB` (`20%` de cuota)**.
   - **Backups `pg_dump` y custodia `age`:** backups diarios rotativos **`30 días`** en GitHub Actions Artifacts (límite de plataforma Free `~500 MB` / techo `90 d`; no pueden mantenerse permanentes ahí), con **cifrado asimétrico `age`** (solo la **llave pública** vive en GitHub Secrets para cifrar en CI; la **llave privada** se conserva **permanentemente offline** bajo custodia exclusiva del dueño).
3. **Proveedores gratuitos definitivos y autorización de tarjeta:** `[Seguro]` ¿Se aprueba iniciar estrictamente sin tarjeta en proveedores gratuitos (con tiempos de encendido tras inactividad de hasta `30–60 s`) o se autoriza registrar método de pago para alternativas de mayor desempeño en ejecución o almacenamiento OCR en Fase 3? Además, ¿qué proveedor de correo transaccional gratuito se autorizará para la verificación de correo y recuperación de contraseña reales antes de la apertura pública?
4. **Modelo de monetización futuro:** `[Especulando]` ¿MoneyLive se concibe como producto gratuito, suscripción personal/familiar (*freemium*) o herramienta comercial? Esta decisión determina restricciones de términos de uso de hosting gratuito y prioridades de Fases 4–5.
5. ~~**País e impuestos prioritarios:**~~ **✅ RESUELTA (con referencia fiscal Fase 3 por validar) — `D-01` (2026-12-19):** `[Probable]` País piloto: **República Dominicana** (derivado de `DOP`/`RD$`), con zona horaria IANA por defecto **`America/Santo_Domingo`** (`UTC-4`, sin DST). `[Probable]` Referencia fiscal futura para Fase 3 (OCR): **ITBIS (18%)** y comprobantes fiscales dominicanos (**NCF / e-CF**), **pendiente de validación con el dueño antes de implementar Fase 3**.
6. ~~**Visibilidad de botones `OCR` y `Familia` en el MVP:**~~ **✅ RESUELTA — `D-04` (2026-12-19):** `[Seguro]` Confirmado ocultar completamente en el **MVP (Fase 2)** los módulos futuros (**`OCR / Escanear factura`**, **`Familia`**, **`Presupuestos avanzados`**, **`Analítica/Proyecciones`** y **`Metas de ahorro`**) de la navegación principal y del Quick Add mediante *feature flags* server-driven (`false` por defecto: `ocr_enabled=false`, `family_enabled=false`, `budgets_enabled=false`, `analytics_enabled=false`, `goals_enabled=false`), **sin** badges ni enlaces `"Próximamente"`, priorizando la simplicidad visual máxima.
7. **Catálogo de categorías iniciales y ubicación de Exportación CSV:** **🟡 PARCIALMENTE RESUELTA — `D-02` (2026-12-19):** `[Seguro]` Catálogo piloto recibido (`43` filas brutas) y auditado en [[Datos/Catalogo-Categorias-y-Reglas-Piloto]], separado en **Capa 1 (`system` RD sin PII)** (`28` gastos + `4` ingresos + `4` neutras/contextuales) y **Capa 2 (`user_custom` privada por cuenta)** (`5` categorías + tokens de vehículos propios), con PII y ruido de PDF excluidos. `[Probable]` **Pendiente de confirmar con el dueño:** (a) tamaño de semilla en MVP (`11` categorías compactas vs. set ampliado `system`), (b) ajustes/colisiones auditados (`Inversion`/`Inversión` + `FACEBK`, `Innovacentro`, `Smartcraft`/`Smartcraft LP`, reglas `TRANSFER_INTERNAL` incluyendo `Ahorros`, keywords faltantes y tasa DGII `0.15%`/`0.20%`) y (c) si la **exportación CSV autorizada (`HU-20`)** entra obligatoriamente en **Fase 2 (MVP)** o se entrega en **Fase 3**.
8. **Alineación de numeración de fases y grupo piloto:** `[Seguro]` Confirmar unificación de nomenclatura (**MVP = Fase 2** vs. "Fase 1" en documentos previos) y definir el canal/cohorte del piloto orgánico inicial (`n >= 30` registros/usuarios durante `>= 7 días`) para establecer la línea base real.

---

Spec lista para aprobación del dueño.