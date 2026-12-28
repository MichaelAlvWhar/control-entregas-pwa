<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Búsqueda de Socios - Control de Entregas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="manifest" href="../../manifest.json">
    <meta name="theme-color" content="#0d6efd">
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="mb-0">Consulta de Asociados - Control de Entregas</h4>
                    <div class="btn-group btn-group-sm">
                        <a href="index.php" class="btn btn-primary active">Padrón Socios</a>
                        <a href="../entregas/index.php" class="btn btn-outline-light">Ventanilla Entregas</a>
                        <a href="../reportes/index.php" class="btn btn-outline-light">Reportes</a>
                    </div>
                </div>
                <div class="card-body">
                    <form id="formBusqueda" onsubmit="event.preventDefault(); buscarSocio();">
                        <div class="input-group mb-3">
                            <input type="text" id="criterio" class="form-control form-control-lg" placeholder="Ingrese DNI, Código, Nombres o Apellidos" required>
                            <button class="btn btn-primary btn-lg" type="submit">Buscar</button>
                        </div>
                    </form>

                    <!-- Área para mostrar los resultados dinámicos -->
                    <div id="resultado" class="mt-4" style="display: none;"></div>

                    <!-- Mensaje de error -->
                    <div id="mensajeError" class="alert alert-danger mt-4" style="display: none;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function buscarSocio() {
    const criterio = document.getElementById('criterio').value.trim();
    const divResultado = document.getElementById('resultado');
    const divError = document.getElementById('mensajeError');

    divResultado.innerHTML = '';
    divResultado.style.display = 'none';
    divError.style.display = 'none';

    if (criterio === '') return;

    fetch(`../../controllers/SocioController.php?criterio=${encodeURIComponent(criterio)}`)
        .then(response => response.json())
        .then(data => {
            const socios = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : [data]);

            if ((data.status === 'success' || Array.isArray(data)) && socios && socios.length > 0 && socios[0].DNI !== undefined) {
                let htmlResultados = '';
                
                socios.forEach((socio, index) => {
                    const idUnico = socio.DNI || index;
                    
                    htmlResultados += `
                    <div class="card border-success mb-3 shadow-sm">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <strong>${socio.Nombres} ${socio.Apellidos}</strong>
                            <button type="button" class="btn btn-sm btn-light text-success fw-bold" onclick="toggleDetalles('${idUnico}')">Seleccionar</button>
                        </div>
                        
                        <!-- Contenedor de detalles oculto por defecto -->
                        <div id="detalles-${idUnico}" class="card-body bg-white" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Nombres:</strong> ${socio.Nombres}</p>
                                    <p class="mb-1"><strong>Apellidos:</strong> ${socio.Apellidos}</p>
                                    <p class="mb-1"><strong>Condición:</strong> <span class="badge ${socio.Condicion === 'ACTIVO' ? 'bg-success' : 'bg-danger'}">${socio.Condicion}</span></p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>DNI:</strong> ${socio.DNI}</p>
                                    <p class="mb-1"><strong>Código:</strong> ${socio.CodigoSocio}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    `;
                });

                divResultado.innerHTML = htmlResultados;
                divResultado.style.display = 'block';
            } else {
                divError.innerText = data.message || "No se encontraron coincidencias.";
                divError.style.display = 'block';
            }
        })
        .catch(error => {
            divError.innerText = 'Ocurrió un error al consultar el servidor.';
            divError.style.display = 'block';
            console.error("Error Fetch:", error);
        });
}

function toggleDetalles(id) {
    const contenedor = document.getElementById(`detalles-${id}`);
    if (contenedor.style.display === 'none') {
        contenedor.style.display = 'block';
    } else {
        contenedor.style.display = 'none';
    }
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../../sw.js')
        .then(reg => console.log('Service Worker registrado con éxito', reg))
        .catch(err => console.warn('Error al registrar Service Worker', err));
}
</script>

</body>
</html>