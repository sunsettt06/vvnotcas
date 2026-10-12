-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 10, 2025 at 05:54 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `vvnotcas`
--

-- --------------------------------------------------------

--
-- Table structure for table `award_list`
--

CREATE TABLE IF NOT EXISTS `award_list` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `school_year` varchar(20) NOT NULL,
  `award_name` varchar(150) NOT NULL,
  `award_category` enum('project','individual') NOT NULL DEFAULT 'project',
  `archive_id` int(30) DEFAULT NULL,
  `recipient_name` varchar(255) NOT NULL,
  `individual_awardees` text DEFAULT NULL,
  `course_id` int(30) NOT NULL,
  `citation` text DEFAULT NULL,
  `photo_path` text DEFAULT NULL,
  `date_awarded` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `date_created` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school_year` (`school_year`),
  KEY `idx_archive_id` (`archive_id`),
  KEY `idx_course_id` (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archive_list`
--

CREATE TABLE `archive_list` (
  `id` int(30) NOT NULL,
  `archive_code` varchar(100) NOT NULL,
  `course_id` int(30) NOT NULL,
  `year` year(4) NOT NULL,
  `title` text NOT NULL,
  `abstract` text NOT NULL,
  `members` text NOT NULL,
  `keywords` text DEFAULT NULL,
  `banner_path` text DEFAULT NULL,
  `document_path` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_deleted` datetime DEFAULT NULL,
  `facilitator_id` int(30) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `click_counter` int(11) DEFAULT 0,
  `resubmit_status` tinyint(1) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `archive_list`
--

INSERT INTO `archive_list` (`id`, `archive_code`, `course_id`, `year`, `title`, `abstract`, `members`, `keywords`, `banner_path`, `document_path`, `status`, `facilitator_id`, `date_created`, `date_updated`, `click_counter`, `resubmit_status`, `last_updated`) VALUES
(56, '2025030001', 3, '2022', 'Pharmacare Web-Based Pharmacy Management System', '&lt;p style=&quot;&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254); color: rgb(0, 0, 0); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Today, technology is now a very integral part of day-to-day life for each and every one of us. The access to educations, medicine, industry, transportation etc. has become convenience and efficiently provided by technology.&lt;/span&gt;&lt;/div&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254);&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Now, In our society all over the world technology is the most important advancement, a necessity in bringing about progress as we move along in this computerized world. These changes in effect make man&#039;s life easier and more convenient. As the time passes modernization in every transaction became more popular as it reaches even the small organizations like Barangay.\r\n\r\n     The use of technology in the business industry has become an emergent need. Because of technology, a lot of burden has been lifted up from our shoulders and we have more time and energy to do what we want to.\r\n\r\n     Throughout the years, Dimapilis Pharmacy located at Poblacion, Mansalay, Oriental Mindoro is using manual process for products in order to buy, audit, and other related works. The pharmacists work in difficult situation because of some reasons. The method of arrangement of products on the shelf is not sufficient.\r\n\r\n     PharmaCare: Web-Based Pharmacy Management System will use to replace manual based system to computerize system.\r\n\r\n     It provides functions on minimize human errors in calculations, facilitate accessibility of products information, supplier information and information among staff and providing products movement in pharmacy.\r\n\r\n&lt;div style=&quot;text-align: justify;&quot;&gt;     In the development of the system in the development of the system the Software Development Life Cycle (SDLC) way applied and implemented, the whole process of software development is divided in different phases namely requirement, system design, implementation, integration and testing, deployment of the system and maintenances. The system was evaluated through the ISO 9216 criteria such as functionally, reliability, usability and maintainability.&lt;/div&gt;&lt;/span&gt;&lt;/font&gt;&lt;/span&gt;&lt;/p&gt;', 'Herman R. Agustin Jr., Ronelyn L. Visca, Kurt Russele T. Aguirre', 'Technology, Pharmacare, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 10:56:25', '2025-03-01 11:34:42', 0, 0, '2025-03-01 03:34:42'),
(57, '2025030002', 3, '2023', 'Barangay Dangay Information System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254); color: rgb(0, 0, 0); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     The rapid growth of technology has contributed a lot to the continuous progress of all classes of industry. However, some sectors today seem to be left behind In adapting the use of different methods to allow progress on their part.&lt;/span&gt;&lt;/div&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254);&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Nowadays, it is important to be one step ahead, to be able to cope up with the benefits of technology. Having a computerized system is a big use for the Barangay, to lessen the time for a certain operation that if done manually can consume so much time and effort. And also if the secretary is not around or having emergencies, it would be great if the Barangay has a system. It can also decrease hassle in workplace and provide accurate and fast result that every barangay needs. Almost all of Barangay todays have their personal computer sels, they use it by printing certificates, local documentations, and other printing purposes. They don&#039;t use it for system where they can put all the information needed and a system where they can monitor all the residence information, certificates, and other records.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/div&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Barangay Dangay Information System is the combination of the software and hardware infrastructure and a well-trained personnel to manage, disseminates data or information. Collection of data that are organize and stored to create an information that can be used into future use. A Barangay Dangay Information System is one of the product of the technology, it&#039;s helps the organization to cope with the technology we have. We can say that technology makes our lives the best and easy way of living, making a process to be done in our desired time, helping us to avoid time consuming transactions and keeping important files in an accessible system. It helps them to manage the records within the barangay through the computer with ease and comfort to accomplish their task on time and with fewer workforce.\r\n\r\n&lt;/span&gt;&lt;div style=&quot;font-size: 14px; white-space-collapse: preserve; text-align: justify;&quot;&gt;     Barangay Dangay Information System consists of personal attributes. These are the residence name, sex, date of birth, district of residence, nationality, voter status, household number. The study aims to develop a system that will tabulate the official count of population, summary of crimes in barangay.&lt;/div&gt;&lt;/font&gt;&lt;/span&gt;&lt;/p&gt;', 'Ade V. Denzel, Kim T. Villaruel, Lander R. Bautista, Rushelle A. Dela Rosa', 'Technology, Barangay Dangay Information System, SDLC , ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:00:29', '2025-03-01 11:34:37', 0, 0, '2025-03-01 03:34:37'),
(58, '2025030003', 3, '2023', 'Barangay Victoria Information System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254); color: rgb(0, 0, 0); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;      In today&#039;s world, where computers and technology are critical, communication is an integral part of our lives. People all over the world use technology, but most barangays still rely on paper records. However, they are aware that their barangay population is increasing day by day. In the past, it was easy to use paper because there were fewer residents, and easier to manage them. it was&lt;/span&gt;&lt;/div&gt;&lt;span style=&quot;background-color: rgb(252, 252, 254);&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Technology has become a significant help in our daily lives. However, some sectors have been left behind in adapting to it in their businesses or work In a bar due to the technological generation gap. In arangay, there are usually many doc ocumented papers being stored and created on pieces of paper that occupy large spaces and take longer to create due to being manually gm handwritten. Additi tionally, there is a greater risk of these records being lost due to misplacement or natural disasters, and data is hard to backup or create copies because it is written man manually. This is millennials come in, having more knowledge in newer technologies than the where accessing&lt;/span&gt;&lt;/div&gt;&lt;/font&gt;&lt;/span&gt;&lt;/p&gt;', 'Relda G. Rena, Shella F. Galario, Emelio B. Geronimo', 'Technology, Barangay Victoria Information System, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:03:36', '2025-03-01 11:34:28', 0, 0, '2025-03-01 03:34:28'),
(59, '2025030004', 3, '2023', 'BARANGAY HEALTH CLUSTERING SYSTEM', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Technology is rapidly advancing and has become an integral part of our daily lives, making tasks easier and even allowing us to manage our daily routines from remote locations. Now, in our society all over the world technology is the most important advancement, a necessity in bringing in bringing about progress as we move along in this computerized world. These changes effect in man&#039;s life easier and more convenient.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;    The Software Development Life Cycle (SDLC) was employed in the development of the Barangay Health Clustering System, which is divided into different phases, including requirements analysis, system and software design, testing, implementation, operation, and maintenance. The system&#039;s functionality, rellability, usability, and maintainability were assessed using ISO 9216 criteria.&lt;/span&gt;&lt;/div&gt;&lt;/font&gt;&lt;/p&gt;&lt;div style=&quot;text-align: justify; &quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve; background-color: rgb(240, 240, 240);&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/div&gt;', 'Joshua G. Reyes, Joren M. Samonte, Margil S. Calambas, Mary Rose M. Silanga', 'Technology, Health Clustering, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:07:03', '2025-03-01 11:34:33', 0, 0, '2025-03-01 03:34:33'),
(60, '2025030005', 3, '2024', 'EquipTrack: An Android-Based Solution for Equipment Information Management', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(0, 0, 0); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Technology is advancing at an unparalleled rate in the modern era, and innovation is driving social changes. Every aspect of daily life is automated, which facilitates efficiency and streamlines chores. With how easily they fit into our daily lives, mobile devices have become essential tools for both remote work and business. However, maintaining these devices; optimal functioning and monitoring them present difficulties, calling for a change to more effective management systems. Presenting EquipTrack: An Android-based solution for Equipment Information Management.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#000000&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#000000&quot; style=&quot;font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     EquipTrack improves workflow productivity by enabling real-time data monitoring and analysis through the use of mobile technologies. Equipment managers are able to improve decision-making, minimize downtime, and streamline operations by centralizing equipment data. EquipTrack provides a safe, paperless environment for asset management and documentation by utilizing Firebase. The goals, reach, and importance of EquipTrack are discussed in this paper, with a focus on how it might transform equipment management procedures, especially for small and medium-sized businesses. It also emphasizes how important the study is to the advancement of technology and the promotion of further research in this area.\r\n\r\n&lt;div style=&quot;text-align: justify;&quot;&gt;     The Software Development Life Cycle (SDLC) was used and implemented in the development of EquipTrack: An Andoid-based Solution for Equipment Information Management System. The entire software development process is divided into different phases, namely, requirement analysis, system and software design, testing, implementation, operation, and maintainability, which we&#039;re all evaluated using ISO 9216 criteria. The findings reveal that the system adapts to its requirements as long as the respondents agree on the evaluation sheets&#039; criteria.&lt;/div&gt;&lt;/font&gt;&lt;/p&gt;', 'Joshua Patrick R. Arsaga, Lishu S. Balmores, Ronel L. Visca', 'Equipment, EquipTrack, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:09:35', '2025-03-01 11:34:19', 0, 0, '2025-03-01 03:34:19'),
(61, '2025030006', 3, '2024', 'Roxas Water Billing System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &quot;Segoe UI Historic&quot;, &quot;Segoe UI&quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Water is essential for sustaining human life and well-being. However, access to water is not universal, making water utility providers critical. The Roxas Water District is crucial for certain areas in Roxas that lack adequate water supplies, particularly for residents in Odiong, Paclasan, and Bagumbayan.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     The current reliance on manual computing within the organization often leads to suboptimal performance, including issues such as inaccurate readings and delayed billing processes. Manual procedures are prone to errors and data inconsistencies. This research aims to develop a locally operated web application using PHP to assist the Roxas Water District in managing various tasks. The system utilizes lightweight technologies like PHP and HTML to ensure cost-effective integration and accessibility for small organizations. However, the system does not include online payment capabilities, which requires further investigation. The developed system features three user roles: admin, cashier, and meter reader. These roles are responsible for managing client data, processing payments and billing, and encoding reading data from client water meters.\r\n\r\n&lt;div style=&quot;text-align: justify;&quot;&gt;     The results indicate that the developed system conformed to the ISO 9126 Software Quality. It is functional, efficient, reliable, usable, and maintainable, suggesting it could significantly streamline and improve existing processes at the Roxas Water District.&lt;/div&gt;&lt;/span&gt;&lt;/font&gt;&lt;/p&gt;', 'Jeffrey James M. Paner, Anthony C. Galang, Rogene G. Vito', 'Water, Manual Processing , System, Streamlining, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:13:47', '2025-03-01 11:34:14', 0, 0, '2025-03-01 03:34:14'),
(62, '2025030007', 3, '2022', 'Clarc E-rollment System for Freshmen', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Nowadays, technology is on the rise, and it has opened up a new chapter in technological advancements, allowing technology to become an everyday part of life. Technologies make life easier for everyone, allowing them to live happy lives. Workplaces, homes, and even our own campus are all populated by technology. As a result, with the help of technology, the researchers proposed to develop a system for enrolling students. It was created to register new students and reduce everyone&#039;s effort.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;      The Software Development Life Cycle (SLDC) was used and implemented in the development of Clarc E-rollment System for Freshmen. The entire software development process is divided into different phases, namely Requirements Analysis, System and Software Design, Testing, Implementation, Operation, and Maintenance. Functionality, reliability, usability, and maintainability were all evaluated using ISO 9216 criteria. The findings revealed that the system adapts to its requirements as long as the respondents agree on the evaluation sheets&#039; criteria.&lt;/span&gt;&lt;/div&gt;&lt;/font&gt;&lt;/p&gt;', 'John Alrey G. Tudla, Debbie D. Gadon , Princess Dyan M. Oracion', 'Technology, E-rollment, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:20:58', '2025-03-01 11:34:46', 0, 0, '2025-03-01 03:34:46'),
(63, '2025030008', 3, '2023', 'St. Marie Dentacare Management System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     The aim of the St. Marie DentaCare Management System is to automate the existing manual system with the help of computer equipment and complete computer software and satisfy your needs so that your valuable data/information can be stored for a long period of time with easy access and handling. In the same time. The necessary software and hardware is readily available and easy to use.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;     This can help the user focus on other activities instead of keeping records. In this way, it will help organizations better make use of resources. The organization can maintain records without redundant entries. That means you don&#039;t have to be distracted by irrelevant information and still make it to the top.\r\n\r\n&lt;div style=&quot;text-align: justify;&quot;&gt;   The aim is to automate the existing manual system using computer equipment and comprehensive computer software to meet the needs of the business. Your valuable data/information can be stored for a long period of time with easy access and manipulation. The project describes how to manage to achieve good performance and better customer service.&lt;/div&gt;&lt;/span&gt;&lt;/font&gt;&lt;/p&gt;', 'Arjohn T. Limos, Bryan C. De Torres, Analyn G. Andal, Cristylle Ann A. Mendoza', 'Dental, Computerized Dental Clinic Management System, Dental Clinic, Dental services', NULL, NULL, 1, 7, '2025-03-01 11:24:24', '2025-03-01 11:34:24', 0, 0, '2025-03-01 03:34:24'),
(64, '2025030009', 3, '2019', 'Aklatroniko: A Library Kiosk Management System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;     Technology has a systematic and organized way of keeping data records, computing numbers, and accomplishing lot of reports. The Clarendon College library staff is using manual process for borrowing of books, returning of books and generate reports. Therefore, the researchers proposed to improve the procedures of the Clarendon College Library, from manually operated into Aklatroniko: A Library Kiosk Management System. The project was develop to help the library staff to maintain and organized the records of the books in the library. It will be designed through visual studio 2010 and MySQL server for the database.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;       In the development of the system the Software Development Life Cycle (SLDC) was applied and implemented, SLDC was composed of phases that were deemed accurate for the development of the system. Development process moves from requirement analysis, system design, implementation, integration and testing, deployment of the system and maintenance of the system. The system was evaluated through the ISO 9216 criteria such as functionality, efficiency, reliability, usability and maintainability.&lt;/span&gt;&lt;/div&gt;&lt;/font&gt;&lt;/p&gt;', 'Roderick F. Mayo, Elaija Mae V. Manalo, John Kervin A. Patalen', 'Technology, Aklatroniko, SDLC, ISO9126', NULL, NULL, 1, 7, '2025-03-01 11:30:43', '2025-03-02 23:03:24', 0, 0, '2025-03-02 15:03:24'),
(65, '2025030010', 14, '2022', 'Encountered Challenges of Small-Scale Businesses at Cantil, Roxas in the Midst if High Inflation Rate', '&lt;p&gt;&amp;nbsp; &amp;nbsp; &amp;nbsp;This study sought to discover the encountered challenges of small-scale businesses in the midst of high inflation rate. The problem they experienced while operating their business, as well as the solutions they recommended, were also looked into. From the findings, the researchers developed a conceptual framework that may be help to the owners. The research was carried out qualitatively, particularly the phenomenology approach. Interview was employed to verify the findings derive from the respondents&#039; replies as reflected in the questionere. Replies were based on the experience they had as the owner of smalls scale business. Findings revealed that the respondents encountered a lot of challenges while running their business in the midst of high inflation rate. They adjusted and experience difficulties in budgeting their capital. They had to adjust in their daily operation. The respondents utilized strategies to cope high inflation.&amp;nbsp;&lt;/p&gt;', 'Firide Jhon Y. Custodio, Ronaldo M. Cajilig, Jr., John Michael D. Clemente', '', NULL, NULL, 1, 15, '2025-03-01 12:05:55', '2025-03-02 22:50:58', 0, 0, '2025-03-02 14:50:58'),
(66, '2025030011', 14, '2022', 'Employees\' Job Performance and Management Success of Selected Restaurant Industries in Roxas, Oriental Mindoro', '&lt;p style=&quot;text-align: justify; &quot;&gt;&amp;nbsp; &amp;nbsp; &amp;nbsp;This study is conducted to determine the extent of the relationship between employees&#039; job performance and management success. This study was conducted timely due to the fact that restaurant industries are continuously rising this day. Restaurant industries would be able to assess their employees&#039; performance and the level of their management success and as to management success.&lt;/p&gt;&lt;p style=&quot;text-align: justify; &quot;&gt;&amp;nbsp; &amp;nbsp; &amp;nbsp;Questionnaires were distributed to thirty (30) selected employees who are part of restaurant industries in Roxas, Oriental Mindoro. The researcher used pearson&#039;s r to test the reliability of the questionnaires. The data collected using Pearson&#039; revealed that the instrument used is very reliable.&lt;/p&gt;', 'Rose Jane F. Espa&ntilde;ola', '', NULL, NULL, 1, 15, '2025-03-01 12:13:41', '2025-03-02 22:51:06', 0, 0, '2025-03-02 14:51:06'),
(67, '2025030012', 3, '2019', 'EasyCard: Automated Payment System', '&lt;p&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;color: rgb(8, 8, 9); font-family: &amp;quot;Segoe UI Historic&amp;quot;, &amp;quot;Segoe UI&amp;quot;, Helvetica, Arial, sans-serif; font-size: 14px; white-space-collapse: preserve;&quot;&gt;      Technology has become one of the most important part in our society and in our lives. It has impacted all sectors of the society and helped to increase efficiency and effectiveness. The researchers improved the traditional food ordering and purchasing process into EasyCard: Automated Payment System that was developed to provide cashless transaction and help the canteen increase efficiency. The system is about the automation of the food ordering process by incorporating the use of barcodes, a RFID card and the database.&lt;/span&gt;&lt;/div&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;&lt;br&gt;&lt;/span&gt;&lt;/font&gt;&lt;/div&gt;&lt;font color=&quot;#080809&quot; face=&quot;Segoe UI Historic, Segoe UI, Helvetica, Arial, sans-serif&quot;&gt;&lt;div style=&quot;text-align: justify;&quot;&gt;&lt;span style=&quot;font-size: 14px; white-space-collapse: preserve;&quot;&gt;       In this project, waterfall model was used in developing the system describes the stages requirements gathering and analysis, system designing, implementation, testing, deployment and maintenance. During the evaluation, 30 respondents were given evaluation sheets to rate the system. Overall, the system was determined to be compliant with the ISO 9126 Software Quality Standards based from the overall weighted mean which is 4.54 and average mean presented in each categories show as follows: Functionality = 4.64, Reliability 4.51, Usability 4.50 and Maintainability = 4.52.&lt;/span&gt;&lt;/div&gt;&lt;/font&gt;&lt;/p&gt;', 'Khista Ni&ntilde;a C. Iyo, Lady Lyn A. Ortega, Keziah T. Yumul', 'RFID, Easycard, Waterfall, ISO9126', NULL, NULL, 1, 7, '2025-03-02 22:55:47', '2025-03-02 23:03:19', 0, 0, '2025-03-02 15:03:19');

-- --------------------------------------------------------

--
-- Table structure for table `course_list`
--

CREATE TABLE `course_list` (
  `id` int(30) NOT NULL,
  `department_id` int(30) DEFAULT NULL,
  `name` text NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_list`
--

INSERT INTO `course_list` (`id`, `department_id`, `name`, `description`, `status`, `views`, `date_created`, `date_updated`) VALUES
(3, 1, 'BSIS', 'Bachelor of Science in Information System', 1, 0, '2021-12-07 10:12:50', '2024-09-25 23:50:36'),
(4, 4, 'BSA', 'Bachelor of Science in Accountancy', 1, 0, '2021-12-07 10:13:10', '2024-09-25 23:50:57'),
(5, 2, 'BEED', 'Bachelor of Elementary Education', 1, 0, '2021-12-07 10:14:05', '2024-09-25 23:51:23'),
(10, 2, 'BSED - Mathematics', 'Bachelor of Secondary Education Major in Mathematics', 1, 0, '2024-09-25 23:51:44', NULL),
(11, 2, 'BSED - Filipino', 'Bachelor of Secondary Education Major in Filipino', 1, 0, '2024-09-25 23:52:06', NULL),
(12, 2, 'BSED - English', 'Bachelor of Secondary Education Major in English', 1, 0, '2024-09-25 23:52:27', NULL),
(13, 2, 'BCAED', 'Bachelor of Culture and Arts Education', 1, 0, '2024-09-25 23:52:41', NULL),
(14, 4, 'BSBA - OM', 'Bachelor of Science in Business Administration Major in Operations Management', 1, 0, '2024-09-25 23:53:07', NULL),
(15, 4, 'BSBA - FM', 'Bachelor of Science in Business Administration Major in Financial Management', 1, 0, '2024-09-25 23:53:20', NULL),
(16, 4, 'BSTM', 'Bachelor of Science in Tourism Management', 1, 0, '2024-09-25 23:53:39', NULL),
(17, 3, 'BMMA', 'Bachelor of Multimedia Arts', 1, 0, '2024-09-25 23:54:00', '2024-11-16 22:01:55'),
(18, 4, 'BS Travel Management', 'Bachelor of Science in Travel Management', 1, 0, '2025-03-01 12:21:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `department_list`
--

CREATE TABLE `department_list` (
  `id` int(30) NOT NULL,
  `name` text NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department_list`
--

INSERT INTO `department_list` (`id`, `name`, `description`, `status`, `views`, `date_created`, `date_updated`) VALUES
(1, 'Department of Information Systems', 'Bachelor of Science in Information System', 1, 0, '2021-12-07 09:28:16', '2025-02-27 16:21:05'),
(2, 'Department of Education', 'BCAED | 	BEED | BSED - English | BSED - Filipino | BSED - Mathematics', 1, 0, '2021-12-07 09:28:33', '2025-02-27 16:19:38'),
(3, 'Department of Multimedia Arts', 'Bachelor of Multimedia Arts', 1, 0, '2021-12-07 09:34:11', '2025-02-27 16:22:51'),
(4, 'Department of Business Management and Accountancy', 'BSA  | BSBA - FM | BSBA - OM | BSTM', 1, 0, '2021-12-07 09:34:55', '2025-02-27 16:22:40');

-- --------------------------------------------------------

--
-- Table structure for table `facilitator_list`
--

CREATE TABLE `facilitator_list` (
  `id` int(30) NOT NULL,
  `firstname` text NOT NULL,
  `middlename` text NOT NULL,
  `lastname` text NOT NULL,
  `department_id` int(30) NOT NULL,
  `course_id` int(30) NOT NULL,
  `email` text NOT NULL,
  `password` text NOT NULL,
  `gender` varchar(50) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `avatar` text NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facilitator_list`
--

INSERT INTO `facilitator_list` (`id`, `firstname`, `middlename`, `lastname`, `department_id`, `course_id`, `email`, `password`, `gender`, `status`, `avatar`, `date_created`, `date_updated`) VALUES
(7, 'Roderick', 'F.', 'Mayo', 1, 3, 'bsis@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:30:09', '2024-11-06 07:47:39'),
(8, 'Jamie ', '', 'Lee', 4, 4, 'bsa@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:31:50', '2024-11-06 08:30:31'),
(9, 'Casey ', '', 'Brown', 2, 5, 'beed@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:36:31', '2024-11-06 08:30:22'),
(11, 'Jordan ', '', 'Smith', 2, 10, 'bsedmath@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:40:30', '2024-11-06 08:39:05'),
(12, 'Pat ', '', 'Santos', 2, 11, 'bsedfilipino@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:41:06', '2024-11-06 08:42:34'),
(13, 'Taylor', '', 'Cruz', 2, 12, 'bsedenglish@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:41:45', '2024-11-06 08:45:52'),
(14, 'Morgan ', '', 'Diaz', 2, 13, 'bcaed@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:42:14', '2024-11-06 13:13:34'),
(15, 'Riley ', '', 'West', 4, 14, 'bsbamanom@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Female', 0, '', '2024-11-06 07:43:12', '2025-03-06 14:50:25'),
(16, 'Avery ', '', 'Kim', 4, 15, 'bsbamanfm@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:43:58', '2024-11-06 13:13:40'),
(17, 'Skyler ', '', 'Reyes', 4, 16, 'bstm@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Female', 1, '', '2024-11-06 07:44:38', '2024-11-06 13:13:47'),
(18, 'Jordan ', '', 'Lee', 3, 17, 'bma@clarc.com', '046d47672cf6212d201d6e8b0c191e73', 'Male', 1, '', '2024-11-06 07:45:27', '2024-11-06 13:13:43'),
(21, 'Akari', '', 'Knox', 1, 3, 'sample@clarc.com', '7dc8a5e8f91bf7301c5f7a564eb814ac', 'Female', 0, '', '2024-12-10 18:26:22', NULL),
(22, 'BS ', '', 'TM', 4, 18, 'BSTM1@clarc.com', '99c03ecc7e71b47ba903c327c8ce58e2', 'Male', 1, '', '2025-03-01 12:22:25', '2025-03-01 12:24:28'),
(23, 'Cyrel ', '', 'Coching', 4, 18, 'cycy@clarc.com', 'a42ec60c028e8e6e23ba665bdee11650', 'Female', 1, '', '2025-03-06 14:37:35', '2025-03-06 14:47:41');

-- --------------------------------------------------------

--
-- Table structure for table `master_list`
--

CREATE TABLE `master_list` (
  `id` int(11) NOT NULL,
  `student_number` varchar(50) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `lastname` varchar(100) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `course` varchar(100) NOT NULL,
  `year` int(11) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `master_list`
--

INSERT INTO `master_list` (`id`, `student_number`, `firstname`, `middle_name`, `lastname`, `birthdate`, `password`, `course`, `year`, `status`, `date_created`) VALUES
(3, 'IS001G21', 'Trisha', 'Dionisio', 'Abarracoso', '2002-06-06', '$2y$10$kx3cu9fZu1m6.p0GybT2hu6ljPr0Qa77XH6TmWJXIuZhGxBtGQkc2', 'BSIS', 2021, 1, '2025-02-20 08:46:22'),
(8, 'IS001B21', 'Shaun ', 'Smith', 'BSIS', '0000-00-00', '', '', 0, 0, '2025-02-22 19:13:02'),
(9, 'IS001Z21', 'Akari ', 'Knox', 'BSIS', '0000-00-00', '', '', 0, 0, '2025-02-22 19:13:02');

-- --------------------------------------------------------

--
-- Table structure for table `request_archive_changes`
--

CREATE TABLE `request_archive_changes` (
  `id` int(30) NOT NULL,
  `archive_id` int(30) NOT NULL,
  `title` varchar(255) NOT NULL,
  `facilitator_id` int(30) NOT NULL,
  `action_type` enum('edit','delete') NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `response` text DEFAULT NULL,
  `request_date` datetime DEFAULT current_timestamp(),
  `response_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_archive_changes`
--

INSERT INTO `request_archive_changes` (`id`, `archive_id`, `title`, `facilitator_id`, `action_type`, `reason`, `status`, `response`, `request_date`, `response_date`) VALUES
(48, 61, 'Roxas Water Billing System', 7, 'edit', 'ISO 9126', 'approved', 'Approved by Admin', '2025-03-01 11:17:15', '2025-03-01 11:31:43');

-- --------------------------------------------------------

--
-- Table structure for table `system_info`
--

CREATE TABLE `system_info` (
  `id` int(30) NOT NULL,
  `meta_field` text NOT NULL,
  `meta_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_info`
--

INSERT INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Virtual Vault Nexus'),
(6, 'short_name', 'VVN OTCAS'),
(11, 'logo', 'uploads/logo.png'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/cover.png'),
(15, 'content', 'Array'),
(16, 'email', 'vvn@mail.com'),
(17, 'contact', '(+63) 987 654 3210'),
(18, 'from_time', '11:00'),
(19, 'to_time', '21:30'),
(20, 'address', 'Under the Tree, Here Street, There City, Anywhere 1014');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','facilitator','student','evaluator') NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') DEFAULT 'active',
  `firstname` varchar(250) DEFAULT NULL,
  `middlename` varchar(250) DEFAULT NULL,
  `lastname` varchar(250) DEFAULT NULL,
  `type` tinyint(1) DEFAULT 1,
  `avatar` text DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `status`, `firstname`, `middlename`, `lastname`, `type`, `avatar`, `last_login`) VALUES
(1, 'admin', '$2y$10$8L9ONyH49SMEaomGIVyNY.oXOQorwv33iGYlIezja4D/OdYl8oZPW', 'admin', 'active', 'System', '', 'Administrator', 1, NULL, NULL),
(2, 'evaluator', '$2y$10$iB8B8Jb/6v9tkoa82l5SsOIquYZCqquhaS5ya9LYJj.bC/sYZVYfK', 'evaluator', 'active', 'Evaluator', '', 'sample', 2, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `archive_list`
--
ALTER TABLE `archive_list`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `facilitator_id` (`facilitator_id`);

--
-- Indexes for table `course_list`
--
ALTER TABLE `course_list`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `department_list`
--
ALTER TABLE `department_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `facilitator_list`
--
ALTER TABLE `facilitator_list`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`) USING HASH,
  ADD KEY `department_id` (`department_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `master_list`
--
ALTER TABLE `master_list`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_number` (`student_number`);

--
-- Indexes for table `request_archive_changes`
--
ALTER TABLE `request_archive_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archive_id` (`archive_id`),
  ADD KEY `facilitator_id` (`facilitator_id`);

--
-- Indexes for table `system_info`
--
ALTER TABLE `system_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `archive_list`
--
ALTER TABLE `archive_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `course_list`
--
ALTER TABLE `course_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `department_list`
--
ALTER TABLE `department_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `facilitator_list`
--
ALTER TABLE `facilitator_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `master_list`
--
ALTER TABLE `master_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `request_archive_changes`
--
ALTER TABLE `request_archive_changes`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `system_info`
--
ALTER TABLE `system_info`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `archive_list`
--
ALTER TABLE `archive_list`
  ADD CONSTRAINT `archive_list_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `course_list` (`id`),
  ADD CONSTRAINT `archive_list_ibfk_2` FOREIGN KEY (`facilitator_id`) REFERENCES `facilitator_list` (`id`);

--
-- Constraints for table `course_list`
--
ALTER TABLE `course_list`
  ADD CONSTRAINT `course_list_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `department_list` (`id`);

--
-- Constraints for table `request_archive_changes`
--
ALTER TABLE `request_archive_changes`
  ADD CONSTRAINT `request_archive_changes_ibfk_1` FOREIGN KEY (`archive_id`) REFERENCES `archive_list` (`id`),
  ADD CONSTRAINT `request_archive_changes_ibfk_2` FOREIGN KEY (`facilitator_id`) REFERENCES `facilitator_list` (`id`);

DELIMITER $$
--
-- Events
--
CREATE DEFINER=`root`@`localhost` EVENT `update_status_event` ON SCHEDULE EVERY 1 DAY STARTS '2025-03-02 23:08:56' ON COMPLETION NOT PRESERVE ENABLE DO BEGIN
    UPDATE archive_list
    SET status = 2
    WHERE status = 1 AND date_created <= NOW() - INTERVAL 5 YEAR;
END$$

DELIMITER ;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
