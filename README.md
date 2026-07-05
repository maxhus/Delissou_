# Delissou — Installation (site + admin PHP/SQL)

## 1. Ce qu'il y a dans le dossier
```
index.html          → la vitrine (page publique, HTML/CSS/JS pur)
style.css, script.js, logo.png
commander.php        → formulaire de commande en ligne (client → base de données)
database.sql          → script à importer pour créer la base et ses tables
config/db.php          → connexion à la base (à configurer)
admin/                 → tableau de bord protégé par mot de passe
  ├── login.php / logout.php
  ├── index.php         (statistiques)
  ├── produits.php       (gérer le menu et les prix)
  ├── commandes.php       (gérer les commandes reçues)
  ├── ventes.php           (suivi des ventes journalières)
  ├── includes/            (header, footer, sécurité)
  └── assets/admin.css
```

## 2. Pré-requis
Un hébergement supportant **PHP 8+** et **MySQL/MariaDB** (la plupart des hébergements mutualisés en Côte d'Ivoire le permettent — o2switch, Hostinger, LWS, etc. ou un hébergement local avec WAMP/XAMPP pour tester chez vous).

## 3. Installation
1. **Créer la base de données** : dans phpMyAdmin (ou l'outil de votre hébergeur), importez le fichier `database.sql`. Cela crée toutes les tables et remplit le menu avec vos produits actuels.
2. **Configurer la connexion** : ouvrez `config/db.php` et remplacez :
   ```php
   $DB_HOST = 'localhost';
   $DB_NAME = 'delissou';
   $DB_USER = 'votre_utilisateur';
   $DB_PASS = 'votre_mot_de_passe';
   ```
   avec les identifiants donnés par votre hébergeur.
3. **Uploader** tout le dossier sur votre hébergement (via FTP ou le gestionnaire de fichiers).
4. **Se connecter à l'admin** : allez sur `https://votresite.com/admin/login.php`
   - Identifiant : `admin`
   - Mot de passe : `delissou2026`

   ⚠️ **Changez ce mot de passe tout de suite** : la façon la plus simple est de générer un nouveau hash avec cette commande PHP (en ligne de commande ou dans un script temporaire) :
   ```php
   echo password_hash('votre_nouveau_mot_de_passe', PASSWORD_DEFAULT);
   ```
   puis remplacez `password_hash` dans la table `admins` (via phpMyAdmin) par le résultat obtenu.

## 4. Comment ça s'articule
- **`index.html`** reste la vitrine publique statique (rapide, pas besoin de PHP pour l'afficher).
- **`commander.php`** est un vrai formulaire de commande : le client choisit ses produits, la commande est enregistrée dans la base, puis on lui propose de confirmer sur WhatsApp.
- **`admin/`** est réservé à vous : gérer le menu, suivre les commandes, noter les ventes du jour. Personne d'autre ne peut y accéder sans le mot de passe.

## 5. Sécurité déjà en place
- Mots de passe chiffrés (jamais stockés en clair)
- Requêtes SQL préparées (protection contre les injections SQL)
- Jeton anti-CSRF sur tous les formulaires admin
- Session obligatoire pour accéder à l'espace admin

## 6. Prochaines améliorations possibles
- Faire en sorte que `index.html` affiche le menu directement depuis la base (au lieu d'être codé en dur) — pratique si vous changez souvent les prix.
- Ajouter des notifications (email ou WhatsApp automatique) à chaque nouvelle commande.
- Ajouter plusieurs comptes admin avec des rôles différents.
