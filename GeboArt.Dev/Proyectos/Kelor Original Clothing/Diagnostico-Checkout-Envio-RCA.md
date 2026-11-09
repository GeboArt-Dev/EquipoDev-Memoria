# Incidente Crítico: Fallo de Validación de Costo de Envío en Checkout (RCA y Plan de Remediación)

**Fecha**: 2026-11-08  
**Proyecto**: kelororiginalclothing.com  
**Servicio / Módulo**: Frontend Checkout (`CartCheckoutView`) & Backend C# / SQL Server  
**Severidad**: Crítica (Bloqueo 100% de transacciones de Entrega a Domicilio vía pasarela Azul y pedidos COD)  
**Reportado**: "No se pudo validar el costo de envío. Revisa la terminal o la zona elegida e inténtalo de nuevo. No se realizó ningún cobro."

---

## 1. Resumen Ejecutivo y Triage
Al procesar una compra en el carrito web con modalidad **"Entrega a Domicilio"** (ej. tarifa de envío calculada en RD$250.00) y método de pago **"Tarjeta de Crédito / Azul"**, el checkout es abortado inmediatamente antes de contactar a la pasarela bancaria. El sistema dispara el banner de advertencia `COSTO_ENVIO_NO_VALIDADO`.

El término "terminal o la zona elegida" hace referencia a las dos modalidades logísticas soportadas:
1. **Terminal**: Envío Nacional vía terminales de transporte interurbano (Metro Pac, Caribe Tours, etc.).
2. **Zona**: Entrega a Domicilio urbana (Distrito Nacional, Santo Domingo Este, etc. con sus respectivos sectores/destinos).

---

## 2. Root Cause Analysis (RCA Exhaustivo)

### Causa Raíz Primaria: Desajuste de Esquema entre Stored Procedure y CapaDatos C#
1. **Catálogo Frontend (Exitoso)**:
   Al desplegar el dropdown de destinos en el checkout, el frontend consulta `Cliente/DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB`, el cual ejecuta el Stored Procedure `[dbo].[DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB]`. Este procedimiento **SÍ** incluye las columnas `CODIGO_ZONA` y `PRECIO`. Por esta razón, el cliente ve correctamente reflejado el monto de **RD$250.00** en el resumen.

2. **Validación Backend en Checkout (Fallida)**:
   Al enviar la solicitud de pago a `/api/payments/azul/prepare` y `CarritoController.AZUL_PAGO_PREPARAR_WEB`, el servidor invoca la regla de negocio:
   `CheckoutAmounts.TryResolveDestinationShipping(zonaRequest, destinoRequest, out envioServidor)`
   
   Esta rutina invoca a:
   `CD_Delivery_Zona_Destino.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB(CODIGO)`
   
   La cual ejecuta el SP:
   `[dbo].[DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB]` (`DataBaseMs/store procedure/dbo.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB.StoredProcedure.sql`).

3. **Incompatibilidad de Columnas y Silenciamiento de Excepción**:
   - El Stored Procedure en base de datos ejecuta:
     ```sql
     SELECT ZD.CODIGO_ID, ZD.DESCRIPCION, Z.DESCRIPCION[ZONA], ZD.ACTIVO 
     FROM DELIVERY_ZONA_DESTINO ZD
     INNER JOIN DELIVERY_ZONA Z ON ZD.CODIGO_ZONA=Z.CODIGO_ID 
     WHERE ZD.ACTIVO=1 AND ZD.CODIGO_ZONA=@CODIGO_ZONA ORDER BY ZD.DESCRIPCION
     ```
     **Omite completamente `ZD.CODIGO_ZONA` y `ZD.PRECIO`.**
   - En `backend/CapaDatos/CD_Delivery_Zona_Destino.cs:97-98`:
     ```csharp
     CODIGO_ZONA = Convert.ToInt32(dr["CODIGO_ZONA"].ToString()),
     PRECIO = Convert.ToDecimal(dr["PRECIO"], new CultureInfo("es-PE")),
     ```
     Al no existir estas columnas en el `SqlDataReader`, ADO.NET lanza una excepción `IndexOutOfRangeException`.
   - En `CD_Delivery_Zona_Destino.cs:110`, un bloque `catch` silencioso captura la excepción y retorna una lista vacía (`lista = new List<Delivery_Zona_Destino>()`).
   - Al recibir 0 destinos, `CheckoutAmounts` concluye que el destino es inválido, retorna `envioResuelto = false` y emite el código de error `COSTO_ENVIO_NO_VALIDADO`.

---

## 3. Matriz de Afectación
* **Pasarela Azul**: Bloqueo total al intentar generar el formulario seguro en `CarritoController.AZUL_PAGO_PREPARAR_WEB`.
* **Pago Contra Entrega (Efectivo a Domicilio)**: Bloqueo en `TiendaController.TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`.
* **Integración WhatsApp**: Fallo al calcular la tarifa oficial en `ClienteController.cs:3910`.

---

## 4. Plan de Remediación Inmediato

### Componente 1: Base de Datos (SQL Server)
Actualizar el Stored Procedure `[dbo].[DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB]` para devolver el contrato completo requerido por el lector de datos:
```sql
ALTER PROCEDURE [dbo].[DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB]
(@CODIGO_ZONA INT)
AS
BEGIN
    SET NOCOUNT ON;
    SELECT 
        ZD.CODIGO_ID,
        ZD.DESCRIPCION,
        Z.DESCRIPCION AS [ZONA],
        ZD.CODIGO_ZONA,
        ZD.PRECIO,
        ZD.ACTIVO 
    FROM DELIVERY_ZONA_DESTINO ZD
    INNER JOIN DELIVERY_ZONA Z ON ZD.CODIGO_ZONA = Z.CODIGO_ID 
    WHERE ZD.ACTIVO = 1 
      AND ZD.CODIGO_ZONA = @CODIGO_ZONA 
    ORDER BY ZD.DESCRIPCION;
END
GO
```

### Componente 2: Código C# (Resiliencia y Fallback)
1. **Defensa en Profundidad en `CD_Delivery_Zona_Destino.cs`**:
   Validar si las columnas `CODIGO_ZONA` y `PRECIO` están presentes en el reader antes de acceder a ellas, o emplear mapeo tolerante con valores por defecto y registro de logging en lugar de captura vacía.
2. **Fallback Operativo en `CheckoutAmounts.cs`**:
   Si la consulta activa no devuelve registros para la zona, intentar resolución secundaria contra `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB`, garantizando que la pasarela nunca se bloquee si el catálogo ya resolvió el destino.

