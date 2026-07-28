<div class="container section-pad">
  <div class="form-card">
    <div style="margin-bottom:30px;">
      <h2 style="color:#033B9F; margin-bottom:10px; font-size:2.2rem;">Editar Medicamento</h2>
      <p style="color:#636366;">Modifica la información del medicamento. Para cambiar las existencias usa los botones de la tabla.</p>
    </div>

    {{if error}}
    <div style="background:#FEE2E2; border:1px solid #FCA5A5; border-radius:12px; padding:1rem; margin-bottom:1.5rem; color:#991B1B;">{{error}}</div>
    {{endif error}}

    {{with medicamento}}
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label>Código</label>
          <input type="text" name="codigo" required maxlength="30" value="{{codigo}}">
        </div>

        <div class="form-group">
          <label>Nombre</label>
          <input type="text" name="nombre" required maxlength="120" value="{{nombre}}">
        </div>

        <div class="form-group">
          <label>Presentación</label>
          <input type="text" name="presentacion" maxlength="80" value="{{presentacion}}">
        </div>

        <div class="form-group">
          <label>Cantidad actual (solo lectura)</label>
          <input type="number" value="{{cantidad}}" disabled style="background:#F1F5F9; color:#64748b;">
        </div>

        <div class="form-group">
          <label>Stock mínimo</label>
          <input type="number" name="stock_minimo" min="0" step="1" required value="{{stock_minimo}}">
        </div>

        <div class="form-group" style="grid-column:1/3;">
          <label>Descripción</label>
          <textarea name="descripcion" maxlength="255" rows="3">{{descripcion}}</textarea>
        </div>
      </div>

      <div class="form-actions">
        <a href="index.php?page=InventarioController&action=index" class="btn btn--outline">Cancelar</a>
        <button type="submit" class="btn btn--primary">Guardar Cambios</button>
      </div>
    </form>
    {{endwith medicamento}}
  </div>
</div>
