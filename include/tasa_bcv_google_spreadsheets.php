<?php
include 'connect.php'; // Tu archivo de conexión con la variable $link

$accion = $_GET['accion'] ?? '';

// --- FUNCIÓN PARA TRAER DE GOOGLE --- La reemplazo por esta que hace scraping de la página del BCV]
/*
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
*/

function obtenerDeGoogle() {
    // Definimos el archivo local donde se guardará la tasa del día
    $archivoCache = __DIR__ . '/tasa_bcv_cache.txt';
    $hoy = date('Y-m-d');

    // 1. INTENTAR LEER DESDE EL ARCHIVO LOCAL (Evita consultas repetitivas al BCV)
    if (file_exists($archivoCache)) {
        $contenido = file_get_contents($archivoCache);
        // Evitamos fallos si el archivo está vacío o corrupto usando una verificación previa
        if (strpos($contenido, '|') !== false) {
            list($fechaGuardada, $tasaGuardada) = explode('|', $contenido);
            if ($fechaGuardada === $hoy && is_numeric($tasaGuardada)) {
                return (float)$tasaGuardada;
            }
        }
    }

    // 2. SI NO HAY CACHÉ DE HOY, CONSULTAMOS AL BCV (Ocurre solo una vez al día)
    $url = "https://www.bcv.org.ve";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Límite de 10 segundos para que no cuelgue tu sistema
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    $html = curl_exec($ch);
    curl_close($ch);

    // Si el portal del BCV no responde, usamos la última tasa guardada para que el sistema no se detenga
    if (!$html) {
        return file_exists($archivoCache) ? (float)explode('|', file_get_contents($archivoCache))[1] : false;
    }

    // 3. PROCESAR EL HTML DEL PORTAL
    $dom = new DOMDocument();
    // Usamos el modificador @ para silenciar advertencias de HTML5 mal estructurado en el BCV
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    // Ubicación exacta del valor del dólar en la página oficial
    $nodes = $xpath->query("//div[@id='dolar']//strong");

    if ($nodes->length > 0) {
        $tasaRaw = trim($nodes->item(0)->nodeValue);
        
        // Mantener tu limpieza de formato regional (Vzla Locale)
        $tasa = str_replace(' ', '', $tasaRaw);
        $tasa = str_replace('.', '', $tasa);  // Quitar puntos de miles
        $tasa = str_replace(',', '.', $tasa); // Convertir coma en punto decimal para la BD
        
        if (is_numeric($tasa)) {
            // Guardamos la tasa con la fecha actual para las siguientes consultas del día
            file_put_contents($archivoCache, $hoy . '|' . $tasa);
            return (float)$tasa;
        }
    }

    // Plan de rescate final: si cambió la estructura web del BCV, usamos lo último que tengamos registrado
    if (file_exists($archivoCache)) {
        $partes = explode('|', file_get_contents($archivoCache));
        return isset($partes[1]) ? (float)$partes[1] : false;
    }

    return false;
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