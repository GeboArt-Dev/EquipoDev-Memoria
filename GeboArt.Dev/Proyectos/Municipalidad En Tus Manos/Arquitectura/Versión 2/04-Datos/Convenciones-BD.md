---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Convenciones Base de Datos

## Naming Convention

Tablas:

```text
snake_case
```

Ejemplo:

```text
municipios
distritos_municipales
obras_publicas
```

---

## Columnas

```text
snake_case
```

Ejemplo:

```text
created_at
updated_at
deleted_at
```

---

## Claves Primarias

Siempre:

```sql
UUID
```

Nunca:

```sql
SERIAL
```

---

## AuditorÃ­a

Todas las tablas deberÃ¡n tener:

```sql
created_at
updated_at
created_by
updated_by
```

---

## Soft Delete

```sql
deleted_at
```

---

## Multi Tenant

Todas las tablas de negocio:

```sql
municipality_id
```
