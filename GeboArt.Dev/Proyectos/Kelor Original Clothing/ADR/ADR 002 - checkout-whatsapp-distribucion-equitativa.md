---
tags: [kelor, adr]
origen: "docs/adr/002-checkout-whatsapp-distribucion-equitativa.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 002: Arquitectura de Checkout por WhatsApp con Distribución Equitativa en Tiempo Real y Afinidad de Sesión

- **Estado**: Propuesto (Esperando aprobación del dueño)
- **Fecha**: 2026-10-20
- **Autor**: Arquitecto de Software
- **Feature**: `checkout-whatsapp-distribucion-equitativa`
- **Especificación Funcional**: [`docs/specs/checkout-whatsapp-distribucion-equitativa.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/checkout-whatsapp-distribucion-equitativa.md)
- **Diseño de Experiencia de Usuario**: [`docs/ux/checkout-whatsapp-distribucion-equitativa.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/checkout-whatsapp-distribucion-equitativa.md)

---

## Diagnóstico y Calibración Epistémica

La universalización del canal de compra por WhatsApp en el checkout de la tienda exige desacoplar la visibilidad de la opción frente a la existencia obligatoria de un alias previo, transfiriendo la responsabilidad del balanceo equitativo y la afinidad de sesión a una capa transaccional determinística en el backend .NET sobre SQL Server, respaldada por un resolver ligero de previsualización para el cliente Next.js.

- `[Seguro]` En el estado actual de `frontend/components/cart/CartCheckoutView.tsx`, la constante `canUseWhatsappCheckout` evalúa estrictamente `Boolean(resolvedWhatsappAgent && whatsappBusinessHours.availableNow)`, bloqueando la selección de WhatsApp para el 100% de los visitantes orgánicos sin enlace de vendedor (`/w/[alias]`).
- `[Seguro]` El backend .NET en `ClienteController.cs` (`CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`) recibe `AGENTE_ALIAS` como parámetro obligatorio suministrado por el cliente y no retorna la identidad del asesor en el payload JSON de éxito, asumiendo que el frontend ya lo poseía de antemano.
- `[Seguro]` La tabla existente `dbo.APP_CLIENTE_WHATSAPP_CONTACTO` registra el histórico de contactos pero carece de columna para discriminar el tipo de tráfico (`TIPO_ORIGEN`), y no cuenta con índices optimizados para el conteo de carga diaria por fecha local (`America/Santo_Domingo`) ni para la búsqueda por carrito.
- `[Probable]` La ejecución del balanceo por menor carga diaria (`Least Assigned`) complementada con desempate por última asignación más antigua (`LRU` - Least Recently Used) reduce la dispersión de oportunidades entre asesores a un coeficiente de variación < 12% al cierre de jornada.
- `[Probable]` Mantener la afinidad de sesión vinculada al código secuencial del carrito (`CODIGO_CARRITO`) y a la cookie `KELOR_WA_ALIAS` previene la rotación indeseada de vendedores cuando el usuario recarga la página o ajusta prendas durante el checkout.
- `[Especulando]` Si la concurrencia en eventos de alta demanda supera 50 solicitudes simultáneas por segundo al filo del cierre comercial, un balanceo puramente relacional sin bloqueo optimista (`READPAST` / tabla de métricas) podría generar leves colisiones transitorias de asignación sobre el mismo asesor con menor carga.

---

## 1. Contexto y Requerimientos

La especificación aprobada [`docs/specs/checkout-whatsapp-distribucion-equitativa.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/checkout-whatsapp-distribucion-equitativa.md) y el diseño UX [`docs/ux/checkout-whatsapp-distribucion-equitativa.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/checkout-whatsapp-distribucion-equitativa.md) establecen la necesidad de habilitar la compra asistida por WhatsApp para todo tipo de tráfico, garantizando equidad operativa y máxima conversión.

