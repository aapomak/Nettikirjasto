-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Isäntä: db
-- Luontiaika: 01.12.2026 klo 06:44
-- Palvelimen versio: 8.0.46
-- PHP-versio 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Tietokanta: `Nettikirjasto_Tietokanta`
--

-- --------------------------------------------------------

--
-- Rakenne taululle `Kirjat`
--

CREATE TABLE `Kirjat` (
  `Nimi` varchar(50) NOT NULL,
  `Genre` varchar(50) NOT NULL,
  `Kirjailija` varchar(50) NOT NULL,
  `id` int NOT NULL,
  `Maara` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Kirjat`
--

INSERT INTO `Kirjat` (`Nimi`, `Genre`, `Kirjailija`, `id`, `Maara`) VALUES
('Mäentie', 'Romaani', 'Aapo Mäkinen', 1, 3),
('Matematiikan kauhut', 'Kauhu', 'Samu Posio', 2, 3),
('Harakan elämä', 'Elämäkerta', 'Kaisa Heikkinen', 3, 3),
('Suomen historia', 'Historia', 'Mustafa Omar', 4, 3),
('Geometricaalinen syöksy', 'Roomani', 'Joe Metri Dash', 5, 3),
('st1 Suur Ryöstö', 'Rikos', 'Niko Harakka', 6, 3),
('Smarketin Tapaturma', 'Rikos', 'Miro Posio', 7, 3),
('Tokmannin Kellari Hirviö', 'Kauhu', 'Nimetön Työntekijä', 8, 3),
('Final Boss', 'Draama', 'Anu Saukko', 9, 3),
('Harakkojen salaisuus', 'Rikos', 'Kaisa Heikkinen', 10, 3),
('Niko Files', 'Rikos', 'Joonatan Soranta', 11, 3),
('Suvun Kumivene', 'Romaani', 'Mustafa Omar', 12, 3),
('Harakan Elämä 2', 'Elämänkerta', 'Kaisa Heikkinen', 13, 3),
('Työttömät Valorant Pelaajat', 'Tietokirja', 'Emil Haatainen', 14, 3),
('The Steppe', 'Elämänkerta', 'Emil Haatainen', 15, 3);

--
-- Indexes for dumped tables
--

--
-- Indeksit taulukolle `Kirjat`
--
ALTER TABLE `Kirjat`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `Kirjat`
--
ALTER TABLE `Kirjat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
