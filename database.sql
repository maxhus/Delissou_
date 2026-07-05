-- ============================================================
-- Delissou — Base de données
-- Importez ce fichier une seule fois (phpMyAdmin > Importer,
-- ou : mysql -u USER -p NOM_BASE < database.sql)
-- ============================================================

CREATE DATABASE IF NOT EXISTS delissou CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE delissou;

-- ---------- Comptes admin ----------
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Compte par défaut : identifiant "admin" / mot de passe "delissou2026"
-- (À CHANGER immédiatement depuis la page admin après la première connexion)
INSERT INTO admins (username, password_hash) VALUES
  ('admin', '$2y$10$bRIpnf5BiCt5WEoMxo6olO8pqGeZFsyrQXt9aPSgGCsMAlvbnY/OC')
ON DUPLICATE KEY UPDATE username=username;

-- ---------- Produits / menu ----------
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category VARCHAR(60) NOT NULL,       -- ex: "Pack Crêpes", "Boissons chaudes"
  name VARCHAR(120) NOT NULL,          -- ex: "10 crêpes"
  price INT NOT NULL,                  -- en CFA
  sort_order INT DEFAULT 0,
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO products (category, name, price, sort_order) VALUES
  ('Pack Crêpes', '10 crêpes', 2500, 1),
  ('Pack Crêpes', '15 crêpes', 3500, 2),
  ('Pack Beignets', '10 beignets', 2000, 1),
  ('Pack Beignets', '20 beignets', 3500, 2),
  ('Pack Mixte', '5 crêpes + 5 beignets', 2500, 1),
  ('Pack Mixte', '10 crêpes + 10 beignets', 4500, 2),
  ('Pack avec boisson', '5 beignets + jus', 1500, 1),
  ('Pack avec boisson', '10 beignets + 2 jus', 3000, 2),
  ('À l\'unité', 'Crêpe simple', 300, 1),
  ('À l\'unité', 'Crêpe chocolat', 500, 2),
  ('À l\'unité', 'Crêpe chocolat banane', 700, 3),
  ('À l\'unité', 'Beignet simple', 200, 4),
  ('À l\'unité', 'Beignet fourré (chocolat/lait)', 250, 5),
  ('Gâteaux d\'anniversaire', 'Petit (6–8 pers)', 15000, 1),
  ('Gâteaux d\'anniversaire', 'Moyen (10–15 pers)', 25000, 2),
  ('Gâteaux d\'anniversaire', 'Grand (16–20 pers et +)', 35000, 3),
  ('Boissons chaudes', 'Café', 500, 1),
  ('Boissons chaudes', 'Chocolat chaud', 1000, 2),
  ('Boissons chaudes', 'Lait chaud', 800, 3),
  ('Jus frais', 'Jus de bissap', 500, 1),
  ('Jus frais', 'Jus de gingembre', 500, 2),
  ('Jus frais', 'Jus d\'ananas', 700, 3),
  ('Jus frais', 'Cocktail maison', 1000, 4),
  ('Boissons simples', 'Eau', 300, 1),
  ('Boissons simples', 'Coca / Fanta / Sprite', 500, 2);

-- ---------- Commandes ----------
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  note TEXT,
  total INT NOT NULL DEFAULT 0,
  status ENUM('nouvelle','en_preparation','livree','annulee') DEFAULT 'nouvelle',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_name VARCHAR(120) NOT NULL,   -- copie du nom au moment de la commande
  unit_price INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Suivi des ventes journalières ----------
CREATE TABLE IF NOT EXISTS sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sale_date DATE NOT NULL UNIQUE,
  amount INT NOT NULL DEFAULT 0,
  note VARCHAR(255),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
