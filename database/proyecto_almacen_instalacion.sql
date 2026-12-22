-- Utorepuestos. Importar en una base vacía seleccionada; no usar --force.
SET @UTO_INSTALL_OK = DATABASE() IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE())
  AND NOT EXISTS (SELECT 1 FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE())
  AND NOT EXISTS (SELECT 1 FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE());
DELIMITER //
BEGIN NOT ATOMIC
  IF COALESCE(@UTO_INSTALL_OK,0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seleccione una base nueva y vacia antes de importar Utorepuestos';
  END IF;
END//
DELIMITER ;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `carrito` (
  `Id_carrito` int(11) NOT NULL AUTO_INCREMENT,
  `Id_cliente` int(11) NOT NULL,
  `Fecha_creacion` date NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_carrito`),
  KEY `carrito_ibfk_1` (`Id_cliente`),
  CONSTRAINT `carrito_ibfk_1` FOREIGN KEY (`Id_cliente`) REFERENCES `cliente` (`Id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cliente` (
  `Id_usuario` int(11) NOT NULL,
  PRIMARY KEY (`Id_usuario`),
  CONSTRAINT `cliente_ibfk_1` FOREIGN KEY (`Id_usuario`) REFERENCES `usuario` (`Id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `compra` (
  `Id_compra` int(11) NOT NULL AUTO_INCREMENT,
  `Id_proveedor` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Fecha` date NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_compra`),
  KEY `compra_ibfk_1` (`Id_proveedor`),
  KEY `compra_ibfk_2` (`Id_empleado`),
  CONSTRAINT `compra_ibfk_1` FOREIGN KEY (`Id_proveedor`) REFERENCES `proveedor` (`Id_proveedor`),
  CONSTRAINT `compra_ibfk_2` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`),
  CONSTRAINT `chk_estado_compra` CHECK (cast(`Estado` as char charset binary) in ('PENDIENTE','CONFIRMADA','PARCIAL','RECIBIDA','CANCELADA'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_compra_bi
BEFORE INSERT ON compra
FOR EACH ROW
BEGIN
    DECLARE v_proveedor VARCHAR(20) DEFAULT NULL;

    IF BINARY NEW.Estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La compra debe iniciar en estado PENDIENTE';
    END IF;

    SELECT Estado
    INTO v_proveedor
    FROM proveedor
    WHERE Id_proveedor = NEW.Id_proveedor
    FOR UPDATE;

    IF v_proveedor IS NULL
       OR BINARY v_proveedor <> 'Activo' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El proveedor debe estar activo';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_compra_bu

BEFORE UPDATE ON compra

FOR EACH ROW

BEGIN

    DECLARE v_proveedor VARCHAR(20) DEFAULT NULL;

    DECLARE v_detalles BIGINT DEFAULT 0;

    DECLARE v_invalidos BIGINT DEFAULT 0;

    DECLARE v_recepciones BIGINT DEFAULT 0;

    DECLARE v_con_aceptados BIGINT DEFAULT 0;

    DECLARE v_incompletos BIGINT DEFAULT 0;

    DECLARE v_excedidos BIGINT DEFAULT 0;

    DECLARE v_sin_control BIGINT DEFAULT 0;


    

    IF NEW.Id_compra <> OLD.Id_compra

       OR NEW.Id_empleado <> OLD.Id_empleado THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se permite modificar la identidad o creador de la compra';

    END IF;


    

    IF (
        BINARY OLD.Estado <> 'PENDIENTE'

        OR BINARY NEW.Estado <> BINARY OLD.Estado

    ) AND (

        NEW.Id_proveedor <> OLD.Id_proveedor

        OR NEW.Fecha <> OLD.Fecha

    ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'La cabecera solo se edita en una orden pendiente';

    END IF;


    

    IF NOT (

        BINARY NEW.Estado = BINARY OLD.Estado

        OR (

            BINARY OLD.Estado = 'PENDIENTE'

            AND BINARY NEW.Estado IN (
                'CONFIRMADA',
                'CANCELADA'
            )

        )

        OR (

            BINARY OLD.Estado = 'CONFIRMADA'

            AND BINARY NEW.Estado IN (
                'PARCIAL',
                'RECIBIDA',
                'CANCELADA'
            )

        )

        OR (

            BINARY OLD.Estado = 'PARCIAL'

            AND BINARY NEW.Estado = 'RECIBIDA'

        )

    ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Transicion de estado no permitida';

    END IF;


    

    IF BINARY OLD.Estado = 'PENDIENTE'

       AND (

           BINARY NEW.Estado = 'CONFIRMADA'

           OR NEW.Id_proveedor <> OLD.Id_proveedor

       ) THEN

        SELECT Estado

        INTO v_proveedor

        FROM proveedor

        WHERE Id_proveedor = NEW.Id_proveedor

        FOR UPDATE;


        IF v_proveedor IS NULL

           OR BINARY v_proveedor <> 'Activo' THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'El proveedor debe estar activo';

        END IF;


        SELECT COUNT(*)

        INTO v_detalles

        FROM detalle_compra

        WHERE Id_compra = OLD.Id_compra

        FOR UPDATE;


        IF BINARY NEW.Estado = 'CONFIRMADA'

           AND v_detalles = 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se puede confirmar una compra sin detalles';

        END IF;


        SELECT COUNT(*)

        INTO v_invalidos

        FROM detalle_compra dc

        LEFT JOIN producto p

            ON p.Id_producto = dc.Id_producto

        LEFT JOIN producto_proveedor pp

            ON pp.Id_producto = dc.Id_producto

            AND pp.Id_proveedor = NEW.Id_proveedor

        WHERE dc.Id_compra = OLD.Id_compra

        AND (

            p.Id_producto IS NULL

            OR BINARY p.Estado <> 'Activo'

            OR pp.Id_producto IS NULL

            OR BINARY pp.Estado <> 'Activo'

        )

        FOR UPDATE;


        IF v_invalidos > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Existen productos o asociaciones comerciales no disponibles';

        END IF;

    END IF;


    

    IF BINARY NEW.Estado = 'CANCELADA'

       AND BINARY OLD.Estado <> 'CANCELADA' THEN

        SELECT COUNT(*)

        INTO v_recepciones

        FROM recepcion_compra

        WHERE Id_compra = OLD.Id_compra

        FOR UPDATE;


        IF v_recepciones > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se puede cancelar una compra con recepciones';

        END IF;

    END IF;


    
    
    

    IF BINARY NEW.Estado IN (
        'CONFIRMADA',
        'PARCIAL',
        'RECIBIDA'
    ) THEN

        SELECT

            COUNT(*),

            COALESCE(SUM(
                cr.Id_detalle_compra IS NULL
            ), 0),

            COALESCE(SUM(
                cr.Cantidad_aceptada_acumulada > 0
            ), 0),

            COALESCE(SUM(
                cr.Cantidad_aceptada_acumulada <
                dc.Cantidad_solicitada
            ), 0),

            COALESCE(SUM(
                cr.Cantidad_aceptada_acumulada >
                dc.Cantidad_solicitada

                OR cr.Cantidad_aceptada_acumulada < 0
            ), 0)

        INTO

            v_detalles,

            v_sin_control,

            v_con_aceptados,

            v_incompletos,

            v_excedidos

        FROM detalle_compra dc

        LEFT JOIN control_recepcion_compra cr

            ON cr.Id_detalle_compra =
               dc.Id_detalle_compra

        WHERE dc.Id_compra = OLD.Id_compra

        FOR UPDATE;


        IF v_detalles = 0

           OR v_sin_control > 0

           OR v_excedidos > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'Cantidades o control de compra inconsistentes';

        END IF;


        IF BINARY NEW.Estado = 'CONFIRMADA'

           AND v_con_aceptados > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'La compra debe reflejar las cantidades aceptadas';

        END IF;


        IF BINARY NEW.Estado = 'PARCIAL'

           AND (

               v_con_aceptados = 0

               OR v_incompletos = 0

           ) THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'La compra no cumple las condiciones de recepcion parcial';

        END IF;


        IF BINARY NEW.Estado = 'RECIBIDA'

           AND v_incompletos > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'La compra tiene cantidades pendientes';

        END IF;

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_compra_bd
BEFORE DELETE ON compra
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Las compras no se eliminan; se cancelan segun las reglas';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `control_recepcion_compra` (
  `Id_detalle_compra` int(11) NOT NULL,
  `Cantidad_aceptada_acumulada` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`Id_detalle_compra`),
  CONSTRAINT `fk_control_recepcion_detalle` FOREIGN KEY (`Id_detalle_compra`) REFERENCES `detalle_compra` (`Id_detalle_compra`) ON DELETE CASCADE,
  CONSTRAINT `chk_control_aceptadas` CHECK (`Cantidad_aceptada_acumulada` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cotizacion` (
  `Id_cotizacion` int(11) NOT NULL AUTO_INCREMENT,
  `Id_cliente` int(11) NOT NULL,
  `Fecha_creacion` date NOT NULL,
  `Fecha_vencimiento` date NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `Descuento_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Total` decimal(10,2) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_cotizacion`),
  KEY `cotizacion_ibfk_1` (`Id_cliente`),
  CONSTRAINT `cotizacion_ibfk_1` FOREIGN KEY (`Id_cliente`) REFERENCES `cliente` (`Id_usuario`),
  CONSTRAINT `chk_descuento_max_cotizacion` CHECK (`Descuento_total` <= `Subtotal`),
  CONSTRAINT `chk_subtotal_cotizacion` CHECK (`Subtotal` >= 0),
  CONSTRAINT `chk_total_cotizacion` CHECK (`Total` >= 0),
  CONSTRAINT `chk_calculo_total_cotizacion` CHECK (`Total` = `Subtotal` - `Descuento_total`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_carrito` (
  `Id_carrito` int(11) NOT NULL,
  `Id_producto` int(11) NOT NULL,
  `Cantidad` int(11) NOT NULL,
  PRIMARY KEY (`Id_carrito`,`Id_producto`),
  KEY `Id_producto` (`Id_producto`),
  CONSTRAINT `detalle_carrito_ibfk_1` FOREIGN KEY (`Id_carrito`) REFERENCES `carrito` (`Id_carrito`),
  CONSTRAINT `detalle_carrito_ibfk_2` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`),
  CONSTRAINT `chk_cantidad_carrito` CHECK (`Cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_compra` (
  `Id_detalle_compra` int(11) NOT NULL AUTO_INCREMENT,
  `Id_compra` int(11) NOT NULL,
  `Id_producto` int(11) NOT NULL,
  `Cantidad_solicitada` int(11) NOT NULL,
  `Precio_unitario` decimal(10,2) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`Id_detalle_compra`),
  UNIQUE KEY `uq_compra_producto` (`Id_compra`,`Id_producto`),
  KEY `detalle_compra_ibfk_1` (`Id_compra`),
  KEY `detalle_compra_ibfk_2` (`Id_producto`),
  CONSTRAINT `detalle_compra_ibfk_1` FOREIGN KEY (`Id_compra`) REFERENCES `compra` (`Id_compra`),
  CONSTRAINT `detalle_compra_ibfk_2` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`),
  CONSTRAINT `chk_cantidad_solicitada` CHECK (`Cantidad_solicitada` > 0),
  CONSTRAINT `chk_precio_compra` CHECK (`Precio_unitario` > 0),
  CONSTRAINT `chk_subtotal_detalle_compra` CHECK (`Subtotal` = `Cantidad_solicitada` * `Precio_unitario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_bi
BEFORE INSERT ON detalle_compra
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20) DEFAULT NULL;
    DECLARE v_proveedor INT DEFAULT NULL;
    DECLARE v_producto VARCHAR(20) DEFAULT NULL;
    DECLARE v_asociacion VARCHAR(20) DEFAULT NULL;

    SELECT Estado, Id_proveedor
    INTO v_estado, v_proveedor
    FROM compra
    WHERE Id_compra = NEW.Id_compra
    FOR UPDATE;

    IF v_estado IS NULL
       OR BINARY v_estado <> 'PENDIENTE' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se agregan detalles a compras pendientes';
    END IF;

    SELECT p.Estado, pp.Estado
    INTO v_producto, v_asociacion
    FROM producto p
    INNER JOIN producto_proveedor pp
        ON pp.Id_producto = p.Id_producto
    WHERE p.Id_producto = NEW.Id_producto
    AND pp.Id_proveedor = v_proveedor
    FOR UPDATE;

    IF v_producto IS NULL
       OR v_asociacion IS NULL
       OR BINARY v_producto <> 'Activo'
       OR BINARY v_asociacion <> 'Activo' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Producto o asociacion comercial no disponible';
    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_ai_control

AFTER INSERT ON detalle_compra

FOR EACH ROW

BEGIN

    INSERT INTO control_recepcion_compra (
        Id_detalle_compra,
        Cantidad_aceptada_acumulada
    )
    VALUES (
        NEW.Id_detalle_compra,
        0
    );

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_bu
BEFORE UPDATE ON detalle_compra
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20) DEFAULT NULL;
    DECLARE v_proveedor INT DEFAULT NULL;
    DECLARE v_producto VARCHAR(20) DEFAULT NULL;
    DECLARE v_asociacion VARCHAR(20) DEFAULT NULL;

    IF NEW.Id_detalle_compra <> OLD.Id_detalle_compra
       OR NEW.Id_compra <> OLD.Id_compra THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se permite cambiar la identidad o compra del detalle';
    END IF;

    SELECT Estado, Id_proveedor
    INTO v_estado, v_proveedor
    FROM compra
    WHERE Id_compra = OLD.Id_compra
    FOR UPDATE;

    IF v_estado IS NULL
       OR BINARY v_estado <> 'PENDIENTE' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se modifican detalles de compras pendientes';
    END IF;

    SELECT p.Estado, pp.Estado
    INTO v_producto, v_asociacion
    FROM producto p
    INNER JOIN producto_proveedor pp
        ON pp.Id_producto = p.Id_producto
    WHERE p.Id_producto = NEW.Id_producto
    AND pp.Id_proveedor = v_proveedor
    FOR UPDATE;

    IF v_producto IS NULL
       OR v_asociacion IS NULL
       OR BINARY v_producto <> 'Activo'
       OR BINARY v_asociacion <> 'Activo' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Producto o asociacion comercial no disponible';
    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_bu_control

BEFORE UPDATE ON detalle_compra

FOR EACH ROW

BEGIN

    DECLARE v_acumuladas INT DEFAULT NULL;

    SELECT Cantidad_aceptada_acumulada
    INTO v_acumuladas
    FROM control_recepcion_compra
    WHERE Id_detalle_compra = OLD.Id_detalle_compra
    FOR UPDATE;

    IF v_acumuladas IS NULL
       OR v_acumuladas <> 0 THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Control auxiliar inconsistente al editar detalle';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_bd
BEFORE DELETE ON detalle_compra
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20) DEFAULT NULL;

    SELECT Estado
    INTO v_estado
    FROM compra
    WHERE Id_compra = OLD.Id_compra
    FOR UPDATE;

    IF v_estado IS NULL
       OR BINARY v_estado <> 'PENDIENTE' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se eliminan detalles de compras pendientes';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_compra_bd_control

BEFORE DELETE ON detalle_compra

FOR EACH ROW

BEGIN

    DECLARE v_acumuladas INT DEFAULT NULL;

    SELECT Cantidad_aceptada_acumulada
    INTO v_acumuladas
    FROM control_recepcion_compra
    WHERE Id_detalle_compra = OLD.Id_detalle_compra
    FOR UPDATE;

    IF v_acumuladas IS NULL
       OR v_acumuladas <> 0 THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Control auxiliar inconsistente al eliminar detalle';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_cotizacion` (
  `Id_cotizacion` int(11) NOT NULL,
  `Id_producto` int(11) NOT NULL,
  `Cantidad` int(11) NOT NULL,
  `Precio_unitario` decimal(10,2) NOT NULL,
  `Descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`Id_cotizacion`,`Id_producto`),
  KEY `Id_producto` (`Id_producto`),
  CONSTRAINT `detalle_cotizacion_ibfk_1` FOREIGN KEY (`Id_cotizacion`) REFERENCES `cotizacion` (`Id_cotizacion`),
  CONSTRAINT `detalle_cotizacion_ibfk_2` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`),
  CONSTRAINT `chk_precio_cotizacion` CHECK (`Precio_unitario` > 0),
  CONSTRAINT `chk_descuento_cotizacion` CHECK (`Descuento` >= 0),
  CONSTRAINT `chk_descuento_max_det_cot` CHECK (`Descuento` <= `Cantidad` * `Precio_unitario`),
  CONSTRAINT `chk_subtotal_det_cot` CHECK (`Subtotal` = `Cantidad` * `Precio_unitario` - `Descuento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_devolucion` (
  `Id_devolucion` int(11) NOT NULL,
  `Id_detalle_venta` int(11) NOT NULL,
  `Cantidad` int(11) NOT NULL,
  `Estado_producto` varchar(30) NOT NULL,
  `Observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`Id_devolucion`,`Id_detalle_venta`),
  KEY `Id_detalle_venta` (`Id_detalle_venta`),
  CONSTRAINT `detalle_devolucion_ibfk_1` FOREIGN KEY (`Id_devolucion`) REFERENCES `devolucion` (`Id_devolucion`),
  CONSTRAINT `detalle_devolucion_ibfk_2` FOREIGN KEY (`Id_detalle_venta`) REFERENCES `detalle_venta` (`Id_detalle_venta`),
  CONSTRAINT `chk_cantidad_devolucion` CHECK (`Cantidad` > 0),
  CONSTRAINT `chk_estado_producto_devolucion` CHECK (`Estado_producto` in ('BUEN_ESTADO','DANADO','EN_REVISION'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_validar_detalle_devolucion
BEFORE INSERT ON detalle_devolucion
FOR EACH ROW
BEGIN
    DECLARE v_id_venta_devolucion INT;
    DECLARE v_id_venta_detalle INT;
    DECLARE v_estado_devolucion VARCHAR(20);
    DECLARE v_estado_venta VARCHAR(20);
    DECLARE v_cantidad_vendida INT;
    DECLARE v_cantidad_devuelta INT DEFAULT 0;
    DECLARE v_no_encontrado BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_no_encontrado = TRUE;

    SELECT
        d.Id_venta,
        d.Estado,
        v.Estado,
        dv.Id_venta,
        dv.Cantidad
    INTO
        v_id_venta_devolucion,
        v_estado_devolucion,
        v_estado_venta,
        v_id_venta_detalle,
        v_cantidad_vendida
    FROM devolucion d
    INNER JOIN venta v
        ON v.Id_venta = d.Id_venta
    INNER JOIN detalle_venta dv
        ON dv.Id_detalle_venta = NEW.Id_detalle_venta
    WHERE d.Id_devolucion = NEW.Id_devolucion;

    IF v_no_encontrado THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se encontro la venta o la devolucion correspondiente';
    END IF;

    IF v_estado_devolucion <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se pueden agregar detalles a devoluciones pendientes';
    END IF;

    IF v_estado_venta <> 'CONFIRMADA' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se pueden devolver productos de ventas confirmadas';
    END IF;

    IF v_id_venta_devolucion <> v_id_venta_detalle THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El producto no pertenece a la venta de esta devolucion';
    END IF;

    SELECT COALESCE(SUM(dd.Cantidad), 0)
    INTO v_cantidad_devuelta
    FROM detalle_devolucion dd
    INNER JOIN devolucion d
        ON d.Id_devolucion = dd.Id_devolucion
    WHERE dd.Id_detalle_venta = NEW.Id_detalle_venta
      AND d.Estado IN ('PENDIENTE', 'APROBADA');

    IF v_cantidad_devuelta + NEW.Cantidad > v_cantidad_vendida THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La cantidad devuelta supera la cantidad comprada';
    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_proteger_update_detalle_devolucion
BEFORE UPDATE ON detalle_devolucion
FOR EACH ROW
BEGIN
    DECLARE v_id_venta INT;
    DECLARE v_id_venta_detalle INT;
    DECLARE v_estado_devolucion VARCHAR(20);
    DECLARE v_estado_venta VARCHAR(20);
    DECLARE v_cantidad_vendida INT;
    DECLARE v_cantidad_anterior INT DEFAULT 0;
    DECLARE v_no_encontrado BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_no_encontrado = TRUE;

    IF OLD.Id_devolucion <> NEW.Id_devolucion
       OR OLD.Id_detalle_venta <> NEW.Id_detalle_venta THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se permite modificar los identificadores del detalle';

    END IF;

    SELECT
        d.Id_venta,
        d.Estado,
        v.Estado,
        dv.Id_venta,
        dv.Cantidad
    INTO
        v_id_venta,
        v_estado_devolucion,
        v_estado_venta,
        v_id_venta_detalle,
        v_cantidad_vendida
    FROM devolucion d
    INNER JOIN venta v
        ON v.Id_venta = d.Id_venta
    INNER JOIN detalle_venta dv
        ON dv.Id_detalle_venta = NEW.Id_detalle_venta
    WHERE d.Id_devolucion = NEW.Id_devolucion;

    IF v_no_encontrado THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se encontro la devolucion o venta correspondiente';
    END IF;

    IF v_estado_devolucion <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden modificar devoluciones procesadas';
    END IF;

    IF v_estado_venta <> 'CONFIRMADA'
       OR v_id_venta <> v_id_venta_detalle THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La devolucion no corresponde a una venta confirmada';

    END IF;

    SELECT COALESCE(SUM(dd.Cantidad), 0)
    INTO v_cantidad_anterior
    FROM detalle_devolucion dd
    INNER JOIN devolucion d
        ON d.Id_devolucion = dd.Id_devolucion
    WHERE dd.Id_detalle_venta = NEW.Id_detalle_venta
      AND d.Estado IN ('PENDIENTE', 'APROBADA')
      AND dd.Id_devolucion <> OLD.Id_devolucion;

    IF v_cantidad_anterior + NEW.Cantidad > v_cantidad_vendida THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La cantidad devuelta supera la cantidad comprada';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_proteger_delete_detalle_devolucion
BEFORE DELETE ON detalle_devolucion
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20);

    SELECT Estado
    INTO v_estado
    FROM devolucion
    WHERE Id_devolucion = OLD.Id_devolucion;

    IF v_estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se pueden eliminar detalles de devoluciones pendientes';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_recepcion` (
  `Id_detalle_recepcion` int(11) NOT NULL AUTO_INCREMENT,
  `Id_recepcion` int(11) NOT NULL,
  `Id_detalle_compra` int(11) NOT NULL,
  `Cantidad_recibida` int(11) NOT NULL,
  `Cantidad_aceptada` int(11) NOT NULL,
  `Cantidad_rechazada` int(11) NOT NULL,
  PRIMARY KEY (`Id_detalle_recepcion`),
  UNIQUE KEY `uq_recepcion_detalle_compra` (`Id_recepcion`,`Id_detalle_compra`),
  KEY `detalle_recepcion_ibfk_1` (`Id_recepcion`),
  KEY `detalle_recepcion_ibfk_2` (`Id_detalle_compra`),
  CONSTRAINT `detalle_recepcion_ibfk_1` FOREIGN KEY (`Id_recepcion`) REFERENCES `recepcion_compra` (`Id_recepcion`),
  CONSTRAINT `detalle_recepcion_ibfk_2` FOREIGN KEY (`Id_detalle_compra`) REFERENCES `detalle_compra` (`Id_detalle_compra`),
  CONSTRAINT `chk_cantidad_recibida` CHECK (`Cantidad_recibida` > 0),
  CONSTRAINT `chk_cantidad_aceptada` CHECK (`Cantidad_aceptada` >= 0),
  CONSTRAINT `chk_cantidad_rechazada` CHECK (`Cantidad_rechazada` >= 0),
  CONSTRAINT `chk_recepcion_cantidades` CHECK (`Cantidad_recibida` = `Cantidad_aceptada` + `Cantidad_rechazada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_recepcion_bi

BEFORE INSERT ON detalle_recepcion

FOR EACH ROW

BEGIN

    DECLARE v_compra INT DEFAULT NULL;

    DECLARE v_compra_detalle INT DEFAULT NULL;

    DECLARE v_estado VARCHAR(20) DEFAULT NULL;

    DECLARE v_producto INT DEFAULT NULL;

    DECLARE v_solicitadas INT DEFAULT NULL;

    DECLARE v_acumuladas INT DEFAULT NULL;

    DECLARE v_inventario INT DEFAULT NULL;


    

    IF NEW.Cantidad_recibida IS NULL

       OR NEW.Cantidad_aceptada IS NULL

       OR NEW.Cantidad_rechazada IS NULL

       OR NEW.Cantidad_recibida <= 0

       OR NEW.Cantidad_aceptada < 0

       OR NEW.Cantidad_rechazada < 0

       OR NEW.Cantidad_recibida <>
          NEW.Cantidad_aceptada +
          NEW.Cantidad_rechazada THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Cantidades de recepcion invalidas';

    END IF;


    

    SELECT Id_compra
    INTO v_compra
    FROM recepcion_compra
    WHERE Id_recepcion = NEW.Id_recepcion
    FOR UPDATE;

    IF v_compra IS NULL THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Recepcion inexistente';

    END IF;


    

    SELECT Estado
    INTO v_estado
    FROM compra
    WHERE Id_compra = v_compra
    FOR UPDATE;

    IF v_estado IS NULL

       OR BINARY v_estado NOT IN (
           'CONFIRMADA',
           'PARCIAL'
       ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'La compra no permite nuevas recepciones';

    END IF;


    

    SELECT
        Id_compra,
        Id_producto,
        Cantidad_solicitada

    INTO
        v_compra_detalle,
        v_producto,
        v_solicitadas

    FROM detalle_compra

    WHERE Id_detalle_compra = NEW.Id_detalle_compra

    FOR UPDATE;


    IF v_compra_detalle IS NULL

       OR v_compra_detalle <> v_compra THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'El detalle no pertenece a la compra de la recepcion';

    END IF;


    

    SELECT Cantidad_aceptada_acumulada

    INTO v_acumuladas

    FROM control_recepcion_compra

    WHERE Id_detalle_compra = NEW.Id_detalle_compra

    FOR UPDATE;


    IF v_acumuladas IS NULL THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No existe control auxiliar para el detalle';

    END IF;


    IF v_acumuladas < 0

       OR v_acumuladas > v_solicitadas THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Control auxiliar inconsistente';

    END IF;


    
    

    IF NEW.Cantidad_recibida >
       v_solicitadas - v_acumuladas THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'La recepcion supera las unidades pendientes';

    END IF;


    
    

    IF NEW.Cantidad_aceptada > 0 THEN

        SELECT Id_inventario

        INTO v_inventario

        FROM inventario

        WHERE Id_producto = v_producto

        FOR UPDATE;

        IF v_inventario IS NULL THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'El producto no tiene inventario configurado';

        END IF;

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_recepcion_ai_control

AFTER INSERT ON detalle_recepcion

FOR EACH ROW

BEGIN

    IF NEW.Cantidad_aceptada > 0 THEN

        UPDATE control_recepcion_compra

        SET Cantidad_aceptada_acumulada =
            Cantidad_aceptada_acumulada +
            NEW.Cantidad_aceptada

        WHERE Id_detalle_compra =
              NEW.Id_detalle_compra;

        IF ROW_COUNT() <> 1 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se pudo actualizar el control auxiliar';

        END IF;

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_crear_lote_recepcion

AFTER INSERT ON detalle_recepcion

FOR EACH ROW

BEGIN

    DECLARE v_id_inventario INT DEFAULT NULL;

    DECLARE v_fecha DATE DEFAULT NULL;

    DECLARE v_costo DECIMAL(10,2) DEFAULT NULL;

    DECLARE v_no_encontrado BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND

        SET v_no_encontrado = TRUE;


    IF NEW.Cantidad_aceptada > 0 THEN

        SELECT
            i.Id_inventario,
            rc.Fecha,
            dc.Precio_unitario

        INTO
            v_id_inventario,
            v_fecha,
            v_costo

        FROM recepcion_compra rc

        INNER JOIN detalle_compra dc

            ON dc.Id_compra = rc.Id_compra

        INNER JOIN inventario i

            ON i.Id_producto = dc.Id_producto

        WHERE rc.Id_recepcion = NEW.Id_recepcion

          AND dc.Id_detalle_compra =
              NEW.Id_detalle_compra

        FOR UPDATE;


        IF v_no_encontrado THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT =
                'No se encontro inventario o compra de recepcion';

        END IF;


        INSERT INTO lote_inventario (
            Id_inventario,
            Id_detalle_recepcion,
            Fecha_recepcion,
            Cantidad_inicial,
            Costo_Unitario,
            Origen
        )

        VALUES (
            v_id_inventario,
            NEW.Id_detalle_recepcion,
            v_fecha,
            NEW.Cantidad_aceptada,
            v_costo,
            'COMPRA'
        );

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_recepcion_bu

BEFORE UPDATE ON detalle_recepcion

FOR EACH ROW

BEGIN

    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT =
        'Los detalles de recepcion son inmutables';

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_actualizar_lote_recepcion
AFTER UPDATE ON detalle_recepcion
FOR EACH ROW
BEGIN
    DECLARE v_id_lote INT DEFAULT NULL;
    DECLARE v_existe_lote INT DEFAULT 0;
    DECLARE v_movimientos INT DEFAULT 0;
    DECLARE v_datos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_existe_lote
    FROM lote_inventario
    WHERE Id_detalle_recepcion = OLD.Id_detalle_recepcion;

    IF v_existe_lote > 0 THEN

        SELECT Id_lote
        INTO v_id_lote
        FROM lote_inventario
        WHERE Id_detalle_recepcion = OLD.Id_detalle_recepcion;

        SELECT COUNT(*)
        INTO v_movimientos
        FROM movimiento_inventario
        WHERE Id_lote = v_id_lote;

        IF v_movimientos > 0 THEN

            IF NEW.Cantidad_aceptada <> OLD.Cantidad_aceptada
               OR NEW.Id_recepcion <> OLD.Id_recepcion
               OR NEW.Id_detalle_compra <> OLD.Id_detalle_compra THEN

                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se puede modificar una recepcion cuyo lote ya tiene movimientos';

            END IF;

        ELSE

            IF NEW.Cantidad_aceptada = 0 THEN

                DELETE FROM lote_inventario
                WHERE Id_lote = v_id_lote;

            ELSE

                SELECT COUNT(*)
                INTO v_datos
                FROM recepcion_compra rc
                INNER JOIN detalle_compra dc
                    ON dc.Id_compra = rc.Id_compra
                INNER JOIN inventario i
                    ON i.Id_producto = dc.Id_producto
                WHERE rc.Id_recepcion = NEW.Id_recepcion
                  AND dc.Id_detalle_compra = NEW.Id_detalle_compra;

                IF v_datos = 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'No se encontro el inventario correspondiente a la recepcion';
                END IF;

                UPDATE lote_inventario l
                INNER JOIN recepcion_compra rc
                    ON rc.Id_recepcion = NEW.Id_recepcion
                INNER JOIN detalle_compra dc
                    ON dc.Id_compra = rc.Id_compra
                   AND dc.Id_detalle_compra = NEW.Id_detalle_compra
                INNER JOIN inventario i
                    ON i.Id_producto = dc.Id_producto
                SET
                    l.Id_inventario = i.Id_inventario,
                    l.Fecha_recepcion = rc.Fecha,
                    l.Cantidad_inicial = NEW.Cantidad_aceptada,
                    l.Costo_Unitario = dc.Precio_unitario,
                    l.Origen = 'COMPRA'
                WHERE l.Id_lote = v_id_lote;

            END IF;

        END IF;

    ELSE

        IF NEW.Cantidad_aceptada > 0 THEN

            SELECT COUNT(*)
            INTO v_datos
            FROM recepcion_compra rc
            INNER JOIN detalle_compra dc
                ON dc.Id_compra = rc.Id_compra
            INNER JOIN inventario i
                ON i.Id_producto = dc.Id_producto
            WHERE rc.Id_recepcion = NEW.Id_recepcion
              AND dc.Id_detalle_compra = NEW.Id_detalle_compra;

            IF v_datos = 0 THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se encontro el inventario correspondiente a la recepcion';
            END IF;

            INSERT INTO lote_inventario (
                Id_inventario,
                Id_detalle_recepcion,
                Fecha_recepcion,
                Cantidad_inicial,
                Costo_Unitario,
                Origen
            )
            SELECT
                i.Id_inventario,
                NEW.Id_detalle_recepcion,
                rc.Fecha,
                NEW.Cantidad_aceptada,
                dc.Precio_unitario,
                'COMPRA'
            FROM recepcion_compra rc
            INNER JOIN detalle_compra dc
                ON dc.Id_compra = rc.Id_compra
            INNER JOIN inventario i
                ON i.Id_producto = dc.Id_producto
            WHERE rc.Id_recepcion = NEW.Id_recepcion
              AND dc.Id_detalle_compra = NEW.Id_detalle_compra;

        END IF;

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_recepcion_bd

BEFORE DELETE ON detalle_recepcion

FOR EACH ROW

BEGIN

    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT =
        'Los detalles de recepcion no se eliminan';

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_eliminar_lote_recepcion
BEFORE DELETE ON detalle_recepcion
FOR EACH ROW
BEGIN
    DECLARE v_id_lote INT DEFAULT NULL;
    DECLARE v_existe_lote INT DEFAULT 0;
    DECLARE v_movimientos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_existe_lote
    FROM lote_inventario
    WHERE Id_detalle_recepcion = OLD.Id_detalle_recepcion;

    IF v_existe_lote > 0 THEN

        SELECT Id_lote
        INTO v_id_lote
        FROM lote_inventario
        WHERE Id_detalle_recepcion = OLD.Id_detalle_recepcion;

        SELECT COUNT(*)
        INTO v_movimientos
        FROM movimiento_inventario
        WHERE Id_lote = v_id_lote;

        IF v_movimientos > 0 THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar una recepcion cuyo lote tiene movimientos de inventario';

        ELSE

            DELETE FROM lote_inventario
            WHERE Id_lote = v_id_lote;

        END IF;

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_reembolso` (
  `Id_reembolso` int(11) NOT NULL,
  `Id_pago` int(11) NOT NULL,
  `Monto` decimal(10,2) NOT NULL,
  PRIMARY KEY (`Id_reembolso`,`Id_pago`),
  KEY `Id_pago` (`Id_pago`),
  CONSTRAINT `detalle_reembolso_ibfk_1` FOREIGN KEY (`Id_reembolso`) REFERENCES `reembolso` (`Id_reembolso`),
  CONSTRAINT `detalle_reembolso_ibfk_2` FOREIGN KEY (`Id_pago`) REFERENCES `pago` (`Id_pago`),
  CONSTRAINT `chk_monto_detalle_reembolso` CHECK (`Monto` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_venta` (
  `Id_detalle_venta` int(11) NOT NULL AUTO_INCREMENT,
  `Id_venta` int(11) NOT NULL,
  `Id_producto` int(11) NOT NULL,
  `Cantidad` int(11) NOT NULL,
  `Precio_unitario` decimal(10,2) NOT NULL,
  `Descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`Id_detalle_venta`),
  KEY `detalle_venta_ibfk_1` (`Id_venta`),
  KEY `detalle_venta_ibfk_2` (`Id_producto`),
  CONSTRAINT `detalle_venta_ibfk_1` FOREIGN KEY (`Id_venta`) REFERENCES `venta` (`Id_venta`),
  CONSTRAINT `detalle_venta_ibfk_2` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`),
  CONSTRAINT `chk_cantidad_venta` CHECK (`Cantidad` > 0),
  CONSTRAINT `chk_precio_venta_detalle` CHECK (`Precio_unitario` > 0),
  CONSTRAINT `chk_descuento_venta` CHECK (`Descuento` >= 0),
  CONSTRAINT `chk_descuento_max_det_venta` CHECK (`Descuento` <= `Cantidad` * `Precio_unitario`),
  CONSTRAINT `chk_subtotal_det_venta` CHECK (`Subtotal` = `Cantidad` * `Precio_unitario` - `Descuento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_venta_solo_pendiente
BEFORE INSERT ON detalle_venta
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20);

    SELECT Estado
    INTO v_estado
    FROM venta
    WHERE Id_venta = NEW.Id_venta;

    IF v_estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se pueden agregar productos a ventas pendientes';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_venta_update_pendiente
BEFORE UPDATE ON detalle_venta
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20);

    SELECT Estado
    INTO v_estado
    FROM venta
    WHERE Id_venta = OLD.Id_venta;

    IF v_estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden modificar detalles de una venta confirmada o cancelada';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_detalle_venta_delete_pendiente
BEFORE DELETE ON detalle_venta
FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(20);

    SELECT Estado
    INTO v_estado
    FROM venta
    WHERE Id_venta = OLD.Id_venta;

    IF v_estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden eliminar detalles de una venta confirmada o cancelada';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `devolucion` (
  `Id_devolucion` int(11) NOT NULL AUTO_INCREMENT,
  `Id_venta` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Fecha` datetime NOT NULL,
  `Motivo` varchar(255) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  `Observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`Id_devolucion`),
  KEY `devolucion_ibfk_1` (`Id_venta`),
  KEY `idx_devolucion_empleado` (`Id_empleado`),
  CONSTRAINT `devolucion_ibfk_1` FOREIGN KEY (`Id_venta`) REFERENCES `venta` (`Id_venta`),
  CONSTRAINT `fk_devolucion_empleado` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`),
  CONSTRAINT `chk_estado_devolucion` CHECK (`Estado` in ('PENDIENTE','APROBADA','RECHAZADA'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_devolucion_inicia_pendiente
BEFORE INSERT ON devolucion
FOR EACH ROW
BEGIN
    IF NEW.Estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Toda devolucion debe registrarse inicialmente como PENDIENTE';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_validar_estado_devolucion
BEFORE UPDATE ON devolucion
FOR EACH ROW
BEGIN
    DECLARE v_detalles INT DEFAULT 0;
    DECLARE v_en_revision INT DEFAULT 0;

    IF OLD.Estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Una devolucion procesada no puede modificarse';
    END IF;

    IF NEW.Id_devolucion <> OLD.Id_devolucion
       OR NEW.Id_venta <> OLD.Id_venta
       OR NEW.Id_empleado <> OLD.Id_empleado
       OR NEW.Fecha <> OLD.Fecha THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden modificar los datos de identificacion de la devolucion';

    END IF;

    IF NEW.Estado = 'APROBADA' THEN

        SELECT COUNT(*)
        INTO v_detalles
        FROM detalle_devolucion
        WHERE Id_devolucion = OLD.Id_devolucion;

        SELECT COUNT(*)
        INTO v_en_revision
        FROM detalle_devolucion
        WHERE Id_devolucion = OLD.Id_devolucion
          AND Estado_producto = 'EN_REVISION';

        IF v_detalles = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede aprobar una devolucion sin detalles';
        END IF;

        IF v_en_revision > 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Hay productos pendientes de inspeccion';
        END IF;

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_aprobar_devolucion_reintegrar_stock
AFTER UPDATE ON devolucion
FOR EACH ROW
BEGIN
    IF OLD.Estado = 'PENDIENTE'
       AND NEW.Estado = 'APROBADA' THEN

        CALL sp_reintegrar_stock_devolucion(
            NEW.Id_devolucion,
            NEW.Id_empleado,
            NOW()
        );

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `empleado` (
  `Id_usuario` int(11) NOT NULL,
  `Rol` varchar(30) NOT NULL,
  PRIMARY KEY (`Id_usuario`),
  CONSTRAINT `empleado_ibfk_1` FOREIGN KEY (`Id_usuario`) REFERENCES `usuario` (`Id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `entrada_manual` (
  `Id_entrada` int(11) NOT NULL AUTO_INCREMENT,
  `Id_lote` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `Motivo` varchar(255) NOT NULL,
  PRIMARY KEY (`Id_entrada`),
  UNIQUE KEY `uq_entrada_manual_lote` (`Id_lote`),
  KEY `fk_entrada_manual_empleado` (`Id_empleado`),
  CONSTRAINT `fk_entrada_manual_empleado` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`),
  CONSTRAINT `fk_entrada_manual_lote` FOREIGN KEY (`Id_lote`) REFERENCES `lote_inventario` (`Id_lote`),
  CONSTRAINT `chk_entrada_manual_motivo` CHECK (char_length(trim(`Motivo`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `factura` (
  `Id_factura` int(11) NOT NULL AUTO_INCREMENT,
  `Id_venta` int(11) NOT NULL,
  `Numero` varchar(20) NOT NULL,
  `Fecha_emision` date NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `Descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Total` decimal(10,2) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_factura`),
  UNIQUE KEY `Id_venta` (`Id_venta`),
  UNIQUE KEY `Numero` (`Numero`),
  CONSTRAINT `factura_ibfk_1` FOREIGN KEY (`Id_venta`) REFERENCES `venta` (`Id_venta`),
  CONSTRAINT `chk_descuento_factura` CHECK (`Descuento` >= 0),
  CONSTRAINT `chk_descuento_max_factura` CHECK (`Descuento` <= `Subtotal`),
  CONSTRAINT `chk_subtotal_factura` CHECK (`Subtotal` >= 0),
  CONSTRAINT `chk_total_factura` CHECK (`Total` >= 0),
  CONSTRAINT `chk_calculo_total_factura` CHECK (`Total` = `Subtotal` - `Descuento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `intento_login` (
  `Clave_limite` char(64) NOT NULL,
  `Intentos` int(10) unsigned NOT NULL DEFAULT 0,
  `Inicio_ventana` datetime NOT NULL,
  `Bloqueado_hasta` datetime DEFAULT NULL,
  PRIMARY KEY (`Clave_limite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventario` (
  `Id_inventario` int(11) NOT NULL AUTO_INCREMENT,
  `Id_producto` int(11) NOT NULL,
  `Stock_minimo` int(11) NOT NULL,
  `Ubicacion` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_inventario`),
  UNIQUE KEY `Id_producto` (`Id_producto`),
  CONSTRAINT `inventario_ibfk_1` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `lote_inventario` (
  `Id_lote` int(11) NOT NULL AUTO_INCREMENT,
  `Id_inventario` int(11) NOT NULL,
  `Id_detalle_recepcion` int(11) DEFAULT NULL,
  `Fecha_recepcion` date NOT NULL,
  `Cantidad_inicial` int(11) NOT NULL,
  `Costo_Unitario` decimal(10,2) NOT NULL,
  `Origen` varchar(30) NOT NULL,
  PRIMARY KEY (`Id_lote`),
  UNIQUE KEY `uq_lote_detalle_recepcion` (`Id_detalle_recepcion`),
  KEY `lote_inventario_ibfk_1` (`Id_inventario`),
  CONSTRAINT `lote_inventario_ibfk_1` FOREIGN KEY (`Id_inventario`) REFERENCES `inventario` (`Id_inventario`),
  CONSTRAINT `lote_inventario_ibfk_2` FOREIGN KEY (`Id_detalle_recepcion`) REFERENCES `detalle_recepcion` (`Id_detalle_recepcion`),
  CONSTRAINT `chk_cantidad_lote` CHECK (`Cantidad_inicial` > 0),
  CONSTRAINT `chk_costo_lote` CHECK (`Costo_Unitario` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_lote_bu_recepcion

BEFORE UPDATE ON lote_inventario

FOR EACH ROW

BEGIN

    IF OLD.Id_detalle_recepcion IS NOT NULL

       OR NEW.Id_detalle_recepcion IS NOT NULL THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se permite modificar lotes de recepciones';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_bloquear_update_lote
BEFORE UPDATE ON lote_inventario
FOR EACH ROW
BEGIN
    DECLARE v_movimientos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_movimientos
    FROM movimiento_inventario
    WHERE Id_lote = OLD.Id_lote;

    IF v_movimientos > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede modificar un lote que tiene movimientos de inventario';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_lote_bd_recepcion

BEFORE DELETE ON lote_inventario

FOR EACH ROW

BEGIN

    IF OLD.Id_detalle_recepcion IS NOT NULL THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'No se permite eliminar lotes de recepciones';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_bloquear_delete_lote
BEFORE DELETE ON lote_inventario
FOR EACH ROW
BEGIN
    DECLARE v_movimientos INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_movimientos
    FROM movimiento_inventario
    WHERE Id_lote = OLD.Id_lote;

    IF v_movimientos > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede eliminar un lote que tiene movimientos de inventario';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimiento_inventario` (
  `Id_movimiento` int(11) NOT NULL AUTO_INCREMENT,
  `Id_lote` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Tipo` varchar(20) NOT NULL,
  `Cantidad` int(11) NOT NULL,
  `Fecha` datetime NOT NULL,
  `Motivo` varchar(255) NOT NULL,
  `Tipo_origen` varchar(20) DEFAULT NULL,
  `Id_origen` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_movimiento`),
  KEY `movimiento_inventario_ibfk_1` (`Id_lote`),
  KEY `movimiento_inventario_ibfk_2` (`Id_empleado`),
  CONSTRAINT `movimiento_inventario_ibfk_1` FOREIGN KEY (`Id_lote`) REFERENCES `lote_inventario` (`Id_lote`),
  CONSTRAINT `movimiento_inventario_ibfk_2` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`),
  CONSTRAINT `chk_cantidad_movimiento` CHECK (`Cantidad` > 0),
  CONSTRAINT `chk_tipo_movimiento` CHECK (`Tipo` in ('ENTRADA','SALIDA','AJUSTE_ENTRADA','AJUSTE_SALIDA'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_validar_stock_movimiento
BEFORE INSERT ON movimiento_inventario
FOR EACH ROW
BEGIN
    DECLARE v_stock INT DEFAULT 0;
    DECLARE v_no_existe BOOLEAN DEFAULT FALSE;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_no_existe = TRUE;

    IF NEW.Tipo IN ('SALIDA', 'AJUSTE_SALIDA') THEN

        SELECT Stock_actual
        INTO v_stock
        FROM vista_stock_lotes
        WHERE Id_lote = NEW.Id_lote;

        IF v_no_existe OR v_stock < NEW.Cantidad THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stock insuficiente para realizar este movimiento';

        END IF;

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_bloquear_update_movimiento
BEFORE UPDATE ON movimiento_inventario
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Los movimientos no se pueden modificar; registre un movimiento de ajuste';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_bloquear_delete_movimiento
BEFORE DELETE ON movimiento_inventario
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se pueden eliminar movimientos de inventario; registre un movimiento de ajuste';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `nota_credito` (
  `Id_nota_credito` int(11) NOT NULL AUTO_INCREMENT,
  `Id_factura` int(11) NOT NULL,
  `Id_devolucion` int(11) NOT NULL,
  `Numero` varchar(20) NOT NULL,
  `Fecha_emision` date NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `Descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Total` decimal(10,2) NOT NULL,
  `Motivo` varchar(255) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_nota_credito`),
  UNIQUE KEY `Id_devolucion` (`Id_devolucion`),
  UNIQUE KEY `Numero` (`Numero`),
  KEY `nota_credito_ibfk_1` (`Id_factura`),
  CONSTRAINT `nota_credito_ibfk_1` FOREIGN KEY (`Id_factura`) REFERENCES `factura` (`Id_factura`),
  CONSTRAINT `nota_credito_ibfk_2` FOREIGN KEY (`Id_devolucion`) REFERENCES `devolucion` (`Id_devolucion`),
  CONSTRAINT `chk_descuento_nota` CHECK (`Descuento` >= 0),
  CONSTRAINT `chk_descuento_max_nota` CHECK (`Descuento` <= `Subtotal`),
  CONSTRAINT `chk_subtotal_nota` CHECK (`Subtotal` >= 0),
  CONSTRAINT `chk_total_nota` CHECK (`Total` >= 0),
  CONSTRAINT `chk_calculo_total_nota` CHECK (`Total` = `Subtotal` - `Descuento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pago` (
  `Id_pago` int(11) NOT NULL AUTO_INCREMENT,
  `Id_venta` int(11) NOT NULL,
  `Fecha` datetime NOT NULL,
  `Monto` decimal(10,2) NOT NULL,
  `Metodo_pago` varchar(30) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_pago`),
  KEY `pago_ibfk_1` (`Id_venta`),
  CONSTRAINT `pago_ibfk_1` FOREIGN KEY (`Id_venta`) REFERENCES `venta` (`Id_venta`),
  CONSTRAINT `chk_monto_pago` CHECK (`Monto` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `producto` (
  `Id_producto` int(11) NOT NULL AUTO_INCREMENT,
  `Codigo` varchar(20) NOT NULL,
  `Nombre` varchar(100) NOT NULL,
  `Marca` varchar(50) DEFAULT NULL,
  `Referencia` varchar(50) DEFAULT NULL,
  `Precio_venta` decimal(10,2) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_producto`),
  UNIQUE KEY `Codigo` (`Codigo`),
  CONSTRAINT `chk_precio_venta` CHECK (`Precio_venta` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `producto_proveedor` (
  `Id_producto` int(11) NOT NULL,
  `Id_proveedor` int(11) NOT NULL,
  `Precio_referencia` decimal(10,2) DEFAULT NULL,
  `Tiempo_entrega_dias` int(11) DEFAULT NULL,
  `Estado` varchar(20) NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (`Id_producto`,`Id_proveedor`),
  KEY `Id_proveedor` (`Id_proveedor`),
  CONSTRAINT `producto_proveedor_ibfk_1` FOREIGN KEY (`Id_producto`) REFERENCES `producto` (`Id_producto`),
  CONSTRAINT `producto_proveedor_ibfk_2` FOREIGN KEY (`Id_proveedor`) REFERENCES `proveedor` (`Id_proveedor`),
  CONSTRAINT `chk_precio_referencia` CHECK (`Precio_referencia` is null or `Precio_referencia` >= 0),
  CONSTRAINT `chk_pp_estado` CHECK (cast(`Estado` as char charset binary) in ('Activo','Inactivo')),
  CONSTRAINT `chk_pp_tiempo_entrega` CHECK (`Tiempo_entrega_dias` is null or `Tiempo_entrega_dias` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedor` (
  `Id_proveedor` int(11) NOT NULL AUTO_INCREMENT,
  `Nombre` varchar(100) NOT NULL,
  `Nit` varchar(20) NOT NULL,
  `Telefono` varchar(50) DEFAULT NULL,
  `Correo` varchar(100) DEFAULT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_proveedor`),
  UNIQUE KEY `Nit` (`Nit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recepcion_compra` (
  `Id_recepcion` int(11) NOT NULL AUTO_INCREMENT,
  `Id_compra` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Fecha` date NOT NULL,
  `Observacion` varchar(255) DEFAULT NULL,
  `Clave_idempotencia` char(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `Hash_solicitud` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`Id_recepcion`),
  UNIQUE KEY `uq_recepcion_idempotencia` (`Clave_idempotencia`),
  KEY `recepcion_compra_ibfk_2` (`Id_empleado`),
  KEY `recepcion_compra_ibfk_1` (`Id_compra`),
  CONSTRAINT `recepcion_compra_ibfk_1` FOREIGN KEY (`Id_compra`) REFERENCES `compra` (`Id_compra`),
  CONSTRAINT `recepcion_compra_ibfk_2` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_recepcion_compra_bi

BEFORE INSERT ON recepcion_compra

FOR EACH ROW

BEGIN

    DECLARE v_estado VARCHAR(20) DEFAULT NULL;

    SELECT Estado
    INTO v_estado
    FROM compra
    WHERE Id_compra = NEW.Id_compra
    FOR UPDATE;

    IF v_estado IS NULL
       OR BINARY v_estado NOT IN (
           'CONFIRMADA',
           'PARCIAL'
       ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Solo se reciben compras confirmadas o parciales';

    END IF;

    IF NEW.Clave_idempotencia IS NULL

       OR NOT (
           BINARY NEW.Clave_idempotencia REGEXP
           '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$'
       ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Clave de idempotencia invalida';

    END IF;

    IF NEW.Hash_solicitud IS NULL

       OR NOT (
           BINARY NEW.Hash_solicitud REGEXP
           '^[0-9a-f]{64}$'
       ) THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT =
            'Hash de solicitud invalido';

    END IF;

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_recepcion_compra_bu

BEFORE UPDATE ON recepcion_compra

FOR EACH ROW

BEGIN

    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT =
        'Las recepciones registradas son inmutables';

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_recepcion_compra_bd

BEFORE DELETE ON recepcion_compra

FOR EACH ROW

BEGIN

    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT =
        'Las recepciones registradas no se eliminan';

END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reembolso` (
  `Id_reembolso` int(11) NOT NULL AUTO_INCREMENT,
  `Id_devolucion` int(11) NOT NULL,
  `Fecha` datetime NOT NULL,
  `Total` decimal(10,2) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  `Observacion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`Id_reembolso`),
  UNIQUE KEY `Id_devolucion` (`Id_devolucion`),
  CONSTRAINT `reembolso_ibfk_1` FOREIGN KEY (`Id_devolucion`) REFERENCES `devolucion` (`Id_devolucion`),
  CONSTRAINT `chk_total_reembolso` CHECK (`Total` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario` (
  `Id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `Nombre` varchar(100) NOT NULL,
  `Documento` varchar(20) NOT NULL,
  `Telefono` varchar(15) DEFAULT NULL,
  `Correo` varchar(100) NOT NULL,
  `Clave_hash` varchar(225) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_usuario`),
  UNIQUE KEY `Documento` (`Documento`),
  UNIQUE KEY `Correo` (`Correo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta` (
  `Id_venta` int(11) NOT NULL AUTO_INCREMENT,
  `Id_cliente` int(11) NOT NULL,
  `Id_empleado` int(11) NOT NULL,
  `Id_cotizacion` int(11) DEFAULT NULL,
  `Fecha` datetime NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  `Descuento_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Total` decimal(10,2) NOT NULL,
  `Estado` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_venta`),
  UNIQUE KEY `Id_cotizacion` (`Id_cotizacion`),
  KEY `venta_ibfk_1` (`Id_cliente`),
  KEY `venta_ibfk_2` (`Id_empleado`),
  CONSTRAINT `venta_ibfk_1` FOREIGN KEY (`Id_cliente`) REFERENCES `cliente` (`Id_usuario`),
  CONSTRAINT `venta_ibfk_2` FOREIGN KEY (`Id_empleado`) REFERENCES `empleado` (`Id_usuario`),
  CONSTRAINT `venta_ibfk_3` FOREIGN KEY (`Id_cotizacion`) REFERENCES `cotizacion` (`Id_cotizacion`),
  CONSTRAINT `chk_descuento_total_venta` CHECK (`Descuento_total` >= 0),
  CONSTRAINT `chk_descuento_max_venta` CHECK (`Descuento_total` <= `Subtotal`),
  CONSTRAINT `chk_subtotal_venta` CHECK (`Subtotal` >= 0),
  CONSTRAINT `chk_total_venta` CHECK (`Total` >= 0),
  CONSTRAINT `chk_calculo_total_venta` CHECK (`Total` = `Subtotal` - `Descuento_total`),
  CONSTRAINT `chk_estado_venta` CHECK (`Estado` in ('PENDIENTE','CONFIRMADA','CANCELADA'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_venta_inicia_pendiente
BEFORE INSERT ON venta
FOR EACH ROW
BEGIN
    IF NEW.Estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Toda venta debe crearse inicialmente como PENDIENTE';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_validar_transicion_venta
BEFORE UPDATE ON venta
FOR EACH ROW
BEGIN
    DECLARE v_devoluciones INT DEFAULT 0;

    IF NEW.Id_venta <> OLD.Id_venta THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se permite modificar el identificador de la venta';
    END IF;

    IF OLD.Estado = 'CANCELADA' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Una venta cancelada no puede modificarse';

    ELSEIF OLD.Estado = 'CONFIRMADA' THEN

        IF NEW.Estado <> 'CANCELADA' THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Una venta confirmada solamente puede cancelarse';
        END IF;

        IF NEW.Id_cliente <> OLD.Id_cliente
           OR NEW.Id_empleado <> OLD.Id_empleado
           OR NOT (NEW.Id_cotizacion <=> OLD.Id_cotizacion)
           OR NEW.Fecha <> OLD.Fecha
           OR NEW.Subtotal <> OLD.Subtotal
           OR NEW.Descuento_total <> OLD.Descuento_total
           OR NEW.Total <> OLD.Total THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se pueden modificar los datos de una venta confirmada';

        END IF;

        SELECT COUNT(*)
        INTO v_devoluciones
        FROM devolucion
        WHERE Id_venta = OLD.Id_venta
          AND Estado IN ('PENDIENTE', 'APROBADA');

        IF v_devoluciones > 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cancelar una venta con devoluciones pendientes o aprobadas';
        END IF;

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_confirmar_venta
AFTER UPDATE ON venta
FOR EACH ROW
BEGIN
    IF OLD.Estado = 'PENDIENTE'
       AND NEW.Estado = 'CONFIRMADA' THEN

        CALL sp_registrar_salidas_fifo(
            NEW.Id_venta,
            NEW.Id_empleado,
            NEW.Fecha
        );

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER trg_cancelar_venta_reintegrar_stock
AFTER UPDATE ON venta
FOR EACH ROW
BEGIN
    IF OLD.Estado = 'CONFIRMADA'
       AND NEW.Estado = 'CANCELADA' THEN

        CALL sp_reintegrar_stock_venta(
            NEW.Id_venta,
            NEW.Id_empleado,
            NOW()
        );

    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `sp_registrar_salidas_fifo`(
    IN p_id_venta INT,
    IN p_id_empleado INT,
    IN p_fecha DATETIME
)
BEGIN
    DECLARE v_fin INT DEFAULT 0;
    DECLARE v_id_detalle INT;
    DECLARE v_id_producto INT;
    DECLARE v_cantidad INT;
    DECLARE v_pendiente INT;
    DECLARE v_id_lote INT;
    DECLARE v_stock INT;
    DECLARE v_cantidad_salida INT;
    DECLARE v_sin_lote INT DEFAULT 0;
    DECLARE v_total_detalles INT DEFAULT 0;

    DECLARE cur_detalles CURSOR FOR
        SELECT Id_detalle_venta, Id_producto, Cantidad
        FROM detalle_venta
        WHERE Id_venta = p_id_venta
        ORDER BY Id_detalle_venta;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_fin = 1;

    SELECT COUNT(*)
    INTO v_total_detalles
    FROM detalle_venta
    WHERE Id_venta = p_id_venta;

    IF v_total_detalles = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede confirmar una venta sin detalles';
    END IF;

    OPEN cur_detalles;

    bucle_detalles: LOOP

        FETCH cur_detalles
        INTO v_id_detalle, v_id_producto, v_cantidad;

        IF v_fin = 1 THEN
            LEAVE bucle_detalles;
        END IF;

        SET v_pendiente = v_cantidad;

        WHILE v_pendiente > 0 DO

            SET v_sin_lote = 0;
            SET v_id_lote = NULL;
            SET v_stock = 0;

            BEGIN
                DECLARE CONTINUE HANDLER FOR NOT FOUND
                    SET v_sin_lote = 1;

                SELECT
                    Id_lote,
                    Stock_actual
                INTO
                    v_id_lote,
                    v_stock
                FROM vista_stock_lotes
                WHERE Id_producto = v_id_producto
                  AND Stock_actual > 0
                ORDER BY Fecha_recepcion ASC, Id_lote ASC
                LIMIT 1;
            END;

            IF v_sin_lote = 1 OR v_id_lote IS NULL THEN
                SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Stock insuficiente para completar la venta';
            END IF;

            SET v_cantidad_salida = LEAST(v_pendiente, v_stock);

            INSERT INTO movimiento_inventario (
                Id_lote,
                Id_empleado,
                Tipo,
                Cantidad,
                Fecha,
                Motivo,
                Tipo_origen,
                Id_origen
            )
            VALUES (
                v_id_lote,
                p_id_empleado,
                'SALIDA',
                v_cantidad_salida,
                p_fecha,
                CONCAT('Salida por venta ', p_id_venta),
                'DETALLE_VENTA',
                v_id_detalle
            );

            SET v_pendiente = v_pendiente - v_cantidad_salida;

        END WHILE;

    END LOOP;

    CLOSE cur_detalles;

END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `sp_reintegrar_stock_devolucion`(
    IN p_id_devolucion INT,
    IN p_id_empleado INT,
    IN p_fecha DATETIME
)
BEGIN
    DECLARE v_fin_detalles INT DEFAULT 0;
    DECLARE v_id_detalle_venta INT;
    DECLARE v_cantidad_devuelta INT;
    DECLARE v_pendiente INT;

    DECLARE cur_detalles CURSOR FOR
        SELECT Id_detalle_venta, Cantidad
        FROM detalle_devolucion
        WHERE Id_devolucion = p_id_devolucion
          AND Estado_producto = 'BUEN_ESTADO'
        ORDER BY Id_detalle_venta;

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_fin_detalles = 1;

    OPEN cur_detalles;

    bucle_detalles: LOOP

        FETCH cur_detalles
        INTO v_id_detalle_venta, v_cantidad_devuelta;

        IF v_fin_detalles = 1 THEN
            LEAVE bucle_detalles;
        END IF;

        SET v_pendiente = v_cantidad_devuelta;

        BEGIN
            DECLARE v_fin_lotes INT DEFAULT 0;
            DECLARE v_id_lote INT;
            DECLARE v_disponible INT;
            DECLARE v_cantidad_reintegrar INT;

            DECLARE cur_lotes CURSOR FOR
                SELECT
                    s.Id_lote,
                    s.Cantidad - COALESCE((
                        SELECT SUM(r.Cantidad)
                        FROM movimiento_inventario r
                        WHERE r.Id_lote = s.Id_lote
                          AND r.Tipo = 'ENTRADA'
                          AND r.Tipo_origen = 'DEVOLUCION'
                          AND r.Id_origen = v_id_detalle_venta
                    ), 0) AS Disponible
                FROM movimiento_inventario s
                WHERE s.Tipo = 'SALIDA'
                  AND s.Tipo_origen = 'DETALLE_VENTA'
                  AND s.Id_origen = v_id_detalle_venta
                  AND s.Cantidad > COALESCE((
                      SELECT SUM(r.Cantidad)
                      FROM movimiento_inventario r
                      WHERE r.Id_lote = s.Id_lote
                        AND r.Tipo = 'ENTRADA'
                        AND r.Tipo_origen = 'DEVOLUCION'
                        AND r.Id_origen = v_id_detalle_venta
                  ), 0)
                ORDER BY s.Id_movimiento ASC;

            DECLARE CONTINUE HANDLER FOR NOT FOUND
                SET v_fin_lotes = 1;

            OPEN cur_lotes;

            bucle_lotes: LOOP

                FETCH cur_lotes INTO v_id_lote, v_disponible;

                IF v_fin_lotes = 1 OR v_pendiente = 0 THEN
                    LEAVE bucle_lotes;
                END IF;

                SET v_cantidad_reintegrar =
                    LEAST(v_pendiente, v_disponible);

                INSERT INTO movimiento_inventario (
                    Id_lote,
                    Id_empleado,
                    Tipo,
                    Cantidad,
                    Fecha,
                    Motivo,
                    Tipo_origen,
                    Id_origen
                )
                VALUES (
                    v_id_lote,
                    p_id_empleado,
                    'ENTRADA',
                    v_cantidad_reintegrar,
                    p_fecha,
                    CONCAT(
                        'Devolucion ',
                        p_id_devolucion,
                        ' - reintegro de producto'
                    ),
                    'DEVOLUCION',
                    v_id_detalle_venta
                );

                SET v_pendiente =
                    v_pendiente - v_cantidad_reintegrar;

            END LOOP;

            CLOSE cur_lotes;

        END;

        IF v_pendiente > 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No hay suficientes movimientos originales para reintegrar la devolucion';
        END IF;

    END LOOP;

    CLOSE cur_detalles;

END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `sp_reintegrar_stock_venta`(
    IN p_id_venta INT,
    IN p_id_empleado INT,
    IN p_fecha DATETIME
)
BEGIN
    DECLARE v_fin INT DEFAULT 0;
    DECLARE v_id_movimiento INT;
    DECLARE v_id_lote INT;
    DECLARE v_cantidad INT;

    DECLARE cur_movimientos CURSOR FOR
        SELECT
            m.Id_movimiento,
            m.Id_lote,
            m.Cantidad
        FROM movimiento_inventario m
        INNER JOIN detalle_venta dv
            ON dv.Id_detalle_venta = m.Id_origen
        WHERE dv.Id_venta = p_id_venta
          AND m.Tipo = 'SALIDA'
          AND m.Tipo_origen = 'DETALLE_VENTA';

    DECLARE CONTINUE HANDLER FOR NOT FOUND
        SET v_fin = 1;

    OPEN cur_movimientos;

    bucle: LOOP

        FETCH cur_movimientos
        INTO v_id_movimiento, v_id_lote, v_cantidad;

        IF v_fin = 1 THEN
            LEAVE bucle;
        END IF;

        INSERT INTO movimiento_inventario (
            Id_lote,
            Id_empleado,
            Tipo,
            Cantidad,
            Fecha,
            Motivo,
            Tipo_origen,
            Id_origen
        )
        VALUES (
            v_id_lote,
            p_id_empleado,
            'ENTRADA',
            v_cantidad,
            p_fecha,
            CONCAT('Reintegro por cancelacion de venta ', p_id_venta),
            'CANCELACION_VENTA',
            v_id_movimiento
        );

    END LOOP;

    CLOSE cur_movimientos;

END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;


/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY DEFINER */
/*!50001 VIEW `vista_historial_movimientos` AS select 'ENTRADA_MANUAL' AS `fuente`,`em`.`Id_entrada` AS `id_registro`,`l`.`Id_inventario` AS `id_inventario`,`l`.`Id_lote` AS `id_lote`,'ENTRADA' AS `tipo`,`l`.`Cantidad_inicial` AS `cantidad`,`em`.`Fecha` AS `fecha`,`em`.`Motivo` AS `motivo`,`em`.`Id_empleado` AS `id_empleado`,`u`.`Nombre` AS `responsable`,`l`.`Origen` AS `origen` from ((`entrada_manual` `em` join `lote_inventario` `l` on(`em`.`Id_lote` = `l`.`Id_lote`)) join `usuario` `u` on(`em`.`Id_empleado` = `u`.`Id_usuario`)) union all select 'MOVIMIENTO' AS `fuente`,`m`.`Id_movimiento` AS `id_registro`,`l`.`Id_inventario` AS `id_inventario`,`m`.`Id_lote` AS `id_lote`,`m`.`Tipo` AS `tipo`,`m`.`Cantidad` AS `cantidad`,`m`.`Fecha` AS `fecha`,`m`.`Motivo` AS `motivo`,`m`.`Id_empleado` AS `id_empleado`,`u`.`Nombre` AS `responsable`,`m`.`Tipo_origen` AS `origen` from ((`movimiento_inventario` `m` join `lote_inventario` `l` on(`m`.`Id_lote` = `l`.`Id_lote`)) join `usuario` `u` on(`m`.`Id_empleado` = `u`.`Id_usuario`)) union all select 'RECEPCION_COMPRA' AS `fuente`,`dr`.`Id_detalle_recepcion` AS `id_registro`,`l`.`Id_inventario` AS `id_inventario`,`l`.`Id_lote` AS `id_lote`,'ENTRADA' AS `tipo`,`dr`.`Cantidad_aceptada` AS `cantidad`,`rc`.`Fecha` AS `fecha`,concat('Recepcion de compra #',`rc`.`Id_compra`,' - recepcion #',`rc`.`Id_recepcion`) AS `motivo`,`rc`.`Id_empleado` AS `id_empleado`,`u`.`Nombre` AS `responsable`,`l`.`Origen` AS `origen` from (((`detalle_recepcion` `dr` join `recepcion_compra` `rc` on(`rc`.`Id_recepcion` = `dr`.`Id_recepcion`)) join `lote_inventario` `l` on(`l`.`Id_detalle_recepcion` = `dr`.`Id_detalle_recepcion`)) join `usuario` `u` on(`u`.`Id_usuario` = `rc`.`Id_empleado`)) where `dr`.`Cantidad_aceptada` > 0 and `l`.`Origen` = 'COMPRA' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;


/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY DEFINER */
/*!50001 VIEW `vista_stock_lotes` AS select `l`.`Id_lote` AS `Id_lote`,`i`.`Id_producto` AS `Id_producto`,`l`.`Id_inventario` AS `Id_inventario`,`l`.`Fecha_recepcion` AS `Fecha_recepcion`,`l`.`Cantidad_inicial` AS `Cantidad_inicial`,`l`.`Costo_Unitario` AS `Costo_Unitario`,`l`.`Origen` AS `Origen`,`l`.`Cantidad_inicial` + coalesce(sum(case when `m`.`Tipo` in ('ENTRADA','AJUSTE_ENTRADA') then `m`.`Cantidad` when `m`.`Tipo` in ('SALIDA','AJUSTE_SALIDA') then -`m`.`Cantidad` else 0 end),0) AS `Stock_actual` from ((`lote_inventario` `l` join `inventario` `i` on(`l`.`Id_inventario` = `i`.`Id_inventario`)) left join `movimiento_inventario` `m` on(`l`.`Id_lote` = `m`.`Id_lote`)) group by `l`.`Id_lote`,`i`.`Id_producto`,`l`.`Id_inventario`,`l`.`Fecha_recepcion`,`l`.`Cantidad_inicial`,`l`.`Costo_Unitario`,`l`.`Origen` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;


/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY DEFINER */
/*!50001 VIEW `vista_stock_producto` AS select `i`.`Id_inventario` AS `Id_inventario`,`i`.`Id_producto` AS `Id_producto`,`i`.`Stock_minimo` AS `Stock_minimo`,`i`.`Ubicacion` AS `Ubicacion`,coalesce(sum(`v`.`Stock_actual`),0) AS `Stock_actual` from (`inventario` `i` left join `vista_stock_lotes` `v` on(`i`.`Id_inventario` = `v`.`Id_inventario`)) group by `i`.`Id_inventario`,`i`.`Id_producto`,`i`.`Stock_minimo`,`i`.`Ubicacion` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Datos sintéticos para instalación académica local.
SET NAMES utf8mb4;
DELIMITER //
BEGIN NOT ATOMIC
IF @UTO_INSTALL_OK = 1 THEN
START TRANSACTION;
INSERT INTO usuario (Id_usuario,Nombre,Documento,Telefono,Correo,Clave_hash,Estado) VALUES
 (1,'Administrador Demo','DEMO-ADM-01',NULL,'demo-admin@utorepuestos.invalid','$2y$10$83LE4.9Tl6VVmSHPEws2Re2z0oZthe8DR5.837/7/vWw6HtFfyU22','Activo'),
 (2,'Almacenista Demo','DEMO-ALM-02',NULL,'demo-almacen@utorepuestos.invalid','$2y$10$2NuirLMrfCykL2n5I9PQmu2xyZ4eY8y1N4Legs9Gwb8brnjdIUWDK','Activo');
INSERT INTO empleado (Id_usuario,Rol) VALUES (1,'Administrador'),(2,'Almacenista');
INSERT INTO producto (Id_producto,Codigo,Nombre,Marca,Referencia,Precio_venta,Estado) VALUES
 (1,'DEMO-REP-001','Rodamiento de demostracion','Marca demo','REF-DEMO-01',45000.00,'Activo'),
 (2,'DEMO-REP-002','Sello de demostracion','Marca demo','REF-DEMO-02',12000.00,'Activo');
INSERT INTO inventario (Id_inventario,Id_producto,Stock_minimo,Ubicacion) VALUES
 (1,1,2,'Estante demo A'),(2,2,1,'Estante demo B');
INSERT INTO proveedor (Id_proveedor,Nombre,Nit,Telefono,Correo,Estado) VALUES
 (1,'Proveedor de demostracion','DEMO-NIT-01',NULL,NULL,'Activo');
INSERT INTO producto_proveedor (Id_producto,Id_proveedor,Precio_referencia,Tiempo_entrega_dias,Estado) VALUES
 (1,1,32000.00,3,'Activo'),(2,1,8000.00,3,'Activo');
COMMIT;
END IF;
END//
DELIMITER ;
SET @UTO_INSTALL_OK=NULL;


-- POLISH-001-001-version-sesion.sql
-- Aplicar antes de activar código POLISH-001 en una instalación coordinada.
ALTER TABLE usuario ADD COLUMN IF NOT EXISTS Version_sesion BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER Clave_hash;

-- POLISH-001-002-intenciones.sql
-- Un único resultado por identidad global de intención.
CREATE TABLE IF NOT EXISTS polish_intencion (
    Clave CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    Tipo ENUM('entrada','salida','orden') NOT NULL,
    Id_empleado INT NOT NULL,
    Huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    Resultado JSON DEFAULT NULL,
    Creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_polish_intento_actor FOREIGN KEY (Id_empleado) REFERENCES empleado (Id_usuario)
) ENGINE=InnoDB;

-- POLISH-001-003-conciliacion.sql
-- Expedientes previos al envío y anotaciones de revisión que no afectan existencias.
CREATE TABLE IF NOT EXISTS polish_expediente_recepcion (
    Id_expediente BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Clave CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    Id_compra INT NOT NULL,
    Id_empleado INT NOT NULL,
    Huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    Creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_polish_expediente_compra (Id_compra, Id_expediente),
    CONSTRAINT fk_polish_expediente_compra FOREIGN KEY (Id_compra) REFERENCES compra (Id_compra),
    CONSTRAINT fk_polish_expediente_actor FOREIGN KEY (Id_empleado) REFERENCES empleado (Id_usuario)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS polish_revision_recepcion (
    Id_revision BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Id_expediente BIGINT UNSIGNED NOT NULL,
    Id_revisor INT NOT NULL,
    Estado_observado ENUM('confirmada','indeterminada','informacion_insuficiente') NOT NULL,
    Motivo VARCHAR(255) NOT NULL,
    Revisado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_polish_revision_expediente (Id_expediente, Id_revision),
    CONSTRAINT fk_polish_revision_expediente FOREIGN KEY (Id_expediente) REFERENCES polish_expediente_recepcion (Id_expediente),
    CONSTRAINT fk_polish_revision_actor FOREIGN KEY (Id_revisor) REFERENCES empleado (Id_usuario)
) ENGINE=InnoDB;

-- POLISH-001-004-cierre-recepcion.sql
-- Cierre terminal por expediente. La recepción y el cierre serializan por orden.
CREATE TABLE IF NOT EXISTS polish_cierre_recepcion (
    Id_expediente BIGINT UNSIGNED PRIMARY KEY,
    Id_revisor INT NOT NULL,
    Motivo VARCHAR(255) NOT NULL,
    Evidencia VARCHAR(255) NOT NULL,
    Cerrado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_polish_cierre_expediente FOREIGN KEY (Id_expediente)
        REFERENCES polish_expediente_recepcion (Id_expediente),
    CONSTRAINT fk_polish_cierre_revisor FOREIGN KEY (Id_revisor)
        REFERENCES empleado (Id_usuario)
) ENGINE=InnoDB;

ALTER TABLE polish_revision_recepcion
    MODIFY Estado_observado
        ENUM('confirmada','indeterminada','informacion_insuficiente','cerrada_sin_ejecucion') NOT NULL;
