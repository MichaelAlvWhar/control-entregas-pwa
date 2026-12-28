<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/EntregaModel.php';

class EntregaController {

    public function listarCampanas() {
        try {
            $db = new Database();
            $conn = $db->connect();
            $stmt = $conn->query("SELECT IdActividad, CodigoActividad, NombreActividad, Estado FROM ACTIVIDAD ORDER BY (Estado = 'ACTIVO') DESC, IdActividad ASC");
            $campanas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $campanas], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error al cargar campañas: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function consultarSaldo() {
        if (!isset($_GET['idActividad']) || !isset($_GET['idAsociado'])) {
            echo json_encode(['status' => 'error', 'message' => 'Parámetros incompletos'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $idActividad = $_GET['idActividad'];
        $idAsociado = $_GET['idAsociado'];

        try {
            $db = new Database();
            $conn = $db->connect();

            $stmt = $conn->prepare("SELECT IdAdquisicion, CantidadAdquirida FROM ADQUISICION_ACTIVIDAD WHERE IdActividad = :act AND IdAsociado = :aso");
            $stmt->execute([':act' => $idActividad, ':aso' => $idAsociado]);
            $adquisicion = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$adquisicion) {
                echo json_encode(['status' => 'error', 'message' => 'El socio seleccionado no tiene derecho asignado en esta campaña.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $entregaModel = new EntregaModel();
            $totalEntregado = $entregaModel->obtenerTotalEntregado($adquisicion['IdAdquisicion']);
            $historial = $entregaModel->obtenerHistorialEntregas($adquisicion['IdAdquisicion']);

            $cantidadAdquirida = (int)$adquisicion['CantidadAdquirida'];
            $saldoPendiente = $cantidadAdquirida - $totalEntregado;

            echo json_encode([
                'status' => 'success',
                'data' => [
                    'idAdquisicion' => $adquisicion['IdAdquisicion'],
                    'cantidadAdquirida' => $cantidadAdquirida,
                    'totalEntregado' => $totalEntregado,
                    'saldoPendiente' => $saldoPendiente,
                    'historial' => $historial ? $historial : []
                ]
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error de conexión: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function procesarEntrega() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['idAdquisicion']) || !isset($data['cantidad'])) {
            echo json_encode(['status' => 'error', 'message' => 'Datos incompletos'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $idAdquisicion = (int)$data['idAdquisicion'];
        $cantidad = (int)$data['cantidad'];

        if ($cantidad <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'La cantidad a entregar debe ser mayor a 0.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $db = new Database();
            $conn = $db->connect();

            $conn->beginTransaction();

            // Validar estado del socio, de la campaña y saldo real en servidor
            $sqlCheck = "SELECT adq.CantidadAdquirida, a.Condicion AS CondicionSocio, act.Estado AS EstadoCampana
                         FROM ADQUISICION_ACTIVIDAD adq
                         INNER JOIN ASOCIADO a ON a.IdAsociado = adq.IdAsociado
                         INNER JOIN ACTIVIDAD act ON act.IdActividad = adq.IdActividad
                         WHERE adq.IdAdquisicion = :idAdq FOR UPDATE";
            $stmt = $conn->prepare($sqlCheck);
            $stmt->execute([':idAdq' => $idAdquisicion]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$info) {
                echo json_encode(['status' => 'error', 'message' => 'Registro de adquisición no encontrado.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ($info['EstadoCampana'] !== 'ACTIVO') {
                echo json_encode(['status' => 'error', 'message' => 'No se puede entregar: esta campaña está FINALIZADA.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ($info['CondicionSocio'] !== 'ACTIVO') {
                echo json_encode(['status' => 'error', 'message' => 'Entrega bloqueada: el socio se encuentra INACTIVO.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $conn->prepare("SELECT COALESCE(SUM(CantidadEntregada), 0) FROM ENTREGA_ACTIVIDAD WHERE IdAdquisicion = ? FOR UPDATE");
            $stmt->execute([$idAdquisicion]);
            $saldoReal = (int)$info['CantidadAdquirida'] - (int)$stmt->fetchColumn();

            if ($saldoReal <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Entrega duplicada bloqueada: el socio ya retiró el 100% de su beneficio.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ($cantidad > $saldoReal) {
                echo json_encode(['status' => 'error', 'message' => "La cantidad excede el saldo pendiente ({$saldoReal})."], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $conn->prepare("INSERT INTO ENTREGA_ACTIVIDAD (IdAdquisicion, CantidadEntregada) VALUES (?, ?)");
            $stmt->execute([$idAdquisicion, $cantidad]);
            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => 'Entrega registrada con éxito'], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error al procesar entrega: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function editarEntrega() {
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['idEntrega']) || !isset($data['nuevaCantidad'])) {
            echo json_encode(['status' => 'error', 'message' => 'Datos de edición incompletos'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $idEntrega = (int)$data['idEntrega'];
        $cantidad = (int)$data['nuevaCantidad'];

        try {
            $conn = (new Database())->connect();
            $conn->beginTransaction();

            $stmt = $conn->prepare("SELECT adq.IdAdquisicion, adq.CantidadAdquirida, act.Estado
                FROM ENTREGA_ACTIVIDAD e
                INNER JOIN ADQUISICION_ACTIVIDAD adq ON adq.IdAdquisicion = e.IdAdquisicion
                INNER JOIN ACTIVIDAD act ON act.IdActividad = adq.IdActividad
                WHERE e.IdEntrega = ? FOR UPDATE");
            $stmt->execute([$idEntrega]);
            $info = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$info || $info['Estado'] !== 'ACTIVO') {
                echo json_encode(['status' => 'error', 'message' => 'La entrega no existe o la campaña está finalizada.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $conn->prepare("SELECT COALESCE(SUM(CantidadEntregada), 0) FROM ENTREGA_ACTIVIDAD WHERE IdAdquisicion = ? AND IdEntrega <> ? FOR UPDATE");
            $stmt->execute([$info['IdAdquisicion'], $idEntrega]);
            $maximo = (int)$info['CantidadAdquirida'] - (int)$stmt->fetchColumn();

            if ($cantidad < 0 || $cantidad > $maximo) {
                echo json_encode(['status' => 'error', 'message' => "La cantidad debe estar entre 0 y {$maximo}."], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $conn->prepare("UPDATE ENTREGA_ACTIVIDAD SET CantidadEntregada = ? WHERE IdEntrega = ?");
            $stmt->execute([$cantidad, $idEntrega]);
            $conn->commit();
            echo json_encode(['status' => 'success', 'message' => 'Entrega corregida con éxito'], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            error_log($e->getMessage());
            echo json_encode(['status' => 'error', 'message' => 'No se pudo actualizar la entrega'], JSON_UNESCAPED_UNICODE);
        }
    }
}

$controller = new EntregaController();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $controller->procesarEntrega();
} elseif ($method === 'PUT') {
    $controller->editarEntrega();
} elseif (isset($_GET['accion']) && $_GET['accion'] === 'campanas') {
    $controller->listarCampanas();
} else {
    $controller->consultarSaldo();
}
?>