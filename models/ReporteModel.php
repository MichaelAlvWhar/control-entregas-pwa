<?php
require_once __DIR__ . '/../config/Database.php';

class ReporteModel {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->connect();
    }

    // Conteo general del padrón de socios
    public function obtenerEstadisticasSocios() {
        $query = "SELECT 
                    COUNT(*) AS total_socios,
                    SUM(CASE WHEN Condicion = 'ACTIVO' THEN 1 ELSE 0 END) AS socios_activos,
                    SUM(CASE WHEN Condicion = 'INACTIVO' THEN 1 ELSE 0 END) AS socios_inactivos
                  FROM ASOCIADO";
        $stmt = $this->conn->query($query);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Resumen consolidado y avance porcentual por cada campaña
    public function obtenerAvanceCampanas() {
        $query = "SELECT 
                    act.IdActividad,
                    act.CodigoActividad,
                    act.NombreActividad,
                    act.Estado,
                    COUNT(adq.IdAdquisicion) AS total_beneficiarios,
                    COALESCE(SUM(adq.CantidadAdquirida), 0) AS total_asignado,
                    COALESCE(SUM(ent.TotalEntregado), 0) AS total_entregado,
                    COALESCE(SUM(adq.CantidadAdquirida - COALESCE(ent.TotalEntregado, 0)), 0) AS total_pendiente
                  FROM ACTIVIDAD act
                  LEFT JOIN ADQUISICION_ACTIVIDAD adq ON adq.IdActividad = act.IdActividad
                  LEFT JOIN (
                      SELECT IdAdquisicion, SUM(CantidadEntregada) AS TotalEntregado
                      FROM ENTREGA_ACTIVIDAD
                      GROUP BY IdAdquisicion
                  ) ent ON ent.IdAdquisicion = adq.IdAdquisicion
                  GROUP BY act.IdActividad, act.CodigoActividad, act.NombreActividad, act.Estado
                  ORDER BY (act.Estado = 'ACTIVO') DESC, act.IdActividad ASC";

        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Construir cláusula WHERE compartida para conteo, paginación y CSV
    private function construirFiltrosDetalle($idActividad, $estadoFiltro, $busqueda) {
        $where = ["adq.IdActividad = :idActividad"];
        $params = [':idActividad' => [(int)$idActividad, PDO::PARAM_INT]];

        if ($estadoFiltro === 'ENTREGADO') {
            $where[] = "(adq.CantidadAdquirida - COALESCE(ent.TotalEntregado, 0)) <= 0";
        } elseif ($estadoFiltro === 'PENDIENTE') {
            $where[] = "(adq.CantidadAdquirida - COALESCE(ent.TotalEntregado, 0)) > 0";
        }

        if ($busqueda !== '') {
            $where[] = "(a.DNI = :exacto OR a.CodigoSocio = :exacto OR a.Apellidos LIKE :like OR a.Nombres LIKE :like)";
            $params[':exacto'] = [$busqueda, PDO::PARAM_STR];
            $params[':like'] = ['%' . $busqueda . '%', PDO::PARAM_STR];
        }

        return [implode(' AND ', $where), $params];
    }

    // Total de registros que coinciden con el filtro (para calcular páginas)
    public function contarDetalleCampana($idActividad, $estadoFiltro = 'TODOS', $busqueda = '') {
        [$whereSql, $params] = $this->construirFiltrosDetalle($idActividad, $estadoFiltro, $busqueda);

        $query = "SELECT COUNT(*)
                  FROM ADQUISICION_ACTIVIDAD adq
                  INNER JOIN ASOCIADO a ON a.IdAsociado = adq.IdAsociado
                  LEFT JOIN (
                      SELECT IdAdquisicion, SUM(CantidadEntregada) AS TotalEntregado
                      FROM ENTREGA_ACTIVIDAD
                      GROUP BY IdAdquisicion
                  ) ent ON ent.IdAdquisicion = adq.IdAdquisicion
                  WHERE {$whereSql}";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    // Listado detallado paginado (o completo si $porPagina es null)
    public function obtenerDetalleCampana($idActividad, $estadoFiltro = 'TODOS', $busqueda = '', $pagina = 1, $porPagina = 50) {
        [$whereSql, $params] = $this->construirFiltrosDetalle($idActividad, $estadoFiltro, $busqueda);

        $limitSql = "";
        if ($porPagina !== null) {
            $pagina = max(1, (int)$pagina);
            $porPagina = max(1, (int)$porPagina);
            $offset = ($pagina - 1) * $porPagina;
            $limitSql = "LIMIT :limit OFFSET :offset";
            $params[':limit'] = [$porPagina, PDO::PARAM_INT];
            $params[':offset'] = [$offset, PDO::PARAM_INT];
        }

        $query = "SELECT 
                    a.CodigoSocio,
                    a.DNI,
                    a.Apellidos,
                    a.Nombres,
                    a.Condicion,
                    adq.CantidadAdquirida,
                    COALESCE(ent.TotalEntregado, 0) AS CantidadEntregada,
                    (adq.CantidadAdquirida - COALESCE(ent.TotalEntregado, 0)) AS SaldoPendiente,
                    ent.UltimaEntrega
                  FROM ADQUISICION_ACTIVIDAD adq
                  INNER JOIN ASOCIADO a ON a.IdAsociado = adq.IdAsociado
                  LEFT JOIN (
                      SELECT IdAdquisicion, SUM(CantidadEntregada) AS TotalEntregado, MAX(FechaHoraEntrega) AS UltimaEntrega
                      FROM ENTREGA_ACTIVIDAD
                      GROUP BY IdAdquisicion
                  ) ent ON ent.IdAdquisicion = adq.IdAdquisicion
                  WHERE {$whereSql}
                  ORDER BY a.Apellidos ASC, a.Nombres ASC
                  {$limitSql}";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => [$val, $type]) {
            $stmt->bindValue($key, $val, $type);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>