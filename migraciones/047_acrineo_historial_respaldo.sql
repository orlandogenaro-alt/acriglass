/****************************************************************************************/
/****  047 · ACRINEO › Restablecer partidas eliminadas desde la Bitácora de cambios.  ****/
/****        Al eliminar una partida se guarda en su renglón de la bitácora una      ****/
/****        copia (JSON) de la partida, sus subpartidas y sus conceptos; el botón   ****/
/****        «Restablecer» la vuelve a poner. Se anota quién y cuándo la restableció ****/
/****        para no hacerlo dos veces.                                              ****/
/****************************************************************************************/

alter table acrineo_presupuesto_historial add column if not exists respaldo         jsonb;
alter table acrineo_presupuesto_historial add column if not exists restablecido_en  timestamptz;
alter table acrineo_presupuesto_historial add column if not exists restablecido_por varchar(50);
