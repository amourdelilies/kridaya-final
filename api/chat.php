<?php
/**
 * KRIDAYA – Real-time Chat & File Upload API
 * Endpoint:
 *   GET  api/chat.php?room=foodnest&after_id=0
 *   POST api/chat.php (JSON atau multipart/form-data untuk lampiran file)
 */

require_once __DIR__ . '/config.php';

// Buat tabel demo_chat jika belum ada agar langsung jalan tanpa repot foreign key saat demo
$pdo->exec("
    CREATE TABLE IF NOT EXISTS demo_chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room VARCHAR(80) NOT NULL,
        sender_role ENUM('event', 'sponsor') NOT NULL,
        sender_name VARCHAR(120) NOT NULL,
        isi_pesan TEXT,
        file_name VARCHAR(255) DEFAULT NULL,
        file_url VARCHAR(255) DEFAULT NULL,
        file_size VARCHAR(40) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $room    = trim($_GET['room'] ?? 'foodnest');
    $afterId = (int) ($_GET['after_id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT id, room, sender_role, sender_name, isi_pesan, file_name, file_url, file_size,
                DATE_FORMAT(created_at, "%H:%i") AS time_str
         FROM demo_chat_messages
         WHERE room = ? AND id > ?
         ORDER BY id ASC'
    );
    $stmt->execute([$room, $afterId]);
    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isMultipart = !empty($_FILES) || !empty($_POST);
    $data        = $isMultipart ? $_POST : getJsonInput();

    $room       = trim($data['room'] ?? 'foodnest');
    $senderRole = ($data['sender_role'] ?? 'event') === 'sponsor' ? 'sponsor' : 'event';
    $senderName = trim($data['sender_name'] ?? ($senderRole === 'event' ? 'Alya Halimah' : 'FoodNest Indonesia'));
    $isiPesan   = trim($data['isi_pesan'] ?? '');

    $fileName = null;
    $fileUrl  = null;
    $fileSize = null;

    if (!empty($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = dirname(__DIR__) . '/uploads/chat/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        $origName = basename($_FILES['file']['name']);
        $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
        $dest     = $uploadDir . $safeName;

        if (move_uploaded_file($_FILES['file']['tmp_name'], $dest)) {
            $fileName = $origName;
            $fileUrl  = 'uploads/chat/' . $safeName;
            $bytes    = (int) $_FILES['file']['size'];
            $fileSize = $bytes >= 1048576
                ? round($bytes / 1048576, 1) . ' MB'
                : max(1, round($bytes / 1024)) . ' KB';
        }
    }

    if ($isiPesan === '' && $fileUrl === null) {
        jsonResponse(['success' => false, 'message' => 'Pesan atau file tidak boleh kosong.'], 400);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO demo_chat_messages (room, sender_role, sender_name, isi_pesan, file_name, file_url, file_size)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$room, $senderRole, $senderName, $isiPesan, $fileName, $fileUrl, $fileSize]);
    $newId = (int) $pdo->lastInsertId();

    jsonResponse([
        'success' => true,
        'message' => [
            'id'          => $newId,
            'room'        => $room,
            'sender_role' => $senderRole,
            'sender_name' => $senderName,
            'isi_pesan'   => $isiPesan,
            'file_name'   => $fileName,
            'file_url'    => $fileUrl,
            'file_size'   => $fileSize,
            'time_str'    => date('H:i')
        ]
    ], 201);
}

jsonResponse(['success' => false, 'message' => 'Method tidak didukung.'], 405);
