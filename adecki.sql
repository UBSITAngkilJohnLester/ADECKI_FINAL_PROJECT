-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 08:46 AM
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
-- Database: `adecki`
--

-- --------------------------------------------------------

--
-- Table structure for table `developer`
--

CREATE TABLE `developer` (
  `DeveloperID` int(11) NOT NULL,
  `DeveloperName` varchar(50) NOT NULL,
  `Password` char(60) NOT NULL,
  `DeveloperStudio` varchar(30) NOT NULL,
  `GameEngine` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `developer`
--

INSERT INTO `developer` (`DeveloperID`, `DeveloperName`, `Password`, `DeveloperStudio`, `GameEngine`) VALUES
(6, 'Lester', '$2y$10$WLX31CPvenBLdnp90qGHF.ImN6imOk8lbC5ALRIZ659Vn6VVovtw6', 'Big Bux', 'Godot'),
(7, 'Test Developer', '$2y$10$KE7PoA2b1u8L9eCRPj78R.Pd9aEoKXoQtsQbiLsekva6vkYLND3eW', 'Test Studios', 'Godot');

-- --------------------------------------------------------

--
-- Table structure for table `game`
--

CREATE TABLE `game` (
  `GameID` int(11) NOT NULL,
  `GameTitle` varchar(50) NOT NULL,
  `Genre` enum('Adventure','Action','Metroid','RPG','Racing','Strategy','Sim','Horror','Puzzle','Sports') NOT NULL,
  `DateReleased` date NOT NULL,
  `Platform` enum('PC','Xbox','PlayStation','Handheld Game Console','Mobile') NOT NULL,
  `DeveloperID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `game`
--

INSERT INTO `game` (`GameID`, `GameTitle`, `Genre`, `DateReleased`, `Platform`, `DeveloperID`) VALUES
(1246, 'Watcher 4', 'Action', '2026-12-07', 'Xbox', 7),
(1247, 'BTA 6', 'Action', '2026-12-07', 'PlayStation', 7),
(1248, 'The Legend of Link', 'Adventure', '2026-12-07', 'Handheld Game Console', 7);

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `reviewID` int(11) NOT NULL,
  `rating` tinyint(10) NOT NULL,
  `feedback` text NOT NULL,
  `playtime` time NOT NULL,
  `GameID` int(11) NOT NULL,
  `TesterID` int(11) NOT NULL,
  `Bugreport` text NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`reviewID`, `rating`, `feedback`, `playtime`, `GameID`, `TesterID`, `Bugreport`, `CreatedAt`) VALUES
(8, 5, 'it was good', '10:20:30', 1246, 5, '', '2026-12-07 21:39:59');

-- --------------------------------------------------------

--
-- Table structure for table `tester`
--

CREATE TABLE `tester` (
  `TesterID` int(11) NOT NULL,
  `TesterUsername` char(100) NOT NULL,
  `Password` char(60) NOT NULL,
  `Gender` char(1) NOT NULL,
  `Playtime` int(11) NOT NULL,
  `Age` tinyint(3) NOT NULL,
  `GenrePreferences` enum('Adventure','Action','Metroid','RPG','Racing','Strategy','Sim','Horror','Puzzle','Sports') NOT NULL
) ;

--
-- Dumping data for table `tester`
--

INSERT INTO `tester` (`TesterID`, `TesterUsername`, `Password`, `Gender`, `Playtime`, `Age`, `GenrePreferences`) VALUES
(5, 'Play Tester', '$2y$10$PIgiDnRj7E1ZiGEwxfdE0OOGpy.Un3S.vL1xcQ1/LtTGMyjQMFZu.', 'M', 130, 19, 'Metroid');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `developer`
--
ALTER TABLE `developer`
  ADD PRIMARY KEY (`DeveloperID`),
  ADD UNIQUE KEY `uq_developer_name` (`DeveloperName`);

--
-- Indexes for table `game`
--
ALTER TABLE `game`
  ADD PRIMARY KEY (`GameID`),
  ADD KEY `DeveloperID` (`DeveloperID`),
  ADD KEY `idx_game_title` (`GameTitle`),
  ADD KEY `idx_game_genre_platform` (`Genre`,`Platform`),
  ADD KEY `idx_game_released` (`DateReleased`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`reviewID`),
  ADD KEY `TesterID` (`TesterID`),
  ADD KEY `idx_review_rating` (`rating`),
  ADD KEY `idx_review_game_rating` (`GameID`,`rating`);

--
-- Indexes for table `tester`
--
ALTER TABLE `tester`
  ADD PRIMARY KEY (`TesterID`),
  ADD UNIQUE KEY `uq_tester_username` (`TesterUsername`),
  ADD KEY `idx_tester_genre` (`GenrePreferences`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `developer`
--
ALTER TABLE `developer`
  MODIFY `DeveloperID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `game`
--
ALTER TABLE `game`
  MODIFY `GameID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1250;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `reviewID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tester`
--
ALTER TABLE `tester`
  MODIFY `TesterID` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `game`
--
ALTER TABLE `game`
  ADD CONSTRAINT `game_ibfk_1` FOREIGN KEY (`DeveloperID`) REFERENCES `developer` (`DeveloperID`) ON UPDATE CASCADE;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`TesterID`) REFERENCES `tester` (`TesterID`) ON UPDATE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`GameID`) REFERENCES `game` (`GameID`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
