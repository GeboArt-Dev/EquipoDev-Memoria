---
tags: [smart-logic-solutions, qa]
---
# QA - Menu B1 apagable (devfix #158)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Worktree `agent-a81a8f1217f74f0fe`, rama `fix/158-menu-b1-apagable`, cambios sin commit.

## Verificacion

| Criterio | Test asociado | Resultado |
|---|---|---|
| Apagado: texto libre, imagen, no soportado, grupo de ordenes sin respuesta; E13 MENU_APAGADO; no marca menu; prioridad sobre el intervalo | Test_Menu158_Menu_Apagado_No_Responde_Y_Registra_E13 | OK |
| Apagado: pin (B16), BAJA y botones siguen igual | mismo test (pin/baja/boton) | OK |
| Apagado: boton desconocido (rama EsBoton) ya no respondia (E09); sin cambio | revision de codigo MaquinaBot lineas 432-446 | OK |
| Encendido: B1 identico, incluido el intervalo (SIN_RESPUESTA_INTERVALO / fuera de intervalo B1) | Test_Menu158_Menu_Encendido_Mantiene_Comportamiento | OK |
| MenuActivo nulo = encendido; guardar viaja a la base; sin campo = null | Test_Menu158_Config_Guardar_Y_Respuesta | OK |
| Migracion 036: up/down, compuerta, ASCII sin BOM, 028 intacta | Test_Menu158_Migracion_036_Y_Su_Down + DbMigrator validate | OK |
| SP: Config_Obtener/Guardar conservan todos los campos | diff 028 vs 036 (ver abajo) | OK |
| Pantalla: interruptor, estado en texto, guardado envia menuActivo solo si cambia, historial con etiqueta legible, etiqueta en traza | wa-menu-b1-apagable.test.js | OK |
| Notas 2.15.3 validas (<=120) | Tests/Notas/notas-version.test.js | OK |

## Verificacion critica de los SP
- Ninguna migracion posterior a la 028 (029 a 035) redefine `sp_SLS_WA_Config_Obtener` ni `sp_SLS_WA_Config_Guardar`; la ultima definicion vigente es la 028.
- Diff textual 028 up vs 036 up (desde `CREATE OR ALTER PROCEDURE ... Config_Obtener` hasta el final): solo 4 diferencias, todas del cambio (MENU_ACTIVO en SELECT, parametro `@MenuActivo`, fila de historial, asignacion en UPDATE). No se pierde ningun campo ni logica (concurrencia, cambioHorario, cambioEspera, pruebas).
- Down restaura los cuerpos de la 028, elimina la restriccion DEFAULT y la columna. Migraciones previas sin editar (solo archivos nuevos 036).
- Filas existentes quedan con MENU_ACTIVO = 0 (apagado ya al migrar).

## Ejecucion
- Compilacion Debug de la solucion: sin errores.
- C# (fuentes del CI): 2149 aprobados, 0 fallidos.
- Node (`node --test` con las carpetas del CI): 628 pasan, 0 fallan.
- `DbMigrator validate`: 036 aceptada.
- No se aplico la migracion a una base real (sin SQL Server de prueba en el entorno): up/down validados por analisis estatico y tests de contenido.

## Bugs
Ninguno.

## Observaciones (no bloqueantes)
- Si se despliega codigo sin la 036 aplicada, la columna falta: MenuActivo nulo = encendido (comportamiento previo, sin riesgo).
- En la rama EsBoton con payload desconocido nunca hubo B1; el requisito se cumple sin cambios.

## Veredicto: **APROBADO**
