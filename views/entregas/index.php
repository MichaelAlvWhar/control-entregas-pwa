<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulo de Atención y Entregas - Control de Entregas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#0d6efd">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Ventanilla de Atención - Control de Entregas</h4>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="selectCampana" class="form-select form-select-sm bg-primary text-white border-0 fw-semibold" style="width: auto;" onchange="ocultarPaneles()">
                    <option value="1">Canasta Navideña 2026</option>
                </select>
                <div class="btn-group btn-group-sm">
                    <a href="../socios/index.php" class="btn btn-outline-light">Padrón Socios</a>
                    <a href="index.php" class="btn btn-primary active">Ventanilla Entregas</a>
                    <a href="../reportes/index.php" class="btn btn-outline-light">Reportes</a>
                </div>
            </div>
        </div>
        <div class="card-body">
            
            <!-- Buscador -->
            <div class="input-group mb-3">
                <input type="text" id="criterioBusqueda" class="form-control form-control-lg" placeholder="Ingrese DNI, Código o Nombre/Apellido del socio" onkeyup="ejecutarEnter(event)">
                <button class="btn btn-primary btn-lg" type="button" onclick="buscarYConsultar()">Consultar Socio</button>
            </div>

            <div id="alertMsg" class="alert mt-3" style="display: none;"></div>

            <!-- Tabla de Resultados Múltiples -->
            <div id="panelListaSocios" class="mt-4" style="display: none;">
                <div class="card border-secondary">
                    <div class="card-header bg-secondary text-white">
                        <strong>Coincidencias Encontradas - Seleccione un Socio</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>DNI</th>
                                        <th>Código</th>
                                        <th>Nombres y Apellidos</th>
                                        <th>Condición</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaSociosBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel de Control de Saldo y Entrega -->
            <div id="panelAtencion" class="mt-4" style="display: none;">
                <div class="card border-info mb-4">
                    <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                        <strong id="txtNombreSocio">Socio Seleccionado</strong>
                        <button class="btn btn-sm btn-light" type="button" onclick="ocultarPaneles()">Cerrar / Nueva Búsqueda</button>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-md-4">
                                <small class="text-muted">Total Adquirido</small>
                                <h3 id="numAdquirido" class="text-primary">0</h3>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Entregado Hasta Ahora</small>
                                <h3 id="numEntregado" class="text-warning">0</h3>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Saldo Pendiente</small>
                                <h3 id="numSaldo" class="text-success">0</h3>
                            </div>
                        </div>

                        <hr>

                        <!-- Formulario para Registrar Entrega -->
                        <div id="boxAccionEntrega" class="row align-items-center justify-content-center g-2">
                            <div class="col-auto">
                                <label for="numCantidadEntrega" class="col-form-label"><strong>Cantidad a entregar ahora:</strong></label>
                            </div>
                            <div class="col-auto">
                                <input type="number" id="numCantidadEntrega" class="form-control form-control-lg text-center" value="1" min="1" style="width: 100px;">
                            </div>
                            <div class="col-auto">
                                <button id="btnRegistrar" class="btn btn-success btn-lg" type="button" onclick="confirmarEntrega()">Confirmar Entrega Físicamente</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Historial -->
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark">
                        <strong>Historial de Entregas / Corrección de Errores</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Cantidad Entregada</th>
                                        <th class="text-center">Acción (Editar)</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaHistorialBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<script>
let idAdquisicionGlobal = null;
let saldoPendienteGlobal = 0;
let socioSeleccionadoGlobal = null;
let listaSociosMemoria = [];

function cargarCampanas() {
    fetch('../../controllers/EntregaController.php?accion=campanas')
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success' && res.data.length > 0) {
                const select = document.getElementById('selectCampana');
                select.innerHTML = res.data.map(c =>
                    `<option value="${c.IdActividad}">${c.NombreActividad} (${c.Estado})</option>`
                ).join('');
            }
        })
        .catch(err => console.warn('No se pudieron cargar las campañas:', err));
}

