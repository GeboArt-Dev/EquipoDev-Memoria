---
tipo: diagnostico-datos
proyecto: Municipalidad
fecha: 2026-11-04
estado: propuesta
rol: data-analyst
---

# Datos para Apoyo a gobiernos locales

## Conclusión

Los tres adjuntos describen un programa común, no tres fondos acumulables. El oficio DF-0092-2026 del 20 de agosto de 2026 explica que los RD$2,000 millones recibidos en enero de 2023 se distribuyeron en RD$1,500 millones para asfaltado y mejoramiento vial y RD$500 millones para proyectos municipales y titulación. Los dos Excel detallan estas dos líneas. El documento Word resume la línea de 500 millones y remite a ambos anexos: sus importes no se suman otra vez.

La propuesta debe gestionar apoyos/intervenciones de varios tipos. No puede convertir todos los registros en obras: aparecen titulación, personal de titulación, equipamiento y premios SISMAP junto con infraestructura. La unidad financiera y la unidad territorial varían entre archivos. Ninguna fuente entrega avance físico medido, coordenadas de obra, actas de recepción o una clave territorial de METM.

## Método y límites

Lectura íntegra de celdas con valor o fórmula, fusiones y tablas/texto OOXML de los tres adjuntos. Análisis mediante Python empaquetado del runtime y biblioteca estándar, sin modificar originales, sin ejecutar macros, sin refrescar conexiones externas y sin publicar datos. Las sumas se recalcularon independientemente con Decimal a centavos desde los registros de detalle, excluyendo subtotales. Se inspeccionaron fórmulas y valores guardados. No se ejecutó Excel para recalcular vínculos a libros ausentes. No se realizó auditoría visual de impresión, certificación financiera ni contraste con bancos, DGCP o gobiernos locales. Fechas Excel interpretadas con época 1899-12-30 (sistema 1900, verificado en workbook.xml).

## Inventario y trazabilidad

- [Ejecucion 500 millones 20 de agosto 26.xlsx](C:/Users/geboa/Downloads/Ejecucion%20500%20millones%2020%20de%20agosto%2026.xlsx) — 28,549 bytes; SHA-256 `2d6cd22848240487d5b73f2d3760b98fb878c9d65cf115c340ed8ffa72895909`.
- [Informe de Ejecución 2 mil millones.docx](C:/Users/geboa/Downloads/Informe%20de%20Ejecución%202%20mil%20millones.docx) — 22,967 bytes; SHA-256 `aa2a1fa719eee1ff7b1d4ba905fc7d80225f7442b2193b6faa5d4c9e1aab318d`.
- [Informe de Pagos Obras Viales, Suministro y Colocación de Hormigón Asfaltico Caliente 20 AGOSTO.xlsx](C:/Users/geboa/Downloads/Informe%20de%20Pagos%20Obras%20Viales,%20Suministro%20y%20Colocación%20de%20Hormigón%20Asfaltico%20Caliente%2020%20AGOSTO.xlsx) — 32,133 bytes; SHA-256 `8e8c91e45513983d78bc64967355c31fa41fb38f758b0abeba75fa14e4b8b6f2`.

## Línea de 500 millones

Hoja única visible `2 MIL MILLONES modificada SOLE`. La denominación de pestaña no determina su universo: A2 declara RD$500 millones. Encabezado A4: **18 de agosto de 2026**; nombre de archivo: 20 de agosto. Conservar ambos datos y solicitar validación del corte antes de etiquetarlo como el 20. Datos A5:F91; control externo D94.

Columnas: A fecha del pago; B beneficiario; C tipo de gasto; D monto presupuestado RD$; E monto ejecutado RD$; F pendiente de ejecutar. El Word llama comprometido al total que Excel llama presupuestado: mantener término original y hacer explícita la correspondencia.

