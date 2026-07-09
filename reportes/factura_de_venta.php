<?php
session_start();

// -----------------------------------------------------------------------
// Este archivo es solo un puente hacia el motor de impresión fiscal.
// El generador de PDF que existía aquí antes (clase PDF con FPDF, cabecera,
// detalle de items, EndReport, etc.) quedó reemplazado por la integración
// con la impresora fiscal y ya no se usa. Se eliminó para no confundir a
// futuro a quien abra este archivo pensando que todavía genera el PDF.
//
// Si en algún momento se necesita volver a un PDF por esta vía, hay que
// recuperar esa lógica del historial de versiones, no reescribirla aquí.
// -----------------------------------------------------------------------

$id = isset($_REQUEST["id"]) ? $_REQUEST["id"] : "0";
$username = isset($_REQUEST["username"]) ? $_REQUEST["username"] : "";

header("Location: factura_fiscal.php?id=" . urlencode($id) . "&username=" . urlencode($username));
exit();