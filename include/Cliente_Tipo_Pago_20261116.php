<?php
session_start();

include "connect.php"; 

$cliente = $_REQUEST["cliente"];
$tipo_pago = $_REQUEST["tipo_pago"];
$pagos = $_REQUEST["pagos"];
$moneda = trim($_REQUEST["moneda"]) == "" ? "USD" : $_REQUEST["moneda"];
$pago_divisa = trim($_REQUEST["pago_divisa"]) == "" ? "N" : $_REQUEST["pago_divisa"];
$dsc = $_REQUEST["dsc"];

if($tipo_pago == "RC" || $tipo_pago == "RD" || $tipo_pago == "CS") $puede = $_REQUEST["puede"];
else $puede = "S";

if($puede == "S") {
	if($tipo_pago == "CS" && (strpos($pagos, "|RC|") !== false || strpos($pagos, "|RD|") !== false)) {
		$puede = "N";
	}
	if(($tipo_pago == "RC" || $tipo_pago == "RD") && strpos($pagos, "|CS|") !== false) {
		$puede = "N";
	}
}

$arr = explode(",-,", $pagos);

$total = 0.00;
$abono = 0.00;
$abono2 = 0.00;

$sql = "SELECT tasa FROM tasa_usd
		WHERE moneda = 'USD' ORDER BY id DESC LIMIT 0, 1;"; 
$rs = mysqli_query($link, $sql);
$row = mysqli_fetch_array($rs);
$tasa_cambio = $row["tasa"];

