<link
  rel="stylesheet"
  href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css"
>
<style>
/* CONTENEDOR PRINCIPAL DEL SELECT CON BUSCADOR */
.choices {
  position: relative !important;
  width: 100% !important;
  margin-bottom: 0 !important;
  font-size: 16px !important;
}

/* CAJA CERRADA QUE MUESTRA LA OPCIÓN SELECCIONADA */
.choices__inner {
  box-sizing: border-box !important;
  width: 100% !important;
  min-height: 48px !important;
  padding: 10px 42px 10px 14px !important;
  background: #ffffff !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 10px !important;
  color: #334155 !important;
  cursor: pointer !important;
}

/* QUITA ESPACIOS QUE DESORDENAN EL CAMPO */
.choices__list--single {
  display: block !important;
  width: 100% !important;
  padding: 0 !important;
}

.choices__list--single .choices__item {
  display: block !important;
  padding: 0 !important;
  color: #334155 !important;
}

/* FLECHA DEL DESPLEGABLE */
.choices[data-type*="select-one"]::after {
  content: "" !important;
  position: absolute !important;
  top: 21px !important;
  right: 16px !important;
  width: 0 !important;
  height: 0 !important;
  border-top: 6px solid #64748b !important;
  border-right: 5px solid transparent !important;
  border-left: 5px solid transparent !important;
  pointer-events: none !important;
}

.choices[data-type*="select-one"].is-open::after {
  border-top: none !important;
  border-bottom: 6px solid #64748b !important;
}

/* CONTENEDOR QUE SE ABRE */
.choices__list--dropdown {
  visibility: hidden !important;
  position: absolute !important;
  top: calc(100% + 4px) !important;
  right: 0 !important;
  left: 0 !important;
  z-index: 1000 !important;
  box-sizing: border-box !important;
  width: 100% !important;
  padding: 8px !important;
  background: #ffffff !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 8px !important;
  box-shadow: 0 10px 25px rgba(15, 23, 42, 0.18) !important;
  opacity: 0 !important;
}

.choices.is-open .choices__list--dropdown {
  visibility: visible !important;
  opacity: 1 !important;
}

/* ESPACIO DONDE SE ESCRIBE */
.choices__list--dropdown .choices__input {
  display: block !important;
  box-sizing: border-box !important;
  width: 100% !important;
  min-height: 44px !important;
  margin: 0 0 7px 0 !important;
  padding: 10px 12px !important;
  background: #ffffff !important;
  border: 2px solid #2563eb !important;
  border-radius: 5px !important;
  color: #1e293b !important;
  font-size: 16px !important;
}

.choices__list--dropdown .choices__input:focus {
  outline: none !important;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
}

/* LISTA DE PACIENTES Y MÉDICOS */
.choices__list--dropdown .choices__list {
  max-height: 230px !important;
  overflow-y: auto !important;
}

.choices__list--dropdown .choices__item {
  display: block !important;
  box-sizing: border-box !important;
  width: 100% !important;
  padding: 11px 10px !important;
  background: #ffffff !important;
  border-radius: 4px !important;
  color: #334155 !important;
  cursor: pointer !important;
}

/* OPCIÓN SEÑALADA */
.choices__list--dropdown .choices__item--selectable.is-highlighted {
  background: #3b82f6 !important;
  color: #ffffff !important;
}

/* OCULTAR EL SELECT ORIGINAL */
.choices__input[hidden],
.choices select {
  display: none !important;
}

/* CAMPO FECHA DE LA CITA */
input[type="date"][name="fecha"] {
  display: block !important;
  box-sizing: border-box !important;
  width: 100% !important;
  min-height: 48px !important;
  padding: 10px 14px !important;
  background: #ffffff !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 10px !important;
  color: #334155 !important;
  font-size: 16px !important;
}

input[type="date"][name="fecha"]:focus {
  outline: none !important;
  border-color: #0260cb !important;
  box-shadow: 0 0 0 3px rgba(2, 96, 203, 0.15) !important;
}

/* CAMPO HORA */
select[name="hora"] {
  display: block;
  box-sizing: border-box;
  width: 100%;
  min-height: 48px;
}

