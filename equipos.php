<?php
require_once "conexion.php";
$mensaje = "";

// operaciones (INSERT, UPDATE, DELETE)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    try {
        if ($accion === "crear") {
            $stmt = $conexion->prepare(
                "INSERT INTO equipos (codigo_inventario, id_categoria, descripcion, marca, modelo, condicion, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "sisssss",
                $_POST["codigo_inventario"],
                $_POST["id_categoria"],
                $_POST["descripcion"],
                $_POST["marca"],
                $_POST["modelo"],
                $_POST["condicion"],
                $_POST["estado"]
            );
            $stmt->execute();
            $stmt->close();
            $mensaje = "Equipo registrado correctamente.";
        } elseif ($accion === "actualizar") {
            $stmt = $conexion->prepare(
                "UPDATE equipos SET condicion = ?, estado = ? WHERE id_equipo = ?"
            );
            $stmt->bind_param("ssi", $_POST["condicion"], $_POST["estado"], $_POST["id_equipo"]);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Estado del equipo actualizado.";
        } elseif ($accion === "eliminar") {
            $stmt = $conexion->prepare("DELETE FROM equipos WHERE id_equipo = ?");
            $stmt->bind_param("i", $_POST["id_equipo"]);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Equipo eliminado correctamente.";
        }
    } catch (mysqli_sql_exception $e) {
        $mensaje = "No se pudo completar la operación: " . $e->getMessage();
    }
}

// Consultar categorias para el select
$categorias = $conexion->query("SELECT id_categoria, nombre_categoria FROM categorias ORDER BY nombre_categoria");

// Consultar inventario usando JOIN con categorias
$equipos = $conexion->query(
    "SELECT e.id_equipo, e.codigo_inventario, c.nombre_categoria, e.descripcion, e.marca, e.modelo, e.condicion, e.estado
     FROM equipos e
     INNER JOIN categorias c ON e.id_categoria = c.id_categoria
     ORDER BY e.id_equipo DESC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Control de Préstamos - Equipos</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <h1>Control de Préstamos de Equipo Tecnológico</h1>
    <nav>
      <a href="index.php">Inicio</a>
      <a href="equipos.php" class="activo">Equipos</a>
      <a href="solicitantes.php">Solicitantes</a>
      <a href="prestamos.php">Préstamos y Devoluciones</a>
    </nav>
  </header>

  <main>
    <?php if ($mensaje !== ""): ?>
      <div class="caja"><strong><?php echo htmlspecialchars($mensaje); ?></strong></div>
    <?php endif; ?>

    <section class="caja">
      <h2>Registrar Nuevo Equipo</h2>
      <form action="equipos.php" method="POST">
        <input type="hidden" name="accion" value="crear">

        <div class="grupo-form">
          <label for="codigo_inventario">Código de Inventario:</label>
          <input type="text" id="codigo_inventario" name="codigo_inventario" placeholder="Ej. LAP-005" required>
        </div>

        <div class="grupo-form">
          <label for="id_categoria">Categoría:</label>
          <select id="id_categoria" name="id_categoria" required>
            <option value="">Seleccione una categoría</option>
            <?php while ($cat = $categorias->fetch_assoc()): ?>
              <option value="<?php echo $cat["id_categoria"]; ?>">
                <?php echo htmlspecialchars($cat["nombre_categoria"]); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="grupo-form">
          <label for="descripcion">Descripción:</label>
          <input type="text" id="descripcion" name="descripcion" required>
        </div>

        <div class="grupo-form">
          <label for="marca">Marca:</label>
          <input type="text" id="marca" name="marca" required>
        </div>

        <div class="grupo-form">
          <label for="modelo">Modelo:</label>
          <input type="text" id="modelo" name="modelo" required>
        </div>

        <div class="grupo-form">
          <label for="condicion">Condición Física:</label>
          <select id="condicion" name="condicion">
            <option value="Buena">Buena</option>
            <option value="Regular">Regular</option>
            <option value="Con falla">Con falla</option>
          </select>
        </div>

        <div class="grupo-form">
          <label for="estado">Estado Actual:</label>
          <select id="estado" name="estado">
            <option value="Disponible">Disponible</option>
            <option value="Prestado">Prestado</option>
            <option value="Mantenimiento">Mantenimiento</option>
            <option value="Baja">Baja</option>
          </select>
        </div>

        <button type="submit">Guardar Equipo</button>
      </form>
    </section>

    <section class="caja">
      <h2>Inventario de Equipos</h2>
      <div class="tabla-contenedor">
        <table>
          <thead>
            <tr>
              <th>Código</th>
              <th>Categoría</th>
              <th>Descripción</th>
              <th>Marca / Modelo</th>
              <th>Condición</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($eq = $equipos->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($eq["codigo_inventario"]); ?></td>
                <td><?php echo htmlspecialchars($eq["nombre_categoria"]); ?></td>
                <td><?php echo htmlspecialchars($eq["descripcion"]); ?></td>
                <td><?php echo htmlspecialchars($eq["marca"] . " " . $eq["modelo"]); ?></td>
                <td><?php echo htmlspecialchars($eq["condicion"]); ?></td>
                <td>
                  <span class="estado <?php echo strtolower($eq["estado"]); ?>">
                    <?php echo htmlspecialchars($eq["estado"]); ?>
                  </span>
                </td>
                <td>
                  <form action="equipos.php" method="POST" style="display:inline-block; margin-bottom:4px;">
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="id_equipo" value="<?php echo $eq["id_equipo"]; ?>">
                    <select name="condicion">
                      <option value="Buena" <?php if ($eq["condicion"] === "Buena") echo "selected"; ?>>Buena</option>
                      <option value="Regular" <?php if ($eq["condicion"] === "Regular") echo "selected"; ?>>Regular</option>
                      <option value="Con falla" <?php if ($eq["condicion"] === "Con falla") echo "selected"; ?>>Con falla</option>
                    </select>
                    <select name="estado">
                      <option value="Disponible" <?php if ($eq["estado"] === "Disponible") echo "selected"; ?>>Disponible</option>
                      <option value="Prestado" <?php if ($eq["estado"] === "Prestado") echo "selected"; ?>>Prestado</option>
                      <option value="Mantenimiento" <?php if ($eq["estado"] === "Mantenimiento") echo "selected"; ?>>Mantenimiento</option>
                      <option value="Baja" <?php if ($eq["estado"] === "Baja") echo "selected"; ?>>Baja</option>
                    </select>
                    <button type="submit">Actualizar</button>
                  </form>

                  <form action="equipos.php" method="POST" style="display:inline-block;">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_equipo" value="<?php echo $eq["id_equipo"]; ?>">
                    <button type="submit" onclick="return confirm('¿Eliminar este equipo?');">Eliminar</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
