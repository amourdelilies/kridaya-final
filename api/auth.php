<?php
/**
 * KRIDAYA – Auth API (Register, Login, Verifikasi OTP)
 * Endpoint:
 *   POST api/auth.php?action=register
 *   POST api/auth.php?action=login
 *   POST api/auth.php?action=verify_otp
 */

session_start();
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$input  = getJsonInput();

if ($action === 'register') {
    $nama     = trim($input['nama'] ?? '');
    $email    = trim($input['email'] ?? '');
    $no_wa    = trim($input['no_wa'] ?? '');
    $password = $input['password'] ?? '';
    $role     = ($input['role'] ?? 'event') === 'sponsor' ? 'sponsor' : 'event';

    if (!$nama || !$email || !$no_wa || strlen($password) < 8) {
        jsonResponse(['success' => false, 'message' => 'Lengkapi semua data (password minimal 8 karakter).'], 400);
    }

    // Cek email sudah terdaftar
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Email sudah terdaftar.'], 409);
    }

    $otp  = (string) random_int(100000, 999999);
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users (nama, email, no_wa, password_hash, role, otp_code) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$nama, $email, $no_wa, $hash, $role, $otp]);
    $userId = (int) $pdo->lastInsertId();

    $_SESSION['pending_user_id'] = $userId;

    // Catatan: saat production, kirim $otp via API WhatsApp / PHPMailer
    jsonResponse([
        'success' => true,
        'message' => 'Registrasi berhasil. Kode OTP telah dibuat.',
        'user_id' => $userId,
        'demo_otp' => $otp
    ], 201);
}

if ($action === 'login') {
    $email    = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    if (!$email || !$password) {
        jsonResponse(['success' => false, 'message' => 'Email dan password wajib diisi.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role, verification_status, plan FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'message' => 'Email atau password salah.'], 401);
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role']    = $user['role'];
    unset($user['password_hash']);

    jsonResponse([
        'success' => true,
        'message' => 'Login berhasil.',
        'user'    => $user
    ]);
}

if ($action === 'verify_otp') {
    $userId = (int) ($input['user_id'] ?? ($_SESSION['pending_user_id'] ?? 0));
    $otp    = trim($input['otp'] ?? '');

    if (!$userId || strlen($otp) !== 6) {
        jsonResponse(['success' => false, 'message' => 'Kode OTP 6 digit tidak valid.'], 400);
    }

    $stmt = $pdo->prepare('SELECT id, otp_code, role FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['otp_code'] !== $otp) {
        jsonResponse(['success' => false, 'message' => 'Kode OTP salah.'], 400);
    }

    $pdo->prepare('UPDATE users SET otp_verified = 1, otp_code = NULL WHERE id = ?')->execute([$userId]);
    $_SESSION['user_id'] = $userId;
    $_SESSION['role']    = $user['role'];

    jsonResponse(['success' => true, 'message' => 'OTP terverifikasi.']);
}

jsonResponse(['success' => false, 'message' => 'Action tidak dikenali.'], 404);
