---
tags: [AgendySuite, spec]
fecha: 2026-11-25
autor: product-owner
version: 2.1
estado: Aprobada por el dueño
---

# Spec - Footer por bloques (versión simple) v2.1

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · Reemplaza la experiencia de footer de [[ADR 012 - footer-politicas-internas-y-breadcrumbs]] (los breadcrumbs no cambian).

> v2.1: el dueño aprobó la v2, confirmó P1 y añadió la frase central del footer (HU5).

## Diagnóstico
- [Seguro] La pantalla actual de Políticas internas mezcla 3 bloques fijos, dos cuadros "Notas Generales" con chips "+ bloque" / "Insertar todos" y marcadores `### Título`. El dueño la calificó como "muy confusa".
- [Seguro] Respuesta literal del dueño (v2): "Las notas son generales y no importa si también modifican documentos ya emitidos. Debo poder crear bloques y definirle descripción y texto. Posteriormente debo poder elegir en qué nota asignar o insertar cada bloque."
- [Seguro] Añadido literal del dueño (v2.1): "agregar un espacio para definir una frase que aparece centralizada en el footer entre las notas y los créditos".
- [Seguro] Existen 2 notas generales por empresa: Notas Generales de Cotizaciones y Notas Generales de Facturas.
- [Seguro] El footer tiene 3 espacios: Métodos de pago, Condiciones de pago, Información fiscal y legal.

## Decisiones del dueño incorporadas
- **D1** Las notas son generales de la empresa. No hay copia por documento: el footer de cada cotización/factura muestra la nota general vigente. Es aceptable que cambiar un bloque o una nota cambie documentos ya emitidos.
- **D2** Un bloque = **descripción** (nombre corto) + **texto**. Crear, editar, eliminar.
- **D3** El dueño elige en qué nota (Cotizaciones y/o Facturas) va cada bloque.
- **D4** Solo cotizaciones y facturas; texto de hasta 1.000 caracteres por bloque; sin límite de cantidad de bloques.
- **D5 (P1 confirmada)** Al insertar un bloque en una nota se elige también su espacio. Sin texto libre en la nota ni marcadores `###`: todo texto es un bloque. Un mismo bloque puede ir en una o ambas notas y en espacios distintos en cada una.
- **D6 (añadido v2.1)** Una frase central por nota general (una para Cotizaciones, otra para Facturas), configurada en Políticas internas junto a cada nota, mostrada centrada entre los 3 espacios y los créditos del footer.

## Pantalla de Configuración > Mi empresa > Políticas internas

```
Bloques                                              [Nuevo bloque]
  Cuenta Qik            Banco Qik · Cuenta de ahorro 1010986498 ...   Editar  Eliminar
  Tasa de cambio        Los montos en USD se convierten a la tasa ...   Editar  Eliminar
  Régimen fiscal        Somos agentes de retención de ITBIS ...         Editar  Eliminar

Nota general de Cotizaciones
  Métodos de pago               Cuenta Qik          [subir] [bajar] [quitar]
                                [Agregar bloque v]
  Condiciones de pago           Tasa de cambio      [subir] [bajar] [quitar]
                                [Agregar bloque v]
  Información fiscal y legal    (vacío)
                                [Agregar bloque v]
  Frase central del footer      [ Gracias por preferirnos            ] 23/200

Nota general de Facturas
  (mismos 3 espacios + Frase central del footer)
                                                     [Guardar]
```

Footer resultante en una cotización:

```
MÉTODOS DE PAGO                 CONDICIONES DE PAGO
Banco Qik                       Los montos en USD se convierten
Cuenta de ahorro 1010986498     a la tasa del día de pago.
A nombre de Empresa X SRL

                    Gracias por preferirnos
---------------------------------------------------------------
(créditos / línea institucional inferior)
```

## 1. Objetivo
Que la empresa escriba una sola vez sus textos repetitivos (cuentas, tasa de cambio, régimen fiscal) y una frase de cierre, y decida en qué nota general y en qué espacio del footer aparecen, viendo en los documentos exactamente ese texto. Beneficiarios: administrador de la empresa y cliente que recibe el documento.

## 2. Historias, criterios de aceptación y prioridad

