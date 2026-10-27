---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# EXPLORE

Incidencia reportada en `/Vendedor/Vendedor` al editar y guardar (`btn-editar` -> `btnGuardar_Modificar`):

- Error SQL: `Invalid column name ''USUARIO''` y `Invalid column name ''ESTADO''`.

Hallazgos confirmados en ambiente SQL:

- Tabla `VENDEDOR` columnas reales:
  - `CODIGO_ID, VENDEDOR, COMISION, LOCAL, RECOGIDA, ENVIOS, DELIVERY, DELIVERY_PAGADA, FECHA, ACTIVO, CODIGO`
- SP `VENDEDOR_INSERTAR_WEB` y `VENDEDOR_MODIFICAR_WEB` actuales intentan insertar/actualizar:
  - `USUARIO`
  - `ESTADO`
- Esas columnas no existen en la tabla real, causando el fallo.

# PLAN

1. Corregir capa de datos (`CD_Vendedor.cs`) para no enviar parámetros legacy (`ESTADO`, `USUARIO`) y mantener solo campos reales.
2. Corregir mapeo de lectura en `VENDEDOR_CONSULTA_WEB` para `DELIVERY_PAGADA` con su columna real.
3. Agregar script SQL en `backend/Database` que reemplace `VENDEDOR_INSERTAR_WEB` y `VENDEDOR_MODIFICAR_WEB` con definición fiel a columnas reales de `VENDEDOR`.
4. Validar compilación de proyectos afectados.
5. Commit y PR del fix.

# IMPLEMENT

Pendiente.

# COMMIT + PR

Pendiente.
