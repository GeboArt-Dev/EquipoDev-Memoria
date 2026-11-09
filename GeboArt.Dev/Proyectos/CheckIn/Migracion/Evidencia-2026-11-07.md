---
tipo: evidencia-migracion
proyecto: CheckIn
estado: verificado
fecha: 2026-11-07
tags: [checkin, migracion, sha256]
---
# Migración documental — 2026-11-07

Solicitud: mover documentación del proyecto a la memoria colectiva. Bóveda confirmada mediante configuración viva de Obsidian y guía compartida: D:/EquipoDev-Memoria; área canónica GeboArt.Dev/Proyectos/CheckIn.

## Resultado

44 archivos Markdown, 1,022,356 bytes. SHA-256 comprobado antes de retirar cada fuente y repetido al final: 44/44 idénticos. 41 documentos trasladados desde docs y design-system. Originales README, CLAUDE y AGENTS archivados íntegros; las tres entradas locales permanecen como accesos operativos, AGENTS conserva el bloque Next exigido por el proyecto. No hubo colisiones de destino.

El inventario JSON adjunto registra origen, destino, bytes y hash. Esta tabla constituye el mapa Markdown de toda la migración.

Se conservaron jerarquía, texto y referencias históricas. README — docs/DESPLIEGUE.md sigue resolviendo dentro de Documentacion. Referencias textuales a código apuntan al repositorio. Referencias históricas requisitos/decisiones.md, specs/capturas y /mnt/project-files no estaban presentes en el repositorio y siguen pendientes de recuperar; no se inventaron archivos ni capturas.

## Alcance y excepciones

Escaneo con rg --files --hidden excluyendo node_modules, .next, .git, coverage y .netlify. Extensiones revisadas: md, mdx, txt, pdf, doc/docx, odt, rst, adoc, ppt/pptx, xls/xlsx, csv y html. Solo se encontraron los 44 Markdown. No se trasladaron fuentes, configuraciones, migraciones SQL, secretos ni dependencias. Los comentarios históricos de tests y el aviso de deploy.yml mantienen referencias textuales a docs; AGENTS/CLAUDE y este mapa explican su resolución actual en la bóveda.

Había modificaciones y archivos sin seguimiento previos en código, Prisma y documentación; se preservaron. No commits, push, despliegues ni cambios en bases de datos. No se ejecutó build o suite del producto para esta operación exclusivamente documental.

## Calibración y memoria dual

/start: Node v26.13.0 en Windows; REST local responde en 127.0.0.1:27123. runInit usado en checkOnly para evitar sincronización global de configuración ajena; su resultado fue persistido localmente con la herramienta real de delegación collaboration.spawn_agent y proyecto canónico. .gitignore protege .tete360-init.json. Acceso filesystem autorizado por solicitud y guía compartida. Archivos verificados por filesystem; respuesta REST no acredita lectura autenticada ni indexación del grafo. No se actualizó grafo durante esta migración.

## Mapa y hashes

