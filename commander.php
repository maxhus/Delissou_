<?php
require_once __DIR__ . '/config/db.php';

$products = $pdo->query('SELECT * FROM products WHERE active = 1 ORDER BY category, sort_order, name')->fetchAll();
$grouped = [];
foreach ($products as $p) {
    $grouped[$p['category']][] = $p;
}

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $note  = trim($_POST['note'] ?? '');
    $qtys  = $_POST['qty'] ?? []; // [product_id => qty]

    if ($name === '') $errors[] = 'Merci d\'indiquer votre nom.';
    if ($phone === '') $errors[] = 'Merci d\'indiquer votre numéro de téléphone.';

    $items = [];
    foreach ($qtys as $productId => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND active = 1');
            $stmt->execute([(int)$productId]);
            $prod = $stmt->fetch();
            if ($prod) {
                $items[] = ['product' => $prod, 'qty' => $qty];
            }
        }
    }
    if (!$items) $errors[] = 'Sélectionnez au moins un produit.';

    if (!$errors) {
        $total = 0;
        foreach ($items as $it) $total += $it['product']['price'] * $it['qty'];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO orders (customer_name, phone, note, total, status) VALUES (?,?,?,?,\'nouvelle\')');
            $stmt->execute([$name, $phone, $note, $total]);
            $orderId = $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_name, unit_price, quantity) VALUES (?,?,?,?)');
            foreach ($items as $it) {
                $stmt->execute([$orderId, $it['product']['name'], $it['product']['price'], $it['qty']]);
            }
            $pdo->commit();
            $success = ['id' => $orderId, 'total' => $total, 'items' => $items];
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Une erreur est survenue, merci de réessayer.';
        }
    }
}

function e2(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Commander — Delissou</title>
<link rel="icon" type="image/png" href="logo.png">
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  body{ margin:0; background:#FFF7EF; color:#2E1030; font-family:'Nunito',sans-serif; }
  h1,h2{ font-family:'Baloo 2',sans-serif; }
  .wrap{ max-width:640px; margin:0 auto; padding:36px 20px 60px; }
  .top{ display:flex; align-items:center; gap:12px; margin-bottom:24px; }
  .top img{ width:44px; height:44px; border-radius:50%; }
  .cat{ background:#fff; border-radius:18px; padding:20px; margin-bottom:16px; box-shadow:0 10px 24px -16px rgba(46,16,48,.25); }
  .cat h3{ margin:0 0 12px; font-size:1.02rem; color:#A80F49; }
  .row{ display:flex; align-items:center; justify-content:space-between; gap:10px; padding:8px 0; border-bottom:1px dashed rgba(46,16,48,.12); }
  .row:last-child{ border-bottom:none; }
  .row .name{ font-size:.92rem; }
  .row .price{ font-size:.82rem; opacity:.6; }
  .row input{ width:56px; text-align:center; padding:8px 4px; border-radius:8px; border:1.5px solid #FDE3ED; background:#FDE3ED; font-family:'IBM Plex Mono',monospace; }
  .field{ margin-bottom:14px; }
  .field label{ display:block; font-size:.82rem; font-weight:700; margin-bottom:5px; }
  .field input, .field textarea{ width:100%; padding:11px 12px; border-radius:10px; border:1.5px solid #FDE3ED; background:#FDE3ED; font-family:'Nunito',sans-serif; font-size:.92rem; }
  .total-bar{ display:flex; justify-content:space-between; align-items:center; font-weight:800; font-size:1.05rem; padding:16px 4px; }
  .btn{ display:block; width:100%; padding:15px; border:none; border-radius:999px; background:#E5266E; color:#fff; font-weight:800; font-size:.95rem; cursor:pointer; }
  .alert{ padding:14px 16px; border-radius:12px; margin-bottom:18px; font-size:.88rem; font-weight:600; }
  .alert-error{ background:#FBE0E0; color:#B23A3A; }
  .success-card{ background:#fff; border-radius:20px; padding:28px; text-align:center; box-shadow:0 14px 30px -16px rgba(46,16,48,.3); }
  .success-card h2{ color:#1E7A4C; }
  .wa-link{ display:inline-block; margin-top:16px; background:#25D366; color:#fff; padding:12px 22px; border-radius:999px; text-decoration:none; font-weight:800; }
</style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <img src="logo.png" alt="Delissou">
    <div>
      <strong>Delissou</strong><br>
      <span style="font-size:.82rem;opacity:.6;">Passer une commande</span>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="success-card">
      <h2>Commande envoyée ✓</h2>
      <p>Merci <?= e2($_POST['customer_name']) ?> ! Votre commande #<?= $success['id'] ?> d'un total de
      <strong><?= number_format($success['total'], 0, ',', ' ') ?> CFA</strong> a bien été enregistrée.</p>
      <p style="opacity:.7;font-size:.88rem;">Confirmez-la sur WhatsApp pour qu'on la prépare tout de suite.</p>
      <?php
        $msg = "Bonjour Delissou, je viens de passer la commande #{$success['id']} (" . number_format($success['total'],0,',',' ') . " CFA).";
        $waUrl = 'https://wa.me/2250749123456?text=' . rawurlencode($msg);
      ?>
      <a class="wa-link" href="<?= $waUrl ?>" target="_blank" rel="noopener">Confirmer sur WhatsApp</a>
    </div>
  <?php else: ?>

    <?php foreach ($errors as $err): ?>
      <div class="alert alert-error"><?= e2($err) ?></div>
    <?php endforeach; ?>

    <form method="post">
      <div class="field">
        <label for="customer_name">Votre nom</label>
        <input type="text" id="customer_name" name="customer_name" required value="<?= e2($_POST['customer_name'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="phone">Téléphone</label>
        <input type="tel" id="phone" name="phone" required value="<?= e2($_POST['phone'] ?? '') ?>" placeholder="07 00 00 00 00">
      </div>

      <?php foreach ($grouped as $category => $items): ?>
      <div class="cat">
        <h3><?= e2($category) ?></h3>
        <?php foreach ($items as $p): ?>
        <div class="row">
          <div>
            <div class="name"><?= e2($p['name']) ?></div>
            <div class="price"><?= number_format($p['price'], 0, ',', ' ') ?> CFA</div>
          </div>
          <input type="number" name="qty[<?= $p['id'] ?>]" min="0" value="<?= e2((string)($_POST['qty'][$p['id']] ?? 0)) ?>">
        </div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>

      <div class="field">
        <label for="note">Note (optionnel)</label>
        <textarea id="note" name="note" rows="2" placeholder="ex : adresse de livraison, heure souhaitée..."><?= e2($_POST['note'] ?? '') ?></textarea>
      </div>

      <button type="submit" class="btn">Envoyer la commande</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
