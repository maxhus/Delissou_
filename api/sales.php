<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $today = new DateTime();
    $interval = new DateInterval('P6D');
    $start = $today->sub($interval)->format('Y-m-d');

    $stmt = $pdo->prepare('SELECT * FROM sales WHERE sale_date >= ? ORDER BY sale_date');
    $stmt->execute([$start]);
    $sales = $stmt->fetchAll();

    $result = [];
    foreach ($sales as $sale) {
        $result[$sale['sale_date']] = [
            'amount' => (int)$sale['amount'],
            'note' => $sale['note'],
        ];
    }

    echo json_encode(['sales' => $result], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data) || !isset($data['sales']) || !is_array($data['sales'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Données invalides']);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO sales (sale_date, amount, note) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), note = VALUES(note)'
        );

        foreach ($data['sales'] as $saleDate => $saleData) {
            $amount = max(0, (int)($saleData['amount'] ?? 0));
            $note = trim($saleData['note'] ?? '');
            $stmt->execute([$saleDate, $amount, $note]);
        }

        $pdo->commit();
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Impossible d\'enregistrer les ventes.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Méthode non autorisée']);
