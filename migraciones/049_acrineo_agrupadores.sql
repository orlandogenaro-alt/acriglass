/****************************************************************************************/
/****  049 · ACRINEO › Agrupador 2 y Agrupador 3 del presupuesto (como en Neodata):   ****/
/****        además de Tipo y Agrupador, dos niveles más para clasificar el         ****/
/****        Catálogo de presupuestos (columna, filtro, orden y agrupar).            ****/
/****  Se aplica con: php herramientas/migrar.php --aplicar                          ****/
/****************************************************************************************/

alter table acrineo_presupuestos add column if not exists agrupador2 varchar(60);
alter table acrineo_presupuestos add column if not exists agrupador3 varchar(60);
