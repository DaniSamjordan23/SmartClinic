# Correcciones de lógica y validación — SmartClinic

Resumen de los ajustes realizados a la lógica del sistema (no se modificó el diseño).

## 1. Módulo Contáctanos
Archivos: `public/js/contacto.js`, `src/Views/templates/contacto.view.tpl`
- El correo solo se validaba como "no vacío". Ahora se valida el **formato** del correo
  (ej. `nombre@correo.com`) antes de aceptar el envío.
- Se agregaron **límites de longitud** por campo (`maxlength` en el HTML y verificación en JS):
  nombre 100, correo 254, mensaje 1000 caracteres.
- Mensajes de error específicos según el problema (campo vacío, formato de correo, longitud).

## 2. Módulo Pacientes
Archivos: `src/Dao/Pacientes.php`, `src/Controllers/PacientesController.php`,
`src/Views/templates/paciente_create.view.tpl`, `paciente_edit.view.tpl`
- **La identidad no se puede repetir** entre pacientes (validación en crear y editar,
  excluyendo el propio registro al editar).
- **El teléfono no se puede repetir** entre pacientes (es único por persona, como el ID).
- Nombres, apellidos y fecha de nacimiento **sí pueden repetirse** (es lógico: dos personas
  pueden llamarse igual o nacer el mismo día). No se restringieron.
- Se agregó `telefono` a los campos obligatorios del lado del servidor.
- Ahora los mensajes de error **sí se muestran** en las vistas (antes se descartaban).

## 3. Módulo Médicos
Archivos: `src/Dao/Medicos.php`, `src/Controllers/MedicosController.php`,
`src/Views/templates/medico_create.view.tpl`, `medico_edit.view.tpl`
- **El N° de colegiatura no se puede repetir** (es único, como un ID).
- **El teléfono no se puede repetir** (uno por persona).
- Nombres y apellidos **sí pueden repetirse** (personas distintas con el mismo nombre). No se restringieron.
- Se agregaron `num_colegiatura` y `telefono` a los campos obligatorios del servidor.
- Se eliminó el `LIMIT 5` de `getAllMedicos()` que rompía la búsqueda de médicos, el
  selector de médicos al agendar citas y el contador del dashboard.
- Los mensajes de error ahora se muestran en las vistas.

## 4. Módulo Agendar / Editar Cita
Archivos: `src/Dao/Citas.php`, `src/Controllers/CitasController.php`
- **Doble reserva (error principal):** las consultas de disponibilidad excluían el estado
  `2` (Confirmada), lo que permitía que **dos pacientes coincidieran en la misma fecha y hora**
  si la cita estaba confirmada. Se corrigió para excluir solo el estado `4` (Cancelada):
  una cita cancelada libera el horario, cualquier otra lo ocupa. Aplica a la verificación de
  conflictos, a los horarios ocupados y al conteo de citas por día del médico.
- Se mantiene la regla correcta: un paciente puede tener varias citas, pero **no en la misma
  fecha/hora**, y un médico no puede atender a dos pacientes en el mismo horario.
- **Cambios de estado de la cita:** se corrigió la lógica de transición de estados.
  - Antes, la validación de transición se calculaba pero se **sobrescribía** y nunca se aplicaba.
  - Una cita **Confirmada ahora puede volver a Pendiente**, completarse, cancelarse o marcarse
    como "No asistió".
  - Cambiar solo el estado de una cita ya agendada **ya no exige** las reglas de ventana de
    reserva (30 min de anticipación, etc.), que impedían cancelar o cambiar el estado.
  - Una cita en modo solo lectura (pasada o en estado final) no puede modificarse por POST.

## Verificación
- Todos los archivos PHP modificados pasan `php -l` (sin errores de sintaxis) en PHP 8.3.
- Se probaron las reglas de validación de correo y de transición de estados con casos de prueba.