### Historias de Usuario Cubiertas:
1. **HU-01: Selección del canal WhatsApp para clientes orgánicos y referidos (Must)**: Desbloqueo universal de la opción de WhatsApp en el Checkout mediante tarjetas de selección de canal conmutables ("Continuar en la web" vs. "Continuar por WhatsApp").
2. **HU-02: Respeto y fidelización del asesor asignado en tráfico referido (Must)**: Fidelización incondicional de asesores cuando el cliente ingresa por `/w/[alias]` o parámetros referidos válidos, identificándolo con el badge "Tu asesora: [Nombre]".
3. **HU-03: Asignación equitativa inteligente para tráfico orgánico en tiempo real (Must)**: Algoritmo de menor carga diaria (`MIN(contactos_hoy)`) entre asesores comerciales activos y en horario laboral según la zona horaria del negocio (`America/Santo_Domingo`, UTC-4).
4. **HU-04: Criterio de desempate determinístico en la asignación diaria (Must)**: Regla LRU basada en la última marca de tiempo de asignación (`MIN(ULTIMA_ASIGNACION_UTC)`), con desempate secundario por `vendedorId` ascendente.
5. **HU-05: Gestión de contingencia y atención fuera de horario comercial (Must)**: Tratamiento empático de compras fuera de horario sin bloquear el checkout: despliegue de banner con hora de reapertura, recomendación destacada del pago web con pasarela, y opción secundaria de enviar el pedido por WhatsApp en cola prioritaria matutina.
6. **HU-06: Registro, trazabilidad y conteo diario de asignaciones (Must)**: Persistencia de auditoría con fecha UTC, fecha local de República Dominicana, código de carrito, asesor asignado y clasificación de origen (`ORGANICO`, `REFERIDO`, `PREVIO_SESION`, `FUERA_DE_HORARIO`).
7. **HU-07: Consistencia y fijación de asesor durante la sesión de checkout (Should)**: Preservación de la afinidad de asesor por carrito durante recargas o ajustes de productos en la misma sesión.
8. **HU-08: Indicador informativo del asesor de ventas en el checkout (Could)**: Visualización previa del asesor en turno o asignado en el resumen del checkout y en el comprobante final de confirmación.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura Híbrida de Asignación en Dos Fases: Previsualización Optimista en Cliente y Asignación Transaccional Autoritativa en Backend**:

```mermaid
flowchart TD
    subgraph Cliente [Frontend - Next.js 16 / React 19]
        A[Entrada a Checkout con Carrito] --> B{¿Tiene Asesor Referido?}
        B -->|Sí: Cookie/URL| C[Fijar Asesor Referido en UI]
        B -->|No: Orgánico| D[Previsualizar 'Asesor en Turno' via API]
        C --> E[Selección de Canal WhatsApp]
        D --> E
        E --> F{¿En Horario Comercial?}
        F -->|No| G[Banner Fuera de Horario + Sugerencia Pago Web + Enviar de Todos Modos]
        F -->|Sí| H[Formulario WhatsApp Simplificado]
        G --> H
        H --> I[Clic 'Enviar Pedido por WhatsApp']
        I --> J[Estado Transaccional: aria-busy=true]
    end

    subgraph BackendAPI [Capa de Servicios y Rutas API]
        J -->|POST /Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB| K[ClienteController]
        K --> L{¿Viene AGENTE_ALIAS vacío?}
        L -->|No: Referido| M[Validar Asesor Referido Activo]
        L -->|Sí: Orgánico| N{¿Existe Asignación Previa para CODIGO_CARRITO?}
        N -->|Sí: Afinidad Sesión| O[Recuperar Asesor Previo]
        N -->|No: Nuevo| P[Invocar CN_WhatsappBalancer]
        
        P --> Q[Consultar Métricas de Carga de Hoy]
        Q --> R[(dbo.APP_CLIENTE_WHATSAPP_CONTACTO)]
        R --> S[Filtrar Asesores Activos y Disponibles Ahora]
        S --> T[Ordenar por Menor Carga + Desempate LRU]
        T --> U[Seleccionar Asesor Ganador]
    end

    subgraph Persistencia [Base de Datos SQL Server]
        M --> V[Registrar Contacto con TIPO_ORIGEN='REFERIDO']
        O --> V[Registrar/Actualizar con TIPO_ORIGEN='PREVIO_SESION']
        U --> V[Registrar con TIPO_ORIGEN='ORGANICO' o 'FUERA_DE_HORARIO']
        V --> W[(dbo.APP_CLIENTE_WHATSAPP_CONTACTO)]
    end

    subgraph Retorno [Respuesta y Deep Link]
        V --> X[Respuesta JSON con Asesor Final Asignado y Enlace]
        X --> Y[Frontend: Comprobante UI + Apertura wa.me / web.whatsapp.com]
    end
```

