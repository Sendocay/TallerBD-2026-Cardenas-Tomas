<?php
require_once "conexion.php";

// Contadores para las tarjetas
$total_equipos = $conexion->query("SELECT COUNT(*) AS total FROM equipos")->fetch_assoc()["total"];
$disponibles = $conexion->query("SELECT COUNT(*) AS total FROM equipos WHERE estado = 'Disponible'")->fetch_assoc()["total"];
$activos = $conexion->query("SELECT COUNT(*) AS total FROM prestamos WHERE estado_prestamo = 'Activo'")->fetch_assoc()["total"];
$vencidos = $conexion->query("SELECT COUNT(*) AS total FROM prestamos WHERE estado_prestamo = 'Vencido' OR (estado_prestamo = 'Activo' AND fecha_limite < NOW())")->fetch_assoc()["total"];

// Consulta JOIN de prestamos activos recientes
$prestamos_recientes = $conexion->query(
    "SELECT p.id_prestamos, e.codigo_inventario, e.descripcion, s.nombre, s.departamento,
            p.fecha_prestamo, p.fecha_limite, p.estado_prestamo
     FROM prestamos p
     INNER JOIN equipos e ON p.id_equipo = e.id_equipo
     INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
     WHERE p.estado_prestamo IN ('Activo', 'Vencido')
     ORDER BY p.fecha_prestamo DESC"
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Control de Préstamos - Inicio</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <h1>Control de Préstamos de Equipo Tecnológico</h1>
    <nav>
      <a href="index.php" class="activo">Inicio</a>
      <a href="equipos.php">Equipos</a>
      <a href="solicitantes.php">Solicitantes</a>
      <a href="prestamos.php">Préstamos y Devoluciones</a>
    </nav>
  </header>

  <main>
    <h2>Resumen General</h2>

    <section class="tarjetas">
      <div class="tarjeta">
        <h3>Equipos Registrados</h3>
        <p><?php echo $total_equipos; ?></p>
      </div>
      <div class="tarjeta">
        <h3>Equipos Disponibles</h3>
        <p><?php echo $disponibles; ?></p>
      </div>
      <div class="tarjeta">
        <h3>Préstamos Activos</h3>
        <p><?php echo $activos; ?></p>
      </div>
      <div class="tarjeta">
        <h3>Préstamos Vencidos</h3>
        <p><?php echo $vencidos; ?></p>
      </div>
    </section>

    <section class="caja">
      <h2>Préstamos Activos y Vencidos</h2>
      <div class="tabla-contenedor">
        <table>
          <thead>
            <tr>
              <th>Código Equipo</th>
              <th>Descripción</th>
              <th>Solicitante</th>
              <th>Fecha Préstamo</th>
              <th>Fecha Límite</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($prestamos_recientes->num_rows > 0): ?>
              <?php while ($row = $prestamos_recientes->fetch_assoc()): ?>
                <?php
                  $esta_vencido = ($row["estado_prestamo"] === "Vencido") || (strtotime($row["fecha_limite"]) < time());
                  $clase_estado = $esta_vencido ? "vencido" : "prestado";
                  $texto_estado = $esta_vencido ? "Vencido" : "Activo";
                ?>
                <tr>
                  <td><?php echo htmlspecialchars($row["codigo_inventario"] ?? ""); ?></td>
                  <td><?php echo htmlspecialchars($row["descripcion"] ?? ""); ?></td>
                  <td><?php echo htmlspecialchars(($row["nombre"] ?? "") . " (" . ($row["departamento"] ?? "") . ")"); ?></td>
                  <td><?php echo htmlspecialchars($row["fecha_prestamo"] ?? ""); ?></td>
                  <td><?php echo htmlspecialchars($row["fecha_limite"] ?? ""); ?></td>
                  <td><span class="estado <?php echo $clase_estado; ?>"><?php echo $texto_estado; ?></span></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">No hay préstamos activos registrados.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
