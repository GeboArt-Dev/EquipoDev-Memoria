---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-17
p0_backlog: 1
---

# Spec - Tutorial Interactivo Contextual ("¿Cómo se hace?") con Botón X de Cierre

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog P0]]

## 1. Objetivo
Resolver la fricción de adopción y la curva de aprendizaje de los administradores y encargados de RRHH en CheckIn proporcionando asistencia contextual interactiva en vivo por pantalla mediante el botón `(?) ¿Cómo se hace?` `[Seguro]`, permitiendo elegir entre una práctica simulada sin alterar la base de datos o una guía paso a paso sobre los controles reales, con salida inmediata mediante botón **X** superior `[Seguro]`. Beneficia directamente a los gerentes de sucursal, encargados de nómina y administradores de empresas clientes en la República Dominicana.

## 2. Historias de Usuario

- **HU-01 (Punto de Entrada Accesible y Botón Contextual en Cabecera)**: Como Administrador de CheckIn, quiero visualizar un botón `(?) ¿Cómo se hace?` en la esquina superior derecha de la cabecera de cada módulo administrativo, para poder invocar ayuda interactiva relevante para la tarea que estoy ejecutando en pantalla `[Seguro]`.
- **HU-02 (Detección Dinámica de Módulo y Presentación de Tarea Primaria)**: Como Administrador, quiero que al pulsar el botón de asistencia se identifique automáticamente la ruta actual y se despliegue un modal de bienvenida con el título de la tarea primaria correspondiente (ej. en `/admin/turnos` ➔ "Agregar un empleado") y el subtítulo *"Le señalo en la pantalla real qué tocar"*, para comprender de inmediato qué flujo voy a aprender `[Seguro]`.
- **HU-03 (Modal de Bienvenida con Selección de Modo y Cierre Rápido mediante Botón X)**: Como Administrador, quiero disponer en el modal de dos opciones de aprendizaje claras ("Practicar sin guardar" y "Hacerlo de verdad") junto a un botón **X** en la esquina superior derecha para cerrar el modal sin fricción, habiéndose eliminado el botón textual redundante "Salir" `[Seguro]`.
- **HU-04 (Modo de Simulación: Practicar sin Guardar)**: Como Administrador en entrenamiento, quiero recorrer el flujo de la tarea dentro de un entorno guiado o sandbox efímero con datos de prueba preconfigurados, para practicar la interacción completa sin riesgo de insertar o alterar registros en la base de datos de producción `[Seguro]`.
- **HU-05 (Modo en Vivo: Hacerlo de Verdad)**: Como Administrador listo para operar, quiero recibir indicaciones secuenciales en vivo que resalten paso a paso los controles y campos reales del formulario mediante elementos flotantes (tooltips/beacons), para completar mi tarea real sin equivocarme en los campos obligatorios `[Seguro]`.
- **HU-06 (Persistencia Local de Tours Vistos y Cancelación Accesible)**: Como Administrador recurrente, quiero que el sistema recuerde qué tutoriales ya he completado y me permita abortar cualquier tour activo pulsando la tecla `Escape` o el botón de cierre en cualquier paso, para evitar interrupciones no deseadas en mi flujo operativo `[Probable]`.
- **HU-07 (Soporte Dual de Tema Claro / Oscuro y Accesibilidad de Teclado)**: Como Administrador con preferencias visuales específicas, quiero que los modales, tooltips y resaltados mantengan contraste WCAG AA tanto en tema claro como oscuro, siendo operables al 100% mediante teclado (`Tab`, `Enter`, `Space`, `Escape`), para asegurar una experiencia inclusiva y consistente `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

```gherkin
Escenario: Visualización y accionamiento del botón contextual en la cabecera
  Dado que un usuario autenticado con rol administrativo navega a cualquier pantalla bajo "/admin/*" (por ejemplo, "/admin/turnos")
  Cuando la cabecera del módulo ("PageHeader") termina de renderizarse
  Entonces se muestra en el extremo superior derecho el botón con icono y texto "(?) ¿Cómo se hace?"
  Y el botón cuenta con atributo accesible "aria-label" y es focable mediante teclado (tecla Tab)
  Y al presionar la tecla Enter o Espacio sobre el botón, se abre el modal de bienvenida contextual en menos de 100 milisegundos.

