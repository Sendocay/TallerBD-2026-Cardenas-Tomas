<?php
require_once "conexion.php";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    try {
        if ($accion === "crear") {
            $telefono = trim($_POST["telefono"] ?? "") !== "" ? trim($_POST["telefono"]) : null;
            $correo = trim($_POST["correo"] ?? "") !== "" ? trim($_POST["correo"]) : null;

            $stmt = $conexion->prepare(
                "INSERT INTO solicitantes (num_institucional, nombre, departamento, telefono, correo)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "sssss",
                $_POST["num_institucional"],
                $_POST["nombre"],
                $_POST["departamento"],
                $telefono,
                $correo
            );
            $stmt->execute();
            $stmt->close();
            $mensaje = "Solicitante registrado correctamente.";
        } elseif ($accion === "actualizar") {
            $telefono = trim($_POST["telefono"] ?? "") !== "" ? trim($_POST["telefono"]) : null;
            $correo = trim($_POST["correo"] ?? "") !== "" ? trim($_POST["correo"]) : null;

            $stmt = $conexion->prepare(
                "UPDATE solicitantes SET departamento = ?, telefono = ?, correo = ? WHERE id_solicitante = ?"
            );
            $stmt->bind_param("sssi", $_POST["departamento"], $telefono, $correo, $_POST["id_solicitante"]);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Datos del solicitante actualizados.";
        } elseif ($accion === "eliminar") {
            $stmt = $conexion->prepare("DELETE FROM solicitantes WHERE id_solicitante = ?");
            $stmt->bind_param("i", $_POST["id_solicitante"]);
            $stmt->execute();
            $stmt->close();
            $mensaje = "Solicitante eliminado correctamente.";
        }
    } catch (mysqli_sql_exception $e) {
        $mensaje = "Error en la operación: " . $e->getMessage();
    }
}

$solicitantes = $conexion->query(
    "SELECT s.*, fn_prestamos_activos(s.id_solicitante) AS prestamos_activos
     FROM solicitantes s
     ORDER BY s.id_solicitante DESC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Control de Préstamos - Solicitantes</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <h1>Control de Préstamos de Equipo Tecnológico</h1>
    <nav>
      <a href="index.php">Inicio</a>
      <a href="equipos.php">Equipos</a>
      <a href="solicitantes.php" class="activo">Solicitantes</a>
      <a href="prestamos.php">Préstamos y Devoluciones</a>
    </nav>
  </header>

  <main>
    <?php if ($mensaje !== ""): ?>
      <div class="caja"><strong><?php echo htmlspecialchars($mensaje); ?></strong></div>
    <?php endif; ?>

    <section class="caja">
      <h2>Registrar Solicitante</h2>
      <form action="solicitantes.php" method="POST">
        <input type="hidden" name="accion" value="crear">

        <div class="grupo-form">
          <label for="num_institucional">Número Institucional / Empleado:</label>
          <input type="text" id="num_institucional" name="num_institucional" placeholder="Ej. EMP-1042" required>
        </div>

        <div class="grupo-form">
          <label for="nombre">Nombre Completo:</label>
          <input type="text" id="nombre" name="nombre" placeholder="Ej. Carlos Ramírez" required>
        </div>

        <div class="grupo-form">
          <label for="departamento">Departamento o Área:</label>
          <input type="text" id="departamento" name="departamento" placeholder="Ej. Sistemas y Computación" required>
        </div>

        <div class="grupo-form">
          <label for="telefono">Teléfono:</label>
          <input type="tel" id="telefono" name="telefono" placeholder="Ej. 3121234567">
        </div>

        <div class="grupo-form">
          <label for="correo">Correo Electrónico:</label>
          <input type="email" id="correo" name="correo" placeholder="Ej. carlos.ramirez@colima.tecnm.mx">
        </div>

        <button type="submit">Guardar Solicitante</button>
      </form>
    </section>

    <section class="caja">
      <h2>Solicitantes Registrados</h2>
      <div class="tabla-contenedor">
        <table>
          <thead>
            <tr>
              <th>Núm. Institucional</th>
              <th>Nombre</th>
              <th>Departamento</th>
              <th>Teléfono</th>
              <th>Correo</th>
              <th>Préstamos Activos</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($sol = $solicitantes->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($sol["num_institucional"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($sol["nombre"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($sol["departamento"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($sol["telefono"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($sol["correo"] ?? ""); ?></td>
                <td><?php echo (int) $sol["prestamos_activos"]; ?></td>
                <td>
                  <form action="solicitantes.php" method="POST" style="display:inline-block; margin-bottom:4px;">
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="id_solicitante" value="<?php echo $sol["id_solicitante"]; ?>">
                    <input type="text" name="departamento" value="<?php echo htmlspecialchars($sol["departamento"] ?? ""); ?>" style="width:120px;" required>
                    <input type="text" name="telefono" value="<?php echo htmlspecialchars($sol["telefono"] ?? ""); ?>" style="width:95px;" placeholder="Teléfono">
                    <input type="email" name="correo" value="<?php echo htmlspecialchars($sol["correo"] ?? ""); ?>" style="width:140px;" placeholder="Correo">
                    <button type="submit">Actualizar</button>
                  </form>

                  <form action="solicitantes.php" method="POST" style="display:inline-block;">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_solicitante" value="<?php echo $sol["id_solicitante"]; ?>">
                    <button type="submit" onclick="return confirm('¿Eliminar este solicitante?');">Eliminar</button>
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
