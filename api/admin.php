<?php
/**
 * KRIDAYA – Admin Panel API (PHP Native + MySQL)
 * Fitur lengkap:
 *   POST api/admin.php?action=login
 *   GET  api/admin.php?action=stats
 *   GET  api/admin.php?action=verifications&status=pending|verified|rejected
 *   POST api/admin.php?action=decide  (user_id, status: verified|rejected, note)
 *   GET  api/admin.php?action=deals
 *   GET  api/admin.php?action=users
 *   POST api/admin.php?action=set_plan (user_id, plan: free|pro)
 *   GET  api/admin.php?action=audit_logs
 */

require_once __DIR__ . '/config.php';

// Pastikan tabel audit_logs ada
$pdo->exec("
    CREATE TABLE IF NOT EXISTS audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_name VARCHAR(120) NOT NULL DEFAULT 'Admin KriDaya',
        action VARCHAR(30) NOT NULL,
        target_type VARCHAR(30) NOT NULL,
        target_id INT NOT NULL,
        label VARCHAR(180) DEFAULT NULL,
        note TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Tambahkan kolom rejection_note di users jika belum ada
try {
    $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'rejection_note'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN rejection_note TEXT DEFAULT NULL");
    }
} catch (Throwable $e) {}

// Seed 2 akun pending contoh jika belum ada agar siap demo verifikasi
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE verification_status = 'pending'")->fetchColumn();
if ($pendingCount === 0) {
    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $seedPending = [
        ['Rafi Akbar', 'pending.event@kampus.ac.id', '081200001111', 'event', 'Festival Inovasi Mahasiswa 2025', 'Festival / Expo', 'DKI Jakarta', 'Pameran startup & teknologi mahasiswa dengan target 600 peserta.', 'BEM Fakultas Teknik', ''],
        ['Maya Lestari', 'pending.sponsor@kopisenja.id', '082100002222', 'sponsor', 'Kopi Senja Nusantara', 'F&B', 'Jawa Barat', 'Kedai kopi lokal Bandung yang ingin ekspansi brand ke event kampus.', '', '9876543210987']
    ];
    foreach ($seedPending as $p) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$p[1]]);
        if (!$chk->fetch()) {
            $insU = $pdo->prepare('INSERT INTO users (nama, email, no_wa, password_hash, role, otp_verified, verification_status, plan) VALUES (?, ?, ?, ?, ?, 1, "pending", "free")');
            $insU->execute([$p[0], $p[1], $p[2], $hash, $p[3]]);
            $uid = (int) $pdo->lastInsertId();
            if ($p[3] === 'event') {
                $pdo->prepare('INSERT INTO events (user_id, nama_event, kategori, lokasi, deskripsi, organisasi, file_izin, file_proposal) VALUES (?, ?, ?, ?, ?, ?, "Surat_Izin_FIM2025.pdf", "Proposal_FIM2025.pdf")')
                    ->execute([$uid, $p[4], $p[5], $p[6], $p[7], $p[8]]);
            } else {
                $pdo->prepare('INSERT INTO sponsors (user_id, nama_usaha, kategori, tahun_berdiri, lokasi, deskripsi, nib, file_nib, jenis_sponsorship, is_verified) VALUES (?, ?, ?, 2022, ?, ?, ?, "NIB_KopiSenja.pdf", "Produk/Sampling,Booth", 0)')
                    ->execute([$uid, $p[4], $p[5], $p[6], $p[7], $p[9]]);
            }
        }
    }
}

$action = $_GET['action'] ?? 'stats';
$input  = getJsonInput();

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($input['email'] ?? ''));
    $pass  = $input['password'] ?? '';
    if ($email === 'admin@kridaya.id' && $pass === 'admin123') {
        jsonResponse([
            'success' => true,
            'admin' => ['name' => 'Admin KriDaya', 'email' => 'admin@kridaya.id', 'role' => 'Super Admin']
        ]);
    }
    jsonResponse(['success' => false, 'message' => 'Email atau password admin salah.'], 401);
}

if ($action === 'stats') {
    $pending  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE verification_status = 'pending'")->fetchColumn();
    $overdue  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE verification_status = 'pending' AND created_at <= NOW() - INTERVAL 24 HOUR")->fetchColumn();
    $verified = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE verification_status = 'verified'")->fetchColumn();
    $rejected = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE verification_status = 'rejected'")->fetchColumn();
    $events   = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'event'")->fetchColumn();
    $sponsors = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'sponsor'")->fetchColumn();
    $proUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE plan = 'pro'")->fetchColumn();

    jsonResponse([
        'success' => true,
        'data' => [
            'pending'  => $pending,
            'overdue'  => $overdue,
            'verified' => $verified,
            'rejected' => $rejected,
            'events'   => $events,
            'sponsors' => $sponsors,
            'pro_users'=> $proUsers
        ]
    ]);
}

