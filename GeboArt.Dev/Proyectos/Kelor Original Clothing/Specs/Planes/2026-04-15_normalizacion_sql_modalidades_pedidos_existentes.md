---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan Detallado - Normalizacion SQL de modalidades en pedidos existentes

## Contexto
- Alcance confirmado: normalizar datos historicos de modalidad para pedidos ya existentes en SQL, con foco en que vuelvan a reflejarse de forma consistente en:
  - `Backend > Pedidos > Pedido_Registro - Lista de Pedidos`
  - `/Pedidos/Pedido_Registros - Historial de Pedidos`
- Este trabajo es de datos (SQL) y se mantiene separado de cambios de naturaleza distinta.

## EXPLORE (sin cambios)
1. Se reviso backend/frontend y la normalizacion en codigo ya aplicada.
2. Se verifico que el flujo actual ya normaliza multiples alias en runtime, pero persisten riesgos con datos historicos fuera del conjunto esperado en `PEDIDOS_WEB.TIPO_PEDIDO`.
3. No se encontro script dedicado en `backend/Database` para normalizar modalidades historicas de pedidos existentes.

## PLAN
1. Crear script SQL idempotente en `backend/Database` con dos modos:
- `preview` para ver impacto.
- `apply` para aplicar cambios.
2. Normalizar solo lo esencial:
- Tabla objetivo: `dbo.PEDIDOS_WEB`
- Columna objetivo: `TIPO_PEDIDO`
- Mapeo historico a codigos persistidos compatibles:
  - `LOCAL`
  - `RECOGIDA`
  - `ENVIOS`
  - `DELIVERY`
3. Incluir reportes dentro del script:
- distribucion actual de modalidades,
- filas que cambiarian/cambiaron,
- valores no reconocidos para saneamiento manual posterior.
4. Evitar tocar estados, montos, stock o cualquier otro proceso no requerido en esta tarea.

## Criterios de exito
1. El script corre en `preview` sin modificar datos y expone claramente el impacto.
2. El script en `apply` normaliza solo filas necesarias y es seguro re-ejecutarlo.
3. Se mantiene el enfoque minimalista: menos piezas, menor riesgo, cero cambios fuera del problema actual.