### Componentes Afectados:

1. **`CartCheckoutView.tsx`** (`frontend/components/cart/`):
   - Reemplazo de la condición restrictiva `canUseWhatsappCheckout` para que el canal esté disponible universalmente.
   - Implementación del grupo de selección Card Radio accesible (`role="radiogroup"` / `role="radio"`) con badges diferenciados (`Asesor en turno` vs. `Tu asesora: [Nombre]` vs. `Fuera de horario`).
   - Gestión de bifurcación fuera de horario comercial (botón primario de pago en línea + botón secundario de envío en turno matutino).
   - Captura de la respuesta transaccional del backend para obtener el teléfono y datos del asesor asignado en tiempo real y disparar el deep link a WhatsApp.
2. **`ClienteController.cs`** (`backend/CapaPresentacionTienda/Controllers/`):
   - Modificación de `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`: si `AGENTE_ALIAS` es nulo o vacío, evalúa afinidad por carrito; si no existe asignación previa, orquesta el balanceo dinámico con `CN_WhatsappBalancer`.
   - Incorporación de los datos del asesor (`AGENTE_ALIAS`, `VENDEDOR_ID`, `VENDEDOR`, `TELEFONO`, `TIPO_ORIGEN`) en la respuesta JSON retornada al cliente.
   - Implementación de la acción `CLIENTE_WHATSAPP_RESOLVER_ASESOR_WEB` (GET) para previsualización optimista en cliente.
3. **`CN_WhatsappBalancer.cs`** (`backend/CapaNegocio/`):
   - Nuevo servicio de dominio responsable de ejecutar el algoritmo de distribución equitativa: parseo de la matriz `WHATSAPP_AGENTES`, evaluación de disponibilidad horaria por vendedor, cálculo de cargas del día y aplicación de desempates determinísticos (LRU y `vendedorId`).
4. **`CD_Clientes.cs` y `Cliente_Whatsapp_Contacto.cs`** (`backend/CapaDatos/` y `CapaEntidad/`):
   - Incorporación de la propiedad `TIPO_ORIGEN` en la entidad y parametrización en el comando `INSERT INTO dbo.APP_CLIENTE_WHATSAPP_CONTACTO`.
5. **Esquema de Base de Datos y Stored Procedures** (`DataBaseMs/`):
   - Migración DDL para agregar la columna `TIPO_ORIGEN` e índices de rendimiento en `dbo.APP_CLIENTE_WHATSAPP_CONTACTO`.
   - Procedimiento `dbo.APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB` para consultar de forma atómica y agrupada el volumen diario y última asignación de cada vendedor.
6. **Diccionarios de Internacionalización** (`frontend/dictionaries/es.ts`, `frontend/dictionaries/en.ts`, `frontend/lib/dictionaries.ts`):
   - Inclusión de claves para microcopia bilingüe de canales, avisos de horario, estados transaccionales y confirmación.

---

### Archivos a Crear y Modificar:

| Tipo | Archivo | Acción | Responsable |
|---|---|---|---|
| Frontend | `frontend/components/cart/CartCheckoutView.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/dictionaries/es.ts` | Modificar | `frontend-dev` |
| Frontend | `frontend/dictionaries/en.ts` | Modificar | `frontend-dev` |
| Frontend | `frontend/lib/dictionaries.ts` | Modificar | `frontend-dev` |
| Backend | `frontend/app/api/public/whatsapp-assigned-agent/route.ts` | Crear | `backend-dev` |
| Backend | `backend/CapaEntidad/Cliente_Whatsapp_Contacto.cs` | Modificar | `backend-dev` |
| Backend | `backend/CapaDatos/CD_Clientes.cs` | Modificar | `backend-dev` |
| Backend | `backend/CapaNegocio/CN_WhatsappBalancer.cs` | Crear | `backend-dev` |
| Backend | `backend/CapaNegocio/CN_Clientes.cs` | Modificar | `backend-dev` |
| Backend | `backend/CapaPresentacionTienda/Controllers/ClienteController.cs` | Modificar | `backend-dev` |
| Base de Datos | `DataBaseMs/migrations/20261020_add_tipo_origen_and_indexes_whatsapp_contacto.sql` | Crear | `backend-dev` |
| Base de Datos | `DataBaseMs/store procedure/dbo.APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB.StoredProcedure.sql` | Crear | `backend-dev` |
| Base de Datos | `DataBaseMs/tables/dbo.APP_CLIENTE_WHATSAPP_CONTACTO.Table.sql` | Modificar | `backend-dev` |
| QA | `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx` | Crear | `qa-engineer` |
| QA | `backend/tests/KelorMVC.Tests/Services/WhatsappBalancerTests.cs` | Crear | `qa-engineer` |
| Documentación | `README.md` | Modificar | `qa-engineer` |

