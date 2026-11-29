<?php
/**
 * KRIDAYA – Demo Data Seeder (Idempotent)
 * Menambahkan 2 akun demo presentasi + 15 sponsor terverifikasi + 8 event mahasiswa
 * Jalankan sekali di browser: https://kridaya.infinityfreeapp.com/api/seed_demo.php
 */

require_once __DIR__ . '/config.php';

$demoPassHash = password_hash('password123', PASSWORD_DEFAULT);

function ensureUser(PDO $pdo, string $nama, string $email, string $wa, string $hash, string $role, string $plan = 'free'): int {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    if ($existing) {
        // Pastikan password akun demo utama selalu cocok dengan 'password123'
        if (in_array($email, ['event@kridaya.id', 'sponsor@kridaya.id'], true)) {
            $pdo->prepare('UPDATE users SET password_hash = ?, otp_verified = 1, verification_status = "verified" WHERE id = ?')
                ->execute([$hash, $existing['id']]);
        }
        return (int) $existing['id'];
    }
    $stmt = $pdo->prepare(
        'INSERT INTO users (nama, email, no_wa, password_hash, role, otp_verified, verification_status, plan)
         VALUES (?, ?, ?, ?, ?, 1, "verified", ?)'
    );
    $stmt->execute([$nama, $email, $wa, $hash, $role, $plan]);
    return (int) $pdo->lastInsertId();
}

// ==========================================
// 1. 2 AKUN DEMO PRESENTASI UTAMA
// ==========================================
$demoEventUserId = ensureUser($pdo, 'Alya Halimah', 'event@kridaya.id', '081234567890', $demoPassHash, 'event', 'pro');
$demoSponsorUserId = ensureUser($pdo, 'Budi Santoso', 'sponsor@kridaya.id', '082198765432', $demoPassHash, 'sponsor', 'pro');

