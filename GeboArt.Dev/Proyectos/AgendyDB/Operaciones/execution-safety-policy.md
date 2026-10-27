---
tipo: operaciones
proyecto: "AgendyDB"
estado: no determinado
fecha: null
tags: [agendydb, operaciones]
adaptado: 2026-10-26
---

# Política de Seguridad de Ejecución

Esta política dicta qué cambios puede aplicar la herramienta y de qué forma.

1. **Safe (Automático/Directo)**
   - Creación de nuevas tablas, vistas, funciones, procedimientos.
   - Adición de nuevas columnas que aceptan nulos (`NULL`) o con valores por defecto.
   - Creación de nuevos índices.

2. **Assisted (Asistido por Wizard)**
   - Cambio de tipos de datos en columnas con información.
   - Cambio de nulabilidad (hacer una columna `NOT NULL`).
   - Reconstrucción (Rebuild) de tablas (copia de datos temporal).

3. **Blocked (Bloqueado / No Permitido)**
   - Eliminación directa de tablas o columnas con datos.
   - `TRUNCATE TABLE`.
