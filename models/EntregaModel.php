<?php
require_once __DIR__ . '/../config/Database.php';

class EntregaModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->connect();
    }

    // Obtener total entregado acumulado de un socio en una campaña
    public function obtenerTotalEntregado($idAdquisicion) {
        $query = "SELECT COALESCE(SUM(CantidadEntregada), 0) AS TotalEntregado 
                  FROM ENTREGA_ACTIVIDAD 
                  WHERE IdAdquisicion = :idAdquisicion";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idAdquisicion', $idAdquisicion);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? (int)$row['TotalEntregado'] : 0;
    }

    // Registrar una nueva entrega física
    public function registrarEntrega($idAdquisicion, $cantidad) {
        $query = "INSERT INTO ENTREGA_ACTIVIDAD (IdAdquisicion, CantidadEntregada) 
                  VALUES (:idAdquisicion, :cantidad)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idAdquisicion', $idAdquisicion);
        $stmt->bindParam(':cantidad', $cantidad);

        return $stmt->execute();
    }

    // Obtener el historial detallado de entregas realizadas
    public function obtenerHistorialEntregas($idAdquisicion) {
        $query = "SELECT IdEntrega, CantidadEntregada, FechaHoraEntrega 
                  FROM ENTREGA_ACTIVIDAD 
                  WHERE IdAdquisicion = :idAdquisicion 
                  ORDER BY FechaHoraEntrega DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idAdquisicion', $idAdquisicion);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Modificar/Corregir una entrega existente
    public function actualizarEntrega($idEntrega, $nuevaCantidad) {
        $query = "UPDATE ENTREGA_ACTIVIDAD 
                  SET CantidadEntregada = :nuevaCantidad 
                  WHERE IdEntrega = :idEntrega";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nuevaCantidad', $nuevaCantidad);
        $stmt->bindParam(':idEntrega', $idEntrega);

        return $stmt->execute();
    }

    // --- MÉTODOS COMPLEMENTARIOS PARA VENTANILLA Y CAMPAÑAS ---

    // Listar campañas disponibles (activas primero)
    public function listarCampanas() {
        $query = "SELECT IdActividad, CodigoActividad, NombreActividad, Estado 
                  FROM ACTIVIDAD 
                  ORDER BY (Estado = 'ACTIVO') DESC, IdActividad ASC";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Obtener métricas de avance por campaña
    public function obtenerResumenCampana($idActividad) {
        $query = "SELECT 
                    COUNT(adq.IdAdquisicion) AS total_beneficiarios,
                    COALESCE(SUM(adq.CantidadAdquirida), 0) AS total_unidades,
                    COALESCE(SUM(ent.TotalEntregado), 0) AS total_entregados,
                    COALESCE(SUM(adq.CantidadAdquirida - COALESCE(ent.TotalEntregado, 0)), 0) AS total_pendientes
                  FROM ADQUISICION_ACTIVIDAD adq
                  LEFT JOIN (
                      SELECT IdAdquisicion, SUM(CantidadEntregada) AS TotalEntregado
                      FROM ENTREGA_ACTIVIDAD
                      GROUP BY IdAdquisicion
                  ) ent ON ent.IdAdquisicion = adq.IdAdquisicion
                  WHERE adq.IdActividad = :idActividad";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':idActividad', (int)$idActividad, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Buscar socio y su estado de beneficio en una campaña específica
    public function buscarParaEntrega($idActividad, $criterio) {
        $query = "SELECT 
                    a.IdAsociado, a.DNI, a.CodigoSocio, a.Nombres, a.Apellidos, a.Condicion,
                    adq.IdAdquisicion, adq.CantidadAdquirida,
                    COALESCE((
                        SELECT SUM(e.CantidadEntregada)
                        FROM ENTREGA_ACTIVIDAD e
                        WHERE e.IdAdquisicion = adq.IdAdquisicion
                    ), 0) AS CantidadEntregada
                  FROM ASOCIADO a
                  LEFT JOIN ADQUISICION_ACTIVIDAD adq
                    ON adq.IdAsociado = a.IdAsociado AND adq.IdActividad = :idActividad
                  WHERE a.DNI = :criterio
                     OR a.CodigoSocio = :criterio
                     OR a.Apellidos LIKE :busqueda
                     OR a.Nombres LIKE :busqueda
                  ORDER BY (adq.IdAdquisicion IS NOT NULL) DESC, a.Apellidos ASC, a.Nombres ASC
                  LIMIT 30";

        $stmt = $this->conn->prepare($query);
        $busqueda = '%' . $criterio . '%';
        $stmt->bindValue(':idActividad', (int)$idActividad, PDO::PARAM_INT);
        $stmt->bindValue(':criterio', $criterio, PDO::PARAM_STR);
        $stmt->bindValue(':busqueda', $busqueda, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>