<?php
/** En-tête + navigation, commun à toutes les pages admin. */
$current = basename($_SERVER['SCRIPT_NAME']);
function navlink(string $file, string $label, string $current): string {
    $active = $current === $file ? ' class="active"' : '';
    return "<a href=\"{$file}\"{$active}>{$label}</a>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Delissou — Administration</title>
<link rel="icon" type="image/png" href="../logo.png">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-brand">
      <img src="../logo.png" alt="Delissou">
      <div>
        <strong>Delissou</strong>
        <span>Espace admin</span>
      </div>
    </div>
    <nav>
      <?= navlink('index.php', '📊 Tableau de bord', $current) ?>
      <?= navlink('produits.php', '🧁 Menu &amp; prix', $current) ?>
      <?= navlink('commandes.php', '📦 Commandes', $current) ?>
      <?= navlink('ventes.php', '💰 Ventes du jour', $current) ?>
    </nav>
    <a class="admin-logout" href="logout.php">↩ Déconnexion</a>
  </aside>
  <main class="admin-main">