Hay 67 bloques con beneficiario y presupuesto y 83 filas fechadas de detalle, incluidas dos con ejecución cero. **No equivalen a 67 gobiernos ni 83 pagos efectivamente realizados.** Los bloques de obras distribuyen el ejecutado entre varias filas y utilizan celdas fusionadas para beneficiario, concepto, presupuesto y saldo. Presupuesto se cuenta una vez por bloque; pagos se agregan por filas del bloque. Una importación plana no debe repetir presupuesto al rellenar celdas fusionadas. Fechas registradas: 19-abr-2023 a 05-ago-2026; no son necesariamente fechas de cada desembolso cuando la celda contiene un monto acumulado de titulación.

| Categoría analítica | Filas | Bloques | Presupuestado RD$ | Ejecutado RD$ | Pendiente RD$ |
|---|---|---:|---:|---:|---:|
| Personal de titulación | 6–6 | 1 | 970,000.00 | 970,000.00 | 0.00 |
| Titulación municipal | 7–15 | 9 | 157,467,665.10 | 138,917,665.10 | 18,550,000.00 |
| Obras (bloque inicial) | 16–45 | 14 | 196,473,588.00 | 196,473,588.00 | 0.00 |
| Camiones y equipos asociados | 47–56 | 10 | 51,367,000.00 | 51,367,000.00 | 0.00 |
| Contenedores | 57–57 | 1 | 16,284,000.00 | 16,284,000.00 | 0.00 |
| Incentivos SISMAP | 59–88 | 30 | 86,312,300.00 | 86,312,300.00 | 0.00 |
| Obras (bloque final) | 89–90 | 2 | 8,149,533.32 | 8,149,533.32 | 0.00 |
| **Total independiente** | **6–90** | **67** | **517,024,086.42** | **498,474,086.42** | **18,550,000.00** |

Los totales concilian con D91:F91 y la primera tabla del Word al centavo. Recibidos 500,000,000.00 + contrapartida institucional 17,024,086.42 = comprometido 517,024,086.42. Ejecutado 498,474,086.42 + pendiente 18,550,000.00 = comprometido. Ejecución financiera sobre comprometido: **96.4122%**, compatible con 96.4% del oficio; no es avance físico.

### Pendientes de titulación conciliados con el Word

| Beneficiario | Celda pendiente | RD$ |
|---|---|---:|
| Azua | F9 | 2,400,000.00 |
| Bayaguana | F11 | 1,800,000.00 |
| Esperanza | F13 | 840,000.00 |
| Mao, Valverde | F14 | 4,650,000.00 |
| San Juan de la Maguana | F15 | 8,860,000.00 |
| Total | F91 | 18,550,000.00 |

El oficio afirma titulación completada en Padre Las Casas, San Pedro de Macorís, El Seibo y Monte Plata; la hoja demuestra saldo financiero cero para esos bloques. Registrar la afirmación narrativa con su fuente, sin convertirla en verificación independiente de finalización física.

### Problemas de calidad de esta hoja

- A58 dice **31 gobiernos locales** en SISMAP, pero filas 59–88 contienen **30 registros**; sus montos sí suman exactamente los RD$86,312,300.00 del encabezado. No inventar el beneficiario faltante ni corregir automáticamente el rótulo.
- D94 compara contra un libro externo no entregado y guarda diferencia **−RD$0.08**. No participa en D91; requiere confirmar si el documento original o esta versión es el control definitivo.
- F91 suma F6:F89, excluye F90. Actualmente F90 es cero y no cambia el total; el rango es frágil si cambia ese registro.
- Variantes y erratas en beneficiarios: `Santo Dingo Norte`, `Juanta`, `Distritro`, acentos y espacios. `El Limón (Villa González)` y `El Limón (Samaná)` son referencias distintas: nunca fusionarlas por nombre corto.
- `CONTENEDORES` y `PAGO A PERSONAL DE TITULACION` no identifican un gobierno local concreto. No asignarles municipio por proximidad ni repartir su monto automáticamente.
- B56 contiene un apoyo mixto de camión y tres motocarretas sin precio unitario separado; conservar el paquete de RD$3,450,000.00 hasta obtener desglose.
- Los presupuestos repetidos de un mismo gobierno corresponden a apoyos diferentes, no a duplicados automáticos: Santiago Oeste tiene cinco proyectos; El Limón/Villa González tiene caminos y aceras; varios municipios reciben además titulación, SISMAP o equipos.
- La ordenación de fechas no siempre es cronológica dentro del bloque. No deducir avance ni secuencia de ejecución por el orden visual de filas.

