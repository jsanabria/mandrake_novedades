<?php
ob_start(); 
require('../rcs/fpdf.php');

// Datos fijos del emisor
$emisor_nombre = "Junior Sanabria";
$emisor_id     = "C.I: 11.738.902";

// Recibir datos del formulario
$nro_recibo = isset($_POST["nro"]) ? $_POST["nro"] : "001";
$fecha      = date("d/m/Y");
$cliente    = isset($_POST["cliente"]) ? $_POST["cliente"] : "";
$concepto   = isset($_POST["concepto"]) ? $_POST["concepto"] : "";
$monto      = isset($_POST["monto"]) ? $_POST["monto"] : "0.00";

function to_iso($text) {
    return mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
}

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'NOTA DE COBRO', 0, 1, 'C');
        $this->Ln(5);
    }
}

$pdf = new PDF('L', 'mm', 'A5');
$pdf->AddPage();
$pdf->SetMargins(15, 15, 15);

// Marco del documento
$pdf->Rect(10, 10, 190, 128); 

// --- BLOQUE IZQUIERDO: Datos del Emisor ---
$pdf->SetXY(15, 20);
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(0, 6, to_iso($emisor_nombre), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, $emisor_id, 0, 1);

// --- BLOQUE DERECHO: Control ---
$pdf->SetXY(140, 20);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(25, 6, "CONTROL Nro:", 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(30, 6, $nro_recibo, 0, 1);
$pdf->SetX(140);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(25, 6, "FECHA:", 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(30, 6, $fecha, 0, 1);

$pdf->Ln(15);

// --- CUERPO DEL DOCUMENTO ---
$pdf->SetX(15);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(40, 8, "DIRIGIDO A:", 0, 0);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 8, to_iso($cliente), 'B', 1, 'L');

$pdf->Ln(5);
$pdf->SetX(15);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(40, 8, "CONCEPTO:", 0, 0);
$pdf->SetFont('Arial', '', 10);
$pdf->MultiCell(0, 8, to_iso($concepto), 'B', 'L');

$pdf->Ln(5);
$pdf->SetX(15);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(40, 10, "TOTAL A PAGAR:", 0, 0);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 10, "$ " . number_format($monto, 2, ".", ",") . " USD", 1, 0, 'C');
$pdf->SetFont('Arial', 'I', 9);
$pdf->Cell(0, 10, " (Dolares de los Estados Unidos de America)", 0, 1, 'L');

// --- BLOQUE DE FIRMA CON IMAGEN ---
// Ajustamos la imagen de la firma. 
// Nota: La imagen 'firma_junior.png' debe estar en la misma carpeta que este script.
$ruta_firma = 'firma_junior.png';
if (file_exists($ruta_firma)) {
    // Image(ruta, x, y, ancho) - He puesto ancho de 40mm, puedes ajustarlo.
    $pdf->Image($ruta_firma, 80, 95, 40); 
}

$pdf->SetXY(60, 115); // Bajamos un poco la línea para dar espacio a la imagen
$pdf->Cell(80, 0, '', 'T', 1, 'C'); 
$pdf->SetX(60);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(80, 8, to_iso($emisor_nombre), 0, 0, 'C');

if (ob_get_length()) ob_end_clean();
$pdf->Output();
?>