/* SEPARACIÓN CORRECTA ENTRE CAMPOS */
.form-group {
  margin-bottom: 22px !important;
}
</style>
<div class="container section-pad">
  <div class="form-card" style="max-width:700px; margin:0 auto;">
    <div style="margin-bottom:30px;">
      <h2 style="color:#033B9F; margin-bottom:10px; font-size:2.5rem;">Agendar una cita</h2>
      <p style="color:#636366;">Selecciona paciente, médico y horario para registrar una nueva cita.</p>
    </div>

    {{if error}}
    <div style="background:#FEE2E2; border:1px solid #FCA5A5; border-radius:12px; padding:1rem; margin-bottom:1.5rem; color:#991B1B;">
      {{error}}
    </div>
    {{endif error}}

    <form method="POST" action="index.php?page=CitasController&action=agendar" novalidate>
      <div class="form-group">
        <label>Paciente</label>

        <select name="paciente_id" required>
          <option value="">-- Selecciona un paciente --</option>

          {{foreach pacientes}}
          <option value="{{id}}" {{if selected}}selected{{endif selected}}>
            {{nombres}} {{apellidos}} ({{identidad}})
          </option>
          {{endfor pacientes}}
        </select>
      </div>

      <div class="form-group">
        <label>Médico</label>

        <select name="medico_id" required>
          <option value="">-- Selecciona un médico --</option>

          {{foreach medicos}}
          <option value="{{id}}" {{if selected}}selected{{endif selected}}>
            Dr/a {{nombres}} {{apellidos}} - {{nombre_especialidad}}
          </option>
          {{endfor medicos}}
        </select>
      </div>

        <div class="form-group">
  <label for="fechaCita">Fecha de la cita</label>
  <input type="date" id="fechaCita" name="fecha" value="{{fecha}}" min="{{minDate}}" max="{{maxDate}}" required style="display:block !important; visibility:visible !important; opacity:1 !important; width:100% !important; height:48px !important; margin-top:8px !important; padding:10px 14px !important; background-color:#FFFFFF !important; border:1px solid #CBD5E1 !important; border-radius:10px !important; color:#334155 !important; font-size:16px !important;">
</div>

      <div class="form-group">
        <label>Hora de la cita</label>

        <select name="hora" required>
          <option value="">-- Selecciona una hora --</option>

          {{foreach timeOptions}}
          <option value="{{value}}" {{if selected}}selected{{endif selected}}>
            {{label}}
          </option>
          {{endfor timeOptions}}
        </select>

        <small style="display:block; margin-top:0.5rem; color:#475569;">
          Solo horarios de 30 minutos: 00 o 30, sin almuerzo de 12:00 a 13:00.
        </small>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn--primary">
          Agendar cita
        </button>

        <a
          href="index.php?page=CitasController&action=index"
          class="btn btn--outline"
        >
          Cancelar
        </a>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var medicoSelect = document.querySelector(
    'select[name="medico_id"]'
  );

  var fechaInput = document.querySelector(
    'input[name="fecha"]'
  );

  var horaSelect = document.querySelector(
    'select[name="hora"]'
  );

  function refreshTimes() {
    if (!medicoSelect || !fechaInput || !horaSelect) {
      return;
    }

    if (!medicoSelect.value || !fechaInput.value) {
      return;
    }

    fetch(
      'index.php?page=CitasController&action=availableTimes' +
      '&medico_id=' +
      encodeURIComponent(medicoSelect.value) +
      '&fecha=' +
      encodeURIComponent(fechaInput.value)
    )
      .then(function (response) {
        return response.json();
      })
      .then(function (data) {
        var currentValue = horaSelect.value;

        horaSelect.innerHTML =
          '<option value="">-- Selecciona una hora --</option>';

        data.forEach(function (item) {
          var option = document.createElement('option');

          option.value = item.value;
          option.textContent = item.label;

          if (item.value === currentValue) {
            option.selected = true;
          }

          horaSelect.appendChild(option);
        });
      });
  }

  medicoSelect.addEventListener('change', refreshTimes);
  fechaInput.addEventListener('change', refreshTimes);

  refreshTimes();
});
</script>
<script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
  var pacienteSelect = document.querySelector(
    'select[name="paciente_id"]'
  );

  var medicoSelect = document.querySelector(
    'select[name="medico_id"]'
  );

  if (pacienteSelect) {
    new Choices(pacienteSelect, {
      searchEnabled: true,
      searchChoices: true,
      shouldSort: false,
      itemSelectText: "",
      searchPlaceholderValue: "Escriba para buscar un paciente",
      noResultsText: "No se encontraron pacientes",
      noChoicesText: "No hay pacientes disponibles",
      placeholder: true,
      allowHTML: false
    });
  }

  if (medicoSelect) {
    new Choices(medicoSelect, {
      searchEnabled: true,
      searchChoices: true,
      shouldSort: false,
      itemSelectText: "",
      searchPlaceholderValue: "Escriba para buscar un médico",
      noResultsText: "No se encontraron médicos",
      noChoicesText: "No hay médicos disponibles",
      placeholder: true,
      allowHTML: false
    });
  }
});
</script>