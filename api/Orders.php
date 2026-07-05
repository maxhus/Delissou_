<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Données JSON invalides']);
    exit;
}

$name = trim($data['nom'] ?? '');
$phone = trim($data['telephone'] ?? '');
$details = trim($data['details'] ?? '');
$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];

$errors = [];
if ($name === '') {
    $errors[] = 'Le nom est requis.';
}
if ($phone === '') {
    $errors[] = 'Le téléphone est requis.';
}

$orderItems = [];
$total = 0;

foreach ($items as $item) {
    $productId = (int)($item['id'] ?? 0);
    $quantity = max(0, (int)($item['qty'] ?? 0));
    if ($productId <= 0 || $quantity <= 0) {
        continue;
    }

    $stmt = $pdo->prepare('SELECT name, price FROM products WHERE id = ? AND active = 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
    if (!$product) {
        continue;
    }

    $orderItems[] = [
        'product_name' => $product['name'],
        'unit_price' => (int)$product['price'],
        'quantity' => $quantity,
    ];
    $total += (int)$product['price'] * $quantity;
}

if (empty($orderItems) && $details === '') {
    $errors[] = 'La commande doit contenir une note ou des produits.';
}

if ($errors) {
    http_response_code(400);
    echo json_encode(['errors' => $errors]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO orders (customer_name, phone, note, total, status) VALUES (?, ?, ?, ?, ? )');
    $stmt->execute([$name, $phone, $details, $total, 'nouvelle']);
    $orderId = $pdo->lastInsertId();

    $stmt = $pdo->prepare('INSERT INTO order_items (order_id, product_name, unit_price, quantity) VALUES (?, ?, ?, ?)');
    foreach ($orderItems as $it) {
        $stmt->execute([$orderId, $it['product_name'], $it['unit_price'], $it['quantity']]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId, 'total' => $total]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Impossible d\'enregistrer la commande.']);
}
