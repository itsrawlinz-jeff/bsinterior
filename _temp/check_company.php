<?php
$mysqli = new mysqli('localhost', 'root', '', 'bsinterior');
if ($mysqli->connect_errno) {
    echo $mysqli->connect_error;
    exit(1);
}
$res = $mysqli->query("SELECT id,business_name,expired_date FROM tbl_companies WHERE id=1");
$row = $res ? $res->fetch_assoc() : null;
echo json_encode($row);
