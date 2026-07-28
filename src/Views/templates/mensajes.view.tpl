<div class="container section-pad">

    <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:16px; margin-bottom:16px;">
        <h2 style="font-size:3rem; color:#111827;">Mensajes de contacto</h2>

        {{if totalNoLeidos}}
        <span class="badge badge--amber" style="font-size:1rem; padding:8px 14px;">{{totalNoLeidos}} sin leer</span>
        {{endif totalNoLeidos}}
    </div>

    <div style="
        background:#fff;
        border-radius:16px;
        overflow:hidden;
        box-shadow:0 4px 20px rgba(0,0,0,.08);
    ">

        <div class="table-responsive">
            <table style="width:100%; border-collapse:collapse;">

            <thead>
                <tr style="background:#033B9F; color:white;">
                    <th style="padding:15px; text-align:left; vertical-align:middle;">Fecha</th>
                    <th style="padding:15px;">Nombre</th>
                    <th style="padding:15px;">Correo</th>
                    <th style="padding:15px;">Asunto</th>
                    <th style="padding:15px;">Mensaje</th>
                    <th style="padding:15px;">Estado</th>
                    <th style="padding:15px;">Acciones</th>
                </tr>
            </thead>

            <tbody>

                {{foreach mensajes}}

                <tr style="border-bottom:1px solid #E5E7EB;">
                    <td style="padding:14px; vertical-align:middle; white-space:nowrap;">{{fecha_creacion}}</td>
                    <td style="padding:14px; vertical-align:middle;">{{nombre}}</td>
                    <td style="padding:14px; vertical-align:middle;"><a href="mailto:{{email}}" style="color:#0260CB;">{{email}}</a></td>
                    <td style="padding:14px; vertical-align:middle;">{{asunto}}</td>
                    <td style="padding:14px; vertical-align:middle; max-width:320px; white-space:pre-wrap;">{{mensaje}}</td>

                    <td style="padding:14px; vertical-align:middle;">
                        {{if leido}}
                        <span class="badge badge--green">Leído</span>
                        {{endif leido}}
                        {{ifnot leido}}
                        <span class="badge badge--amber">Nuevo</span>
                        {{endifnot leido}}
                    </td>

                    <td style="padding:14px; vertical-align:middle; white-space:nowrap;">
                        {{ifnot leido}}
                        <a href="index.php?page=MensajesController&action=marcarLeido&id={{id}}"
                           style="
                                background:#0260CB;
                                color:white;
                                padding:8px 12px;
                                border-radius:8px;
                                text-decoration:none;
                                margin-right:5px;
                           ">
                            Marcar leído
                        </a>
                        {{endifnot leido}}

                        <a href="index.php?page=MensajesController&action=delete&id={{id}}"
                           onclick="return confirm('¿Eliminar este mensaje?')"
                           style="
                                background:#D63031;
                                color:white;
                                padding:8px 12px;
                                border-radius:8px;
                                text-decoration:none;
                           ">
                            Eliminar
                        </a>
                    </td>
                </tr>

                {{endfor mensajes}}

            </tbody>

        </table>
        </div>

    </div>

</div>
