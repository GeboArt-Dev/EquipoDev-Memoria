---
tipo: arquitectura
proyecto: "AgendyDB"
estado: no determinado
fecha: null
tags: [agendydb, arquitectura]
adaptado: 2026-10-26
---

# Modelo de Dominio

## Conceptos Clave

- **Proyecto**: Entidad que agrupa un par de conexiones origen/destino y su historial.
- **Conexión**: Credenciales y string de conexión.
- **Snapshot**: Estado guardado del esquema de la base de datos en un punto del tiempo.
- **DiffPlan**: Representación de las diferencias calculadas y los scripts SQL necesarios para aplicar los cambios del origen al destino.
- **DatabaseModel**: Representación intermedia en memoria del esquema, contiene `TableModel`, `ColumnModel`, `IndexModel`, etc.