function ejecutarEnter(event) {
    if (event.key === 'Enter') {
        buscarYConsultar();
    }
}

function buscarYConsultar() {
    const criterio = document.getElementById('criterioBusqueda').value.trim();
    
    ocultarPaneles();

    if (!criterio) {
        mostrarAlerta('warning', 'Ingrese un término de búsqueda.');
        return;
    }

    fetch(`../../controllers/SocioController.php?criterio=${encodeURIComponent(criterio)}`)
        .then(res => res.json())
        .then(resSocio => {
            if (resSocio.status !== 'success' || !resSocio.data || resSocio.data.length === 0) {
                mostrarAlerta('danger', resSocio.message || 'No se encontraron resultados.');
                return;
            }

            listaSociosMemoria = resSocio.data;

            if (listaSociosMemoria.length === 1) {
                cargarSocioSeleccionado(listaSociosMemoria[0]);
            } else {
                const tbody = document.getElementById('tablaSociosBody');
                tbody.innerHTML = '';

                listaSociosMemoria.forEach(socio => {
                    const badgeClass = socio.Condicion === 'ACTIVO' ? 'bg-success' : 'bg-danger';
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${socio.DNI}</td>
                        <td>${socio.CodigoSocio}</td>
                        <td><strong>${socio.Nombres} ${socio.Apellidos}</strong></td>
                        <td><span class="badge ${badgeClass}">${socio.Condicion}</span></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-primary" type="button" onclick="seleccionarPorDni('${socio.DNI}')">Seleccionar</button>
                        </td>
                    `;
                    tbody.appendChild(row);
                });

                document.getElementById('panelListaSocios').style.display = 'block';
            }
        })
        .catch(err => {
            console.error(err);
            mostrarAlerta('danger', 'Error al consultar la base de datos.');
        });
}

function seleccionarPorDni(dni) {
    const socioEncontrado = listaSociosMemoria.find(s => s.DNI === dni);
    if (socioEncontrado) {
        cargarSocioSeleccionado(socioEncontrado);
    }
}

function cargarSocioSeleccionado(socio) {
    socioSeleccionadoGlobal = socio;
    const idActividad = document.getElementById('selectCampana').value;
    const url = `../../controllers/EntregaController.php?idActividad=${idActividad}&idAsociado=${socio.IdAsociado}`;

    fetch(url)
        .then(async res => {
            const textResponse = await res.text();
            try {
                return JSON.parse(textResponse);
            } catch (e) {
                throw new Error("Respuesta no-JSON del servidor:\n" + textResponse);
            }
        })
        .then(resSaldo => {
            if (resSaldo.status === 'success') {
                idAdquisicionGlobal = resSaldo.data.idAdquisicion;
                saldoPendienteGlobal = resSaldo.data.saldoPendiente;

                document.getElementById('txtNombreSocio').innerText = `${socio.Nombres} ${socio.Apellidos} (DNI: ${socio.DNI} - ${socio.Condicion})`;
                document.getElementById('numAdquirido').innerText = resSaldo.data.cantidadAdquirida;
                document.getElementById('numEntregado').innerText = resSaldo.data.totalEntregado;
                document.getElementById('numSaldo').innerText = resSaldo.data.saldoPendiente;

                const btn = document.getElementById('btnRegistrar');
                const inputCant = document.getElementById('numCantidadEntrega');
                inputCant.value = 1;

                if (socio.Condicion !== 'ACTIVO') {
                    document.getElementById('numSaldo').className = 'text-danger';
                    btn.disabled = true;
                    inputCant.disabled = true;
                    mostrarAlerta('danger', 'Entrega bloqueada: Este socio figura como INACTIVO en el padrón.');
                } else if (saldoPendienteGlobal <= 0) {
                    document.getElementById('numSaldo').className = 'text-danger';
                    btn.disabled = true;
                    inputCant.disabled = true;
                    mostrarAlerta('warning', 'Este socio ya retiró el 100% de sus presentes.');
                } else {
                    document.getElementById('alertMsg').style.display = 'none';
                    document.getElementById('numSaldo').className = 'text-success';
                    btn.disabled = false;
                    inputCant.disabled = false;
                    inputCant.max = saldoPendienteGlobal;
                }

                // Renderizar Historial
                const tbodyHistorial = document.getElementById('tablaHistorialBody');
                tbodyHistorial.innerHTML = '';
                
                if (resSaldo.data.historial && resSaldo.data.historial.length > 0) {
                    resSaldo.data.historial.forEach(item => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${item.FechaHoraEntrega}</td>
                            <td><strong>${item.CantidadEntregada}</strong> unidad(es)</td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-warning" type="button" onclick="editarCantidadEntrega(${item.IdEntrega}, ${item.CantidadEntregada})">Corregir Cantidad</button>
                            </td>
                        `;
                        tbodyHistorial.appendChild(row);
                    });
                } else {
                    tbodyHistorial.innerHTML = '<tr><td colspan="3" class="text-center text-muted">No hay registros de entrega previa para esta campaña.</td></tr>';
                }

                document.getElementById('panelListaSocios').style.display = 'none';
                document.getElementById('panelAtencion').style.display = 'block';
            } else {
                mostrarAlerta('danger', resSaldo.message);
            }
        })
        .catch(err => {
            console.error(err);
            mostrarAlerta('danger', 'ERROR DETALLADO: ' + err.message);
        });
}