if ($action === 'verifications') {
    $status = $_GET['status'] ?? 'pending';
    if (!in_array($status, ['pending', 'verified', 'rejected'], true)) {
        $status = 'pending';
    }

    $stmt = $pdo->prepare("
        SELECT u.id, u.nama, u.email, u.no_wa, u.role, u.verification_status AS status, u.rejection_note, u.plan, u.created_at,
               e.nama_event, e.kategori AS ev_cat, e.lokasi AS ev_loc, e.deskripsi AS ev_desc, e.organisasi, e.file_izin, e.file_proposal,
               s.nama_usaha, s.kategori AS sp_cat, s.lokasi AS sp_loc, s.deskripsi AS sp_desc, s.nib, s.file_nib
        FROM users u
        LEFT JOIN events e ON e.user_id = u.id
        LEFT JOIN sponsors s ON s.user_id = u.id
        WHERE u.verification_status = ?
        ORDER BY u.created_at ASC
    ");
    $stmt->execute([$status]);
    $rows = $stmt->fetchAll();

    $result = array_map(function ($r) {
        $isEvent = $r['role'] === 'event';
        $entity  = $isEvent ? ($r['nama_event'] ?: $r['nama']) : ($r['nama_usaha'] ?: $r['nama']);
        $docs = [];
        if ($isEvent) {
            $docs[] = [
                'type' => 'Surat Izin Kegiatan',
                'name' => $r['file_izin'] ?: 'Surat_Izin_' . preg_replace('/\W+/', '_', $entity) . '.pdf',
                'summary' => "Surat Izin Resmi penyelenggaraan {$entity} di bawah naungan " . ($r['organisasi'] ?: 'Organisasi Mahasiswa') . ". Ditandatangani Pembina & Ketua Panitia ({$r['nama']})."
            ];
            $docs[] = [
                'type' => 'Proposal Sponsorship',
                'name' => $r['file_proposal'] ?: 'Proposal_' . preg_replace('/\W+/', '_', $entity) . '.pdf',
                'summary' => "Dokumen Proposal & RAB {$entity} ({$r['ev_cat']}, {$r['ev_loc']}). Memuat profil acara, target audiens, dan paket benefit sponsor."
            ];
        } else {
            $nib = $r['nib'] ?: '1234567890123';
            $docs[] = [
                'type' => 'NIB OSS (' . $nib . ')',
                'name' => $r['file_nib'] ?: 'NIB_' . preg_replace('/\W+/', '_', $entity) . '.pdf',
                'summary' => "Nomor Induk Berusaha (NIB): {$nib}. Nama Usaha: {$entity} ({$r['sp_cat']}, {$r['sp_loc']}). Penanggung Jawab: {$r['nama']}. Status OSS: Terdaftar Aktif."
            ];
        }
        $hoursAgo = (int) floor((time() - strtotime($r['created_at'])) / 3600);
        return [
            'user_id'        => (int) $r['id'],
            'pic_name'       => $r['nama'],
            'email'          => $r['email'],
            'no_wa'          => $r['no_wa'],
            'role'           => $r['role'],
            'entity_name'    => $entity,
            'category'       => $isEvent ? ($r['ev_cat'] ?: '-') : ($r['sp_cat'] ?: '-'),
            'location'       => $isEvent ? ($r['ev_loc'] ?: '-') : ($r['sp_loc'] ?: '-'),
            'description'    => $isEvent ? ($r['ev_desc'] ?: '-') : ($r['sp_desc'] ?: '-'),
            'extra'          => $isEvent ? ('Naungan: ' . ($r['organisasi'] ?: '-')) : ('NIB: ' . ($r['nib'] ?: '-')),
            'status'         => $r['status'],
            'rejection_note' => $r['rejection_note'] ?: '',
            'created_at'     => $r['created_at'],
            'overdue'        => $r['status'] === 'pending' && $hoursAgo >= 24,
            'docs'           => $docs
        ];
    }, $rows);

    jsonResponse(['success' => true, 'data' => $result]);
}

if ($action === 'decide' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($input['user_id'] ?? 0);
    $status = $input['status'] ?? '';
    $note   = trim($input['note'] ?? '');

    if (!$userId || !in_array($status, ['verified', 'rejected'], true)) {
        jsonResponse(['success' => false, 'message' => 'Parameter user_id atau status tidak valid.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, nama, role FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
    }

    $rejNote = $status === 'rejected' ? ($note ?: 'Dokumen belum lengkap / tidak sesuai ketentuan.') : null;
    $pdo->prepare('UPDATE users SET verification_status = ?, rejection_note = ? WHERE id = ?')
        ->execute([$status, $rejNote, $userId]);

    if ($user['role'] === 'sponsor') {
        $pdo->prepare('UPDATE sponsors SET is_verified = ? WHERE user_id = ?')
            ->execute([$status === 'verified' ? 1 : 0, $userId]);
    }

    $logAction = $status === 'verified' ? 'approve' : 'reject';
    $logNote   = $status === 'verified' ? 'Akun & dokumen dinyatakan valid' : $rejNote;
    $pdo->prepare('INSERT INTO audit_logs (action, target_type, target_id, label, note) VALUES (?, "user", ?, ?, ?)')
        ->execute([$logAction, $userId, $user['nama'] . ' (' . ucfirst($user['role']) . ')', $logNote]);

    jsonResponse(['success' => true, 'message' => 'Keputusan verifikasi berhasil disimpan.']);
}

if ($action === 'users') {
    $rows = $pdo->query("
        SELECT u.id, u.nama, u.email, u.role, u.verification_status AS status, u.plan, u.created_at,
               COALESCE(e.nama_event, s.nama_usaha, '-') AS entity_name,
               COALESCE(e.kategori, s.kategori, '-') AS category
        FROM users u
        LEFT JOIN events e ON e.user_id = u.id
        LEFT JOIN sponsors s ON s.user_id = u.id
        ORDER BY u.created_at DESC
    ")->fetchAll();
    jsonResponse(['success' => true, 'data' => $rows]);
}

if ($action === 'set_plan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($input['user_id'] ?? 0);
    $plan   = ($input['plan'] ?? 'free') === 'pro' ? 'pro' : 'free';

    $stmt = $pdo->prepare('SELECT id, nama FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
    }

    $pdo->prepare('UPDATE users SET plan = ? WHERE id = ?')->execute([$plan, $userId]);
    $pdo->prepare('INSERT INTO audit_logs (action, target_type, target_id, label, note) VALUES ("plan", "user", ?, ?, ?)')
        ->execute([$userId, $user['nama'], 'Paket diubah menjadi ' . strtoupper($plan)]);

    jsonResponse(['success' => true, 'message' => 'Paket pengguna berhasil diperbarui.']);
}

if ($action === 'deals') {
    $deals = [
        [
            'id' => 1, 'event' => 'TEDxCampus 2025', 'sponsor' => 'FoodNest Indonesia',
            'status' => 'active', 'nilai' => 'Rp 3.000.000', 'items' => 4, 'created_at' => '2025-11-20',
            'flags' => ['1 item bukti belum diverifikasi'],
            'mou' => [
                'number' => 'MOU/KRIDAYA/2025/001',
                'pasal1' => 'Pihak Kedua (FoodNest Indonesia) menjadi Sponsor Gold pada acara TEDxCampus 2025 dengan nilai Rp 3.000.000 (cash + product sampling).',
                'pasal2' => 'Pihak Event wajib menempatkan logo sponsor di seluruh publikasi, menyediakan 1 booth, dan menyebutkan adlibs di setiap sesi.',
                'sig_event' => ['name' => 'Alya Halimah (Ketua Panitia)', 'code' => 'SIG-EVT-9A4F21', 'time' => '23 Nov 2025, 10:30'],
                'sig_sponsor' => ['name' => 'Budi Santoso (Brand Manager)', 'code' => 'SIG-SPN-7C2E19', 'time' => '23 Nov 2025, 14:15']
            ]
        ],
        [
            'id' => 2, 'event' => 'TechnoFest ITB 2025', 'sponsor' => 'TechSpace Co.',
            'status' => 'pending', 'nilai' => 'Rp 5.000.000', 'items' => 2, 'created_at' => '2025-11-27',
            'flags' => ['Menunggu TTD Pihak Sponsor (1/2)'],
            'mou' => [
                'number' => 'MOU/KRIDAYA/2025/002',
                'pasal1' => 'Pihak Kedua (TechSpace Co.) memberikan dukungan Cash Sponsor + sesi Workshop senilai Rp 5.000.000 untuk TechnoFest ITB 2025.',
                'pasal2' => 'Pihak Event menyediakan slot workshop 60 menit dan logo utama pada panggung.',
                'sig_event' => ['name' => 'Bagas Pratama (Ketua Pelaksana)', 'code' => 'SIG-EVT-3B8D10', 'time' => '28 Nov 2025, 09:12'],
                'sig_sponsor' => null
            ]
        ],
        [
            'id' => 3, 'event' => 'Campus Music Night 2025', 'sponsor' => 'BrewCo Nusantara',
            'status' => 'completed', 'nilai' => 'Rp 1.500.000', 'items' => 4, 'created_at' => '2025-11-10',
            'flags' => [],
            'mou' => [
                'number' => 'MOU/KRIDAYA/2025/003',
                'pasal1' => 'BrewCo Nusantara menyediakan 200 cup product sampling kopi & 1 tenant booth senilai Rp 1.500.000.',
                'pasal2' => 'Seluruh kewajiban dokumentasi dan laporan akhir telah terpenuhi 100%.',
                'sig_event' => ['name' => 'Reza Mahendra (PIC Sponsorship)', 'code' => 'SIG-EVT-5K1M90', 'time' => '11 Nov 2025, 11:05'],
                'sig_sponsor' => ['name' => 'Raka Pratama (Owner BrewCo)', 'code' => 'SIG-SPN-8P2L44', 'time' => '11 Nov 2025, 16:40']
            ]
        ]
    ];
    jsonResponse(['success' => true, 'data' => $deals]);
}

if ($action === 'audit_logs') {
    $logs = $pdo->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 50')->fetchAll();
    jsonResponse(['success' => true, 'data' => $logs]);
}

jsonResponse(['success' => false, 'message' => 'Action tidak dikenali.'], 404);
