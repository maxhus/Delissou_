<?php
/**
 * Connexion à la base de données.
 * Renseignez vos identifiants d'hébergement ci-dessous
 * (fournis par votre hébergeur : nom d'hôte, base, utilisateur, mot de passe).
 */

$DB_HOST = 'localhost';
$DB_NAME = 'delissou';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Connexion à la base de données impossible. Vérifiez config/db.php. (' . $e->getMessage() . ')');
}
