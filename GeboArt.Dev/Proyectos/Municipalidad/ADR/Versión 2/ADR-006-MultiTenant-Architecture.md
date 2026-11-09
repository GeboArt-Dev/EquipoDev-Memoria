---
id: ADR-006
title: Multi Tenant Architecture
status: accepted
date: 2026-10-23
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, adr]
adaptado: 2026-10-26
---

# ADR-006

# Arquitectura Multi-Tenant

## Estado

Aceptado

---

# Contexto

La plataforma administrarÃ¡:

- 158 municipios
- 235 distritos municipales

Total:

393 gobiernos locales.

---

# Alternativas

## OpciÃ³n A

Base de datos independiente por municipio.

Problemas:

- AdministraciÃ³n compleja
- Respaldos mÃºltiples
- Costos elevados

---

## OpciÃ³n B

Base de datos Ãºnica con segmentaciÃ³n lÃ³gica.

Beneficios:

- Menor complejidad
- Menor costo
- Consultas nacionales simples

---

# DecisiÃ³n

Se adopta:

## Single Database Multi-Tenant

Usando:

```text
municipality_id
```

como clave de segmentaciÃ³n.

---

# Ejemplo

Municipios

```sql
id
municipality_id
nombre
```

Obras

```sql
id
municipality_id
titulo
```

Incidencias

```sql
id
municipality_id
descripcion
```

---

# Beneficios

- Simplicidad operativa.
- Consultas nacionales.
- Menor costo.
- Escalabilidad suficiente.

---

# Resultado

ADR aprobado.
