# TallerBD-2026-Cardenas-Tomas

## Propósito del proyecto
Aplicación web desarrollada en PHP 8 y MariaDB para el control de inventario y préstamos de equipos tecnológicos, sustituyendo el registro manual en hojas de cálculo.

## Estructura del proyecto
* `base_datos.sql`: Script DDL de las 5 tablas (`categorias`, `usuarios_sistema`, `solicitantes`, `equipos`, `prestamos`), datos iniciales y objetos programables sobre `db_inventario-04`.
* `conexion.php`: Conexión independiente a MariaDB mediante `mysqli`.
* `index.php`: Panel principal con contadores generales y tabla de préstamos activos/vencidos con `INNER JOIN`.
* `equipos.php`: CRUD completo de equipos y consulta combinada con `categorias`.
* `solicitantes.php`: CRUD completo de solicitantes y conteo de préstamos activos mediante función almacenada.
* `prestamos.php`: Registro de préstamos y devoluciones utilizando transacciones y procedimientos almacenados.
* `css/estilos.css`: Hoja de estilos responsiva para escritorio y dispositivos móviles.

## Objetos programables en MariaDB
* **Trigger (`trg_prestamo_after_insert`)**: Actualiza automáticamente el estado de un equipo a `Prestado` al insertarse un préstamo.
* **Función (`fn_prestamos_activos`)**: Devuelve el total de préstamos activos o vencidos de un solicitante.
* **Procedimientos (`sp_registrar_prestamo`, `sp_devolver_prestamo`)**: Validan disponibilidad, registran préstamos y procesan devoluciones actualizando el estado del equipo.

## Despliegue en el servidor
1. Crear o seleccionar la base de datos `db_inventario-04` en MariaDB y ejecutar `base_datos.sql`.
2. Subir los archivos PHP y la carpeta `css/` al servidor web (Apache + PHP 8.4).
3. Editar la variable `$password` dentro de `conexion.php` con la contraseña asignada en el servidor.