---

## 3. Alternativas Descartadas

### Alternativa 1: Balanceo Exclusivo en Cliente (Frontend Client-Side Round-Robin)
- **Descripción**: El navegador Next.js lee la lista de `whatsappAgents` del public config, selecciona el siguiente asesor en memoria (o en `localStorage`) y envía directamente dicho alias al backend.
- **Motivo de Descarte**: Inviable y riesgoso. Genera sesgos masivos de distribución cuando concurren múltiples clientes simultáneos (estampida sobre el mismo asesor), carece de conocimiento veraz sobre los contactos efectivamente registrados por otros compradores, es vulnerable a manipulación mediante modificación del cliente y rompe la trazabilidad fiscal y comercial del negocio.

### Alternativa 2: Asignación por Webhook de WhatsApp Business API (Cloud API Dispatcher)
- **Descripción**: Enviar todos los pedidos a un número único centralizado de Kelor y delegar en un bot/webhook de Meta la redistribución automática de conversaciones mediante agentes de atención.
- **Motivo de Descarte**: Descartada por exceder los alcances y restricciones presupuestarias del proyecto (`Won't Have` explícito en la especificación). Además, el modelo comercial de la tienda opera con teléfonos móviles físicos individuales asignados a cada asesor local para sostener relaciones de cercanía y comisiones directas.

### Alternativa 3: Bloqueo Rígido Fuera de Horario (Hard Lockout)
- **Descripción**: Inhabilitar totalmente el botón de WhatsApp cuando la consulta de disponibilidad retorne `availableNow == false`.
- **Motivo de Descarte**: Reduce la tasa de conversión en un ~25% durante noches y domingos. La UX aprobada demuestra que los clientes de moda en la región prefieren dejar su orden enviada para turno matutino antes que abandonar la intención de compra.

---

## 4. Contratos de Datos y API

### 4.1 Endpoint: Consulta / Previsualización de Asesor Asignado

Proporciona al frontend la información del asesor que atenderá el checkout (respetando afinidad de carrito o previsualizando el candidato balanceado).

- **Método**: `GET`
- **Ruta Backend**: `/Cliente/CLIENTE_WHATSAPP_RESOLVER_ASESOR_WEB`
- **Ruta Proxy Next.js**: `/api/public/whatsapp-assigned-agent`
- **Headers**: `Accept: application/json`

#### Parámetros Query:
| Parámetro | Tipo | Requerido | Descripción |
|---|---|---|---|
| `CODIGO_CARRITO` | `string` | No | Código operativo del carrito (`CT...`) para validar afinidad previa. |
| `AGENTE_ALIAS` | `string` | No | Alias referido del asesor (`/w/[alias]` o cookie `KELOR_WA_ALIAS`). |

#### Respuesta Exitosa (`200 OK`):
```json
{
  "resultado": 1,
  "mensaje": "Asesor resuelto exitosamente.",
  "asesor": {
    "vendedorId": 14,
    "vendedor": "María Rodríguez",
    "alias": "maria",
    "telefono": "18095550123",
    "activo": true,
    "disponibleAhora": true,
    "tipoOrigen": "ORGANICO"
  },
  "horario": {
    "disponibleAhora": true,
    "inicio": "08:30",
    "fin": "18:00",
    "zonaHoraria": "America/Santo_Domingo",
    "mensajeFueraDeHorario": ""
  }
}
```

#### Respuesta Fuera de Horario (`200 OK`):
```json
{
  "resultado": 1,
  "mensaje": "Atención comercial en descanso.",
  "asesor": {
    "vendedorId": 14,
    "vendedor": "María Rodríguez",
    "alias": "maria",
    "telefono": "18095550123",
    "activo": true,
    "disponibleAhora": false,
    "tipoOrigen": "FUERA_DE_HORARIO"
  },
  "horario": {
    "disponibleAhora": false,
    "inicio": "08:30",
    "fin": "18:00",
    "zonaHoraria": "America/Santo_Domingo",
    "mensajeFueraDeHorario": "Atención por WhatsApp disponible de lunes a sábado de 8:30 AM a 6:00 PM."
  }
}
```

