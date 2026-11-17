<?php
include "connect.php";

$cliente = intval($_GET["cliente"]);
$tipo_pago = trim($_GET["tipo_pago"]);

// Consultamos los días permitidos desde la tabla parametro con el código '090'
$sql_param = "SELECT valor1 FROM parametro WHERE codigo = '090' LIMIT 1;";
$rs_param = mysqli_query($link, $sql_param);

if($row_param = mysqli_fetch_array($rs_param)) {
    $dias_permitidos = intval($row_param["valor1"]);
} else {
    // Si no existe el parámetro '090', lo insertamos automáticamente con el valor por defecto de 90
    $sql_insert = "INSERT INTO parametro (codigo, descripcion, valor1) VALUES ('090', 'Dias sin uso de abonos para pedir autorizacion', '90');";
    mysqli_query($link, $sql_insert);
    $dias_permitidos = 90; 
}

$requiere_auth = "N";

if($tipo_pago == "RC") {
    $sql = "SELECT a.fecha FROM recarga AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";[cite: 5]
    $rs = mysqli_query($link, $sql);
    if($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);[cite: 5]
        if($dias > $dias_permitidos) { $requiere_auth = "S"; }[cite: 5]
    }
} elseif($tipo_pago == "RD") {
    $sql = "SELECT a.fecha FROM recarga2 AS a WHERE a.cliente = $cliente ORDER BY a.id DESC LIMIT 1;";[cite: 5]
    $rs = mysqli_query($link, $sql);
    if($row = mysqli_fetch_array($rs)) {
        $dias = (strtotime(date("Y-m-d")) - strtotime($row["fecha"])) / (60 * 60 * 24);[cite: 5]
        if($dias > $dias_permitidos) { $requiere_auth = "S"; }[cite: 5]
    }
}

echo trim($requiere_auth);[cite: 5]
exit;[cite: 5]
?>