// ==========================================
// 2. DATA 15 SPONSOR TERVERIFIKASI (MULTI-PROVINSI & KATEGORI)
// ==========================================
$sponsorsList = [
    ['Budi Santoso', 'sponsor@kridaya.id', '082198765432', 'FoodNest Indonesia', 'F&B', 2019, 'Jawa Barat', 'Platform kuliner lokal yang mendukung UMKM makanan & aktif mensponsori event mahasiswa di Jawa Barat.', '1234567890123', 'foodnest.id', 'Produk/Sampling,Branding,Media Partner', 4.8, 12],
    ['Andi Wijaya', 'partnership@techspace.co', '081211112222', 'TechSpace Co.', 'Teknologi', 2018, 'DKI Jakarta', 'Penyedia solusi cloud & hardware untuk mahasiswa dan startup. Fokus pada seminar IT, hackathon, dan kompetisi teknologi.', '2345678901234', 'techspace.co', 'Cash Sponsor,Produk Tech,Workshop', 4.7, 15],
    ['Sari Kusuma', 'collab@batikraft.id', '085611112222', 'BatiKraft Studio', 'Fashion', 2020, 'DI Yogyakarta', 'Brand fashion batik modern yang menyasar Gen-Z. Cocok untuk event budaya, festival kreatif, dan pameran kampus.', '3456789012345', 'batikraft.id', 'Produk Fashion,Branding,Endorsement', 4.9, 9],
    ['Raka Pratama', 'brand@brewco.id', '081122334455', 'BrewCo Nusantara', 'F&B', 2017, 'Jawa Barat', 'Kopi spesialti lokal yang mendukung event kampus melalui booth kopi, refreshment panitia, dan product sampling gratis.', '4567890123456', 'brewco.id', 'Produk/Sampling,Stand Event,Branding', 4.7, 22],
    ['Dina Marlina', 'sponsor@edubuku.com', '081322334455', 'EduBuku Press', 'Pendidikan', 2015, 'Jawa Timur', 'Penerbit buku akademik & pengembangan diri. Aktif mendukung seminar nasional, webinar, dan lomba esai mahasiswa.', '5678901234567', 'edubuku.com', 'Media Partner,Hadiah Lomba,Branding', 4.6, 35],
    ['Nadia Putri', 'collab@glowskin.id', '087733445566', 'GlowSkin Beauty', 'Kecantikan', 2021, 'DKI Jakarta', 'Brand skincare lokal ramah kantong mahasiswa. Cocok untuk beauty class, talkshow perempuan, dan festival kampus.', '6789012345678', 'glowskin.id', 'Produk/Sampling,Booth,Endorsement', 4.5, 11],
    ['Dimas Aditya', 'sponsor@runnerfit.id', '081944556677', 'RunnerFit ID', 'Olahraga', 2020, 'Jawa Barat', 'Produsen perlengkapan olahraga dan jersey lokal. Fokus mensponsori turnamen futsal, basket, dan fun run kampus.', '7890123456789', 'runnerfit.id', 'Perlengkapan,Jersey,Cash Sponsor', 4.7, 14],
    ['Kevin Tan', 'partner@pixelstudio.id', '082255667788', 'PixelStudio Media', 'Media', 2019, 'DKI Jakarta', 'Agency kreatif & media anak muda. Menyediakan liputan media partner, dokumentasi foto/video, dan publikasi Reels/TikTok.', '8901234567890', 'pixelstudio.id', 'Media Partner,Dokumentasi,Konten Sosmed', 4.9, 19],
    ['Putu Mahendra', 'halo@dewataorganik.id', '081866778899', 'Dewata Organik', 'F&B', 2018, 'Bali', 'Minuman sehat berbahan herbal dan buah organik khas Bali. Mendukung event lingkungan, wellness, dan festival musik.', '9012345678901', 'dewataorganik.id', 'Produk/Sampling,Stand Event,Cash Sponsor', 4.8, 10],
    ['Fajar Nugroho', 'corp@finaku.id', '081277889900', 'FinaKu Digital', 'Keuangan', 2021, 'Banten', 'Aplikasi literasi keuangan & tabungan mahasiswa. Aktif menjadi sponsor utama seminar bisnis, pasar modal, dan kewirausahaan.', '1122334455667', 'finaku.id', 'Cash Sponsor,Pembicara,Workshop', 4.6, 13],
    ['Rizky Harahap', 'promo@medankopi.co', '085288990011', 'Sumatra Roast Co.', 'F&B', 2016, 'Sumatera Utara', 'Roastery kopi Arabika Sumatera Utara. Terbuka untuk sponsorship acara kampus, pameran UMKM, dan konser musik.', '2233445566778', 'sumatraroast.co', 'Produk/Sampling,Booth,Branding', 4.7, 16],
    ['Larasati Dewi', 'partner@semarangcraft.id', '085799001122', 'NusaWear Apparel', 'Fashion', 2019, 'Jawa Tengah', 'Vendor konveksi & streetwear lokal untuk lanyard, totebag, dan kaos kepanitiaan event kampus se-Indonesia.', '3344556677889', 'nusawear.id', 'Merchandise,Diskon Produksi,Branding', 4.8, 28],
    ['Hendra Salim', 'biz@celebescloud.id', '081144556677', 'Celebes Cloud', 'Teknologi', 2020, 'Sulawesi Selatan', 'Penyedia hosting & domain untuk komunitas developer dan mahasiswa IT di Indonesia Timur.', '4455667788990', 'celebescloud.id', 'Voucher Layanan,Cash Sponsor,Media Partner', 4.6, 8],
    ['Yusuf Rahman', 'csr@borneogreen.co.id', '081355667788', 'Borneo Green Energy', 'Lainnya', 2017, 'Kalimantan Timur', 'Perusahaan energi terbarukan dengan program CSR khusus lomba inovasi hijau dan pengabdian masyarakat mahasiswa.', '5566778899001', 'borneogreen.co.id', 'Cash Sponsor,Dana Hibah,Branding', 4.9, 7],
    ['Clara Wijaya', 'hello@skillupacademy.id', '087866778899', 'SkillUp Academy', 'Pendidikan', 2020, 'Jawa Timur', 'Platform bootcamp desain UI/UX dan coding. Menyediakan beasiswa kelas dan sertifikat sebagai hadiah lomba mahasiswa.', '6677889900112', 'skillupacademy.id', 'Beasiswa/Hadiah,Workshop,Media Partner', 4.8, 21]
];

