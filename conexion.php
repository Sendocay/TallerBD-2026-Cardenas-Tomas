<?php
$host = "localhost";
$usuario = "usrdb-01";
$password = ""; 
$base_datos = "db_inventario-04";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli($host, $usuario, $password, $base_datos);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Error de conexión con MariaDB: " . $e->getMessage());
}
?>