?>
<div class="container-fluid">
	<div class="col-md-7" align="center">
		<table class="table table-condensed">
		<thead>
		  <?php 
		  	if($tipo_pago != "") {
		  		?>
				  <tr>
				    <th class="col-sm-1">Tipo de Pago</th>
				    <?php 
				    if($tipo_pago=="RC") {
				    	echo '<th class="col-sm-2 text-right">Disponible</th>';
				    } 
				    elseif ($tipo_pago=="EF") {
				    	echo '<th class="col-sm-2 text-right"></th>';
				    } 
				    else {
				    	echo '<th class="col-sm-2 text-left">Referencia</th>';
				    }
				    ?>
				    <th class="col-sm-2 text-right">Monto</th>
				    <th class="col-sm-1">Moneda</th>
				    <th class="col-sm-1">&nbsp</th>
				  </tr>
		  		<?php
		  	}
		  ?>
		</thead>
		<tbody>
		  <?php 
		  	if($tipo_pago != "") {
			  	$sql = "SELECT valor2 FROM parametro WHERE codigo = '009' AND valor1 = '$tipo_pago';"; 
				$rs = mysqli_query($link, $sql);
				$row = mysqli_fetch_array($rs);
				$tipo = $row["valor2"];

				?>
				<tr>
					<td class="col-sm-2">
						<input type="hidden" id="tipo_pago" name="tipo_pago" value="<?php echo $tipo_pago; ?>" class="form-control text-left input-sm">
						<input type="text" id="tipo" name="tipoo" value="<?php echo $tipo; ?>" class="form-control text-left input-sm" readonly="yes" size="15">
					</td>
					<td class="col-sm-2">
						<?php 
						switch($tipo_pago) {
						case "RC":
							$sql = "SELECT id, saldo FROM recarga WHERE cliente = $cliente ORDER BY id DESC LIMIT 0, 1;";
							$rs = mysqli_query($link, $sql);
							if($row = mysqli_fetch_array($rs)) {
								$combo = '<input type="hidden" id="referencia" name="referencia" value="' . $row["id"] . '"><input type="text" id="disponible" name="disponible" value="' . number_format($row["saldo"], 2, ".", ",") . '" class="form-control text-right input-sm" size="10" readonly="yes">';
							} 
							else {
								$combo = '<input type="hidden" id="referencia" name="referencia" value=""><input type="text" id="disponible" name="disponible" value="0.00" class="form-control text-right input-sm" size="10" readonly="yes">';
							}
							break;
						case "RD":
							$puede= "S";
							$sql = "SELECT id, saldo FROM recarga2 WHERE cliente = $cliente ORDER BY id DESC LIMIT 0, 1;";
							$rs = mysqli_query($link, $sql);
							if($row = mysqli_fetch_array($rs)) {
								$combo = '<input type="hidden" id="referencia" name="referencia" value="' . $row["id"] . '"><input type="text" id="disponible" name="disponible" value="' . number_format($row["saldo"], 2, ".", ",") . '" class="form-control text-right input-sm" size="10" readonly="yes">';
							} 
							else {
								$combo = '<input type="hidden" id="referencia" name="referencia" value=""><input type="text" id="disponible" name="disponible" value="0.00" class="form-control text-right input-sm" size="10" readonly="yes">';
							}
							break;
						case "EF":
							$combo = '<input type="hidden" id="referencia" name="referencia" value="" class="form-control text-left input-sm" size="10" readonly="yes">';
							break;
						default:
							$combo = '<input type="text" id="referencia" name="referencia" value="" class="form-control text-left input-sm" size="10">';
							break;
						}
						echo $combo;
						?>
					</td>
					<td class="col-sm-2 text-right">
						<input type="number" id="pagar" name="pagar" value="" class="form-control text-right input-sm" size="10">
					</td>
					<td class="col-sm-2">
					  <?php 
						if ($pago_divisa == "S") { 
						  	$sql = "SELECT valor1 FROM parametro WHERE codigo = '006' AND valor2='default';"; 
							$rs = mysqli_query($link, $sql);
							$combo = '<select id="moneda" name="moneda" class="form-control">';
						} 
						else {
							if($tipo_pago == "RC") {
							  	$sql = "SELECT valor1 FROM parametro WHERE codigo = '006' AND valor2='default';"; 
								$rs = mysqli_query($link, $sql);
								$combo = '<select id="moneda" name="moneda" class="form-control">';
							} 
							else {
								if($dsc >= 25)
							  		$sql = "SELECT valor1 FROM parametro WHERE codigo = '006' AND SUBSTRING(valor1, 1, 3) <> 'Bs.';"; 
							  	else 
							  		$sql = "SELECT valor1 FROM parametro WHERE codigo = '006';"; 
								$rs = mysqli_query($link, $sql);
								$combo = '<select id="moneda" name="moneda" class="form-control">';
								$combo .= '<option value=""></option>';
							}
						}
						while($row = mysqli_fetch_array($rs)) {
							$combo .= '<option value="' . $row["valor1"] . '" ' . ($moneda==$row["valor1"] ? 'selected="selected"' : '') . '>' . $row["valor1"] . '</option>';
						}
						$combo .= '</select>';
						echo $combo;
					  ?>
					</td>
					<td>
						<?= ($puede=='S' ? '<a class="btn btn-primary" id="agregar" name="agregar">Agregar</a>' : '<span class="text-danger font-weight-bold">Incompatible</span>') ?>
					</td>
				</tr>
				<?php
		  	}

		  	if(count($arr) > 0) {
		  		?>
				  <tr>
				    <th class="col-sm-2">Tipo de Pago</th>
				    <th class="col-sm-2">Referencia</th>
				    <th class="col-sm-2 text-right">Monto</th>
				    <th class="col-sm-2 text-center">Moneda</th>
				    <th class="col-sm-1">&nbsp</th>
				  </tr>
		  		<?php

			  	foreach ($arr as $key => $value) {
			  		if(trim($value) != "") {
			  			$arr2 = explode("|", $value);	
			  			if(count($arr2) > 2) {
							$sql = "SELECT valor2 FROM parametro WHERE codigo = '009' AND valor1 = '" . $arr2[1] . "';";
							$rs = mysqli_query($link, $sql);
							$row = mysqli_fetch_array($rs);
							$nombre_parametro = ($row && isset($row["valor2"])) ? $row["valor2"] : $arr2[1];
					  		?>
							  <tr>
							    <td class="col-sm-2"><?php echo $nombre_parametro; ?></td>
							    <td class="col-sm-2"><?php echo $arr2[2]; ?></td>
							    <td class="col-sm-2 text-right"><?php echo number_format(floatval($arr2[4]), 2, ".", ","); ?></td>
							    <td class="col-sm-2 text-center"><?php echo $arr2[5]; ?></td>
							    <td class="col-sm-1"><a class="btn btn-primary" onclick="js:EliminarItem('<?php echo $value ?>')">Eliminar</a></td>
							  </tr>
					  		<?php

					  		$monto_moneda = floatval($arr2[4]);
							$sql = "SELECT tasa FROM tasa_usd
									WHERE moneda = '" . $arr2[5] . "' ORDER BY id DESC LIMIT 0, 1;";
							$rs = mysqli_query($link, $sql);
							$row = mysqli_fetch_array($rs);
							$tasa = $row["tasa"];

							$monto_bs = $tasa * $monto_moneda;

					    	$sql = "SELECT tasa FROM tasa_usd
					    			WHERE moneda = 'USD' ORDER BY id DESC LIMIT 0, 1;";
							$rs = mysqli_query($link, $sql);
							$row = mysqli_fetch_array($rs);
					    	$tasa_usd = $row["tasa"];

					    	$monto_usd = $monto_bs / $tasa_usd;

					  		$total += $monto_usd;
					  		if($arr2[1] == "RC") $abono += floatval($arr2[4]);
					  		if($arr2[1] == "RD") $abono2 += floatval($arr2[4]);
			  			}
			  		}
			  	 } 
		  	}
		  ?>
		</tbody>
		</table>
	</div>