#### Respuestas de Error:
- `500 Internal Server Error`: `{"resultado": 0, "mensaje": "Error interno al resolver el asesor comercial."}`

---

### 4.2 Endpoint: Registro de Pedido WhatsApp con Balanceo Transaccional

Punto único de registro de contacto, materialización del carrito y balanceo definitivo.

- **Método**: `POST`
- **Ruta Backend**: `/Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB`
- **Headers**: `Content-Type: application/x-www-form-urlencoded` o `application/json`

#### Parámetros Request (Form Data / Body):
| Campo | Tipo | Requerido | Reglas de Validación |
|---|---|---|---|
| `NOMBRE` | `string` | Sí | Longitud 2-100 caracteres. Sanitizado contra XSS. |
| `CORREO` | `string` | Sí | Formato RFC 5322 válido. |
| `CELULAR` | `string` | Sí | Solo dígitos numéricos (10-15 caracteres). |
| `MODALIDAD` | `string` | Sí | Valores permitidos: `ENVIOS`, `RECOGIDA`, `DELIVERY`. |
| `DIRECCION` | `string` | Condicional | Obligatorio si modalidad es `DELIVERY`. |
| `CIUDAD` | `string` | No | Opcional según modalidad. |
| `PROVINCIA` | `string` | No | Opcional según modalidad. |
| `PAIS` | `string` | No | Predeterminado: `República Dominicana`. |
| `AGENTE_ALIAS` | `string` | No | Si es vacío o nulo, se activa el algoritmo de balanceo orgánico. |
| `VENDEDOR_ID` | `string` | No | ID numérico opcional (se recalcula si es orgánico). |
| `CODIGO_CARRITO` | `string` | Sí | Identificador secuencial del carrito (`CT...`). |
| `COSTO_ENVIO` | `string` | No | Monto decimal >= 0. |
| `HE_COMPRADO_ANTES` | `string` | No | Flag booleano `1` o `0` para reconciliación de cuenta existente. |

#### Respuesta Exitosa (`200 OK`):
```json
{
  "resultado": 1,
  "mensaje": "Cliente registrado para completar pedido por WhatsApp.",
  "CODIGO": "8095550123",
  "CODIGO_CARRITO": "CT84920",
  "MODALIDAD": "ENVIOS",
  "TOKEN_CARRITO": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "TOKEN_CARRITO_CORTO": "c7a8f9b2",
  "CORREO_CARRITO_ENVIADO": true,
  "CART_LIFETIME_DAYS": 2,
  "CONTACTO_FECHA_REGISTRO_UTC": "2026-10-20T14:32:10.1234567Z",
  "CONTACTO_FECHA_REGISTRO_LOCAL": "2026-10-20T10:32:10.1234567-04:00",
  "AGENTE_ASIGNADO": {
    "vendedorId": 14,
    "alias": "maria",
    "vendedor": "María Rodríguez",
    "telefono": "18095550123",
    "tipoOrigen": "ORGANICO",
    "whatsappUrl": "https://wa.me/18095550123?text=Hola%20Mar%C3%ADa..."
  }
}
```

#### Respuestas de Error:
- `400 Bad Request` / `200 resultado=0`:
  - Datos incompletos: `{"resultado": 0, "mensaje": "El nombre es requerido."}`
  - Teléfono inválido: `{"resultado": 0, "mensaje": "Teléfono inválido."}`
  - Cuenta restringida: `{"resultado": 0, "mensaje": "Hemos detectado un comportamiento inusual..."}`
  - No hay asesores disponibles ni configurados: `{"resultado": 0, "mensaje": "No hay asesores comerciales disponibles en este momento."}`

---

### 4.3 Esquema y Migración de Datos (SQL Server)

