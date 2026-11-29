<?php
/**
 * KRIDAYA – Sponsors Directory API
 * Endpoint:
 *   GET api/sponsors.php?kategori=F%26B&lokasi=Bandung&q=food
 */

require_once __DIR__ . '/config.php';

$kategori = trim($_GET['kategori'] ?? '');
$lokasi   = trim($_GET['lokasi'] ?? '');
$query    = trim($_GET['q'] ?? '');

$sql = 'SELECT s.id, s.nama_usaha, s.kategori, s.tahun_berdiri, s.lokasi, s.deskripsi,
               s.website, s.jenis_sponsorship, s.rating, s.total_kerjasama, u.email, u.no_wa
        FROM sponsors s
        JOIN users u ON u.id = s.user_id
        WHERE s.is_verified = 1';
$params = [];

if ($kategori !== '' && $kategori !== 'Semua') {
    $sql .= ' AND s.kategori = ?';
    $params[] = $kategori;
}

if ($lokasi !== '' && $lokasi !== 'Semua') {
    $sql .= ' AND s.lokasi LIKE ?';
    $params[] = '%' . $lokasi . '%';
}

if ($query !== '') {
    $sql .= ' AND (s.nama_usaha LIKE ? OR s.deskripsi LIKE ? OR s.kategori LIKE ?)';
    $like = '%' . $query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY s.rating DESC, s.total_kerjasama DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sponsors = $stmt->fetchAll();

jsonResponse([
    'success' => true,
    'total'   => count($sponsors),
    'data'    => $sponsors
]);
