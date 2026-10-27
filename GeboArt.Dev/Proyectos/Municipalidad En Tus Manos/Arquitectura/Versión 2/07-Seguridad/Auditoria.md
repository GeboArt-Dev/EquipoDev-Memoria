---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# AuditorÃ­a

## Objetivo

Mantener trazabilidad completa.

---

# Registrar

- Login
- Logout
- CreaciÃ³n
- ActualizaciÃ³n
- EliminaciÃ³n
- Exportaciones

---

# Tabla

audit_logs

```sql
id uuid

usuario_id uuid

accion varchar(100)

modulo varchar(100)

descripcion text

fecha timestamp
```

---

# RetenciÃ³n

MÃ­nimo:

```text
5 aÃ±os
```
