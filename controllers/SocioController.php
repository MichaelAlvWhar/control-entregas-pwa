<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/SocioModel.php';

class SocioController {
    
    public function buscar() {
        if (!isset($_GET['criterio']) || empty(trim($_GET['criterio']))) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Debe ingresar un DNI, Código o Nombre de Socio'
            ]);
            return;
        }

        $criterio = trim($_GET['criterio']);
        $model = new SocioModel();
        $socios = $model->buscarSocios($criterio);

        if ($socios && count($socios) > 0) {
            echo json_encode([
                'status' => 'success',
                'data' => $socios
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'No se encontraron socios que coincidan con la búsqueda'
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}

$controller = new SocioController();
$controller->buscar();
?>