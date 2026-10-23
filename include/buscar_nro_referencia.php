<?php 
include "connect.php";

$tipo_pago = $_REQUEST["tipo_pago"];
$referencia = $_REQUEST["referencia"];

$sql = "SELECT metodo_pago, referencia
		FROM (
		    -- Traemos los de cobros (todos suman porque no tienen reverso)
		    SELECT metodo_pago, referencia, 1 as activo FROM cobros_cliente_detalle WHERE metodo_pago = '$tipo_pago'
		    UNION ALL
		    -- Traemos los de recarga (si reverso es 'N' suma 1, si es 'S' resta 1)
		    SELECT metodo_pago, referencia, CASE WHEN reverso = 'N' THEN 1 WHEN reverso = 'S' THEN -1 ELSE 0 END as activo 
		    FROM recarga 
		    WHERE metodo_pago = '$tipo_pago'
		) as total_movimientos
		WHERE referencia = '$referencia'
		GROUP BY metodo_pago, referencia
		HAVING SUM(activo) > 0;";

$rs = mysqli_query($link, $sql);

if($row = mysqli_fetch_array($rs)) $out = "1";
else $out = "0";

echo $out;
?>
