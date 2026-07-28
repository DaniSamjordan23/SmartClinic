<div class="container section-pad">

    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:16px; margin-bottom:16px;">
        <h2 style="font-size:3rem; color:#111827;">Inventario de Medicamentos</h2>

        {{if showCrudActions}}
        <button type="button" class="btn btn--primary"
                style="background:#0260CB; color:white; border:none; padding:8px 12px; border-radius:8px; cursor:pointer; font-weight:600;"
                onclick="window.location.href='index.php?page=InventarioController&action=create'">
            + Nuevo medicamento
        </button>
        {{endif showCrudActions}}
    </div>

    {{if error}}
    <div style="background:#FEE2E2; border:1px solid #FCA5A5; border-radius:12px; padding:1rem; margin-bottom:1.5rem; color:#991B1B;">
        {{error}}
    </div>
    {{endif error}}

    {{if success}}
    <div style="background:#DCFCE7; border:1px solid #86EFAC; border-radius:12px; padding:1rem; margin-bottom:1.5rem; color:#166534;">
        {{success}}
    </div>
    {{endif success}}

    <!-- ===== CARDS DE RESUMEN ===== -->
    {{with resumen}}
    <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:12px; margin-bottom:24px;">
        <div style="background:#fff; border-radius:14px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,.06); border-left:5px solid #0260CB;">
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700;">Total</div>
            <div style="font-size:2rem; font-weight:800; color:#0b4bb8;">{{total}}</div>
        </div>
        <div style="background:#fff; border-radius:14px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,.06); border-left:5px solid #16A34A;">
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700;">Disponibles</div>
            <div style="font-size:2rem; font-weight:800; color:#16A34A;">{{disponibles}}</div>
        </div>
        <div style="background:#fff; border-radius:14px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,.06); border-left:5px solid #D97706;">
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700;">Pocas existencias</div>
            <div style="font-size:2rem; font-weight:800; color:#D97706;">{{pocas}}</div>
        </div>
        <div style="background:#fff; border-radius:14px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,.06); border-left:5px solid #DC2626;">
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700;">Agotados</div>
            <div style="font-size:2rem; font-weight:800; color:#DC2626;">{{agotados}}</div>
        </div>
        <div style="background:#fff; border-radius:14px; padding:16px; box-shadow:0 4px 14px rgba(0,0,0,.06); border-left:5px solid #6B7280;">
            <div style="font-size:.75rem; text-transform:uppercase; letter-spacing:.05em; color:#64748b; font-weight:700;">Inactivos</div>
            <div style="font-size:2rem; font-weight:800; color:#6B7280;">{{inactivos}}</div>
        </div>
    </div>
    {{endwith resumen}}

    <!-- ===== BUSCADOR Y FILTROS ===== -->
    <div class="list-toolbar">
        <form method="GET" action="index.php" class="toolbar-form">
            <input type="hidden" name="page" value="InventarioController" />
            <input type="hidden" name="action" value="index" />

            <div class="toolbar-row">
                <div class="toolbar-field">
                    <label>Buscar</label>
                    <input type="search" name="search" value="{{searchValue}}" placeholder="Buscar por nombre, código o descripción" />
                </div>

                <div class="toolbar-field">
                    <label>Estado</label>
                    <select name="estado">
                        {{foreach estadoOptions}}
                        <option value="{{value}}" {{if selected}}selected{{endif selected}}>{{label}}</option>
                        {{endfor estadoOptions}}
                    </select>
                </div>

                <button type="submit" class="btn btn--primary toolbar-submit">
                    Buscar
                </button>
            </div>
        </form>
    </div>

    <!-- ===== TABLA PRINCIPAL ===== -->
    <div style="background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.08);">
        <div class="table-responsive">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#033B9F; color:white;">
                        <th style="padding:15px; text-align:left;">Código</th>
                        <th style="padding:15px; text-align:left;">Nombre</th>
                        <th style="padding:15px; text-align:left;">Presentación</th>
                        <th style="padding:15px; text-align:center;">Cantidad</th>
                        <th style="padding:15px; text-align:center;">Estado</th>
                        <th style="padding:15px; text-align:left;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    {{foreach medicamentos}}
                    <tr style="border-bottom:1px solid #E5E7EB;">
                        <td style="padding:14px; vertical-align:middle; font-weight:600;">{{codigo}}</td>
                        <td style="padding:14px; vertical-align:middle;">{{nombre}}</td>
                        <td style="padding:14px; vertical-align:middle; color:#475569;">{{presentacion}}</td>
                        <td style="padding:14px; vertical-align:middle; text-align:center; font-weight:700;">{{cantidad}}</td>
                        <td style="padding:14px; vertical-align:middle; text-align:center;">
                            {{if estado_codigo}}
                            <span class="inv-badge inv-{{estado_codigo}}">{{estado_label}}</span>
                            {{endif estado_codigo}}
                        </td>
                        <td style="padding:14px; vertical-align:middle;">
                            {{if ~showCrudActions}}
                            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                                <button type="button" class="inv-btn inv-btn-green"
                                        onclick="invOpenStock({{id}}, '{{nombre}}', 'aumentar')">+ Existencias</button>
                                <button type="button" class="inv-btn inv-btn-orange"
                                        onclick="invOpenStock({{id}}, '{{nombre}}', 'descontar')">- Descontar</button>
                                <a href="index.php?page=InventarioController&action=edit&id={{id}}" class="inv-btn inv-btn-blue">Editar</a>
                                <a href="index.php?page=InventarioController&action=toggle&id={{id}}"
                                   onclick="return confirm('¿Cambiar el estado activo/inactivo de este medicamento?')"
                                   class="inv-btn inv-btn-gray">
                                   {{if activo}}Desactivar{{endif activo}}{{ifnot activo}}Activar{{endifnot activo}}
                                </a>
                            </div>
                            {{endif ~showCrudActions}}
                            {{ifnot ~showCrudActions}}
                            <span style="color:#475569; font-size:.9rem;">Solo lectura</span>
                            {{endifnot ~showCrudActions}}
                        </td>
                    </tr>
                    {{endfor medicamentos}}
                </tbody>
            </table>
        </div>

        {{ifnot medicamentos}}
        <div style="padding:2rem; text-align:center; color:#64748b;">
            No hay medicamentos que coincidan con la búsqueda.
        </div>
        {{endifnot medicamentos}}
    </div>
