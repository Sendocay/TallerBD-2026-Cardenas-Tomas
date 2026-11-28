<?php
require_once "conexion.php";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "prestar") {
        $id_equipo = (int) $_POST["id_equipo"];
        $id_solicitante = (int) $_POST["id_solicitante"];
        $id_usuario = (int) $_POST["id_usuario"];
        $fecha_limite = str_replace("T", " ", $_POST["fecha_limite"]);
        $observaciones = trim($_POST["observaciones_entrega"] ?? "");

        $conexion->begin_transaction();
        try {
            // Bloquear fila del equipo y verificar que siga Disponible
            $stmt_check = $conexion->prepare("SELECT estado FROM equipos WHERE id_equipo = ? FOR UPDATE");
            $stmt_check->bind_param("i", $id_equipo);
            $stmt_check->execute();
            $res = $stmt_check->get_result()->fetch_assoc();
            $stmt_check->close();

            if (!$res || $res["estado"] !== "Disponible") {
                throw new Exception("El equipo seleccionado ya no está disponible.");
            }

            $stmt_ins = $conexion->prepare(
                "INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario, fecha_limite, observaciones_entrega)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmt_ins->bind_param("iiiss", $id_equipo, $id_solicitante, $id_usuario, $fecha_limite, $observaciones);
            $stmt_ins->execute();
            $stmt_ins->close();

            $stmt_upd = $conexion->prepare("UPDATE equipos SET estado = 'Prestado' WHERE id_equipo = ?");
            $stmt_upd->bind_param("i", $id_equipo);
            $stmt_upd->execute();
            $stmt_upd->close();

            $conexion->commit();
            $mensaje = "Préstamo registrado correctamente.";
        } catch (Exception $e) {
            $conexion->rollback();
            $mensaje = "No se pudo registrar el préstamo: " . $e->getMessage();
        }
    } elseif ($accion === "devolver") {
        $id_prestamos = (int) $_POST["id_prestamos"];
        $id_equipo = (int) $_POST["id_equipo"];
        $nuevo_estado = $_POST["estado_retorno"] === "Mantenimiento" ? "Mantenimiento" : "Disponible";

        $conexion->begin_transaction();
        try {
            $stmt_p = $conexion->prepare(
                "UPDATE prestamos SET fecha_devolucion = NOW(), estado_prestamo = 'Devuelto' WHERE id_prestamos = ?"
            );
            $stmt_p->bind_param("i", $id_prestamos);
            $stmt_p->execute();
            $stmt_p->close();

            $stmt_e = $conexion->prepare("UPDATE equipos SET estado = ? WHERE id_equipo = ?");
            $stmt_e->bind_param("si", $nuevo_estado, $id_equipo);
            $stmt_e->execute();
            $stmt_e->close();

            $conexion->commit();
            $mensaje = "Devolución registrada. El equipo pasó a: " . $nuevo_estado;
        } catch (Exception $e) {
            $conexion->rollback();
            $mensaje = "Error al registrar devolución: " . $e->getMessage();
        }
    }
}

// Listas para los selects del formulario
$equipos_disp = $conexion->query("SELECT id_equipo, codigo_inventario, descripcion FROM equipos WHERE estado = 'Disponible' ORDER BY codigo_inventario");
$lista_solicitantes = $conexion->query("SELECT id_solicitante, num_institucional, nombre FROM solicitantes ORDER BY nombre");
$lista_usuarios = $conexion->query("SELECT id_usuario, nombre_completo, rol FROM usuarios_sistema ORDER BY nombre_completo");

