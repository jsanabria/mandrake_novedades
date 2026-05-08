<?php 
session_start();
include "connect.php";

// Recibimos los parámetros
$usernama = $_REQUEST["usernama"]; 
$password = $_REQUEST["password"]; 
$contexto = isset($_REQUEST["contexto"]) ? $_REQUEST["contexto"] : ""; // Nueva variable

// Variables para auditoría de precios (con valores por defecto si no vienen)
$nota_entrega = isset($_REQUEST["nota_entrega"]) ? $_REQUEST["nota_entrega"] : "N/A";
$articulo_id = isset($_REQUEST["articulo"]) ? $_REQUEST["articulo"] : 0;
$usercaja = isset($_REQUEST["usercaja"]) ? $_REQUEST["usercaja"] : "SISTEMA";
$cliente_id = isset($_REQUEST["cliente"]) ? $_REQUEST["cliente"] : 0;

$resp = "N"; // Por defecto no autorizado

// 1. VALIDACIÓN BÁSICA DE USUARIO Y PASSWORD
$sql_user = "SELECT id FROM usuario WHERE username = '$usernama' AND password = '$password'"; 
$rs_user = mysqli_query($link, $sql_user);

if($row_u = mysqli_fetch_array($rs_user)) {
    // 2. VALIDACIÓN DE PERMISO EN TABLA PARAMETRO (Código 045)
    $sql_permiso = "SELECT valor1 FROM parametro WHERE codigo = '045' AND RTRIM(valor1) = '$usernama'";
    $rs_p = mysqli_query($link, $sql_permiso);
    
    if(mysqli_num_rows($rs_p) > 0) {
        $resp = "S"; // Usuario existe y tiene permiso nivel 045
    }
}

// 3. LÓGICA SEGÚN EL CONTEXTO
if ($contexto == "TASA_ADD") {
    // Si la autorización es para la Tasa, guardamos la sesión para PHPMaker
    if ($resp == "S") {
        $_SESSION["AUTORIZADO_TASA"] = true;
        unset($_SESSION["PEDIR_CLAVE_TASA"]);
    }
    
    // Auditoría específica para Tasa
    $log_sql = "INSERT INTO audittrail (datetime, script, user, `action`, `table`, `field`) 
                VALUES (NOW(), 'AUTORIZACION TASA USD', '$usernama', 'ACCESO A TASA_ADD', 'tasa_usd', 'AUTORIZADO: $resp')";
    mysqli_query($link, $log_sql);
} 
else {
    // Lógica original para artículos/precios
    $articulo_nom = " *** APLICA DESCUENTO *** ";
    if ($articulo_id > 0) {
        $rs_art = mysqli_query($link, "SELECT principio_activo FROM articulo WHERE id = $articulo_id");
        if($row_a = mysqli_fetch_array($rs_art)) $articulo_nom = $row_a["principio_activo"];
    }

    if($articulo_nom == "" && $contexto != "TASA_ADD") $resp = "N";

    $log_sql = "INSERT INTO audittrail (datetime, script, user, `action`, `table`, `field`) 
                VALUES (NOW(), 'SOLICITAR AUTORIZACION PRECIO', '$usernama', 'NOTA: $nota_entrega', 'ARTICULO: $articulo_nom', 'CAJA: $usercaja | RESP: $resp')";
    mysqli_query($link, $log_sql);
}

// Retornamos 'S' para éxito (tu JS espera 'Y' o 'S', ajusta el JS si es necesario)
// En el código anterior usamos 'Y' en el JS, aquí enviamos 'S' para ser consistente con tu script original.
echo $resp; 
?>
