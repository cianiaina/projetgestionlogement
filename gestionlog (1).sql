-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 08 oct. 2025 à 14:22
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestionlog`
--

-- --------------------------------------------------------

--
-- Structure de la table `bloc`
--

CREATE TABLE `bloc` (
  `id_bloc` int(5) NOT NULL,
  `nom_bloc` char(65) DEFAULT NULL,
  `categorie` char(65) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `bloc`
--

INSERT INTO `bloc` (`id_bloc`, `nom_bloc`, `categorie`) VALUES
(1, 'Bloc A', 'Prestige'),
(2, 'Bloc B', 'Haut standing'),
(3, 'Bloc C', 'Standard Plus'),
(4, 'Bloc D', 'Standard'),
(5, 'Bloc E', '?conomique'),
(6, 'Bloc F', 'Ouvrier');

-- --------------------------------------------------------

--
-- Structure de la table `chantier`
--

CREATE TABLE `chantier` (
  `id_chantier` int(5) NOT NULL,
  `nom_chantier` char(65) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chantier`
--

INSERT INTO `chantier` (`id_chantier`, `nom_chantier`) VALUES
(1, 'ANALAMIRAY'),
(2, 'ANTSIRINALA'),
(3, 'ANALAMEVA'),
(4, 'ANALATSARA'),
(5, 'ANALAMANTSIVA'),
(6, 'ANTANIDITRA'),
(7, 'ANALAMADERA'),
(8, 'ANALABE'),
(9, 'FELANA'),
(10, 'ANDREMANITO'),
(11, 'ANALASOA'),
(12, 'ANALAMANJA'),
(13, 'ANALAVAO'),
(14, 'ANALAKANTO'),
(15, 'AMBOHIMENA G13'),
(16, 'AMBODIALANDRY'),
(17, 'ANALAKATRANA'),
(18, 'ANALAVOLA'),
(19, 'AMBODIAVY'),
(20, 'ANALAMIRANA');

-- --------------------------------------------------------

--
-- Structure de la table `demander`
--

