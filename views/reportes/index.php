<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultas y Reportes - Control de Entregas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#0d6efd">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <!-- Barra superior de navegación -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Panel de Consultas y Reportes - Control de Entregas</h4>
            <div class="btn-group btn-group-sm">
                <a href="../socios/index.php" class="btn btn-outline-light">Padrón Socios</a>
                <a href="../entregas/index.php" class="btn btn-outline-light">Ventanilla Entregas</a>
                <a href="index.php" class="btn btn-primary active">Reportes</a>
            </div>
        </div>
        <div class="card-body">
            <!-- Tarjetas KPI -->
            <div class="row g-3 text-center">
                <div class="col-6 col-md-3">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted d-block">Padrón Total</small>
                        <h3 id="kpiTotalSocios" class="fw-bold text-dark mb-0">0</h3>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted d-block">Socios Activos</small>
                        <h3 id="kpiSociosActivos" class="fw-bold text-success mb-0">0</h3>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted d-block">Unidades Entregadas</small>
                        <h3 id="kpiEntregadas" class="fw-bold text-primary mb-0">0</h3>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-3 border rounded bg-white">
                        <small class="text-muted d-block">Unidades Pendientes</small>
                        <h3 id="kpiPendientes" class="fw-bold text-warning mb-0">0</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Avance consolidado por campaña -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <strong>Avance Consolidado por Campaña</strong>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Campaña / Actividad</th>
                            <th>Estado</th>
                            <th class="text-end">Beneficiarios</th>
                            <th class="text-end">Entregados</th>
                            <th class="text-end">Pendientes</th>
                            <th style="width: 22%;">Progreso</th>
                        </tr>
                    </thead>
                    <tbody id="tablaAvanceBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Consulta detallada paginada y descarga Excel/CSV -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <strong>Detalle de Beneficiarios</strong>
            <button type="button" class="btn btn-light btn-sm fw-bold text-success" onclick="descargarCSV()">
                Descargar Excel (.CSV)
            </button>
        </div>
        <div class="card-body">
            <div class="row g-2 mb-3">
                <div class="col-md-4">
                    <label for="filtroCampana" class="form-label fw-semibold">Campaña</label>
                    <select id="filtroCampana" class="form-select" onchange="cambiarFiltro()"></select>
                </div>
                <div class="col-md-4">
                    <label for="filtroEstado" class="form-label fw-semibold">Estado de Entrega</label>
                    <select id="filtroEstado" class="form-select" onchange="cambiarFiltro()">
                        <option value="TODOS">Todos los beneficiarios</option>
                        <option value="PENDIENTE">Solo Pendientes de recojo</option>
                        <option value="ENTREGADO">Solo Entregados (100%)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filtroBusqueda" class="form-label fw-semibold">Buscar en este reporte</label>
                    <input type="text" id="filtroBusqueda" class="form-control" placeholder="DNI, Código o Apellido..." oninput="filtrarConRetraso()">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>DNI</th>
                            <th>Apellidos y Nombres</th>
                            <th class="text-center">Asignado</th>
                            <th class="text-center">Entregado</th>
                            <th class="text-center">Estado</th>
                            <th>Última Entrega</th>
                        </tr>
                    </thead>
                    <tbody id="tablaDetalleBody"></tbody>
                </table>
            </div>

            <!-- Controles de Paginación -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <small id="infoPaginacion" class="text-muted fw-semibold">Mostrando 0 registros</small>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" id="btnPrimera" class="btn btn-outline-secondary" onclick="irAPagina(1)">&laquo; Primera</button>
                    <button type="button" id="btnAnterior" class="btn btn-outline-primary" onclick="irAPagina(paginaActual - 1)">&lsaquo; Anterior</button>
                    <span id="indicadorPagina" class="btn btn-light disabled fw-bold text-dark">Página 1 de 1</span>
                    <button type="button" id="btnSiguiente" class="btn btn-outline-primary" onclick="irAPagina(paginaActual + 1)">Siguiente &rsaquo;</button>
                    <button type="button" id="btnUltima" class="btn btn-outline-secondary" onclick="irAPagina(totalPaginas)">Última &raquo;</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const API_REPORTE = '../../controllers/ReporteController.php';
let paginaActual = 1;
let totalPaginas = 1;
let timerFiltro = null;