## Línea de asfaltado y mejoramiento vial

Hoja única visible `Hoja1 (2)`, cabecera B2 **20 de agosto de 2026**, valores RD$. A5:J49 contiene 12 lotes contractuales y 32 filas de pago/cubicación. Los 32 números de orden registrados son distintos en este archivo. No constituyen una garantía de unicidad global.

Columnas: A lote; B empresa contratista bajo encabezado “Obras contrato”; C valor contrato; D proceso DGCP; E provincias impactadas; F fecha orden de pago; G número; H concepto/cubicación; I monto bruto del cheque; J diferencia contrato por ejecutar. Todo corresponde al proceso escrito `LMD-CCP-LNP-2023-0002`. No incluye número contractual independiente, RNC, municipio/distrito, tramo vial, medición o coordenadas.

Las fechas de las 32 órdenes van del **02-jul-2024 al 24-jun-2025**, aunque el informe tiene corte agosto de 2026. Esto no demuestra ausencia de pagos posteriores fuera del reporte. No presentar estos registros como desembolsos de 2026.

| Lote | Fila cabecera | Contrato RD$ | Pagos detalle RD$ | Diferencia RD$ |
|---:|---:|---:|---:|---:|
| 1 | 6 | 150,000,000.00 | 149,998,657.10 | 1,342.90 |
| 2 | 10 | 100,000,000.00 | 99,999,959.99 | 40.01 |
| 3 | 13 | 100,000,000.00 | 99,999,713.02 | 286.98 |
| 4 | 16 | 100,000,000.00 | 99,999,881.74 | 118.26 |
| 5 | 19 | 150,000,000.00 | 149,984,288.43 | 15,711.57 |
| 6 | 25 | 150,000,000.00 | 149,999,184.03 | 815.97 |
| 7 | 29 | 150,000,000.00 | 149,999,997.56 | 2.44 |
| 8 | 33 | 125,000,000.00 | 124,925,705.98 | 74,294.02 |
| 9 | 36 | 125,000,000.00 | 124,999,271.54 | 728.46 |
| 10 | 40 | 100,000,000.00 | 99,999,045.20 | 954.80 |
| 11 | 43 | 150,000,000.00 | 149,999,967.88 | 32.12 |
| 12 | 46 | 100,000,000.00 | 99,648,796.96 | 351,203.04 |
| **Total** | | **1,500,000,000.00** | **1,499,554,469.43** | **445,530.57** |

Los 12 lotes concilian contrato = pagos + diferencia al centavo. La suma independiente de 32 pagos coincide con I52 y la suma de diferencias con J50. Se excluyeron las 12 filas “TOTAL PAGADO” de la suma de detalle. Pagado/contratado = **99.9703%**; no etiquetarlo 100% ni “obras terminadas”. “Monto bruto del cheque” no acredita desembolso neto bancario, retenciones o liquidación contractual final.

### Problemas de calidad de esta hoja

- 37 fórmulas referencian un libro externo `[1]ASFALTO 1500000000`: contratistas, provincias, contratos y un encabezado. Se utilizaron los valores guardados, sin afirmar actualización del vínculo. La fuente externa no fue entregada.
- Cobertura territorial agregada por conjuntos de provincias; varios lotes comparten el mismo conjunto (ejemplo lotes 5, 6 y 7 Santiago–Puerto Plata). No repartir monto por provincia ni atribuirlo a todos sus municipios sin relación contractual de obras.
- Cubicaciones ordinales y fechas/números de orden permiten trazabilidad financiera; faltan volúmenes contratados/ejecutados, unidad (m², m³, toneladas, km), informes de supervisión y recepción.
- Las diferencias pequeñas permanecen como saldos financieros: no clasificarlas como ahorro, deuda exigible, defecto o pendiente físico sin documentación.

