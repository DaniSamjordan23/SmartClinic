<style>
  .alertas-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    margin-bottom: 14px;
    flex-wrap: wrap;
  }

  .alertas-header h2 {
    margin: 0;
    color: #243746;
  }

  .contadores {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .contador-alertas {
    background: #eef4f7;
    border: 1px solid #d4e1e7;
    border-radius: 18px;
    padding: 7px 13px;
    font-weight: 600;
    color: #31566a;
  }

  .contador-nuevas {
    background: #fff5d9;
    border-color: #f0d994;
    color: #7d5b00;
  }

  .alerta-explicacion {
    background: #f7fbfc;
    border-left: 4px solid #3b7d8f;
    padding: 13px 16px;
    margin-bottom: 18px;
    line-height: 1.5;
    color: #40545f;
  }

  .tabla-wrapper {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #dce5e9;
    border-radius: 8px;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
    background: #fff;
  }

  th, td {
    padding: 12px 11px;
    border-bottom: 1px solid #e8edef;
    text-align: left;
    vertical-align: top;
  }

  th {
    background: #eef4f6;
    color: #2f4b59;
    font-size: .92rem;
  }

  .tipo-alerta,
  .badge-nueva,
  .badge-revisada {
    display: inline-block;
    border-radius: 14px;
    padding: 4px 9px;
    font-size: .78rem;
    font-weight: 700;
    white-space: nowrap;
  }

  .tipo-alerta {
    background: #e8f1f5;
    color: #315a6d;
  }

  .tipo-seguridad { background: #fde9e7; color: #92372f; }
  .tipo-cita { background: #e7f4eb; color: #2c6b3d; }
  .tipo-vencimiento { background: #fff0dc; color: #8b5412; }
  .tipo-usuario { background: #eee9fa; color: #57408c; }
  .tipo-sistema { background: #e8f1f5; color: #315a6d; }

  .badge-nueva { background: #fff0bf; color: #745500; }
  .badge-revisada { background: #e4eee8; color: #316044; }

  .titulo-alerta {
    font-weight: 700;
    color: #263d49;
    margin-bottom: 4px;
  }

  .mensaje-alerta {
    color: #52666f;
    line-height: 1.4;
    max-width: 520px;
  }

  .acciones-alerta {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
  }

  .btn-revisar,
  .btn-eliminar-alerta {
    display: inline-block;
    text-decoration: none;
    border-radius: 5px;
    padding: 6px 9px;
    font-size: .82rem;
    font-weight: 600;
  }

  .btn-revisar {
    background: #3b7d8f;
    color: white;
  }

  .btn-eliminar-alerta {
    background: #a7433c;
    color: white;
  }

  .empty-state {
    padding: 42px 20px;
    text-align: center;
    border: 1px dashed #c9d7dd;
    border-radius: 8px;
    color: #60727a;
    background: #fafcfd;
  }

  .empty-state h3 { margin-top: 0; color: #40545f; }
</style>

<div class="alertas-header">
  <h2>Centro de alertas</h2>

  <div class="contadores">
    <span class="contador-alertas">Total: {{totalAlerts}}</span>
    <span class="contador-alertas contador-nuevas">Nuevas: {{newAlerts}}</span>
  </div>
</div>

<div class="alerta-explicacion">
  Aquí se reúnen las alertas de seguridad, los recordatorios de citas próximas,
  las citas que ya pasaron y siguen pendientes, y los cambios realizados en usuarios.
  Las citas se verifican automáticamente cada vez que se abre esta pantalla.
</div>

{{if totalAlerts}}
<div class="tabla-wrapper">
  <table>
    <thead>
      <tr>
        <th>Tipo</th>
        <th>Alerta</th>
        <th>Fecha y hora</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      {{foreach alerts}}
      <tr>
        <td>
          <span class="tipo-alerta {{tipoClase}}">{{alertaTipo}}</span>
        </td>
        <td>
          <div class="titulo-alerta">{{alertaTitulo}}</div>
          <div class="mensaje-alerta">{{alertaMensaje}}</div>
        </td>
        <td>{{alertaFecha}}</td>
        <td><span class="{{estadoClase}}">{{estadoTexto}}</span></td>
        <td>
          <div class="acciones-alerta">
            <a class="btn-revisar" href="index.php?page=Security_Alertas&action=review&id={{alertaId}}">
              Marcar revisada
            </a>
            <a class="btn-eliminar-alerta"
               href="index.php?page=Security_Alertas&action=delete&id={{alertaId}}"
               onclick="return confirm('¿Desea eliminar esta alerta?');">
              Eliminar
            </a>
          </div>
        </td>
      </tr>
      {{endfor alerts}}
    </tbody>
  </table>
</div>
{{endif totalAlerts}}

{{ifnot totalAlerts}}
<div class="empty-state">
  <h3>No hay alertas pendientes</h3>
  <p>Las nuevas alertas aparecerán automáticamente en esta pantalla.</p>
</div>
{{endifnot totalAlerts}}
