<?php

namespace PHPMaker2021\mandrake;

// Page object
$SincronizarProgress = &$Page;
?>
<?php

namespace PHPMaker2021\mandrake;

header("Content-Type: application/json; charset=utf-8");

$archivo = session_save_path() . "/sync_" . session_id() . ".json";

if (file_exists($archivo)) {
    echo file_get_contents($archivo);
} else {
    echo json_encode([
        "porcentaje" => 0,
        "mensaje" => "Preparando proceso..."
    ], JSON_UNESCAPED_UNICODE);
}

exit;

<?= GetDebugMessage() ?>
