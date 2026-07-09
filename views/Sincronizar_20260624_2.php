<?php

namespace PHPMaker2021\mandrake;

// Page object
$Sincronizar = &$Page;
?>
<?php
// echo "ES " . getcwd();
// echo dirname ( __FILE__ );

echo '
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h5 class="card-title">Sincronizando información...</h5>

        <div class="progress mb-2" style="height: 28px;">
            <div id="barraSync"
                 class="progress-bar progress-bar-striped progress-bar-animated bg-success"
                 role="progressbar"
                 style="width: 0%;">
                0%
            </div>
        </div>

        <div id="mensajeSync" class="text-muted">
            Preparando proceso...
        </div>
    </div>
</div>
';

@ob_flush();
@flush();

$sql = "SELECT valor1 AS url, valor2 AS db, valor4 as ruta_backup FROM parametro WHERE codigo = '048';";
$url = "";
$dbName = "";
if($row = ExecuteRow($sql)) { 
	$url = $row["url"];
	$dbName = $row["db"];
	$ruta = $row["ruta_backup"];
	$sw = true;
}
else {
	echo '<div class="alert alert-danger">
  			<strong>Faltan datos de la tabla par&aacute;metros! (CODIGO 048)</strong> ... para definir ruta de webservices del servidor para bajar la data (valor1), c&oacute;digo de tienda (valor2) en el programa administrativo y carpeta local para alojar los backups (valor4). 
  		</div>';
  	$sw = false;
}