### HU1 - Gestionar bloques (Must)
Como administrador de la empresa, quiero crear, editar y eliminar bloques con descripción y texto en Políticas internas, para tener mis textos reutilizables en un solo lugar.
- **CA1.1** Dado que abro Políticas internas, Cuando carga la pantalla, Entonces veo la lista de bloques (descripción + primeros caracteres del texto) y el botón "Nuevo bloque"; no aparecen marcadores `###`, chips "+ bloque" ni "Insertar todos".
- **CA1.2** Dado que creo el bloque "Cuenta Qik" con un texto de 4 líneas, Cuando guardo y recargo, Entonces el bloque conserva la misma descripción y las mismas 4 líneas.
- **CA1.3** Dado descripción o texto vacíos, Cuando pulso guardar, Entonces no se guarda y se indica el campo que falta.
- **CA1.4** Dado un texto de 1.001 caracteres, Cuando pulso guardar, Entonces no se guarda y se indica el límite de 1.000; con 1.000 caracteres sí se guarda.
- **CA1.5** Dado que existe "Cuenta Qik", Cuando creo otro bloque "cuenta qik", Entonces se rechaza por descripción repetida (sin distinguir mayúsculas).
- **CA1.6** Dado un bloque, Cuando lo elimino, Entonces se pide confirmación indicando en qué notas está usado; al confirmar desaparece de la lista y de esas notas.
- **CA1.7** Dado que la empresa A tiene bloques, Cuando un usuario de la empresa B abre Políticas internas, Entonces no ve ningún bloque de A.

### HU2 - Insertar bloques en las notas generales (Must)
Como administrador, quiero elegir en qué nota general (Cotizaciones y/o Facturas) y en qué espacio del footer va cada bloque, para controlar qué ve el cliente en cada tipo de documento.
- **CA2.1** Dado cada nota general, Cuando la veo, Entonces muestra exactamente 3 espacios: "Métodos de pago", "Condiciones de pago", "Información fiscal y legal".
- **CA2.2** Dado un espacio, Cuando pulso "Agregar bloque" y elijo uno, Entonces aparece en ese espacio en máximo 2 clics.
- **CA2.3** Dado un bloque ya presente en un espacio de una nota, Cuando intento agregarlo otra vez al mismo espacio de esa nota, Entonces no se duplica (no aparece en el selector).
- **CA2.4** Dado un espacio con 2 bloques, Cuando subo/bajo o quito uno, Entonces el orden o contenido cambia y se conserva tras guardar y recargar.
- **CA2.5** Dado el mismo bloque, Cuando lo agrego a la nota de Cotizaciones y a la de Facturas, Entonces aparece en ambas; editar su texto una vez cambia ambas.
- **CA2.6** Dado que no hay bloques, Cuando abro "Agregar bloque", Entonces veo "No hay bloques definidos" y la opción "Nuevo bloque".

### HU3 - Footer literal en los documentos (Must)
Como cliente que recibe el documento, quiero ver en el pie los textos completos configurados, para saber cómo pagar y bajo qué condiciones.
- **CA3.1** Dado una nota general con bloques, Cuando abro cualquier cotización (o factura, según la nota) en vista interna, impresión/PDF y vista pública por enlace, Entonces las 3 vistas muestran el texto de cada bloque idéntico carácter por carácter, con sus saltos de línea, bajo el título de su espacio, en el orden configurado, sin la descripción del bloque y sin textos añadidos por el sistema.
- **CA3.2** Dado un espacio sin bloques, Cuando se muestra el documento, Entonces ese espacio no aparece (ni título vacío); con los 3 vacíos no aparece la sección, pero sí la línea institucional inferior.
- **CA3.3** Dado que edito un bloque usado en la nota de Facturas, Cuando abro una factura emitida antes del cambio, Entonces muestra el texto nuevo (comportamiento aceptado por el dueño).
- **CA3.4** Dado un texto con un número de cuenta de 10 dígitos, Cuando se imprime, Entonces el número aparece completo y separado del texto que lo rodea.

