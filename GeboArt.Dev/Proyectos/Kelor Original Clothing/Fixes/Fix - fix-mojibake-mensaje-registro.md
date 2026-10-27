---
tags: [kelor, fix]
origen: "docs/fixes/fix-mojibake-mensaje-registro.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Mojibake en Mensaje de Registro de Cuenta

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
El archivo `CD_Clientes.cs` contenía secuencias `0xEF 0xBF 0xBD` (carácter Unicode de reemplazo `U+FFFD`) producto de una degradación histórica en el guardado de caracteres diacríticos españoles. Al producirse un conflicto de unicidad en teléfono o código en los procedimientos de registro o modificación (`CLIENTE_INSERTAR_TIENDA_WEB` / `CLIENTE_MODIFICAR_TIENDA_WEB`), se asignaba la cadena corrupta exponiendo el mojibake al cliente web.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaDatos/CD_Clientes.cs`: Se corrigieron las 16 ocurrencias del carácter `U+FFFD` por sus equivalentes acentuados válidos en UTF-8 y se definieron constantes públicas fuertemente tipadas (`MensajeConflictoTelefonoCodigo`, `MensajeConflictoCorreo`, etc.).
  - `backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: Se agregó la referencia a `CapaDatos.csproj` para posibilitar la verificación directa de contratos y codificación.
  - `README.md`: Documentación de la remediación técnica y suites de prueba.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs`
- **Comprobación**: Suite de 5 pruebas unitarias que valida la ausencia total de secuencias `U+FFFD`, la presencia explícita de caracteres con tilde en español ("número", "teléfono", "código", etc.) en constantes, controladores y respuestas JSON, y la pureza UTF-8 en el archivo físico en disco.

## 4. Verificación de No-Regresión
- **Suite ejecutada**:
  - `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (31/31 tests pasados en backend).
  - `npm test` en `frontend/` (49/49 suites pasadas, 206/206 tests en verde).
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (0 vulnerabilidades OWASP, cero secretos expuestos, veredicto LISTO PARA MERGE).

---
Proyecto: [[KOC]]
