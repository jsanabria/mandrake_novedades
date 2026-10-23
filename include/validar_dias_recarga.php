<?php
include "connect.php";

$cliente = intval($_GET["cliente"]);
$tipo_pago = trim($_GET["tipo_pago"]);
$dias_permitidos = 90;
$requiere_auth = "N";

if($tipo_pago == "RC") {
    $sql = "SELECT a.fecha FROM recarga AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";
    $rs = mysqli_query($link, $sql);
    if($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);
        if($dias > $dias_permitidos) { $requiere_auth = "S"; }
    }
} elseif($tipo_pago == "RD") {
    $sql = "SELECT a.fecha FROM recarga2 AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";
    $rs = mysqli_query($link, $sql);
    if($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);
        if($dias > $dias_permitidos) { $requiere_auth = "S"; }
    }
}

echo trim($requiere_auth);
exit;
?>