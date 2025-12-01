<?php
session_start();
// Validar que el usuario esté logueado
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Archivo/Login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ingreso Materia Prima - Wizard</title>
    <link rel="stylesheet" href="../../css/estilos.css">
    
    <style>
        /* =========================================
           ESTILOS DEL WIZARD (Azul para Ingresos)
           ========================================= */
        
        .wizard-container {
            max-width: 900px; margin: 2rem auto; background: white;
            padding: 2.5rem; border-radius: var(--radius); box-shadow: var(--shadow);
            border-top: 5px solid var(--blue);
        }

        .steps { display: flex; justify-content: space-between; margin-bottom: 2.5rem; position: relative; }
        .steps::before {
            content: ""; position: absolute; top: 50%; left: 0; width: 100%; height: 4px;
            background: #e0e0e0; z-index: 1; transform: translateY(-50%);
        }
        .step {
            position: relative; z-index: 2; background: white; width: 45px; height: 45px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            border: 3px solid #e0e0e0; font-weight: bold; color: #999; transition: all 0.3s;
        }
        .step.active { border-color: var(--blue); background: var(--blue); color: white; transform: scale(1.1); }
        .step.completed { border-color: #22c55e; background: #22c55e; color: white; }

        .step-content { display: none; animation: fadeIn 0.4s ease-out; }
        .step-content.active { display: block; }
        
        /* =========================================
           ESTILOS DE TABLAS BUSCABLES
           ========================================= */
        
        .search-container { position: relative; margin-bottom: 10px; }
        .search-input {
            width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px;
            font-size: 1rem; outline: none; transition: border 0.3s;
            background: #f9fafb url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%23999" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/></svg>') no-repeat 98% center;
        }
        .search-input:focus { border-color: var(--blue); }

        .table-scroll-wrapper {
            max-height: 250px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px;
        }
        .interactive-table { width: 100%; border-collapse: collapse; }
        .interactive-table th { position: sticky; top: 0; background: #f3f4f6; padding: 10px; text-align: left; font-size: 0.9rem; color: #4b5563; z-index: 10; }
        .interactive-table td { padding: 10px; border-bottom: 1px solid #f3f4f6; cursor: pointer; transition: background 0.2s; font-size: 0.95rem; }
        
        /* Efecto Selección */
        .selectable-row:hover { background-color: #eff6ff; }
        .selectable-row.selected { background-color: #dbeafe; border-left: 4px solid var(--blue); }
        .selectable-row.selected td { font-weight: bold; color: var(--blue); }

        .badge-gray { padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; background: #e5e7eb; color: #374151; }

        /* Resumen */
        .summary-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 1.5rem; }
        .summary-item { display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px dashed #e2e8f0; padding-bottom: 5px; }
        
        /* Modal */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(3px); z-index: 1000;
            justify-content: center; align-items: center;
        }
        .modal-content {
            background: white; padding: 2rem; border-radius: 12px; width: 100%; max-width: 600px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <?php include(__DIR__ . '/../Includes/header.php'); ?>

    <main class="main-content">
        <div class="wizard-container">
            <h2 style="text-align:center; color:var(--dark); margin-bottom:2rem;">Ingreso de Materia Prima</h2>
            
            <div class="steps">
                <div class="step active" id="step-indicator-1">1</div>
                <div class="step" id="step-indicator-2">2</div>
                <div class="step" id="step-indicator-3">3</div>
            </div>

            <form id="wizardForm">
                
                <div class="step-content active" id="step-1">
                    <h3>1. Información y Proveedor</h3>
                    
                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
                        <div class="form-group">
                            <label>Fecha de Registro</label>
                            <input type="text" name="fecha" id="fecha" readonly style="background:#f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label>N° Comprobante</label>
                            <input type="text" name="comprobante" id="comprobante" readonly style="background:#f1f5f9; font-weight:bold; color:var(--blue);">
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <label style="font-weight:bold;">Buscar Proveedor:</label>
                        <button type="button" class="btn btn-secondary" onclick="abrirModal()" style="padding: 8px 15px;">+ Nuevo</button>
                    </div>

                    <div class="search-container">
                        <input type="text" id="buscadorProveedor" class="search-input" placeholder="Escriba Razón Social o RUC...">
                    </div>

                    <div class="table-scroll-wrapper">
                        <table class="interactive-table">
                            <thead>
                                <tr>
                                    <th>Razón Social</th>
                                    <th>RUC</th>
                                </tr>
                            </thead>
                            <tbody id="tablaProveedoresBody">
                                </tbody>
                        </table>
                    </div>
                    
                    <input type="hidden" name="id_proveedor" id="id_proveedor_input" required>
                    <input type="hidden" name="nombre_proveedor" id="nombre_proveedor_input">
                    <p id="error-prov" style="color:#ef4444; display:none; margin-top:5px;">⚠ Seleccione un proveedor.</p>
                </div>

                <div class="step-content" id="step-2">
                    <h3>2. Detalles del Producto</h3>
                    
                    <div class="form-group">
                        <label style="font-weight:bold;">Buscar Producto a Ingresar:</label>
                        <div class="search-container">
                            <input type="text" id="buscadorProducto" class="search-input" placeholder="Escriba el nombre del producto...">
                        </div>

                        <div class="table-scroll-wrapper">
                            <table class="interactive-table">
                                <thead>
                                    <tr>
                                        <th>Nombre Producto</th>
                                        <th width="100">Stock Actual</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaProductosBody">
                                    </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" name="id_producto" id="id_producto_sel">
                        <input type="hidden" id="nombre_producto_sel">
                        <p id="error-prod" style="color:#ef4444; display:none; margin-top:5px;">⚠ Seleccione un producto.</p>
                    </div>

                    <div class="form-group" style="margin-top:1.5rem;">
                        <label>Cantidad a Ingresar:</label>
                        <input type="number" name="cantidad" id="cantidad" min="1" placeholder="Ej: 50" style="width:100%; padding:12px; border:1px solid #ccc; border-radius:8px; font-size:1.1rem;" disabled required>
                    </div>
                </div>

                <div class="step-content" id="step-3">
                    <h3>3. Confirmación</h3>
                    <div class="summary-box">
                        <div class="summary-item"><span class="summary-label">Comprobante:</span> <span class="summary-val" id="res_comprobante">---</span></div>
                        <div class="summary-item"><span class="summary-label">Proveedor:</span> <span class="summary-val" id="res_proveedor">---</span></div>
                        <div class="summary-item"><span class="summary-label">Producto:</span> <span class="summary-val" id="res_producto">---</span></div>
                        <div class="summary-item" style="border-bottom:none;">
                            <span class="summary-label">Cantidad:</span> 
                            <span class="summary-val" id="res_cantidad" style="color:var(--blue); font-size:1.2rem;">0</span>
                        </div>
                    </div>
                </div>

                <div class="wizard-actions" style="display:flex; justify-content:space-between; margin-top:2rem;">
                    <button type="button" id="prevBtn" class="btn btn-secondary" disabled>Anterior</button>
                    <div>
                        <button type="button" id="nextBtn" class="btn btn-primary">Siguiente</button>
                        <button type="submit" id="submitBtn" class="btn btn-success" style="display:none;">Finalizar Ingreso</button>
                    </div>
                </div>
            </form>
        </div>

        <div id="modalProveedor" class="modal-overlay">
            <div class="modal-content">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:1px solid #eee; padding-bottom:10px;">
                    <h3 style="margin:0;">Registrar Nuevo Proveedor</h3>
                    <span onclick="cerrarModal()" style="cursor:pointer; font-size:1.5rem;">&times;</span>
                </div>
                
                <form id="formNuevoProveedor">
                    <input type="hidden" name="accion" value="registrar">
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                        <div class="form-group" style="grid-column:span 2;"><label>Razón Social:</label><input type="text" name="razon_social" required style="width:100%; padding:8px;"></div>
                        <div class="form-group"><label>RUC:</label><input type="text" name="ruc" maxlength="11" required style="width:100%; padding:8px;"></div>
                        <div class="form-group"><label>Teléfono:</label><input type="text" name="telefono" style="width:100%; padding:8px;"></div>
                        <div class="form-group" style="grid-column:span 2;"><label>Dirección:</label><input type="text" name="direccion" style="width:100%; padding:8px;"></div>
                        <div class="form-group" style="grid-column:span 2;"><label>Correo:</label><input type="email" name="correo" style="width:100%; padding:8px;"></div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label>Tipo:</label>
                            <select name="tipo" required style="width:100%; padding:8px;">
                                <option value="Local">Local</option>
                                <option value="Nacional">Nacional</option>
                                <option value="Internacional">Internacional</option>
                            </select>
                        </div>
                    </div>
                    <div style="margin-top:1.5rem; text-align:right; gap:10px; display:flex; justify-content:end;">
                        <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

    <?php include(__DIR__ . '/../Includes/footer.php'); ?>

    <script>
    // Variables globales para almacenar datos y filtrar
    let proveedoresData = [];
    let productosData = [];

    document.addEventListener("DOMContentLoaded", function() {
        console.log("Iniciando Wizard Ingreso MP...");
        
        // 1. Cargar datos iniciales
        fetch('../../Controlador/MateriaPrimaControlador.php?accion=init')
        .then(res => res.json())
        .then(data => {
            if(data.fecha_hoy) document.getElementById('fecha').value = data.fecha_hoy;
            if(data.nuevo_codigo) document.getElementById('comprobante').value = data.nuevo_codigo;

            // Guardar datos en memoria
            proveedoresData = data.proveedores || [];
            productosData = data.productos || [];

            // Renderizar Tablas iniciales
            renderizarProveedores(proveedoresData);
            renderizarProductos(productosData);
        })
        .catch(err => { console.error(err); alert("Error cargando datos: " + err.message); });

        // ----------------------------------------------------------
        // LÓGICA DE PROVEEDORES (PASO 1)
        // ----------------------------------------------------------
        function renderizarProveedores(lista) {
            const tbody = document.getElementById('tablaProveedoresBody');
            tbody.innerHTML = '';
            if(lista.length === 0) { tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; padding:15px;">No hay proveedores</td></tr>'; return; }
            
            lista.forEach(prov => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-prov';
                tr.innerHTML = `<td>${prov.RAZONSOCIAL}</td><td><span class="badge-gray">${prov.RUC || '-'}</span></td>`;
                tr.onclick = () => seleccionarProveedor(tr, prov);
                tbody.appendChild(tr);
            });
        }

        function seleccionarProveedor(tr, prov) {
            document.querySelectorAll('.row-prov').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');
            document.getElementById('id_proveedor_input').value = prov.ID_PROVEEDOR;
            document.getElementById('nombre_proveedor_input').value = prov.RAZONSOCIAL;
            document.getElementById('error-prov').style.display = 'none';
        }

        document.getElementById('buscadorProveedor').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filtrados = proveedoresData.filter(p => 
                p.RAZONSOCIAL.toLowerCase().includes(term) || (p.RUC && p.RUC.includes(term))
            );
            renderizarProveedores(filtrados);
        });

        // ----------------------------------------------------------
        // LÓGICA DE PRODUCTOS (PASO 2)
        // ----------------------------------------------------------
        function renderizarProductos(lista) {
            const tbody = document.getElementById('tablaProductosBody');
            tbody.innerHTML = '';
            if(lista.length === 0) { tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; padding:15px;">No hay productos</td></tr>'; return; }

            lista.forEach(prod => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-prod';
                tr.innerHTML = `<td>${prod.NOMBRE}</td><td><span class="badge-gray">${prod.STOCK}</span></td>`;
                tr.onclick = () => seleccionarProducto(tr, prod);
                tbody.appendChild(tr);
            });
        }

        function seleccionarProducto(tr, prod) {
            document.querySelectorAll('.row-prod').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');
            document.getElementById('id_producto_sel').value = prod.ID_MATERIAPRIMA;
            document.getElementById('nombre_producto_sel').value = prod.NOMBRE;
            document.getElementById('cantidad').disabled = false;
            document.getElementById('cantidad').focus();
            document.getElementById('error-prod').style.display = 'none';
        }

        document.getElementById('buscadorProducto').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filtrados = productosData.filter(p => p.NOMBRE.toLowerCase().includes(term));
            renderizarProductos(filtrados);
        });

        // ----------------------------------------------------------
        // LÓGICA DEL WIZARD
        // ----------------------------------------------------------
        let currentStep = 1;
        const btnNext = document.getElementById('nextBtn');
        const btnPrev = document.getElementById('prevBtn');
        const btnSubmit = document.getElementById('submitBtn');

        btnNext.onclick = () => {
            // Validar Paso 1
            if(currentStep === 1) {
                if(!document.getElementById('id_proveedor_input').value) {
                    document.getElementById('error-prov').style.display = 'block';
                    return;
                }
            }
            // Validar Paso 2
            if(currentStep === 2) {
                const prod = document.getElementById('id_producto_sel').value;
                const cant = document.getElementById('cantidad').value;
                if(!prod) { document.getElementById('error-prod').style.display = 'block'; return; }
                if(!cant || cant <= 0) { alert("Ingrese una cantidad válida"); return; }

                // Llenar Resumen
                document.getElementById('res_comprobante').innerText = document.getElementById('comprobante').value;
                document.getElementById('res_proveedor').innerText = document.getElementById('nombre_proveedor_input').value;
                document.getElementById('res_producto').innerText = document.getElementById('nombre_producto_sel').value;
                document.getElementById('res_cantidad').innerText = cant;
            }
            changeStep(currentStep + 1);
        };

        btnPrev.onclick = () => changeStep(currentStep - 1);

        function changeStep(step) {
            document.getElementById(`step-${currentStep}`).classList.remove('active');
            document.getElementById(`step-indicator-${currentStep}`).classList.remove('active');
            if(step > currentStep) document.getElementById(`step-indicator-${currentStep}`).classList.add('completed');
            
            currentStep = step;
            document.getElementById(`step-${currentStep}`).classList.add('active');
            document.getElementById(`step-indicator-${currentStep}`).classList.add('active');

            btnPrev.disabled = (currentStep === 1);
            btnNext.style.display = (currentStep === 3) ? 'none' : 'inline-block';
            btnSubmit.style.display = (currentStep === 3) ? 'inline-block' : 'none';
        }

        // ----------------------------------------------------------
        // ENVÍO FORMULARIO
        // ----------------------------------------------------------
        document.getElementById('wizardForm').addEventListener('submit', function(e) {
            e.preventDefault();
            if(!confirm("¿Registrar Ingreso?")) return;

            const formData = new FormData(this);
            fetch('../../Controlador/MateriaPrimaControlador.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status) { alert("✅ " + data.msg); location.reload(); }
                else { alert("❌ " + data.msg); }
            })
            .catch(err => alert("Error: " + err));
        });

        // ----------------------------------------------------------
        // MODAL NUEVO PROVEEDOR (Actualización en tiempo real)
        // ----------------------------------------------------------
        document.getElementById('formNuevoProveedor').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('../../Controlador/proveedorControlador.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status) {
                    alert("✅ " + data.msg);
                    cerrarModal();
                    
                    // Agregar proveedor a la lista en memoria y re-renderizar
                    const nuevoProv = {
                        ID_PROVEEDOR: data.id,
                        RAZONSOCIAL: data.nombre,
                        RUC: formData.get('ruc')
                    };
                    proveedoresData.unshift(nuevoProv); // Agregar al principio
                    renderizarProveedores(proveedoresData);
                    
                    // Auto-seleccionar el primero (el nuevo)
                    const firstRow = document.querySelector('#tablaProveedoresBody tr');
                    if(firstRow) seleccionarProveedor(firstRow, nuevoProv);

                } else {
                    alert("❌ Error: " + data.msg);
                }
            });
        });
    });

    window.abrirModal = () => document.getElementById('modalProveedor').style.display = 'flex';
    window.cerrarModal = () => document.getElementById('modalProveedor').style.display = 'none';
    </script>
</body>
</html>