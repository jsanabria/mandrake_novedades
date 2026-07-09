<?php
include 'connect.php'; // Tu archivo de conexión con la variable $link

$accion = $_GET['accion'] ?? '';

// --- FUNCIÓN PARA TRAER DE GOOGLE ---
function obtenerDeGoogle() {
    $url = "https://docs.google.com/spreadsheets/d/e/2PACX-1vT9rn7wA3dLKc_beW2-4b0XSuE49IyIZ7p4fz_iz87Oq4HSyPO71qusG084h7FD59kLNusMzNuSoXwD/pub?gid=0&single=true&output=csv";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $csv = curl_exec($ch);
    curl_close($ch);

    // Limpieza de formato regional (Vzla Locale)
    $tasa = trim(str_replace(['"', "'"], '', $csv));
    $tasa = str_replace(',', '.', $tasa); // Asegurar punto decimal para BD
    return is_numeric($tasa) ? (float)$tasa : false;
}

// --- LÓGICA DE ACCIONES ---
if ($accion == "consultar") {
    $tasa = obtenerDeGoogle();
    if ($tasa) {
        $fecha = date('Y-m-d');
        echo "<h4>Tasa Actual: <b>" . number_format($tasa, 2, ',', '.') . " Bs.</b></h4>";
        echo "<p>Fecha: " . date('d/m/Y') . "</p>";
        echo "<button class='btn btn-success' onclick='registrarTasa($tasa, \"$fecha\")'>Confirmar y Registrar</button>";
    } else {
        echo "<p class='text-danger'>Error al obtener datos del Sheet.</p>";
    }
}

if ($accion == "registrar") {
    $tasa = $_POST['tasa'] ?? 0;
    $fecha = $_POST['fecha'] ?? date('Y-m-d');
    $moneda = 'USD';

    // Preparar el INSERT
    $query = "INSERT INTO tasa_usd (id, moneda, tasa, fecha, hora) VALUES (NULL, ?, ?, ?, NOW())";
    
    if ($stmt = mysqli_prepare($link, $query)) {
        // "sds" -> string (moneda), double (tasa), string (fecha)
        mysqli_stmt_bind_param($stmt, "sds", $moneda, $tasa, $fecha);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "Registro exitoso en la tabla tasa_usd.";
        } else {
            echo "Error al ejecutar: " . mysqli_error($link);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo "Error en la preparación: " . mysqli_error($link);
    }
}
?>