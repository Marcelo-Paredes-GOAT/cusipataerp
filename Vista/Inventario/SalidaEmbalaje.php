<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../Archivo/Login.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Salida de Envases - Wizard</title>
    <link rel="stylesheet" href="../../css/estilos.css">
    <style>
        /* =========================================
           ESTILOS WIZARD (Naranja/Rojo para SALIDA)
           ========================================= */
        .wizard-container {
            max-width: 900px; margin: 2rem auto; background: white;
            padding: 2.5rem; border-radius: var(--radius); box-shadow: var(--shadow);
            border-top: 5px solid #f97316;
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
        .step.active { border-color: #f97316; background: #f97316; color: white; transform: scale(1.1); }
        .step.completed { border-color: #ea580c; background: #ea580c; color: white; }

        .step-content { display: none; animation: fadeIn 0.4s ease-out; }
        .step-content.active { display: block; }

        /* =========================================
           ESTILOS TABLA INTERACTIVA
           ========================================= */
        .search-container { position: relative; margin-bottom: 10px; }
        .search-input {
            width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px;
            font-size: 1rem; outline: none; transition: border 0.3s;
            background: #f9fafb url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%23999" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/></svg>') no-repeat 98% center;
        }
        .search-input:focus { border-color: #f97316; }

        .table-scroll-wrapper {
            max-height: 250px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 1rem;
        }
        .interactive-table { width: 100%; border-collapse: collapse; }
        .interactive-table th { position: sticky; top: 0; background: #fff7ed; padding: 10px; text-align: left; font-size: 0.9rem; color: #c2410c; z-index: 10; }
        .interactive-table td { padding: 10px; border-bottom: 1px solid #f3f4f6; cursor: pointer; transition: background 0.2s; font-size: 0.95rem; }
        
        /* Selección */
        .selectable-row:hover { background-color: #ffedd5; }
        .selectable-row.selected { background-color: #fed7aa; border-left: 4px solid #f97316; }
        .selectable-row.selected td { font-weight: bold; color: #c2410c; }

        .badge-stock { padding: 2px 8px; border-radius: 12px; font-size: 0.85rem; background: #e5e7eb; color: #374151; font-weight: bold; }

        /* Resumen */
        .summary-box { background: #fff7ed; border: 1px solid #ffedd5; border-radius: 8px; padding: 1.5rem; }
        .summary-item { display: flex; justify-content: space-between; margin-bottom: 12px; border-bottom: 1px dashed #fdba74; padding-bottom: 5px; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

    <?php include(__DIR__ . '/../Includes/header.php'); ?>

    <main class="main-content">
        <div class="wizard-container">
            <h2 style="text-align:center; color:#c2410c; margin-bottom:2rem;">Salida de Envases / Embalajes</h2>
            
            <div class="steps">
                <div class="step active" id="step-indicator-1">1</div>
                <div class="step" id="step-indicator-2">2</div>
                <div class="step" id="step-indicator-3">3</div>
            </div>

            <form id="wizardForm">
                <input type="hidden" name="accion" value="salida">

                <div class="step-content active" id="step-1">
                    <h3>1. Datos de Salida</h3>
                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
                        <div class="form-group">
                            <label>Fecha</label>
                            <input type="text" name="fecha" id="fecha" readonly style="background:#f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label>Comprobante (Auto)</label>
                            <input type="text" name="comprobante" id="comprobante" readonly style="background:#f1f5f9; font-weight:bold; color:#c2410c;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight:bold;">Área de Destino (Solicitante):</label>
                        <select name="destino" id="destino" required style="width:100%; padding:12px; border-radius:8px; border:1px solid #ccc; font-size:1rem;">
                            <option value="">-- Seleccione Área --</option>
                            <option value="Producción">Producción (Proceso)</option>
                            <option value="Embotellado">Embotellado / Envasado</option>
                            <option value="Empaquetado">Empaquetado Final</option>
                            <option value="Mermas">Mermas / Dañados</option>
                            <option value="Ventas">Ventas (Salida Directa)</option>
                        </select>
                    </div>
                </div>

                <div class="step-content" id="step-2">
                    <h3>2. Selección de Envase</h3>
                    
                    <div class="form-group">
                        <label style="font-weight:bold;">Buscar Envase a retirar:</label>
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
                        <input type="hidden" id="stock_hidden">
                        
                        <p id="error-env" style="color:#c2410c; display:none; font-weight:bold; margin-top:5px;">⚠ Seleccione un envase de la lista.</p>
                    </div>

                    <div class="form-group" style="margin-top:1.5rem;">
                        <label style="font-weight:bold;">Cantidad a retirar:</label>
                        <input type="number" name="cantidad" id="cantidad" min="1" placeholder="0" style="width:100%; padding:12px; border:1px solid #ccc; border-radius:8px; font-size:1.1rem;" disabled required>
                        <p id="msg-stock" style="color:#c2410c; font-weight:bold; font-size:0.9rem; margin-top:5px; display:none;"></p>
                    </div>
                </div>

                <div class="step-content" id="step-3">
                    <h3>3. Confirmar Salida</h3>
                    <div class="summary-box">
                        <div class="summary-item"><span class="summary-label">Comprobante:</span> <span class="summary-val" id="res_comprobante"></span></div>
                        <div class="summary-item"><span class="summary-label">Destino:</span> <span class="summary-val" id="res_destino"></span></div>
                        <div class="summary-item"><span class="summary-label">Envase:</span> <span class="summary-val" id="res_envase"></span></div>
                        <div class="summary-item"><span class="summary-label">Cantidad:</span> <span class="summary-val" id="res_cantidad" style="color:#c2410c; font-weight:bold;"></span></div>
                    </div>
                </div>

                <div class="wizard-actions" style="display:flex; justify-content:space-between; margin-top:2rem; padding-top:1rem; border-top:1px solid #eee;">
                    <button type="button" id="prevBtn" class="btn btn-secondary" disabled>Anterior</button>
                    <div>
                        <button type="button" id="nextBtn" class="btn btn-primary" style="background:#f97316; border-color:#f97316;">Siguiente</button>
                        <button type="submit" id="submitBtn" class="btn btn-success" style="display:none;">Confirmar Salida</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <?php include(__DIR__ . '/../Includes/footer.php'); ?>

    <script>
    let envasesData = [];

    document.addEventListener("DOMContentLoaded", function() {
        console.log("Iniciando Módulo Salida Envases...");

        // 1. Cargar Datos Iniciales
        fetch('../../Controlador/EnvaseControlador.php?accion=initSalida')
        .then(res => res.json())
        .then(data => {
            if(data.error) { alert(data.error); return; }

            document.getElementById('fecha').value = data.fecha_hoy;
            document.getElementById('comprobante').value = data.nuevo_codigo;

            // Guardar y Renderizar
            envasesData = data.envases || [];
            renderizarTabla(envasesData);
        })
        .catch(err => console.error("Error init:", err));

        // -----------------------------------------------------
        // RENDERIZAR TABLA
        // -----------------------------------------------------
        function renderizarTabla(lista) {
            const tbody = document.getElementById('tablaEnvasesBody');
            tbody.innerHTML = '';
            
            if(lista.length === 0) {
                tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; padding:15px; color:#666;">No hay envases con stock.</td></tr>';
                return;
            }

            lista.forEach(env => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-env';
                tr.innerHTML = `
                    <td>${env.NOMBRE}</td>
                    <td><span class="badge-stock">${env.STOCK}</span></td>
                `;
                tr.onclick = () => seleccionarEnvase(tr, env);
                tbody.appendChild(tr);
            });
        }

        // -----------------------------------------------------
        // SELECCIÓN Y BÚSQUEDA
        // -----------------------------------------------------
        function seleccionarEnvase(tr, env) {
            // Estilos
            document.querySelectorAll('.row-env').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');

            // Asignar valores
            document.getElementById('id_envase_sel').value = env.ID_ENVASE;
            document.getElementById('nombre_envase_sel').value = env.NOMBRE;
            document.getElementById('stock_hidden').value = env.STOCK;

            // Configurar input cantidad
            const inpCant = document.getElementById('cantidad');
            inpCant.disabled = false;
            inpCant.max = env.STOCK;
            inpCant.value = '';
            inpCant.focus();

            // Mensaje visual
            const msgStock = document.getElementById('msg-stock');
            msgStock.style.display = 'block';
            msgStock.innerText = `⚠ Máximo disponible: ${env.STOCK} unidades`;
            
            document.getElementById('error-env').style.display = 'none';
        }

        document.getElementById('buscadorEnvase').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filtrados = envasesData.filter(e => e.NOMBRE.toLowerCase().includes(term));
            renderizarTabla(filtrados);
        });

        // -----------------------------------------------------
        // WIZARD NAVEGACIÓN
        // -----------------------------------------------------
        let step = 1;
        const btnNext = document.getElementById('nextBtn');
        const btnPrev = document.getElementById('prevBtn');
        const btnSubmit = document.getElementById('submitBtn');

        btnNext.onclick = () => {
            // Validaciones Paso 1
            if(step===1 && !document.getElementById('destino').value) return alert("⚠ Seleccione un área de destino.");
            
            // Validaciones Paso 2
            if(step===2) {
                 const idEnv = document.getElementById('id_envase_sel').value;
                 const cant = parseInt(document.getElementById('cantidad').value);
                 const stock = parseInt(document.getElementById('stock_hidden').value);
                 
                 if(!idEnv) { document.getElementById('error-env').style.display = 'block'; return; }
                 if(!cant || cant <= 0) return alert("⚠ Ingrese una cantidad válida.");
                 if(cant > stock) return alert(`❌ No hay suficiente stock. (Max: ${stock})`);

                 // Llenar resumen
                 document.getElementById('res_comprobante').innerText = document.getElementById('comprobante').value;
                 const dest = document.getElementById('destino');
                 document.getElementById('res_destino').innerText = dest.options[dest.selectedIndex].text;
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

        // -----------------------------------------------------
        // ENVIAR FORMULARIO
        // -----------------------------------------------------
        document.getElementById('wizardForm').onsubmit = (e) => {
            e.preventDefault();
            if(!confirm("¿Confirmar salida de envases?")) return;
            
            const fd = new FormData(document.getElementById('wizardForm'));
            fetch('../../Controlador/EnvaseControlador.php', { method:'POST', body:fd })
            .then(r=>r.json()).then(d => {
                if(d.status) {
                    alert("✅ " + d.msg);
                    location.reload();
                } else {
                    alert("❌ " + d.msg);
                }
            })
            .catch(err => alert("Error de conexión: " + err));
        };
    });
    </script>
</body>
</html>