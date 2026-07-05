<?php require_once __DIR__ . '/includes/auth.php'; ?>
<?php

$statusLabels = [
    'nouvelle'       => ['Nouvelle', 'badge-new'],
    'en_preparation' => ['En préparation', 'badge-prep'],
    'livree'         => ['Livrée', 'badge-done'],
    'annulee'        => ['Annulée', 'badge-cancel'],
];

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'update_status') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (array_key_exists($status, $statusLabels)) {
            $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            $message = 'Statut de la commande mis à jour.';
        }
    }
}

$viewId = isset($_GET['view']) ? (int)$_GET['view'] : null;
$viewOrder = null;
$viewItems = [];
if ($viewId) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $stmt->execute([$viewId]);
    $viewOrder = $stmt->fetch();
    if ($viewOrder) {
        $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$viewId]);
        $viewItems = $stmt->fetchAll();
    }
}

$filter = $_GET['status'] ?? '';
if ($filter && array_key_exists($filter, $statusLabels)) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC');
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
}
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Commandes</h1>
    <p>Suivez et mettez à jour les commandes reçues des clients.</p>
  </div>
</div>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>

<?php if ($viewOrder): ?>
<div class="panel order-detail">
  <h3>Commande #<?= $viewOrder['id'] ?></h3>
  <dl>
    <dt>Client</dt><dd><?= e($viewOrder['customer_name']) ?></dd>
    <dt>Téléphone</dt><dd><?= e($viewOrder['phone']) ?></dd>
    <dt>Note</dt><dd><?= e($viewOrder['note']) ?: '—' ?></dd>
    <dt>Reçue le</dt><dd><?= date('d/m/Y H:i', strtotime($viewOrder['created_at'])) ?></dd>
  </dl>
  <table class="admin-table" style="margin-top:16px;">
    <thead><tr><th>Produit</th><th class="num">Prix unitaire</th><th class="num">Qté</th><th class="num">Sous-total</th></tr></thead>
    <tbody>
      <?php foreach ($viewItems as $it): ?>
      <tr>
        <td><?= e($it['product_name']) ?></td>
        <td class="num"><?= number_format($it['unit_price'], 0, ',', ' ') ?> CFA</td>
        <td class="num"><?= $it['quantity'] ?></td>
        <td class="num"><?= number_format($it['unit_price'] * $it['quantity'], 0, ',', ' ') ?> CFA</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div style="text-align:right;font-weight:800;margin-top:10px;">Total : <?= number_format($viewOrder['total'], 0, ',', ' ') ?> CFA</div>

  <form method="post" style="margin-top:20px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="id" value="<?= $viewOrder['id'] ?>">
    <label style="font-weight:700;font-size:.85rem;">Statut :</label>
    <select name="status" class="field" style="padding:9px 12px;border-radius:10px;border:1.5px solid var(--lavender-2);background:var(--lavender);">
      <?php foreach ($statusLabels as $key => [$label, $class]): ?>
        <option value="<?= $key ?>" <?= $viewOrder['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Mettre à jour</button>
    <a href="commandes.php" class="btn btn-ghost btn-sm">← Retour à la liste</a>
  </form>
</div>
<?php endif; ?>

<div class="panel">
  <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
    <a class="btn btn-sm <?= $filter === '' ? 'btn-primary' : 'btn-ghost' ?>" href="commandes.php">Toutes</a>
    <?php foreach ($statusLabels as $key => [$label, $class]): ?>
      <a class="btn btn-sm <?= $filter === $key ? 'btn-primary' : 'btn-ghost' ?>" href="?status=<?= $key ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (!$orders): ?>
    <div class="empty-state">Aucune commande dans cette catégorie.</div>
  <?php else: ?>
  <table class="admin-table">
    <thead><tr><th>#</th><th>Client</th><th>Téléphone</th><th class="num">Total</th><th>Statut</th><th>Reçue le</th><th>Détail</th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): [$label, $class] = $statusLabels[$o['status']]; ?>
      <tr>
        <td>#<?= $o['id'] ?></td>
        <td><?= e($o['customer_name']) ?></td>
        <td><?= e($o['phone']) ?></td>
        <td class="num"><?= number_format($o['total'], 0, ',', ' ') ?> CFA</td>
        <td><span class="badge <?= $class ?>"><?= $label ?></span></td>
        <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="?view=<?= $o['id'] ?>">Voir →</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
