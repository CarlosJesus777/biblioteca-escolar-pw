-- =====================================================================
--  SISTEMA WEB DE GESTIÓN DE BIBLIOTECA ESCOLAR
--  Base de datos: biblioteca_escolar  (18 tablas, 21 claves foráneas)
--  Versión: 2.1 (Proyecto Final U4 - Dataset completo de pruebas)
--
--  Versión para XAMPP / phpMyAdmin: crea y selecciona la base de datos.
--  Para Railway use `biblioteca_escolar_railway.sql`.
--
--  Datos incluidos:
--   - 3 roles, 5 empleados (contraseñas con bcrypt), 4 tipos_usuario
--   - 20 lectores (`usuarios`: 19 activos, 1 inactivo ID 20 para probar RN-03)
--   - 8 editoriales, 8 categorías, 16 autores, 20 libros
--   - 60 ejemplares (`BIB-0001`..`BIB-0060`: 45 Disponibles, 9 Prestados,
--     3 Dañados, 1 Perdido, 2 Mantenimiento)
--   - 14 préstamos (histórico julio-diciembre 2026, 1 vencido, 1 por vencer,
--     1 lector al límite 3/3), 9 devoluciones, 4 multas y 5 reservaciones.
--
--  Credenciales de prueba:
--   lmartinez  / admin123   (Administrador)
--   jhernandez / biblio123  (Bibliotecario)
--   mgonzalez  / biblio123  (Bibliotecario)
--   cramirez   / aux123     (Auxiliar)
--   dflores    / aux123     (Auxiliar)
-- =====================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `biblioteca_escolar`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `biblioteca_escolar`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `reservaciones`;
DROP TABLE IF EXISTS `multas`;
DROP TABLE IF EXISTS `tipos_multa`;
DROP TABLE IF EXISTS `devoluciones`;
DROP TABLE IF EXISTS `detalle_prestamo`;
DROP TABLE IF EXISTS `prestamos`;
DROP TABLE IF EXISTS `estados_prestamo`;
DROP TABLE IF EXISTS `ejemplares`;
DROP TABLE IF EXISTS `estados_ejemplar`;
DROP TABLE IF EXISTS `libros_autores`;
DROP TABLE IF EXISTS `libros`;
DROP TABLE IF EXISTS `autores`;
DROP TABLE IF EXISTS `categorias`;
DROP TABLE IF EXISTS `editoriales`;
DROP TABLE IF EXISTS `usuarios`;
DROP TABLE IF EXISTS `tipos_usuario`;
DROP TABLE IF EXISTS `empleados`;
DROP TABLE IF EXISTS `roles`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. ROLES
-- ---------------------------------------------------------------------
CREATE TABLE `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`,`nombre`,`descripcion`) VALUES
(1,'Administrador','Acceso completo al sistema'),
(2,'Bibliotecario','Gestiona usuarios, libros, préstamos y devoluciones'),
(3,'Auxiliar','Apoya en consultas y operaciones básicas');

