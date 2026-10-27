---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Modelo Relacional

## Objetivo

Definir la estructura principal de persistencia transaccional.

---

# Territorio

## regiones

```sql
id uuid pk
nombre varchar(100)
codigo varchar(20)

created_at timestamp
updated_at timestamp
```

---

## provincias

```sql
id uuid pk
region_id uuid

nombre varchar(100)
codigo varchar(20)

created_at timestamp
updated_at timestamp
```

---

## municipios

```sql
id uuid pk

provincia_id uuid

nombre varchar(150)

codigo varchar(50)

tipo varchar(50)

created_at timestamp
updated_at timestamp
```

---

## distritos_municipales

```sql
id uuid pk

municipio_id uuid

nombre varchar(150)

created_at timestamp
updated_at timestamp
```

---

# Gobierno Local

## autoridades

```sql
id uuid pk

municipality_id uuid

nombre varchar(200)

cargo varchar(100)

periodo_inicio date

periodo_fin date

partido_id uuid
```

---

## partidos

```sql
id uuid pk

nombre varchar(150)

siglas varchar(30)
```

---

# Transparencia

## presupuestos

```sql
id uuid pk

municipality_id uuid

anio integer

monto_aprobado numeric

monto_modificado numeric
```

---

## contratos

```sql
id uuid pk

municipality_id uuid

numero varchar(100)

descripcion text

monto numeric

fecha date
```

---

# Obras

## obras

```sql
id uuid pk

municipality_id uuid

titulo varchar(255)

descripcion text

estado varchar(50)

presupuesto numeric

avance_fisico decimal(5,2)

avance_financiero decimal(5,2)
```

---

# ParticipaciÃ³n Ciudadana

## incidencias

```sql
id uuid pk

municipality_id uuid

tipo varchar(100)

descripcion text

estado varchar(50)

latitud decimal

longitud decimal
```