</div>

<script type="text/javascript">
	$(document).ready(function() {
		var xMonto = parseFloat($("#monto").val() || $("#x_monto").val() || 0);
		
		if(isNaN(xMonto) || xMonto <= 0) {
			var inputAceptar = $("input[name='a_pagar'], input[id*='A_Pagar'], input[id*='pagar']").first().val();
			xMonto = parseFloat(inputAceptar) || 0;
		}

	    $("#x_pago").val((<?php echo $total ?>).toFixed(2));
	    $("#abono").val(<?php echo $abono ?>);
	    $("#abono2").val(<?php echo $abono2 ?>);

		if(parseFloat($("#x_pago").val() || 0) == 0.00 || xMonto == 0.00 || parseFloat($("#x_pago").val() || 0) < xMonto) { 
			$("#btn-action").prop('disabled', true);
			if($("#xctrl").val() && $("#" + $("#xctrl").val()).length) {
				$("#" + $("#xctrl").val()).css({ 'background-color': 'red', 'color': 'white' });
			}
		}
		else {
			$("#btn-action").prop('disabled', false);
			if($("#xctrl").val() && $("#" + $("#xctrl").val()).length) {
				$("#" + $("#xctrl").val()).css({ 'background-color': 'green', 'color': 'white' });
			}
		}

		if($("#x_saldo_0").length && parseFloat($("#x_saldo_0").val()) == 0.00) {
			$("#btn-action").prop('disabled', false);
			if($("#xctrl").val() && $("#" + $("#xctrl").val()).length) {
				$("#" + $("#xctrl").val()).css({ 'background-color': 'green', 'color': 'white' });
			}
		}

		var xTot = parseFloat($("#x_pago").val() || 0);
		
		if($("#pagar").length) $("#pagar").val((xMonto - xTot).toFixed(2));
		if($("#saldo").length) $("#saldo").val((xMonto - xTot).toFixed(2));

		if($("#xctrl").length && $("#xctrl").val() && $("#" + $("#xctrl").val()).length) {
			$("#" + $("#xctrl").val()).val((xMonto - xTot).toFixed(2));
		}

		if($("#tipo_pago").val() == "RC" && $("#disponible").length && $("#abono").length) {
			var dispVal = $("#disponible").val() ? $("#disponible").val().replace(/,/g,"") : "0";
			var abonoVal = $("#abono").val() ? $("#abono").val().replace(/,/g,"") : "0";
			$("#disponible").val((parseFloat(dispVal) - parseFloat(abonoVal)).toFixed(2));
		}

		if($("#tipo_pago").val() == "RD" && $("#disponible").length && $("#abono2").length) {
			var dispVal2 = $("#disponible").val() ? $("#disponible").val().replace(/,/g,"") : "0";
			var abonoVal2 = $("#abono2").val() ? $("#abono2").val().replace(/,/g,"") : "0";
			$("#disponible").val((parseFloat(dispVal2) - parseFloat(abonoVal2)).toFixed(2));
		}
	});