### HU4 - Migrar lo configurado hoy (Must)
Como empresa que ya configuró textos, quiero que mis 3 bloques fijos y mis notas actuales pasen al nuevo formato, para no reescribir nada.
- **CA4.1** Dado los 3 bloques fijos actuales, Cuando se activa la nueva versión, Entonces existen como bloques con su título como descripción y su contenido idéntico.
- **CA4.2** Dado una nota con secciones `### Título`, Cuando se migra, Entonces cada sección queda como bloque insertado en esa nota; si su texto es igual a un bloque ya existente se reutiliza ese bloque (sin duplicados).
- **CA4.3** Dado una sección cuyo título coincide con un espacio o con un título legado ("Realizar Pagos a" -> Métodos de pago; "Conversión de Moneda" -> Condiciones de pago; "Impuestos y Retenciones" -> Información fiscal y legal), Cuando se migra, Entonces queda en ese espacio; cualquier otra sección o texto sin marcadores queda en "Información fiscal y legal" con descripción "Nota anterior".
- **CA4.4** Dado 10 cotizaciones y 10 facturas previas, Cuando se abren tras la migración, Entonces su footer contiene el mismo texto que antes (0 textos perdidos); solo puede cambiar la ubicación por espacio.
- **CA4.5** Dado la migración, Cuando termina, Entonces la frase central de ambas notas queda vacía (no se rellena con texto existente).

### HU5 - Frase central del footer (Must)
Como administrador, quiero definir una frase corta para el footer de Cotizaciones y otra para el de Facturas, para cerrar cada documento con un mensaje propio (p. ej. "Gracias por preferirnos").
- **CA5.1** Dado Políticas internas, Cuando veo cada nota general, Entonces debajo de sus 3 espacios hay un único campo "Frase central del footer" con contador de caracteres (x/200).
- **CA5.2** Dado una frase de 201 caracteres, Cuando pulso guardar, Entonces no se guarda y se indica el límite de 200; con 200 caracteres sí se guarda y se conserva idéntica tras recargar.
- **CA5.3** Dado que pego texto con saltos de línea, Cuando se guarda, Entonces queda en una sola línea (cada salto se sustituye por un espacio).
- **CA5.4** Dado la frase "Gracias por preferirnos" en la nota de Cotizaciones, Cuando abro una cotización en vista interna, impresión/PDF y vista pública, Entonces las 3 vistas muestran la frase idéntica carácter por carácter, centrada horizontalmente, debajo de los 3 espacios de notas y encima de los créditos; ninguna factura la muestra.
- **CA5.5** Dado la frase vacía o solo con espacios, Cuando se muestra el documento, Entonces no aparece ni la frase ni un hueco reservado para ella.
- **CA5.6** Dado los 3 espacios vacíos y una frase definida, Cuando se muestra el documento, Entonces aparece la frase centrada encima de los créditos.
- **CA5.7** Dado la empresa A con frase definida, Cuando un usuario de la empresa B abre sus documentos o Políticas internas, Entonces no ve la frase de A.

| Historia | Prioridad |
|---|---|
| HU1 Gestionar bloques | Must |
| HU2 Insertar bloques en notas y espacios | Must |
| HU3 Footer literal | Must |
| HU4 Migración | Must |
| HU5 Frase central del footer | Must |
| Texto libre o footer distinto por documento | Won't |
| Renombrar, añadir o quitar espacios del footer | Won't |

## 3. Fuera de alcance
- Footer, notas o frase propias por documento y copia/congelado del texto al emitir.
- Renombrar, añadir o quitar espacios: son 3 fijos.
- Más de una frase central por nota, o formato (negritas, tamaño, color) en la frase.
- Formato enriquecido (negritas, enlaces, imágenes) y variables dinámicas (cliente, total).
- Notas de crédito/débito, otros tipos e-CF, compras/suplidores.
- Cambios en el XML e-CF o en lo enviado a la DGII (la frase tampoco va al XML).
- Editar el contenido de los créditos / línea institucional inferior.
- Breadcrumbs, precio abierto y demás partes de la v0.2.0.

## 4. Métricas de éxito
- El dueño crea un bloque y lo inserta en la nota de Cotizaciones en menos de 60 segundos sin ayuda.
- 100% de coincidencia carácter por carácter del texto de bloques y de la frase central entre vista interna, impresión/PDF y vista pública (3 documentos por tipo).
- 0 apariciones de `###`, chips "+ bloque" o "Insertar todos" en la interfaz.
- 0 textos perdidos en la muestra de migración (10 cotizaciones + 10 facturas).
- 0 documentos con frase vacía que muestren un hueco o línea en su lugar (muestra de 3 por tipo).

## 5. Preguntas abiertas
- **P1** Resuelta (D5).
- **P2 Créditos**: [Probable] "los créditos" = la línea institucional inferior actual del footer. Confirmar si es otro elemento.
- **P3 Límite de la frase**: [Especulando] 200 caracteres en una sola línea es suficiente; confirmar o indicar otro límite.

Spec lista para aprobación del dueño.
