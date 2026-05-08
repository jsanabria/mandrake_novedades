<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generador de Nota de Cobro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width: 500px;">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Datos de la Nota de Cobro</h5>
            </div>
            <div class="card-body">
                <form action="recibo_cobro_2_sr_tony.php" method="POST" target="_blank">
                    <div class="mb-3">
                        <label class="form-label">Número de Control:</label>
                        <input type="text" name="nro" class="form-control" value="<?php echo date('Ymd-01'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Cliente / Empresa:</label>
                        <input type="text" name="cliente" class="form-control" placeholder="Ej. Droguería Pharma C.A." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Concepto del Servicio:</label>
                        <textarea name="concepto" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Monto en USD:</label>
                        <input type="number" step="0.01" name="monto" class="form-control" placeholder="0.00" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100">Generar Documento</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>