$("#agregar").click(function() {
	  var tipo_pago = $("#tipo_pago").val();
	  var referencia = $("#referencia").val().trim();
	  var disponible = tipo_pago=="RC" ? $("#disponible").val() : (tipo_pago=="RD" ? $("#disponible").val() : 0);
	  var pagar = parseFloat($("#pagar").val());
	  var moneda = $("#moneda").val();
	  var cliente = "<?php echo $cliente; ?>";
	  var continua = true;
	  var pagosActuales = $("#pagos").val();

	  // Validaciones cruzadas de Cashea (CS) con Abonos (RC / RD)
	  if (tipo_pago == "CS" && (pagosActuales.indexOf("|RC|") !== -1 || pagosActuales.indexOf("|RD|") !== -1)) {
	      alert("Validación: No se puede pagar la inicial con Cashea (CS) si ya se han agregado abonos en USD o Bs. (RC o RD).");
	      return false;
	  }

	  if ((tipo_pago == "RC" || tipo_pago == "RD") && pagosActuales.indexOf("|CS|") !== -1) {
	      alert("Validación: No se puede agregar abonos en USD o Bs. (RC o RD) si ya se ha seleccionado o agregado un pago con Cashea (CS).");
	      return false;
	  }

	  if(tipo_pago == "TC" || tipo_pago == "TD" || tipo_pago == "PM") { 
	  	if(moneda != "Bs.") {
	  		alert("El pago por punto de venta y por pago movil, colocar como unica moneda el Bolivar");
	  		return false;
	  	}
	  }

	  if(tipo_pago == "TC" || tipo_pago == "TD" || tipo_pago == "PM") { 
	  	if(!tieneSoloNumeros(referencia)) {
	  		alert("El NRO de referencia " + referencia + " solo debe tener valores numéricos.");
		  	return false;
	  	}
	  }

	  if(isNaN(pagar)) {
  		alert("El monto no es correcto");
  		return false;
	  }

	  if(tipo_pago == "RC" || tipo_pago == "RD") {
	  	if(pagar > (disponible)) {
	  		alert("El monto es mayor a lo disponible ( USD " + (disponible) + " )");
	  		return false;
	  	}
	  	if($("#saldo").length && pagar > $("#saldo").val()) {
	  		alert("No se puede pagar con abonos un monto superior al saldo del documento");
	  		return false;
	  	}
	  }
	  else {
	  	if(moneda == "") {
	  		alert("Debe seleccionar tipo de moneda");
	  		return false;
	  	}
	  	if(tipo_pago != "EF" && referencia == "") {
	  		alert("Debe colocar un Nro. de Referencia");
	  		return false;
	  	}
	  }

	  if(tipo_pago == "RC" || tipo_pago == "RD") {
	      var requiereAuth = false;
	      $.ajax({
	          url: 'include/validar_dias_recarga.php',
	          type: 'GET',
	          data: { cliente: cliente, tipo_pago: tipo_pago },
	          async: false,
	          success: function(response) {
	              var resTrim = response ? response.trim() : "";
	              if(resTrim === "S") {
	                  requiereAuth = true;
	              }
	          }
	      });

	      if(requiereAuth) {
	          $("#txtCtrl").val(tipo_pago);
	          $("#txtvalor").val(pagar);
	          $('#ventanaModal').modal('show');
	          return false;
	      }
	  }

	  $.ajax({
	      url : 'include/buscar_nro_referencia.php',
	      data : { tipo_pago : tipo_pago, referencia : referencia },
	      async: true,
	      type : 'POST',
	      dataType: "text",
	      success : function(data) {
		      if(referencia.trim() != "") { 
	            if(data == "1") {
	        	    alert("El número de referencia ya existe en los pagos y/o en los abono para este tipo de pago.");
	        	    continua = false;
	            } 
		      }
	      },
	      error : function(xhr, status) {
	          alert('Disculpe, existió un problema');
	      },
	      complete : function(xhr, status) {
		      if(continua) { 
			  	var xPagos = $("#pagos").val().split(",-,");
			  	var xThePay = "|" + tipo_pago + "|" + referencia + "|" + disponible + "|" + pagar + "|" + moneda + "|";
			  	var xExit = true;
			  	for(ii=0; ii<xPagos.length; ii++) {
				  	if(xThePay == xPagos[ii]) {
				  		xExit = false;
				  	}
			  	}
			  	if(xExit) {
					$("#pagos").val($("#pagos").val() + ",-," + "|" + tipo_pago + "|" + referencia + "|" + disponible + "|" + pagar + "|" + moneda + "|");
					$('#x_tipo_pago').val('').trigger('change');
			  	}
		      }
	      }
	  });
	});

	$("#btnAceptarAuth").click(function() {
	    var user = $("#xusername").val();
	    var pass = $("#xpassword").val();

	    $.ajax({
	        url: 'include/Validar_Usuario.php',
	        type: 'POST',
	        data: { usernama: user, password: pass },
	        success: function(res) {
	            if(res.trim() == "S") {
	                $('#ventanaModal').modal('hide');
	                $('.modal-backdrop').remove();
	                $('body').removeClass('modal-open');
	                $("#xpassword").val("");
	                
	                var tipo_pago = $("#tipo_pago").val();
	                var referencia = $("#referencia").length ? $("#referencia").val().trim() : "";
	                var disponible = $("#disponible").length ? $("#disponible").val() : "0";
	                var pagar = parseFloat($("#pagar").val()) || 0;
	                var moneda = $("#moneda").length ? $("#moneda").val() : "";

	                $("#pagos").val($("#pagos").val() + ",-," + "|" + tipo_pago + "|" + referencia + "|" + disponible + "|" + pagar + "|" + moneda + "|");
	                $('#x_tipo_pago').val('').trigger('change');
	            } else {
	                alert("Usuario o Clave de Autorización incorrectos.");
	            }
	        }
	    });
	});

	$("#moneda").change(function() {
		var moneda = $("#moneda").val();
		var tasa_usd = <?php echo $tasa_cambio; ?>;
		var monto = parseFloat($("#x_saldo_0").val() || 0);

		if(moneda.substring(0, 3) == "Bs.") {
			monto = monto * tasa_usd;
			monto = (Math.round(monto * 100) / 100);
			$("#pagar").val((monto).toFixed(2));
		} 
		else $("#pagar").val((monto).toFixed(2));
	});

	function EliminarItem(Item) {
		$("#pagos").val($("#pagos").val().replace(Item, ''));
		$('#x_tipo_pago').val('').trigger('change');
	}

	function tieneSoloNumeros(texto) {
	    const regex = (/^[0-9]+$/);
	    return regex.test(texto);
	}

	function esNumero(valor) {
	  return typeof valor === 'number' && !isNaN(valor);
	}
