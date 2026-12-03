/****************************************************************************************/
/****  045 · Obras ↔ ACRINEO: la obra guarda el presupuesto de ACRINEO del que viene  ****/
/****        (botón «Control de obra» de la hoja del presupuesto). Un presupuesto,   ****/
/****        una obra. Si el presupuesto se borra, la obra se queda sin liga.         ****/
/****************************************************************************************/

alter table reg_obras add column if not exists acrineo_presupuesto_id integer
    references acrineo_presupuestos (presupuesto_id) on delete set null;
create unique index if not exists uq_reg_obras_acrineo on reg_obras (acrineo_presupuesto_id)
    where acrineo_presupuesto_id is not null;
