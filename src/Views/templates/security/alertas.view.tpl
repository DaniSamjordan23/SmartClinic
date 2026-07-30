<style>
  .alertas-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    gap: 1rem;
    flex-wrap: wrap;
  }

  .alertas-header h2 {
    color: var(--cedro);
    font-size: 1.8rem;
    font-weight: 800;
    margin: 0;
  }

  .contador-alertas {
    background: #fdecea;
    color: #c0392b;
    border: 1px solid #e6b8b3;
    padding: 0.55rem 1rem;
    border-radius: 999px;
    font-weight: 700;
  }

  .alerta-explicacion {
    background: #fff8e8;
    border-left: 5px solid #d69e2e;
    color: #664d03;
    padding: 1rem 1.2rem;
    border-radius: 10px;
    margin-bottom: 1.5rem;
    line-height: 1.5;
  }

  .tabla-wrapper {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(92, 64, 51, 0.08);
    overflow-x: auto;
  }

  .tabla-wrapper table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
  }

  .tabla-wrapper thead {
    background: var(--cedro);
    color: #fff;
  }

  .tabla-wrapper th {
    padding: 1rem;
    text-align: left;
    font-size: 0.9rem;
  }

  .tabla-wrapper td {
    padding: 0.9rem 1rem;
    border-bottom: 1px solid #eee8e3;
    vertical-align: middle;
    font-size: 0.92rem;
  }

  .tabla-wrapper tbody tr:hover {
    background: #faf7f4;
  }

  .badge-nueva {
    display: inline-block;
    background: #fdecea;
    color: #c0392b;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 800;
  }

  .badge-revisada {
    display: inline-block;
    background: #e6f4ea;
    color: #26743a;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 800;
  }

  .numero-bloqueos {
    font-weight: 800;
    color: #c0392b;
  }

  .acciones-alerta {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
  }

  .btn-revisar,
  .btn-eliminar-alerta {
    display: inline-block;
    padding: 0.42rem 0.8rem;
    border-radius: 999px;
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 700;
    transition: 0.2s;
  }

  .btn-revisar {
    background: #e8f0fe;
    color: #1a56db;
    border: 1px solid #1a56db;
  }

  .btn-revisar:hover {
    background: #1a56db;
    color: #fff;
  }

  .btn-eliminar-alerta {
    background: #fdecea;
    color: #c0392b;
    border: 1px solid #c0392b;
  }

  .btn-eliminar-alerta:hover {
    background: #c0392b;
    color: #fff;
  }

  .empty-state {
    background: #fff;
    border-radius: 16px;
    padding: 3rem 1.5rem;
    text-align: center;
    box-shadow: 0 2px 12px rgba(92, 64, 51, 0.08);
  }

  .empty-state h3 {
    color: var(--cedro);
    margin-bottom: 0.5rem;
  }

  .empty-state p {
    color: #777;
    margin: 0;
  }
</style>

<div class="alertas-header">
  <h2>Alertas de seguridad</h2>

  <span class="contador-alertas">
    Total de alertas: {{totalAlerts}}
  </span>
</div>

<div class="alerta-explicacion">
  En esta pantalla se muestran los equipos que han acumulado
  varios bloqueos por intentos fallidos de inicio de sesión.
  Las alertas se generan desde el tercer bloqueo.
</div>

{{if totalAlerts}}
<div class="tabla-wrapper">
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Dirección IP</th>
        <th>Correo utilizado</th>
        <th>Bloqueos</th>
        <th>Acción aplicada</th>
        <th>Fecha y hora</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>
    </thead>

    <tbody>
      {{foreach alerts}}
      <tr>
        <td>{{alertaId}}</td>

        <td>{{alertaIp}}</td>

        <td>{{alertaEmail}}</td>

        <td>
          <span class="numero-bloqueos">
            {{alertaBloqueos}}
          </span>
        </td>

        <td>{{alertaAccion}}</td>

        <td>{{alertaFecha}}</td>

        <td>
          <span class="{{estadoClase}}">
            {{estadoTexto}}
          </span>
        </td>

        <td>
          <div class="acciones-alerta">
            <a
              class="btn-revisar"
              href="index.php?page=Security_Alertas&action=review&id={{alertaId}}"
            >
              Marcar revisada
            </a>

            <a
              class="btn-eliminar-alerta"
              href="index.php?page=Security_Alertas&action=delete&id={{alertaId}}"
              onclick="return confirm('¿Desea eliminar esta alerta?');"
            >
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
  <h3>No hay alertas de seguridad</h3>

  <p>
    Las alertas aparecerán cuando un equipo llegue
    al tercer bloqueo de inicio de sesión.
  </p>
</div>
{{endifnot totalAlerts}}