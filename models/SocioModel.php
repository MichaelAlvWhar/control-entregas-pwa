<?php
require_once __DIR__ . '/../config/Database.php';

class SocioModel {
    private $conn;
    private $table = 'ASOCIADO';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->connect();
    }

    public function buscarSocios($criterio) {
        $query = "SELECT * FROM " . $this->table . " 
                  WHERE DNI = :criterio 
                     OR CodigoSocio = :criterio 
                     OR Nombres LIKE :busqueda 
                     OR Apellidos LIKE :busqueda 
                  ORDER BY Apellidos ASC, Nombres ASC 
                  LIMIT 50"; 
        $stmt = $this->conn->prepare($query);
        $busqueda = '%' . $criterio . '%';
        $stmt->bindParam(':criterio', $criterio);
        $stmt->bindParam(':busqueda', $busqueda);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>