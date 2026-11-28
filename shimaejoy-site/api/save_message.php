<?php
require 'config.php';
$in = json_decode(file_get_contents('php://input'), true);
if (empty($in['sender_name']) || empty($in['message'])) {
    http_response_code(400);
    exit(json_encode(['status' => 'error', 'message' => 'Nama dan pesan wajib diisi.']));
}
$stmt = $pdo->prepare("INSERT INTO messages (sender_name, sender_email, message) VALUES (?, ?, ?)");
$stmt->execute([$in['sender_name'], $in['sender_email'] ?? '', $in['message']]);
echo json_encode(['status' => 'success']);
