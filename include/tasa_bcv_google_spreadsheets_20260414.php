<?php

function obtenerTasaGoogleSheet() {
    $google_csv_url = "https://docs.google.com/spreadsheets/d/e/2PACX-1vT9rn7wA3dLKc_beW2-4b0XSuE49IyIZ7p4fz_iz87Oq4HSyPO71qusG084h7FD59kLNusMzNuSoXwD/pub?gid=0&single=true&output=csv";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $google_csv_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        // 1. Convertir comas a puntos para estandarizar
        $data = str_replace(',', '.', $response);

        // 2. Extraer solo el número usando una expresión regular
        // Esto ignora encabezados, errores de texto o símbolos extraños
        if (preg_match('/(\d+\.\d+|\d+)/', $data, $matches)) {
            $tasa = $matches[1];
            
            return [
                "tasa" => (float)$tasa,
                "fuente" => "Google Proxy (Filtrado)",
                "fecha" => date('d-m-Y H:i:s')
            ];
        }
    }
    return false;
}

$resultado = obtenerTasaGoogleSheet();

if ($resultado) {
    echo "### Tasa Obtenida ###\n";
    echo "Valor: " . $resultado['tasa'] . " Bs.\n";
    echo "Fecha: " . $resultado['fecha'] . "\n";
} else {
    echo "Error: Google Sheets devolvió un dato no numérico (posiblemente #N/A o Loading).";
}