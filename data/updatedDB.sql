/*
SQLyog Ultimate v13.1.1 (64 bit)
MySQL - 10.11.16-MariaDB : Database - dheyma_logistics_25
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`dheyma_logistics_25` /*!40100 DEFAULT CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci */;

USE `dheyma_logistics_25`;

/*Table structure for table `sys_users` */

DROP TABLE IF EXISTS `sys_users`;

CREATE TABLE `sys_users` (
  `id` smallint(5) NOT NULL AUTO_INCREMENT,
  `uuid` char(36) DEFAULT NULL,
  `cid` bigint(11) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(300) DEFAULT NULL,
  `mobile` char(24) DEFAULT NULL,
  `role` text DEFAULT NULL,
  `location_type` smallint(6) DEFAULT NULL,
  `region` int(11) DEFAULT NULL,
  `location` int(11) DEFAULT NULL,
  `admin_location` text DEFAULT NULL,
  `admin_activity` text DEFAULT NULL,
  `password` varchar(765) DEFAULT NULL,
  `salt` varchar(765) DEFAULT NULL,
  `status` tinyint(1) DEFAULT NULL,
  `photo` varchar(300) DEFAULT NULL,
  `employee` int(11) DEFAULT NULL,
  `credit_authority` smallint(6) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_logout` datetime DEFAULT NULL,
  `last_accessed_ip` varchar(45) DEFAULT NULL,
  `logins` smallint(4) DEFAULT NULL,
  `author` smallint(5) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

/*Data for the table `sys_users` */

insert  into `sys_users`(`id`,`uuid`,`cid`,`dob`,`name`,`email`,`mobile`,`role`,`location_type`,`region`,`location`,`admin_location`,`admin_activity`,`password`,`salt`,`status`,`photo`,`employee`,`credit_authority`,`last_login`,`last_logout`,`last_accessed_ip`,`logins`,`author`,`created`,`modified`) values 
(1,NULL,11504000335,'1991-03-02','Singye','singye@athang.com','17578515','100',1,2,7,'8','8','c923adf06bf73ce55f9ef916d8a6781fd82d3795','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2026-11-26 16:40:37','2026-11-26 16:07:43','::1',0,1,'2022-12-27 13:33:59','2022-12-27 19:41:21'),
(2,NULL,11309000927,'1994-07-10','Logisticsdheyma','logistic@dheyma.com','17316643','7',1,1,1,'1,2,3,4,5,10','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2026-10-20 20:38:27','2026-08-12 11:55:03','160.30.184.234',1461,1,'2022-12-27 21:52:55','2025-07-30 13:17:47'),
(3,NULL,12345678912,'2023-07-12','Financedheyma','finance@dheyma.com','12345678','4',1,-1,7,'8','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2026-10-22 16:25:58','2026-10-22 16:23:23','150.228.179.245',1842,1,'2023-07-12 04:20:29','2023-07-12 04:20:42'),
(4,NULL,34321345323,'2023-07-12','Accounts','account@athang.com','32344444','8',1,-1,7,'8','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2026-10-22 16:23:26','2026-10-22 16:25:54','150.228.179.245',1325,1,'2023-07-12 04:24:18','2023-07-12 04:24:20'),
(5,NULL,12345654345,'2023-07-12','Kinzang Wangmo','checker@athang.com','16453345','3',1,3,34,'34','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2024-11-13 15:40:42','2024-11-13 15:38:52','119.2.105.74',10,1,'2023-07-12 04:29:19','2023-07-12 04:29:21'),
(8,NULL,11309001256,'1987-01-01','BHUMIKA MONGER','bhumikam208@gmail.com','17592150','10',NULL,1,2,'2',NULL,'83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',5,0,'2026-10-16 11:29:22','2026-10-08 13:58:07','103.127.254.210',528,1,'2025-02-19 17:41:44','2025-02-19 17:41:44'),
(10,NULL,11216003387,'2002-10-23','REENA GURUNG','reenagurung2002@gmail.com','17790738','10',NULL,1,1,'1',NULL,'83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',1,0,'2026-10-08 15:59:25','2025-12-08 21:49:20','118.103.139.113',201,1,'2025-03-12 10:07:37','2025-03-12 10:07:37'),
(11,NULL,11212003064,'1999-05-29','SANGITA LIMBU','limbusangita1999@gmail.com','17254073','10',NULL,1,4,'4',NULL,'83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',9,0,'2026-10-13 14:31:56','2025-05-15 16:09:37','157.10.143.0',101,1,'2025-04-25 14:48:25','2025-04-25 14:48:25'),
(12,NULL,11303005176,'1976-08-10','Sunil Kumar Rasaily','cso@dheyma.com ','17141588','11',1,-1,1,'-1','0','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2025-08-06 15:56:20','2025-07-15 10:13:57','118.103.138.230',24,1,'2025-06-12 07:36:54','2025-06-12 07:36:54'),
(13,NULL,1111111111,'0000-00-00','Dasho Thinley Norbu','thinlaynorbu@dheyma.com','12345670','11',1,-1,1,'-1','0','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2025-06-12 07:36:54','2025-06-12 07:36:54','0.0.0.0',0,1,'2025-06-12 07:36:54','2025-06-12 07:36:54'),
(14,NULL,11111111110,'0000-00-00','Thinley Dorji','ceo@dheyma.com','12345671','2',1,-1,1,'-1','0','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2025-08-07 12:37:12',NULL,'14.1.76.203',6,1,'2025-06-12 07:36:54','2025-06-12 07:36:54'),
(15,NULL,1111111111,'0000-00-00','Kuenga Dorji','kuengadorji@dheyma.com','12345672','11',1,-1,1,'-1','0','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,'2025-08-07 11:05:27','2025-08-07 11:17:04','14.1.76.203',1,1,'2025-07-11 09:38:46','2025-07-11 09:38:46'),
(16,NULL,111111112,'0000-00-00','Kitso Pelmo Wangdi','communications@dheyma.com','12345673','11',1,-1,1,'-1','0','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,'0',0,0,NULL,NULL,'0.0.0.0',0,1,'2025-07-11 09:38:46','2025-07-11 09:38:46'),
(17,NULL,11303003282,'1989-09-08','WANGMO','wangm4446@gmail.com','17723793','10',1,1,5,'5','0','c8fb6cb51d46f5463f0847d8c80fa4f949760cb8','%/%Rr2h6={Wo.mJWDr?Y',1,'0',11,0,'2026-10-17 15:06:26','2025-11-19 19:20:44','103.245.240.146',492,1,'2025-08-28 12:21:20','2025-08-28 12:21:56'),
(18,NULL,10205008600,'1997-03-16','BEDU MAYA RAIKA','bedumayaraika123@gmail.com','17931975','10',1,1,3,'3','0','9dfa55f90e1341980c9584489b8601b743ebd368','Jw.Ov8p^j\'e3@gZca~pg',1,'0',13,0,'2026-10-05 15:07:55',NULL,'119.2.125.50',106,1,'2025-08-29 12:25:03','2025-08-29 12:26:03'),
(19,NULL,11111111119,'0000-00-00','HR','info@dheyma.com','17878710','3',1,-1,1,'1','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',NULL,NULL,NULL,NULL,'2026-01-16 16:54:43','2025-09-03 10:36:22','150.228.179.13',2,NULL,NULL,NULL),
(20,NULL,10205005339,'1994-03-15','Karan Pradhan','karangaara@gmail.com','17777780','4',1,-1,7,'8','1','83ad2ba0dd2815a389e8091044734c61fd00adf2','SvzDJe-_7mCUWIdrNMyLzdaIkYzvpSbwQ',1,NULL,NULL,0,'2026-10-22 11:23:08','2026-06-25 10:24:37','150.228.179.245',398,1,NULL,NULL);

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
