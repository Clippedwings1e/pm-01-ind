<?php
require 'db.php';
header('Content-Type: application/json; charset=utf-8');

$login = trim($_GET['login'] ?? '');
if (strlen($login) < 3) {
    echo json_encode(['available' => false, 'message' => 'Минимум 3 символа']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
$stmt->execute([$login]);
$exists = (bool)$stmt->fetch();

echo json_encode([
    'available' => !$exists,
    'message' => $exists ? 'Логин уже занят' : 'Логин свободен'
]);