if($sw) {
    @ini_set('zlib.output_compression', false);
    @ini_set('implicit_flush', true);
    ob_implicit_flush(true);

    function ProgresoSync($porcentaje, $mensaje = "")
    {
        $porcentaje = intval($porcentaje);

        echo "
        <script>
            var barra = document.getElementById('barraSync');
            var mensaje = document.getElementById('mensajeSync');

            if (barra) {
                barra.style.width = '{$porcentaje}%';
                barra.innerHTML = '{$porcentaje}%';
            }

            if (mensaje) {
                mensaje.innerHTML = " . json_encode($mensaje) . ";
            }
        </script>
        ";

        echo str_repeat(" ", 4096);

        @ob_flush();
        @flush();
    }

    ProgresoSync(5, "Realizando respaldo de base de datos...");
	// 1) Backup de la base de datos antes de proceso
	include("include/connect.php");
	$path = $ruta . $dbName . '_' . $strcon . '_' . date("YmdHis") . '.sql'; // /Ruta/Hacia/archivo_dump.SQL
	$command='mysqldump --user=' . $user . ' --password=' . $password . ' ' . $strcon . ' > ' . $path . ''; 
	exec($command);

	echo '<div class="alert alert-success">
	  			La base de datos <b>' . $strcon .'</b> se ha respaldado correctamente... en dispositivo ' . $path . '<br>
	  	</div>';


	ProgresoSync(15, "Descargando tasa del servidor...");
	$tasa_json = file_get_contents("$url/wssync_servidor/syncAPI.php?user=365&dbName=$dbName&app=tasa");

	$decoded_json = json_decode($tasa_json, true);
	$tasa = $decoded_json["listaTasa"];

	foreach ($tasa as $key => $value) {
		$moneda = $value["moneda"];
		$tasa = $value["tasa"];
		$fecha = $value["fecha"];
		$hora = $value["hora"];

		$sql = "INSERT INTO 
					tasa_usd 
				SET 
					moneda = \"$moneda\", 
					tasa = \"$tasa\", 
					fecha = \"$fecha\", 
					hora = \"$hora\";"; 
		Execute($sql); 
		// echo "$sql <br>";
	}

	ProgresoSync(30, "Descargando artículos...");
	// Descargo los artículos y los actalizo
	$articulo_json = file_get_contents("$url/wssync_servidor/syncAPI.php?user=365&dbName=$dbName&app=articulo");

	$decoded_json = json_decode($articulo_json, true);
	$articulo = $decoded_json["listaArticulos"];

	$totalArticulos = count($articulo);
	$contadorArticulos = 0;
	foreach ($articulo as $key => $value) {
		$contadorArticulos++;
		
		$id = $value["id"];
		$codigo = $value["codigo"];
		$nombre_comercial = str_replace('"', '\"', $value["nombre_comercial"]);
		$principio_activo = str_replace('"', '\"', $value["principio_activo"]);
		$presentacion = str_replace('"', '\"', $value["presentacion"]);
		$fabricante = $value["fabricante"];
		$codigo_de_barra = str_replace('"', '\"', $value["codigo_de_barra"]);
		$ultimo_costo = floatval($value["ultimo_costo"]);
		$alicuota = $value["alicuota"];
		$articulo_inventario = $value["articulo_inventario"];
		$codigo_ims = str_replace('"', '\"', $value["codigo_ims"]);
		$activo = $value["activo"];
		$precio = floatval($value["precio"]);
		$precio2 = floatval($value["precio2"] ?? 0.00);
		$descuento = floatval($value["descuento"]);
		$puntos_ventas = floatval($value["puntos_ventas"]);
		$puntos_premio = floatval($value["puntos_premio"]);

		$sql = "SELECT id, sincroniza FROM articulo WHERE codigo_ims = '$codigo_ims'";

		if($row = ExecuteRow($sql)) {
			if($row["sincroniza"] == "S") {
				$sql = "UPDATE 
						articulo
					SET 
						codigo = \"$codigo\", 
						nombre_comercial = \"$nombre_comercial\", 
						principio_activo = \"$principio_activo\", 
						presentacion = \"$presentacion\", 
						fabricante = $fabricante, 
						codigo_de_barra = \"$codigo_de_barra\", 
						ultimo_costo = $ultimo_costo, 
						alicuota = \"$alicuota\", 
						articulo_inventario = \"$articulo_inventario\", 
						codigo_ims = \"$codigo_ims\", 
						activo = \"$activo\", 
						precio = $precio,
						precio2 = $precio2,
						descuento = $descuento,
						puntos_ventas = $puntos_ventas,
						puntos_premio = $puntos_premio 
					WHERE id = " . $row["id"] . ";";
				$art100 = $row["id"];
				Execute($sql);
			}
		}
		else { 
			$sql = "INSERT INTO 
						articulo
					SET 
						id = NULL, 
						codigo = \"$codigo\", 
						nombre_comercial = \"$nombre_comercial\", 
						principio_activo = \"$principio_activo\", 
						presentacion = \"$presentacion\", 
						fabricante = $fabricante, 
						codigo_de_barra = \"$codigo_de_barra\", 
						ultimo_costo = $ultimo_costo, 
						alicuota = \"$alicuota\", 
						articulo_inventario = \"$articulo_inventario\", 
						codigo_ims = \"$codigo_ims\", 
						activo = \"$activo\", 
						precio = $precio,
						precio2 = $precio2,
						descuento = $descuento,
						puntos_ventas = $puntos_ventas,
						puntos_premio = $puntos_premio;";
			Execute($sql);
			$sql = "SELECT LAST_INSERT_ID();";
			$art100 = intval(ExecuteScalar($sql));
		}

		if ($contadorArticulos % 50 == 0) {
        	$porcentaje = 30 + intval(($contadorArticulos / $totalArticulos) * 30);
        	ProgresoSync($porcentaje, "Sincronizando artículos $contadorArticulos de $totalArticulos...");
        }
	}

	ProgresoSync(65, "Sincronizando fotos de artículos...");
    ////////////////
    /****** Sincronizo fotos de artículos ********/

    echo '<div class="alert alert-info">
            Iniciando sincronización de fotos de artículos...
          </div>';

    $fotos_json = file_get_contents("$url/wssync_servidor/syncFotosAPI.php?user=365&dbName=$dbName&app=manifest");

    $decoded_json = json_decode($fotos_json, true);

    if (!$decoded_json || !isset($decoded_json["success"]) || !$decoded_json["success"]) {
        echo '<div class="alert alert-warning">
                No se pudo obtener el manifiesto de fotos desde el servidor.
              </div>';
    } else {

        $listaFotos = $decoded_json["listaFotos"];

        $totalFotos = count($listaFotos);
        $fotosActualizadas = 0;
        $fotosSinCambios = 0;
        $fotosNoEncontradas = 0;

        $contadorFotos = 0;

        foreach ($listaFotos as $key => $value) {
        	$contadorFotos++;

            $codigo_ims = str_replace("'", "\\'", $value["codigo_ims"]);
            $foto2_hash_servidor = $value["foto2_hash"];
            $foto2_tipo = str_replace("'", "\\'", $value["foto2_tipo"]);
            $foto2_nombre = str_replace("'", "\\'", $value["foto2_nombre"]);
            $foto2_size = intval($value["foto2_size"]);
            $foto2_updated_at = $value["foto2_updated_at"];

            $sql = "SELECT id, foto2_hash 
                    FROM articulo 
                    WHERE codigo_ims = '$codigo_ims' 
                    LIMIT 1";

            if ($row = ExecuteRow($sql)) {

                $idArticulo = intval($row["id"]);
                $foto2_hash_local = $row["foto2_hash"];

                if ($foto2_hash_local != $foto2_hash_servidor) {

                    $urlImagen = "$url/wssync_servidor/syncFotosAPI.php?user=365&dbName=$dbName&app=image&codigo_ims=" . urlencode($codigo_ims);

                    $imagenBinaria = file_get_contents($urlImagen);

                    if ($imagenBinaria !== false && strlen($imagenBinaria) > 0) {

                        $imagenBinaria = AdjustSql($imagenBinaria);

                        $sql = "UPDATE articulo
                                SET 
                                    foto2 = '$imagenBinaria',
                                    foto2_tipo = '$foto2_tipo',
                                    foto2_nombre = '$foto2_nombre',
                                    foto2_size = $foto2_size,
                                    foto2_hash = '$foto2_hash_servidor',
                                    foto2_updated_at = '$foto2_updated_at'
                                WHERE id = $idArticulo";

                        Execute($sql);

                        $fotosActualizadas++;

                    } else {
                        $fotosNoEncontradas++;
                    }

                } else {
                    $fotosSinCambios++;
                }

            } else {
                $fotosNoEncontradas++;
            }

            if ($contadorFotos % 10 == 0) {
        		$porcentaje = 65 + intval(($contadorFotos / $totalFotos) * 25);
        		ProgresoSync($porcentaje, "Sincronizando fotos $contadorFotos de $totalFotos...");
        	}
        }

        echo '<div class="alert alert-success">
                Sincronización de fotos finalizada.<br>
                Total revisadas: <b>' . $totalFotos . '</b><br>
                Actualizadas: <b>' . $fotosActualizadas . '</b><br>
                Sin cambios: <b>' . $fotosSinCambios . '</b><br>
                No encontradas/locales sin artículo: <b>' . $fotosNoEncontradas . '</b>
              </div>';
    }
    ////////////////


    ProgresoSync(92, "Recalculando tarifas...");
	/****** Sincronizo los articulos en las tarifas ********/
	$sql = "TRUNCATE TABLE tarifa_articulo;";
	Execute($sql);

	$sql = "SELECT id FROM tarifa WHERE activo = 'S';";
	$rows = ExecuteRows($sql);
	foreach ($rows as $key => $value) { 
		$sql = "INSERT INTO tarifa_articulo
				(id, tarifa, fabricante, articulo, precio, precio2)
			SELECT 
				NULL, " . $value["id"] . " AS tarifa, a.fabricante, a.id AS articulo, a.precio, a.precio2 
			FROM 
				articulo AS a 
				LEFT OUTER JOIN tarifa_articulo AS b ON b.articulo = a.id
				AND b.tarifa = " . $value["id"] . " 
			WHERE 
				b.articulo IS NULL AND a.activo = 'S';"; 
		Execute($sql);
	}


	/**** Actualizo los Precios en Todas las Tarifas ****/
	$sql = "SELECT id FROM tarifa WHERE patron = 'S' LIMIT 0,1";
	$patron = ExecuteScalar($sql);
	
	$sql = "SELECT id, porcentaje FROM tarifa WHERE patron <> 'S' AND activo = 'S';";
	$rows = ExecuteRows($sql);
	foreach ($rows as $key => $value) { 
		$id = $value["id"];
		$porc = floatval($value["porcentaje"]);

		$sql = "UPDATE 
					tarifa_articulo AS a 
					JOIN 
					(SELECT fabricante, articulo, precio, precio2 FROM tarifa_articulo
						WHERE tarifa = $patron) AS b 
					ON b.fabricante = a.fabricante AND b.articulo = a.articulo 
				SET 
					a.precio = ROUND((b.precio + (b.precio * ($porc/100))), 2),
					a.precio2 = ROUND((b.precio2 + (b.precio2 * ($porc/100))), 2)
				WHERE a.tarifa = $id;";
		Execute($sql);
	}

	$nota = urlencode("SE BAJA ACTUALIZACION DE COSTO Y PRECIO DE ARICULOS. SE RECALCULAN LAS TARIFA.");
	$usuario = "";
	$sql = "SELECT nombre FROM usuario WHERE username = '" . CurrentUserName() . "';";
	if($row = ExecuteRow($sql)) $usuario = urlencode($row["nombre"]);
	else $usuario = CurrentUserName();

	$url = "$url/wssync_servidor/syncAPI.php?user=365&dbName=$dbName&app=bitacora&_nota=$nota&usuario=$usuario";
	$bitacora_json = file_get_contents($url);

	$decoded_json = json_decode($bitacora_json, true);
	$bitacora = $decoded_json["listaBitacora"];

	ProgresoSync(100, "Proceso de sincronización finalizado correctamente.");
	echo '<div class="alert alert-success">
  			<strong>Proceso de sincronizaci&oacute;n finalizado!</strong> ' . $bitacora[0] . '...
  		</div>';
}
///////////////////////////////

?>


<?= GetDebugMessage() ?>
