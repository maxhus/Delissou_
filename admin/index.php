<?php require_once __DIR__ . '/includes/auth.php'; ?>
<?php

$today = date('Y-m-d');

// Ventes du jour
$stmt = $pdo->prepare('SELECT amount FROM sales WHERE sale_date = ?');
$stmt->execute([$today]);
$todaySales = $stmt->fetchColumn();
$todaySales = $todaySales !== false ? (int)$todaySales : 0;

// Ventes des 7 derniers jours
$stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM sales WHERE sale_date >= DATE_SUB(?, INTERVAL 6 DAY)');
$stmt->execute([$today]);
$weekSales = (int)$stmt->fetchColumn();

// Commandes nouvelles
$newOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'nouvelle'")->fetchColumn();

// Produits actifs
$activeProducts = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn();

// 5 dernières commandes
$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 5')->fetchAll();

$statusLabels = [
    'nouvelle'       => ['Nouvelle', 'badge-new'],
    'en_preparation' => ['En préparation', 'badge-prep'],
    'livree'         => ['Livrée', 'badge-done'],
    'annulee'        => ['Annulée', 'badge-cancel'],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Tableau de bord</h1>
    <p>Bonjour <?= e($_SESSION['admin_username']) ?>, voici l'activité de Delissou.</p>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="lbl">Ventes aujourd'hui</div>
    <div class="val"><?= number_format($todaySales, 0, ',', ' ') ?> CFA</div>
    <div class="sub"><?= date('d/m/Y') ?></div>
  </div>
  <div class="stat-card">
    <div class="lbl">Ventes 7 derniers jours</div>
    <div class="val"><?= number_format($weekSales, 0, ',', ' ') ?> CFA</div>
    <div class="sub">Total glissant</div>
  </div>
  <div class="stat-card">
    <div class="lbl">Commandes nouvelles</div>
    <div class="val"><?= $newOrders ?></div>
    <div class="sub">À traiter</div>
  </div>
  <div class="stat-card">
    <div class="lbl">Produits actifs</div>
    <div class="val"><?= $activeProducts ?></div>
    <div class="sub">Visibles sur le menu</div>
  </div>
</div>

<div class="panel">
  <h3>Dernières commandes</h3>
  <?php if (!$recentOrders): ?>
    <div class="empty-state">Aucune commande pour le moment.</div>
  <?php else: ?>
  <table class="admin-table">
    <thead>
      <tr><th>Client</th><th>Téléphone</th><th class="num">Total</th><th>Statut</th><th>Reçue le</th></tr>
    </thead>
    <tbody>
      <?php foreach ($recentOrders as $o): [$label, $class] = $statusLabels[$o['status']]; ?>
      <tr>
        <td><?= e($o['customer_name']) ?></td>
        <td><?= e($o['phone']) ?></td>
        <td class="num"><?= number_format($o['total'], 0, ',', ' ') ?> CFA</td>
        <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
        <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div style="margin-top:14px;"><a class="btn btn-ghost btn-sm" href="commandes.php">Voir toutes les commandes →</a></div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
