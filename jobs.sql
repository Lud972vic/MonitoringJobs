-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost
-- Généré le : sam. 20 sep. 2025 à 17:22
-- Version du serveur : 12.0.2-MariaDB-log
-- Version de PHP : 8.4.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `monitoring_jobs`
--

-- --------------------------------------------------------

--
-- Structure de la table `jobs`
--

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `command` varchar(500) NOT NULL,
  `parameters` longtext DEFAULT NULL,
  `output_directory` varchar(255) DEFAULT NULL,
  `file_pattern` varchar(255) DEFAULT NULL,
  `max_execution_time` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `jobs`
--

INSERT INTO `jobs` (`id`, `name`, `description`, `command`, `parameters`, `output_directory`, `file_pattern`, `max_execution_time`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 'Créer fichier bonjour', 'Crée un fichier bonjour.txt dans le dossier job_1_files avec le contenu \"bonjour\"', 'touch', 'bonjour.txt', '/Users/lud972vic/Documents/WebApp/MonitoringJobs/public', 'bonjour.*', 30, 1, '2025-09-20 16:40:53', '2025-09-20 16:40:53'),
(4, 'Supprimer fichier bonjour', 'Supprime le fichier bonjour.txt du dossier job_1_files', 'rm', '-f bonjour.txt', '/Users/lud972vic/Documents/WebApp/MonitoringJobs/public', 'bonjour.*', 10, 1, '2025-09-20 16:40:53', '2025-09-20 16:40:53');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
