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
  `Maara` int NOT NULL,
  `Kuva` varchar(255) DEFAULT NULL,
  `Kuvaus` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Vedos taulusta `Kirjat`
--

INSERT INTO `Kirjat` (`Nimi`, `Genre`, `Kirjailija`, `id`, `Maara`, `Kuva`, `Kuvaus`) VALUES
('Mäentie', 'Romaani', 'Aapo Mäkinen', 1, 3, 'kuvat/Mäentie.jpg', 'Matka Mäentielle vie lukijan kylän ihmisten, kohtaamisten ja yllättävien käänteiden keskelle.'),
('Matematiikan kauhut', 'Kauhu', 'Samu Posio', 2, 3, 'kuvat/Matematiikan_kauhut.jpg', 'Laskut muuttuvat painajaisiksi tässä humoristisessa kauhutarinassa, jossa mikään vastaus ei ole helppo.'),
('Harakan elämä', 'Elämäkerta', 'Kaisa Heikkinen', 3, 3, 'kuvat/Harakan_elämä.jpg', 'Kaisa Heikkisen lämminhenkinen kertomus elämästä, muistoista ja pienistä arjen hetkistä.'),
('Suomen historia', 'Historia', 'Mustafa Omar', 4, 3, 'kuvat/Suomen_historia.jpg', 'Selkeä katsaus Suomen historian vaiheisiin ja tapahtumiin, jotka ovat muovanneet maata.'),
('Geometricaalinen syöksy', 'Romaani', 'Joe Metri Dash', 5, 3, 'kuvat/Joe_GD.jpg', 'Vauhdikas seikkailu, jossa geometriset pulmat johdattavat päähenkilön yhä syvemmälle mysteeriin.'),
('st1 Suur Ryöstö', 'Rikos', 'Niko Harakka', 6, 3, 'kuvat/ST1_Ryöstö.jpg', 'Huoltoasemalla tapahtunut ryöstö käynnistää rikostutkinnan, jossa jokaisella on jotakin salattavaa.'),
('Smarketin Tapaturma', 'Rikos', 'Miro Posio', 7, 3, 'kuvat/Smarket.jpg', 'Tavalliselta näyttävä päivä S-marketissa saa rikosjuonen liikkeelle ja herättää kysymyksiä tapahtuneesta.'),
('Tokmannin Kellari Hirviö', 'Kauhu', 'Nimetön Työntekijä', 8, 3, 'kuvat/Tokmanni.jpg', 'Tokmannin kellarista kuuluu outoja ääniä, ja työntekijä päättää selvittää, mitä varastossa piilee.'),
('Final Boss', 'Draama', 'Anu Saukko', 9, 3, 'kuvat/anusaukko.jpg', 'Draama rohkeudesta kohdata elämän vaikeimmat vastukset ja löytää oma suunta niiden jälkeen.'),
('Harakkojen salaisuus', 'Rikos', 'Kaisa Heikkinen', 10, 3, 'kuvat/Harakan_elämä.jpg', 'Harakoiden ympärille kietoutuva salaisuus saa kyläläiset etsimään johtolankoja ennen kuin on liian myöhäistä.'),
('Niko Files', 'Rikos', 'Joonatan Soranta', 11, 3, 'kuvat/Joe_GD.jpg', 'Niko kokoaa hajanaisia vihjeitä tapaukseen, jonka yksityiskohdat eivät tunnu sopivan yhteen.'),
('Suvun Kumivene', 'Romaani', 'Mustafa Omar', 12, 3, 'kuvat/kumivene.jpg', 'Suvun yhteinen retki kumiveneellä muuttuu kertomukseksi sukulaisista, muistoista ja yllätyksistä.'),
('Harakan Elämä 2', 'Elämäkerta', 'Kaisa Heikkinen', 13, 3, 'kuvat/Harakan_elämä.jpg', 'Harakan elämä jatkuu uusien muistojen ja käänteiden parissa tässä tarinan toisessa osassa.'),
('Työttömät Valorant Pelaajat', 'Tietokirja', 'Emil Haatainen', 14, 3, 'kuvat/Valorant.jpg', 'Tietokirja työttömistä Valorant-pelaajista.'),
('The Steppe', 'Elämäkerta', 'Emil Haatainen', 15, 3, 'kuvat/thesteppe.jpg', 'Elämäkerrallinen kertomus, jonka tapahtumat sijoittuvat aroille.'),
('Minun Taistoni', 'Historia', 'Adolf Hitler', 16, 3, 'kuvat/minuntaistoni.jpg', 'Adolf Hitlerin omaelämäkerrallinen teos, jossa hän kuvaa elämäänsä ja poliittisia näkemyksiään.');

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