</script>

<button class="btn btn-default" data-toggle="modal" data-target="#ventanaModal" id="btnClave" style="display:none;"></button>
<div class="modal fade" id="ventanaModal" tabindex="-1" role="dialog" aria-labelledby="tituloVentana" aria-label="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog" role="document">
        <form class="form-horizontal">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="tituloVentana">Clave de Autorizaci&oacute;n</h5>
                </div>
                <div class="modal-body text-center">
                  <div class="form-group">
                    <div class="col-sm-10">
                      <input type="text" class="form-control" id="xusername" name="xusername" size="20" placeholder="Coloque Usuario">
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-sm-10">
                      <input type="password" class="form-control" id="xpassword" name="xpassword" size="20" placeholder="Coloque Password">
                    </div>
                  </div>
                  <input type="hidden" id="txtCtrl" value="">
                  <input type="hidden" id="txtvalor" value="">
                  <input type="hidden" id="txtCtrl2" value="">
                </div>
                <div class="modal-footer">
                    <button class="btn btn-warning" type="button" data-dismiss="modal" id="btnCerrar">
                        Cerrar
                    </button>
                    <button class="btn btn-success" type="button" id="btnAceptarAuth">
                        Aceptar
                    </button>
                </div>
            </div>
        </form>                   
    </div>
</div>

<?php include "connect.php"; ?>