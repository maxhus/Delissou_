<?php require_once __DIR__ . '/includes/auth.php'; ?>
<?php

$message = '';
$messageType = 'success';
$editing = null;

// ---- Traitement des actions (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id       = (int)($_POST['id'] ?? 0);
            $category = trim($_POST['category'] ?? '');
            $name     = trim($_POST['name'] ?? '');
            $price    = (int)($_POST['price'] ?? 0);
            $sort     = (int)($_POST['sort_order'] ?? 0);
            $active   = isset($_POST['active']) ? 1 : 0;

            if ($category === '' || $name === '' || $price <= 0) {
                throw new Exception('Merci de renseigner une catégorie, un nom et un prix valide.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE products SET category=?, name=?, price=?, sort_order=?, active=? WHERE id=?');
                $stmt->execute([$category, $name, $price, $sort, $active, $id]);
                $message = 'Produit mis à jour.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO products (category, name, price, sort_order, active) VALUES (?,?,?,?,?)');
                $stmt->execute([$category, $name, $price, $sort, $active]);
                $message = 'Produit ajouté au menu.';
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM products WHERE id=?');
            $stmt->execute([$id]);
            $message = 'Produit supprimé.';
        } elseif ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE products SET active = 1 - active WHERE id=?');
            $stmt->execute([$id]);
            $message = 'Statut mis à jour.';
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

// ---- Édition en cours ? ----
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

// ---- Liste des produits, groupés par catégorie ----
$products = $pdo->query('SELECT * FROM products ORDER BY category, sort_order, name')->fetchAll();
$grouped = [];
foreach ($products as $p) {
    $grouped[$p['category']][] = $p;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Menu &amp; prix</h1>
    <p>Ajoutez, modifiez ou désactivez les produits affichés sur le site.</p>
  </div>
</div>

<?php if ($message): ?>
  <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>"><?= e($message) ?></div>
<?php endif; ?>

<div class="panel">
  <h3><?= $editing ? 'Modifier le produit' : 'Ajouter un produit' ?></h3>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= $editing['id'] ?? 0 ?>">
    <div class="form-grid">
      <div class="field">
        <label for="category">Catégorie</label>
        <input list="categories" id="category" name="category" required value="<?= e($editing['category'] ?? '') ?>" placeholder="ex : Pack Crêpes">
        <datalist id="categories">
          <?php foreach (array_keys($grouped) as $cat): ?>
            <option value="<?= e($cat) ?>">
          <?php endforeach; ?>
        </datalist>
      </div>
      <div class="field">
        <label for="name">Nom du produit</label>
        <input type="text" id="name" name="name" required value="<?= e($editing['name'] ?? '') ?>" placeholder="ex : 10 crêpes">
      </div>
      <div class="field">
        <label for="price">Prix (CFA)</label>
        <input type="number" id="price" name="price" min="1" required value="<?= e((string)($editing['price'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="sort_order">Ordre d'affichage</label>
        <input type="number" id="sort_order" name="sort_order" value="<?= e((string)($editing['sort_order'] ?? 0)) ?>">
      </div>
      <div class="field">
        <label><input type="checkbox" name="active" <?= (!$editing || $editing['active']) ? 'checked' : '' ?>> Visible sur le site</label>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Ajouter au menu' ?></button>
      <?php if ($editing): ?>
        <a href="produits.php" class="btn btn-ghost">Annuler</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<?php foreach ($grouped as $category => $items): ?>
<div class="panel">
  <h3><?= e($category) ?></h3>
  <table class="admin-table">
    <thead><tr><th>Nom</th><th class="num">Prix</th><th>Statut</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($items as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td class="num"><?= number_format($p['price'], 0, ',', ' ') ?> CFA</td>
        <td>
          <form method="post" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="badge <?= $p['active'] ? 'badge-on' : 'badge-off' ?>" style="border:none;cursor:pointer;">
              <?= $p['active'] ? 'Actif' : 'Masqué' ?>
            </button>
          </form>
        </td>
        <td class="row-actions">
          <a class="btn btn-ghost btn-sm" href="?edit=<?= $p['id'] ?>">Modifier</a>
          <form method="post" onsubmit="return confirm('Supprimer ce produit ?');" style="display:inline;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
