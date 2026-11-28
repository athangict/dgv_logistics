/*
SQLyog Ultimate v13.1.1 (64 bit)
MySQL - 10.4.11-MariaDB : Database - dheyma_mining
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`dheyma_mining` /*!40100 DEFAULT CHARACTER SET utf8 */;

USE `dheyma_mining`;

/*Table structure for table `mining_assessment` */

DROP TABLE IF EXISTS `mining_assessment`;

CREATE TABLE `mining_assessment` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `application_no` varchar(255) NOT NULL,
  `date` time NOT NULL,
  `category` varchar(255) NOT NULL,
  `maxstep` tinyint(4) NOT NULL,
  `status` int(11) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=121 DEFAULT CHARSET=utf8;

/*Data for the table `mining_assessment` */

insert  into `mining_assessment`(`id`,`application_no`,`date`,`category`,`maxstep`,`status`,`author`,`created`,`modified`) values 
(77,'A241100001','00:20:24','1',4,2,1,'2024-11-14 15:09:55','2024-11-14 15:09:55'),
(78,'A241100002','00:20:24','1',4,2,1,'2024-11-14 15:33:51','2024-11-14 15:33:51'),
(79,'A241100003','00:20:24','1',2,2,1,'2024-11-16 10:05:47','2024-11-16 10:05:47'),
(80,'A241100004','00:20:24','2',1,2,1,'2024-11-16 12:18:41','2024-11-16 12:18:41'),
(81,'A241100005','00:20:24','1',1,2,1,'2024-11-16 12:19:44','2024-11-16 12:19:44'),
(82,'A241100006','00:20:24','1',4,2,1,'2024-11-16 12:25:30','2024-11-16 12:25:30'),
(93,'A241100007','00:20:24','Mine development',1,2,1,'2024-11-19 16:04:34','2024-11-19 16:04:34'),
(94,'A241100008','00:20:24','Mine development',3,2,1,'2024-11-19 16:58:37','2024-11-19 16:58:37'),
(95,'','00:00:00','',4,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(96,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(97,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(98,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(99,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(100,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(101,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(102,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(103,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(104,'','00:20:24','Road construction or maintenance',0,0,1,'2024-11-20 15:43:58','0000-00-00 00:00:00'),
(105,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(106,'','00:00:00','Mine development',4,0,1,'2024-11-23 09:38:54','0000-00-00 00:00:00'),
(107,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(108,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(109,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(110,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(111,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(112,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(113,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(114,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(115,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(116,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(117,'A241100009','00:20:24','Stone breaking',1,2,1,'2024-11-28 16:00:55','2024-11-28 16:00:55'),
(118,'A241200001','00:20:24','Boulder extraction',1,2,1,'2024-12-02 11:34:20','2024-12-02 11:34:20'),
(119,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(120,'','00:00:00','',3,0,0,'0000-00-00 00:00:00','0000-00-00 00:00:00');

/*Table structure for table `mining_attendance` */

DROP TABLE IF EXISTS `mining_attendance`;

CREATE TABLE `mining_attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) NOT NULL,
  `attendance_employee` varchar(255) NOT NULL,
  `replacement_employee` varchar(255) DEFAULT NULL,
  `attendance_status` varchar(255) NOT NULL,
  `time` time DEFAULT NULL,
  `late` varchar(255) DEFAULT NULL,
  `remarks` varchar(255) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8;

/*Data for the table `mining_attendance` */

insert  into `mining_attendance`(`id`,`assessment_id`,`attendance_employee`,`replacement_employee`,`attendance_status`,`time`,`late`,`remarks`,`author`,`created`,`modified`) values 
(8,77,'14','79','absent','11:04:00',NULL,'4etr',1,'2024-12-04 11:28:57','2024-11-19 11:03:41');

/*Table structure for table `mining_dispatch_type` */

DROP TABLE IF EXISTS `mining_dispatch_type`;

CREATE TABLE `mining_dispatch_type` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_ofdispatche` varchar(40) DEFAULT NULL,
  `author` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8;

/*Data for the table `mining_dispatch_type` */

insert  into `mining_dispatch_type`(`id`,`type_ofdispatche`,`author`,`created`,`modified`) values 
(1,'Boulders',NULL,NULL,NULL),
(2,'OB Dump',NULL,NULL,NULL);

/*Table structure for table `mining_employee` */

DROP TABLE IF EXISTS `mining_employee`;

CREATE TABLE `mining_employee` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quarry_emp` varchar(100) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8;

/*Data for the table `mining_employee` */

insert  into `mining_employee`(`id`,`quarry_emp`,`author`,`created`,`modified`) values 
(1,'Tashi ',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(2,'Tshering',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(3,'Dorji',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(4,'Pema',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(5,'Ram',0,'0000-00-00 00:00:00','0000-00-00 00:00:00');

/*Table structure for table `mining_explosive` */

DROP TABLE IF EXISTS `mining_explosive`;

CREATE TABLE `mining_explosive` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) NOT NULL,
  `explosive_name` varchar(50) DEFAULT NULL,
  `specification` varchar(100) DEFAULT NULL,
  `no_ofexplosive` varchar(100) NOT NULL,
  `blasters` varchar(100) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8;

/*Data for the table `mining_explosive` */

insert  into `mining_explosive`(`id`,`assessment_id`,`explosive_name`,`specification`,`no_ofexplosive`,`blasters`,`author`,`created`,`modified`) values 
(9,77,'2',NULL,'44kg','2',1,'2024-11-19 11:11:50','0000-00-00 00:00:00'),
(10,77,'2',NULL,'12kg','2',1,'2024-11-19 11:13:08','0000-00-00 00:00:00'),
(11,77,'2',NULL,'45','1',1,'2024-11-19 11:13:56','0000-00-00 00:00:00'),
(12,94,'Detonating cord',NULL,'14kg','Tshering',1,'2024-11-19 17:00:10','0000-00-00 00:00:00'),
(13,77,'Detonating cord',NULL,'446','Tashi ',1,'2024-11-20 15:19:28','0000-00-00 00:00:00'),
(14,77,'NED',NULL,'4511','2411002',1,'2024-12-02 11:44:29','0000-00-00 00:00:00');

/*Table structure for table `mining_extraction` */

DROP TABLE IF EXISTS `mining_extraction`;

CREATE TABLE `mining_extraction` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) NOT NULL,
  `company` varchar(56) NOT NULL,
  `vehicle` varchar(57) NOT NULL,
  `aprox_weight` varchar(244) DEFAULT NULL,
  `permit_no` varchar(20) DEFAULT NULL,
  `start_meter` varchar(23) DEFAULT NULL,
  `vehicle_no` varchar(255) NOT NULL,
  `weight` varchar(25) DEFAULT NULL,
  `type_ofdispatche` varchar(255) NOT NULL,
  `time` time NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8;

/*Data for the table `mining_extraction` */

insert  into `mining_extraction`(`id`,`assessment_id`,`company`,`vehicle`,`aprox_weight`,`permit_no`,`start_meter`,`vehicle_no`,`weight`,`type_ofdispatche`,`time`,`author`,`created`,`modified`) values 
(23,77,'Athang','A','34','3245234','234','BP-A-355','2','Boulders','02:38:00',1,'2024-12-04 14:31:19','2024-12-04 14:31:19');

/*Table structure for table `mining_infrastructure` */

DROP TABLE IF EXISTS `mining_infrastructure`;

CREATE TABLE `mining_infrastructure` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) NOT NULL,
  `vehicle_type` varchar(20) NOT NULL,
  `vehicle_no` varchar(20) NOT NULL,
  `driver_name` varchar(202) NOT NULL,
  `start_meter` varchar(100) NOT NULL,
  `hsd_issued` varchar(200) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8;

/*Data for the table `mining_infrastructure` */

insert  into `mining_infrastructure`(`id`,`assessment_id`,`vehicle_type`,`vehicle_no`,`driver_name`,`start_meter`,`hsd_issued`,`author`,`created`,`modified`) values 
(68,68,'','BP-A-355','Nimas','44','11',1,'0000-00-00 00:00:00','2024-12-03 14:37:17'),
(69,69,'','BP-A-355','Tshering','44','33',1,'0000-00-00 00:00:00','2024-12-03 14:41:01'),
(70,70,'','BP-A-124','Dorji','442','22',1,'0000-00-00 00:00:00','2024-12-03 14:45:43'),
(71,94,'','BP-A-355','Nima','12','12',1,'0000-00-00 00:00:00','2024-11-19 16:59:37'),
(72,94,'','BP-A-355','Dorji','3','3',1,'0000-00-00 00:00:00','2024-11-19 17:12:58'),
(73,94,'','BP-A-343','Tshering','3','3',1,'0000-00-00 00:00:00','2024-11-19 17:13:06'),
(74,74,'','BP-A-355','Nima Phunthso','22','2',1,'0000-00-00 00:00:00','2024-12-03 14:38:03'),
(76,76,'','BP-A-343','Tsherings','44333','34',1,'0000-00-00 00:00:00','2024-12-03 14:49:35'),
(77,77,'','BP-A-124','2411003','113','34',1,'0000-00-00 00:00:00','2024-12-03 14:51:37'),
(78,78,'','BP-A-124','2411005','44','56',1,'0000-00-00 00:00:00','2024-11-28 14:56:01'),
(79,77,'','BP-A-1243','2411006','1','11',1,'0000-00-00 00:00:00','2024-12-03 14:50:47');

/*Table structure for table `mining_master_explosive` */

DROP TABLE IF EXISTS `mining_master_explosive`;

CREATE TABLE `mining_master_explosive` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `explosive_type` varchar(255) DEFAULT NULL,
  `code` varchar(30) DEFAULT NULL,
  `specification` varchar(50) DEFAULT NULL,
  `unit_of_measurement` varchar(60) DEFAULT NULL,
  `status` int(11) DEFAULT 1,
  `author` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8;

/*Data for the table `mining_master_explosive` */

insert  into `mining_master_explosive`(`id`,`explosive_type`,`code`,`specification`,`unit_of_measurement`,`status`,`author`,`created`,`modified`) values 
(1,'Powergelatine (slurry explosive 83 mm)','007','NO','83 mm',1,1,'2024-11-19 10:28:24','2024-11-19 10:28:24'),
(2,'Detonating cord','DC','NO','00',1,1,'2024-11-19 10:29:30','2024-11-19 10:29:30'),
(3,'NED','NED','NO','00',1,1,'2024-11-19 10:29:47','2024-11-19 10:29:47'),
(4,'LDD cap','LDD','NO','00',1,1,'2024-11-19 10:30:03','2024-11-19 10:30:03'),
(5,'Hook-up wire (200 meter cooper)','HUW','NO','00',1,1,'2024-11-19 10:30:36','2024-11-19 10:30:36'),
(6,'exploder machine','EM','NO','00',1,1,'2024-11-19 10:31:01','2024-11-19 10:31:01');

/*Table structure for table `mining_status` */

DROP TABLE IF EXISTS `mining_status`;

CREATE TABLE `mining_status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `attendance_status` varchar(50) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8;

/*Data for the table `mining_status` */

insert  into `mining_status`(`id`,`attendance_status`,`author`,`created`,`modified`) values 
(1,'Present',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(2,'Absent',0,'0000-00-00 00:00:00','0000-00-00 00:00:00');

/*Table structure for table `mining_truck_assignment` */

DROP TABLE IF EXISTS `mining_truck_assignment`;

CREATE TABLE `mining_truck_assignment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) NOT NULL,
  `company` varchar(255) NOT NULL,
  `vehicle` varchar(255) NOT NULL,
  `vehicle_no` varchar(29) NOT NULL,
  `start_meter` varchar(50) NOT NULL,
  `author` int(11) NOT NULL,
  `created` timestamp NOT NULL DEFAULT current_timestamp(),
  `modified` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8;

/*Data for the table `mining_truck_assignment` */

insert  into `mining_truck_assignment`(`id`,`assessment_id`,`company`,`vehicle`,`vehicle_no`,`start_meter`,`author`,`created`,`modified`) values 
(17,77,'1','5','BP-A-124','44',1,'2024-12-02 14:27:45','2024-12-02 14:27:45'),
(18,77,'1','6','BP-A-1243','4',1,'2024-12-02 14:28:11','2024-12-02 14:28:11'),
(19,77,'2','8','BP-A-1244','3',1,'2024-12-02 14:28:43','2024-12-02 14:28:43'),
(20,77,'2','10','BP-A-332','12',1,'2024-12-02 16:45:25','2024-12-02 16:45:25'),
(21,17,'2','20','BP-A-124','44',1,'2024-12-06 10:49:18','2024-12-06 10:49:18');

/*Table structure for table `mining_truckdetails` */

DROP TABLE IF EXISTS `mining_truckdetails`;

CREATE TABLE `mining_truckdetails` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company` varchar(255) DEFAULT NULL,
  `vehicle_type` varchar(255) NOT NULL,
  `vehicle_no` varchar(255) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8;

/*Data for the table `mining_truckdetails` */

/*Table structure for table `mining_vehicle` */

DROP TABLE IF EXISTS `mining_vehicle`;

CREATE TABLE `mining_vehicle` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `company` tinyint(3) NOT NULL,
  `vehicle_code` char(3) NOT NULL,
  `vehicle` varchar(50) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `author` int(11) NOT NULL DEFAULT 1,
  `created` timestamp NULL DEFAULT current_timestamp(),
  `modified` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8;

/*Data for the table `mining_vehicle` */

insert  into `mining_vehicle`(`id`,`company`,`vehicle_code`,`vehicle`,`status`,`author`,`created`,`modified`) values 
(5,1,'001','Truck A',1,1,'2024-11-29 15:03:03','2024-11-29 15:03:03'),
(6,1,'002','Truck B',1,1,'2024-11-29 15:07:59','2024-11-29 15:07:59'),
(7,1,'003','Truck B',1,1,'2024-11-29 15:10:02','2024-11-29 15:10:02'),
(8,2,'004','Truck A1',1,1,'2024-11-29 15:11:30','2024-11-29 15:11:30'),
(9,2,'005','Truck B1',1,1,'2024-11-29 15:12:28','2024-11-29 15:12:28'),
(10,2,'006','Truck C1',1,1,'2024-11-29 15:13:03','2024-11-29 15:13:03'),
(11,1,'007','Truck C',1,1,'2024-11-29 15:13:27','2024-11-29 15:13:27'),
(12,1,'008','Truck D',1,1,'2024-12-02 11:13:41','2024-12-02 11:13:41');

/*Table structure for table `mining_vehicle_type` */

DROP TABLE IF EXISTS `mining_vehicle_type`;

CREATE TABLE `mining_vehicle_type` (
  `id` tinyint(4) NOT NULL AUTO_INCREMENT,
  `company_code` char(2) NOT NULL,
  `company` varchar(50) NOT NULL,
  `code` varchar(5) NOT NULL,
  `status` tinyint(11) NOT NULL DEFAULT 1,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8;

/*Data for the table `mining_vehicle_type` */

insert  into `mining_vehicle_type`(`id`,`company_code`,`company`,`code`,`status`,`author`,`created`,`modified`) values 
(1,'01','Athang Pvt','',1,1,'2024-11-29 11:25:21','2024-11-29 15:17:18'),
(2,'02','Dheyma-Minings','',1,1,'2024-11-29 11:26:07','2024-11-29 15:16:55');

/*Table structure for table `mining_workcategory` */

DROP TABLE IF EXISTS `mining_workcategory`;

CREATE TABLE `mining_workcategory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(200) NOT NULL,
  `author` int(11) NOT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8;

/*Data for the table `mining_workcategory` */

insert  into `mining_workcategory`(`id`,`category`,`author`,`created`,`modified`) values 
(1,'Road construction or maintenance',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(2,'Mine development',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(3,'Boulder extraction',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(4,'Stone loading',0,'0000-00-00 00:00:00','0000-00-00 00:00:00'),
(5,'Stone breaking',0,'0000-00-00 00:00:00','0000-00-00 00:00:00');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
