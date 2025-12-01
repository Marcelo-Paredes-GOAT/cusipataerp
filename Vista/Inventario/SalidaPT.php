<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../Archivo/Login.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Salida Producto Terminado (Ventas)</title>
    <link rel="stylesheet" href="../../css/estilos.css">
    <style>
        /* ESTILOS WIZARD (Rojo para Salida) */
        .wizard-container {
            max-width: 950px; margin: 2rem auto; background: white;
            padding: 2.5rem; border-radius: var(--radius); box-shadow: var(--shadow);
            border-top: 5px solid #ef4444;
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
        .step.active { border-color: #ef4444; background: #ef4444; color: white; transform: scale(1.1); }
        .step.completed { border-color: #b91c1c; background: #b91c1c; color: white; }

        .step-content { display: none; animation: fadeIn 0.4s ease-out; }
        .step-content.active { display: block; }

        /* --- ESTILOS PARA TABLAS BUSCABLES (Clientes y Productos) --- */
        .search-container { position: relative; margin-bottom: 10px; }
        .search-input {
            width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 8px;
            font-size: 1rem; outline: none; transition: border 0.3s;
            background: #f9fafb url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="%23999" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/></svg>') no-repeat 98% center;
        }
        .search-input:focus { border-color: #ef4444; }

        .table-scroll-wrapper {
            max-height: 250px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px;
        }
        .interactive-table { width: 100%; border-collapse: collapse; }
        .interactive-table th { position: sticky; top: 0; background: #f3f4f6; padding: 10px; text-align: left; font-size: 0.9rem; color: #4b5563; z-index: 10; }
        .interactive-table td { padding: 10px; border-bottom: 1px solid #f3f4f6; cursor: pointer; transition: background 0.2s; font-size: 0.95rem; }
        
        /* Efecto Selección */
        .selectable-row:hover { background-color: #fef2f2; }
        .selectable-row.selected { background-color: #fee2e2; border-left: 4px solid #ef4444; }
        .selectable-row.selected td { font-weight: bold; color: #b91c1c; }
        
        .badge-gray { padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; background: #e5e7eb; color: #374151; }
        .badge-green { color: #059669; font-weight: bold; }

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
            <h2 style="text-align:center; color:#b91c1c; margin-bottom:2rem;">Salida / Venta de Producto</h2>
            
            <div class="steps">
                <div class="step active" id="step-ind-1">1</div>
                <div class="step" id="step-ind-2">2</div>
                <div class="step" id="step-ind-3">3</div>
            </div>

            <form id="wizardForm">
                
                <div class="step-content active" id="step-1">
                    <h3>1. Datos del Cliente</h3>
                    
                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
                        <div class="form-group">
                            <label>Fecha Venta</label>
                            <input type="text" id="fecha" readonly style="background:#f1f5f9;">
                        </div>
                        <div class="form-group">
                            <label>Comprobante</label>
                            <input type="text" id="comprobante" readonly style="background:#f1f5f9; font-weight:bold; color:#ef4444;">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Buscar Cliente:</label>
                        <div style="display:flex; gap:10px; margin-bottom:10px;">
                            <div class="search-container" style="flex:1;">
                                <input type="text" id="buscadorCliente" class="search-input" placeholder="Escriba Nombre o RUC...">
                            </div>
                            <button type="button" class="btn btn-success" onclick="abrirModal()" style="height:45px; white-space:nowrap;">+ Nuevo Cliente</button>
                        </div>

                        <div class="table-scroll-wrapper">
                            <table class="interactive-table">
                                <thead>
                                    <tr>
                                        <th>Razón Social / Nombre</th>
                                        <th width="130">RUC / DNI</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaClientesBody">
                                    </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" id="id_cliente_sel">
                        <input type="hidden" id="nombre_cliente_sel">
                        <p id="error-cli" style="color:#ef4444; font-size:0.9rem; display:none; margin-top:5px;">⚠ Debe seleccionar un cliente de la lista.</p>
                    </div>
                </div>

                <div class="step-content" id="step-2">
                    <h3>2. Selección de Producto</h3>
                    
                    <div class="form-group">
                        <label>Buscar Producto:</label>
                        <div class="search-container">
                            <input type="text" id="buscadorProducto" class="search-input" placeholder="Escriba el nombre del producto...">
                        </div>
                        
                        <div class="table-scroll-wrapper">
                            <table class="interactive-table">
                                <thead>
                                    <tr>
                                        <th>Nombre Producto</th>
                                        <th width="80">Stock</th>
                                        <th width="100">Precio</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaProductosBody">
                                    </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" id="id_producto_sel">
                        <input type="hidden" id="nombre_producto_sel">
                        <p id="error-prod" style="color:#ef4444; font-size:0.9rem; display:none; margin-top:5px;">⚠ Seleccione un producto.</p>
                    </div>

                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-top:1.5rem;">
                        <div class="form-group">
                            <label>Stock Disp:</label>
                            <input type="text" id="stock_display" readonly style="background:#f1f5f9; color:#ef4444; font-weight:bold;">
                        </div>
                        <div class="form-group">
                            <label>Precio Unitario (S/.):</label>
                            <input type="text" id="precio_display" readonly style="background:#f1f5f9;">
                        </div>
                    </div>

                    <div class="form-grid" style="display:grid; grid-template-columns: 1fr 1fr; gap:1.5rem; margin-top:1.5rem;">
                        <div class="form-group">
                            <label>Cantidad a Vender:</label>
                            <input type="number" id="cantidad" min="1" placeholder="0" style="padding:10px; border:1px solid #ccc; border-radius:6px;" disabled>
                        </div>
                        <div class="form-group">
                            <label>Total Estimado (S/.):</label>
                            <input type="text" id="total_display" readonly style="background:#fff7ed; color:#b91c1c; font-weight:bold; font-size:1.2rem;">
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:15px;">
                        <label>Estado del Pedido:</label>
                        <select id="estado_pedido" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px;">
                            <option value="Completado">Completado (Entregado)</option>
                            <option value="Pendiente">Pendiente de Pago</option>
                        </select>
                    </div>
                </div>

                <div class="step-content" id="step-3">
                    <h3>3. Confirmar Venta</h3>
                    <div style="background:#fef2f2; padding:1.5rem; border-radius:8px; border:1px solid #fee2e2;">
                        <p><strong>Comprobante:</strong> <span id="res_comp"></span></p>
                        <p><strong>Cliente:</strong> <span id="res_cli"></span></p>
                        <p><strong>Producto:</strong> <span id="res_prod"></span></p>
                        <p><strong>Cantidad:</strong> <span id="res_cant"></span></p>
                        <p><strong>Total a Pagar:</strong> <span id="res_total" style="font-size:1.3rem; color:#b91c1c; font-weight:bold;"></span></p>
                    </div>
                </div>

                <div style="display:flex; justify-content:space-between; margin-top:2rem;">
                    <button type="button" id="prevBtn" class="btn btn-secondary" disabled>Anterior</button>
                    <div>
                        <button type="button" id="nextBtn" class="btn btn-primary" style="background:#ef4444;">Siguiente</button>
                        <button type="submit" id="submitBtn" class="btn btn-success" style="display:none;">Confirmar Venta</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <div id="modalCliente" class="modal-overlay">
        <div class="modal-content">
            <h3 style="margin-bottom:1rem;">Nuevo Cliente</h3>
            <form id="formNuevoCli">
                <input type="hidden" name="accion" value="crear_cliente">
                <div class="form-group"><label>Razón Social / Nombre:</label><input type="text" name="razon_social" required style="width:100%; padding:8px;"></div>
                <div class="form-group"><label>RUC / DNI:</label><input type="text" name="ruc" required style="width:100%; padding:8px;"></div>
                <div class="form-group"><label>Dirección:</label><input type="text" name="direccion" style="width:100%; padding:8px;"></div>
                <div class="form-group"><label>Teléfono:</label><input type="text" name="telefono" style="width:100%; padding:8px;"></div>
                <div style="margin-top:1.5rem; text-align:right;">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    let productosData = []; 
    let clientesData = [];

    document.addEventListener("DOMContentLoaded", function() {
        console.log("Iniciando Módulo Ventas Full Table...");
        
        // 1. Cargar Datos Iniciales
        fetch('../../Controlador/SalidaPTControlador.php?accion=init')
        .then(res => res.json())
        .then(data => {
            if(data.error) { alert(data.error); return; }
            
            document.getElementById('fecha').value = data.fecha_hoy;
            document.getElementById('comprobante').value = data.nuevo_comprobante;
            
            // Guardar datos en memoria
            productosData = data.productos;
            clientesData = data.clientes;

            // Renderizar Tablas
            renderizarTablaClientes(clientesData);
            renderizarTablaProductos(productosData);
        });

        // --- LÓGICA CLIENTES ---
        function renderizarTablaClientes(lista) {
            const tbody = document.getElementById('tablaClientesBody');
            tbody.innerHTML = ''; 
            if(lista.length === 0) {
                tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; padding:20px;">No hay clientes.</td></tr>';
                return;
            }
            lista.forEach(c => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-cliente';
                tr.dataset.id = c.ID_CLIENTE; // ID para referencia
                tr.innerHTML = `<td>${c.RAZONSOCIAL}</td><td><span class="badge-gray">${c.RUC || '-'}</span></td>`;
                tr.onclick = () => seleccionarCliente(tr, c);
                tbody.appendChild(tr);
            });
        }

        function seleccionarCliente(tr, c) {
            document.querySelectorAll('.row-cliente').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');
            document.getElementById('id_cliente_sel').value = c.ID_CLIENTE;
            document.getElementById('nombre_cliente_sel').value = c.RAZONSOCIAL;
            document.getElementById('error-cli').style.display = 'none';
        }

        // Buscador Cliente
        document.getElementById('buscadorCliente').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filter = clientesData.filter(c => c.RAZONSOCIAL.toLowerCase().includes(term) || (c.RUC && c.RUC.includes(term)));
            renderizarTablaClientes(filter);
        });

        // --- LÓGICA PRODUCTOS ---
        function renderizarTablaProductos(lista) {
            const tbody = document.getElementById('tablaProductosBody');
            tbody.innerHTML = '';
            if(lista.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; padding:20px;">No hay productos.</td></tr>';
                return;
            }
            lista.forEach(p => {
                let tr = document.createElement('tr');
                tr.className = 'selectable-row row-producto';
                tr.innerHTML = `<td>${p.NOMBRE}</td><td><span class="badge-gray">${p.STOCK}</span></td><td class="badge-green">S/. ${p.PRECIOUNITARIO}</td>`;
                tr.onclick = () => seleccionarProducto(tr, p);
                tbody.appendChild(tr);
            });
        }

        function seleccionarProducto(tr, p) {
            document.querySelectorAll('.row-producto').forEach(r => r.classList.remove('selected'));
            tr.classList.add('selected');
            
            document.getElementById('id_producto_sel').value = p.ID_PRODUCTOTERMINADO;
            document.getElementById('nombre_producto_sel').value = p.NOMBRE;
            document.getElementById('stock_display').value = p.STOCK;
            document.getElementById('precio_display').value = p.PRECIOUNITARIO;
            
            // Resetear cantidad
            const inp = document.getElementById('cantidad');
            inp.disabled = false; inp.value = ''; inp.focus();
            document.getElementById('total_display').value = '0.00';
            document.getElementById('error-prod').style.display = 'none';
        }

        // Buscador Producto
        document.getElementById('buscadorProducto').addEventListener('keyup', function(e) {
            const term = e.target.value.toLowerCase();
            const filter = productosData.filter(p => p.NOMBRE.toLowerCase().includes(term));
            renderizarTablaProductos(filter);
        });

        // Cálculo automático
        document.getElementById('cantidad').addEventListener('input', function() {
            const cant = parseInt(this.value) || 0;
            const precio = parseFloat(document.getElementById('precio_display').value) || 0;
            document.getElementById('total_display').value = (cant * precio).toFixed(2);
        });

        // --- WIZARD NAVEGACIÓN ---
        let step = 1;
        document.getElementById('nextBtn').onclick = () => {
            // Validación Paso 1 (Cliente)
            if(step===1) {
                if(!document.getElementById('id_cliente_sel').value) {
                    document.getElementById('error-cli').style.display = 'block';
                    return;
                }
            }
            
            // Validación Paso 2 (Producto)
            if(step===2) {
                const idProd = document.getElementById('id_producto_sel').value;
                const cant = parseInt(document.getElementById('cantidad').value);
                const stock = parseInt(document.getElementById('stock_display').value);

                if(!idProd) { document.getElementById('error-prod').style.display = 'block'; return; }
                if(!cant || cant<=0) return alert("Ingrese Cantidad Válida");
                if(cant > stock) return alert(`Stock insuficiente (Máx: ${stock})`);

                // Llenar Resumen
                document.getElementById('res_comp').innerText = document.getElementById('comprobante').value;
                document.getElementById('res_cli').innerText = document.getElementById('nombre_cliente_sel').value;
                document.getElementById('res_prod').innerText = document.getElementById('nombre_producto_sel').value;
                document.getElementById('res_cant').innerText = cant;
                document.getElementById('res_total').innerText = "S/. " + document.getElementById('total_display').value;
            }
            changeStep(step+1);
        };
        document.getElementById('prevBtn').onclick = () => changeStep(step-1);

        function changeStep(n) {
            document.querySelector('.step-content.active').classList.remove('active');
            document.getElementById(`step-${n}`).classList.add('active');
            
            document.getElementById(`step-ind-${step}`).classList.remove('active');
            if(n>step) document.getElementById(`step-ind-${step}`).classList.add('completed');
            document.getElementById(`step-ind-${n}`).classList.add('active');

            step = n;
            document.getElementById('prevBtn').disabled = (step===1);
            document.getElementById('nextBtn').style.display = (step===3) ? 'none' : 'inline-block';
            document.getElementById('submitBtn').style.display = (step===3) ? 'inline-block' : 'none';
        }

        // --- GUARDAR VENTA ---
        document.getElementById('wizardForm').onsubmit = (e) => {
            e.preventDefault();
            if(!confirm("¿Confirmar Venta?")) return;

            const datos = {
                comprobante: document.getElementById('comprobante').value,
                id_cliente: document.getElementById('id_cliente_sel').value,
                id_producto: document.getElementById('id_producto_sel').value,
                cantidad: document.getElementById('cantidad').value,
                estado_pedido: document.getElementById('estado_pedido').value
            };

            fetch('../../Controlador/SalidaPTControlador.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(datos)
            })
            .then(r => r.json())
            .then(d => {
                if(d.status) { alert("✅ "+d.msg); location.reload(); }
                else alert("❌ "+d.msg);
            });
        };

        // --- CREAR NUEVO CLIENTE (Actualización Dinámica) ---
        document.getElementById('formNuevoCli').onsubmit = (e) => {
            e.preventDefault();
            const fd = new FormData(document.getElementById('formNuevoCli'));
            const obj = Object.fromEntries(fd.entries());
            obj.accion = 'crear_cliente';

            fetch('../../Controlador/SalidaPTControlador.php', {
                method: 'POST',
                body: JSON.stringify(obj)
            })
            .then(r => r.json())
            .then(d => {
                if(d.status) {
                    alert("✅ "+d.msg);
                    cerrarModal();
                    
                    // Agregar nuevo cliente a la lista en memoria
                    const nuevoCli = { ID_CLIENTE: d.id, RAZONSOCIAL: d.nombre, RUC: obj.ruc };
                    clientesData.unshift(nuevoCli); // Poner al principio
                    
                    // Re-renderizar tabla y seleccionar automáticamente
                    renderizarTablaClientes(clientesData);
                    
                    // Simular clic en la primera fila (la nueva)
                    const primeraFila = document.querySelector('#tablaClientesBody tr');
                    if(primeraFila) seleccionarCliente(primeraFila, nuevoCli);
                    
                } else alert("❌ "+d.msg);
            });
        };
    });

    window.abrirModal = () => document.getElementById('modalCliente').style.display = 'flex';
    window.cerrarModal = () => document.getElementById('modalCliente').style.display = 'none';
    </script>
</body>
</html>