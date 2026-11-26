---
tags: [AgendySuite, ux]
fecha: 2026-11-26
autor: ux-designer
version_evaluada: v0.3.2
---

# UX - Auditoria PDF de cotizacion (CT260000020)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Relacionado: [[Fixes/Fix - PDF carta y comentario de items]], [[QA/QA - pdf-carta-comentario-items]], [[UX/UX - footer-bloques-simple]]

Fuente: PDF real impreso por el dueño (`CT260000020`, 2 paginas Letter, 918 KB), leido pagina por pagina. Se evalua como lo veria el cliente final. Solo se reporta lo visible; el codigo (`pdfPaginado.ts`) se leyo unicamente para explicar la causa del corte.

## 1. Historias cubiertas
No hay spec nueva: es una auditoria de la salida del flujo vigente (Fix PDF carta y comentario de items, v0.3.2, y footer por bloques, ADR 013). Sirve de insumo para una spec/fix posterior.

## 2. Evidencia por pagina

### Pagina 1 (llena hasta ~90 %)
- Cabecera: logo "tête creativa agency" a la izquierda; a la derecha "COTIZACIÓN", "TETE CREATIVA AGENCY SRL", "RNC: 133624729", direccion "42-52, C. 1ra, Santo Domingo Este", telefono "18295324161". Linea lavanda separadora.
- Tarjeta "PREPARADO PARA": Carlos Alberto Marquez Rijo, "Cédula/Doc: 00101499192", correo. Sin telefono ni direccion del cliente.
- Tarjeta "DETALLES DE COTIZACIÓN" (fondo lavanda): Numero CT260000020, Fecha de Emision 18/11/2026, "Vence en" 28/11/2026.
- Tabla (CANT · DESCRIPCIÓN · UNIDAD · PRECIO · ITBIS · SUBTOTAL), 3 items:
  - 1 · Desarrollo Web · Servicio · RD$60,000.00 · RD$5,400.00 · **RD$30,000.00**. Comentario: "...0-p20 GB de almacenamiento..." (errata en el dato).
  - 1 · Servicio WEBSAFE · Servicio · RD$39,000.00 · RD$1,620.00 · **RD$9,000.00**. Comentario de 4 lineas.
  - 1 · Registro de dominio web: PASOCONFICHA · Unidad · RD$3,600.00 · RD$0.00 · RD$3,600.00. Comentario con "[Recomendado] pasoconficha.do | RD$2,000.00 | 1 año", dos "[Opcional]" de RD$800.00, y aviso de disponibilidad con URL en texto plano.
- Pie de pagina 1: aparece el titulo "OBSERVACIONES" solo y el **borde superior de la tarjeta de totales cortado** (~2 mm de tarjeta). Resto en blanco.
- Sin numero de pagina.

### Pagina 2 (llena hasta ~50 %, mitad inferior en blanco)
- Arranca sin margen superior: la tarjeta de totales empieza pegada al borde (continuacion de la cortada en pag. 1). Tarjeta de observaciones huerfana de su titulo: "Para iniciar el proyecto debe realizar el pago segun las condiciones establecidas en la propuesta escrita."
- Totales: Subtotal RD$102,600.00 · "%58.48 Descuento:" -RD$60,000.00 (verde) · Subtotal con descuento RD$42,600.00 · "ITBIS (tasas mixtas):" +RD$7,020.00 · "TOTAL A PAGAR:" RD$49,620.00 (morado).
- Footer 3 columnas: METODOS DE PAGO (cuenta Qik, titulares personas fisicas con cedula, instruccion de enviar recibo por correo) · CONDICIONES DE PAGO (solo tasa de cambio USD/RD$; salto de linea forzado despues de "Venta") · INFORMACION FISCAL Y LEGAL (no es factura fiscal; contribuyente RST).
- Frase central: "Creemos en el exito de su proyecto y estamos emocionados de ser parte de su camino hacia la cumbre en linea."
- Creditos: "TETE CREATIVA AGENCY SRL · Documento generado electronicamente por AgendySuite · Republica Dominicana".
- Sin encabezado repetido, sin numero de cotizacion ni numero de pagina.

