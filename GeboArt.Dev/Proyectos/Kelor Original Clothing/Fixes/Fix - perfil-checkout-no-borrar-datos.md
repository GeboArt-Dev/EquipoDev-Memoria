---
tags: [kelor, fix]
---

# Fix: el checkout borraba la fecha de nacimiento y podía renombrar la cuenta

- **Fecha**: 2026-10-26
- **Tipo**: Remediación Rápida (Bugfix), versión 1.1.4
- **Estado**: Resuelto y Verificado (QA APROBADO, code-reviewer APROBADO)
- **Rama**: `fix/perfil-checkout-no-borrar-datos` (backend). PR backend #231 y versión 1.1.4 en el PR frontend #231, **ambos fusionados en `development`** (2026-10-26).
- **Origen**: hallazgo M-A del QA de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado]]

## 1. Diagnóstico y Causa Raíz (RCA)
`modificarClienteTienda` (`frontend/src/services/api.ts` ~L727) envía `FECHA_NACIMIENTO: ""` por defecto, y el checkout (`CartCheckoutView.tsx` L3425-3432) no envía la fecha. Además, como `NOMBRE` y `CONTACTO` envía el nombre del pedido, que puede ser el de un destinatario. El SP `CLIENTE_MODIFICAR_TIENDA_WEB` guarda `FECHA_NACIMIENTO=@FECHA_NACIMIENTO` sin `NULLIF`. Desde el PR #230 la llamada funciona con sesión, así que borraba la fecha de la cuenta y podía renombrarla.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs`:
    - `AplicarPerfilConservandoCuenta(objeto, cuenta, hoy)`: `NOMBRE` y `CONTACTO` salen siempre de la cuenta. Si la cuenta no tiene nombre, se usa el del body; si no tiene contacto, se usa el nombre.
    - `FECHA_NACIMIENTO` solo se actualiza si es válida. Si no, se conserva la de la cuenta.
    - `TryNormalizarFechaNacimiento`: acepta `dd/MM/yyyy` o `yyyy-MM-dd`, exactamente 10 caracteres, entre 1900 y hoy, con `InvariantCulture`. La salida va en `dd/MM/yyyy`, el formato del 99,8 % de la BD.
- Desde el checkout, el endpoint ya no cambia ningún dato del perfil: el checkout no envía fecha. No se tocan el frontend ni la BD.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `tests/KelorMVC.Tests/Services/ClientePerfilSesionTests.cs` (7 tests nuevos).
- **Comprobación**:
  - fecha vacía, nula o inválida → se conserva la de la cuenta;
  - fecha válida → se normaliza;
  - `CONTACTO` y `NOMBRE` del destinatario → se conservan los de la cuenta.
  - Con el método anulado fallan 6 de estos tests.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultado**: APROBADO (403/403, 0 fallos)
- **Revisión de Seguridad**: sin hallazgos Bloqueantes ni Mayores. Informe: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-perfil-checkout-no-borrar-datos]].
- **Otros llamadores:** el único es el checkout del Next; ninguna pantalla de perfil depende de este endpoint.
- **Deuda** (anotada en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes]]):
  - la llamada del checkout ya no tiene efecto práctico (valorar retirarla del frontend o convertirla en un endpoint de perfil real);
  - hay 8 fechas legadas sin normalizar.

Proyecto: [[KOC]]
