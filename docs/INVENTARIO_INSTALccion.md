# Módulo de Inventario — Instrucciones de instalación

Este módulo agrega la gestión de inventario de medicamentos al sistema SmartClinic.

## 1. Crear la tabla en la base de datos

Ejecuta el script SQL en phpMyAdmin (o tu cliente MySQL), sobre la **misma base de datos** del sistema:

    docs/inventario_medicamentos.sql

Ese script crea la tabla `medicamento` e inserta 4 registros de ejemplo (puedes borrarlos).

## 2. Archivos que se agregaron

- `src/Dao/Medicamentos.php` — acceso a datos (listar, disponibles, existencias, etc.).
- `src/Controllers/InventarioController.php` — lógica del módulo.
- `src/Views/templates/inventario.view.tpl` — listado con cards, buscador, filtros y tabla.
- `src/Views/templates/medicamento_create.view.tpl` — formulario de registro.
- `src/Views/templates/medicamento_edit.view.tpl` — formulario de edición.

## 3. Archivos que se modificaron

- `src/Controllers/HomeController.php` — se agregó la bandera `canManageInventario`.
- `src/Views/templates/dashboard.view.tpl` — se agregó el botón **Inventario** en el panel principal.

## 4. Permisos (quién ve el botón y el CRUD)

El botón **Inventario** y las acciones de crear/editar/desactivar/existencias solo se muestran a
usuarios autorizados para la función `InventarioController`.

- El **administrador** (usuario con id = 1 o que pertenece al rol 1) tiene acceso completo automáticamente.
- Con `DEVELOPMENT=1` en `parameters.env`, la función `InventarioController` se **registra sola** en la
  tabla `funciones` la primera vez que un usuario entra al módulo.
- Para dar acceso a **otro rol**, agrega el permiso en la tabla `funciones_roles` relacionando el
  `funcionId` de `InventarioController` con el `rolId` correspondiente (o hazlo desde el módulo de
  seguridad del sistema, si está disponible).

## 5. Cómo acceder

Una vez instalado, entra al panel principal (dashboard) e ingresa por el botón **Inventario**, o
directamente por la URL:

    index.php?page=InventarioController&action=index

## 6. Funcionalidades incluidas

- Listado de medicamentos con **cards de resumen** (Total, Disponibles, Pocas existencias, Agotados, Inactivos).
- **Buscador** por nombre, código o descripción, y **filtro** por estado.
- **Registrar** un nuevo medicamento (código único).
- **Editar** la información de un medicamento.
- **Desactivar / activar** en lugar de eliminar físicamente.
- **Registrar o aumentar** existencias.
- **Descontar** existencias, con **bloqueo de números negativos** y **mensaje de error** cuando
  la cantidad solicitada supera la disponible.
- **Estados automáticos** según la cantidad y el stock mínimo:
  - *Disponible*: cantidad por encima del stock mínimo.
  - *Pocas existencias*: cantidad mayor a 0 pero menor o igual al stock mínimo.
  - *Agotado*: cantidad en 0.
  - *Inactivo*: medicamento desactivado.

## 7. Funciones reutilizables (para otros módulos)

En `Dao\Medicamentos`:

- `getMedicamentosDisponibles()` — consulta los medicamentos disponibles (activos y con existencias).
- `descontarExistencias($id, $cantidad)` — descuenta stock; retorna `false` si no hay suficiente
  (no deja el inventario en negativo).
- `haySuficiente($id, $cantidad)` — verifica si hay existencias suficientes antes de descontar.