-- ---------------------------------------------------------------------
-- 2. EMPLEADOS (personal que inicia sesión - RN-01)
-- ---------------------------------------------------------------------
CREATE TABLE `empleados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `apellido_paterno` varchar(60) NOT NULL,
  `apellido_materno` varchar(60) DEFAULT NULL,
  `correo` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `contrasena` varchar(255) NOT NULL COMMENT 'Hash bcrypt generado con password_hash()',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `id_rol` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_empleados_correo` (`correo`),
  UNIQUE KEY `uk_empleados_usuario` (`usuario`),
  KEY `fk_empleado_rol` (`id_rol`),
  CONSTRAINT `fk_empleado_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `empleados` (`id`,`nombre`,`apellido_paterno`,`apellido_materno`,`correo`,`usuario`,`contrasena`,`activo`,`id_rol`) VALUES
(1,'Laura','Martínez','García','laura.martinez@biblioteca.edu.mx','lmartinez','$2y$12$reMOK22lLMFGAAKhzCfct.oZz9NV/AdXQ57eO1Vy05ktWCCr9KSRO',1,1),
(2,'José','Hernández','López','jose.hernandez@biblioteca.edu.mx','jhernandez','$2y$12$UAYrzdzunGN..ZCVshC6dOkmKDGVEv7dTW0hfC5NZESuCm5sBMCwW',1,2),
(3,'Mariana','González','Torres','mariana.gonzalez@biblioteca.edu.mx','mgonzalez','$2y$12$UAYrzdzunGN..ZCVshC6dOkmKDGVEv7dTW0hfC5NZESuCm5sBMCwW',1,2),
(4,'Carlos','Ramírez','Soto','carlos.ramirez@biblioteca.edu.mx','cramirez','$2y$12$nUE5kXq4boywL7YqzOXbNuvbW1CJkPt1X7CJdRDvYopTexo2qTrka',1,3),
(5,'Diana','Flores','Ruiz','diana.flores@biblioteca.edu.mx','dflores','$2y$12$nUE5kXq4boywL7YqzOXbNuvbW1CJkPt1X7CJdRDvYopTexo2qTrka',1,3);

-- ---------------------------------------------------------------------
-- 3. TIPOS DE USUARIO (plazo y límite de préstamo - RN-04)
-- ---------------------------------------------------------------------
CREATE TABLE `tipos_usuario` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `dias_prestamo` int NOT NULL DEFAULT 7,
  `limite_ejemplares` int NOT NULL DEFAULT 3,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipos_usuario_nombre` (`nombre`),
  CONSTRAINT `chk_tipos_usuario_dias` CHECK (`dias_prestamo` > 0),
  CONSTRAINT `chk_tipos_usuario_limite` CHECK (`limite_ejemplares` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipos_usuario` (`id`,`nombre`,`dias_prestamo`,`limite_ejemplares`) VALUES
(1,'Estudiante',7,3),
(2,'Docente',14,5),
(3,'Administrativo',10,3),
(4,'Externo',5,1);

-- ---------------------------------------------------------------------
-- 4. USUARIOS DE LA BIBLIOTECA (20 lectores - RN-03)
-- ---------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero_control` varchar(30) DEFAULT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido_paterno` varchar(60) NOT NULL,
  `apellido_materno` varchar(60) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `fecha_registro` date NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `id_tipo_usuario` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_usuario_control` (`numero_control`),
  KEY `fk_usuario_tipo` (`id_tipo_usuario`),
  CONSTRAINT `fk_usuario_tipo` FOREIGN KEY (`id_tipo_usuario`) REFERENCES `tipos_usuario` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `usuarios` (`id`,`numero_control`,`nombre`,`apellido_paterno`,`apellido_materno`,`correo`,`telefono`,`fecha_registro`,`activo`,`id_tipo_usuario`) VALUES
(1,'23100001','Carlos','Hernández','Pérez','carlos.hp@alumnos.edu.mx','8681111001','2026-08-18',1,1),
(2,'23100002','María','González','López','maria.gl@alumnos.edu.mx','8681111002','2026-08-18',1,1),
(3,'23100003','Ana','Rodríguez','Sánchez','ana.rs@alumnos.edu.mx','8681111003','2026-08-19',1,1),
(4,'23100004','Luis','Martínez','Gómez','luis.mg@alumnos.edu.mx','8681111004','2026-08-20',1,1),
(5,'DOC001','Roberto','Castillo','Vega','roberto.castillo@docentes.edu.mx','8682222001','2026-08-20',1,2),
(6,'DOC002','Patricia','Morales','Díaz','patricia.morales@docentes.edu.mx','8682222002','2026-08-21',1,2),
(7,'ADM001','Sofía','Torres','Reyes','sofia.torres@institucion.edu.mx','8683333001','2026-08-21',1,3),
(8,'23100005','Diego','Flores','Nava','diego.fn@alumnos.edu.mx','8681111005','2026-08-22',1,1),
(9,'23100006','Valeria','Mendoza','Cruz','valeria.mc@alumnos.edu.mx','8681111006','2026-09-01',1,1),
(10,'23100007','Fernando','Silva','Ortega','fernando.so@alumnos.edu.mx','8681111007','2026-09-02',1,1),
(11,'23100008','Camila','Juárez','Ramos','camila.jr@alumnos.edu.mx','8681111008','2026-09-04',1,1),
(12,'23100009','Miguel','Castro','Ibarra','miguel.ci@alumnos.edu.mx','8681111009','2026-09-05',1,1),
(13,'23100010','Andrea','Delgado','Vázquez','andrea.dv@alumnos.edu.mx','8681111010','2026-09-08',1,1),
(14,'23100011','Alejandro','Reyes','Paredes','alejandro.rp@alumnos.edu.mx','8681111011','2026-09-10',1,1),
(15,'23100012','Daniela','Salazar','Mora','daniela.sm@alumnos.edu.mx','8681111012','2026-09-12',1,1),
(16,'DOC003','Héctor','Navarro','Campos','hector.navarro@docentes.edu.mx','8682222003','2026-09-15',1,2),
(17,'DOC004','Lucía','Pacheco','Guerrero','lucia.pacheco@docentes.edu.mx','8682222004','2026-09-18',1,2),
(18,'ADM002','Ricardo','Domínguez','Luna','ricardo.dominguez@institucion.edu.mx','8683333002','2026-09-20',1,3),
(19,'EXT001','Gabriel','Cárdenas','Ruiz','gabriel.cardenas@correo.com','8684444001','2026-10-01',1,4),
(20,'EXT002','Elena','Vargas','Morales','elena.vargas@correo.com','8684444002','2026-10-03',0,4);

-- ---------------------------------------------------------------------
-- 5. EDITORIALES
-- ---------------------------------------------------------------------
CREATE TABLE `editoriales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `pais` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_editoriales_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `editoriales` (`id`,`nombre`,`pais`) VALUES
(1,'Pearson','México'),
(2,'McGraw-Hill','México'),
(3,'Alfaomega','México'),
(4,'Planeta','España'),
(5,'Santillana','España'),
(6,'Anaya','España'),
(7,'O\'Reilly Media','Estados Unidos'),
(8,'Marcombo','España');

-- ---------------------------------------------------------------------
-- 6. CATEGORIAS
-- ---------------------------------------------------------------------
CREATE TABLE `categorias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categorias_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id`,`nombre`,`descripcion`) VALUES
(1,'Programación','Libros sobre desarrollo de software y lenguajes de programación'),
(2,'Bases de datos','Diseño, administración y consulta de bases de datos'),
(3,'Redes','Redes de computadoras y administración de redes'),
(4,'Matemáticas','Álgebra, cálculo, estadística y matemáticas generales'),
(5,'Literatura','Novelas, cuentos y obras literarias'),
(6,'Ingeniería de software','Análisis, diseño y desarrollo de sistemas'),
(7,'Sistemas operativos','Arquitectura de sistemas operativos, procesos y memoria'),
(8,'Inteligencia artificial','Algoritmos inteligentes, aprendizaje automático y búsqueda');

-- ---------------------------------------------------------------------
-- 7. AUTORES
-- ---------------------------------------------------------------------
CREATE TABLE `autores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(100) DEFAULT NULL,
  `nacionalidad` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `autores` (`id`,`nombre`,`apellido`,`nacionalidad`) VALUES
(1,'Gabriel','García Márquez','Colombiana'),
(2,'Antoine','de Saint-Exupéry','Francesa'),
(3,'George','Orwell','Británica'),
(4,'Robert C.','Martin','Estadounidense'),
(5,'Abraham','Silberschatz','Estadounidense'),
(6,'Henry F.','Korth','Estadounidense'),
(7,'Andrew S.','Tanenbaum','Neerlandesa'),
(8,'Ian','Sommerville','Británica'),
(9,'Thomas H.','Cormen','Estadounidense'),
(10,'Erich','Gamma','Suiza'),
(11,'Stuart','Russell','Británica'),
(12,'Peter','Norvig','Estadounidense'),
(13,'James','Stewart','Canadiense'),
(14,'Marijn','Haverbeke','Neerlandesa'),
(15,'Julio','Cortázar','Argentina'),
(16,'Juan','Rulfo','Mexicana');

-- ---------------------------------------------------------------------
-- 8. LIBROS (20 títulos bibliográficos)
-- ---------------------------------------------------------------------
CREATE TABLE `libros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(180) NOT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `anio_publicacion` int DEFAULT NULL,
  `edicion` varchar(30) DEFAULT NULL,
  `id_editorial` int NOT NULL,
  `id_categoria` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_libro_isbn` (`isbn`),
  KEY `fk_libro_editorial` (`id_editorial`),
  KEY `fk_libro_categoria` (`id_categoria`),
  KEY `idx_libro_titulo` (`titulo`),
  CONSTRAINT `fk_libro_editorial` FOREIGN KEY (`id_editorial`) REFERENCES `editoriales` (`id`),
  CONSTRAINT `fk_libro_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `libros` (`id`,`titulo`,`isbn`,`anio_publicacion`,`edicion`,`id_editorial`,`id_categoria`) VALUES
(1,'Cien años de soledad','9780307474728',1967,'1a',4,5),
(2,'El Principito','9780156012195',1943,'1a',5,5),
(3,'1984','9780451524935',1949,'1a',4,5),
(4,'Clean Code','9780132350884',2008,'1a',1,1),
(5,'Fundamentos de Bases de Datos','9788448156718',2006,'5a',2,2),
(6,'Redes de computadoras','9786073208178',2012,'5a',1,3),
(7,'Ingeniería de software','9786073227074',2016,'10a',1,6),
(8,'Introducción al cálculo','9786071507754',2013,'2a',2,4),
(9,'Sistemas Operativos Modernos','9786073214803',2009,'3a',1,7),
(10,'Introduction to Algorithms','9780262033848',2009,'3a',1,1),
(11,'Design Patterns','9780201633610',1994,'1a',1,6),
(12,'Inteligencia Artificial: Un Enfoque Moderno','9788420540030',2004,'2a',1,8),
(13,'Cálculo de una variable','9786075265506',2018,'8a',3,4),
(14,'Eloquent JavaScript','9781593279509',2024,'4a',7,1),
(15,'Rayuela','9788437604572',1963,'1a',4,5),
(16,'Pedro Páramo','9786070728792',1955,'1a',4,5),
(17,'Clean Architecture','9780134494166',2017,'1a',1,6),
(18,'Sistemas de Bases de Datos','9788478290758',2007,'4a',1,2),
(19,'Redes y Seguridad Informática','9788426728906',2020,'2a',8,3),
(20,'Álgebra Lineal Aplicada','9786071512901',2019,'3a',2,4);

-- ---------------------------------------------------------------------
-- 9. LIBROS - AUTORES (relación N:M)
-- ---------------------------------------------------------------------
CREATE TABLE `libros_autores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_libro` int NOT NULL,
  `id_autor` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_libro_autor` (`id_libro`,`id_autor`),
  KEY `fk_la_autor` (`id_autor`),
  CONSTRAINT `fk_la_libro` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id`),
  CONSTRAINT `fk_la_autor` FOREIGN KEY (`id_autor`) REFERENCES `autores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `libros_autores` (`id`,`id_libro`,`id_autor`) VALUES
(1,1,1),(2,2,2),(3,3,3),(4,4,4),(5,5,5),(6,5,6),(7,6,7),(8,7,8),
(9,8,13),(10,9,7),(11,10,9),(12,11,10),(13,12,11),(14,12,12),
(15,13,13),(16,14,14),(17,15,15),(18,16,16),(19,17,4),(20,18,5),
(21,18,6),(22,19,7),(23,20,13);

-- ---------------------------------------------------------------------
-- 10. ESTADOS DE EJEMPLAR
-- ---------------------------------------------------------------------
CREATE TABLE `estados_ejemplar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_estados_ejemplar_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estados_ejemplar` (`id`,`nombre`,`descripcion`) VALUES
(1,'Disponible','El ejemplar puede ser prestado'),
(2,'Prestado','El ejemplar se encuentra en préstamo'),
(3,'Dañado','El ejemplar requiere revisión o reparación'),
(4,'Perdido','El ejemplar fue reportado como perdido'),
(5,'Mantenimiento','El ejemplar está temporalmente fuera de servicio');

-- ---------------------------------------------------------------------
-- 11. EJEMPLARES (60 copias físicas - RN-06)
-- ---------------------------------------------------------------------
CREATE TABLE `ejemplares` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo_inventario` varchar(40) NOT NULL,
  `id_libro` int NOT NULL,
  `id_estado` int NOT NULL,
  `ubicacion` varchar(100) DEFAULT NULL,
  `fecha_adquisicion` date DEFAULT NULL,
  `observaciones` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ejemplar_codigo` (`codigo_inventario`),
  KEY `fk_ejemplar_libro` (`id_libro`),
  KEY `fk_ejemplar_estado` (`id_estado`),
  CONSTRAINT `fk_ejemplar_libro` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id`),
  CONSTRAINT `fk_ejemplar_estado` FOREIGN KEY (`id_estado`) REFERENCES `estados_ejemplar` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Resumen de 60 ejemplares:
--   45 Disponibles (1)
--    9 Prestados (2): IDs 2, 5, 6, 25, 26, 27, 28, 29, 30
--    3 Dañados (3):   IDs 8, 44, 53
--    1 Perdido (4):   ID 11
--    2 Mantenimiento (5): IDs 37, 58
-- Títulos con 0 disponibles (para RN-11): Libro 4 (Clean Code), Libro 8 (Introducción al cálculo), Libro 9 (Sistemas Operativos Modernos)
INSERT INTO `ejemplares` (`id`,`codigo_inventario`,`id_libro`,`id_estado`,`ubicacion`,`fecha_adquisicion`,`observaciones`) VALUES
(1,'BIB-0001',1,1,'Estante L-01','2024-01-15',NULL),
(2,'BIB-0002',1,2,'Estante L-01','2024-01-15',NULL),
(3,'BIB-0003',2,1,'Estante L-02','2024-02-10',NULL),
(4,'BIB-0004',3,1,'Estante L-02','2024-02-10',NULL),
(5,'BIB-0005',4,2,'Estante P-01','2025-01-20',NULL),
(6,'BIB-0006',4,2,'Estante P-01','2025-01-20',NULL),
(7,'BIB-0007',5,1,'Estante BD-01','2025-02-05',NULL),
(8,'BIB-0008',5,3,'Estante BD-01','2025-02-05','Cubierta dañada en devolución del préstamo 6'),
(9,'BIB-0009',6,1,'Estante R-01','2025-03-11',NULL),
(10,'BIB-0010',7,1,'Estante IS-01','2025-03-15','Apartado por reservación 3'),
(11,'BIB-0011',8,4,'Estante M-01','2025-04-01','Reportado como perdido en préstamo 3'),
(12,'BIB-0012',2,1,'Estante L-02','2025-04-08',NULL),
(13,'BIB-0013',1,1,'Estante L-01','2025-05-10',NULL),
(14,'BIB-0014',1,1,'Estante L-01','2025-05-10',NULL),
(15,'BIB-0015',2,1,'Estante L-02','2025-05-12',NULL),
(16,'BIB-0016',2,1,'Estante L-02','2025-05-12',NULL),
(17,'BIB-0017',3,1,'Estante L-03','2025-06-01',NULL),
(18,'BIB-0018',3,1,'Estante L-03','2025-06-01',NULL),
(19,'BIB-0019',3,1,'Estante L-03','2025-06-01',NULL),
(20,'BIB-0020',5,1,'Estante BD-01','2025-06-15',NULL),
(21,'BIB-0021',5,1,'Estante BD-01','2025-06-15',NULL),
(22,'BIB-0022',6,1,'Estante R-01','2025-07-02',NULL),
(23,'BIB-0023',6,1,'Estante R-01','2025-07-02',NULL),
(24,'BIB-0024',7,1,'Estante IS-01','2025-07-20',NULL),
(25,'BIB-0025',10,2,'Estante P-02','2025-08-05',NULL),
(26,'BIB-0026',11,2,'Estante IS-02','2025-08-05',NULL),
(27,'BIB-0027',14,2,'Estante P-03','2025-08-12',NULL),
(28,'BIB-0028',9,2,'Estante SO-01','2025-08-15',NULL),
(29,'BIB-0029',9,2,'Estante SO-01','2025-08-15',NULL),
(30,'BIB-0030',17,2,'Estante IS-02','2025-09-01',NULL),
(31,'BIB-0031',7,1,'Estante IS-01','2025-09-05',NULL),
(32,'BIB-0032',10,1,'Estante P-02','2025-09-10',NULL),
(33,'BIB-0033',10,1,'Estante P-02','2025-09-10',NULL),
(34,'BIB-0034',10,1,'Estante P-02','2025-09-10',NULL),
(35,'BIB-0035',11,1,'Estante IS-02','2025-09-20',NULL),
(36,'BIB-0036',11,1,'Estante IS-02','2025-09-20',NULL),
(37,'BIB-0037',12,5,'Estante IA-01','2025-10-01','Revisión de encuadernación'),
(38,'BIB-0038',12,1,'Estante IA-01','2025-10-01',NULL),
(39,'BIB-0039',12,1,'Estante IA-01','2025-10-01',NULL),
(40,'BIB-0040',12,1,'Estante IA-01','2025-10-01',NULL),
(41,'BIB-0041',13,1,'Estante M-02','2025-10-15',NULL),
(42,'BIB-0042',13,1,'Estante M-02','2025-10-15',NULL),
(43,'BIB-0043',13,1,'Estante M-02','2025-10-15',NULL),
(44,'BIB-0044',14,3,'Estante P-03','2025-11-01','Hojas desprendidas'),
(45,'BIB-0045',14,1,'Estante P-03','2025-11-01',NULL),
(46,'BIB-0046',14,1,'Estante P-03','2025-11-01',NULL),
(47,'BIB-0047',15,1,'Estante L-04','2025-11-12',NULL),
(48,'BIB-0048',15,1,'Estante L-04','2025-11-12',NULL),
(49,'BIB-0049',15,1,'Estante L-04','2025-11-12',NULL),
(50,'BIB-0050',16,1,'Estante L-04','2025-11-20',NULL),
(51,'BIB-0051',16,1,'Estante L-04','2025-11-20',NULL),
(52,'BIB-0052',16,1,'Estante L-04','2025-11-20',NULL),
(53,'BIB-0053',18,3,'Estante BD-02','2026-01-10','Lomo golpeado'),
(54,'BIB-0054',17,1,'Estante IS-02','2026-01-15',NULL),
(55,'BIB-0055',17,1,'Estante IS-02','2026-01-15',NULL),
(56,'BIB-0056',18,1,'Estante BD-02','2026-02-01',NULL),
(57,'BIB-0057',18,1,'Estante BD-02','2026-02-01',NULL),
(58,'BIB-0058',20,5,'Estante M-03','2026-02-15','Etiquetado pendiente'),
(59,'BIB-0059',19,1,'Estante R-02','2026-03-01',NULL),
(60,'BIB-0060',20,1,'Estante M-03','2026-03-01',NULL);

-- ---------------------------------------------------------------------
-- 12. ESTADOS DE PRÉSTAMO
-- ---------------------------------------------------------------------
CREATE TABLE `estados_prestamo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_estados_prestamo_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `estados_prestamo` (`id`,`nombre`) VALUES
(1,'Activo'),
(2,'Devuelto'),
(3,'Vencido'),
(4,'Cancelado');

-- ---------------------------------------------------------------------
-- 13. PRESTAMOS (14 préstamos - RN-07)
-- ---------------------------------------------------------------------
CREATE TABLE `prestamos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fecha_prestamo` date NOT NULL,
  `fecha_limite` date NOT NULL,
  `id_usuario` int NOT NULL,
  `id_empleado` int NOT NULL,
  `id_estado` int NOT NULL,
  `observaciones` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_prestamo_usuario` (`id_usuario`),
  KEY `fk_prestamo_empleado` (`id_empleado`),
  KEY `fk_prestamo_estado` (`id_estado`),
  KEY `idx_prestamo_fechas` (`fecha_prestamo`,`fecha_limite`),
  CONSTRAINT `fk_prestamo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_prestamo_empleado` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id`),
  CONSTRAINT `fk_prestamo_estado` FOREIGN KEY (`id_estado`) REFERENCES `estados_prestamo` (`id`),
  CONSTRAINT `chk_prestamo_fechas` CHECK (`fecha_limite` >= `fecha_prestamo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- fecha_limite = fecha_prestamo + tipos_usuario.dias_prestamo (Est 7, Doc 14, Adm 10)
INSERT INTO `prestamos` (`id`,`fecha_prestamo`,`fecha_limite`,`id_usuario`,`id_empleado`,`id_estado`,`observaciones`) VALUES
(1,'2026-11-03','2026-11-10',1,2,2,'Devuelto en tiempo'),
(2,'2026-11-05','2026-11-12',2,2,2,'Devuelto con tres días de retraso'),
(3,'2026-11-10','2026-11-17',3,3,2,'Cerrado por pérdida del ejemplar'),
(4,'2026-11-18','2026-11-25',4,2,3,'Préstamo vencido pendiente de devolución'),
(5,'2026-11-28','2026-12-12',5,3,1,'Préstamo a docente'),
(6,'2026-10-20','2026-10-27',8,2,2,'Ejemplar devuelto con daño y retraso'),
(7,'2026-11-28','2026-12-05',1,3,1,'Préstamo múltiple por vencer con devolución parcial'),
(8,'2026-07-10','2026-07-17',11,2,2,'Préstamo de verano devuelto a tiempo'),
(9,'2026-08-12','2026-08-19',12,3,2,'Devuelto en tiempo'),
(10,'2026-09-08','2026-09-22',16,2,2,'Préstamo a docente devuelto en tiempo'),
(11,'2026-10-05','2026-10-15',18,3,2,'Préstamo administrativo devuelto en tiempo'),
(12,'2026-12-01','2026-12-08',9,2,1,'Lector al límite (3 de 3 ejemplares)'),
(13,'2026-12-02','2026-12-09',10,4,1,'Préstamo múltiple (agota Sistemas Operativos Modernos)'),
(14,'2026-12-03','2026-12-17',6,2,1,'Préstamo reciente a docente');

-- ---------------------------------------------------------------------
-- 14. DETALLE DE PRESTAMO
-- ---------------------------------------------------------------------
CREATE TABLE `detalle_prestamo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_prestamo` int NOT NULL,
  `id_ejemplar` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_detalle_prestamo_ejemplar` (`id_prestamo`,`id_ejemplar`),
  KEY `fk_detalle_ejemplar` (`id_ejemplar`),
  CONSTRAINT `fk_detalle_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id`),
  CONSTRAINT `fk_detalle_ejemplar` FOREIGN KEY (`id_ejemplar`) REFERENCES `ejemplares` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `detalle_prestamo` (`id`,`id_prestamo`,`id_ejemplar`) VALUES
