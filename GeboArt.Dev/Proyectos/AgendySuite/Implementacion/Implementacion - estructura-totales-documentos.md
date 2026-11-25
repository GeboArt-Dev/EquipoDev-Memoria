---
tags: [AgendySuite, implementacion]
fecha: 2026-11-25
---
# Implementacion - Estructura de totales
Proyecto: [[AgendySuite]]

DocumentTotals compartido integrado en siete rutas: nueva, editar y vista de cotizacion/factura, y cotizacion publica. Orden y signos solicitados, porcentaje efectivo, subtotal bruto reconstruido, neto explicito y total morado; numeros tabulares y ancho hasta 26rem. Documentos blancos conservan colores oscuros aun con tema dark. Ramas modificatorias preservadas.

getItbisLabel usa tasas reales, acepta unica/mixta/exenta y omite porcentaje desconocido. Sin cambios de calculos fiscales, API ni backend. README ampliado preservando trabajo previo.

Verificacion Dev: 30/30 tests de documentos, descuentos y notas pasan ejecutados desde raiz. Test nuevo renderiza React y verifica texto exacto del caso 99000/60000/39000/7020/46020, total persistido, cero y tasas. tsc --noEmit paso antes del ajuste final de contraste documental; QA debe ejecutar lint/build final. No validacion visual ni PDF en ejecucion realizada por Dev.
