-- Adminer 5.5.1 MariaDB 11.4.13-MariaDB-cll-lve-log dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

DROP TABLE IF EXISTS `clientes`;
CREATE TABLE `clientes` (
  `id_clientes` int(10) NOT NULL AUTO_INCREMENT,
  `razon_social` varchar(99) NOT NULL,
  `cliente_estado_id` int(10) DEFAULT 1,
  `ruc` int(10) NOT NULL,
  `dv` int(10) NOT NULL,
  `telefono` varchar(255) NOT NULL,
  `correo` varchar(255) NOT NULL,
  `marangatu_pass` varchar(255) NOT NULL,
  `ips_rei_pass` varchar(255) NOT NULL,
  `siara_pass` varchar(255) NOT NULL,
  `hechauka_pass` varchar(255) NOT NULL,
  `mt_reop_pass` varchar(255) NOT NULL,
  `seprelad_pass` varchar(255) NOT NULL,
  `iva_vto` int(10) DEFAULT NULL,
  `cliente_iva_id` int(10) NOT NULL,
  `cliente_irp_id` int(10) DEFAULT 1,
  `cliente_irp_rsp_id` int(10) NOT NULL,
  `file_foto_perfil` varchar(50) NOT NULL,
  `users_id` int(10) DEFAULT 1,
  PRIMARY KEY (`id_clientes`),
  KEY `users_id` (`users_id`),
  KEY `cliente_estado_id` (`cliente_estado_id`),
  KEY `cliente_irp_id` (`cliente_irp_id`),
  CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`),
  CONSTRAINT `clientes_ibfk_2` FOREIGN KEY (`cliente_estado_id`) REFERENCES `cliente_estado` (`id_cliente_estado`),
  CONSTRAINT `clientes_ibfk_3` FOREIGN KEY (`cliente_irp_id`) REFERENCES `cliente_irp` (`id_cliente_irp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `clientes` (`id_clientes`, `razon_social`, `cliente_estado_id`, `ruc`, `dv`, `telefono`, `correo`, `marangatu_pass`, `ips_rei_pass`, `siara_pass`, `hechauka_pass`, `mt_reop_pass`, `seprelad_pass`, `iva_vto`, `cliente_iva_id`, `cliente_irp_id`, `cliente_irp_rsp_id`, `file_foto_perfil`, `users_id`) VALUES
(1,	'CLIENTE INDEFINIDO',	1,	0,	0,	'',	'',	'',	'',	'',	'',	'',	'',	NULL,	2,	NULL,	2,	'',	1),
(1001,	'CRISTIAN RAMON AMARILLA CLOSS',	2,	1591666,	9,	'',	'',	'estudio876543210',	'',	'',	'',	'',	'',	19,	2,	2,	2,	'',	1),
(1002,	'ANTIA ISABEL LOPEZ GOMEZ',	2,	1555181,	4,	'',	'',	'Antia186',	'',	'',	'',	'',	'',	0,	1,	1,	2,	'C:fakepathantia.jpg',	1),
(1003,	'GERARDO GONZALEZ',	2,	5148738,	1,	'',	'',	'',	'',	'',	'',	'',	'',	0,	2,	2,	2,	'',	1),
(1004,	'Cris Hotmail',	1,	0,	7,	'',	'',	'',	'',	'',	'',	'',	'',	1,	2,	2,	2,	'',	1),
(1005,	'JUAN CARLOS FRETES OCAMPOS',	2,	1841145,	2,	'',	'',	'',	'',	'',	'',	'',	'',	0,	2,	2,	2,	'C:fakepathWhatsApp Image 2026-05-06 at 15.12.17 (1',	1),
(1006,	'Gilda Azurina',	2,	2074335,	1,	'',	'',	'',	'',	'',	'',	'',	'',	0,	2,	1,	2,	'',	1),
(1007,	'David Acosta',	2,	3801906,	0,	'',	'',	'Glucocalix123#',	'',	'',	'',	'',	'',	19,	1,	2,	1,	'C:fakepathWhatsApp Image 2026-05-06 at 15.20.09.jp',	1),
(1008,	'Soledad Vega',	2,	2988205,	2,	'',	'',	'',	'Sole12345*',	'',	'',	'',	'',	0,	1,	1,	2,	'',	1),
(1009,	'Domingos Da Cunha',	2,	9190317,	3,	'',	'',	'Domingos2026!',	'',	'',	'',	'',	'',	21,	1,	1,	2,	'',	1),
(1010,	'MIGUEL ANGEL DUARTE 0982395944',	2,	4933735,	1,	'',	'',	'Miguel4933735',	'',	'',	'',	'',	'',	17,	1,	1,	2,	'',	1),
(1011,	'LUIZ GONZAGA CHIAPETA DUPONT ',	2,	9481097,	4,	'',	'',	'#Lg160359',	'',	'',	'',	'',	'',	21,	1,	2,	2,	'C:fakepathchapeta.jpg',	1),
(1012,	' LUIS GABRIEL  IRRAZABAL MEDINA  (0972)746246',	2,	3947147,	0,	'',	'',	'',	'',	'',	'',	'',	'',	21,	1,	2,	2,	'',	1),
(1013,	'MARIA-DEL-CARMEN VALENZUELA CABRERA ',	2,	4290990,	2,	'',	'',	'',	'',	'',	'',	'',	'',	0,	1,	2,	2,	'',	1);

DROP TABLE IF EXISTS `cliente_estado`;
CREATE TABLE `cliente_estado` (
  `id_cliente_estado` int(10) NOT NULL AUTO_INCREMENT,
  `label_cliente_estado` varchar(255) DEFAULT NULL,
  `name_cliente_estado` varchar(99) DEFAULT NULL,
  `detail_cliente_estado` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_cliente_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cliente_estado` (`id_cliente_estado`, `label_cliente_estado`, `name_cliente_estado`, `detail_cliente_estado`) VALUES
(1,	'<span class=\"badge badge-primary\">Inactivo</span>',	'Inactivo',	''),
(2,	'<span class=\"badge badge-success\">ACTIVO</span>',	'Activo',	'');

DROP TABLE IF EXISTS `cliente_irp`;
CREATE TABLE `cliente_irp` (
  `id_cliente_irp` int(10) NOT NULL AUTO_INCREMENT,
  `name_cliente_irp` varchar(99) DEFAULT NULL,
  `detail_cliente_irp` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_cliente_irp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cliente_irp` (`id_cliente_irp`, `name_cliente_irp`, `detail_cliente_irp`) VALUES
(1,	'SI',	''),
(2,	'NO',	'');

DROP TABLE IF EXISTS `cliente_irp_rsp`;
CREATE TABLE `cliente_irp_rsp` (
  `id_cliente_irp_rsp` int(10) NOT NULL AUTO_INCREMENT,
  `name_cliente_irp_rsp` varchar(99) DEFAULT NULL,
  `detail_cliente_irp_rsp` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_cliente_irp_rsp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cliente_irp_rsp` (`id_cliente_irp_rsp`, `name_cliente_irp_rsp`, `detail_cliente_irp_rsp`) VALUES
(1,	'SI',	''),
(2,	'NO',	'');

DROP TABLE IF EXISTS `cliente_iva`;
CREATE TABLE `cliente_iva` (
  `id_cliente_iva` int(10) NOT NULL AUTO_INCREMENT,
  `name_cliente_iva` varchar(99) DEFAULT NULL,
  `detail_cliente_iva` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_cliente_iva`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cliente_iva` (`id_cliente_iva`, `name_cliente_iva`, `detail_cliente_iva`) VALUES
(1,	'SI',	''),
(2,	'NO',	'');

DROP TABLE IF EXISTS `cobros`;
CREATE TABLE `cobros` (
  `id_cobros` int(10) NOT NULL AUTO_INCREMENT,
  `clientes_id` int(10) DEFAULT NULL,
  `monto_pagado` varchar(255) DEFAULT NULL,
  `fecha_pago` date NOT NULL,
  `forma_pago_id` int(10) DEFAULT NULL,
  `file_foto_comprobante` varchar(255) NOT NULL,
  `users_id` int(10) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_cobros`),
  KEY `clientes_id` (`clientes_id`),
  KEY `forma_pago_id` (`forma_pago_id`),
  KEY `users_id` (`users_id`),
  CONSTRAINT `cobros_ibfk_1` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `cobros_ibfk_2` FOREIGN KEY (`forma_pago_id`) REFERENCES `forma_pago` (`id_forma_pago`),
  CONSTRAINT `cobros_ibfk_3` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cobros` (`id_cobros`, `clientes_id`, `monto_pagado`, `fecha_pago`, `forma_pago_id`, `file_foto_comprobante`, `users_id`, `timestamp`) VALUES
(1,	1001,	'100000',	'2023-01-17',	1,	'',	1,	'2023-01-17 18:29:07');

DROP TABLE IF EXISTS `cod_condicion_venta`;
CREATE TABLE `cod_condicion_venta` (
  `id_cod_condicion_venta` int(10) NOT NULL AUTO_INCREMENT,
  `name_cod_condicion_venta` varchar(99) NOT NULL,
  `detail_cod_condicion_venta` varchar(99) NOT NULL,
  PRIMARY KEY (`id_cod_condicion_venta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cod_condicion_venta` (`id_cod_condicion_venta`, `name_cod_condicion_venta`, `detail_cod_condicion_venta`) VALUES
(1,	'CONTADO',	''),
(2,	'CRÉDITO',	'');

DROP TABLE IF EXISTS `cod_tipoidentificador`;
CREATE TABLE `cod_tipoidentificador` (
  `id_cod_tipoidentificador` int(10) NOT NULL AUTO_INCREMENT,
  `name_cod_tipoidentificador` varchar(99) NOT NULL,
  `detail_cod_tipoidentificador` varchar(99) NOT NULL,
  PRIMARY KEY (`id_cod_tipoidentificador`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cod_tipoidentificador` (`id_cod_tipoidentificador`, `name_cod_tipoidentificador`, `detail_cod_tipoidentificador`) VALUES
(11,	'RUC',	''),
(12,	'CÉDULA DE IDENTIDAD',	'');

DROP TABLE IF EXISTS `cod_tipo_comprobante`;
CREATE TABLE `cod_tipo_comprobante` (
  `id_cod_tipo_comprobante` int(11) NOT NULL,
  `nombre` varchar(77) NOT NULL,
  `tipos` varchar(16) NOT NULL,
  PRIMARY KEY (`id_cod_tipo_comprobante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cod_tipo_comprobante` (`id_cod_tipo_comprobante`, `nombre`, `tipos`) VALUES
(101,	'AUTOFACTURA',	'COMPRAS'),
(102,	'BOLETA DE TRANSPORTE PÚBLICO DE PASAJEROS',	'VENTAS, COMPRAS'),
(103,	'BOLETA DE VENTA',	'VENTAS, COMPRAS'),
(104,	'BOLETA RESIMPLE',	'COMPRAS'),
(105,	'BOLETOS DE LOTERÍAS, JUEGOS DE AZAR',	'VENTAS, COMPRAS'),
(106,	'BOLETO O TICKET DE TRANSPORTE AÉREO',	'VENTAS, COMPRAS'),
(107,	'DESPACHO DE IMPORTACIÓN',	'OMPRAS'),
(108,	'ENTRADA A ESPECTÁCULOS PÚBLICOS',	'VENTAS, COMPRAS'),
(109,	'FACTURA',	'VENTAS, COMPRAS'),
(110,	'NOTA DE CRÉDITO',	'VENTAS, COMPRAS'),
(111,	'NOTA DE DÉBITO',	'VENTAS, COMPRAS'),
(112,	'TICKET MÁQUINA REGISTRADORA',	'VENTAS, COMPRAS'),
(201,	'COMPROBANTE DE EGRESOS POR COMPRAS A CRÉDITO',	'EGRESOS'),
(202,	'COMPROBANTE DEL EXTERIOR LEGALIZADO',	'EGRESOS'),
(203,	'COMPROBANTE DE INGRESO POR VENTAS A CRÉDITO',	'INGRESOS'),
(204,	'COMPROBANTE DE INGRESOS ENTIDADES PÚBLICAS, RELGIOSAS O DE BENEFICIO PÚBLICO',	'EGRESOS'),
(205,	'EXTRACTO DE CUENTA – BILLETAJE ELECTRÓNICO',	'EGRESOS'),
(206,	'EXTRACTO DE CUENTA DE IPS',	'EGRESOS'),
(207,	'EXTRACTO DE CUENTA TC/TD',	'EGRESOS'),
(208,	'LIQUIDACIÓN DE SALARIO',	'NGRESOS, EGRESOS'),
(209,	'OTROS COMPROBANTES DE EGRESOS',	'EGRESOS'),
(210,	'OTROS COMPROBANTES DE INGRESOS',	'INGRESOS'),
(211,	'TRANSFERENCIAS O GIROS BANCARIOS/ BOLETA DE DEPÓSITO',	'EGRESOS');

DROP TABLE IF EXISTS `cod_tipo_registros`;
CREATE TABLE `cod_tipo_registros` (
  `id_cod_tipo_registros` int(10) NOT NULL AUTO_INCREMENT,
  `name_cod_tipo_registros` varchar(99) NOT NULL,
  `detail_cod_tipo_registros` varchar(99) NOT NULL,
  PRIMARY KEY (`id_cod_tipo_registros`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `cod_tipo_registros` (`id_cod_tipo_registros`, `name_cod_tipo_registros`, `detail_cod_tipo_registros`) VALUES
(1,	'VENTAS',	''),
(2,	'COMPRAS',	''),
(3,	'INGRESOS',	''),
(4,	'EGRESOS',	'');

DROP TABLE IF EXISTS `comprobantes`;
CREATE TABLE `comprobantes` (
  `id_comprobantes` int(10) NOT NULL AUTO_INCREMENT,
  `clientes_id` int(10) DEFAULT 1,
  `cod_tipo_registros_id` int(10) DEFAULT 2,
  `cod_tipo_comprobante_id` int(10) DEFAULT 109,
  `cod_tipoidentificador_id` int(10) DEFAULT 11,
  `com_medio_generacion_id` int(10) DEFAULT 1,
  `identificador` int(10) NOT NULL,
  `razon_social` varchar(255) NOT NULL,
  `fecha_emision` date NOT NULL,
  `periodo` varchar(10) NOT NULL,
  `timbrado` int(10) NOT NULL,
  `comprobante` varchar(255) NOT NULL,
  `gravado_10` int(10) NOT NULL,
  `gravado_5` int(10) NOT NULL,
  `exento` int(10) NOT NULL,
  `total` int(10) NOT NULL,
  `com_categoria_id` int(10) DEFAULT 11,
  `cod_condicion_venta_id` int(10) DEFAULT 1,
  `com_mon_extr_id` int(10) DEFAULT 2,
  `com_imp_iva_id` int(10) DEFAULT 1,
  `com_imp_ire_id` int(10) DEFAULT 2,
  `com_imp_irp_id` int(10) DEFAULT 2,
  `com_estado_id` int(10) DEFAULT 1,
  `com_no_imputa_id` int(10) DEFAULT 2,
  `file_foto` varchar(255) DEFAULT NULL,
  `foto_bot` varchar(255) DEFAULT NULL,
  `ocr` text NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `users_id` int(10) DEFAULT 1,
  `chatid` varchar(255) DEFAULT NULL,
  `cliente_ruc` varchar(255) DEFAULT NULL,
  `cliente_razon_social` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comprobantes`),
  KEY `clientes_id` (`clientes_id`),
  KEY `cod_tipo_registros_id` (`cod_tipo_registros_id`),
  KEY `cod_tipoidentificador_id` (`cod_tipoidentificador_id`),
  KEY `cod_condicion_venta_id` (`cod_condicion_venta_id`),
  KEY `users_id` (`users_id`),
  KEY `cod_tipo_comprobante_id` (`cod_tipo_comprobante_id`),
  KEY `com_mon_extr_id` (`com_mon_extr_id`),
  KEY `com_imp_iva_id` (`com_imp_iva_id`),
  KEY `com_imp_ire_id` (`com_imp_ire_id`),
  KEY `com_imp_irp_id` (`com_imp_irp_id`),
  KEY `com_estado_id` (`com_estado_id`),
  KEY `com_no_imputa_id` (`com_no_imputa_id`),
  KEY `com_categoria_id` (`com_categoria_id`),
  KEY `com_medio_generacion_id` (`com_medio_generacion_id`),
  CONSTRAINT `comprobantes_ibfk_1` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `comprobantes_ibfk_10` FOREIGN KEY (`com_imp_ire_id`) REFERENCES `com_imp_ire` (`id_com_imp_ire`),
  CONSTRAINT `comprobantes_ibfk_11` FOREIGN KEY (`com_imp_irp_id`) REFERENCES `com_imp_irp` (`id_com_imp_irp`),
  CONSTRAINT `comprobantes_ibfk_12` FOREIGN KEY (`com_estado_id`) REFERENCES `com_estado` (`id_com_estado`),
  CONSTRAINT `comprobantes_ibfk_13` FOREIGN KEY (`com_no_imputa_id`) REFERENCES `com_no_imputa` (`id_com_no_imputa`),
  CONSTRAINT `comprobantes_ibfk_14` FOREIGN KEY (`com_medio_generacion_id`) REFERENCES `com_medio_generacion` (`id_com_medio_generacion`),
  CONSTRAINT `comprobantes_ibfk_2` FOREIGN KEY (`cod_tipo_registros_id`) REFERENCES `cod_tipo_registros` (`id_cod_tipo_registros`),
  CONSTRAINT `comprobantes_ibfk_3` FOREIGN KEY (`cod_tipoidentificador_id`) REFERENCES `cod_tipoidentificador` (`id_cod_tipoidentificador`),
  CONSTRAINT `comprobantes_ibfk_5` FOREIGN KEY (`cod_condicion_venta_id`) REFERENCES `cod_condicion_venta` (`id_cod_condicion_venta`),
  CONSTRAINT `comprobantes_ibfk_6` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`),
  CONSTRAINT `comprobantes_ibfk_7` FOREIGN KEY (`cod_tipo_comprobante_id`) REFERENCES `cod_tipo_comprobante` (`id_cod_tipo_comprobante`),
  CONSTRAINT `comprobantes_ibfk_8` FOREIGN KEY (`com_mon_extr_id`) REFERENCES `com_mon_extr` (`id_com_mon_extr`),
  CONSTRAINT `comprobantes_ibfk_9` FOREIGN KEY (`com_imp_iva_id`) REFERENCES `com_imp_iva` (`id_com_imp_iva`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;


DROP TABLE IF EXISTS `com_categoria`;
CREATE TABLE `com_categoria` (
  `id_com_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `com_categoria_tipo_id` int(11) NOT NULL,
  `nombre_categoria` varchar(255) NOT NULL,
  PRIMARY KEY (`id_com_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_categoria` (`id_com_categoria`, `com_categoria_tipo_id`, `nombre_categoria`) VALUES
(11,	16,	''),
(3456,	1,	'agua'),
(3457,	1,	'luz'),
(3458,	1,	'internet'),
(3459,	1,	'telefonía'),
(3460,	1,	'suscripciones'),
(3461,	1,	'tv cable'),
(3462,	1,	'club social'),
(3463,	1,	'otro'),
(3464,	2,	'Alquiler'),
(3465,	2,	'Hipoteca'),
(3466,	2,	'servicio de Limpieza'),
(3467,	2,	'Remodelaciones'),
(3468,	2,	'Seguro Hogar'),
(3469,	2,	'Mantenimiento'),
(3470,	2,	'Mobiliario'),
(3471,	2,	'expensas'),
(3472,	2,	'Electrodomésticos'),
(3473,	2,	'Basura'),
(3474,	2,	'servicio de jardineria'),
(3475,	2,	'servicio de promería'),
(3476,	2,	'servicio veterinario'),
(3477,	2,	'gastos de mascotas'),
(3478,	2,	'mantenimiento de piscina'),
(3479,	2,	'lavandería'),
(3480,	2,	'otro'),
(3481,	3,	'combustible'),
(3482,	3,	'pasaje'),
(3483,	3,	'bolt'),
(3484,	3,	'uber'),
(3485,	3,	'taxi'),
(3486,	3,	'estacionamiento'),
(3487,	3,	'multas'),
(3488,	3,	'peajes'),
(3489,	3,	'taller mecánico'),
(3490,	3,	'aceite o lubricantes'),
(3491,	3,	'neumáticos o cubiertas'),
(3492,	3,	'lavadero'),
(3493,	3,	'accidentes automovilísticos'),
(3494,	3,	'otro'),
(3495,	4,	'medicamentos'),
(3496,	4,	'farmacia'),
(3497,	4,	'Seguro médico'),
(3498,	4,	'atención médica'),
(3499,	4,	'dentista'),
(3500,	4,	'oculista'),
(3501,	4,	'psicólogo'),
(3502,	4,	'IPS'),
(3503,	4,	'Consultas'),
(3504,	4,	'Exámenes de Laboratorio'),
(3505,	4,	'otro'),
(3506,	5,	'peluquería'),
(3507,	5,	'farmacia'),
(3508,	5,	'cremas'),
(3509,	5,	'maquillaje'),
(3510,	5,	'belleza'),
(3511,	5,	'tratamientos'),
(3512,	5,	'Masajes'),
(3513,	5,	'cosméticos'),
(3514,	5,	'Peluquería'),
(3515,	5,	'Tratamientos de Belleza'),
(3516,	5,	'Suplementos Alimenticios'),
(3517,	5,	'accesorios'),
(3518,	5,	'Salón de belleza'),
(3519,	5,	'Otros'),
(3520,	6,	'supermercado en general'),
(3521,	6,	'almacén'),
(3522,	6,	'despensa'),
(3523,	6,	'bebidas'),
(3524,	6,	'verdulería'),
(3525,	6,	'carnicería'),
(3526,	6,	'otro'),
(3527,	7,	'ropa'),
(3528,	7,	'zapato'),
(3529,	7,	'cartera'),
(3530,	7,	'accesorios'),
(3531,	7,	'joyas'),
(3532,	7,	'otro'),
(3533,	8,	'hotel'),
(3534,	8,	'restaurante/pizzeria/lomiteria/ha'),
(3535,	8,	'golosinas'),
(3536,	8,	'bar'),
(3537,	8,	'salidas en familia'),
(3538,	8,	'Vacaciones'),
(3539,	8,	'salidas a comer afuera'),
(3540,	8,	'bodegas'),
(3541,	8,	'futbol'),
(3542,	8,	'Cine'),
(3543,	8,	'Teatro'),
(3544,	8,	'Conciertos'),
(3545,	8,	'Eventos Deportivos'),
(3546,	8,	'Fiestas'),
(3547,	8,	'Celebraciones'),
(3548,	8,	'regalos'),
(3549,	8,	'Gimnasio'),
(3550,	8,	'piscina'),
(3551,	8,	'pasatiempo'),
(3552,	8,	'deporte'),
(3553,	8,	'revistas'),
(3554,	8,	'diarios'),
(3555,	8,	'libros'),
(3556,	8,	'ocio'),
(3557,	8,	'otro'),
(3558,	9,	'IVA'),
(3559,	9,	'IRE'),
(3560,	9,	'IRP'),
(3561,	9,	'Tasas Municipales'),
(3562,	9,	'Patente'),
(3563,	9,	'Registro de conducir'),
(3564,	9,	'otro'),
(3565,	10,	'Seguro de Vida'),
(3566,	10,	'Seguro de Sepelio'),
(3567,	10,	'otro'),
(3568,	11,	'Donaciones'),
(3569,	11,	'Diezmos'),
(3570,	11,	'Ofrendas'),
(3571,	11,	'Ayuda Social'),
(3572,	11,	'rifas'),
(3573,	11,	'polladas'),
(3574,	11,	'mesada'),
(3575,	11,	'ayuda a enfermos'),
(3576,	11,	'otro'),
(3577,	12,	'Cuadernos'),
(3578,	12,	'Libros'),
(3579,	12,	'Inscripciones'),
(3580,	12,	'Tutorías'),
(3581,	12,	'Clases Particulares'),
(3582,	12,	'Uniformes'),
(3583,	12,	'Excursiones'),
(3584,	12,	'Actividades'),
(3585,	12,	'otro'),
(3586,	13,	'Celular/smartphone'),
(3587,	13,	'reloj/smartwatch'),
(3588,	13,	'notebook'),
(3589,	13,	'tablet'),
(3590,	13,	'auriculares/headphone'),
(3591,	13,	'equipo de sonido'),
(3592,	13,	'accesorios'),
(3593,	13,	'otro'),
(3594,	14,	'cuotas prestamos'),
(3595,	14,	'aportes y solidaridad cooperativa'),
(3596,	14,	'gastos financieros'),
(3597,	14,	'otro'),
(3598,	15,	'Compra de Proveedores'),
(3599,	15,	'otro'),
(3600,	2,	'Cuota terreno'),
(3601,	3,	'Courier / Encomienda / Envíos'),
(3602,	17,	'Artículos de Oficina: boligrafos,'),
(3603,	2,	'Ferretería: Artículos varios para'),
(3604,	2,	'Elementos de cocina'),
(3605,	12,	'Cuotas de Instutición Educativa'),
(3606,	18,	'venta de bienes y servicios'),
(3607,	6,	'Almuerzo');

DROP TABLE IF EXISTS `com_categoria_tipo`;
CREATE TABLE `com_categoria_tipo` (
  `id_com_categoria_tipo` int(10) NOT NULL AUTO_INCREMENT,
  `nombre_tipo` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`id_com_categoria_tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_categoria_tipo` (`id_com_categoria_tipo`, `nombre_tipo`) VALUES
(1,	'SERVICIOS'),
(2,	'VIVIENDA'),
(3,	'TRANSPORTE'),
(4,	'SALUD'),
(5,	'BELLEZA'),
(6,	'ALIMENTOS'),
(7,	'VESTIMENTA'),
(8,	'ENTRETENIMIENTO'),
(9,	'IMPUESTOS'),
(10,	'SEGUROS'),
(11,	'APORTES'),
(12,	'EDUCACION'),
(13,	'ELECTRÓNICOS'),
(14,	'FINANCIEROS'),
(15,	'MERCADERÍAS'),
(16,	'SIN DEFINIR'),
(17,	'LABORAL'),
(18,	'VENTAS');

DROP TABLE IF EXISTS `com_estado`;
CREATE TABLE `com_estado` (
  `id_com_estado` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_estado` varchar(99) DEFAULT NULL,
  `detail_com_estado` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_estado` (`id_com_estado`, `name_com_estado`, `detail_com_estado`) VALUES
(1,	'Cargado',	''),
(2,	'Comprobante ilegible',	''),
(3,	'No corresponde el RUC',	''),
(4,	'Escaneado incompleto',	''),
(5,	'Es continuación del anterior',	''),
(6,	'Escaneado en blanco',	''),
(7,	'Corresponde a otro periodo',	''),
(8,	'Comprobante Virtual KUDE',	'');

DROP TABLE IF EXISTS `com_imp_ire`;
CREATE TABLE `com_imp_ire` (
  `id_com_imp_ire` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_imp_ire` varchar(99) DEFAULT NULL,
  `detail_com_imp_ire` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_imp_ire`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_imp_ire` (`id_com_imp_ire`, `name_com_imp_ire`, `detail_com_imp_ire`) VALUES
(1,	'S',	''),
(2,	'N',	'');

DROP TABLE IF EXISTS `com_imp_irp`;
CREATE TABLE `com_imp_irp` (
  `id_com_imp_irp` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_imp_irp` varchar(99) DEFAULT NULL,
  `detail_com_imp_irp` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_imp_irp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_imp_irp` (`id_com_imp_irp`, `name_com_imp_irp`, `detail_com_imp_irp`) VALUES
(1,	'S',	''),
(2,	'N',	'');

DROP TABLE IF EXISTS `com_imp_iva`;
CREATE TABLE `com_imp_iva` (
  `id_com_imp_iva` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_imp_iva` varchar(99) DEFAULT NULL,
  `detail_com_imp_iva` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_imp_iva`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_imp_iva` (`id_com_imp_iva`, `name_com_imp_iva`, `detail_com_imp_iva`) VALUES
(1,	'S',	''),
(2,	'N',	'');

DROP TABLE IF EXISTS `com_medio_generacion`;
CREATE TABLE `com_medio_generacion` (
  `id_com_medio_generacion` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_medio_generacion` varchar(99) DEFAULT NULL,
  `detail_com_medio_generacion` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_medio_generacion`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `com_medio_generacion` (`id_com_medio_generacion`, `name_com_medio_generacion`, `detail_com_medio_generacion`) VALUES
(1,	'AUTOIMPRESORES',	''),
(2,	'2',	NULL),
(3,	'PREIMPRESOS',	''),
(4,	'NULL',	'NULL'),
(5,	'NULL',	'NULL'),
(6,	'COMPROBANTES VIRTUALES',	'NULL'),
(7,	'DOCUMENTOS ELECTRÓNICOS',	'NULL');

DROP TABLE IF EXISTS `com_mon_extr`;
CREATE TABLE `com_mon_extr` (
  `id_com_mon_extr` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_mon_extr` varchar(99) DEFAULT NULL,
  `detail_com_mon_extr` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_mon_extr`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_mon_extr` (`id_com_mon_extr`, `name_com_mon_extr`, `detail_com_mon_extr`) VALUES
(1,	'S',	''),
(2,	'N',	'');

DROP TABLE IF EXISTS `com_no_imputa`;
CREATE TABLE `com_no_imputa` (
  `id_com_no_imputa` int(10) NOT NULL AUTO_INCREMENT,
  `name_com_no_imputa` varchar(99) DEFAULT NULL,
  `detail_com_no_imputa` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_com_no_imputa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `com_no_imputa` (`id_com_no_imputa`, `name_com_no_imputa`, `detail_com_no_imputa`) VALUES
(1,	'S',	''),
(2,	'N',	'');

DROP TABLE IF EXISTS `documentos`;
CREATE TABLE `documentos` (
  `id_documentos` int(10) NOT NULL AUTO_INCREMENT,
  `clientes_id` int(10) DEFAULT NULL,
  `periodo` varchar(255) NOT NULL,
  `doc_tipo_id` int(10) DEFAULT NULL,
  `file_pdf_doc` varchar(255) NOT NULL,
  `users_id` int(10) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_documentos`),
  KEY `clientes_id` (`clientes_id`),
  KEY `doc_tipo_id` (`doc_tipo_id`),
  KEY `users_id` (`users_id`),
  CONSTRAINT `documentos_ibfk_1` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `documentos_ibfk_2` FOREIGN KEY (`doc_tipo_id`) REFERENCES `doc_tipo` (`id_doc_tipo`),
  CONSTRAINT `documentos_ibfk_3` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `documentos` (`id_documentos`, `clientes_id`, `periodo`, `doc_tipo_id`, `file_pdf_doc`, `users_id`, `timestamp`) VALUES
(1,	1001,	'2022-10',	2,	'C:fakepath1001-IVA-10-2022.pdf',	1,	'2023-01-18 18:19:21'),
(2,	1001,	'2022-11',	2,	'C:fakepath1001-iva-2022-11.pdf',	1,	'2023-01-18 18:36:37'),
(3,	1001,	'2022-12',	2,	'C:fakepathCRISTIAN-MARANGATU.pdf',	1,	'2023-01-19 22:04:17'),
(4,	1001,	'2022-12',	3,	'C:fakepathcct-enero-2023.pdf',	1,	'2023-01-19 22:04:27'),
(5,	1001,	'2023-01',	3,	'C:fakepathVer Documento _ MARANGATU.pdf',	1,	'2023-02-20 18:04:45'),
(6,	1001,	'2023-01',	2,	'C:fakepathVer Documento _ MARANGATU.pdf',	1,	'2023-02-20 18:05:33'),
(7,	1001,	'2023-02',	2,	'C:fakepath2023-02.pdf',	1,	'2023-03-21 13:20:02'),
(8,	1001,	'2023-02',	3,	'C:fakepath2023-02-CCT.pdf',	1,	'2023-03-21 13:20:19'),
(9,	1001,	'2023-04',	2,	'C:fakepath2023-04.pdf',	1,	'2023-05-20 00:08:37'),
(10,	1001,	'2023-04',	3,	'C:fakepath2023-04-CCT.pdf',	1,	'2023-05-20 00:20:18');

DROP TABLE IF EXISTS `doc_tipo`;
CREATE TABLE `doc_tipo` (
  `id_doc_tipo` int(10) NOT NULL AUTO_INCREMENT,
  `name_doc_tipo` varchar(99) NOT NULL,
  `detail_doc_tipo` varchar(99) NOT NULL,
  PRIMARY KEY (`id_doc_tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `doc_tipo` (`id_doc_tipo`, `name_doc_tipo`, `detail_doc_tipo`) VALUES
(1,	'Sin Definir',	''),
(2,	'Declaración Jurada IVA',	''),
(3,	'Certificado de Cumplimiento Tributario - CCT',	'');

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `facturas`;
CREATE TABLE `facturas` (
  `id_facturas` int(11) NOT NULL AUTO_INCREMENT,
  `chatid` varchar(255) NOT NULL,
  `ruta_imagen` varchar(255) NOT NULL,
  `ocr_texto` text DEFAULT NULL,
  `proveedor_ruc` varchar(255) DEFAULT NULL,
  `proveedor_nombre` varchar(255) DEFAULT NULL,
  `cliente_ruc` varchar(255) DEFAULT NULL,
  `cliente_razon_social_nombre` varchar(255) DEFAULT NULL,
  `fecha_emision` varchar(50) DEFAULT NULL,
  `timbrado` varchar(50) DEFAULT NULL,
  `nro_comprobante` varchar(50) DEFAULT NULL,
  `gravado_10` varchar(50) DEFAULT NULL,
  `gravado_5` varchar(50) DEFAULT NULL,
  `exento` varchar(50) DEFAULT NULL,
  `total` varchar(50) DEFAULT NULL,
  `condicion_compra` varchar(10) DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_facturas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

INSERT INTO `facturas` (`id_facturas`, `chatid`, `ruta_imagen`, `ocr_texto`, `proveedor_ruc`, `proveedor_nombre`, `cliente_ruc`, `cliente_razon_social_nombre`, `fecha_emision`, `timbrado`, `nro_comprobante`, `gravado_10`, `gravado_5`, `exento`, `total`, `condicion_compra`, `fecha_registro`) VALUES
(1,	'916320120',	'photos/file_10.jpg',	'Timbrado N* 18174736 Fecha Inicio Vigencia: 17/07/2025 Fecha Fin Vigencia: 31/07/2026 RUC: 2122155 -3 FACTURA N 001-001: 0029661 Battllana N* 1319 c/ Ana Diaz Cel.: (0981) 137 191 / (0983) 139 581 Tel.: (021) 204 443/ Asunción - Paraguay FECHA DE EMISIÓN: CONDICIÓN DE VENTA:CONTADO CRÉDITO NOMBRE O RAZÓN SOCIAL: RUC/ CI, N*%: NOTA DE REMISIÓN N*: DIRECCIÓN: SUB-TOTALUES: TOTAL A PAGARYen letras) GUARANÍES: LIQUIDACIÓN DEL |.V.A.: TOTAL LVA.: INDUGRAF se sis Francisco Oumodo Lopez CAL N 1738- RUE: 3742124-3- Va Numeración 001-001 755.000 Form: del 28.801 al 33.500 / 47-07-2028 Y CeL10901) 297 02) -IndusrlEhoimatas OSINAL CUENTE Coamo UTA ',	'2122155-3',	'Indugraf',	'3742124-3',	'Francisco Oumodo Lopez',	'',	'18174736',	'',	'',	'',	'',	'755.000',	'1',	'2025-11-27 17:34:34'),
(2,	'916320120',	'photos/file_11.jpg',	'*SPIZZERIA BONANZA SRL. 80107299-9 TEL. 021 514 683 Calle Piantuta y Fulgencio R. Mo reno Fernando de la Mora NRO OP: 302697 Fecha: 22-11-2025 Hora: 21:5 FACTURA NRog 001-005-0013808 TIMBRADO: 17749853 F.DESDE:10-01-2025 F.HASTA:31-01 -2026 RAZON SOCIAL: CRISTIAN AMARILLA R.U.C.: 1591666-9 Descripcion Cant — Precio Total 1KG PROMO INVIERNO 1.000 55.000 55.000 AGREGADO 2.000 2.000 2,000 4,000 CUCURUCHO POR UNIDAD 5,000 1.000 5,000 SUB TOTAL 64,000 DESCUENTOS: 0 TOTAL DE EXENTAS GS: — O TOTAL GRAVADAS 10% GS: 64.000 TOTAL GRAVADAS 5% GS: O PE TOTAL IVA 104 ES: 5.818 TOTAL 1VA 8% ! TOTAL: 64.000 Gracias por Su compra!!! ',	'80107299-9',	'SPIZZERIA BONANZA SRL.',	'1591666-9',	'CRISTIAN AMARILLA',	'22/11/2025',	'17749853',	'',	'64.000',	'',	'',	'64.000',	'1',	'2025-11-27 17:40:21'),
(3,	'1179904700',	'photos/file_13.jpg',	'arete a Elecrónin CAFOA 8 ¡RUC 801003100 UC! 007 VENEZUELA El SAN SALVADOR 777 Y aotegentes com py 007:008-00:304 sión 24/1/2025 1848 Factura Electón De9 0001558 — BOLSA HERMÉTICAIUKO SA—10% 7.00 2000 17,000 87008700 0.700 SUB TOTAL. 500 Productos el dsc Descuentos Varios TOTAL GS: TOTAL EXENTAS TOTAL GRAVADAS 10% 65 TOTAL GRAVADAS 5% GS LIQUIDACIÓN IVA TOTAL IVA 10% 4602 TOTAL IV E JOTALIVAGS 402 - INTEGRACION OR: sueo > Cantidad de arieulos: 4 Membre del ciente: BENITEZ BITTAR CONSTRUCTORA: ¡Dobimento de Identidad RUC: 801002083 Gandcion Vena! CONTADO CA. Cajerofa: Micaela Monserrat Vergara Cardozo ja de seta Factura Electronica on el numero de CDC Impreso abalo en Tipo:/eualla vet gov pylconsutas! 101801009180007008001384722026112410235418342 ESTE DOCUMENTO ES UNA REPRESENTACIÓN GRAFICA DE UN DOCUMENTO ELECTRONICO (XML) Por disposicion de la SET en o Decreto 312/18 Los comprobantes imominados (SIN NOMBRE no se permite realzar Notas de Credito por lo que sugerimos mencionar el numero de Cl 0 RUC por cada compra “GRACIAS POR SU PREFERENCIA ',	'801003100',	'Elecrónin CAFOA',	'801002083',	'BENITEZ BITTAR CONSTRUCTORA',	'24/01/2025',	'',	'',	'7.00',	'',	'2000',	'4602',	'1',	'2025-11-27 17:51:45'),
(4,	'916320120',	'photos/file_14.jpg',	'MY COMENCIO NL POR MENOR DE ARTICULOS DE FERRETERIA RUC: 95 COMENCIO AL. POR MAYOR DE OTROS PRODUCTOS N.CP Timbrado : 5 COMERCIO AL POR MAYOR DE ARTÍCULOS DE FERRETERÍA L =. Ven ceó Inicio dez 52 EL ASTR UN eos eo nine y 0€ menso FACTURA ELECTRÓNICA PEE AC CE 001-001-00178% Sociedad Anónima -— ABNCACIÓN DE CAUETILAS, PALAS Y COCNAR LENA Tuta cal, Estaria 1119 Pinto - Tel ux: (024) 05 332 105 45 49 (0001) 000 074 22 (024) 3207702 — FECHA DE EMIBION: NOMBRE O RAZON BOCIAL: CRISTIAN RAMON AMARILLA CLOSS UEPILLO DE ACERO MAZ MANGO PLASTICO DÉ 4015 LIMPIA VIDRIO DE 287 19 80M BC ECTI5 AJULLALUZ GRIS ESPACIAL DE 0/9) CO LIJA AL AGUA NP 100 IMINNER ULTRA UNIVERSAL DE 1LT TARUGO PLASTICO DE SOMM FASCY NRAFONDO P7 MADERA DE 174742 ARANDELA LIGA GALY. DE 1/4-UNID MECHA HO5 DE G.5MM YN LLAVE COMBINADA INDU DE $114 CIENTO CATORCE MIL.--- 5% 9 10% 10304 TOTAL IVA: 01900059174001001004708012025112712044976105 ESTE DOCUMENTO ES UNA REPRESENTACIÓN o — e * alidez de la misma en: https://ekutia.set.gov.py/consultas Cone a de orar la mudiacon do de e aca aan crea Mt ace cmo ros Pc Ca. Fuma. ',	'95',	'MY COMENCIO NL POR MENOR DE ARTICULOS DE FERRETERIA',	'01900059174',	'CRISTIAN RAMON AMARILLA CLOSS',	'',	'5',	'',	'',	'',	'',	'114',	'',	'2025-11-27 19:18:27'),
(5,	'916320120',	'photos/file_15.jpg',	'MEGA ELECTRICIDAD TIMBRADO Na: Materiales Eléctricos - Representaciones Fecha Fin Vigencia: 31/08/2026 - de Norma Garcia Ayala RUC: 2230719 -2 omercio al por menor de Artículos de Ferretería Comercio al por mayor de otros Productos n.c.p FACTURA Mcal. José F. Estigarribia N* 1450 c/ 1* de Mayo o 00 n an4 Teléfono.: (021) 507 533 - Cel.: (0983) 331 511 - Fdo. de la Mora - Paraguay Ne 001 ] v 0 3 4 e 4 : Fecha de Emisió 2225 Cond. Venta Contado[/) Crédito”) Y A ¿xo | Teléfono: Nombre o Razót RUC OCN Dirección: Descripción LOG ALL Gravadas 5% SUBTOTALES UML: («a ZE 50 Tal, (50x3) del 33.751 al 36.250 LIQUIDACION DEL IVA: (5%) PAIN cesiones de Fanny Beatriz Beaviz Cáceres Tar ante N 0 Fdo. de la Mora - Tel En ',	'2230719-2',	'MEGA ELECTRICIDAD',	'',	'Fanny Beatriz Beaviz Cáceres',	'22/05/2022',	'001',	'',	'',	'',	'',	'',	'1',	'2025-11-27 19:34:33'),
(6,	'916320120',	'photos/file_16.jpg',	'a «a ñ . TIMBRADO: N* 18325371 Vidriería “El Cristal” Er o EUA de Mas Vervando Dias Mancuelio RUC: 5458616-0 FACTURA ¡Comercio al por menor de vidrio | Otras invialaciones de consirocción Cel: (0984) 410 597 Case arena N-I2D Cats Venado E Sart ca N* 001-001 9001682 (10%) 94 — TOLVA 4990 — 4691513 - B - Mabiliación N1786 Tel.1021)557 607 Lo — OST. 00001451 37 0001900 - 097025 E Pedro Celso Ramirez Vilagra - RUC: =(0905) 954 434 - Cacique Cara N3320 e Avón Frdo de a Mora ',	'5458616-0',	'Vidriería “El Cristal”',	'(0905) 954 434',	'Pedro Celso Ramirez Vilagra',	'',	'18325371',	'',	'94',	'',	'',	'4990',	'',	'2025-11-28 16:02:59'),
(7,	'916320120',	'photos/file_17.jpg',	'4, HIT Sa: nía Ni “ $ 4 mn KUDE de Factura Electrónica SANTA ROSA DE LIMA $.a RUC: 80099290-3 COMERCIO AL POR MAYOR EN HIPERMERCADOS Y SUPERMERCADOS E-Mail: contabiidadsantarosadelima Qhotmail.com SUC: 001 Maurico J. Troche c/Picomayo me E Teléfono: 123456 Factura Nro e Inicio Vigencia: 11/08/2025 360 Fecha: 28/11/2025 16:18 Código Descrip Producto Cant. Prec. Unit. — Total IVA GALLETITAS RUMBA 36X110GR 10% 47802 2,000 5.250 10.500 Cantidad de articulos. — 1 TOTAL: Res.347-SEDECO: “e * Descuentos: 0 TOTAL PAGO ; 10.500 Efectivo E 10.500 SUBTOTALES LIQUIDACION IVA Exentas o Gravadas 5% 40.500 Gravadas 10%: T OTAL: 855 .— 955 Nombre del 2 Sin Nombre : - CONTADO Condicion de ena: € Caja: 3 - Eliza! de Caballero ',	'80099290-3',	'HIT Sa: nía Ni',	'',	'SANTA ROSA DE LIMA',	'28/11/2025',	'',	'',	'10.500',	'',	'40.500',	'10.500',	'1',	'2025-11-28 19:19:39'),
(8,	'916320120',	'photos/file_18.jpg',	'— TIMBRADO N? 18352403 FERRETERÍA Focha Inicio de Vigencia: 03/10/2025 * ELECTRICIDAD O BAZAR SANITARIOS * PINTURAS e TELEFONÍA Focha Fin de VE 31/10/2026 r * ART. DE PESCA C: 452207- E-mail: elect cipoforbasantaholmal! com FACTU RA www.electroferbasan. de Juan Carlos Mozo Alvarenga segs 000 o O (tren nooo yan empunr tner 0) UN 001-002 0066435 . (recHa DE EMISIÓN: — 211/2075 = ( VENDEDOR ) E CONDICIÓN DE VENTA: * ) NOMBRE O RAZÓN SOCIAL: — CRISTIAN AMARILLA RUCCI: 15916069 e | DIRECCIÓN: TELÉFONO: FECHA: CÓDIGO DEL CLIENTE: 12778 NOTA DE REMISIÓN N*: PRECIO CLASE DE MERCADERÍA Y/O SERVICIOS UNITARIO CEPILLO P/ROPA LIMPAKI REF:18 5.000 PRECINTA TRUPER COLORIDO SURTIDO 44208 750 ANILLO GOMA GARDEY 225 5000 100 ',	'15916069',	'CRISTIAN AMARILLA RUCCI',	'',	'',	'',	'18352403',	'',	'',	'',	'',	'',	'',	'2025-11-29 19:04:34'),
(9,	'916320120',	'photos/file_19.jpg',	'ERCIO AL POR MENOR DE PECIL COMERCIO ALPOY COMERCIOAL * Km 7- Meal Estgaria el Usher Rc 64270 inicio Vigencia: 090/2028 - Fecha Fín Vigencia: 31/10/2025 RUC: 801184924 pee Non00S 00 el 41 7 Producto Cant. IVA Unit, Importe ORIGINAL: CLIENTE CARFOR316 de JOSÉ Fomnerón - RUC: 2220177 -0- HAD. N 2163 - jul 160 + Nira, ra. de la Asunción e/ nd. Nacional - Telefax: 448-043 ',	'801184924',	'ERCIO AL POR MENOR DE PECIL COMERCIO ALPOY',	'2220177',	'JOSÉ Fomnerón',	'',	'',	'',	'',	'',	'',	'',	'',	'2025-12-02 13:00:33'),
(10,	'916320120',	'photos/file_20.jpg',	'Timbrado N” 18335053 Fecha Inicio Vigencia 26/09/2025 Fecha Fin Vigencia 30/09/2026 RUC: 3258542-0 JOYERÍA - COMPRA - VENTA DE ORO | FACTU RA IMNROJONAS de Fernando Gustavo Vera Aguilar Avda. Eusebio Ayala Km 5 Shopping Multiplaza - Col.: (0981) 164 123 Asunción - Paraguay | N* 001 - 001 0 0 1 1 7 4 8 Fecha: Y de 1 de 207 Condición de Venta: CONTADO [—] CRÉDITO Nombre o Razón Social: — Ceiiica Avienilte, Dirección: RUC: SON EOS a] Nota de Remisión N*: Fecha: Teléfono: counto Lan E | | — SUB-TOTALES TOTAL A PAGAR Guaranies: ODUeuto: frente > — e — LIQUIDACIÓN DEL IVA (5%): (10%): 2109 TOTALIVA: 2 de Matias Gabriel Vera Sandoval - RUC 4742064-2 - H Mexico 946 cl Tie Fariña -Cel, 0985 352 803- 10 Tal al 12,000 ',	'3258542-0',	'JOYERÍA - COMPRA - VENTA DE ORO',	'4742064-2',	'Matias Gabriel Vera Sandoval',	'01/01/207',	'18335053',	'',	'',	'2109',	'',	'12000',	'1',	'2025-12-02 21:19:54'),
(11,	'916320120',	'photos/file_21.jpg',	'LPTEAS NUC 80532877 CHILE Y MANDUVIRA 0991501678 MULTIPLAZA 4501 Sopa Miplaza bloque 8 planta baja TIMBRADO: 18263157 VALIDO DESDE: 01/06/2025 HASTA: 30/08/2078 — FACTURA NRO: (102-002-000730 CONDICIÓN DE VENTA: Contudo FECHA EMISION: 02/12/2025 18:28: TRANSACCIÓN Nro. 113429: PRODUCTO T.VA — CANTIDADPRECIO SUBSTOTAL UNITARIO ¿COMO HACER QUE TE PASEN COSAS BUENAS y E 1 100.000 100.000 ENCUENTRA 1U PERSONA VITAMINA N: E 1 100,000 199.009 RECUPERA TU MENTE RECONQUISTA TUVIDAS E 1 100.000 109.000 PROMO MARIAN ROJAS E 1 [) o TOTALA PAGAR: 68. 300.000 200.000 o ',	'80532877',	'LPTEAS NUC CHILE Y MANDUVIRA',	'0991501678',	'MULTIPLAZA',	'02/12/2025',	'18263157',	'',	'',	'',	'',	'200.000',	'1',	'2025-12-02 21:29:58'),
(12,	'916320120',	'photos/file_22.jpg',	'Bar - Comedor | — Timbrado Ne teste0s7 C RUC: 1257802 - 9 de Dela Mita Cáceres Mendoza - | VALIDO: ico 1809/2025 hasta 3009/2026 RESTAURANTES Y PARRILADAS FACTURA Ta: (02aoo 42 197 0 reta de ami 001-001 ]0 9028 2 CONDICIONES DE VENTA CONTADO | CRÉDITO Mesa N* ASUNCIÓN, DE DE20 Cliente o Razón Social: RUC: Dirección: CANT. |... DESCRIPCIÓN PUnit. 0 te TOTAL A PAGAR LIQUID. DEL IVA 10% TOTAL IVA (Da Se uno ona to ah amenas | OmeNAL: CUENTE ',	'1257802-9',	'Dela Mita Cáceres Mendoza',	'',	'Cliente o Razón Social',	'',	'ico 1809/2025 hasta 3009/2026',	'',	'',	'',	'',	'',	'1',	'2025-12-09 15:52:51'),
(13,	'916320120',	'photos/file_23.jpg',	'“o, 7 Me a — , o Lo. USAMOS ENCON. app Doña Chipa Fuente Shopping Salemma Av. Mariscal Estigarribia - Fuente Shopping Salemma 4196541-8 %, Caja: AUTOIMPRESOR 30/09 7 FACTURA E 001-002-0009075 Fecha: 2025-12-11 18:26:15 Timbrado: 18304398 Inicio: 2025-09-12 Veneno: 2026-09-30 23:59:59 : d DESCRIPCION CANT CODIGO PRECIO TOTAL CHIPA 4 QUESOS-STOCK DESCUENTO: 0 SUBTOTAL : 9,500 IVA: E TOTAL: 9,500 IVA 0%: IVA 5%: IVA 10%: 964 Cliente: AMARILLA CLOSS, CRISTIAN 4 RAMON Ter RUC: 1591868-9 o Dirección: NT Efectivo: 100000 ORIGINAL - CLIENTE OODUPLICADO - ARCHIVO TRIBUTARIO NOR DE AUTORIZACIÓN: 350010031679 ',	'4196541-8',	'Doña Chipa Fuente Shopping Salemma',	'1591868-9',	'AMARILLA CLOSS, CRISTIAN',	'11/12/2025',	'18304398',	'',	'964',	'',	'',	'9500',	'1',	'2025-12-11 21:27:06'),
(14,	'916320120',	'photos/file_26.jpg',	'Monte Libano Shawarma de Rayan Hommos Restaurantes y Parrilladas 11 de Setiempre N 2004 esq Emiliano R_ Fernandez Tel: 0982 933 000 Timbrado: Factura Nro Fecha: 13/1 ID Venta: 2 ajero/a: Ra Cliente: R.U.C, Came Hamb. Espe Mixto Descuento % Total Pagado Gs --SUBTO Exentas /A.0% IVA.5% Grav. 10% J IVA. 10% Totales 0 IVA Original: Cliente ',	'',	'Monte Libano Shawarma de Rayan Hommos Restaurantes y Parrilladas',	'R.U.C, Came Hamb. Espe Mixto',	'',	'13/01/0000',	'Factura Nro',	'',	'',	'',	'',	'',	'',	'2025-12-14 00:53:13'),
(15,	'1179904700',	'photos/file_27.jpg',	'nte L awarma Fecha Inicio Factura Nro ID Venta Cajero/a. Rayan Cliente Cristian Amarilie RUC 159161 Producto Total e 10% 30.000 Hamb. Especial yO 18.000 Mixto Te 30.000 Descuento % o Total Pagado Gs 78.000 _-SUBTOTALES-——IVA: o IVA.0% 0 IVA 5% 78000 IVA 10% ',	'',	'',	'159161',	'Cristian Amarilie',	'',	'',	'',	'',	'',	'',	'78000',	'',	'2025-12-14 00:59:06'),
(16,	'916320120',	'photos/file_28.jpg',	'e MAI ::PIZZERIA BUNNZA S.R.L.: RUC 80107299. TEL, 021 5 des Calle Piantuta y Fulgencio R. Mo reno Fernando de la Mora NRO OP: 317471 Fecha: 17-01-2026 Hora: 21:29 FACTURA NRoy 001-005-0022062 TIMBRADO: 17749853 Fe EURO: :10-01-2025 F.HASTA:31-01 -2021 RAZON SOCIAL: CRISTIAN AMARILLA R.U.C.: 159166-9 Descripcion Cant — Precio Tota CUCURUCHO POR UNIDAD 5,000 1.000 5,000 POTES 1 KILO 1,000 69.000 — 69,000 SUB TOTAL 74.000 DESCUENTOS: 0 TOTAL DE EXENTAS GS: —O TOTAL GRAVADAS 10% GS: 74,000 TOTAL GRAVADAS 5% GS: O TOTAL IVA 10% GS: 6.727 TOTAL IVA 5% GS: 0 TOTAL: 74.000 Gracias por su compra!!! ',	'80107299',	'PIZZERIA BUNNZA S.R.L.',	'159166-9',	'CRISTIAN AMARILLA',	'17/01/2026',	'17749853',	'',	'74,000',	'',	'',	'74.000',	'1',	'2026-01-18 01:08:04'),
(17,	'916320120',	'photos/file_32.jpg',	'ER GAUTO SERVICIOS Y MANDATOS 5,6 Sucursal: 05 Turno: 51 Impreso: 23/11/0025 - 12:16.70 ',	'',	'ER GAUTO SERVICIOS Y MANDATOS',	'',	'',	'23/11/0025',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-01-20 13:05:35'),
(18,	'916320120',	'photos/file_33.jpg',	'Atendio: ELIE GAUTO Sucursal: 05 SERVICIOS y Turno: 51 Impreso: E/11/0: - 12:16:39 MANDATOS -5,R Dña ',	'',	'',	'',	'',	'',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-01-20 13:07:31'),
(19,	'916320120',	'photos/file_34.jpg',	'y ANTIA ISABEL total Articulos : 5 Total a pagar en ES: SETENTA MIL Atendio: ELTEZER GAUTO Sucursal: 05 — SERVICIOS Y MANDATOS S.R. Turno: Si Impreso: 23/11/0025 - 12:16:39 O Gracias por su Conpra 154 Original: Cliente Juplicado:Contabi ¡idad ',	'',	'',	'',	'Juplicado:Contabi',	'23/11/0025',	'',	'',	'0',	'0',	'0',	'SETENTA MIL',	'0',	'2026-01-20 13:14:19'),
(20,	'916320120',	'photos/file_35.jpg',	'SERVICIOS Y RU SUPREMA 97 Cantidad total Artic Total = pagar en 65: 70.000 SETENTA MIL Sub. Totales Lig: IVA Grav107:0 107 a Gray 57:0 5% : ',	'',	'SERVICIOS Y RU SUPREMA',	'',	'',	'',	'',	'',	'0',	'0',	'0',	'70.000',	'0',	'2026-01-20 13:15:18'),
(21,	'916320120',	'photos/file_36.jpg',	'y MANDATOS S.R.i, - Es 80012369-7 -_ Dir.: CALLE INGAVI Y CAMPO VIA E FERNANDO DE LA MORA ZONA NORTE - Suc, 05: INGAVI DA E TIMBRADO: 18268270 AE Inicio: 01/09/2025 Fin: 30/09/2026 el FACTURA CONTADO Nro: 005-002-0006349 -:.. - “> Fecha: 23/11/2025 Hora: 11:28 — CI / RUE + 1555181-4 Cliente : LOPEZ GOMEZ, ANTIA ISABEL | Pais : PARAGUAY Cant Descripcion Pal. PT. Tasaz :.. —- e Fu. A “> | _ E <a a“. | E',	'80012369-7',	'MANDATOS S.R.i',	'1555181-4',	'LOPEZ GOMEZ, ANTIA ISABEL',	'23/11/2025',	'18268270',	'',	'0',	'0',	'0',	'0',	'1',	'2026-01-20 13:19:25'),
(22,	'916320120',	'photos/file_37.jpg',	'SERVICIOS Y MANDATOS S.R.L, R.U.L.2 B0012369-7 Ne Dir.: CALLE INGAVI Y CAMPO VIA ÓN FERNANDO DE LA MORA ZONA NORTE Le. Suc,05: INGAVI di TIMBRADO: 18268270 = Inicio: 01/09/2025 Fin: 30/09/2026 4 FACTURA CONTADO Nro: 005-002-0006347 -: Y Fecha: 23/11/2025 Hora: 11:28 Al CI / RUC + 1555181-4 Cliente : LOPEZ GOMEZ, ANTIA ISABEL Pais : PARAGUAY Cant Descripcion Pob. PLT. Tasaz Mee aa cUPREMA 97 ADITIVADA r TE 9,22 o',	'B0012369-7',	'SERVICIOS Y MANDATOS S.R.L',	'1555181-4',	'LOPEZ GOMEZ, ANTIA ISABEL',	'23/11/2025',	'18268270',	'',	'0',	'0',	'0',	'0',	'1',	'2026-01-20 13:20:35'),
(23,	'916320120',	'photos/file_38.jpg',	'a OSA 8.4 E... - estaurantes y Parrilladas ¡Aetividades vinculadas E :3l servicio de bebída i ericios de suministro de alimento y : “Para consumo ingediato mc.p x Central: José Berges e7 San José y , ; Local Pitiamtuta Fitiantuta ; ; E R.U.C: B0092500-9 v 20 . TELEFONO: 021-2376622 4 f- TIMERADO No.: 17928815 - HA , VALIDO PESDE: 01/08/2025 UF ; 1 VALIDO HASTA: 30/04/2026 : N 1 N NN FACTURA CONTADO No.: 021-004-00554:7 HE 1 1 PLAZO DE CRERITO: O 1145 FT E Mu o aaa aa o ML te | FECHA: 20/01/2026 HORA: 11:41:08 EEE H CAJA: MBNEDA: Gs PERES | hi ¡ CAJERO: PETIAN O: AE Í . FORMA DE Pag: TE mM Do E, Da E EE ER RS 5 ae COD, CaNT, zESP, PRECIO TOTAL N i » i - HI 4 E ES OT Ne e een BAENA 14 NE P HE 9 EMPAÑADA DE JAMON Y QUESO | EXTARIE E 3 A 10 7,00 7.000 3 ACI 4D y E 13 EMPANADA BE POLLO CON CATUPIRY No | E ua - EE E 1.8 7.000 7.00 BETO eN Ea e E 14 EMPANADA CHILENAS A 15 SE : . E 164 PANEITOS na METE Pe ; ? A 2.0 1.509 3,00 Un NACO UE NE. - IDA 84 Coca Cola SO0rC un ERES N $ di : M y CEL 1.9 1.000 11,000 ¡E A UD PE + mi Dto Combo 1 Pa H AC E $e e 1.0 (10.000) (10.000) “ANT NTON ES E... 4 a TOTAL A PAGAR: 25.000 ATACÓ E A io 1 TOTAL EXENTO: 0 Eu Eu 10: O AE TOTAL GRAVADA 5%: 0 MEA ETE | N: Po TOTAL GRAVADA 10%: 22,728 Mate a En e. ¡MF + OE : ú un YE MOS 000 1.0.0 10%: 2.27 MET: 245 | MESE ezo SOCIAL: CRISTIAN AMARILLA 41 HU EH MEU 2.0.0.0 15716669 DS E OST NN AE aa : H $ GRACIAS POR 51 COMPRA Y 10.4 5011 EE Dr A : ORIGINAL: 165 e ;',	'B0092500-9',	'estaurantes y Parrilladas',	'15716669',	'CRISTIAN AMARILLA',	'20/01/2026',	'17928815',	'',	'22,728',	'0',	'0',	'25.000',	'1',	'2026-01-20 14:53:14'),
(24,	'916320120',	'photos/file_39.jpg',	'SERVICIOS Sa SA. “ENERGIA $. Dir: ¿RrU:C.:80116014-5 * Al PETIANTUTA y ASUNCION sue FERNANDO DE LA MORA URSAL. COPETROL PITIANTUTA ET CONTADO Nros 0200 1-0057919 pEeha: 20/01/2026 Hora: 11:51 _ BS: LOPEZ GOMEZ, ANTIA ISABEL E PAT Tasa | ET r 2940 50.000 0 [TT EE + Cantidad total Articulos : 8,41750842 ==Totál apagar en 6S: — 50.000 OOO Tot.IVA:0 1 ——-1--— EPM TE EMIR e ae A E E aNonto —— e 2 TE DT sr a Compra xy ,',	'80116014-5',	'SERVICIOS Sa SA',	'2940',	'LOPEZ GOMEZ, ANTIA ISABEL E PAT',	'20/01/2026',	'',	'',	'0',	'0',	'50.000',	'50.000',	'1',	'2026-01-20 14:59:30'),
(25,	'916320120',	'photos/file_40.jpg',	'de Rayan Hommos . ¡Restaurantes y Parrilladas de Setiempre N 2004 esa. Emiliano R. Femandez Tel: 0982 933 000 mann RUC 6200711-6 Timbrado 17780888” F Imbrado: 17789686 Echa Inicio: 01/02/2025 Fecha Fi: 28/02/2026 Factura Nro. : — 001-002-0010427 Fecha: 24/01/2026 20:20:52 ID Venta: 206425 Cond. Venta: Contado Cajero/a: Maria - Cliente: Cristian Amarilla RUC. 15916669 Producto LV.A. Can. Precio Total came 10% 1 30.000 30.000 , 10% Mo 1 000 3000 % e. A . Descuento - ml 66000 —- - au ai Lo - LAA',	'6200711-6',	'Rayan Hommos . ¡Restaurantes y Parrilladas de Setiempre N 2004 esa.',	'15916669',	'Cristian Amarilla',	'24/01/2026',	'17780888',	'',	'30000',	'',	'',	'30000',	'1',	'2026-01-24 23:25:06'),
(26,	'916320120',	'photos/file_41.jpg',	'- EA rada E “Tallo Pláhituta y Fulgencio R- MO E. reno FA. Fernando de la Mora 1 elo: NRO OP: 319217 RL: E Fecha: 24-01-2026 Hora: 20:40 ES FACTURA NOE | E 001-005-0029023 BCO TIMBRADO: 17745853 LE F.DESDE: 10-01-2025 F.HASTA:31-01 A RAZON SOCIAL: CRISTIAN AMARTLLA R.U.C.: 1591868-8 - Descripcion 7 Cant — Precio Total',	'null',	'null',	'1591868-8',	'CRISTIAN AMARTLLA',	'24/01/2026',	'17745853',	'',	'null',	'null',	'null',	'null',	'null',	'2026-01-24 23:42:11'),
(27,	'916320120',	'photos/file_42.jpg',	'. TIMBRADO N* 1: 26 . SE la Terracita tattoos eme aaa + 6 f de José Manuel Fiorenda Sapriza RUC: 3407641 -7 ós PA neo RESTAURANTES Y PARRILLADAS FA > - Des de Diciembre y Yegros _ No => a ere — a 001-001 N 24380 CODEN EA A En Amaia Y! E ES — soc AH s0.0m | ATL ALA E. Y Y] , Es Y 157 > AN Eo 767 - TOMA ALE - . Da E a —— -- - — E - T E',	'3407641-7',	'Terracita tattoos',	'',	'José Manuel Fiorenda Sapriza',	'',	'1',	'',	'0',	'0',	'0',	'0',	'0',	'2026-01-30 16:20:09'),
(28,	'916320120',	'photos/file_43.jpg',	'E SAN SILYERIO .x:- DS sn oños de dervicioa”: — * pr ae E Rue: sooseses _—_— E. e 22122028 - Vido Heat: 1122026 MCOrEN 001-003. el EEES > TURNO: 1 E e NTIA: JADEL LOPEZ GOMEZ 4 TEMDED. PLAYA: +. REG: 187146 y AUDIT. 05-02-2008 14:57:17 4) PRUBUCTO. Punit CANT TOTAL IVA XENON — EA Told: 08.000 i E (-)Mescuenta: 0 uE - Total: 50.000 Í —-.. UB TOTALES 31 TOT. EXENTAS: o 50.000 1 TOTGRAVADAS 5: delo. O ¿| TOTGRAVADAS 19.4 A 05. a',	'',	'',	'',	'JADEL LOPEZ GOMEZ',	'05/02/2008',	'',	'',	'0',	'0',	'50.000',	'50.000',	'0',	'2026-02-05 17:58:39'),
(29,	'916320120',	'photos/file_44.jpg',	'EC 70 TAE a ACIDO . 6g.17,000 ; Otal apuesto — $ 30,000 TUA: $,000 o E NS : dE GOLZ papuomA Y TES NL eoNRANIES q peut e validar: de esta conprobenta - - ME COLA número de COC teprpeo abajo en: -.- > MEDS /ahuatio.snt.00.Py/conÚTEa/ - [ CD ve e |',	'',	'',	'',	'',	'',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-02-07 15:49:45'),
(30,	'916320120',	'photos/file_45.jpg',	'| ACE TN AN A LA ORO DENOTA. po Fecha INCIONNTDDEIA: 27/10/2025 AI E NE ET 77 a 2D once 9710 20d | IR UA e REA A - ASS EXPERÍBICA -FOLESICN SERVICIO. > - FECMACE EMISIÓN: o o o=>5 MAN -— ——— | comen dlpreccióNEs.. — MECA EE A [ems A Clase de Morcadógeslo Servicios Sh unitario EAS VA So Ta EL e e. ea Eo a ae 4 Eo A] fra: 1 | E o OEA A. SUE CE [BUBIÓN 4 ME > dl ATUADI IMPREGIONES 1e:Duido Ectugbo “Tal 1200 -ALU 0 0Steg1 -Zduen NAMIE ADS DNA LONE Tal: Q0001 107 005=(0902) 205 00 40 TO50%2 ODOTTE! -ONESOTMNNEEE AN Ki',	'',	'',	'',	'',	'27/10/2025',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-02-07 16:38:46'),
(31,	'916320120',	'photos/file_46.jpg',	'Dan ag Mco aaa e va e — NE - — E o UU — - AC TS - =P DS - eo o ELA ia 3 ir Ce e A . Eh |: 1 75 2: 5 JM RI A Ne',	'',	'',	'',	'',	'',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-02-17 17:24:35'),
(32,	'916320120',	'photos/file_54.jpg',	'',	'',	'',	'',	'',	'',	'',	'',	'0',	'0',	'0',	'0',	'0',	'2026-02-26 11:56:04'),
(33,	'916320120',	'photos/file_55.jpg',	'',	'1116425-5',	'Nimia Graciela Espínola Patiño',	'555.181-4',	'Anita Lopez',	'07/11/2023',	'18288756',	'',	'299500',	'360000',	'0',	'659500',	'1',	'2026-02-26 11:58:48'),
(34,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772107861.jpg',	NULL,	'1116425-5',	'Nimia Graciela Espínola Patiño',	'1555181-4',	'Antia López',	'07/11/2025',	'18288756',	NULL,	'659500',	'0',	'0',	'659500',	'Contado',	'2026-02-26 12:14:57'),
(35,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772108235.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'26/01/2026',	'1821167',	NULL,	'0',	'0',	'200000',	'200000',	'Contado',	'2026-02-26 12:19:59'),
(36,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772109335.jpg',	NULL,	'4641391-0',	'Oscar Daniel Prieto Benitez',	'1841145',	'JUAN FRETES',	'02/01/2026',	'',	NULL,	'0',	'0',	'113750',	'113750',	'Contado',	'2026-02-26 12:40:46'),
(37,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772116430.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'1841445',	'Juan Carlos Fletes',	'17/01/2026',	'18389498',	NULL,	'177000',	'0',	'0',	'177000',	'1',	'2026-02-26 14:39:00'),
(38,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772116773.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'1941445',	'Juan Carlos Sletes',	'17/01/2026',	'18389498',	NULL,	'0',	'177000',	'0',	'177000',	'1',	'2026-02-26 14:40:29'),
(39,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772118706.jpg',	NULL,	'80032954-6',	'JUNTA DE SANEAMIENTO DE CAPIATA - ENTIDAD SIN FINES DE LUCRO',	'',	'FRETES JUAN CARLOS',	'20/12/2025',	'18002231',	NULL,	'0',	'0',	'0',	'62000',	'2',	'2026-02-26 15:13:03'),
(40,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772119106.jpg',	'',	'80001757-9',	'NOVEX S.A.',	'1841145-2',	'JUAN CARLOS FRETES',	'23/01/2026',	'17927210',	'001-001-5884786',	'69475',	'63603',	'0',	'133050',	'1',	'2026-02-26 15:21:36'),
(41,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772146672.jpg',	NULL,	'6282879-7',	'Heladeria de Tamara Adriana Molas Araujo',	'4555 181-4',	'Antia Isabel Lopez Gomez',	'15/08/2026',	'18480348',	NULL,	'60000',	'0',	'0',	'60000',	'1',	'2026-02-26 22:59:43'),
(42,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772212987.jpg',	NULL,	'6282879-7',	'Heladeria de Tamara Adriana Molas Araujo',	'4555 181-4',	'Antia Isabel Lopez Gomez',	'15/02/2026',	'18480348',	NULL,	'60000',	'0',	'0',	'60000',	'1',	'2026-02-27 17:26:57'),
(43,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772213267.jpg',	NULL,	'505062-6',	'Las Delicias',	'1555181-4',	'Antia Lopez',	'18/09/2025',	'18113556',	NULL,	'0',	'36000',	'0',	'36000',	'2',	'2026-02-27 17:29:43'),
(44,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772213509.jpg',	NULL,	'505062-6',	'Las Delicias',	'1591666-9',	'CRISTIAN AMARILLA',	'03/11/2025',	'18113556',	NULL,	'35000',	'0',	'0',	'35000',	'1',	'2026-02-27 17:32:18'),
(45,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772281817.jpg',	NULL,	'80138789-2',	'Franquicia de MARANATHA E.A.S',	'1555181-4',	'ANTIA ISABEL LOPEZ GOMEZ',	'27/02/2026',	'18671939',	NULL,	'60000',	'0',	'0',	'60000',	'2',	'2026-02-28 12:30:30'),
(46,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772543796.jpg',	NULL,	'80001757-9',	'NOVEX S.A.',	'891415-2',	'RETES OCAMPO, JUAN CARLOS',	'23/01/2026',	'17927210',	NULL,	'6315',	'3028',	'0',	'133050',	'1',	'2026-03-03 13:19:04'),
(47,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772547307.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'1841145-2',	'Juan Carlos Fletes',	'17/10/2026',	'18389498',	NULL,	'177000',	'0',	'0',	'177000',	'1',	'2026-03-03 16:21:52'),
(48,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772555517.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'1841145-2',	'Juan Carlos Fretes Ocampos',	'21/10/2025',	'18389498',	NULL,	'0',	'0',	'200000',	'200000',	'1',	'2026-03-03 16:32:52'),
(49,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772555969.jpg',	NULL,	'80001757-9',	'NOVEX S.A.',	'1841145-2',	'FRETES OCAMPO, JUAN CARLOS',	'20/02/2026',	'17927210',	NULL,	'82759',	'85730',	'0',	'168450',	'1',	'2026-03-03 16:42:35'),
(50,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772556203.jpg',	NULL,	'80001757-9',	'NOVEX S.A.',	'1841145-2',	'OCAMPOS, JUAN CARLOS',	'07/02/2026',	'17927210',	NULL,	'139635',	'109315',	'109255',	'248950',	'1',	'2026-03-03 16:47:38'),
(51,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772556510.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'23/02/2026',	'18211167',	NULL,	'0',	'0',	'100000',	'100000',	'1',	'2026-03-03 16:49:40'),
(52,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772557207.jpg',	NULL,	'80001757-9',	'NOVEX S.A.',	'1841145-2',	'RETES OCAMPO, JUAN CARLOS',	'14/02/2026',	'17927210',	NULL,	'10266',	'4387',	'92143',	'205050',	'1',	'2026-03-03 17:03:11'),
(53,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772557392.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA CRISTHIANI GUSTAVO GONZALEZ TORRES',	'1841145-2',	'JUAN CARLOS FRITES OCAMPOS',	'16/02/2026',	'18211167',	NULL,	'0',	'0',	'100000',	'180000',	'1',	'2026-03-03 17:07:51'),
(54,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772557715.jpg',	NULL,	'3217466-7',	'CRISTHIAN GUSTAVO GONZALEZ TORRES',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'30/12/2025',	'18211167',	NULL,	'0',	'0',	'150000',	'150000',	'1',	'2026-03-03 17:14:48'),
(55,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558126.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA CRISTHIAN GUSTAVO GONZALEZ TORRES',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'07/02/2026',	'18211167',	NULL,	'0',	'0',	'170000',	'170000',	'1',	'2026-03-03 17:16:19'),
(56,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558202.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'15/12/2025',	'18211167',	NULL,	'0',	'0',	'150000',	'150000',	'1',	'2026-03-03 17:17:55'),
(57,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558400.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA CRISTHIAN GUSTAVO GONZALEZ TORRES',	'1841145-2',	'JUAN CARLOS FRETES OCAMPOS',	'26/01/2026',	'18211167',	NULL,	'0',	'0',	'200000',	'200000',	'1',	'2026-03-03 17:23:16'),
(58,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558595.jpg',	NULL,	'1116425-5',	'Nimia Graciela Espínola Patiño',	'1555181-4',	'Anita Lopez',	'07/11/2025',	'18288756',	NULL,	'299500',	'360000',	'0',	'659500',	'1',	'2026-03-03 17:26:10'),
(59,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558650.jpg',	NULL,	'5439262-4',	'MULTISILVER de Jean Guy Gorac',	'1841145-2',	'Juan Carlos Fretes Ocampos',	'14/02/2026',	'18494484',	NULL,	'170000',	'0',	'0',	'170000',	'1',	'2026-03-03 17:26:30'),
(60,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558813.jpg',	NULL,	'1116425-5',	'Nimia Graciela Espínola Patiño',	'1555181-4',	'Anita Lopez',	'04/09/2026',	'18288756',	NULL,	'260000',	'270000',	'0',	'530000',	'1',	'2026-03-03 17:27:18'),
(61,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772558926.jpg',	NULL,	'80032954-6',	'JUNTA DE SANEAMIENTO DE CAPIATA',	'1841145-2',	'FRETES JUAN CARLOS',	'29/11/2025',	'18002231',	NULL,	'63962',	'0',	'0',	'62000',	'2',	'2026-03-03 17:31:16'),
(62,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772559955.jpg',	NULL,	'5283271-6',	'AD Fashion Boutique',	'1841145-2',	'Eligio Riveros',	'23/01/2026',	'18535236',	NULL,	'120000',	'0',	'0',	'120000',	'1',	'2026-03-03 17:48:00'),
(63,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772560385.jpg',	NULL,	'1045405-5',	'ESTACION PETROCHACO VALENTIN ARRUA P E T',	'1841145-2',	'RIVEROS GONZALEZ, GILDA AZURINA',	'23/09/2025',	'17917345',	NULL,	'0',	'0',	'100000',	'100000',	'1',	'2026-03-03 17:59:23'),
(64,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772561428.jpg',	NULL,	'5283271-6',	'AD Fashion Boutique',	'2074335-1',	'Efigenia Niveros',	'23/01/2026',	'18535236',	NULL,	'120000',	'0',	'0',	'120000',	'1',	'2026-03-03 18:11:08'),
(65,	'916320120',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772561608.jpg',	NULL,	'1045405-5',	'ESTACION PETROCHACO VALENTIN ARRUA PE',	'2074335-1',	'RIVEROS GONZALEZ, GILDA AZURINA',	'23/09/2025',	'17917345',	NULL,	'0',	'0',	'100000',	'100000',	'1',	'2026-03-03 18:14:25'),
(66,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772561579.jpg',	NULL,	'1782074-0',	'FREJY\'S RESTAURANT',	'2074335-1',	'GONZALEZ, GILDA AZURINA',	'06/01/2026',	'18265907',	NULL,	'74000',	'0',	'0',	'74000',	'1',	'2026-03-03 18:15:38'),
(67,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772562739.jpg',	NULL,	'80001757-9',	'NOVEX S.A.',	'2074335-1',	'Indunueros',	'16/08/2025',	'17927210',	NULL,	'30000',	'0',	'0',	'30000',	'1',	'2026-03-03 18:38:57'),
(68,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772563543.jpg',	NULL,	'80090655-1',	'AGA GROUP S.A.',	'2074335-1',	'RIVEROS GONZALEZ, GILDA ZURINA',	'14/08/2025',	'17392150',	NULL,	'0',	'0',	'100000',	'100000',	'1',	'2026-03-03 18:46:39'),
(69,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772631252.jpg',	NULL,	'80146294-0',	'EL QUESERO EAS',	'2074335-1',	'RIVEROS GONZALEZ, GILDA AZURINA',	'07/02/2026',	'18183962',	NULL,	'5415',	'18360',	'0',	'58775',	'1',	'2026-03-04 13:35:19'),
(70,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772631377.jpg',	NULL,	'80131527-1',	'SANTA LUCIA E.A.S.',	'2074335-1',	'RIVEROS GONZALEZ, GILDA AZURINA',	'17/02/2026',	'18409699',	NULL,	'0',	'0',	'100000',	'100000',	'1',	'2026-03-04 13:37:06'),
(71,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772631485.jpg',	NULL,	'3217466-7',	'SHELL FLORIDA',	'2074335-1',	'RIVEROS GONZALEZ, GILDA ALDINA',	'22/09/2025',	'18211167',	NULL,	'0',	'0',	'150000',	'150000',	'1',	'2026-03-04 13:40:32'),
(72,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772631888.jpg',	NULL,	'80027960-3',	'PICI SRL',	'2074335-1',	'GILDA RIVEROS DE FRETES',	'13/02/2026',	'18561646',	NULL,	'4845',	'0',	'0',	'53300',	'1',	'2026-03-04 13:45:59'),
(73,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772632263.jpg',	NULL,	'80027960-3',	'PICI SRL',	'2074335-1',	'GILDA RIVEROS DE FRETES',	'01/01/2026',	'18425239',	NULL,	'176950',	'0',	'17800',	'194650',	'1',	'2026-03-04 13:51:55'),
(74,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772632363.jpg',	NULL,	'80027960-3',	'PICI SRL',	'2074335-1',	'GLIDA RIVEROS DE FRETES',	'26/01/2026',	'18561646',	NULL,	'42865',	'0',	'0',	'47150',	'1',	'2026-03-04 13:54:12'),
(75,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772632528.jpg',	NULL,	'4495984-2',	'de Gabriel Giménez Villalba',	'2074335-1',	'Gilda Riveros',	'17/01/2026',	'18536242',	NULL,	'12545',	'0',	'138000',	'138000',	'1',	'2026-03-04 14:52:15'),
(76,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772635993.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'2074335-1',	'Gilda Rivera',	'06/09/2025',	'18192467',	NULL,	'0',	'0',	'0',	'150000',	'1',	'2026-03-04 14:55:34'),
(77,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772636230.jpg',	NULL,	'80078200-3',	'Apart Hotel Paris',	'2074335-1',	'Gilda Riveros',	'20/01/2026',	'18511980',	NULL,	'700000',	'0',	'0',	'700000',	'1',	'2026-03-04 14:58:05'),
(78,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772636427.jpg',	NULL,	'1680579-8',	'\"RM\" Alineación y Balanceo',	'2074335-1',	'Silda Riveros',	'27/02/2026',	'17799644',	NULL,	'1300000',	'0',	'0',	'1300000',	'1',	'2026-03-04 15:02:43'),
(79,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772636652.jpg',	NULL,	'6168902-5',	'El Closet de Barbie',	'2074335-1',	'Gilda Riveros',	'12/12/2025',	'18420741',	NULL,	'80000',	'0',	'0',	'80000',	'1',	'2026-03-04 15:04:39'),
(80,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772636766.jpg',	NULL,	'4233384-9',	'CARNICERIA NONI',	'2074335-1',	'GILDA RIVEROS DE FRETES',	'13/07/2025',	'18157968',	NULL,	'135400',	'0',	'0',	'135400',	'1',	'2026-03-04 15:08:13'),
(81,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772636936.jpg',	NULL,	'1063011-2',	'TODOBLANCO UNIFORMES',	'2074335-1',	'RIVEROS DE FRETES GILDA AZURINA',	'19/07/2025',	'17859557',	NULL,	'190000',	'0',	'0',	'190000',	'1',	'2026-03-04 15:09:54'),
(82,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772637056.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'2074335-1',	'Gilda Riveros',	'26/10/2025',	'18389498',	NULL,	'0',	'0',	'200000',	'200000',	'1',	'2026-03-04 15:14:41'),
(83,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772637344.jpg',	NULL,	'877266-5',	'Autopista Repuestos',	'2074335-1',	'Gilda Riveros',	'16/08/2025',	'17526197',	NULL,	'20000',	'0',	'0',	'20000',	'1',	'2026-03-04 16:39:31'),
(84,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772642405.jpg',	NULL,	'5782643-9',	'Nelson David Paredes Medina',	'2074335-1',	'Lida Bimex',	'23/08/2025',	'18192467',	NULL,	'150000',	'0',	'0',	'150000',	'1',	'2026-03-04 16:41:44'),
(85,	'1179904700',	'/home/u492843308/domains/asistencialegal.com.py/public_html/oficialtk/facturas/factura_1772642736.jpg',	NULL,	'4048997-3',	'Plasti Norte',	'2074335-1',	'GONZALEZ GILDA AZURMENDI',	'20/02/2026',	'18649441',	NULL,	'0',	'2227',	'0',	'24500',	'1',	'2026-03-04 16:46:43');

DROP TABLE IF EXISTS `factura_cond_venta`;
CREATE TABLE `factura_cond_venta` (
  `id_factura_cond_venta` int(10) NOT NULL AUTO_INCREMENT,
  `name_factura_cond_venta` varchar(99) DEFAULT NULL,
  `detail_factura_cond_venta` varchar(99) DEFAULT NULL,
  PRIMARY KEY (`id_factura_cond_venta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `factura_cond_venta` (`id_factura_cond_venta`, `name_factura_cond_venta`, `detail_factura_cond_venta`) VALUES
(1,	'CONTADO',	''),
(2,	'CRÉDITO',	'');

DROP TABLE IF EXISTS `factura_items`;
CREATE TABLE `factura_items` (
  `id_factura_items` int(10) NOT NULL AUTO_INCREMENT,
  `codigo_item` varchar(255) DEFAULT NULL,
  `nombre_item` varchar(255) NOT NULL,
  `barcode` varchar(255) NOT NULL,
  `file_foto` varchar(255) NOT NULL,
  `version` int(10) NOT NULL,
  `clientes_id` int(10) NOT NULL,
  `users_id` int(10) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_factura_items`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `factura_items` (`id_factura_items`, `codigo_item`, `nombre_item`, `barcode`, `file_foto`, `version`, `clientes_id`, `users_id`, `timestamp`) VALUES
(1,	'1',	'acelga',	'',	'C:fakepathw700_acelgas.jpeg',	0,	1006,	5,	'2023-01-21 18:16:55'),
(2,	'2',	'berenjena',	'',	'C:fakepatherenjena.jpeg',	0,	1006,	5,	'2023-01-22 15:28:09'),
(3,	'33',	'TOMATE',	'',	'C:fakepath	omate perita.jpeg',	0,	1006,	5,	'2023-01-23 19:15:06'),
(4,	'78035501003002',	'PERA DE AGUA',	'',	'C:fakepathPera_3.jpeg',	0,	1006,	5,	'2023-01-25 18:05:56'),
(5,	'44',	'LIMON TAHITI',	'',	'C:fakepathlimon-tahiti.jpeg',	0,	1006,	5,	'2023-01-28 18:18:39'),
(6,	'2023',	'mousepad',	'',	'C:fakepath15poli.jpeg',	0,	1001,	5,	'2023-06-06 22:07:05');

DROP TABLE IF EXISTS `factura_orden`;
CREATE TABLE `factura_orden` (
  `id_factura_item` int(10) NOT NULL AUTO_INCREMENT,
  `cod_tipo_registros_id` int(10) DEFAULT 1,
  `timbrado` varchar(255) NOT NULL,
  `factura_nro` varchar(255) NOT NULL,
  `clientes_id` int(10) NOT NULL,
  `fecha_emision` date NOT NULL,
  `nota_remision` int(10) NOT NULL,
  `factura_cond_venta_id` int(10) DEFAULT NULL,
  `identificador` varchar(250) NOT NULL,
  `razon_social` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `total_final` int(10) NOT NULL,
  `liquidacioniva5` int(10) NOT NULL,
  `liquidacioniva10` int(10) NOT NULL,
  `totaliva` int(10) NOT NULL,
  `monto_pagado` int(10) NOT NULL,
  `monto_vuelto` int(10) NOT NULL,
  `users_id` int(11) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY `id_factura_item` (`id_factura_item`),
  KEY `factura_cond_venta_id` (`factura_cond_venta_id`),
  KEY `cod_tipo_registros_id` (`cod_tipo_registros_id`),
  CONSTRAINT `factura_orden_ibfk_1` FOREIGN KEY (`factura_cond_venta_id`) REFERENCES `factura_cond_venta` (`id_factura_cond_venta`),
  CONSTRAINT `factura_orden_ibfk_2` FOREIGN KEY (`cod_tipo_registros_id`) REFERENCES `cod_tipo_registros` (`id_cod_tipo_registros`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

INSERT INTO `factura_orden` (`id_factura_item`, `cod_tipo_registros_id`, `timbrado`, `factura_nro`, `clientes_id`, `fecha_emision`, `nota_remision`, `factura_cond_venta_id`, `identificador`, `razon_social`, `total_final`, `liquidacioniva5`, `liquidacioniva10`, `totaliva`, `monto_pagado`, `monto_vuelto`, `users_id`, `timestamp`) VALUES
(54,	2,	'15,492,333',	'001-001-0012122',	1006,	'2023-01-30',	0,	1,	'80016096-7',	'RETAIL S.A.',	300000,	0,	27272,	27272,	300000,	0,	5,	'2023-01-30 18:40:41'),
(55,	1,	'15891331',	'001-001-176004',	1006,	'2023-01-30',	0,	1,	'1555181-4',	'ANTIA ISABEL LOPEZ GOMEZ',	6000,	0,	545,	545,	10000,	-4000,	5,	'2023-01-30 18:42:00'),
(56,	1,	'16025604',	'001-001-20001',	1001,	'2023-06-06',	0,	1,	'80111738-0',	'UNIÓN NEGOCIOS Y COBRANZAS SOCIEDAD ANÓNIMA',	35000,	0,	3181,	3181,	50000,	-15000,	5,	'2023-06-07 01:01:19'),
(57,	1,	'16025604',	'001-001-20002',	1001,	'2023-06-06',	0,	1,	'9999-9',	'SI NOMBRE',	35000,	0,	3181,	3181,	100000,	-65000,	5,	'2023-06-07 01:02:11');

DROP TABLE IF EXISTS `factura_orden_producto`;
CREATE TABLE `factura_orden_producto` (
  `id_factura_orden_producto` int(11) NOT NULL AUTO_INCREMENT,
  `clientes_id` int(10) NOT NULL,
  `cod_tipo_registros_id` int(10) DEFAULT NULL,
  `factura_orden_id` int(11) NOT NULL,
  `orden` int(11) NOT NULL,
  `codigo_item` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `exenta` decimal(10,2) NOT NULL,
  `gravado5` decimal(10,2) NOT NULL,
  `gravado10` decimal(10,2) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `users_id` int(10) NOT NULL,
  PRIMARY KEY (`id_factura_orden_producto`),
  KEY `cod_tipo_registros_id` (`cod_tipo_registros_id`),
  CONSTRAINT `factura_orden_producto_ibfk_1` FOREIGN KEY (`cod_tipo_registros_id`) REFERENCES `cod_tipo_registros` (`id_cod_tipo_registros`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

INSERT INTO `factura_orden_producto` (`id_factura_orden_producto`, `clientes_id`, `cod_tipo_registros_id`, `factura_orden_id`, `orden`, `codigo_item`, `cantidad`, `precio`, `exenta`, `gravado5`, `gravado10`, `timestamp`, `users_id`) VALUES
(184,	1006,	2,	54,	1,	'33',	100.00,	3000.00,	0.00,	0.00,	300000.00,	'2023-01-30 18:40:41',	5),
(185,	1006,	1,	55,	1,	'33',	1.00,	6000.00,	0.00,	0.00,	6000.00,	'2023-01-30 18:42:00',	5),
(186,	1001,	1,	56,	1,	'2023',	1.00,	35000.00,	0.00,	0.00,	35000.00,	'2023-06-07 01:01:19',	5),
(187,	1001,	1,	57,	1,	'2023',	1.00,	35000.00,	0.00,	0.00,	35000.00,	'2023-06-07 01:02:11',	5);

DROP TABLE IF EXISTS `factura_stock`;
CREATE TABLE `factura_stock` (
  `id_factura_stock` int(10) NOT NULL AUTO_INCREMENT,
  `codigo_item` varchar(255) DEFAULT NULL,
  `cantidad_disponible` decimal(10,2) NOT NULL,
  `precio_costo_cpp` varchar(255) NOT NULL,
  `precio_venta_unitario` int(10) NOT NULL,
  `descuento` int(10) NOT NULL,
  `valor_venta_exenta` int(10) NOT NULL,
  `valor_venta_5porc` int(10) NOT NULL,
  `valor_venta_10porc` int(10) NOT NULL,
  `clientes_id` int(10) DEFAULT NULL,
  `users_id` int(10) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_factura_stock`),
  KEY `factura_items_id` (`codigo_item`),
  KEY `clientes_id` (`clientes_id`),
  KEY `users_id` (`users_id`),
  CONSTRAINT `factura_stock_ibfk_2` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `factura_stock_ibfk_3` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `factura_stock` (`id_factura_stock`, `codigo_item`, `cantidad_disponible`, `precio_costo_cpp`, `precio_venta_unitario`, `descuento`, `valor_venta_exenta`, `valor_venta_5porc`, `valor_venta_10porc`, `clientes_id`, `users_id`, `timestamp`) VALUES
(16,	'33',	99.00,	'3000.00',	6000,	0,	0,	0,	6000,	1006,	5,	'2023-01-30 18:40:41'),
(17,	'2',	10.00,	'3000',	15000,	0,	0,	0,	15000,	1001,	5,	'2023-06-06 13:48:42'),
(18,	'2023',	0.00,	'15000',	35000,	0,	0,	0,	35000,	1001,	5,	'2023-06-07 01:00:38');

DROP TABLE IF EXISTS `factura_timbrado`;
CREATE TABLE `factura_timbrado` (
  `id_factura_timbrado` int(10) NOT NULL AUTO_INCREMENT,
  `clientes_id` int(10) DEFAULT NULL,
  `timbrado` int(10) NOT NULL,
  `sucursal` varchar(3) NOT NULL,
  `caja` varchar(3) NOT NULL,
  `vigencia_desde` date NOT NULL,
  `vigencia_hasta` date NOT NULL,
  `nro_desde` int(10) NOT NULL,
  `nro_hasta` int(10) NOT NULL,
  `nro_actual` int(10) NOT NULL,
  `users_id` int(10) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_factura_timbrado`),
  KEY `clientes_id` (`clientes_id`),
  KEY `users_id` (`users_id`),
  CONSTRAINT `factura_timbrado_ibfk_1` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`),
  CONSTRAINT `factura_timbrado_ibfk_2` FOREIGN KEY (`users_id`) REFERENCES `users` (`id_users`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `factura_timbrado` (`id_factura_timbrado`, `clientes_id`, `timbrado`, `sucursal`, `caja`, `vigencia_desde`, `vigencia_hasta`, `nro_desde`, `nro_hasta`, `nro_actual`, `users_id`, `timestamp`) VALUES
(1,	1006,	15891331,	'001',	'001',	'2023-01-21',	'2024-01-21',	176001,	186000,	176004,	5,	'2023-01-21 20:55:25'),
(2,	1006,	16025604,	'001',	'001',	'2023-06-02',	'2024-06-02',	20000,	21000,	20002,	1,	'2023-06-02 15:51:12'),
(3,	1001,	16025604,	'001',	'001',	'2023-06-01',	'2024-06-01',	20000,	21000,	20002,	5,	'2023-06-05 16:31:41'),
(4,	1,	16025604,	'001',	'001',	'2024-01-20',	'2024-01-31',	20000,	21000,	20000,	1,	'2024-01-20 22:00:58'),
(5,	1001,	16025604,	'001',	'001',	'2024-03-15',	'2024-03-15',	20000,	21000,	20000,	1,	'2024-03-15 16:29:50'),
(6,	1,	15492333,	'001',	'001',	'2024-03-15',	'2025-03-15',	20000,	21000,	20000,	1,	'2024-03-15 16:30:30');

DROP TABLE IF EXISTS `factura_usuarios`;
CREATE TABLE `factura_usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `mobile` bigint(20) NOT NULL,
  `address` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

INSERT INTO `factura_usuarios` (`id`, `email`, `password`, `first_name`, `last_name`, `mobile`, `address`) VALUES
(1,	'cristianamarillacloss@gmail.com',	'mbarete$$$',	'Cristian ',	'Amarilla',	985256700,	'casa');

DROP TABLE IF EXISTS `forma_pago`;
CREATE TABLE `forma_pago` (
  `id_forma_pago` int(10) NOT NULL AUTO_INCREMENT,
  `name_forma_pago` varchar(99) NOT NULL,
  `detail_forma_pago` varchar(99) NOT NULL,
  PRIMARY KEY (`id_forma_pago`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `forma_pago` (`id_forma_pago`, `name_forma_pago`, `detail_forma_pago`) VALUES
(1,	'efectivo',	''),
(2,	'giro_tigo',	''),
(3,	'Transferencia Bancaria',	'');

DROP TABLE IF EXISTS `log`;
CREATE TABLE `log` (
  `id_log` int(10) NOT NULL AUTO_INCREMENT,
  `nombre_tabla` varchar(255) NOT NULL,
  `llave` int(11) NOT NULL,
  `old_value` varchar(255) NOT NULL,
  `new_value` varchar(255) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `users_id` int(10) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_log`),
  KEY `users_id` (`users_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;


DROP TABLE IF EXISTS `ruc`;
CREATE TABLE `ruc` (
  `id_ruc` int(10) NOT NULL AUTO_INCREMENT,
  `ruc` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `dv` varchar(255) NOT NULL,
  `anterior` varchar(255) NOT NULL,
  `estado` varchar(255) NOT NULL,
  PRIMARY KEY (`id_ruc`),
  KEY `ruc` (`ruc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;


DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id_users` int(10) NOT NULL AUTO_INCREMENT,
  `nombre_users` varchar(200) NOT NULL COMMENT 'placeholder:nombre',
  `matricula` int(10) NOT NULL,
  `domicilio` varchar(200) NOT NULL,
  `username` varchar(200) NOT NULL,
  `password` varchar(200) NOT NULL,
  `email` varchar(200) NOT NULL,
  `clientes_id` int(10) NOT NULL,
  `vencimiento_licencia` date NOT NULL,
  `validate` int(2) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_users`),
  KEY `cliente_id` (`clientes_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`clientes_id`) REFERENCES `clientes` (`id_clientes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

INSERT INTO `users` (`id_users`, `nombre_users`, `matricula`, `domicilio`, `username`, `password`, `email`, `clientes_id`, `vencimiento_licencia`, `validate`, `timestamp`) VALUES
(1,	'admin',	0,	'',	'cristian',	'mbarete2',	'cristianamarillacloss@gmail.com',	1,	'0000-00-00',	1,	'2026-03-03 18:04:45'),
(2,	'Hugo Silva',	0,	'',	'hugosilva',	'hugo91',	'1',	1,	'0000-00-00',	0,	'2023-01-14 21:28:55'),
(4,	'',	0,	'',	'Cris Hotmail',	'74a8f8adfee43df76cec67f736f44a5c6ab2b9ae',	'cristianamarillacloss@hotmail.com',	1005,	'0000-00-00',	0,	'2023-01-14 21:55:18'),
(5,	'',	0,	'',	'cristianamarillacloss@yahoo.com',	'74a8f8adfee43df76cec67f736f44a5c6ab2b9ae',	'cristianamarillacloss@yahoo.com',	1001,	'0000-00-00',	1,	'2023-02-11 14:34:24'),
(6,	'',	0,	'',	'cristianamarillacloss@aol.com',	'74a8f8adfee43df76cec67f736f44a5c6ab2b9ae',	'cristianamarillacloss@aol.com',	1007,	'0000-00-00',	0,	'2023-01-14 21:57:09'),
(7,	'',	0,	'',	'Gabriela Pereira',	'f44e76151263424e5b0c9b61c88134f2215062c9',	'g.pereiragonz@gmail.com',	1,	'0000-00-00',	0,	'2023-02-07 17:00:05'),
(8,	'',	0,	'',	'Gerardo González',	'1aefef4ade77b90c96422ec5d9b514a4db0be9fa',	'gerjoseant@gmail.com',	1,	'0000-00-00',	1,	'2023-09-18 13:33:15'),
(10,	'Zunilda',	0,	'',	'Zunilda',	'jdehsqhdwacnwfowm',	'rzuni1729@gmail.com',	1,	'0000-00-00',	0,	'2026-09-01 19:02:51');

-- 2026-09-11 20:00:50 UTC