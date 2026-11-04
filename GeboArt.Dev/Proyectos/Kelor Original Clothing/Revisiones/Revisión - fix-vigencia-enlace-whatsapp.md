---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# Revisión: fix de la vigencia del enlace de WhatsApp por configuración

Fecha: 2026-11-03. **Veredicto ronda 1: CAMBIOS REQUERIDOS**. No hay bloqueantes de seguridad. Hay 2 mayores, uno funcional y otro de contrato con el ADR; los dos son pequeños y no cambian la lógica. Nota guardada por el orquestador, porque el code-reviewer trabaja en solo lectura.

Enlaces:
- Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - vigencia-enlace-whatsapp|Fix - vigencia-enlace-whatsapp]]
- QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-vigencia-enlace-whatsapp|QA - fix-vigencia-enlace-whatsapp]] (APROBADO)
- ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]]
- Proyecto: [[KOC]]

Código revisado: worktree `worktrees/backend-pedidos`, rama `feature/pedidos-acceso-por-cuenta` (PR #236), sobre 1576eb4, sin commit.

## Evidencia
| Comprobación | Resultado |
|---|---|
| `git diff` (+65/-22 en 6 archivos) y test nuevo | leído completo |
| `dotnet test --filter WhatsappVigenciaConfiguradaTests\|WhatsappEnlaceAccesoTests\|ConfiguracionAccesoAdr017Tests` | 42/42 |
| Suite completa y escáner | cifras de QA (773/0/11; 0 hallazgos) |

## 1. Corrección y seguridad
- **Lectura del valor:** `LeerVigenciaEnlaceDias` (`CarritoController.cs:377-397`) lee primero la BD, después `appSettings` y, si no encuentra nada, deja el valor vacío. Luego aplica `ResolverVigenciaDias` (`SharedCartStatusPolicy.cs:38-62`): vacío o no numérico da 2, y lo que quede fuera de 1-30 se ajusta. Interpreta igual que `ClienteController.ReadCartLifetimeDays`.
- **Si la BD no responde:** se usan 2 días con aviso, que es el valor más restrictivo sin llegar a denegar. Aceptable.
- **`EnlaceVigente`:** vuelve a ajustar a 1-30. Una fecha vacía falla cerrado y un contacto inactivo no es vigente.
- **Log:** el aviso no lleva el valor ni datos personales. La carrera de `_ultimaIncidenciaVigencia` es benigna.
- **Tests:** ningún ajuste debilita las aserciones; todos son más estrictos.

## 2. Duplicación (B-2)
Hay 5 intérpretes de `CART_LIFETIME_DAYS`:
- `ClienteController:3733`
- `PublicController:1666`
- `EcommerceController:3061` (admin)
- `cart-store.ts` (Next)
- `SharedCartStatusPolicy`

Recomendación: un normalizador único en `CapaNegocio` y un lector compartido con caché de 30-60 s, en un fix aparte.

## 3. Fecha de referencia
- **Contar desde `FECHA_REGISTRO` es correcto por seguridad.** Si se contara desde el último uso, un enlace usado de vez en cuando no caducaría nunca.
- **Ligar la cifra a la del carrito es decisión de negocio.** El dueño la confirmó el 2026-11-03 (2 días).
- **El defecto está en el texto que ve el cliente (R-1).**

## Hallazgos
| ID | Severidad | Archivo:línea | Hallazgo | Solución |
|---|---|---|---|---|
| R-1 | Mayor (regresión funcional del fix) | `CapaPresentacionTienda/Controllers/ClienteController.cs:4099` | El correo promete que el enlace sirve para retomar el carrito "más tarde" que la sesión normal. Ahora vence a la vez o antes. | Decir cuántos días vale el enlace desde el registro (con fecha) mientras el carrito no se haya convertido en pedido, sin compararlo con la sesión normal. Revisar el texto del Next por coherencia. |
| R-2 | Mayor (contrato con el ADR) | ADR 017, filas 204, 358 y 368, y Q-02 (L556) | El ADR sigue con `WHATSAPP_ENLACE_VIGENCIA_DIAS`, 30 días por defecto y rango 1-90. | Enmienda fechada en el ADR y confirmación del dueño del valor. |
| m-1 (B-2) | Menor | `CarritoController.cs:377-397`, `ClienteController.cs:3733-3751`, `PublicController.cs:1666`, `EcommerceController.cs:3061` | Cinco intérpretes de la clave y sin caché. | Normalizador único y caché (fix aparte). |
| m-2 (B-3) | Menor | `CarritoController.cs:388-389` | El aviso va a `Trace`; sin listener se pierde. | Confirmar el listener en staging. |
| S-1 | Sugerencia | `WhatsappVigenciaConfiguradaTests.cs:79-84` | Test de texto, no de comportamiento. | Seam del lector de parámetros. |
| S-2 (B-1) | Sugerencia | `cart-store.ts` frente a `SharedCartStatusPolicy.cs:49` | El Next trunca `"1.5"`; el backend usa 2. | Se resuelve con m-1. |

## Condiciones para APROBADO
1. R-1 corregido en esta rama.
2. R-2: enmienda del ADR 017 y confirmación del dueño del valor, incluido el de producción.

Basta una ronda corta de dev y reviewer; QA solo si cambia el código.

## Límites
Sin BD, IIS ni staging. No se consultó el valor de producción. En esta revisión no se leyó el frontend.

## Ronda 2 (2026-11-03): APROBADO

0 bloqueantes, 0 mayores. Evidencia propia del reviewer: `git diff`, `git status` y `dotnet test --filter WhatsappVigenciaConfiguradaTests|SharedCartEmailTotalsTests` (12/12). Suite completa (776/0/11) y escáner: cifras de QA.

| ID | Estado | Evidencia | Nota |
|---|---|---|---|
| R-1 | Resuelto | `ClienteController.cs:4099`, `:4115-4138`, `:4207`, `:4226`; `SharedCartStatusPolicy.TextoVigenciaEnlace` | Se quita "retomarlo más tarde". El vencimiento es `FECHA_REGISTRO.AddDays(dias)`, con el mismo contacto y los mismos días que `EnlaceVigente`, así que el correo y la caducidad real coinciden. Texto escapado. |
| R-2 | Resuelto | ADR 017, sección 14 | Enmienda con la confirmación del dueño (2 días). |
| Nuevos | Ninguno | diff | Una consulta más a la BD por correo, sin impacto. |
| B-1 (QA) | Bajo, abierto | `ClienteController.cs:464-489` | Sin zona configurada, "(hora local)" es la del servidor. |
| B-2 (QA) | Bajo, abierto | `ClienteController.cs:4121-4134` | Sin contacto, el texto cuenta desde el envío; solo ocurre si falló el registro. |
| Pendientes | Abiertos | — | m-1 (lector único con caché), m-2 (listener de `Trace`), S-1, S-2. Antes de desplegar, valor de `CART_LIFETIME_DAYS` en producción. |
