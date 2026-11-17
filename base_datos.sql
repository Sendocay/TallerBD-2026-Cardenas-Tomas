CREATE DATABASE IF NOT EXISTS db_inventario 
CHARACTER SET  utf8mb4 COLLATE utf8mb4_general_ci;
USE db_inventario;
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
