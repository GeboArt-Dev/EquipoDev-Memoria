---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Convenciones REST

## Base URL

```text
/api/v1
```

---

## Recursos

### Municipios

```http
GET /municipios
GET /municipios/{id}
```

### Autoridades

```http
GET /autoridades
```

### Obras

```http
GET /obras
POST /obras
```

---

## Respuestas

```json
{
  "success": true,
  "data": {}
}
```
