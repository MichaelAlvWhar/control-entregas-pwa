<?php
require_once __DIR__ . '/../models/ReporteModel.php';

class ReporteController {

    public function obtenerDashboard() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $model = new ReporteModel();
            $socios = $model->obtenerEstadisticasSocios();
            $campanas = $model->obtenerAvanceCampanas();

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'socios' => $socios,
                    'campanas' => $campanas
                ]
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function obtenerDetalle() {
        header('Content-Type: application/json; charset=utf-8');
        $idActividad = (int)($_GET['idActividad'] ?? 1);
        $estado = $_GET['estado'] ?? 'TODOS';
        $busqueda = trim($_GET['busqueda'] ?? '');
        $pagina = max(1, (int)($_GET['pagina'] ?? 1));
        $porPagina = 50;

        try {
            $model = new ReporteModel();
            $totalRegistros = $model->contarDetalleCampana($idActividad, $estado, $busqueda);
            $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

            if ($pagina > $totalPaginas) {
                $pagina = $totalPaginas;
            }

            $registros = $model->obtenerDetalleCampana($idActividad, $estado, $busqueda, $pagina, $porPagina);

            echo json_encode([
                'status' => 'success',
                'data' => $registros,
                'paginacion' => [
                    'total_registros' => $totalRegistros,
                    'total_paginas' => $totalPaginas,
                    'pagina_actual' => $pagina,
                    'por_pagina' => $porPagina
                ]
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function exportarCSV() {
        $idActividad = (int)($_GET['idActividad'] ?? 1);
        $estado = $_GET['estado'] ?? 'TODOS';
        $busqueda = trim($_GET['busqueda'] ?? '');

        $model = new ReporteModel();
        $registros = $model->obtenerDetalleCampana($idActividad, $estado, $busqueda, 1, null);

        $nombreArchivo = "reporte_campana_{$idActividad}_{$estado}_" . date('Ymd_His') . ".csv";

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$nombreArchivo}\"");

        $salida = fopen('php://output', 'w');
        fprintf($salida, chr(0xEF) . chr(0xBB) . chr(0xBF));

        fputcsv($salida, [
            'Codigo Socio',
            'DNI',
            'Apellidos',
            'Nombres',
            'Condicion Padron',
            'Cantidad Asignada',
            'Cantidad Entregada',
            'Saldo Pendiente',
            'Estado Entrega',
            'Ultima Fecha Entrega'
        ], ';');

        foreach ($registros as $fila) {
            $estadoEntrega = ((int)$fila['SaldoPendiente'] <= 0) ? 'ENTREGADO' : 'PENDIENTE';
            fputcsv($salida, [
                $fila['CodigoSocio'],
                $fila['DNI'],
                $fila['Apellidos'],
                $fila['Nombres'],
                $fila['Condicion'],
                $fila['CantidadAdquirida'],
                $fila['CantidadEntregada'],
                $fila['SaldoPendiente'],
                $estadoEntrega,
                $fila['UltimaEntrega'] ?? 'Sin registro'
            ], ';');
        }

        fclose($salida);
        exit;
    }
}

$controller = new ReporteController();
$accion = $_GET['accion'] ?? 'dashboard';

if ($accion === 'detalle') {
    $controller->obtenerDetalle();
} elseif ($accion === 'exportar') {
    $controller->exportarCSV();
} else {
    $controller->obtenerDashboard();
}
?>