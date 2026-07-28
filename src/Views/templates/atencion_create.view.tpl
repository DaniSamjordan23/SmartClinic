<div class="container section-pad">
  <div style="max-width:1100px; margin:0 auto;">
    <h2 style="font-size:2.5rem; color:#111827; margin-bottom:1rem;">Atención médica</h2>

    {{if error}}
    <div style="background:#FEE2E2; border:1px solid #FCA5A5; border-radius:12px; padding:1rem; margin-bottom:1rem; color:#991B1B; font-weight:700;">{{error}}</div>
    {{endif error}}

    {{with cita}}
    <div style="background:#EFF6FF; border:1px solid #BFDBFE; border-radius:16px; padding:1.5rem; margin-bottom:1.5rem;">
      <h3 style="color:#033B9F; margin-bottom:1rem;">Datos de la cita</h3>
      <p><strong>Paciente:</strong> {{paciente_nombres}} {{paciente_apellidos}}</p>
      <p><strong>Médico:</strong> {{medico_nombres}} {{medico_apellidos}}</p>
      <p><strong>Fecha:</strong> {{fecha_hora}}</p>
      <p><strong>Estado actual:</strong> {{nombre_estado}}</p>
    </div>
    {{endwith cita}}

    <form method="POST" style="background:#fff; border-radius:16px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,.08);">
      {{with cita}}<input type="hidden" name="cita_id" value="{{id}}">{{endwith cita}}

      {{with old}}
      <div style="margin-bottom:1rem;">
        <label style="font-weight:700; display:block; margin-bottom:.5rem;">Diagnóstico *</label>
        <textarea name="diagnostico" rows="4" required style="width:100%; padding:1rem; border:1px solid #e2e8f0; border-radius:12px;">{{diagnostico}}</textarea>
      </div>

      <div style="margin-bottom:1rem;">
        <label style="font-weight:700; display:block; margin-bottom:.5rem;">Tratamiento *</label>
        <textarea name="tratamiento" rows="4" required style="width:100%; padding:1rem; border:1px solid #e2e8f0; border-radius:12px;">{{tratamiento}}</textarea>
      </div>

      <div style="margin-bottom:1.5rem;">
        <label style="font-weight:700; display:block; margin-bottom:.5rem;">Observaciones</label>
        <textarea name="observaciones" rows="3" style="width:100%; padding:1rem; border:1px solid #e2e8f0; border-radius:12px;">{{observaciones}}</textarea>
      </div>
      {{endwith old}}

      <h3 style="color:#033B9F; margin:1rem 0;">Medicamentos entregados</h3>
      <p style="color:#64748b; margin-bottom:1rem;">Podés asignar hasta 3 medicamentos. Si no entregaste medicamentos, deja las filas vacías.</p>

      <div style="display:grid; grid-template-columns:1.5fr .6fr .9fr .9fr .9fr;; gap:.75rem; font-weight:700; color:#0f172a; margin-bottom:.5rem;">
        <div>Medicamento</div><div>Cantidad</div><div>Dosis</div><div>Frecuencia</div><div>Duración</div>
      </div>

      <div style="display:grid; grid-template-columns:1.5fr .6fr .9fr .9fr .9fr; gap:.75rem; margin-bottom:.75rem;">
        <select name="medicamento_id[]" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;"><option value="0">-- Seleccionar --</option>{{foreach medicamentos}}<option value="{{id}}">{{nombre}} - Stock: {{cantidad}}</option>{{endfor medicamentos}}</select>
        <input type="number" name="cantidad[]" min="0" value="0" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="dosis[]" placeholder="Ej: 1 tableta" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="frecuencia[]" placeholder="Cada 8 h" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="duracion[]" placeholder="5 dí­as" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
      </div>

      <div style="display:grid; grid-template-columns:1.5fr .6fr .9fr .9fr .9fr; gap:.75rem; margin-bottom:.75rem;">
        <select name="medicamento_id[]" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;"><option value="0">-- Seleccionar --</option>{{foreach medicamentos}}<option value="{{id}}">{{nombre}} - Stock: {{cantidad}}</option>{{endfor medicamentos}}</select>
        <input type="number" name="cantidad[]" min="0" value="0" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="dosis[]" placeholder="Ej: 5 ml" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="frecuencia[]" placeholder="Cada 12 h" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="duracion[]" placeholder="3 dí­as" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
      </div>

      <div style="display:grid; grid-template-columns:1.5fr .6fr .9fr .9fr .9fr; gap:.75rem; margin-bottom:1.5rem;">
        <select name="medicamento_id[]" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;"><option value="0">-- Seleccionar --</option>{{foreach medicamentos}}<option value="{{id}}">{{nombre}} - Stock: {{cantidad}}</option>{{endfor medicamentos}}</select>
        <input type="number" name="cantidad[]" min="0" value="0" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="dosis[]" placeholder="Dosis" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="frecuencia[]" placeholder="Frecuencia" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
        <input type="text" name="duracion[]" placeholder="Duración" style="width:100%; min-width:0; box-sizing:border-box; padding:.65rem; border:1px solid #e2e8f0; border-radius:10px;">
      </div>

      <div style="display:flex; gap:1rem; flex-wrap:wrap;">
        <a href="index.php?page=CitasController&action=index" style="flex:1; min-width:150px; background:#f8fafc; color:#0f172a; padding:0.95rem; border:1px solid #e2e8f0; border-radius:12px; font-weight:700; text-decoration:none; text-align:center;">Cancelar</a>
        <button type="submit" style="flex:1; min-width:150px; background:#0b4bb8; color:#fff; padding:0.95rem; border:none; border-radius:12px; font-weight:700; cursor:pointer;">Guardar atención y completar cita</button>
      </div>
    </form>
  </div>
</div>

