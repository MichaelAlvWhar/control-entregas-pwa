<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../models/ActividadModel.php';

class ActividadController {

    public function consultarDerecho() {
        if (!isset($_GET['idActividad']) || !isset($_GET['idAsociado'])) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Faltan parámetros requeridos'
            ]);
            return;
        }

        $idActividad = $_GET['idActividad'];
        $idAsociado = $_GET['idAsociado'];

        $model = new ActividadModel();
        $derecho = $model->obtenerDerechosSocio($idActividad, $idAsociado);

        if ($derecho) {
            echo json_encode([
                'status' => 'success',
                'data' => $derecho
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'El socio no tiene asignados beneficios para esta campaña'
            ]);
        }
    }
}

$controller = new ActividadController();
$controller->consultarDerecho();
?>