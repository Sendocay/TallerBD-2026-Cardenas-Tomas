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