(1,1,3),
(2,2,4),
(3,3,11),
(4,4,2),
(5,5,5),
(6,6,8),
(7,7,6),
(8,7,9),
(9,8,15),
(10,9,20),
(11,10,22),
(12,11,32),
(13,12,25),
(14,12,26),
(15,12,27),
(16,13,28),
(17,13,29),
(18,14,30);

-- ---------------------------------------------------------------------
-- 15. DEVOLUCIONES (por ejemplar - RN-08, RN-09, RN-10)
-- ---------------------------------------------------------------------
CREATE TABLE `devoluciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_prestamo` int NOT NULL,
  `id_ejemplar` int NOT NULL,
  `fecha_devolucion` date NOT NULL,
  `id_empleado` int NOT NULL,
  `condicion_entrega` enum('Bueno','Dañado','Perdido') NOT NULL DEFAULT 'Bueno',
  `observaciones` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_devolucion_prestamo_ejemplar` (`id_prestamo`,`id_ejemplar`),
  KEY `fk_devolucion_ejemplar` (`id_ejemplar`),
  KEY `fk_devolucion_empleado` (`id_empleado`),
  KEY `idx_devolucion_fecha` (`fecha_devolucion`),
  CONSTRAINT `fk_devolucion_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id`),
  CONSTRAINT `fk_devolucion_ejemplar` FOREIGN KEY (`id_ejemplar`) REFERENCES `ejemplares` (`id`),
  CONSTRAINT `fk_devolucion_empleado` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `devoluciones` (`id`,`id_prestamo`,`id_ejemplar`,`fecha_devolucion`,`id_empleado`,`condicion_entrega`,`observaciones`) VALUES
(1,1,3,'2026-11-10',2,'Bueno','Sin incidencias'),
(2,2,4,'2026-11-15',3,'Bueno','Devolución con tres días de retraso'),
(3,6,8,'2026-10-29',2,'Dañado','Se detectó daño en la cubierta; dos días de retraso'),
(4,3,11,'2026-11-18',3,'Perdido','El usuario reportó la pérdida del ejemplar'),
(5,7,9,'2026-12-02',2,'Bueno','Devolución parcial: queda pendiente BIB-0006'),
(6,8,15,'2026-07-16',2,'Bueno','Sin incidencias'),
(7,9,20,'2026-08-18',3,'Bueno','Sin incidencias'),
(8,10,22,'2026-09-20',2,'Bueno','Sin incidencias'),
(9,11,32,'2026-10-14',3,'Bueno','Sin incidencias');

-- ---------------------------------------------------------------------
-- 16. TIPOS DE MULTA
-- ---------------------------------------------------------------------
CREATE TABLE `tipos_multa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(60) NOT NULL,
  `descripcion` varchar(180) DEFAULT NULL,
  `monto_base` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tipos_multa_nombre` (`nombre`),
  CONSTRAINT `chk_tipos_multa_monto` CHECK (`monto_base` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipos_multa` (`id`,`nombre`,`descripcion`,`monto_base`) VALUES