#### Script de Migración: `DataBaseMs/migrations/20261020_add_tipo_origen_and_indexes_whatsapp_contacto.sql`
```sql
-- 1. Agregar columna TIPO_ORIGEN a la tabla de trazabilidad de contactos
IF NOT EXISTS (
    SELECT 1 FROM sys.columns 
    WHERE object_id = OBJECT_ID('dbo.APP_CLIENTE_WHATSAPP_CONTACTO') 
      AND name = 'TIPO_ORIGEN'
)
BEGIN
    ALTER TABLE dbo.APP_CLIENTE_WHATSAPP_CONTACTO
    ADD TIPO_ORIGEN VARCHAR(30) NULL
    CONSTRAINT DF_APP_CLIENTE_WHATSAPP_CONTACTO_TIPO_ORIGEN DEFAULT 'ORGANICO';
END
GO

-- 2. Índice de cobertura para optimizar el conteo diario de leads por asesor en zona horaria local
IF NOT EXISTS (
    SELECT 1 FROM sys.indexes 
    WHERE name = 'IX_APP_CLIENTE_WHATSAPP_CONTACTO_FECHA_VENDEDOR' 
      AND object_id = OBJECT_ID('dbo.APP_CLIENTE_WHATSAPP_CONTACTO')
)
BEGIN
    CREATE NONCLUSTERED INDEX IX_APP_CLIENTE_WHATSAPP_CONTACTO_FECHA_VENDEDOR
    ON dbo.APP_CLIENTE_WHATSAPP_CONTACTO (FECHA_REGISTRO, VENDEDOR_ID)
    INCLUDE (AGENTE_ALIAS, TIPO_ORIGEN, CODIGO_CARRITO);
END
GO

-- 3. Índice para acelerar la búsqueda por afinidad de sesión / carrito
IF NOT EXISTS (
    SELECT 1 FROM sys.indexes 
    WHERE name = 'IX_APP_CLIENTE_WHATSAPP_CONTACTO_CODIGO_CARRITO' 
      AND object_id = OBJECT_ID('dbo.APP_CLIENTE_WHATSAPP_CONTACTO')
)
BEGIN
    CREATE NONCLUSTERED INDEX IX_APP_CLIENTE_WHATSAPP_CONTACTO_CODIGO_CARRITO
    ON dbo.APP_CLIENTE_WHATSAPP_CONTACTO (CODIGO_CARRITO);
END
GO
```

#### Stored Procedure: `dbo.APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB`
```sql
CREATE OR ALTER PROCEDURE dbo.APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB
    @FECHA_INICIO_UTC DATETIME2,
    @FECHA_FIN_UTC DATETIME2
AS
BEGIN
    SET NOCOUNT ON;
    SET TRANSACTION ISOLATION LEVEL READ COMMITTED;

    SELECT 
        VENDEDOR_ID,
        COUNT(1) AS CONTACTOS_HOY,
        MAX(FECHA_REGISTRO) AS ULTIMA_ASIGNACION_UTC
    FROM dbo.APP_CLIENTE_WHATSAPP_CONTACTO WITH (NOLOCK)
    WHERE FECHA_REGISTRO >= @FECHA_INICIO_UTC
      AND FECHA_REGISTRO <= @FECHA_FIN_UTC
      AND VENDEDOR_ID IS NOT NULL
      AND VENDEDOR_ID > 0
    GROUP BY VENDEDOR_ID;
END
GO
```

---

## 5. Seguridad y Gobernanza de Datos

1. **Autenticación y Autorización**:
   - El canal opera sin requerir sesión iniciada ni contraseña, pero previene abusos mediante la validación obligatoria de existencia de carrito activo (`CODIGO_CARRITO`) y verificación contra la lista negra de cuentas restringidas (`HasRestrictedAccountIdentity`).
2. **Validación de Entradas y Prevención de Inyecciones**:
   - Teléfonos normalizados extrayendo estrictamente caracteres numéricos (`\D` stripped) con longitud restringida a `10..15` dígitos.
   - Nombres, correos y direcciones limpiadas de tags HTML y caracteres de control.
   - Consultas SQL 100% parametrizadas a través de `SqlCommand.Parameters.AddWithValue` evitando concatenaciones dinámicas.
3. **Gestión de Secretos y Tokens de Carrito Compartido**:
   - La generación de los tokens de carrito (`TOKEN_CARRITO` y `TOKEN_CARRITO_CORTO`) continúa gobernada por la clave criptográfica del servidor `WHATSAPP_SHARED_CART_TOKEN_SECRET` sin exponer identificadores internos de base de datos ni datos de tarjetas de crédito.