## Modelo de información propuesto

1. **Programa y línea de financiamiento**: Apoyo a Gobiernos Locales; asfaltado/mejoramiento vial y proyectos municipales/titulación, con financiación original y contrapartida separadas.
2. **Intervención/apoyo**: tipo, descripción original, clasificación validada, presupuesto/compromiso, gobierno beneficiario cuando identificable. No exigir que todo apoyo sea una obra ni asignar un gobierno inexistente.
3. **Contrato/lote**: opcional según la línea; clave interna estable, proceso DGCP+lote para trazabilidad de asfalto, contratista y valor. Una relación de provincias de cobertura no reemplaza las obras individuales.
4. **Movimiento financiero**: importe y semántica de origen, fecha y tipo de fecha, número/concepto cuando existe, vínculo al apoyo/contrato y documento fuente. Para acumulados de titulación no inventar pagos históricos individuales.
5. **Evidencia física**: entidad futura independiente (medición, unidad, fecha, supervisor, documento). Valor inicial no disponible, nunca cero automático ni porcentaje derivado de pagos.
6. **Procedencia**: documento y hash, hoja/fila/celda, fecha de corte declarada, fecha importación, versión, texto original, regla de normalización y estado de validación.
7. **Conciliación territorial**: tabla de correspondencia aprobada con ID estable del gobierno en METM. Conservar nombre fuente. Buscar candidatos por nombre/provincia/tipo y confirmar homónimos; no asignar `codigo_municipal` por inferencia.

Separar estado financiero (sin ejecución, parcial, saldo cero) del estado físico/documental (no informado, en ejecución, terminado, recibido, solo si existe respaldo). Las clasificaciones financieras calculadas deben explicitar que describen el archivo y su corte, no una certificación de pago bancario.

## Ejemplos para diseñar la interfaz

- **Titulación — Azua**: RD$32,608,000.00 presupuestados, RD$30,208,000.00 ejecutados y RD$2,400,000.00 pendientes; procedencia D9:F9. Avance físico no cuantificado.
- **Área verde Los Mangos — Santiago Oeste**: presupuesto único RD$1,264,881.08 y dos importes RD$632,440.54 en E16 y E17. Mostrar dos registros financieros dentro de un apoyo, evitando duplicar presupuesto.
- **Lote 5 de asfalto**: RD$150,000,000.00 contratados, cinco cubicaciones por RD$149,984,288.43 y diferencia RD$15,711.57. Cobertura Santiago–Puerto Plata; municipios/obras individuales pendientes de identificar.
- **Contenedores**: RD$16,284,000.00 ejecutados, sin gobierno desglosado. Mostrar cobertura pendiente de documentar; no colocar un marcador territorial ficticio.

## Condiciones para incorporación

- Confirmar corte 18/20 de agosto y fuente de control para −RD$0.08.
- Resolver rótulo 31 frente a 30 registros SISMAP.
- Conseguir libro de origen de vínculos o ratificación de los valores guardados.
- Obtener correspondencia territorial de beneficiarios y obras por lote antes de mapear asfalto a municipios.
- Definir si se publican contratistas, órdenes y documentos íntegros o solo extractos institucionales. Los adjuntos revisados muestran nombres de funcionarios/empresas y números de orden; no requieren publicar metadatos internos ni rutas personales de archivos.
- Añadir respaldo físico y recepciones si la experiencia promete estado o avance de obras.
- Conservar fuentes como versiones inmutables; evitar volver a sumar acumulados de un corte nuevo como si fueran movimientos nuevos. Usar comparación/reemplazo de instantáneas con trazabilidad.

No se propone un total general de “obras ejecutadas” sumando los universos: las métricas de origen son ejecución presupuestaria y monto bruto de cheques con cortes no idénticos. El Word es respaldo narrativo, no una tercera fuente aditiva.