(1,'Retraso','Sanción por día de retraso después de la fecha límite',15.00),
(2,'Daño','Sanción por daños al material bibliográfico',100.00),
(3,'Pérdida','Sanción por pérdida del ejemplar',500.00);

-- ---------------------------------------------------------------------
-- 17. MULTAS (RN-13, RN-14)
-- ---------------------------------------------------------------------
CREATE TABLE `multas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_prestamo` int NOT NULL,
  `id_tipo_multa` int NOT NULL,
  `fecha` date NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `estado` enum('Pendiente','Pagada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `observaciones` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_multa_usuario` (`id_usuario`),
  KEY `fk_multa_prestamo` (`id_prestamo`),
  KEY `fk_multa_tipo` (`id_tipo_multa`),
  KEY `idx_multa_estado` (`estado`),
  CONSTRAINT `fk_multa_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_multa_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id`),
  CONSTRAINT `fk_multa_tipo` FOREIGN KEY (`id_tipo_multa`) REFERENCES `tipos_multa` (`id`),
  CONSTRAINT `chk_multa_monto` CHECK (`monto` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `multas` (`id`,`id_usuario`,`id_prestamo`,`id_tipo_multa`,`fecha`,`monto`,`estado`,`observaciones`) VALUES
(1,2,2,1,'2026-11-15',45.00,'Pagada','Tres días de retraso (3 x 15.00)'),
(2,8,6,2,'2026-10-29',100.00,'Pendiente','Daño en cubierta'),
(3,3,3,3,'2026-11-18',500.00,'Pendiente','Ejemplar reportado como perdido'),
(4,8,6,1,'2026-10-29',30.00,'Pagada','Dos días de retraso (2 x 15.00)');

-- ---------------------------------------------------------------------
-- 18. RESERVACIONES (solo títulos sin ejemplares disponibles - RN-11, RN-12)
-- ---------------------------------------------------------------------
CREATE TABLE `reservaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `id_libro` int NOT NULL,
  `fecha_reservacion` date NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `estado` enum('Pendiente','Disponible','Atendida','Cancelada','Vencida') NOT NULL DEFAULT 'Pendiente',
  `observaciones` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_reserva_usuario` (`id_usuario`),
  KEY `fk_reserva_libro` (`id_libro`),
  KEY `idx_reserva_estado` (`estado`),
  CONSTRAINT `fk_reserva_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `fk_reserva_libro` FOREIGN KEY (`id_libro`) REFERENCES `libros` (`id`),
  CONSTRAINT `chk_reserva_fechas` CHECK (`fecha_vencimiento` IS NULL OR `fecha_vencimiento` >= `fecha_reservacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reservaciones` (`id`,`id_usuario`,`id_libro`,`fecha_reservacion`,`fecha_vencimiento`,`estado`,`observaciones`) VALUES
(1,6,4,'2026-12-01','2026-12-08','Pendiente','Clean Code sin ejemplares disponibles'),
(2,4,1,'2026-11-15','2026-11-18','Atendida','Se convirtió en el préstamo 4'),
(3,1,7,'2026-12-01','2026-12-07','Disponible','Ejemplar BIB-0010 apartado para recoger'),
(4,2,5,'2026-11-05','2026-11-08','Vencida','No se recogió el material'),
(5,7,8,'2026-12-02','2026-12-09','Pendiente','Único ejemplar reportado como perdido');
