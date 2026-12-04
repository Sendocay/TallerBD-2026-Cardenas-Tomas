USE `db_inventario-04`;

-- tipos de Equipos
CREATE TABLE categorias ( 
id_categoria INT AUTO_INCREMENT PRiMARY KEY,
nombre_categoria VARCHAR (60) Not null unique,
descripcion Varchar (300) 
);

-- Admin y encargados
CREATE TABLE usuarios_sistema ( 
id_usuario int auto_increment primary key,
  nombre_completo varchar (100) not null,
  usuario varchar (60) not null unique,
  correo varchar (100) not null unique,
  password varchar (100) not null,
  rol enum ('Administrador', 'Encargado') not null default 'Encargado',
  CHECK (correo LIke '%@%.%') );
-- Pedir prestados los equipos
CREATE TABLE solicitantes (
  id_solicitante int auto_increment primary key,
  num_institucional VARCHAR (50) Not null unique,
  nombre varchar (100) not null,
  departamento varchar (100) not null, 
telefono varchar (60),
  correo Varchar (100),
  CHECK (correo LIKE '%@%.%') );

-- inventario
CREATE TABLE equipos ( 
id_equipo int auto_increment primary key,
  codigo_inventario VARCHAR (60) NOT NULL UNIQUE,
  id_categoria int not null,
  descripcion Varchar (300) not null,
  marca varchar (60) not null,
  modelo varchar (60) not null,
  condicion enum ('Buena', 'Regular', 'Con falla') not null default 'Buena', 
estado enum ('Disponible', 'Prestado', 'Mantenimiento', 'Baja') not null default 'Disponible',
  FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria) );

-- Prestamos
CREATE TABLE prestamos ( 
id_prestamos int auto_increment primary key,
  id_equipo int not null,
  id_solicitante int not null,
  id_usuario int not null,
  fecha_prestamo datetime not null default current_timestamp,
  fecha_limite datetime not null,
  fecha_devolucion datetime null,
  estado_prestamo enum ('Activo', 'Devuelto', 'Vencido') not null default 'Activo',
  observaciones_entrega varchar (300) null,
  FOREIGN KEY (id_equipo) REFERENCES equipos (id_equipo),
  FOREIGN KEY (id_solicitante) REFERENCES solicitantes (id_solicitante),
  FOREIGN KEY (id_usuario) REFERENCES usuarios_sistema  (id_usuario) );



-- DATOS INICIALES 

INSERT INTO categorias (nombre_categoria, descripcion) VALUES
('Laptops', 'Equipos portátiles para docencia y soporte'),
('Proyectores', 'Proyectores multimedia HDMI y VGA'),
('Redes', 'Switches, routers y cableado de red'),
('Electrónica', 'Kits de pruebas, multímetros y protoboards');

INSERT INTO usuarios_sistema (nombre_completo, usuario, correo, password, rol) VALUES
('Administrador Soporte', 'admin', 'admin@colima.tecnm.mx', 'admin123', 'Administrador'),
('Encargado Turno Matutino', 'encargado1', 'encargado1@colima.tecnm.mx', 'soporte123', 'Encargado');

INSERT INTO solicitantes (num_institucional, nombre, departamento, telefono, correo) VALUES
('EMP-1020', 'Juan Pérez', 'Sistemas y Computación', '3121112233', 'juan.perez@colima.tecnm.mx'),
('EMP-1045', 'María López', 'Ingeniería Electrónica', '3124445566', 'maria.lopez@colima.tecnm.mx');

INSERT INTO equipos (codigo_inventario, id_categoria, descripcion, marca, modelo, condicion, estado) VALUES
('LAP-001', 1, 'Laptop 15 pulgadas con cargador', 'Dell', 'Latitude 5420', 'Buena', 'Disponible'),
('PROY-002', 2, 'Proyector con cable HDMI y control', 'Epson', 'PowerLite X41', 'Buena', 'Disponible'),
('SW-003', 3, 'Switch administrable de 24 puertos', 'Cisco', 'Catalyst 2960', 'Regular', 'Disponible'),
('KIT-004', 4, 'Kit de electrónica básica y multímetro', 'Genérico', 'Lab-2026', 'Buena', 'Disponible');


-- (TRIGGER, FUNCIÓN Y PROCEDIMIENTOS)

DELIMITER //

-- 1. TRIGGER: Al registrar un préstamo, cambia automáticamente el equipo a 'Prestado'
CREATE TRIGGER trg_prestamo_after_insert
AFTER INSERT ON prestamos
FOR EACH ROW
BEGIN
  UPDATE equipos
  SET estado = 'Prestado'
  WHERE id_equipo = NEW.id_equipo;
END //

-- 2. FUNCIÓN: Devuelve cuántos préstamos activos o vencidos tiene un solicitante
CREATE FUNCTION fn_prestamos_activos(p_id_solicitante INT)
RETURNS INT
READS SQL DATA
BEGIN
  DECLARE v_total INT DEFAULT 0;
  SELECT COUNT(*) INTO v_total
  FROM prestamos
  WHERE id_solicitante = p_id_solicitante
    AND estado_prestamo IN ('Activo', 'Vencido');
  RETURN v_total;
END //

-- 3. PROCEDIMIENTO: Registra un préstamo solo si el equipo sigue disponible
CREATE PROCEDURE sp_registrar_prestamo(
  IN p_id_equipo INT,
  IN p_id_solicitante INT,
  IN p_id_usuario INT,
  IN p_fecha_limite DATETIME,
  IN p_observaciones VARCHAR(300)
)
BEGIN
  DECLARE v_estado VARCHAR(20);

  SELECT estado INTO v_estado
  FROM equipos
  WHERE id_equipo = p_id_equipo
  FOR UPDATE;

  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El equipo no existe.';
  ELSEIF v_estado <> 'Disponible' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El equipo no está disponible para préstamo.';
  ELSE
    INSERT INTO prestamos (id_equipo, id_solicitante, id_usuario, fecha_limite, observaciones_entrega)
    VALUES (p_id_equipo, p_id_solicitante, p_id_usuario, p_fecha_limite, p_observaciones);
  END IF;
END //

-- 4. PROCEDIMIENTO: Registra la devolución y cambia el equipo a Disponible o Mantenimiento
CREATE PROCEDURE sp_devolver_prestamo(
  IN p_id_prestamos INT,
  IN p_estado_retorno VARCHAR(20)
)
BEGIN
  DECLARE v_id_equipo INT;

  SELECT id_equipo INTO v_id_equipo
  FROM prestamos
  WHERE id_prestamos = p_id_prestamos;

  IF v_id_equipo IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El préstamo no existe.';
  ELSE
    UPDATE prestamos
    SET fecha_devolucion = NOW(),
        estado_prestamo = 'Devuelto'
    WHERE id_prestamos = p_id_prestamos;

    UPDATE equipos
    SET estado = IF(p_estado_retorno = 'Mantenimiento', 'Mantenimiento', 'Disponible')
    WHERE id_equipo = v_id_equipo;
  END IF;
END //

DELIMITER ;
