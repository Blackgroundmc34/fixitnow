-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 08, 2025 at 04:40 PM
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
-- Database: `fixitnow_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appsettings`
--

CREATE TABLE `appsettings` (
  `SettingID` int(11) NOT NULL,
  `SettingName` varchar(100) NOT NULL,
  `SettingValue` text DEFAULT NULL,
  `LastUpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appsettings`
--

INSERT INTO `appsettings` (`SettingID`, `SettingName`, `SettingValue`, `LastUpdatedAt`) VALUES
(1, 'site_name', 'FixItNow - Fault Reporting System', '2025-05-07 13:44:36'),
(2, 'maintenance_mode', '0', '2025-05-07 13:44:36'),
(3, 'default_items_per_page', '10', '2025-05-07 13:44:36'),
(4, 'default_new_user_role', 'student', '2025-05-07 13:44:36');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `AssignmentID` int(11) NOT NULL,
  `FaultID` int(11) NOT NULL,
  `TechnicianUserID` int(11) NOT NULL,
  `AssignedDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `ExpectedCompletionDate` date DEFAULT NULL,
  `ActualCompletionDate` date DEFAULT NULL,
  `TechnicianNotes` text DEFAULT NULL,
  `Status` enum('Pending','Accepted','In Progress','Completed','Rejected') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`AssignmentID`, `FaultID`, `TechnicianUserID`, `AssignedDate`, `ExpectedCompletionDate`, `ActualCompletionDate`, `TechnicianNotes`, `Status`) VALUES
(1, 1, 2, '2025-05-07 13:15:59', '2025-05-14', NULL, NULL, 'Accepted');

-- --------------------------------------------------------

--
-- Table structure for table `comments_updates`
--

CREATE TABLE `comments_updates` (
  `CommentID` int(11) NOT NULL,
  `FaultID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `CommentText` text NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faultphotos`
--

CREATE TABLE `faultphotos` (
  `PhotoID` int(11) NOT NULL,
  `FaultID` int(11) NOT NULL,
  `ImagePath` varchar(255) NOT NULL,
  `UploadedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faultphotos`
--

INSERT INTO `faultphotos` (`PhotoID`, `FaultID`, `ImagePath`, `UploadedAt`) VALUES
(1, 1, '/uploads/fault_images/fault_681b3a6a7fe4b1.33979808_R.png', '2025-05-07 10:48:10');

-- --------------------------------------------------------

--
-- Table structure for table `faults`
--

CREATE TABLE `faults` (
  `FaultID` int(11) NOT NULL,
  `ReportedByUserID` int(11) NOT NULL,
  `ReportDate` timestamp NOT NULL DEFAULT current_timestamp(),
  `Description` text NOT NULL,
  `Category` varchar(100) DEFAULT NULL,
  `Location` varchar(255) DEFAULT NULL,
  `Status` enum('Reported','Assigned','In Progress','Resolved','Closed') NOT NULL DEFAULT 'Reported',
  `Priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `LastUpdatedAt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faults`
--

INSERT INTO `faults` (`FaultID`, `ReportedByUserID`, `ReportDate`, `Description`, `Category`, `Location`, `Status`, `Priority`, `LastUpdatedAt`) VALUES
(1, 1, '2025-05-07 10:48:10', 'Room 101, Kitchen Bloack A, Bathroom 2nd Floor', 'Electrical', 'Room 101, Kitchen Bloack A, Bathroom 2nd Floor', 'Resolved', 'Medium', '2025-05-07 13:16:30');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `NotificationID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `FaultID` int(11) DEFAULT NULL,
  `Message` text NOT NULL,
  `IsRead` tinyint(1) DEFAULT 0,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `ResetID` int(11) NOT NULL,
  `UserID` int(11) NOT NULL,
  `Token` varchar(255) NOT NULL,
  `ExpiresAt` datetime NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`ResetID`, `UserID`, `Token`, `ExpiresAt`, `CreatedAt`) VALUES
(7, 1, 'ff4fd8345a44713d0225a41ed3f71996989135791b84faa4f79f6ab3d21cb0f4', '2025-05-08 12:08:15', '2025-05-08 10:08:15');

-- --------------------------------------------------------

--
-- Table structure for table `technicians`
--

CREATE TABLE `technicians` (
  `TechnicianUserID` int(11) NOT NULL,
  `Specialization` varchar(100) DEFAULT NULL,
  `IsAvailable` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `PasswordHash` varchar(255) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `FullName` varchar(100) DEFAULT NULL,
  `Role` enum('student','technician','administrator') NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `Username`, `PasswordHash`, `Email`, `FullName`, `Role`, `CreatedAt`) VALUES
(1, 'zitha', '$2y$10$anBVrBTdlC3XfuIQxNhbM.5zg2fBP1bUOZzuK3M3pP/3ZvFIRUME.', 'zithazweloj@gmail.com', 'Zwelo', 'student', '2025-05-07 10:36:14'),
(2, 'faulty', '$2y$10$RlfOki4Pfe4smkCgbN8.7OSUhQmjx7f/8hP4BPXdhLk29Qac.wWH.', 'admin.faulty@gmail.com', 'admin', 'technician', '2025-05-07 13:01:28'),
(3, 'owner', '$2y$10$mjhJRJfLUEAwQVSb6/DSH.bN0ET7GqoRdzIJR0qI9uhQ4JhkxMAwi', 'admin.owner@gmail.com', 'admin', 'administrator', '2025-05-07 13:14:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appsettings`
--
ALTER TABLE `appsettings`
  ADD PRIMARY KEY (`SettingID`),
  ADD UNIQUE KEY `SettingName` (`SettingName`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`AssignmentID`),
  ADD UNIQUE KEY `FaultID` (`FaultID`),
  ADD KEY `TechnicianUserID` (`TechnicianUserID`);

--
-- Indexes for table `comments_updates`
--
ALTER TABLE `comments_updates`
  ADD PRIMARY KEY (`CommentID`),
  ADD KEY `FaultID` (`FaultID`),
  ADD KEY `UserID` (`UserID`);

--
-- Indexes for table `faultphotos`
--
ALTER TABLE `faultphotos`
  ADD PRIMARY KEY (`PhotoID`),
  ADD KEY `FaultID` (`FaultID`);

--
-- Indexes for table `faults`
--
ALTER TABLE `faults`
  ADD PRIMARY KEY (`FaultID`),
  ADD KEY `ReportedByUserID` (`ReportedByUserID`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`NotificationID`),
  ADD KEY `UserID` (`UserID`),
  ADD KEY `FaultID` (`FaultID`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`ResetID`),
  ADD UNIQUE KEY `Token` (`Token`),
  ADD KEY `UserID` (`UserID`),
  ADD KEY `idx_token` (`Token`),
  ADD KEY `idx_expires` (`ExpiresAt`);

--
-- Indexes for table `technicians`
--
ALTER TABLE `technicians`
  ADD PRIMARY KEY (`TechnicianUserID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appsettings`
--
ALTER TABLE `appsettings`
  MODIFY `SettingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `AssignmentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `comments_updates`
--
ALTER TABLE `comments_updates`
  MODIFY `CommentID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `faultphotos`
--
ALTER TABLE `faultphotos`
  MODIFY `PhotoID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `faults`
--
ALTER TABLE `faults`
  MODIFY `FaultID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `NotificationID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `ResetID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`FaultID`) REFERENCES `faults` (`FaultID`),
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`TechnicianUserID`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `comments_updates`
--
ALTER TABLE `comments_updates`
  ADD CONSTRAINT `comments_updates_ibfk_1` FOREIGN KEY (`FaultID`) REFERENCES `faults` (`FaultID`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_updates_ibfk_2` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `faultphotos`
--
ALTER TABLE `faultphotos`
  ADD CONSTRAINT `faultphotos_ibfk_1` FOREIGN KEY (`FaultID`) REFERENCES `faults` (`FaultID`) ON DELETE CASCADE;

--
-- Constraints for table `faults`
--
ALTER TABLE `faults`
  ADD CONSTRAINT `faults_ibfk_1` FOREIGN KEY (`ReportedByUserID`) REFERENCES `users` (`UserID`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`FaultID`) REFERENCES `faults` (`FaultID`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE;

--
-- Constraints for table `technicians`
--
ALTER TABLE `technicians`
  ADD CONSTRAINT `technicians_ibfk_1` FOREIGN KEY (`TechnicianUserID`) REFERENCES `users` (`UserID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
