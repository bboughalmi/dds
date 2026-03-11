-- ════════════════════════════════════════
-- DDS STOCK — Base de données MySQL
-- Importer via phpMyAdmin ou mysql CLI
-- ════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS dds_stock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dds_stock;

CREATE TABLE IF NOT EXISTS products (
    id    INT PRIMARY KEY,
    name  VARCHAR(255) NOT NULL,
    cat   VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    img   TEXT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock (
    prod_id INT PRIMARY KEY,
    qty     INT NOT NULL DEFAULT 0,
    FOREIGN KEY (prod_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctors (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    fn         VARCHAR(100) NOT NULL,
    ln         VARCHAR(100) NOT NULL,
    clinic     VARCHAR(255),
    tel        VARCHAR(50),
    city       VARCHAR(100),
    addr       TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS doctor_offers (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    doc_id    INT NOT NULL,
    prod_id   INT NOT NULL,
    qty       INT NOT NULL DEFAULT 0,
    remaining INT NOT NULL DEFAULT 0,
    FOREIGN KEY (doc_id)  REFERENCES doctors(id)  ON DELETE CASCADE,
    FOREIGN KEY (prod_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
    id         VARCHAR(20) PRIMARY KEY,
    doc_id     INT,
    doc_name   VARCHAR(255),
    doc_json   TEXT,
    items_json TEXT,
    ht         DECIMAL(10,2),
    tva        DECIMAL(10,2),
    ttc        DECIMAL(10,2),
    date_str   VARCHAR(50),
    time_str   VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS history (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    doc_id     INT,
    doc_name   VARCHAR(255),
    inv_id     VARCHAR(20),
    items_json TEXT,
    total      DECIMAL(10,2),
    time_str   VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoice_counter (
    id  INT PRIMARY KEY DEFAULT 1,
    val INT NOT NULL DEFAULT 1001
) ENGINE=InnoDB;

INSERT IGNORE INTO invoice_counter (id, val) VALUES (1, 1001);

-- ─── Produits ───────────────────────────
INSERT IGNORE INTO products VALUES
(1,  'DIOnavi Flapless Crestal Sinus Kit',  'Kits Chirurgicaux',      5000, 'https://dds.tn/wp-content/uploads/2026/02/image_823__80928-300x300.jpg'),
(2,  'Sinus Master Kit',                    'Kits Chirurgicaux',      4000, 'https://dds.tn/wp-content/uploads/2026/02/images.jpeg'),
(3,  'DIOnavi Narrow Kit',                  'Kits Chirurgicaux',      4000, 'https://dds.tn/wp-content/uploads/2026/02/image_821__19969-300x300.jpg'),
(4,  'DIOnavi Special Kit',                 'Kits Chirurgicaux',      4000, 'https://dds.tn/wp-content/uploads/2026/02/image-781-3x-8-300x300.jpg'),
(5,  'DIOnavi Master Kit',                  'Kits Chirurgicaux',      4000, 'https://dds.tn/wp-content/uploads/2026/02/image_820__19437-300x300.jpg'),
(6,  'UF II Master Kit',                    'Kits Chirurgicaux',      3000, 'https://dds.tn/wp-content/uploads/2026/02/image_779__10164-300x300.jpg'),
(7,  'Implants Dentaires Regular',          'Implants',                295, 'https://dds.tn/wp-content/uploads/2024/06/implant-rotated-300x300.jpeg'),
(8,  'Implants Dentaires Narrow',           'Implants',                295, 'https://dds.tn/wp-content/uploads/2024/06/implant-rotated-300x300.jpeg'),
(9,  'Piliers Multi-Unit Angulés',          'Piliers',                 250, 'https://dds.tn/wp-content/uploads/2026/03/uglovoy-e1772454025246-300x300.jpg'),
(10, 'Piliers Multi-unit Droit',            'Piliers',                 250, 'https://dds.tn/wp-content/uploads/2026/03/abatment_pryamiy_Multiunit_UFUFII_DIO-1024x1024-1-300x300.jpg'),
(11, 'Pilier Cimenté Angulé Regular',       'Piliers',                 200, 'https://dds.tn/wp-content/uploads/2024/06/DIO-angled-abutment-300x300.png'),
(12, 'Pilier Cimenté Angulé Narrow',        'Piliers',                 200, 'https://dds.tn/wp-content/uploads/2024/06/DIO-angled-abutment-300x300.png'),
(13, 'Pilier Attachement Boule Regular',    'Piliers',                 190, 'https://dds.tn/wp-content/uploads/2024/07/Ball-Abutment-300x300.png'),
(14, 'Pilier Attachement Boule Narrow',     'Piliers',                 190, 'https://dds.tn/wp-content/uploads/2024/07/Ball-Abutment-300x300.png'),
(15, 'Pilier Ti Base Regular (Hybrid Link)','Piliers',                 190, 'https://dds.tn/wp-content/uploads/2024/06/Hybrid_Link_UFUFII_DIO-1024x1024-1-300x300.jpg'),
(16, 'Pilier Ti Base Narrow (Hybrid Link)', 'Piliers',                 190, 'https://dds.tn/wp-content/uploads/2024/06/OIP-3-300x300.jpeg'),
(17, 'Pilier Calcinable Regular',           'Piliers',                 180, 'https://dds.tn/wp-content/uploads/2024/07/ccss__28037-300x300.jpg'),
(18, 'Pilier Calcinable Narrow',            'Piliers',                 180, 'https://dds.tn/wp-content/uploads/2024/07/ccss__28037-300x300.jpg'),
(19, 'Pilier Cimenté Droit Regular',        'Piliers',                 180, 'https://dds.tn/wp-content/uploads/2024/06/Cemented-Abutment-300x300.png'),
(20, 'Pilier Cimenté Droit Narrow',         'Piliers',                 180, 'https://dds.tn/wp-content/uploads/2024/06/Cemented-Abutment-300x300.png'),
(21, 'Scan Body (Scan Adapter)',            'Piliers',                 150, 'https://dds.tn/wp-content/uploads/2024/06/ScanAdapter-UFII-R-W__78577-300x300.webp'),
(22, 'Transfert Regular',                   'Transferts & Analogues',   90, 'https://dds.tn/wp-content/uploads/2024/06/transfert-300x300.jpg'),
(23, 'Transfert Narrow',                    'Transferts & Analogues',   90, 'https://dds.tn/wp-content/uploads/2024/06/transfert-300x300.jpg'),
(24, 'Vis de cicatrisation Regular',        'Transferts & Analogues',   70, 'https://dds.tn/wp-content/uploads/2024/06/healing-abutment-300x300.jpg'),
(25, 'Vis de cicatrisation Narrow',         'Transferts & Analogues',   70, 'https://dds.tn/wp-content/uploads/2024/06/healing-abutment-300x300.jpg'),
(26, 'Analogue Regular',                    'Transferts & Analogues',   60, 'https://dds.tn/wp-content/uploads/2024/06/UFII-SUB-Fixture-AnalogUNSFA3012-SSFA4012__76198-300x300.png'),
(27, 'Analogue Narrow',                     'Transferts & Analogues',   60, 'https://dds.tn/wp-content/uploads/2024/06/UFII-SUB-Fixture-AnalogUNSFA3012-SSFA4012__76198-300x300.png');

-- Stock initial: 10 unités par produit
INSERT IGNORE INTO stock (prod_id, qty)
SELECT id, 10 FROM products;

-- ─── Users (authentification) ───────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50) UNIQUE NOT NULL,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin','stock','inspecteur','transporteur') NOT NULL,
    name       VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Rapports de visite (Inspecteur) ────────────────────────
CREATE TABLE IF NOT EXISTS rapports (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    user_name     VARCHAR(100),
    doc_id        INT,
    doc_name      VARCHAR(255),
    visit_date    DATE NOT NULL,
    statut        ENUM('positif','neutre','negatif') DEFAULT 'neutre',
    notes         TEXT,
    products_json TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Alter existing tables ───────────────────────────────────
ALTER TABLE invoices ADD COLUMN IF NOT EXISTS statut_paiement ENUM('en_attente','payee','en_retard') DEFAULT 'en_attente';
ALTER TABLE invoices ADD COLUMN IF NOT EXISTS montant_paye DECIMAL(10,3) DEFAULT 0;
ALTER TABLE invoices ADD COLUMN IF NOT EXISTS transporteur_id INT DEFAULT NULL;
ALTER TABLE doctors  ADD COLUMN IF NOT EXISTS bloque TINYINT(1) DEFAULT 0;

-- ─── Transporteurs (livreurs) ────────────────────────────────
CREATE TABLE IF NOT EXISTS transporteurs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    tel        VARCHAR(30),
    zone       VARCHAR(100),
    tarif      DECIMAL(10,3) DEFAULT 0,
    actif      TINYINT(1) DEFAULT 1,
    user_id    INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Livraisons (dispatches + réceptions) ───────────────────
CREATE TABLE IF NOT EXISTS livraisons (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    type             ENUM('dispatch','reception') NOT NULL,
    ref_id           VARCHAR(50),
    transporteur_id  INT,
    statut           ENUM('en_cours','livre','retourne') DEFAULT 'en_cours',
    notes            TEXT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Paiements ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS paiements (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id      VARCHAR(50) NOT NULL,
    doc_id          INT NOT NULL,
    montant         DECIMAL(10,3) NOT NULL,
    date_paiement   DATE NOT NULL,
    mode            ENUM('especes','cheque','virement','carte') DEFAULT 'especes',
    notes           TEXT,
    created_by      INT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Notifications ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    type       VARCHAR(50) NOT NULL,
    title      VARCHAR(200) NOT NULL,
    message    TEXT,
    data_json  TEXT,
    lu         TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Audit logs ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS audit_logs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT,
    user_name    VARCHAR(100),
    action       VARCHAR(100) NOT NULL,
    entity       VARCHAR(50),
    entity_id    VARCHAR(50),
    details_json TEXT,
    ip_address   VARCHAR(45),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Visites assignées ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS visites_assignees (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    inspecteur_id    INT NOT NULL,
    inspecteur_nom   VARCHAR(100),
    doc_id           INT NOT NULL,
    doc_nom          VARCHAR(200),
    date_prevue      DATE NOT NULL,
    statut           ENUM('planifiee','effectuee','annulee') DEFAULT 'planifiee',
    notes_admin      TEXT,
    rapport_id       INT DEFAULT NULL,
    created_by       INT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Devis (quotations) ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS devis (
    id         VARCHAR(20) PRIMARY KEY,
    doc_id     INT NOT NULL,
    doc_name   VARCHAR(200),
    doc_json   TEXT,
    items_json TEXT,
    ht         DECIMAL(10,3),
    tva        DECIMAL(10,3),
    ttc        DECIMAL(10,3),
    statut     ENUM('brouillon','envoye','accepte','refuse','converti') DEFAULT 'brouillon',
    date_str   VARCHAR(20),
    time_str   VARCHAR(10),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS devis_counter (
    id  INT PRIMARY KEY,
    val INT NOT NULL DEFAULT 1001
) ENGINE=InnoDB;
INSERT IGNORE INTO devis_counter VALUES (1, 1001);

-- ─── Fournisseurs ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS fournisseurs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    contact    VARCHAR(100),
    tel        VARCHAR(30),
    email      VARCHAR(100),
    adresse    TEXT,
    pays       VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── Achats (bon de réception / achat fournisseur) ──────────
CREATE TABLE IF NOT EXISTS achats (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    fournisseur_id   INT,
    fournisseur_nom  VARCHAR(100),
    ref_bon          VARCHAR(50),
    items_json       TEXT,
    total            DECIMAL(10,3) DEFAULT 0,
    statut           ENUM('recu','partiel','en_attente') DEFAULT 'recu',
    date_achat       DATE NOT NULL,
    transporteur_id  INT,
    notes            TEXT,
    created_by       INT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
