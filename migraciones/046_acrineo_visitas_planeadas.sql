/****************************************************************************************/
/****  046 · ACRINEO › Resumen del presupuesto: cuántas visitas a la obra se          ****/
/****        planean (medir, instalar, revisar…). Las reales se cuentan en la        ****/
/****        Bitácora de la obra ligada (notas de tipo «Visita»).                    ****/
/****************************************************************************************/

alter table acrineo_presupuestos add column if not exists visitas_planeadas integer
    check (visitas_planeadas is null or visitas_planeadas between 0 and 9999);