function ocultarPaneles() {
    document.getElementById('alertMsg').style.display = 'none';
    document.getElementById('panelListaSocios').style.display = 'none';
    document.getElementById('panelAtencion').style.display = 'none';
}

function confirmarEntrega() {
    const cantidad = parseInt(document.getElementById('numCantidadEntrega').value);
    const btn = document.getElementById('btnRegistrar');

    if (isNaN(cantidad) || cantidad <= 0 || cantidad > saldoPendienteGlobal) {
        alert(`La cantidad debe estar entre 1 y el saldo disponible (${saldoPendienteGlobal}).`);
        return;
    }

    btn.disabled = true;

    fetch('../../controllers/EntregaController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idAdquisicion: idAdquisicionGlobal, cantidad: cantidad })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            alert('¡Entrega registrada exitosamente!');
            cargarSocioSeleccionado(socioSeleccionadoGlobal);
        } else {
            alert(res.message || 'Error al registrar la entrega.');
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert('Error de red al registrar la entrega.');
        btn.disabled = false;
    });
}

function editarCantidadEntrega(idEntrega, cantidadActual) {
    const nuevaCantidad = prompt(`Ingrese la nueva cantidad corregida para la entrega (Cantidad actual: ${cantidadActual}):`, cantidadActual);

    if (nuevaCantidad === null) return;

    const cantidadInt = parseInt(nuevaCantidad);
    if (isNaN(cantidadInt) || cantidadInt < 0) {
        alert('Por favor ingrese un número válido (0 o mayor).');
        return;
    }

    fetch('../../controllers/EntregaController.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ idEntrega: idEntrega, nuevaCantidad: cantidadInt })
    })
    .then(res => res.json())
    .then(res => {
        if (res.status === 'success') {
            alert('¡Entrega corregida con éxito!');
            cargarSocioSeleccionado(socioSeleccionadoGlobal);
        } else {
            alert(res.message || 'Error al corregir la entrega.');
        }
    });
}

function mostrarAlerta(tipo, mensaje) {
    const alertMsg = document.getElementById('alertMsg');
    alertMsg.className = `alert alert-${tipo} mt-3`;
    alertMsg.innerText = mensaje;
    alertMsg.style.display = 'block';
}

cargarCampanas();

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../../sw.js')
        .then(reg => console.log('Service Worker registrado con éxito', reg))
        .catch(err => console.warn('Error al registrar Service Worker', err));
}
</script>

</body>
</html>