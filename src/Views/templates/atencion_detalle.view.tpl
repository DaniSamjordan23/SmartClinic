<div class="container section-pad">
  <div style="max-width:900px; margin:0 auto;">
    {{if success}}
    <div style="background:#DCFCE7; border:1px solid #86EFAC; border-radius:12px; padding:1rem; margin-bottom:1rem; color:#166534; font-weight:700;">{{success}}</div>
    {{endif success}}

    <h2 style="font-size:2.5rem; color:#111827; margin-bottom:1rem;">Detalle de atención médica</h2>

    {{with atencion}}
    <div style="background:#fff; border-radius:16px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,.08); margin-bottom:1.5rem;">
      <p><strong>Paciente:</strong> {{paciente_nombres}} {{paciente_apellidos}}</p>
      <p><strong>Médico:</strong> {{medico_nombres}} {{medico_apellidos}}</p>
      <p><strong>Fecha de cita:</strong> {{fecha_hora}}</p>
      <hr style="margin:1rem 0;">
      <p><strong>Diagnóstico:</strong></p>
      <p>{{diagnostico}}</p>
      <p><strong>Tratamiento:</strong></p>
      <p>{{tratamiento}}</p>
      <p><strong>Observaciones:</strong></p>
      <p>{{observaciones}}</p>
    </div>
    {{endwith atencion}}

    <h3 style="color:#033B9F; margin-bottom:1rem;">Medicamentos asignados</h3>
    {{if medicamentos}}
    <div style="background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 4px 20px rgba(0,0,0,.08); margin-bottom:1.5rem;">
      <table style="width:100%; border-collapse:collapse; text-align:left;">
        <thead><tr style="background:#033B9F; color:white;"><th style="padding:12px;">Medicamento</th><th style="padding:12px;">Cantidad</th><th style="padding:12px;">Dosis</th><th style="padding:12px;">Frecuencia</th><th style="padding:12px;">Duración</th></tr></thead>
        <tbody>
          {{foreach medicamentos}}
          <tr style="border-bottom:1px solid #E5E7EB;"><td style="padding:12px;">{{nombre}}</td><td style="padding:12px;">{{cantidad}}</td><td style="padding:12px;">{{dosis}}</td><td style="padding:12px;">{{frecuencia}}</td><td style="padding:12px;">{{duracion}}</td></tr>
          {{endfor medicamentos}}
        </tbody>
      </table>
    </div>
    {{endif medicamentos}}

    {{ifnot medicamentos}}
    <p style="background:#fff; border-radius:12px; padding:1rem; color:#64748b;">No se asignaron medicamentos en esta atención.</p>
    {{endifnot medicamentos}}

    <a href="index.php?page=CitasController&action=index" style="display:inline-block; background:#0b4bb8; color:white; padding:.9rem 1.2rem; border-radius:12px; text-decoration:none; font-weight:700;">Volver a citas</a>
  </div>
</div>