| Origen | Destino | SHA-256 | Bytes |
|---|---|---|---|
| `README.md` | `Documentacion/README.md` | `33D46109BAC676496523604A070BC9B743F07F4ADDEAC4E3286A77EBFDC848BF` | 29871 |
| `CLAUDE.md` | `Documentacion/CLAUDE.md` | `898DEFE43BA7A9C33A1616A5473B7E2C189E1CAF93B7DAA558375C217A34C980` | 4824 |
| `AGENTS.md` | `Documentacion/AGENTS.md` | `D273860CB120CDC0C127D565B196D6846274AD3933D5848932659C2A0B193898` | 688 |
| `design-system\checkin\pages\turnos.md` | `Documentacion/design-system/checkin/pages/turnos.md` | `8B7920BBC1C55D790A734B029ECA50CD8F0F75A81A506F3D0BE6DC3A2179A335` | 11340 |
| `design-system\checkin\pages\reportes.md` | `Documentacion/design-system/checkin/pages/reportes.md` | `F138F15683D7592DED60EBBAFD6061D66E1C5CA77B66FE4429FC1BA3EF28633F` | 11288 |
| `design-system\checkin\pages\nomina.md` | `Documentacion/design-system/checkin/pages/nomina.md` | `C0B1F769DED81E62967F50BDF0AAE561F61F5C8ADFCEDCDD1406CCA79349B15C` | 8381 |
| `design-system\checkin\pages\configuracion.md` | `Documentacion/design-system/checkin/pages/configuracion.md` | `5819B5C24574D8252574E22588381F4C2E451C484BCFB63F95B84E9DDA04ECCF` | 10074 |
| `design-system\checkin\pages\aprobacion-marcajes.md` | `Documentacion/design-system/checkin/pages/aprobacion-marcajes.md` | `7DAF65E07828DB5E4D4B87346BE696127414FEFBC97A8EB312F98E5827332036` | 3434 |
| `design-system\checkin\MASTER.md` | `Documentacion/design-system/checkin/MASTER.md` | `C6D7A55669C97103A3CE00A4820D32371A106BBF44B8F27756E8F5C313A66B25` | 10904 |
| `docs\ux\turnos.md` | `Documentacion/docs/ux/turnos.md` | `44A003E0C92F06BACD08569E58A07051AF9B65C9032E77E1215B3887D7E7075A` | 44691 |
| `docs\ux\turnos-recurrencia.md` | `Documentacion/docs/ux/turnos-recurrencia.md` | `4954FFC22BDEBA48F847E952E07330869897638FD8753D6A9C40F823077D9143` | 33878 |
| `docs\ux\turnos-fase-2.md` | `Documentacion/docs/ux/turnos-fase-2.md` | `532E998B0647119C96B00AC151683DD83FCDB63A015DF87050BB9A7888B1E9E3` | 45994 |
| `docs\ux\reportes.md` | `Documentacion/docs/ux/reportes.md` | `E073502A1CEF5416D6EF51109E994BC5DE917EB1D63FAC15949DBCC048FD2E48` | 38740 |
| `docs\ux\nomina.md` | `Documentacion/docs/ux/nomina.md` | `CE90AE6754BFB2EB9C3DAB0AEDF9C7FF00791D186CB33638BE4FC2585FB50C16` | 46326 |
| `docs\ux\configuracion.md` | `Documentacion/docs/ux/configuracion.md` | `30F0C96A386012F3273B162F051FB9B1F91931692DD68CF8D1E16D4B2BA3542E` | 41626 |
| `docs\ux\aprobacion-marcajes.md` | `Documentacion/docs/ux/aprobacion-marcajes.md` | `542DAAC4A4EDCC55B20AF13F89AD25EBB89D62B28FB59F0EE2DDA2C231736C75` | 40364 |
| `docs\qa\turnos.md` | `Documentacion/docs/qa/turnos.md` | `E2F99FE5AEDCB17CC02253DE5F670109C9B1FB6FDF13316AA9E6D54D2C37687A` | 19543 |
| `docs\qa\turnos-recurrencia.md` | `Documentacion/docs/qa/turnos-recurrencia.md` | `0D8CA6B82F89E2E1F583B7FC32DB85F1EF4BDB412F4A7973864820B7E4CB0CE9` | 7631 |
| `docs\qa\turnos-fase-2.md` | `Documentacion/docs/qa/turnos-fase-2.md` | `B78CD622BBCB938D776FD549FB7B0BE8C4B59F14AFD92A2A85CF333E502251F7` | 30406 |
| `docs\qa\reportes.md` | `Documentacion/docs/qa/reportes.md` | `23BDF08CB30619A77D0CEE53664D338DD9C059CAAE7672D964B3F4DEAC3BCDC9` | 10087 |
| `docs\qa\rediseno-visual-agendrix.md` | `Documentacion/docs/qa/rediseno-visual-agendrix.md` | `0DC5FE2DB07686DFD729877CFC9C6BF387040459766BDD1626AA5FA896785EEA` | 8509 |
| `docs\qa\panel-modular.md` | `Documentacion/docs/qa/panel-modular.md` | `853796FE540FB10ED140EC81A78AE9944F12B38DEFE7D2819184D585C992B30C` | 3508 |
| `docs\qa\nomina.md` | `Documentacion/docs/qa/nomina.md` | `44F72E8DD503E6EB6A0BF13FF5D63CCE9F22AC47A3F1934C5FF200A914412343` | 10740 |
| `docs\qa\configuracion.md` | `Documentacion/docs/qa/configuracion.md` | `F0231DC534272695044FB58D54302EECA83384318FFECAA1F72423527DA948EF` | 12438 |
| `docs\qa\aprobacion-marcajes.md` | `Documentacion/docs/qa/aprobacion-marcajes.md` | `1228233881C5A88C0FBE73DAC881B34F95A8D00D4740CD0FC15E72D196ED2D9C` | 19216 |
| `docs\DESPLIEGUE.md` | `Documentacion/docs/DESPLIEGUE.md` | `F2CA6D751F68E4786D2BB0BD4D2269F01BFD87D455EFE85FC8D87A79B3E35521` | 7612 |
| `docs\specs\turnos.md` | `Documentacion/docs/specs/turnos.md` | `9556BBE802F1B071253CF960DF1B2856CF07FF60C49FFAD91C1BF5E0571887A9` | 26695 |
| `docs\specs\turnos-recurrencia.md` | `Documentacion/docs/specs/turnos-recurrencia.md` | `6F6C4850F04082254834525B407FE5D1CDED252A446FBBF2486CE761F6F3FC6D` | 14949 |
| `docs\specs\turnos-fase-2.md` | `Documentacion/docs/specs/turnos-fase-2.md` | `58990D23A770F6BEBC7E54AB9AFBD66868ED72ED7A3849EB38670E847E30544F` | 31364 |
| `docs\specs\reportes.md` | `Documentacion/docs/specs/reportes.md` | `4A6DF8A82F4F5434EB2845605C00FF97A55650590B8FEBC7D72177EAF61E4547` | 25475 |
| `docs\specs\rediseno-visual-agendrix.md` | `Documentacion/docs/specs/rediseno-visual-agendrix.md` | `D6779292A128BE7DAD637022A153F71ACC0190EC7F1CB524356DA4867B406556` | 22747 |
| `docs\specs\panel-modular.md` | `Documentacion/docs/specs/panel-modular.md` | `A374769E4F010897CC4A928B3C2B9C9F4E4AEF290C0F9A3F593BBD0B7D346BB1` | 4618 |
| `docs\specs\nomina.md` | `Documentacion/docs/specs/nomina.md` | `F4496FE7748A701284B46D8D6B8716746452B9492BC74B62950CB5AE67967BC2` | 23421 |
| `docs\specs\configuracion.md` | `Documentacion/docs/specs/configuracion.md` | `A61133927C603CEA1A267194FFD9A5B680799BF854B2F4912A6C927EA12DD0C1` | 26300 |
| `docs\specs\aprobacion-marcajes.md` | `Documentacion/docs/specs/aprobacion-marcajes.md` | `20413A1CD1C4F2B3D7133A2E20119F51036D47D79B81CBEF945E0F707DE8B4E3` | 16420 |
| `docs\adr\009-configuracion.md` | `Documentacion/docs/adr/009-configuracion.md` | `EDB4BF21591934FA29D868F9774B166E50B521CE3056158794D545ADB78BE6D0` | 35983 |
| `docs\adr\008-reportes.md` | `Documentacion/docs/adr/008-reportes.md` | `DC124100833053EF27B55B859081B09245F1FF184AF50B4045D5089B16BB415B` | 32344 |
| `docs\adr\007-turnos-recurrencia.md` | `Documentacion/docs/adr/007-turnos-recurrencia.md` | `DE85A64997F59E86449F434F0BE627FAB680FC3F57D359658A28C33950E632C6` | 23701 |
| `docs\adr\006-nomina.md` | `Documentacion/docs/adr/006-nomina.md` | `F7E0D5C6DF4DF5F83F626D1B1848A3BCDCA6B1DACECA7227938830E91E2511F2` | 41352 |
| `docs\adr\005-turnos-fase-2.md` | `Documentacion/docs/adr/005-turnos-fase-2.md` | `9A42C32CB3B94A1E8C403D8808071D0F945A022CAD405036243FE090A7D444F9` | 53790 |
| `docs\adr\004-aprobacion-marcajes.md` | `Documentacion/docs/adr/004-aprobacion-marcajes.md` | `1428BC60CA6E0E4D20394D2FF2FB9BC1342C148CFD63813E1BDBAF6F4EE3FC80` | 45779 |
| `docs\adr\003-turnos.md` | `Documentacion/docs/adr/003-turnos.md` | `4E02FEDE75B1F9619E1B1B8F392F227792C3C81CC5E915D35251D12A77C23AD6` | 51200 |
| `docs\adr\002-panel-modular.md` | `Documentacion/docs/adr/002-panel-modular.md` | `D3E24D2A3B22A4F9EB2AE07C41C745710EFB97357444DE9B10A9E91652ED98C8` | 4875 |
| `docs\adr\001-rediseno-visual.md` | `Documentacion/docs/adr/001-rediseno-visual.md` | `0AF1FA151B188E9952706244B56330827ADF6A1C3A71F2572F8C4158DB55D91C` | 29230 |
