---
tags: [kelor, decision]
tipo: decision
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Decisión: checks locales antes de cada push

- **Fecha**: 2026-10-26 (pedido del dueño)
- **Relacionado**: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - deploy y checks de PR frontend]], [[GeboArt.Dev/Decisiones/Decisión - sin esperas largas ni sondeos]]

Antes de cualquier push o PR, se ejecuta **en local** lo mismo que ejecutan los pipelines, y no solo los tests.

| Repo | Comandos y gates |
|---|---|
| `frontend` | `npm run lint` (completo, incluye tests), `npm run typecheck`, `npm run test:ci` y `npm run build`. El deploy usa `npm run lint:prod`; los PR, `.github/workflows/pr-checks.yml`. |
| `backend` | `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`. Además, revisar los patrones que CodeQL marca: log forging (sanear la entrada antes del `Trace`), cookies sin `Secure` y `cs/user-controlled-bypass`. |
| `DataBaseMs` | Gate `validate-sql`: nombres `YYYY-MM-DD_descripcion.sql` en `migrations/`, migraciones históricas inmutables y fechas solo hacia delante. Los rollbacks van en `rollbacks/` y se ejecutan con `sqlcmd -I` si hay índices filtrados. |

**Rama de trabajo:** solo `development` (decisión del dueño, 2026-10-26). No se toca `master` ni sus reglas.

**Despliegue:** hacer merge en `development` del backend o del frontend despliega automáticamente. El backend desplegado usa la BD `db_aa1fe7_kelordevelopment`, así que las migraciones se aplican **antes** del merge del backend, y el frontend se fusiona **después** del backend del que depende. `master` lleva parada desde mayo de 2026.

**Por qué:** el 2026-10-26 el deploy del PR frontend #227 falló por errores de eslint en tests. El dueño pidió: "Las comprobaciones se deben ejecutar primero en local, no dejar que estallen en el momento del deploy".

**Cómo aplicarla:** incluir estos comandos en el cierre de cada fix o feature y en las instrucciones a QA.

Proyecto: [[KOC]]