$addedSponsors = 0;
foreach ($sponsorsList as $sp) {
    [$owner, $email, $wa, $usaha, $kat, $thn, $prov, $desc, $nib, $web, $jenis, $rating, $collab] = $sp;
    $uid = ensureUser($pdo, $owner, $email, $wa, $demoPassHash, 'sponsor');
    $check = $pdo->prepare('SELECT id FROM sponsors WHERE nama_usaha = ?');
    $check->execute([$usaha]);
    if (!$check->fetch()) {
        $ins = $pdo->prepare(
            'INSERT INTO sponsors (user_id, nama_usaha, kategori, tahun_berdiri, lokasi, deskripsi, nib, website, jenis_sponsorship, rating, total_kerjasama, is_verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $ins->execute([$uid, $usaha, $kat, $thn, $prov, $desc, $nib, $web, $jenis, $rating, $collab]);
        $addedSponsors++;
    }
}

// ==========================================
// 3. DATA 8 EVENT MAHASISWA (MULTI-PROVINSI & KATEGORI)
// ==========================================
$eventsList = [
    ['Alya Halimah', 'event@kridaya.id', '081234567890', 'TEDxCampus 2025', 'Seminar', 'Jawa Barat', 'Seminar inspiratif tahunan dengan target 500 peserta mahasiswa aktif usia 18–24 tahun dari 10+ universitas di Jawa Barat.', 'BEM Universitas X', '@tedxcampus.bdg'],
    ['Bagas Pratama', 'panitia@technofest.id', '081299001122', 'TechnoFest ITB 2025', 'Festival / Expo', 'Jawa Barat', 'Pameran teknologi dan inovasi mahasiswa terbesar di Bandung dengan target 1.200 pengunjung selama 2 hari.', 'Himpunan Teknik Informatika', '@technofest.id'],
    ['Sinta Maharani', 'humas@esainasional.id', '085699112233', 'Lomba Esai & Karya Tulis Nasional', 'Lomba / Kompetisi', 'DI Yogyakarta', 'Kompetisi karya tulis ilmiah tingkat nasional diikuti 400 tim mahasiswa dari 30+ perguruan tinggi.', 'UKM Penalaran UGM', '@esainasional.yk'],
    ['Reza Mahendra', 'info@campusmusicnight.id', '082188223344', 'Campus Music Night 2025', 'Konser / Hiburan', 'DKI Jakarta', 'Konser musik dan bazar kuliner UMKM mahasiswa dengan target 2.000 penonton di Jakarta Selatan.', 'BEM FEB Jakarta', '@campusmusicnight'],
    ['Nabila Aziza', 'event@uiuxworkshop.id', '087711224455', 'Bootcamp & Workshop UI/UX Design', 'Workshop', 'Jawa Timur', 'Pelatihan intensif desain produk digital selama 3 hari untuk 250 mahasiswa di Surabaya.', 'Komunitas Desain ITS', '@uiuxworkshop.sby'],
    ['Taufik Hidayat', 'sport@unairrun.id', '081377889911', 'Campus Charity Fun Run 5K', 'Olahraga', 'Jawa Timur', 'Lari santai 5K amal bersama 800 peserta mahasiswa dan umum di pusat kota Surabaya.', 'UKM Atletik Surabaya', '@charityrun5k.sby'],
    ['Komang Ayu', 'event@balicreativefest.id', '081833445566', 'Bali Youth Creative Expo', 'Festival / Expo', 'Bali', 'Festival ekonomi kreatif, fashion lokal, dan talkshow wirausaha muda dengan target 1.500 pengunjung.', 'BEM Denpasar', '@balicreativefest'],
    ['Fikri Alamsyah', 'webinar@bisnisdigital.id', '085244556677', 'Webinar Nasional Bisnis Digital & AI', 'Webinar', 'Sumatera Utara', 'Webinar online interaktif membahas peluang startup AI untuk mahasiswa, target 1.000 peserta se-Indonesia.', 'Himpunan Manajemen USU', '@bisnisdigital.mdn']
];

$addedEvents = 0;
foreach ($eventsList as $ev) {
    [$pic, $email, $wa, $namaEv, $kat, $prov, $desc, $org, $ig] = $ev;
    $uid = ensureUser($pdo, $pic, $email, $wa, $demoPassHash, 'event');
    $check = $pdo->prepare('SELECT id FROM events WHERE nama_event = ?');
    $check->execute([$namaEv]);
    if (!$check->fetch()) {
        $ins = $pdo->prepare(
            'INSERT INTO events (user_id, nama_event, kategori, lokasi, deskripsi, organisasi, sosial_media)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$uid, $namaEv, $kat, $prov, $desc, $org, $ig]);
        $addedEvents++;
    }
}

$totalSponsors = (int) $pdo->query('SELECT COUNT(*) FROM sponsors')->fetchColumn();
$totalEvents   = (int) $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn();

jsonResponse([
    'success' => true,
    'message' => 'Data demo berhasil ditambahkan!',
    'added' => [
        'sponsors' => $addedSponsors,
        'events'   => $addedEvents
    ],
    'totals' => [
        'sponsors' => $totalSponsors,
        'events'   => $totalEvents
    ],
    'demo_accounts' => [
        'event'   => ['email' => 'event@kridaya.id', 'password' => 'password123', 'role' => 'event'],
        'sponsor' => ['email' => 'sponsor@kridaya.id', 'password' => 'password123', 'role' => 'sponsor']
    ]
]);