## 3. Hallazgos por eje

### 3.1 Paginas y espacio
- 2 paginas; contenido real ~1,5 paginas. Pag. 1 tiene ~10 % desperdiciado al pie y pag. 2 ~50 % en blanco. El documento no es largo; el problema es el corte, no la extension.
- Margenes laterales correctos; la cabecera ocupa ~20 % de la pag. 1 (logo grande + espacios), compactable ~15 mm.

### 3.2 Cortes de pagina (lo mas grave)
- **Titulo "OBSERVACIONES" huerfano** al pie de pag. 1 y su tarjeta en pag. 2.
- **Tarjeta de totales partida**: borde superior en pag. 1, contenido en pag. 2 sin margen superior.
- Causa (lectura del generador): `medirBloquesIndivisibles` solo protege filas, parrafos y hojas de texto; los contenedores (tarjeta de totales, bloque observaciones+totales) no son indivisibles y el titulo no tiene "keep-with-next". Tampoco se agrega margen superior en paginas siguientes.
- Sin numeracion "Pagina X de Y" ni referencia del documento en pag. 2.
- La tabla cupo en pag. 1, asi que no se pudo observar si la cabecera de tabla se repite (no se repetiria con el metodo de imagen).

### 3.3 Jerarquia y legibilidad
- Jerarquia general buena: titulo, empresa, tarjetas, tabla, total destacado.
- **Comentarios, UNIDAD e ITBIS en gris claro** (aprox. slate-400 sobre blanco): contraste estimado < 4.5:1, en impresion se lavan. Son justamente el texto que explica el servicio.
- Montos alineados a la derecha y consistentes (RD$ + miles + 2 decimales). Correcto.
- Cabeceras de tabla en morado/lavanda: cumple "acento", pero junto al fondo lavanda de la tarjeta de detalles y la linea lavanda suman tres usos decorativos del morado.
- Tarjetas con esquinas redondeadas y fondos tintados: aspecto de web app mas que de documento comercial; al imprimir en B/N los fondos quedan grises.

### 3.4 Tabla de items
- **Inconsistencia aritmetica visible**: 1 x RD$60,000.00 = RD$30,000.00 y 1 x RD$39,000.00 = RD$9,000.00. El descuento por linea no tiene columna; el cliente ve una multiplicacion incorrecta. ITBIS por linea se calcula sobre el neto (18 % de 30,000 = 5,400), lo cual tampoco se explica.
- Item 3: el precio RD$3,600.00 equivale a la suma de recomendado + dos opcionales (2,000 + 800 + 800). Si son "opcionales" pero ya estan cobrados, es ambiguo para el cliente (dato/contenido, no UI).
- Ancho del comentario (desde DESCRIPCIÓN hasta el borde) adecuado tras v0.3.2; sangria con barra izquierda clara.
- No se observa texto duplicado nombre vs descripcion en este documento.
- URL del comentario no es clicable (PDF rasterizado).
- Errata "0-p20 GB" en el comentario del item 1 (dato del maestro/cotizacion).

### 3.5 Totales y observaciones
- Cuadre correcto: 102,600 - 60,000 = 42,600; + 7,020 = 49,620.
- Etiqueta "%58.48 Descuento" con el simbolo antes del numero: formato no natural; mejor "Descuento (58.48 %)".
- "ITBIS (tasas mixtas)" es jerga interna; el cliente espera "ITBIS 18 %" o desglose por tasa (18 % / exento).
- Sin total en letras (habitual en cotizaciones formales en RD).
- Observaciones remiten a "la propuesta escrita": el documento no se sostiene solo; las condiciones reales (anticipo, plazos) no estan.