function cargarDashboard() {
    fetch(`${API_REPORTE}?accion=dashboard`)
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') return;

            const socios = res.data.socios;
            const campanas = res.data.campanas;

            document.getElementById('kpiTotalSocios').innerText = Number(socios.total_socios).toLocaleString();
            document.getElementById('kpiSociosActivos').innerText = Number(socios.socios_activos).toLocaleString();

            let sumaEntregadas = 0;
            let sumaPendientes = 0;

            const tbody = document.getElementById('tablaAvanceBody');
            const select = document.getElementById('filtroCampana');
            tbody.innerHTML = '';
            select.innerHTML = '';

            campanas.forEach(c => {
                const asignado = Number(c.total_asignado);
                const entregado = Number(c.total_entregado);
                const pendiente = Number(c.total_pendiente);
                const porcentaje = asignado > 0 ? Math.round((entregado / asignado) * 100) : 0;

                sumaEntregadas += entregado;
                sumaPendientes += pendiente;

                const badgeEstado = c.Estado === 'ACTIVO' ? 'bg-success' : 'bg-secondary';

                tbody.innerHTML += `
                    <tr>
                        <td><strong>${c.CodigoActividad}</strong></td>
                        <td>${c.NombreActividad}</td>
                        <td><span class="badge ${badgeEstado}">${c.Estado}</span></td>
                        <td class="text-end">${Number(c.total_beneficiarios).toLocaleString()}</td>
                        <td class="text-end text-success fw-bold">${entregado.toLocaleString()}</td>
                        <td class="text-end text-warning fw-bold">${pendiente.toLocaleString()}</td>
                        <td>
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" style="width: ${porcentaje}%">${porcentaje}%</div>
                            </div>
                        </td>
                    </tr>
                `;

                select.innerHTML += `<option value="${c.IdActividad}">${c.NombreActividad} (${c.Estado})</option>`;
            });

            document.getElementById('kpiEntregadas').innerText = sumaEntregadas.toLocaleString();
            document.getElementById('kpiPendientes').innerText = sumaPendientes.toLocaleString();

            cargarDetalle(1);
        });
}

function cambiarFiltro() {
    cargarDetalle(1);
}

function filtrarConRetraso() {
    clearTimeout(timerFiltro);
    timerFiltro = setTimeout(() => cargarDetalle(1), 300);
}

function irAPagina(nuevaPagina) {
    if (nuevaPagina < 1 || nuevaPagina > totalPaginas || nuevaPagina === paginaActual) return;
    cargarDetalle(nuevaPagina);
}

function cargarDetalle(pagina = 1) {
    const idActividad = document.getElementById('filtroCampana').value;
    const estado = document.getElementById('filtroEstado').value;
    const busqueda = document.getElementById('filtroBusqueda').value.trim();
    if (!idActividad) return;

    const url = `${API_REPORTE}?accion=detalle&idActividad=${idActividad}&estado=${estado}&busqueda=${encodeURIComponent(busqueda)}&pagina=${pagina}`;

    fetch(url)
        .then(res => res.json())
        .then(res => {
            const tbody = document.getElementById('tablaDetalleBody');
            tbody.innerHTML = '';

            if (res.status !== 'success') return;

            const pag = res.paginacion;
            paginaActual = pag.pagina_actual;
            totalPaginas = pag.total_paginas;

            const total = pag.total_registros;
            const desde = total === 0 ? 0 : ((paginaActual - 1) * pag.por_pagina) + 1;
            const hasta = Math.min(paginaActual * pag.por_pagina, total);

            document.getElementById('infoPaginacion').innerText =
                `Mostrando ${desde.toLocaleString()} - ${hasta.toLocaleString()} de ${total.toLocaleString()} registros`;
            document.getElementById('indicadorPagina').innerText =
                `Página ${paginaActual.toLocaleString()} de ${totalPaginas.toLocaleString()}`;

            document.getElementById('btnPrimera').disabled = (paginaActual <= 1);
            document.getElementById('btnAnterior').disabled = (paginaActual <= 1);
            document.getElementById('btnSiguiente').disabled = (paginaActual >= totalPaginas);
            document.getElementById('btnUltima').disabled = (paginaActual >= totalPaginas);

            if (res.data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">Sin registros para este filtro.</td></tr>';
                return;
            }

            res.data.forEach(item => {
                const pendiente = Number(item.SaldoPendiente);
                const badge = pendiente <= 0
                    ? '<span class="badge bg-success">ENTREGADO</span>'
                    : '<span class="badge bg-warning text-dark">PENDIENTE</span>';

                tbody.innerHTML += `
                    <tr>
                        <td><strong>${item.CodigoSocio}</strong></td>
                        <td>${item.DNI}</td>
                        <td>${item.Apellidos}, ${item.Nombres}</td>
                        <td class="text-center">${item.CantidadAdquirida}</td>
                        <td class="text-center">${item.CantidadEntregada}</td>
                        <td class="text-center">${badge}</td>
                        <td><small class="text-muted">${item.UltimaEntrega ?? '-'}</small></td>
                    </tr>
                `;
            });
        });
}

function descargarCSV() {
    const idActividad = document.getElementById('filtroCampana').value;
    const estado = document.getElementById('filtroEstado').value;
    const busqueda = document.getElementById('filtroBusqueda').value.trim();
    window.location.href = `${API_REPORTE}?accion=exportar&idActividad=${idActividad}&estado=${estado}&busqueda=${encodeURIComponent(busqueda)}`;
}

cargarDashboard();
</script>
</body>
</html>