<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../Archivo/Login.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ingreso de Envases - Wizard</title>
    <link rel="stylesheet" href="../../css/estilos.css">
    <style>
        /* =========================================
           ESTILOS WIZARD (Azul para Ingreso)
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
           ESTILOS TABLAS INTERACTIVAS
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
        
        /* Selección */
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
            background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); z-index: 1000;
            justify-content: center; align-items: center;
        }
        .modal-content {
            background: white; padding: 2rem; border-radius: 12px; width: 100%; max-width: 500px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <?php include(__DIR__ . '/../Includes/header.php'); ?>

    <main class="main-content">
        <div class="wizard-container">
            <h2 style="text-align:center; color:var(--dark); margin-bottom:2rem;">Ingreso de Envases / Embalajes</h2>
            
            <div class="steps">
                <div class="step active" id="step-indicator-1">1</div>
                <div class="step" id="step-indicator-2">2</div>
                <div class="step" id="step-indicator-3">3</div>
            </div>

            <form id="wizardForm">
                <input type="hidden" name="accion" value="ingreso">

                <div class="step-content active" id="step-1">
                    <h3>1. Proveedor y Fecha</h3>
                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
                        <div class="form-group">
                            <label>Fecha</label>
                            <input type="text" name="fecha" id="fecha" readonly style="background:#f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label>Comprobante</label>
                            <input type="text" name="comprobante" id="comprobante" readonly style="background:#f1f5f9; font-weight:bold; color:var(--blue);">
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight:bold;">Buscar Proveedor:</label>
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
                    </div>
                    
                    <input type="hidden" name="nombre_proveedor" id="nombre_proveedor_input">
                    <input type="hidden" name="id_proveedor_mov" id="id_proveedor_mov_input">
                    <p id="error-prov" style="color:#ef4444; display:none; margin-top:5px;">⚠ Seleccione un proveedor.</p>
                </div>

                <div class="step-content" id="step-2">
                    <h3>2. Selección de Envase</h3>
                    
                    <div class="form-group">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                            <label style="font-weight:bold;">Buscar Envase:</label>
                            <button type="button" class="btn btn-secondary" onclick="abrirModalEnvase()" style="padding:5px 15px; font-size:0.9rem;">+ Nuevo</button>
                        </div>
                        
                        <div class="search-container">
                            <input type="text" id="buscadorEnvase" class="search-input" placeholder="Escriba el nombre del envase...">
                        </div>

                        <div class="table-scroll-wrapper">
                            <table class="interactive-table">
                                <thead>
                                    <tr>
                                        <th>Nombre Envase</th>
                                        <th width="100">Stock Actual</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaEnvasesBody">
                                    </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" name="id_envase" id="id_envase_sel">
                        <input type="hidden" id="nombre_envase_sel">
                        <p id="error-env" style="color:#ef4444; display:none; margin-top:5px;">⚠ Seleccione un envase.</p>
                    </div>

                    <div class="form-group" style="margin-top:1.5rem;">
                        <label>Cantidad:</label>
                        <input type="number" name="cantidad" id="cantidad" min="1" placeholder="Ej: 100" style="width:100%; padding:12px; border:1px solid #ccc; border-radius:8px; font-size:1.1rem;" disabled required>
                    </div>
                </div>

                <div class="step-content" id="step-3">
                    <h3>3. Confirmar Ingreso</h3>
                    <div class="summary-box">
                        <div class="summary-item"><span class="summary-label">Comprobante:</span> <span class="summary-val" id="res_comprobante"></span></div>
                        <div class="summary-item"><span class="summary-label">Proveedor:</span> <span class="summary-val" id="res_proveedor"></span></div>
                        <div class="summary-item"><span class="summary-label">Envase:</span> <span class="summary-val" id="res_envase"></span></div>
                        <div class="summary-item"><span class="summary-label">Cantidad:</span> <span class="summary-val" id="res_cantidad" style="color:var(--blue); font-weight:bold;"></span></div>
                    </div>
                </div>

                <div style="display:flex; justify-content:space-between; margin-top:2rem;">
                    <button type="button" id="prevBtn" class="btn btn-secondary" disabled>Anterior</button>
                    <div>
                        <button type="button" id="nextBtn" class="btn btn-primary">Siguiente</button>
                        <button type="submit" id="submitBtn" class="btn btn-success" style="display:none;">Registrar</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <div id="modalEnvase" class="modal-overlay">
        <div class="modal-content">
            <h3 style="margin-bottom:1rem; border-bottom:1px solid #eee; padding-bottom:10px;">Registrar Nuevo Envase</h3>
            <form id="formNuevoEnvase">
                <input type="hidden" name="accion" value="crear_envase">
                
                <div class="form-group">
                    <label>Nombre del Envase:</label>
                    <input type="text" name="nombre" required placeholder="Ej: Caja Cartón Grande" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                </div>
                
                <div class="form-group" style="margin-top:10px;">
                    <label>Stock Inicial:</label>
                    <input type="number" name="stock" value="0" min="0" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                </div>

                <div class="form-group" style="margin-top:10px;">
                    <label>Proveedor Asociado:</label>
                    <select name="id_proveedor" id="selectProvModal" required style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                        </select>
                </div>

                <div style="margin-top:1.5rem; text-align:right; gap:10px; display:flex; justify-content:end;">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModalEnvase()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let proveedoresData = [];
    let envasesData = [];

    document.addEventListener("DOMContentLoaded", function() {
        console.log("Iniciando...");

        // 1. Cargar Datos
        fetch('../../Controlador/EnvaseControlador.php?accion=init')
        .then(res => res.json())
        .then(data => {
            if(data.error) { alert(data.error); return; }

            document.getElementById('fecha').value = data.fecha_hoy;
            document.getElementById('comprobante').value = data.nuevo_codigo;
            
            // Guardar datos
            proveedoresData = data.proveedores || [];
            envasesData = data.envases || [];

            // Renderizar Tablas
            renderizarProveedores(proveedoresData);
            renderizarEnvases(envasesData);

            // Llenar Select Modal
            const selModal = document.getElementById('selectProvModal');
            data.proveedores.forEach(p => {
                let opt = document.createElement('option');
                opt.value = p.ID_PROVEEDOR;
                opt.text = p.RAZONSOCIAL;
                selModal.appendChild(opt);
            });
        })
        .catch(err => console.error("Error init:", err));

        // -----------------------------------------------
        // LÓGICA DE PROVEEDORES (Paso 1)
        // -----------------------------------------------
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
            document.getElementById('id_proveedor_mov_input').value = prov.ID_PROVEEDOR;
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

        // -----------------------------------------------
        // LÓGICA DE ENVASES (Paso 2)
        // -----------------------------------------------
        function renderizarEnvases(lista) {
            const tbody = document.getElementById('tablaEnvasesBody');
            tbody.innerHTML = '';
            if(lista.length === 0) { tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; padding:15px;">No hay envases</td></tr>'; return; }

            lista.forEach(env => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-env';
                tr.innerHTML = `<td>${env.NOMBRE}</td><td><span class="badge-gray">${env.STOCK}</span></td>`;
                tr.onclick = () => seleccionarEnvase(tr, env);
                tbody.appendChild(tr);
            });
        }

        function seleccionarEnvase(tr, env) {
            document.querySelectorAll('.row-env').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');
            document.getElementById('id_envase_sel').value = env.ID_ENVASE;
            document.getElementById('nombre_envase_sel').value = env.NOMBRE;
            
            const inp = document.getElementById('cantidad');
            inp.disabled = false;
            inp.focus();
            document.getElementById('error-env').style.display = 'none';
        }

        document.getElementById('buscadorEnvase').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filtrados = envasesData.filter(e => e.NOMBRE.toLowerCase().includes(term));
            renderizarEnvases(filtrados);
        });

        // -----------------------------------------------
        // WIZARD NAVEGACIÓN
        // -----------------------------------------------
        let step = 1;
        const btnNext = document.getElementById('nextBtn');
        const btnPrev = document.getElementById('prevBtn');

        btnNext.onclick = () => {
            // Paso 1
            if(step===1 && !document.getElementById('id_proveedor_mov_input').value) {
                document.getElementById('error-prov').style.display = 'block';
                return;
            }
            // Paso 2
            if(step===2) {
                if(!document.getElementById('id_envase_sel').value) {
                    document.getElementById('error-env').style.display = 'block';
                    return;
                }
                const cant = document.getElementById('cantidad').value;
                if(!cant || cant <= 0) { alert("Ingrese una cantidad válida"); return; }

                // Resumen
                document.getElementById('res_comprobante').innerText = document.getElementById('comprobante').value;
                document.getElementById('res_proveedor').innerText = document.getElementById('nombre_proveedor_input').value;
                document.getElementById('res_envase').innerText = document.getElementById('nombre_envase_sel').value;
                document.getElementById('res_cantidad').innerText = cant;
            }
            changeStep(step+1);
        };
        btnPrev.onclick = () => changeStep(step-1);

        function changeStep(n) {
            document.querySelector(`#step-${step}`).classList.remove('active');
            document.querySelector(`#step-indicator-${step}`).classList.remove('active');
            if(n > step) document.querySelector(`#step-indicator-${step}`).classList.add('completed');
            step = n;
            document.querySelector(`#step-${step}`).classList.add('active');
            document.querySelector(`#step-indicator-${step}`).classList.add('active');
            
            btnPrev.disabled = (step===1);
            btnNext.style.display = (step===3) ? 'none' : 'inline-block';
            document.getElementById('submitBtn').style.display = (step===3) ? 'inline-block' : 'none';
        }

        // -----------------------------------------------
        // SUBMIT FORMS
        // -----------------------------------------------
        document.getElementById('wizardForm').onsubmit = (e) => {
            e.preventDefault();
            if(!confirm("¿Confirmar Ingreso?")) return;
            const fd = new FormData(document.getElementById('wizardForm'));
            fetch('../../Controlador/EnvaseControlador.php', { method:'POST', body:fd })
            .then(r=>r.json()).then(d => {
                if(d.status) { alert("✅ " + d.msg); location.reload(); }
                else { alert("❌ " + d.msg); }
            });
        };

        // Nuevo Envase (Update Dinámico)
        document.getElementById('formNuevoEnvase').onsubmit = (e) => {
            e.preventDefault();
            const fd = new FormData(document.getElementById('formNuevoEnvase'));
            fetch('../../Controlador/EnvaseControlador.php', { method:'POST', body:fd })
            .then(r=>r.json()).then(d => {
                if(d.status) {
                    alert("✅ " + d.msg);
                    cerrarModalEnvase();
                    
                    // Agregar a lista y renderizar
                    const nuevo = {
                        ID_ENVASE: d.id,
                        NOMBRE: d.nombre,
                        STOCK: d.stock
                    };
                    envasesData.unshift(nuevo);
                    renderizarEnvases(envasesData);
                    
                    // Auto-seleccionar
                    const firstRow = document.querySelector('#tablaEnvasesBody tr');
                    if(firstRow) seleccionarEnvase(firstRow, nuevo);
                } else {
                    alert("❌ " + d.msg);
                }
            });
        };
    });

    window.abrirModalEnvase = () => document.getElementById('modalEnvase').style.display = 'flex';
    window.cerrarModalEnvase = () => document.getElementById('modalEnvase').style.display = 'none';
    </script>
</body>
</html>