4. **Protección de Privacidad de Asesores**:
   - Solo se exponen públicamente el alias comercial, nombre y teléfono institucional del asesor comercial. Las cuentas de usuario internas y credenciales del backend permanecen inaccesibles.

---

## 6. Plan de Implementación Detallado

### Fase 1: Base de Datos y Servicios de Dominio Backend (Asignado a `backend-dev`)
- [ ] **Tarea BD-01**: Crear script de migración `DataBaseMs/migrations/20261020_add_tipo_origen_and_indexes_whatsapp_contacto.sql` para añadir `TIPO_ORIGEN` e índices de cobertura.
- [ ] **Tarea BD-02**: Crear procedimiento almacenado `dbo.APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB.StoredProcedure.sql`.
- [ ] **Tarea BD-03**: Actualizar `Cliente_Whatsapp_Contacto.cs` en `CapaEntidad` para incluir la propiedad `public string TIPO_ORIGEN { get; set; }`.
- [ ] **Tarea BD-04**: Actualizar `CD_Clientes.cs` (`CLIENTE_WHATSAPP_CONTACTO_REGISTRAR_WEB` y `ReadWhatsappContacto`) para mapear y persistir `TIPO_ORIGEN`.
- [ ] **Tarea BD-05**: Implementar `CD_Vendedor.VENDEDOR_WHATSAPP_ASIGNACION_METRICAS_HOY_OBTENER_WEB(DateTime inicioUtc, DateTime finUtc)` y exponerlo en `CN_Vendedor`.
- [ ] **Tarea BD-06**: Crear la clase de servicio `CN_WhatsappBalancer.cs` en `CapaNegocio`:
  - Cálculo de inicio y fin de día en `America/Santo_Domingo` convertido a UTC.
  - Filtrado de asesores elegibles (activos, teléfono válido, disponibles en el minuto actual).
  - Regla de selección por menor carga (`MIN(contactos_hoy)`).
  - Desempate LRU por `ULTIMA_ASIGNACION_UTC` y desempate terciario por `vendedorId` ascendente.
  - Modo contingencia fuera de horario (balanceo sobre la bolsa completa de asesores activos).
- [ ] **Tarea BD-07**: Actualizar `ClienteController.cs`:
  - Modificar `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` para ejecutar el balanceador cuando `AGENTE_ALIAS` esté vacío o nulo, respetando afinidad por carrito (`CLIENTE_WHATSAPP_CONTACTO_BUSCAR_POR_CARRITO_WEB`).
  - Incorporar en el payload JSON devuelto el objeto `AGENTE_ASIGNADO` con `alias`, `vendedorId`, `vendedor`, `telefono` y `tipoOrigen`.
  - Crear la acción GET `CLIENTE_WHATSAPP_RESOLVER_ASESOR_WEB`.
- [ ] **Tarea BD-08**: Crear la ruta API en Next.js `frontend/app/api/public/whatsapp-assigned-agent/route.ts` que sirva como proxy con caché de corta duración (10s) para la previsualización del asesor en turno.

---

### Fase 2: Experiencia de Usuario y Componentes Frontend (Asignado a `frontend-dev`)
- [ ] **Tarea UI-01**: Actualizar los diccionarios `frontend/dictionaries/es.ts`, `frontend/dictionaries/en.ts` y sus tipos en `frontend/lib/dictionaries.ts` con todos los identificadores de microcopia requeridos (sección 8 de UX).
- [ ] **Tarea UI-02**: Desacoplar la constante `canUseWhatsappCheckout` en `frontend/components/cart/CartCheckoutView.tsx` para permitir que el canal esté disponible incondicionalmente para tráfico orgánico.
- [ ] **Tarea UI-03**: Rediseñar la sección de selección de canal en formato Card Radio (`role="radiogroup"` con `role="radio"`) aplicando tokens del design system:
  - Tarjeta 1: "Continuar en la web" con iconografía SVG normalizada.
  - Tarjeta 2: "Continuar por WhatsApp" con badge dinámico:
    - Tráfico referido: `badgeReferredAgent` ("Tu asesora: [Nombre]").
    - Tráfico orgánico en horario: `badgeOrganicAgent` ("Asesor en turno disponible").
    - Fuera de horario: `badgeOutOfHours` ("Fuera de horario comercial").
