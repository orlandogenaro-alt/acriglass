/****************************************************************************************/
/****  043 · ACRINEO › «Facturas y Easy-Glass»: también se ligan compras de Microsip  ****/
/****        (origen 'Compra Microsip'; cuentan como Comprado, no como facturado).    ****/
/****************************************************************************************/

alter table acrineo_presupuesto_ligados drop constraint if exists acrineo_presupuesto_ligados_origen_check;
alter table acrineo_presupuesto_ligados add constraint acrineo_presupuesto_ligados_origen_check
    check (origen in ('Factura Microsip', 'Pedido Microsip', 'Easy-Glass', 'Compra Microsip'));