</div>

<!-- ===== MODAL PARA EXISTENCIAS ===== -->
{{if showCrudActions}}
<div id="invStockModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.55); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:16px; padding:24px; width:92%; max-width:420px; box-shadow:0 20px 60px rgba(0,0,0,.25);">
        <h3 id="invStockTitle" style="color:#033B9F; margin-bottom:6px; font-size:1.4rem;">Existencias</h3>
        <p id="invStockSubtitle" style="color:#64748b; margin-bottom:18px; font-size:.95rem;"></p>

        <form method="POST" action="index.php?page=InventarioController&action=stock">
            <input type="hidden" name="id" id="invStockId" value="" />
            <input type="hidden" name="tipo" id="invStockTipo" value="aumentar" />

            <div class="form-group" style="margin-bottom:18px;">
                <label>Cantidad</label>
                <input type="number" name="cantidad" id="invStockCantidad" min="1" step="1" required
                       style="width:100%; padding:10px; border:1px solid #CBD5E1; border-radius:8px;" placeholder="Ej: 10" />
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn btn--outline" onclick="invCloseStock()">Cancelar</button>
                <button type="submit" class="btn btn--primary" id="invStockSubmit">Guardar</button>
            </div>
        </form>
    </div>
</div>
{{endif showCrudActions}}

<style>
    .inv-badge {
        display:inline-block;
        padding:4px 12px;
        border-radius:999px;
        font-size:.78rem;
        font-weight:700;
        white-space:nowrap;
    }
    .inv-disponible { background:#DCFCE7; color:#166534; }
    .inv-pocas      { background:#FEF3C7; color:#92400E; }
    .inv-agotado    { background:#FEE2E2; color:#991B1B; }
    .inv-inactivo   { background:#E5E7EB; color:#374151; }

    .inv-btn {
        border:none;
        padding:7px 12px;
        border-radius:8px;
        cursor:pointer;
        text-decoration:none;
        font-weight:600;
        font-size:.85rem;
        color:#fff;
        display:inline-block;
    }
    .inv-btn-green  { background:#16A34A; }
    .inv-btn-orange { background:#D97706; }
    .inv-btn-blue   { background:#0260CB; }
    .inv-btn-gray   { background:#6B7280; }

    @media (max-width: 900px) {
        .container.section-pad div[style*="grid-template-columns:repeat(5"] {
            grid-template-columns:repeat(2, 1fr) !important;
        }
    }
</style>

<script>
    function invOpenStock(id, nombre, tipo) {
        var modal = document.getElementById('invStockModal');
        if (!modal) return;
        document.getElementById('invStockId').value = id;
        document.getElementById('invStockTipo').value = tipo;

        var title = document.getElementById('invStockTitle');
        var subtitle = document.getElementById('invStockSubtitle');
        var submit = document.getElementById('invStockSubmit');

        if (tipo === 'descontar') {
            title.textContent = 'Descontar existencias';
            subtitle.textContent = 'Medicamento: ' + nombre;
            submit.textContent = 'Descontar';
        } else {
            title.textContent = 'Registrar / aumentar existencias';
            subtitle.textContent = 'Medicamento: ' + nombre;
            submit.textContent = 'Aumentar';
        }

        document.getElementById('invStockCantidad').value = '';
        modal.style.display = 'flex';
    }

    function invCloseStock() {
        var modal = document.getElementById('invStockModal');
        if (modal) modal.style.display = 'none';
    }

    document.addEventListener('click', function (e) {
        var modal = document.getElementById('invStockModal');
        if (modal && e.target === modal) invCloseStock();
    });
</script>
