---
tags: [smart-logic-solutions, qa]
---
# QA - Historico estado empresas (#146)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | rama fix/146-historico-estado (sin commit)

## Resultados numericos
- `node --test Tests/Empresas`: 6/6 OK.
- Suite completa del CI (todos los globs incluido el nuevo): 949 tests, 948 OK, **1 FALLA** (regresion).
- Glob CI `Tests/Empresas/*.test.js` (backend-iis-deploy.yml:263): correcto, mismo patron que los demas, no rompe el paso. Mensaje de error del paso (linea 266) no lista los nuevos directorios (cosmetico, ya estaba incompleto).
- Compilacion MSBuild (/restore): NO verificable. CapaDatos falla con CS0246 Dapper/DynamicParameters/SqlMapper por paquetes NuGet sin restaurar (no hay nuget.exe en repo ni PATH; /restore no resuelve packages.config). Falla ajena al cambio: no se tocaron .cs ni SQL (git status lo confirma).
- Simulacion vm con window={}: todos los estados DELIVERY/ENVIOS correctos (PENDIENTE->Sin asignar en ambos; E. CLIENTE->Entregada; RECIBIDA->Recibida por SLS; ASIGNADA->Asignada/En camino; E. TERMINAL->En terminal; desconocido/null tal cual).

## Tabla de verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| PENDIENTE = "Sin asignar" en principal e Historico | Tests/Empresas (tabla compartida, Historico) | OK |
| Mismo nombre en todas las vistas de empresa | Reporte EstadoEnvios cubierto; plantilla `_ReporteEstadoEnvios.cshtml` con etiquetas fijas sin test | FALLA (B2) |
| Tabla unica `nombreEstadoEmpresa(estado,tipo)` | Tests/Empresas | OK |
| Filtros/busqueda/exportacion intactos (data=ESTADO_TEXTO; title+visually-hidden) | revision manual: render devuelve el mismo HTML para type filter, DataTables indexa "Sin asignar"; no hay test de busqueda | OK (sin test dedicado) |
| Sin cambios en BD | git status: sin .cs/.sql | OK |
| Tests en verde | suite CI | FALLA (B1) |

## Bugs
**B1 (Alta) Regresion de test existente.** `Tests/Liquidacion/contratos-capas.test.js:244` "cargarAnticipo hace la peticion a Disponible..." carga `Home_Empresas_Dashboard.js` en un vm sin la tabla y revienta: `TypeError: window.nombreEstadoEmpresa is not a function` en `Js/Home_E/Home_Empresas_Dashboard.js:~39` (bloque `PASOS[t].forEach(... window.nombreEstadoEmpresa ...)`). Esperado: 949/949. Obtenido: 948/949. Ademas, el Dashboard no tolera que la tabla no este cargada (rompe todo el script). Correccion: cargar tambien `Home_Empresas_Estados.js` en el contexto del test y/o hacer el Dashboard defensivo (fallback al texto crudo).

**B2 (Media) Etiquetas estaticas con estado crudo/inconsistente en `Views/EmpresaReporte/_ReporteEstadoEnvios.cshtml`:**
- :107 filtro delivery "E. Cliente" (debe ser "Entregada").
- :116 filtro delivery "Recibida" (debe ser "Recibida por SLS").
- :234 filtro envios "E. Terminal" (debe ser "En terminal").
- :399-401 cabecera de impresion: "ASIGNADA", "E. CLIENTE", "RECIBIDA" (debe ser Asignada / Entregada / Recibida por SLS). La fila de impresion (EstadoEnvios.js:207) si usa la tabla, por lo que la cabecera y las filas del mismo reporte quedan con nombres distintos. Viola "todos los estados usan el mismo nombre".

**B3 (Baja)** El test de busqueda de DataTables (que "Sin asignar" se encuentre) no existe; solo revision manual.

## Orden de carga / duplicados (revisado)
- Home_Empresas.cshtml:382 Estados.js antes de Home_Empresas.js y Dashboard.js: OK.
- EmpresaReporte.cshtml:126 Estados.js antes de Empresa_Reporte_EstadoEnvios.js: OK. El parcial se inyecta despues, funciones llaman a nombreEstadoEmpresa en render (tiempo de ejecucion): OK.
- Home_Empresas.js y EstadoEnvios.js llaman `nombreEstadoEmpresa` sin guarda; seguro solo porque las vistas cargan la tabla.
- Dashboard sin mapa duplicado: OK (nombres derivados de la tabla).
- Otras vistas (Empresa_Reporte_Recaudos "ESTADO", Liquidacion) usan estados de otro dominio (ENTREGADO/LIQUIDADO), fuera de alcance.

## Veredicto: RECHAZADO
Motivos: B1 (test en rojo, 1/949) y B2 (nombres inconsistentes en el reporte). Compilacion no verificable por entorno (paquetes NuGet), sin impacto esperado. README/Notas_Version no evaluados (fuera de alcance de esta pasada).

## Re-verificacion (tras correcciones del dev)
- Suite JS completa con globs del CI: 952/952 en verde (antes 948/949).
- B1 corregido: Dashboard con fallback al texto crudo si falta la tabla; test de contratos-capas carga la tabla. OK.
- B2 corregido: `_ReporteEstadoEnvios.cshtml` ahora "Entregada", "Recibida por SLS", "En terminal" y cabecera de impresion "ENTREGADA"/"RECIBIDA POR SLS". OK.
- B3 corregido: test del span visually-hidden (Tests/Empresas, 9 tests). OK.
- Novedades v2.20.3: nota en `Notas_Version.js` en lenguaje sencillo, categoria Corregido, con "Donde:"; `Tutor.js` Interno -> 2026-12-v2203; README actualizado; ningun test fija la version 2.20.3. Tests de notas JS en verde. OK.
- Observacion menor (no bloqueante): la nota va para ["Cliente","Interno"] pero solo se subio la clave Interno de NOVEDADES; la clave Cliente (2026-12-v247) no cambia, asi que el aviso emergente no reaparece para Cliente (la nota si aparece en Notas de version). Confirmar si es intencional.
- Pendiente de entorno: compilacion MSBuild y tests C# (2630 segun README) no re-ejecutados; paquetes NuGet sin restaurar.

## Veredicto final: APROBADO
