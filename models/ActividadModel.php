<?php
require_once __DIR__ . '/../config/Database.php';

class ActividadModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->connect();
    }

    // Obtener las campañas activas
    public function obtenerCampanasActivas() {
        $query = "SELECT * FROM ACTIVIDAD WHERE Estado = 'ACTIVO'";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Consultar cuántos regalos tiene asignados un socio en una campaña específica
    public function obtenerDerechosSocio($idActividad, $idAsociado) {
        $query = "SELECT a.NombreActividad, ad.CantidadAdquirida 
                  FROM ADQUISICION_ACTIVIDAD ad
                  INNER JOIN ACTIVIDAD a ON ad.IdActividad = a.IdActividad
                  WHERE ad.IdActividad = :idActividad AND ad.IdAsociado = :idAsociado
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':idActividad', $idActividad);
        $stmt->bindParam(':idAsociado', $idAsociado);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>