<?php
try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=db_shimaejoy;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal terhubung ke MySQL (db_shimaejoy). Pastikan MySQL di XAMPP sudah Start.'
        ]);
    } else {
        echo '<div style="font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:20px;border:2px solid #ed4938;border-radius:14px;background:#fff8f5;color:#3c2323;">'
            . '<h2 style="margin-top:0;color:#ed4938;">Koneksi Database Gagal</h2>'
            . '<p>Tidak dapat terhubung ke MySQL (<code>db_shimaejoy</code>). Pastikan module <strong>MySQL</strong> di <strong>XAMPP Control Panel</strong> sudah dijalankan (Start).</p>'
            . '<p><small>Detail: ' . htmlspecialchars($e->getMessage()) . '</small></p>'
            . '</div>';
    }
    exit;
}
