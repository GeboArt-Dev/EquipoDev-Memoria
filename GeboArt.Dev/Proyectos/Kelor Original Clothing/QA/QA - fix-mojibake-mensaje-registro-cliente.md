---
tags: [kelor, qa]
origen: "docs/qa/fix-mojibake-mensaje-registro-cliente.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Fix / Defecto**: `backend#fix-mojibake-registro-cliente` - Mojibake en mensaje de conflicto durante registro/actualización de cuenta de cliente
- **Fecha de Evaluación**: 2026-10-22
- **Responsable**: QA Engineer
- **Componentes Validados**:
  - `backend/CapaDatos/CD_Clientes.cs`
  - `backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
  - `backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs`
  - Monorepo Frontend Next.js (`frontend/__tests__`)
- **Veredicto Final**: **APROBADO**

---

## 1. Resumen Ejecutivo

Se ejecutó la validación técnica formal de no-regresión para el flujo de resolución de mojibake en los mensajes de conflicto durante el registro y actualización de cuenta de clientes de Kelor Original Clothing.

### Causa Raíz (RCA) Validada
El archivo `backend/CapaDatos/CD_Clientes.cs` presentaba secuencias corruptas de bytes `0xEF 0xBF 0xBD` (`U+FFFD`) producto de una degradación histórica de codificación en cadenas literales de texto en español. En eventos de violación de unicidad de teléfono o código de cliente (`CLIENTE_INSERTAR_TIENDA_WEB` / `CLIENTE_MODIFICAR_TIENDA_WEB`), se exponía a la interfaz un mensaje con mojibake ("nmero de telfono/cdigo").

### Corrección Técnica Verificada
1. **Extracción y Saneamiento de Constantes**: Se definieron constantes públicas y tipadas en `CD_Clientes` con codificación UTF-8 estricta para todos los mensajes de error y validación de cliente y OTP, reemplazando las cadenas literales corruptas.
2. **Mensaje de Conflicto Canónico**: `CD_Clientes.MensajeConflictoTelefonoCodigo` proyecta con fidelidad exacta `"Ya existe una cuenta registrada con ese número de teléfono/código."` con todas sus tildes y sin caracteres de reemplazo.
3. **Suite de Regresión Dedicada**: Se incorporó la clase de prueba `ClienteMensajesEncodingTests` con 5 métodos exhaustivos que validan la capa de datos, constantes OTP, capa de negocio, controladores web y el escaneo directo del archivo físico fuente.
4. **Resultados de Ejecución de Pruebas**:
   - Backend .NET: 31 tests aprobados (0 fallidos) en `KelorMVC.Tests.csproj`.
   - Frontend Next.js / Jest: 49 suites aprobadas, 206 tests aprobados (0 fallidos).

---

## 2. Matriz de Trazabilidad: Criterios Gherkin vs Tests

| Criterio de Aceptación (Gherkin) | Test Asociado | Resultado |
|---|---|:---:|
| **Criterio 1: Mensaje de conflicto por teléfono o código sin mojibake**<br>Dado un intento de registro o modificación con teléfono o código duplicado,<br>Cuando se genera el error de unicidad en la capa de datos,<br>Entonces se retorna exactamente `"Ya existe una cuenta registrada con ese número de teléfono/código."` sin caracteres `U+FFFD` ni pérdida de tildes. | [`ClienteMensajesEncodingTests.MensajeConflictoTelefonoCodigo_NoContieneCaracteresDeReemplazo_YContieneAcentosCorrectos`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs#L18-L29) | **OK** |
| **Criterio 2: Integridad UTF-8 en mensajes de conflicto, OTP y cliente**<br>Dadas las 11 constantes de mensajes de cliente y seguridad OTP en `CD_Clientes`,<br>Cuando se evalúan sus valores en memoria,<br>Entonces ninguna cadena contiene el carácter de reemplazo `U+FFFD` y todas conservan sus caracteres diacríticos españoles ("recién", "límite", "más", "código", "inválido", "está", "encontró"). | [`ClienteMensajesEncodingTests.MensajesOtpYCliente_NoContienenCaracteresDeReemplazo_YContienenAcentosCorrectos`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs#L31-L69) | **OK** |
| **Criterio 3: Ausencia de mojibake en validaciones de Capa de Negocio**<br>Dado un objeto `Cliente` con campos vacíos evaluado por `CN_Clientes`,<br>Cuando se ejecutan `Cliente_Insertar`, `Cliente_Modificar` o `CLIENTE_INSERTAR_TIENDA_WEB`,<br>Entonces los mensajes de retorno validan correctamente sin `U+FFFD` preservando tildes ("código", "vacío"). | [`ClienteMensajesEncodingTests.CapaNegocio_ValidacionesCliente_NoContienenMojibake`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs#L71-L96) | **OK** |
| **Criterio 4: Integridad de codificación en respuestas JSON de ClienteController**<br>Dado un cliente con datos de formato inválido (teléfono corto o correo sin @),<br>Cuando invoca `CLIENTE_INSERTAR_TIENDA_WEB` en el controlador,<br>Entonces la respuesta JSON contiene mensajes de error limpios y legibles ("Teléfono inválido", "correo electrónico inválido"). | [`ClienteMensajesEncodingTests.ClienteController_ValidacionRegistro_RetornaMensajesSinMojibake`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs#L98-L132) | **OK** |
| **Criterio 5: Análisis estático del archivo físico CD_Clientes.cs**<br>Dado el código fuente del archivo `backend/CapaDatos/CD_Clientes.cs`,<br>Cuando se lee y analiza su contenido decodificado en UTF-8,<br>Entonces no existe ninguna secuencia correspondiente a `U+FFFD` en el archivo. | [`ClienteMensajesEncodingTests.CD_Clientes_ArchivoFuente_NoContieneCaracteresUnalignedUnalocatedU_FFFD`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/tests/KelorMVC.Tests/Services/ClienteMensajesEncodingTests.cs#L134-L165) | **OK** |
| **Criterio 6: Ejecución completa de suite Backend**<br>Dada la suite de pruebas unitarias y de integración `KelorMVC.Tests`,<br>Cuando se ejecuta `dotnet test`,<br>Entonces el 100% de las pruebas finalizan exitosamente. | `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`<br>*(31 passed, 0 failed, 0 skipped)* | **OK** |
| **Criterio 7: No-regresión en suite Frontend**<br>Dada la suite completa de pruebas unitarias y componentes en `frontend`,<br>Cuando se ejecuta `npm test`,<br>Entonces las 49 suites y 206 pruebas finalizan exitosamente sin regresiones colaterales. | `npm test` en `frontend`<br>*(49 passed, 206 passed, 0 failed)* | **OK** |

---

## 3. Bugs Encontrados

| ID | Pasos para Reproducir | Comportamiento Esperado vs Obtenido | Severidad | Estado |
|---|---|---|---|---|
| - | Ningún bug detectado durante la validación técnica. | Los mensajes de validación y de conflicto de unicidad se emiten sin secuencias corruptas ni caracteres de reemplazo U+FFFD, con acentuación en español preservada. | - | N/A |

---

## 4. Veredicto Final

# **APROBADO**

---
Proyecto: [[KOC]]
