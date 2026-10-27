---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# 🚀 Plan de Modernización Data Access + Database CI/CD

## Proyecto: Kelor

## Versión: 1.0

## Estado: Propuesta de Implementación

---

# 🎯 Objetivo

Modernizar gradualmente la capa de acceso a datos de Kelor y automatizar los despliegues de base de datos sin impactar la operación actual.

Objetivos principales:

1. Automatizar despliegues SQL mediante GitHub Actions.
2. Eliminar ejecuciones manuales en SQL Server.
3. Mantener SQL como fuente única de verdad.
4. Incorporar control de versiones de scripts.
5. Mejorar el acceso a datos migrando progresivamente hacia Dapper.
6. Reducir código ADO.NET repetitivo.
7. Garantizar trazabilidad completa de cambios.

---

# 🏗 Arquitectura Objetivo

```text

Frontend

    │

    ▼

API .NET Framework 4.7.2

    │

    ▼

Repositories (Dapper)

    │

    ▼

Stored Procedures

    │

    ▼

SQL Server

```

Despliegue de Base de Datos:

```text

GitHub Actions

    │

    ▼

Migration Runner

    │

    ▼

dbo.SCRIPTS_EJECUTADOS

    │

    ▼

SQL Server

```

---

# FASE 1 - Gobierno de Scripts SQL

## Objetivo

Establecer una estructura formal para cambios de base de datos.

---

## Crear estructura estándar

```text

DataBaseMs

│

├── migrations

│

├── procedures

│

├── views

│

├── functions

│

├── rollback

│

└── tools

```

---

## Convención de nombres

Formato obligatorio:

```text

YYYY-MM-DD_Descripcion.sql

```

Ejemplos:

```text

2026-01-15_AddProductOffers.sql

2026-01-20_AddCustomerPriceLevels.sql

2026-01-21_FixOrderTotals.sql

```

---

## Regla

Prohibido modificar scripts ya ejecutados.

❌ Incorrecto

```text

Editar:

2026-01-15_AddProductOffers.sql

```

✅ Correcto

```text

Crear:

2026-01-21_FixProductOffers.sql

```

---

# FASE 2 - Historial de Ejecución

## Crear tabla de control

```sql

CREATE TABLE dbo.SCRIPTS_EJECUTADOS

(

    Id INT IDENTITY PRIMARY KEY,

    ScriptName VARCHAR(500) NOT NULL,

    ChecksumSHA256 VARCHAR(64) NOT NULL,

    CommitHash VARCHAR(100) NOT NULL,

    Environment VARCHAR(50) NOT NULL,

    ExecutedBy VARCHAR(100) NOT NULL,

    ExecutedAt DATETIME NOT NULL DEFAULT GETDATE()

)

```

---

## Objetivos

Permitir:
- Auditoría
- Trazabilidad
- Prevención de ejecuciones duplicadas
- Detección de modificaciones posteriores

---

# FASE 3 - Migration Runner

## Objetivo

Crear ejecutor centralizado.

Proyecto:

```text
DataBaseMs

└── tools

    └── MigrationRunner
```

Tecnología:

```text

.NET Framework 4.7.2

```

---

## Flujo

Para cada archivo:

```text

migrations/*.*ql

```

Validar:

###*1

Verificar existencia en:

*``sql

dbo.SCRIPTS_EJEC*TADOS

```

---

### 2

*i no existe

Ej*cutar.

---

### 3

Si*existe

O*itir.

---

### 4

Registrar ejecu*ión*

---

### 5

Guardar:

- Script*- SHA256

- Commit

* Usuario

- Fecha

*--

### 6

Det*ner cadena si ocurre*cualquier error.

---

# F*SE 4 - GitHub Actions

## Objet*vo

Automatizar despliegues SQL.

*--

## Pipeline DEV

Disparadores:*

```*aml

push*

 *branches:

    - develop

```

Fl*jo:

```text

Build*    *↓

Tests

     ↓

Migration*Runner

     ↓

Deploy API DEV*```

---

## Pipeline Produ*ción

Disparadores:

```yaml

push*

  branches:

    - main

```

*lujo:

```text

Backup

     ↓*Aprobación Manual

    *↓

Migration Runner

     ↓

Deploy P*odu*ción

```

---

## Secrets

*itHub Secrets:

```text

SQL*SERVER

*QL_DATABASE

SQL_USER

SQL*PASSWORD

```

---

# FASE 5*- Scripts Protegidos

## Objet*vo

Evitar accidentes.

---

###*Scripts manuales

So*orte:

```sql

--*@manual

```

Ej*mplo:

```sql

-- @manual

*XEC dbo.SP_RECALC*LAR_INVENTARIO_TOTAL*```

---

## Comportamiento

Pipel*ne*

```text

Detecta @manual

    *↓

Solicita aprobación

     ↓*Continúa

```

---

* FASE 6 - Back*ps Automáticos

## Antes de ejecut*r migraciones*

Realizar:

```text

*ackup Base*de Datos

```

Ob*igatorio para:

```text

QA*Producción

```

---

## Si migr*ción falla

Procedimiento:

```tex*

*etener pipeline

``*

y

```text

Restaur*r backup

```

---

# FASE * - Introducción de Dapper

*# Objetivo

Eliminar código ADO.NE* repet*tivo.

---

## Situ*ción actual

Patrón típico:

```*sharp

SqlConnection

SqlCommand

Sql*ataReader

DataSet

DataTable

``*

---

## Situación objetivo*

```csharp

var productos =

*   connection.Query<Producto>(

   *    "SP_PRODUCT*S_LISTAR",

        commandType: Co*mandType*StoredProcedure);

```

---

# Estr*tegia de Migración

## No re*scribir todo

Migración gradual.

*--

##*Paso 1

Instalar paquete*

```powershell

Install-Package*Dapper

```

---

## Paso 2*

Crear proyecto:

```text

Infrastr*cture*```

---

## Paso *

Crear carpeta:

```text

Reposito*ies*```

---

## Paso 4

Migr*r primero:

- Cat*logos

- Consultas simples

- List*dos

---

## Paso 5

Migrar*después:

- Carrito

- Ped*dos

- Facturación

* Inventario

---

# F*SE 8 - Estandarización de*Repositorios

## Conv*nción

```text

I*roductRepository

IC*stomerRepository

IOrderRepository*```

*--

## Implementación

```text

Pro*uctRepository*

CustomerRepository

OrderReposito*y*```

---

## Regla

Todos los*accesos a datos deben pasar por re*os*torios.

Prohibido:

```c*harp

SqlConnection

```

directamen*e desde:

```text

Controllers

Serv*ces

UI

```

---

# FASE 9 - Quality Gates

## Antes de Deploy

Validar:

### Base de datos

- Scripts pendientes

- Scripts manuales

- Checksum

### Código

- Build correcto

- Tests correctos

### Seguridad

- Secrets presentes

- Conexión válida

---

# Resultado Esperado

✅ Despliegues SQL automáticos

✅ Sin ejecuciones manuales

✅ Auditoría completa

✅ Historial de cambios

✅ Backups automáticos

✅ Menos código ADO.NET

✅ Repositorios más simples

✅ Menor riesgo de errores humanos

✅ Preparado para futuras migraciones a .NET moderno

---

# Regla de Oro

Todo cambio de base de datos debe viajar mediante:

```text

DataBaseMs/migrations

```

y ningún cambio llegará a Producción si:

- No tiene script versionado

- No pasa por Migration Runner

- No queda registrado en dbo.SCRIPTS_EJECUTADOS

```