### 3.6 Footer
- Los 3 bloques se entienden por su titulo. Tipografia pequena pero legible.
- "Condiciones de pago" solo habla de tasa de cambio USD, irrelevante en una cotizacion 100 % RD$; no dice anticipo, plazo ni hitos. Salto de linea manual despues de "Venta" rompe el parrafo.
- "Metodos de pago": titulares personas fisicas para pago a una SRL; puede generar desconfianza. Mezcla datos bancarios e instruccion de envio de recibo sin separacion visual (sin etiquetas Banco/Tipo/Cuenta/Titular).
- Frase central: correcta como cierre, ocupa poco.
- Creditos discretos; correcto.

### 3.7 Datos de cliente, empresa, fechas
- RNC sin mascara (133624729 en vez de 133-62472-9), cedula sin mascara (00101499192 en vez de 001-0149919-2), telefono sin formato (18295324161 en vez de (829) 532-4161). CLAUDE.md define la mascara como regla de UI.
- Falta correo/web de la empresa emisora en la cabecera.
- "Vence en 28/11/2026": "Vence en" pide una duracion; mejor "Valida hasta" + "(10 dias)".
- Falta moneda declarada (todo en RD$, pero no se dice "Moneda: Peso dominicano").
- Falta vendedor/contacto responsable.

### 3.8 Calidad de render
- Todo el documento es imagen (html-to-image + JPEG): texto no seleccionable ni buscable, URL no clicable, 918 KB para 2 paginas. A la resolucion leida el texto es nitido; no se pudo evaluar a zoom alto.
- Sin artefactos visibles salvo el borde de tarjeta cortado (pag. 1) y el arranque sin margen (pag. 2). Sin marca de agua.

### 3.9 Lo que falta para una cotizacion formal dominicana
- Bloque de **aceptacion**: "Aceptado por / Cedula-RNC / Firma / Fecha" y forma de aceptacion (firmar y devolver, o responder correo).
- Condiciones comerciales: anticipo (%), saldo, tiempo de entrega, alcance/exclusiones.
- Numeracion de pagina y n.º de cotizacion en cada pagina.
- Total en letras.
- Datos completos del cliente (telefono, direccion o RNC si es empresa).
- Pregunta abierta fiscal (no de UX): el emisor se declara en RST y a la vez cobra ITBIS; conviene que el contador confirme que la combinacion es correcta antes de cambiar textos.

## 4. Catalogo de mejoras

| # | Mejora | Prioridad | Esfuerzo | Tipo |
|---|--------|-----------|----------|------|
| M1 | Bloques indivisibles por seccion (tarjeta totales, observaciones con su titulo, footer) via atributo `data-pdf-bloque` + keep-with-next de titulos | Alta | S | Generador PDF |
| M2 | Mostrar descuento por linea (columna "Desc." o precio neto + precio tachado) para que Cant x Precio cuadre con Subtotal | Alta | M | UX/CSS (+ dato ya disponible) |
| M3 | Subir contraste de comentarios, UNIDAD e ITBIS a slate-600/700 (>= 4.5:1) | Alta | S | UX/CSS |
| M4 | Bloque de aceptacion y firma ("Aceptado por", cedula/RNC, firma, fecha) antes del footer | Alta | S | UX/CSS |
| M5 | Mascaras de RNC, cedula y telefono en documento | Media | S | UX/CSS (formateo de presentacion) |
| M6 | "Valida hasta dd/mm/aaaa (N dias)" en lugar de "Vence en" | Media | S | UX/CSS |
| M7 | Etiquetas de totales: "Descuento (58.48 %)", "ITBIS 18 %" o desglose por tasa | Media | S | UX/CSS |
| M8 | Numeracion "Pagina X de Y" + n.º de cotizacion en pie de cada pagina y margen superior en paginas siguientes | Media | M | Generador PDF |
| M9 | Condiciones de pago reales (anticipo, saldo, plazo de entrega) en el bloque; mover nota USD a "Informacion fiscal" o eliminar si el doc es RD$ | Media | S | Datos (Politicas internas) |
| M10 | Metodos de pago con etiquetas (Banco, Tipo, Cuenta, Titular) y cuenta a nombre de la SRL si existe | Media | S | Datos |
| M11 | Total en letras bajo TOTAL A PAGAR | Baja | M | UX/CSS + utilitario de conversion |
| M12 | Reducir tintes: tarjeta de detalles sin fondo lavanda, linea separadora gris; morado solo en total y titulo | Baja | S | UX/CSS |
| M13 | Compactar cabecera (logo mas bajo, menos padding) para ganar ~15 mm | Baja | S | UX/CSS |
| M14 | Correo/web del emisor en cabecera; telefono/direccion del cliente si existen | Baja | S | Datos + UX |
| M15 | Corregir erratas en contenido de items ("0-p20 GB") y aclarar opcionales cobrados del item dominio | Baja | S | Datos |
| M16 | PDF vectorial (texto seleccionable, enlaces, menor peso) generado en backend o con impresion nativa | Media | L | Generador PDF (decision del arquitecto) |

