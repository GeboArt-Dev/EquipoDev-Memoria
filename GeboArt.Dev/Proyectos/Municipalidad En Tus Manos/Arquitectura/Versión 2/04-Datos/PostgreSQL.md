---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# PostgreSQL

## Rol

Base de datos transaccional principal.

---

## JustificaciÃ³n

- Open Source
- Robusta
- Escalable
- Compatible con PostGIS

---

## Entidades Principales

### Territorio

- regiones
- provincias
- municipios
- distritos

### Gobierno

- autoridades
- elecciones

### Transparencia

- presupuestos
- gastos
- contratos

### ParticipaciÃ³n

- incidencias
- consultas

---

## Convenciones

Todas las tablas tendrÃ¡n:

```sql
id uuid

created_at

updated_at

deleted_at
```