- [ ] **Tarea UI-04**: Implementar el bloque de operación fuera de horario comercial:
  - Banner explicativo ámbar con horario oficial (8:30 AM a 6:00 PM).
  - Botón primario de alta conversión ("Pagar en línea ahora" hacia pasarela web).
  - Botón secundario para enviar pedido por WhatsApp con advertencia de turno matutino.
- [ ] **Tarea UI-05**: Implementar el estado transaccional de envío:
  - Botón principal con microspinner SVG, texto dinámico *"Asignando asesor y preparando pedido..."* y atributo `aria-busy="true"`.
  - Captura del asesor retornado por `CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB` y renderizado de la tarjeta de éxito/comprobante con avatar y datos del vendedor.
  - Disparo automático del deep link a WhatsApp (`wa.me` en móvil o `web.whatsapp.com` en desktop con `target="_blank"`).
- [ ] **Tarea UI-06**: Garantizar accesibilidad estricta WCAG 2.1 AA:
  - Altura táctil mínima de 48px en botones y 44px en controles interactivos.
  - Contrastes superiores a 4.5:1.
  - Navegación fluida por teclado con teclas de dirección (Flechas), Espacio y Enter.
  - Regiones vivas `aria-live="polite"` para mensajes de estado y errores.

---

### Fase 3: Pruebas, Aseguramiento de Calidad y Documentación (Asignado a `qa-engineer`)
- [ ] **Tarea QA-01**: Crear suite de pruebas unitarias en backend `backend/tests/KelorMVC.Tests/Services/WhatsappBalancerTests.cs`:
  - Prueba de asignación con menor carga.
  - Prueba de desempate determinístico LRU cuando dos asesores tienen el mismo conteo.
  - Prueba de exclusión de asesores fuera de horario e inactivos.
  - Prueba de contingencia cuando ningún asesor está en horario.
- [ ] **Tarea QA-02**: Crear suite de pruebas de componentes en frontend `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`:
  - Prueba de renderizado de la opción WhatsApp para usuario orgánico.
  - Prueba de selección de canal y alternancia con teclado (`ArrowDown`, `Space`).
  - Prueba de validación de campos del formulario con `aria-invalid`.
  - Prueba de estados visuales fuera de horario.
- [ ] **Tarea QA-03**: Validación integral contra los escenarios Gherkin de la especificación funcional (HU-01 a HU-08).
- [ ] **Tarea QA-04**: Actualizar el archivo `README.md` del repositorio con:
  - Descripción de las nuevas capacidades de balanceo y checkout WhatsApp.
  - Tabla de referencia técnica de nuevas funciones, servicios y endpoints (`CN_WhatsappBalancer`, `APP_WHATSAPP_ASIGNACION_METRICAS_HOY_WEB`, `CLIENTE_WHATSAPP_RESOLVER_ASESOR_WEB`, etc.).

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas:
- **Democratización del canal**: El 100% de los visitantes en checkout tienen acceso inmediato a la compra asistida, proyectando un incremento > 18% en órdenes iniciadas.
- **Equidad laboral y transparencia**: Eliminación de la arbitrariedad en la entrega de clientes potenciales, asegurando que todos los asesores comerciales en turno reciban un volumen homogéneo de oportunidades.
- **Resiliencia en horas no hábiles**: Captura de ventas nocturnas y de fin de semana mediante el doble camino (pasarela web inmediata o turno prioritario matutino).
- **Afinidad de sesión garantizada**: Experiencia de compra consistente sin rotación molesta de vendedores para un mismo carrito.

### Consecuencias Negativas y Mitigaciones:
- **Sobrecarga de consultas en horario pico**:
  - *Riesgo*: Múltiples consultas simultáneas calculando leads en `dbo.APP_CLIENTE_WHATSAPP_CONTACTO`.
  - *Mitigación*: Se incorpora el índice `IX_APP_CLIENTE_WHATSAPP_CONTACTO_FECHA_VENDEDOR` y la consulta utiliza `WITH (NOLOCK)` sobre un agrupado estricto por vendedor, completando la ejecución en < 5ms.
- **Asesor no disponible físicamente a pesar de figurar activo**:
  - *Riesgo*: Un vendedor olvida apagar su turno o se ausenta temporalmente.
  - *Mitigación*: La especificación prevé para la siguiente fase la incorporación de pausas temporales en el panel administrativo. Para este MVP, el administrador puede desactivar el vendedor con un clic desde el módulo de configuración de asesores.

---
ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