Escenario: Mapeo contextual del título según la ruta activa
  Dado que el usuario abre el tutorial interactivo
  Cuando se encuentra en la ruta "/admin/turnos"
  Entonces el modal muestra el título principal "Agregar un empleado" y el subtítulo "Le señalo en la pantalla real qué tocar."
  Cuando el usuario se encuentra en la ruta "/admin/colaboradores"
  Entonces el modal muestra el título principal "Alta de colaborador" y el subtítulo "Le señalo en la pantalla real qué tocar."
  Cuando el usuario se encuentra en la ruta "/admin/nomina"
  Entonces el modal muestra el título principal "Generar nómina quincenal" y el subtítulo "Le señalo en la pantalla real qué tocar."
  Cuando el usuario se encuentra en la ruta "/admin/cortes"
  Entonces el modal muestra el título principal "Ejecutar corte diario por sucursal" y el subtítulo "Le señalo en la pantalla real qué tocar."
  Cuando el usuario se encuentra en la ruta "/admin/dispositivos"
  Entonces el modal muestra el título principal "Vincular nuevo quiosco o terminal" y el subtítulo "Le señalo en la pantalla real qué tocar.".

Escenario: Anatomía del modal de bienvenida y presencia obligatoria del botón X
  Dado que se despliega el modal de bienvenida del tutorial
  Cuando el usuario inspecciona los controles disponibles en el diálogo
  Entonces se visualiza en la esquina superior derecha del contenedor un botón de icono "X" con etiqueta accesible "Cerrar tutorial"
  Y se visualiza un botón primario destacado oscuro con el texto "👁️ Practicar sin guardar"
  Y se visualiza un botón secundario claro con borde con el texto "▶️ Hacerlo de verdad"
  Y NO existe ningún botón textual inferior denominado "Salir" en todo el cuerpo del diálogo
  Y al hacer clic en el botón "X" o presionar la tecla Escape, el modal se cierra inmediatamente restaurando el foco en el botón de origen.

Escenario: Ejecución del modo "Practicar sin guardar" (Sandbox Efímero)
  Dado que el usuario selecciona la opción "👁️ Practicar sin guardar" en el modal de bienvenida
  Cuando se inicia la secuencia de práctica guiada
  Entonces el sistema activa un indicador visual en pantalla ("Modo Práctica - No altera datos reales")
  Y guía al usuario paso a paso señalando los campos del flujo mediante un contenedor flotante con botón "Siguiente" y botón "X"
  Y al culminar todos los pasos del flujo simulado y presionar "Finalizar", NO se emite ninguna llamada HTTP de mutación (POST/PUT/PATCH/DELETE) a la API de producción
  Y se muestra un mensaje de felicitación invitando a ejecutar el flujo en vivo con la opción "Hacerlo de verdad".

Escenario: Ejecución del modo "Hacerlo de verdad" (Asistencia en Vivo)
  Dado que el usuario selecciona la opción "▶️ Hacerlo de verdad" en el modal de bienvenida
  Cuando se inicia la asistencia en pantalla
  Entonces el foco y un resalte visual (spotlight/borde perimetral) se posicionan sobre el primer control real del formulario (ej. botón "+ Nuevo Turno" o "+ Agregar Empleado")
  Y se muestra un tooltip explicativo señalando la acción exacta requerida
  Y al completar la acción o hacer clic en "Siguiente", el resalte avanza al siguiente elemento interactivo del formulario
  Y los datos introducidos por el usuario durante este modo se procesan y persisten normalmente en la base de datos de CheckIn al enviar el formulario.

Escenario: Cancelación inmediata y salida limpia en cualquier paso del tour
  Dado que un tour interactivo está en progreso en cualquiera de sus dos modos ("Practicar sin guardar" o "Hacerlo de verdad")
  Cuando el usuario pulsa la tecla "Escape" o hace clic en el botón "X" del tooltip flotante
  Entonces el tour finaliza de forma inmediata
  Y se remueven todas las máscaras, fondos oscurecidos, tooltips flotantes e indicadores de simulación del DOM
  Y los formularios reales permanecen en el estado en que los dejó el usuario sin pérdida de información escrita.

Escenario: Persistencia local del estado de tours
  Dado que un usuario completa exitosamente el tutorial de una pantalla específica
  Cuando finaliza el último paso
  Entonces el identificador del tour completado se almacena en el almacenamiento local del navegador ("localStorage") bajo una clave estructurada (ej. "checkin_tour_completed_<pantalla_id>")
  Y el botón contextual de la cabecera permanece accesible en todo momento para permitir relanzar el tutorial bajo demanda si el usuario lo desea.