// Historial completo con JOIN
$historial = $conexion->query(
    "SELECT p.id_prestamos, p.id_equipo, e.codigo_inventario, e.descripcion,
            s.nombre AS solicitante, u.nombre_completo AS encargado,
            p.fecha_prestamo, p.fecha_limite, p.fecha_devolucion, p.estado_prestamo, p.observaciones_entrega
     FROM prestamos p
     INNER JOIN equipos e ON p.id_equipo = e.id_equipo
     INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
     INNER JOIN usuarios_sistema u ON p.id_usuario = u.id_usuario
     ORDER BY p.id_prestamos DESC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Control de Préstamos - Préstamos y Devoluciones</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <h1>Control de Préstamos de Equipo Tecnológico</h1>
    <nav>
      <a href="index.php">Inicio</a>
      <a href="equipos.php">Equipos</a>
      <a href="solicitantes.php">Solicitantes</a>
      <a href="prestamos.php" class="activo">Préstamos y Devoluciones</a>
    </nav>
  </header>

  <main>
    <?php if ($mensaje !== ""): ?>
      <div class="caja"><strong><?php echo htmlspecialchars($mensaje); ?></strong></div>
    <?php endif; ?>

    <section class="caja">
      <h2>Registrar Nuevo Préstamo</h2>
      <form action="prestamos.php" method="POST">
        <input type="hidden" name="accion" value="prestar">

        <div class="grupo-form">
          <label for="id_equipo">Equipo Disponible:</label>
          <select id="id_equipo" name="id_equipo" required>
            <option value="">Seleccione un equipo</option>
            <?php while ($eq = $equipos_disp->fetch_assoc()): ?>
              <option value="<?php echo $eq["id_equipo"]; ?>">
                <?php echo htmlspecialchars($eq["codigo_inventario"] . " - " . $eq["descripcion"]); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="grupo-form">
          <label for="id_solicitante">Solicitante:</label>
          <select id="id_solicitante" name="id_solicitante" required>
            <option value="">Seleccione un solicitante</option>
            <?php while ($sol = $lista_solicitantes->fetch_assoc()): ?>
              <option value="<?php echo $sol["id_solicitante"]; ?>">
                <?php echo htmlspecialchars($sol["num_institucional"] . " - " . $sol["nombre"]); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="grupo-form">
          <label for="id_usuario">Encargado que entrega:</label>
          <select id="id_usuario" name="id_usuario" required>
            <option value="">Seleccione un encargado</option>
            <?php while ($usr = $lista_usuarios->fetch_assoc()): ?>
              <option value="<?php echo $usr["id_usuario"]; ?>">
                <?php echo htmlspecialchars($usr["nombre_completo"] . " (" . $usr["rol"] . ")"); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="grupo-form">
          <label for="fecha_limite">Fecha Prevista de Devolución:</label>
          <input type="datetime-local" id="fecha_limite" name="fecha_limite" required>
        </div>

        <div class="grupo-form">
          <label for="observaciones_entrega">Observaciones de Entrega:</label>
          <textarea id="observaciones_entrega" name="observaciones_entrega" rows="3" placeholder="Ej. Se entrega con maletín y cable HDMI"></textarea>
        </div>

        <button type="submit">Registrar Préstamo</button>
      </form>
    </section>

    <section class="caja">
      <h2>Historial de Préstamos y Devoluciones</h2>
      <div class="tabla-contenedor">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Equipo</th>
              <th>Solicitante</th>
              <th>Encargado</th>
              <th>Fecha Préstamo</th>
              <th>Fecha Límite</th>
              <th>Devolución Real</th>
              <th>Estado</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($p = $historial->fetch_assoc()): ?>
              <?php
                $clase = "prestado";
                if ($p["estado_prestamo"] === "Devuelto") $clase = "disponible";
                elseif ($p["estado_prestamo"] === "Vencido") $clase = "vencido";
              ?>
              <tr>
                <td><?php echo $p["id_prestamos"]; ?></td>
                <td><?php echo htmlspecialchars($p["codigo_inventario"] . " - " . $p["descripcion"]); ?></td>
                <td><?php echo htmlspecialchars($p["solicitante"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($p["encargado"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($p["fecha_prestamo"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($p["fecha_limite"] ?? ""); ?></td>
                <td><?php echo htmlspecialchars($p["fecha_devolucion"] ?? "Pendiente"); ?></td>
                <td><span class="estado <?php echo $clase; ?>"><?php echo htmlspecialchars($p["estado_prestamo"] ?? ""); ?></span></td>
                <td>
                  <?php if ($p["estado_prestamo"] !== "Devuelto"): ?>
                    <form action="prestamos.php" method="POST">
                      <input type="hidden" name="accion" value="devolver">
                      <input type="hidden" name="id_prestamos" value="<?php echo $p["id_prestamos"]; ?>">
                      <input type="hidden" name="id_equipo" value="<?php echo $p["id_equipo"]; ?>">
                      <select name="estado_retorno">
                        <option value="Disponible">Buen estado (Disponible)</option>
                        <option value="Mantenimiento">Con falla (Mantenimiento)</option>
                      </select>
                      <button type="submit">Devolver</button>
                    </form>
                  <?php else: ?>
                    Completado
                  <?php endif; ?>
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