CREATE TABLE `demander` (
  `id_demande` int(5) NOT NULL,
  `date_demande` date DEFAULT NULL,
  `etat_demande` enum('En attente','Approuvee','Rejetee') NOT NULL DEFAULT 'En attente',
  `id_empl` int(5) DEFAULT NULL,
  `id_log` int(5) DEFAULT NULL,
  `id_resp` int(5) DEFAULT NULL,
  `date_approbation` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `demander`
--

INSERT INTO `demander` (`id_demande`, `date_demande`, `etat_demande`, `id_empl`, `id_log`, `id_resp`, `date_approbation`) VALUES
(30, '2025-07-28', 'Approuvee', 2, 134, NULL, '2025-07-28'),
(31, '2025-07-28', 'Approuvee', 3, 133, NULL, '2025-07-28'),
(36, '2025-08-16', 'Approuvee', 6, 138, NULL, '2025-08-27');

-- --------------------------------------------------------

--
-- Structure de la table `employer`
--

CREATE TABLE `employer` (
  `id_empl` int(5) NOT NULL,
  `nom_empl` char(65) DEFAULT NULL,
  `prenom_empl` char(65) DEFAULT NULL,
  `tel_empl` char(10) DEFAULT NULL,
  `id_fonction` int(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `employer`
--

INSERT INTO `employer` (`id_empl`, `nom_empl`, `prenom_empl`, `tel_empl`, `id_fonction`) VALUES
(1, 'DUPONT', 'Jean', '0321234001', 20),
(2, 'MARTIN', 'Sophie', '0321234002', 21),
(3, 'BERNARD', 'Luc', '0321234003', 22),
(6, 'RAJAO', 'Mialy', '0321234560', 24),
(7, 'SOFIA', 'Herizo', '0345678901', 25);

-- --------------------------------------------------------

--
-- Structure de la table `fonction`
--

CREATE TABLE `fonction` (
  `id_fonction` int(5) NOT NULL,
  `nom_fonction` char(65) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `fonction`
--

INSERT INTO `fonction` (`id_fonction`, `nom_fonction`) VALUES
(10, 'Directeur General (DG)'),
(11, 'Directeur General Adjoint (DGA)'),
(12, 'Assistant de Direction'),
(13, 'Responsable des Ressources Humaines (DRH)'),
(14, 'Assistant RH'),
(15, 'Responsable Commercial et Marketing (DPCM)'),
(16, 'Commercial Senior'),
(17, 'Responsable Administratif et Financier (DAF)'),
(18, 'Comptable'),
(19, 'Responsable Informatique'),
(20, 'Technicien Informatique'),
(21, 'Responsable Securite'),
(22, 'Agent de Securite'),
(23, 'Chef de Chantier'),
(24, 'Ouvrier Qualifie'),
(25, 'Ouvrier Simple'),
(26, 'Responsable Logistique'),
(27, 'Autres');

-- --------------------------------------------------------

--
-- Structure de la table `logement`
--

CREATE TABLE `logement` (
  `id_log` int(5) NOT NULL,
  `annee_const` int(4) DEFAULT NULL,
  `etat_log` char(65) DEFAULT NULL,
  `id_bloc` int(5) DEFAULT NULL,
  `id_type` int(5) DEFAULT NULL,
  `id_zone` int(5) DEFAULT NULL,
  `id_chantier` int(5) DEFAULT NULL,
  `id_occupant` int(5) DEFAULT NULL,
  `date_occupation` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `logement`
--

INSERT INTO `logement` (`id_log`, `annee_const`, `etat_log`, `id_bloc`, `id_type`, `id_zone`, `id_chantier`, `id_occupant`, `date_occupation`) VALUES
(133, 2025, 'Occupé', 2, 1, 4, 5, 3, '2025-07-30'),
(134, 2025, 'Occupé', 2, 3, 3, 12, 2, '2025-07-25'),
(138, 2025, 'Occupé', 4, 3, 4, 19, 6, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `responsable`
--

CREATE TABLE `responsable` (
  `id_resp` int(5) NOT NULL,
  `nom_resp` char(65) DEFAULT NULL,
  `prenom_resp` char(65) DEFAULT NULL,
  `tel_resp` char(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `responsable`
--

INSERT INTO `responsable` (`id_resp`, `nom_resp`, `prenom_resp`, `tel_resp`) VALUES
(1, 'RAKOTO', 'Jean-Luc', '0341234567'),
(2, 'RANDRIA', 'Sophie', '0339876543'),
(3, 'RAMANANTOANINA', 'Marc', '0321122334'),
(4, 'ANDRIA', 'Lova', '0349988776'),
(5, 'RABEMANANJARA', 'Toky', '0335566778');

-- --------------------------------------------------------

--
-- Structure de la table `type`
--

CREATE TABLE `type` (
  `id_type` int(5) NOT NULL,
  `nom_type` char(65) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `type`
--

INSERT INTO `type` (`id_type`, `nom_type`) VALUES
(1, 'Type 1'),
(2, 'Type 2'),
(3, 'Type 3'),
(4, 'Type 4'),
(5, 'Type 5');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id_user` int(5) NOT NULL,
  `nom_utilisateur` varchar(50) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL,
  `id_empl` int(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id_user`, `nom_utilisateur`, `mot_de_passe`, `role`, `id_empl`) VALUES
(1, 'dg.admin', 'password123', 'employe', NULL),
(2, 'drh.resp', 'password123', 'employe', NULL),
(3, 'daf.resp', 'password123', 'employe', NULL),
(4, 'info.resp', 'password123', 'employe', NULL),
(5, 'resp.logistique', 'password123', 'responsable', NULL),
(6, 'employe.q', 'password123', 'employe', NULL),
(7, 'employe.s', 'password123', 'employe', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `zone`
--

CREATE TABLE `zone` (
  `id_zone` int(5) NOT NULL,
  `nom_zone` char(65) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `zone`
--

INSERT INTO `zone` (`id_zone`, `nom_zone`) VALUES
(2, 'SUD'),
(3, 'CENTRE'),
(4, 'NORD');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `bloc`
--
ALTER TABLE `bloc`
  ADD PRIMARY KEY (`id_bloc`);

--
-- Index pour la table `chantier`
--
ALTER TABLE `chantier`
  ADD PRIMARY KEY (`id_chantier`);

--
-- Index pour la table `demander`
--
ALTER TABLE `demander`
  ADD PRIMARY KEY (`id_demande`),
  ADD KEY `id_empl` (`id_empl`),
  ADD KEY `id_log` (`id_log`),
  ADD KEY `id_resp` (`id_resp`);

--
-- Index pour la table `employer`
--
ALTER TABLE `employer`
  ADD PRIMARY KEY (`id_empl`),
  ADD KEY `id_fonction` (`id_fonction`);

--
-- Index pour la table `fonction`
--
ALTER TABLE `fonction`
  ADD PRIMARY KEY (`id_fonction`);

--
-- Index pour la table `logement`
--
ALTER TABLE `logement`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_bloc` (`id_bloc`),
  ADD KEY `id_type` (`id_type`),
  ADD KEY `id_zone` (`id_zone`),
  ADD KEY `id_chantier` (`id_chantier`),
  ADD KEY `fk_id_occupant` (`id_occupant`);

--
-- Index pour la table `responsable`
--
ALTER TABLE `responsable`
  ADD PRIMARY KEY (`id_resp`);

--
-- Index pour la table `type`
--
ALTER TABLE `type`
  ADD PRIMARY KEY (`id_type`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `id_empl` (`id_empl`);

--
-- Index pour la table `zone`
--
ALTER TABLE `zone`
  ADD PRIMARY KEY (`id_zone`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `demander`
--
ALTER TABLE `demander`
  MODIFY `id_demande` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT pour la table `logement`
--
ALTER TABLE `logement`
  MODIFY `id_log` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id_user` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `demander`
--
ALTER TABLE `demander`
  ADD CONSTRAINT `demander_ibfk_1` FOREIGN KEY (`id_empl`) REFERENCES `employer` (`id_empl`),
  ADD CONSTRAINT `demander_ibfk_2` FOREIGN KEY (`id_log`) REFERENCES `logement` (`id_log`),
  ADD CONSTRAINT `demander_ibfk_3` FOREIGN KEY (`id_resp`) REFERENCES `responsable` (`id_resp`);

--
-- Contraintes pour la table `employer`
--
ALTER TABLE `employer`
  ADD CONSTRAINT `employer_ibfk_1` FOREIGN KEY (`id_fonction`) REFERENCES `fonction` (`id_fonction`);

--
-- Contraintes pour la table `logement`
--
ALTER TABLE `logement`
  ADD CONSTRAINT `fk_id_occupant` FOREIGN KEY (`id_occupant`) REFERENCES `employer` (`id_empl`) ON DELETE SET NULL,
  ADD CONSTRAINT `logement_ibfk_1` FOREIGN KEY (`id_bloc`) REFERENCES `bloc` (`id_bloc`),
  ADD CONSTRAINT `logement_ibfk_2` FOREIGN KEY (`id_type`) REFERENCES `type` (`id_type`),
  ADD CONSTRAINT `logement_ibfk_3` FOREIGN KEY (`id_zone`) REFERENCES `zone` (`id_zone`),
  ADD CONSTRAINT `logement_ibfk_4` FOREIGN KEY (`id_chantier`) REFERENCES `chantier` (`id_chantier`);

--
-- Contraintes pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD CONSTRAINT `fk_utilisateur_empl` FOREIGN KEY (`id_empl`) REFERENCES `employer` (`id_empl`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