```

## 4. Prioridad MoSCoW

| Prioridad | Historias / Capacidades | Justificación de Negocio |
|:---:|---|---|
| **Must Have** | HU-01 (Botón cabecera `(?) ¿Cómo se hace?`), HU-02 (Detección por ruta y tareas primarias en `/admin/turnos`, `/admin/colaboradores`, `/admin/nomina`, `/admin/cortes`, `/admin/dispositivos`), HU-03 (Modal centrado con botón X superior, eliminación de botón inferior "Salir", opciones "Practicar sin guardar" y "Hacerlo de verdad"), HU-04 (Sandbox efímero sin persistencia), HU-05 (Asistencia en vivo sobre DOM real), HU-06 (Salida limpia con `Escape` o `X`). | Cumplimiento del requerimiento mandatorio de adopción fijado por el dueño para la operación en empresas dominicanas `[Seguro]`. |
| **Should Have** | HU-07 (Persistencia en `localStorage` de tours completados y contraste estricto WCAG AA en tema claro y oscuro). | Garantiza consistencia en la experiencia de usuario y accesibilidad regulatoria `[Probable]`. |
| **Could Have** | Indicador de progreso por pasos numéricos (ej. "Paso 1 de 4") visible en los tooltips flotantes. | Facilita la noción de duración del recorrido al usuario nuevo `[Probable]`. |
| **Won't Have (Esta Iteración)** | Editor visual WYSIWYG para que los administradores creen sus propios tours personalizados sin código. | Pertenece a una fase posterior de parametrización avanzada para clientes enterprise `[Seguro]`. |
| **Won't Have (Esta Iteración)** | Tours guiados en la pantalla de marcaje del colaborador (`/marcar`) o en el portal de autoservicio del empleado. | El foco P0 está estrictamente restringido al panel administrativo (`/admin/*`) `[Seguro]`. |

## 5. Fuera de Alcance

1. **Grabación o reproducción de video integrado:** No se incluirán reproductores de video incrustados (YouTube/Vimeo) dentro del modal ni streaming de pantalla `[Seguro]`.
2. **Sincronización de progreso en base de datos:** El estado de visualización o completitud de los tours no se almacenará en tablas de PostgreSQL; reside exclusivamente en el cliente (`localStorage`) para evitar sobrecarga de red y migraciones de esquema `[Seguro]`.
3. **Módulos no administrativos:** Quedan excluidos del tour el portal público de autenticación (`/login`, `/registro`), la terminal física de quiosco (`/kiosco`) y el portal de marcaje personal (`/marcar`) `[Seguro]`.
4. **Asistencia por chat o chatbot de IA interactivo:** El tour es determinista y guiado paso a paso por reglas de interfaz fijas; no incluye prompts de lenguaje natural en esta fase `[Seguro]`.

## 6. Métricas de Éxito

1. **Tasa de Culminación de Tareas Primarias:** ≥ 85% de los administradores primerizos que inician el tour completan con éxito la creación de su primer turno, colaborador o nómina quincenal `[Probable]`.
2. **Reducción de Tickets de Soporte de Primer Nivel:** Disminución de al menos un 40% en consultas operativas dirigidas a soporte técnico con la temática "cómo agrego un empleado" o "cómo vinculo una terminal" en los primeros 30 días posteriores al despliegue `[Probable]`.
3. **Tiempo de Cierre Inmediato (Botón X / Escape):** Latencia de desmontaje del modal y de los tooltips de asistencia ≤ 50 milisegundos sin bloqueos de interfaz ni pérdidas de foco `[Seguro]`.
4. **Cero Mutaciones Accidentales:** 0.00% de inserciones o mutaciones en la base de datos de producción originadas durante la ejecución del modo "Practicar sin guardar" `[Seguro]`.

## 7. Preguntas Abiertas

1. **Catálogo de rutas secundarias:** ¿Se habilitará un tutorial secundario en subpantallas modales complejas (ej. configurador de turnos rotativos 3x3) o se limitará exclusivamente a la vista principal de cada módulo administrativo? `[Especulando]`
2. **Reinicio de tutoriales por actualización de versión:** ¿Debe un cambio mayor de interfaz en una pantalla invalidar automáticamente la marca en `localStorage` para sugerir volver a tomar el tutorial al usuario? `[Probable]`
3. **Permisos y visibilidad según rol:** En empresas con roles restringidos (ej. Supervisor de Sucursal que no puede calcular nómina), ¿el botón contextual debe ocultarse completamente si el usuario no tiene permisos para la acción guiada, o debe mostrar un aviso de permiso insuficiente? `[Probable]`

---
Spec lista para aprobación del dueño.
