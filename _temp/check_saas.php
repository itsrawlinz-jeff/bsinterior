<?php
$mysqli = new mysqli('localhost', 'root', '', 'bsinterior');
$q1 = $mysqli->query("SELECT id,notice_days,auto_invoice_days,currency FROM tbl_saas_gateway_settings WHERE id=1");
$q2 = $mysqli->query("SELECT id,invoice_no,due_date,status,company_id,amount FROM tbl_saas_billing_invoices ORDER BY id DESC LIMIT 5");
$q3 = $mysqli->query("SELECT id,business_name,expired_date FROM tbl_companies WHERE id=1");
$rows=[];
while($r=$q2->fetch_assoc()){$rows[]=$r;}
print json_encode([
 'settings'=>$q1?$q1->fetch_assoc():null,
 'invoice'=>$rows,
 'company'=>$q3?$q3->fetch_assoc():null
]);
