<?php
include "connect.php";

$cliente = intval($_GET["cliente"]);
$tipo_pago = trim($_GET["tipo_pago"]);

// 1. Verificar si el cliente está inactivo
$requiere_auth = "N";
if ($cliente > 0) {
    $sql_cli = "SELECT IFNULL(activo, 'S') AS activo FROM cliente WHERE id = $cliente LIMIT 1;";
    $rs_cli = mysqli_query($link, $sql_cli);
    if ($rs_cli && ($row_cli = mysqli_fetch_array($rs_cli))) {
        if (strtoupper(trim($row_cli["activo"])) === "N") {
            echo "S";
            exit;
        }
    }
}

// 2. Consultamos los días permitidos desde la tabla parametro con el código '095'
$sql_param = "SELECT valor1 FROM parametro WHERE codigo = '095' LIMIT 1;";
$rs_param = mysqli_query($link, $sql_param);

if ($row_param = mysqli_fetch_array($rs_param)) {
    $dias_permitidos = intval($row_param["valor1"]);
} else {
    // Si no existe el parámetro '095', lo insertamos automáticamente con el valor por defecto de 90
    $sql_insert = "INSERT INTO parametro (codigo, descripcion, valor1) VALUES ('095', 'Dias sin uso de abonos para pedir autorizacion', '90');";
    mysqli_query($link, $sql_insert);
    $dias_permitidos = 90;
}

if ($tipo_pago == "RC") {
    $sql = "SELECT a.fecha FROM recarga AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";
    $rs = mysqli_query($link, $sql);
    if ($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);
        if ($dias > $dias_permitidos) { $requiere_auth = "S"; }
    }
} elseif ($tipo_pago == "RD") {
    $sql = "SELECT a.fecha FROM recarga2 AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";
    $rs = mysqli_query($link, $sql);
    if ($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);
        if ($dias > $dias_permitidos) { $requiere_auth = "S"; }
    }
}

echo trim($requiere_auth);
exit;
?>