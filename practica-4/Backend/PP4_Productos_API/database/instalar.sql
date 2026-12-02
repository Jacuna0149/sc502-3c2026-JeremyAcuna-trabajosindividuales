-- Practica programada 4 | SC-502 | Script de instalacion (categorias + productos)
CREATE DATABASE IF NOT EXISTS sc502_categorias_p03 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sc502_categorias_p03;
CREATE TABLE IF NOT EXISTS categorias (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL UNIQUE,
 descripcion VARCHAR(160) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
INSERT IGNORE INTO categorias (id, nombre, descripcion) VALUES
 (1,'Papeleria','Material de oficina'),
 (2,'Tecnologia','Equipo y accesorios'),
 (3,'Limpieza','Insumos de mantenimiento');

-- Relacion: categorias (1) - (N) productos.
-- ON DELETE RESTRICT impide eliminar una categoria con productos asociados.
CREATE TABLE IF NOT EXISTS productos (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 precio DECIMAL(12,2) NOT NULL,
 existencias INT NOT NULL,
 categoria_id INT UNSIGNED NOT NULL,
 CONSTRAINT chk_productos_precio CHECK (precio >= 0),
 CONSTRAINT chk_productos_existencias CHECK (existencias >= 0),
 CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
   REFERENCES categorias(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;
INSERT IGNORE INTO productos (id, nombre, precio, existencias, categoria_id) VALUES
 (1,'Cuaderno universitario',1250.00,40,1),
 (2,'Boligrafo azul',350.50,120,1),
 (3,'Mouse inalambrico',8900.00,15,2),
 (4,'Teclado USB',12500.00,8,2),
 (5,'Desinfectante 1 L',2100.75,25,3);
