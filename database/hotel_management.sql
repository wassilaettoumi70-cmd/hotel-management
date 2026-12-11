

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS hotel_management
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hotel_management;

-- ---------------------------------------------------------------------
--  Utilisateurs (clients, réceptionnistes, responsable)
--  email et mot_de_passe peuvent être NULL : client créé à la réception
--  (sans compte de connexion).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    prenom        VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NULL UNIQUE,
    telephone     VARCHAR(30)  NULL,
    mot_de_passe  VARCHAR(255) NULL,
    role          ENUM('client','receptionniste','responsable') NOT NULL DEFAULT 'client',
    actif         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_utilisateurs_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Chambres
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chambres (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    numero      VARCHAR(20)   NOT NULL UNIQUE,
    type        VARCHAR(50)   NOT NULL,
    prix        DECIMAL(10,2) NOT NULL,
    capacite    INT           NOT NULL,
    disponible  TINYINT(1)    NOT NULL DEFAULT 1,
    description TEXT          NULL,
    image       VARCHAR(255)  NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (prix >= 0),
    CHECK (capacite > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Réservations
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS reservations (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    reference        VARCHAR(20)   NOT NULL UNIQUE,
    client_id        INT           NOT NULL,
    chambre_id       INT           NOT NULL,
    date_arrivee     DATE          NOT NULL,
    date_depart      DATE          NOT NULL,
    nb_voyageurs     INT           NOT NULL DEFAULT 1,
    montant_total    DECIMAL(10,2) NOT NULL,
    statut           ENUM('en_attente','confirmee','arrivee','terminee','annulee')
                     NOT NULL DEFAULT 'en_attente',
    notes            TEXT          NULL,
    motif_annulation VARCHAR(255)  NULL,
    annulee_le       DATETIME      NULL,
    arrivee_le       DATETIME      NULL,
    depart_le        DATETIME      NULL,
    cree_par         INT           NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resa_client  FOREIGN KEY (client_id)  REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    CONSTRAINT fk_resa_chambre FOREIGN KEY (chambre_id) REFERENCES chambres(id)     ON DELETE RESTRICT,
    CONSTRAINT fk_resa_cree_par FOREIGN KEY (cree_par)  REFERENCES utilisateurs(id) ON DELETE SET NULL,
    CHECK (date_depart > date_arrivee),
    CHECK (nb_voyageurs > 0),
    KEY idx_resa_chambre_dates (chambre_id, date_arrivee, date_depart),
    KEY idx_resa_statut (statut),
    KEY idx_resa_arrivee (date_arrivee),
    KEY idx_resa_depart (date_depart)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Paiements
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paiements (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT           NOT NULL,
    montant        DECIMAL(10,2) NOT NULL,
    methode        ENUM('especes','carte','virement') NOT NULL DEFAULT 'especes',
    note           VARCHAR(255)  NULL,
    enregistre_par INT           NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paiement_resa FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_paiement_user FOREIGN KEY (enregistre_par) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    CHECK (montant > 0),
    KEY idx_paiements_date (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Abonnés à la lettre d'information
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS newsletter_abonnes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(190) NOT NULL UNIQUE,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
--  DONNÉES DE DÉMONSTRATION (insérées uniquement si les tables sont vides)
-- =====================================================================

INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role)
SELECT * FROM (
    SELECT 'Admin' AS nom, 'Reception' AS prenom, 'receptionniste@gmail.com' AS email, '0600000001' AS telephone, '$2y$10$3yQadambLFObQNx72wrTkOBWzUmQ3QUEFZMqvsWxa9dSmPkbaFVzu' AS mot_de_passe, 'receptionniste' AS role
    UNION ALL SELECT 'Admin', 'Responsable', 'responsable@gmail.com', '0600000002', '$2y$10$3yQadambLFObQNx72wrTkOBWzUmQ3QUEFZMqvsWxa9dSmPkbaFVzu', 'responsable'
    UNION ALL SELECT 'Alaoui', 'Sara', 'client@gmail.com', '0600000003', '$2y$10$3yQadambLFObQNx72wrTkOBWzUmQ3QUEFZMqvsWxa9dSmPkbaFVzu', 'client'
    UNION ALL SELECT 'Benali', 'Youssef', 'youssef.benali@example.com', '0600000004', '$2y$10$3yQadambLFObQNx72wrTkOBWzUmQ3QUEFZMqvsWxa9dSmPkbaFVzu', 'client'
    UNION ALL SELECT 'Idrissi', 'Meryem', 'meryem.idrissi@example.com', '0600000005', '$2y$10$3yQadambLFObQNx72wrTkOBWzUmQ3QUEFZMqvsWxa9dSmPkbaFVzu', 'client'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM utilisateurs);

INSERT INTO chambres (numero, type, prix, capacite, disponible, description, image)
SELECT * FROM (
    SELECT '101' AS numero, 'Classique' AS type, 450.00 AS prix, 2 AS capacite, 1 AS disponible,
           'Une chambre lumineuse aux boiseries claires, lit queen-size, bureau et petite terrasse sur le jardin.' AS description,
           'assets/images/chambre-classique.jpg' AS image
    UNION ALL SELECT '102', 'Classique', 450.00, 2, 1,
           'Chambre apaisante avec literie en lin, salle de bain en marbre et vue sur la cour intérieure.',
           'assets/images/chambre-classique.jpg'
    UNION ALL SELECT '118', 'Supérieure', 650.00, 2, 0,
           'Plus spacieuse, avec coin salon, dressing et grande baie vitrée ouvrant sur la ville.',
           'assets/images/chambre-superieure.jpg'
    UNION ALL SELECT '204', 'Supérieure', 650.00, 2, 1,
           'Chambre élégante en étage, lit king-size, machine à café et salle de bain avec douche à l\'italienne.',
           'assets/images/chambre-superieure.jpg'
    UNION ALL SELECT '305', 'Suite Junior', 950.00, 3, 1,
           'Suite lumineuse avec espace de vie séparé, lit king-size et canapé convertible pour un troisième voyageur.',
           'assets/images/chambre-suite-junior.jpg'
    UNION ALL SELECT '402', 'Suite Prestige', 1400.00, 4, 1,
           'Notre plus belle suite : salon privé, chambre parentale, dressing et salle de bain avec baignoire îlot.',
           'assets/images/suite-prestige.jpg'
    UNION ALL SELECT '501', 'Familiale', 780.00, 4, 1,
           'Deux grands lits et un espace de jeu pensé pour les familles, avec salle de bain communicante.',
           'assets/images/chambre-familiale.jpg'
    UNION ALL SELECT '502', 'Familiale', 780.00, 4, 1,
           'Chambre familiale calme, lits jumeaux modulables, rangements généreux et kitchenette.',
           'assets/images/chambre-familiale.jpg'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM chambres);

-- Réservations de démonstration (dates relatives à aujourd'hui)
INSERT INTO reservations (reference, client_id, chambre_id, date_arrivee, date_depart, nb_voyageurs, montant_total, statut, notes)
SELECT * FROM (
    SELECT 'MH-DEMO-001' AS reference,
           (SELECT id FROM utilisateurs WHERE email='client@gmail.com') AS client_id,
           (SELECT id FROM chambres WHERE numero='204') AS chambre_id,
           DATE_SUB(CURDATE(), INTERVAL 2 DAY) AS date_arrivee, DATE_ADD(CURDATE(), INTERVAL 1 DAY) AS date_depart,
           2 AS nb_voyageurs, 1950.00 AS montant_total, 'arrivee' AS statut, 'Arrivée tardive prévue.' AS notes
    UNION ALL SELECT 'MH-DEMO-002', (SELECT id FROM utilisateurs WHERE email='youssef.benali@example.com'),
           (SELECT id FROM chambres WHERE numero='305'), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 2, 2850.00, 'confirmee', NULL
    UNION ALL SELECT 'MH-DEMO-003', (SELECT id FROM utilisateurs WHERE email='meryem.idrissi@example.com'),
           (SELECT id FROM chambres WHERE numero='402'), DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), 3, 4200.00, 'en_attente', 'Souhaite une décoration florale.'
    UNION ALL SELECT 'MH-DEMO-004', (SELECT id FROM utilisateurs WHERE email='client@gmail.com'),
           (SELECT id FROM chambres WHERE numero='101'), DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 37 DAY), 2, 1350.00, 'terminee', NULL
    UNION ALL SELECT 'MH-DEMO-005', (SELECT id FROM utilisateurs WHERE email='youssef.benali@example.com'),
           (SELECT id FROM chambres WHERE numero='501'), DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 14 DAY), 4, 3120.00, 'terminee', NULL
    UNION ALL SELECT 'MH-DEMO-006', (SELECT id FROM utilisateurs WHERE email='meryem.idrissi@example.com'),
           (SELECT id FROM chambres WHERE numero='102'), DATE_ADD(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 2, 900.00, 'annulee', 'Voyage reporté.'
    UNION ALL SELECT 'MH-DEMO-007', (SELECT id FROM utilisateurs WHERE email='client@gmail.com'),
           (SELECT id FROM chambres WHERE numero='502'), DATE_SUB(CURDATE(), INTERVAL 70 DAY), DATE_SUB(CURDATE(), INTERVAL 67 DAY), 3, 2340.00, 'terminee', NULL
) AS t
WHERE NOT EXISTS (SELECT 1 FROM reservations);

UPDATE reservations SET motif_annulation = 'Voyage reporté', annulee_le = NOW() WHERE reference = 'MH-DEMO-006' AND annulee_le IS NULL;
UPDATE reservations SET arrivee_le = NOW() WHERE reference = 'MH-DEMO-001' AND arrivee_le IS NULL;

INSERT INTO paiements (reservation_id, montant, methode, note, created_at)
SELECT * FROM (
    SELECT (SELECT id FROM reservations WHERE reference='MH-DEMO-001') AS reservation_id, 1000.00 AS montant, 'carte' AS methode, 'Acompte' AS note, DATE_SUB(NOW(), INTERVAL 2 DAY) AS created_at
    UNION ALL SELECT (SELECT id FROM reservations WHERE reference='MH-DEMO-002'), 1000.00, 'virement', 'Acompte', DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT (SELECT id FROM reservations WHERE reference='MH-DEMO-004'), 1350.00, 'especes', 'Solde', DATE_SUB(NOW(), INTERVAL 37 DAY)
    UNION ALL SELECT (SELECT id FROM reservations WHERE reference='MH-DEMO-005'), 3120.00, 'carte', 'Paiement intégral', DATE_SUB(NOW(), INTERVAL 14 DAY)
    UNION ALL SELECT (SELECT id FROM reservations WHERE reference='MH-DEMO-007'), 2340.00, 'carte', 'Paiement intégral', DATE_SUB(NOW(), INTERVAL 67 DAY)
) AS t
WHERE NOT EXISTS (SELECT 1 FROM paiements);