## 5. Orden de ejecucion recomendado (impacto/esfuerzo)
1. **M1** cortes de seccion: elimina el defecto mas visible (titulo huerfano y totales partidos).
2. **M2** descuento por linea: evita que el cliente lea una multiplicacion erronea (riesgo de confianza).
3. **M3** contraste de texto secundario: los comentarios son el contenido de valor y hoy se lavan al imprimir.
4. **M4** bloque de aceptacion y firma: convierte la cotizacion en documento aceptable formalmente.
5. **M5 + M6 + M7** (un solo lote S): mascaras, "Valida hasta" y etiquetas de totales.

Despues: M8 (paginacion), M9/M10 (contenido en Politicas internas, lo hace el dueño sin codigo), resto segun capacidad. M16 queda para el arquitecto como ADR.

## 6. Estados de UI
No aplica en sentido de pantalla; para el documento: si faltan datos opcionales (telefono del cliente, condiciones), el bloque correspondiente se omite sin dejar etiquetas vacias.

## 7. Design system aplicado
No existe `design-system/AgendySuite/MASTER.md`; se usan las reglas del CLAUDE.md (consola fiscal/contable, superficies planas, bordes discretos, morado solo como acento). No se ejecuto `search.py` en esta auditoria (evaluacion de un artefacto existente, sin decisiones de stack nuevas).

## 8. Checklist accesibilidad (documento impreso)
- Contraste >= 4.5:1: FALLA en comentarios de items, UNIDAD e ITBIS (gris claro). Montos, titulos y total: OK.
- Areas tactiles, foco y teclado: no aplica al PDF.
- Texto seleccionable/lector de pantalla: FALLA (PDF rasterizado).

## 9. Decisiones visuales para README
- El PDF de cotizacion corta solo entre secciones completas; titulos nunca quedan separados de su contenido.
- Cada linea con descuento muestra el descuento aplicado para que cantidad x precio cuadre con el subtotal.

## 10. Necesidades de datos para el arquitecto
- Descuento por linea (monto y/o %) disponible en la vista del documento.
- Tasa de ITBIS por linea para desglosar "ITBIS 18 %" / exento.
- Telefono, direccion y correo/web de emisor y cliente.
- Dias de vigencia (o calcular desde emision y vencimiento).

## 11. Preguntas abiertas
- Confirmar con el contador la coherencia RST + cobro de ITBIS antes de tocar textos fiscales.
- Item dominio: los "[Opcional]" estan incluidos en el precio o no.
- Existe cuenta bancaria a nombre de la SRL.

## 12. Trazabilidad
- Lectura: `CT260000020 - Carlos Alberto Marquez Rijo.pdf`, paginas 1-2 (2 de 2, ambas legibles).
- Codigo consultado solo para causa: `frontend/src/utils/pdfPaginado.ts` (`medirBloquesIndivisibles`, `calcularPaginas`).
- `search.py`: no ejecutado (fallback: reglas UI del CLAUDE.md del proyecto).
