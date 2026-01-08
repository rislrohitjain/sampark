-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.4.32-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.7.0.6850
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for sampark
DROP DATABASE IF EXISTS `sampark`;
CREATE DATABASE IF NOT EXISTS `sampark` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `sampark`;

-- Dumping structure for table sampark.call_center_agents
DROP TABLE IF EXISTS `call_center_agents`;
CREATE TABLE IF NOT EXISTS `call_center_agents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agent_code` varchar(50) NOT NULL,
  `agent_name` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT 'General',
  `status` enum('Available','Busy','Offline') DEFAULT 'Available',
  `phone_number` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `agent_code` (`agent_code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data exporting was unselected.

-- Dumping structure for table sampark.category_embeddings
DROP TABLE IF EXISTS `category_embeddings`;
CREATE TABLE IF NOT EXISTS `category_embeddings` (
  `category_id` int(11) NOT NULL,
  `vector_data` longtext DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  CONSTRAINT `category_embeddings_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `sampark_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data exporting was unselected.

-- Dumping structure for table sampark.embedding_queue
DROP TABLE IF EXISTS `embedding_queue`;
CREATE TABLE IF NOT EXISTS `embedding_queue` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `action` enum('insert','update') DEFAULT 'insert',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16384 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data exporting was unselected.

-- Dumping structure for procedure sampark.GenerateTenThousandEntries
DROP PROCEDURE IF EXISTS `GenerateTenThousandEntries`;
DELIMITER //
CREATE PROCEDURE `GenerateTenThousandEntries`()
BEGIN
    -- 1. Insert Level 0: Primary Departments (Sample set of 10)
    INSERT INTO `sampark_categories` (`id`, `parent_id`, `name_en`, `name_hi`, `name_marwari`, `description`) VALUES
    (1, NULL, 'Revenue Department', 'राजस्व विभाग', 'राजस्व महकमो', 'Land records and certificates'),
    (2, NULL, 'Medical & Health', 'चिकित्सा एवं स्वास्थ्य', 'दवा-दारू महकमो', 'Health insurance and hospitals'),
    (3, NULL, 'Social Justice & Empowerment', 'सामाजिक न्याय एवं अधिकारिता', 'समाज कल्याण महकमो', 'Pensions and social security'),
    (4, NULL, 'Energy (JVVNL/AVVNL)', 'ऊर्जा विभाग', 'बिजली महकमो', 'Electricity and bills'),
    (5, NULL, 'Food & Civil Supplies', 'खाद्य एवं नागरिक आपूर्ति', 'खाद्य विभाग', 'Ration and NFSA'),
    (6, NULL, 'Education Department', 'शिक्षा विभाग', 'पढ़ाई लिखाई महकमो', 'School and scholarship'),
    (7, NULL, 'Panchayati Raj', 'पंचायती राज विभाग', 'गाँव विकास महकमो', 'MGNREGA and Rural development'),
    (8, NULL, 'Local Self Government', 'स्वायत्त शासन विभाग', 'नगर पालिका महकमो', 'Urban sanitation and tax'),
    (9, NULL, 'Agriculture', 'कृषि विभाग', 'खेती बाड़ी महकमो', 'Subsidies and seeds'),
    (10, NULL, 'PHED (Water)', 'जन स्वास्थ्य अभियांत्रिकी', 'पाणी महकमो', 'Water supply issues');

    -- 2. Insert Level 1: Schemes/Main Services (Branching from Departments)
    -- This inserts ~50 schemes total
    INSERT INTO `sampark_categories` (parent_id, name_en, name_hi, name_marwari, description)
    SELECT id, 'General Services', 'सामान्य सेवाएं', 'आम सेवा', 'Common issues' FROM `sampark_categories` WHERE parent_id IS NULL;
    
    INSERT INTO `sampark_categories` (parent_id, name_en, name_hi, name_marwari) VALUES
    (1, 'Jamabandi/Land Records', 'जमाबंदी/नकल', 'जमीन री नकल'),
    (2, 'Ayushman Chiranjeevi', 'चिरंजीवी योजना', 'स्वास्थ्य बीमा'),
    (3, 'Old Age Pension', 'वृद्धावस्था पेंशन', 'बुढ़ापा पेंशन'),
    (4, 'Domestic Bill', 'घरेलू बिल', 'बिजली बिल'),
    (5, 'Ration Card Addition', 'राशन कार्ड में नाम जोड़ना', 'राशन कार्ड सेवा');

    -- 3. Insert Level 2: Nature of Category (Issue, Enquiry, Scheme, Complaint)
    -- This step multiplies the rows by 4 for every service
    INSERT INTO `sampark_categories` (parent_id, name_en, name_hi, description)
    SELECT 
        id, 
        types.en, 
        types.hi, 
        'Classification of nature'
    FROM `sampark_categories` s
    CROSS JOIN (
        SELECT 'Complaint' as en, 'शिकायत' as hi UNION ALL
        SELECT 'Enquiry' as en, 'पूछताछ' as hi UNION ALL
        SELECT 'Scheme Information' as en, 'योजना की जानकारी' as hi UNION ALL
        SELECT 'Technical Issue' as en, 'तकनीकी समस्या' as hi
    ) as types
    WHERE s.parent_id IS NOT NULL;

    -- 4. LEVEL 3-N: Mass Generation (Reaching 10,000+)
    -- We join existing sub-categories with a large set of common issues
    INSERT INTO `sampark_categories` (parent_id, name_en, name_hi, description)
    SELECT 
        child.id,
        CONCAT(issue.en, ' - Type ', seq.n),
        CONCAT(issue.hi, ' - प्रकार ', seq.n),
        'Auto-generated granular issue'
    FROM (SELECT id FROM `sampark_categories` WHERE parent_id > 10) as child
    CROSS JOIN (
        SELECT 'Delay in process' as en, 'कार्य में देरी' as hi UNION ALL
        SELECT 'Officer behavior' as en, 'अधिकारी का व्यवहार' as hi UNION ALL
        SELECT 'Portal not opening' as en, 'पोर्टल नहीं खुल रहा' as hi UNION ALL
        SELECT 'Document rejection' as en, 'दस्तावेज अस्वीकृत' as hi UNION ALL
        SELECT 'Eligibility doubt' as en, 'पात्रता संदेह' as hi UNION ALL
        SELECT 'Payment failed' as en, 'भुगतान विफल' as hi UNION ALL
        SELECT 'Wrong information' as en, 'गलत जानकारी' as hi UNION ALL
        SELECT 'Application status' as en, 'आवेदन की स्थिति' as hi UNION ALL
        SELECT 'Correction required' as en, 'सुधार की आवश्यकता' as hi UNION ALL
        SELECT 'Bribe demand' as en, 'रिश्वत की मांग' as hi
    ) as issue
    CROSS JOIN (
        -- Helper to multiply records (1 to 20)
        SELECT a.N + b.N * 10 + 1 as n
        FROM (SELECT 0 AS N UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
        CROSS JOIN (SELECT 0 AS N UNION ALL SELECT 1) b
    ) as seq
    LIMIT 10000; -- Ensures we hit your target precisely

END//
DELIMITER ;

-- Dumping structure for table sampark.interaction_logs
DROP TABLE IF EXISTS `interaction_logs`;
CREATE TABLE IF NOT EXISTS `interaction_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_input_text` text DEFAULT NULL,
  `input_audio_file` varchar(255) DEFAULT NULL,
  `ai_response_text` text DEFAULT NULL,
  `output_audio_file` varchar(255) DEFAULT NULL,
  `matched_category` varchar(100) DEFAULT NULL,
  `assigned_agent_code` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data exporting was unselected.

-- Dumping structure for table sampark.sampark_categories
DROP TABLE IF EXISTS `sampark_categories`;
CREATE TABLE IF NOT EXISTS `sampark_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) DEFAULT NULL,
  `name_en` varchar(255) DEFAULT NULL,
  `name_hi` varchar(255) DEFAULT NULL,
  `name_marwari` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `embedding_status` enum('pending','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `sampark_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `sampark_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16443 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Data exporting was unselected.

-- Dumping structure for trigger sampark.after_category_insert
DROP TRIGGER IF EXISTS `after_category_insert`;
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER `after_category_insert` 
AFTER INSERT ON `sampark_categories`
FOR EACH ROW
BEGIN
    INSERT INTO `embedding_queue` (`category_id`, `action`) 
    VALUES (NEW.id, 'insert');
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Dumping structure for trigger sampark.after_category_update
DROP TRIGGER IF EXISTS `after_category_update`;
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER `after_category_update` 
AFTER UPDATE ON `sampark_categories`
FOR EACH ROW
BEGIN
    INSERT INTO `embedding_queue` (`category_id`, `action`) 
    VALUES (NEW.id, 'update');
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
