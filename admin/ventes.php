<?php require_once __DIR__ . '/includes/auth.php'; ?>
<?php

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $date   = $_POST['sale_date'] ?? '';
    $amount = (int)($_POST['amount'] ?? 0);
    $note   = trim($_POST['note'] ?? '');

    if ($date === '' || $amount < 0) {
        $message = ['error', 'Merci de renseigner une date et un montant valides.'];
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO sales (sale_date, amount, note) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), note = VALUES(note)'
        );
        $stmt->execute([$date, $amount, $note]);
        $message = ['success', 'Vente enregistrée pour le ' . date('d/m/Y', strtotime($date)) . '.'];
    }
}

// 14 derniers jours (avec les jours manquants à 0)
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $days[$d] = ['sale_date' => $d, 'amount' => 0, 'note' => ''];
}
$stmt = $pdo->prepare('SELECT * FROM sales WHERE sale_date >= ? ORDER BY sale_date');
$stmt->execute([date('Y-m-d', strtotime('-13 days'))]);
foreach ($stmt->fetchAll() as $row) {
    $days[$row['sale_date']] = $row;
}
$days = array_reverse($days, true);

$weekTotal = array_sum(array_column(array_slice($days, 0, 7, true), 'amount'));
$maxAmount = max(1, max(array_column($days, 'amount')));

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-head">
  <div>
    <h1>Ventes du jour</h1>
    <p>Enregistrez le total encaissé chaque jour — remplace le suivi qui était stocké dans le navigateur.</p>
  </div>
</div>

<?php if ($message): ?>
  <div class="alert alert-<?= $message[0] ?>"><?= e($message[1]) ?></div>
<?php endif; ?>

<div class="stat-grid" style="grid-template-columns:repeat(2,1fr);">
  <div class="stat-card">
    <div class="lbl">Total 7 derniers jours</div>
    <div class="val"><?= number_format($weekTotal, 0, ',', ' ') ?> CFA</div>
  </div>
  <div class="stat-card">
    <div class="lbl">Moyenne / jour (7j)</div>
    <div class="val"><?= number_format($weekTotal / 7, 0, ',', ' ') ?> CFA</div>
  </div>
</div>

<div class="panel">
  <h3>Ajouter / corriger une vente</h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <div class="field">
      <label for="sale_date">Date</label>
      <input type="date" id="sale_date" name="sale_date" required value="<?= date('Y-m-d') ?>">
    </div>
    <div class="field">
      <label for="amount">Montant encaissé (CFA)</label>
      <input type="number" id="amount" name="amount" min="0" required placeholder="ex : 10000">
    </div>
    <div class="field full">
      <label for="note">Note (optionnel)</label>
      <input type="text" id="note" name="note" placeholder="ex : forte demande gâteaux">
    </div>
    <div class="form-actions" style="grid-column:1/-1;">
      <button type="submit" class="btn btn-primary">Enregistrer</button>
    </div>
  </form>
</div>

<div class="panel">
  <h3>Historique (14 derniers jours)</h3>
  <div style="display:flex;align-items:flex-end;gap:8px;height:160px;margin-bottom:22px;overflow-x:auto;padding-top:10px;">
    <?php foreach (array_reverse($days, true) as $d): ?>
      <?php $h = max(4, round(($d['amount'] / $maxAmount) * 130)); ?>
      <div style="flex:none;width:34px;text-align:center;">
        <div style="height:130px;display:flex;align-items:flex-end;">
          <div title="<?= number_format($d['amount'],0,',',' ') ?> CFA" style="width:100%;height:<?= $h ?>px;background:var(--purple);border-radius:6px 6px 0 0;"></div>
        </div>
        <div style="font-size:.62rem;opacity:.6;margin-top:4px;"><?= date('d/m', strtotime($d['sale_date'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <table class="admin-table">
    <thead><tr><th>Date</th><th class="num">Montant</th><th>Note</th></tr></thead>
    <tbody>
      <?php foreach ($days as $d): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime($d['sale_date'])) ?></td>
        <td class="num"><?= number_format($d['amount'], 0, ',', ' ') ?> CFA</td>
        <td><?= e($d['note']) ?: '—' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
