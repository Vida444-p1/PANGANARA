<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userName = $_SESSION["user_name"] ?? "Pengguna";
$userEmail = $_SESSION["user_email"] ?? "";
$initials = "";

foreach (array_slice(preg_split('/\s+/', trim($userName)), 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personalisasi | PANANGARA</title>
    <link rel="stylesheet" href="../css/personalisasi.css?v=20261216b">
    <link rel="icon" type="image/png" href="../assets/favicon-panangaraku.png">

    <link rel="stylesheet" href="../css/feature-common.css?v=20261216b">
</head>
<body>
    <header class="feature-header simple-header">
        <a href="cek-label.php" class="header-brand"><img src="../assets/logo-panangaraku.png" alt="Logo panangaraku" width="40" height="40" class="brand-logo-img"><span class="brand-lockup-text"><span class="brand-name">PANANGARA</span><span class="brand-tagline">DATA KANDUNGAN PANGAN</span></span></a>
        <button type="button" class="profile-button" id="profileButton" aria-label="Buka profil">
            <span><?= htmlspecialchars($initials) ?></span>
        </button>
    </header>

    <aside class="profile-sidebar" id="profileSidebar">
        <div class="sidebar-header">
            <div>
                <span class="sidebar-label">AKUN</span>
                <h2>Profil</h2>
            </div>
            <button type="button" class="close-sidebar" id="closeSidebar" aria-label="Tutup profil">×</button>
        </div>
        <div class="sidebar-profile">
            <div class="large-initial"><?= htmlspecialchars($initials) ?></div>
            <h3><?= htmlspecialchars($userName) ?></h3>
            <p><?= htmlspecialchars($userEmail) ?></p>
        </div>
        <nav class="sidebar-menu" aria-label="Menu fitur">
            <a href="cek-label.php" class="sidebar-feature">
                <span>Cek Label</span>
                <small>Analisis kandungan pangan</small>
            </a>
            <a href="cek-fakta.php" class="sidebar-feature">
                <span>Cek Fakta</span>
                <small>Periksa informasi pangan</small>
            </a>
            <a href="cek-berita.php" class="sidebar-feature">
                <span>Cek Berita</span>
                <small>Periksa berita pangan</small>
            </a>
            <a href="personalisasi.php" class="sidebar-feature active">
                <span>Personalisasi</span>
                <small>Atur profil gizimu</small>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout-button">Keluar</a>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="personal-page">
        <section class="personal-heading">
            <span class="eyebrow">PERSONALISASI</span>
            <h1>Sesuaikan dengan dirimu.</h1>
            <p>
                Data ini dipakai untuk menyesuaikan hasil Cek Fakta dan Cek Label
                khusus untuk akunmu. Ini bukan diagnosis medis.
            </p>
        </section>

        <form class="personal-form" id="personalForm">
            <section class="personal-card" data-field="allergies">
                <h2>Alergi makanan</h2>
                <p>Pilih yang sesuai, atau tambahkan sendiri.</p>
                <div class="chip-group">
                    <button type="button" class="chip" data-value="Susu">Susu</button>
                    <button type="button" class="chip" data-value="Telur">Telur</button>
                    <button type="button" class="chip" data-value="Kacang tanah">Kacang tanah</button>
                    <button type="button" class="chip" data-value="Kacang pohon">Kacang pohon</button>
                    <button type="button" class="chip" data-value="Gandum">Gandum / gluten</button>
                    <button type="button" class="chip" data-value="Kedelai">Kedelai</button>
                    <button type="button" class="chip" data-value="Ikan">Ikan</button>
                    <button type="button" class="chip" data-value="Udang">Udang / kerang</button>
                    <button type="button" class="chip" data-value="Wijen">Wijen</button>
                </div>
                <input type="text" class="extra-input" placeholder="Lainnya, pisahkan dengan koma">
            </section>

            <section class="personal-card" data-field="health_conditions">
                <h2>Kondisi kesehatan</h2>
                <p>Dipakai untuk menyesuaikan batas gula, garam, dan lemak jenuh.</p>
                <div class="chip-group">
                    <button type="button" class="chip" data-value="Diabetes">Diabetes</button>
                    <button type="button" class="chip" data-value="Hipertensi">Hipertensi</button>
                    <button type="button" class="chip" data-value="Kolesterol tinggi">Kolesterol tinggi</button>
                    <button type="button" class="chip" data-value="Penyakit jantung">Penyakit jantung</button>
                    <button type="button" class="chip" data-value="Asam urat">Asam urat</button>
                    <button type="button" class="chip" data-value="Maag/GERD">Maag / GERD</button>
                    <button type="button" class="chip" data-value="Penyakit ginjal">Penyakit ginjal</button>
                </div>
                <input type="text" class="extra-input" placeholder="Lainnya, pisahkan dengan koma">
            </section>

            <section class="personal-card" data-goal>
                <h2>Tujuan</h2>
                <p>Pilih satu tujuan utama.</p>
                <div class="chip-group">
                    <button type="button" class="chip" data-value="diet">Diet / menurunkan berat badan</button>
                    <button type="button" class="chip" data-value="otot">Menambah massa otot</button>
                    <button type="button" class="chip" data-value="sehat">Menjaga kesehatan</button>
                </div>
            </section>

            <section class="personal-card" data-field="avoid_foods">
                <h2>Sensitivitas / makanan yang ingin dihindari</h2>
                <p>Bahan yang membuatmu tidak nyaman atau ingin kamu hindari.</p>
                <input type="text" class="extra-input" placeholder="Contoh: MSG, santan, pedas (pisahkan dengan koma)">
            </section>

            <section class="personal-card" data-field="nutrition_needs">
                <h2>Preferensi / kebutuhan nutrisi</h2>
                <p>Pilih yang kamu butuhkan.</p>
                <div class="chip-group">
                    <button type="button" class="chip" data-value="Rendah gula">Rendah gula</button>
                    <button type="button" class="chip" data-value="Rendah garam">Rendah garam</button>
                    <button type="button" class="chip" data-value="Rendah lemak">Rendah lemak</button>
                    <button type="button" class="chip" data-value="Rendah kalori">Rendah kalori</button>
                    <button type="button" class="chip" data-value="Tinggi protein">Tinggi protein</button>
                    <button type="button" class="chip" data-value="Tinggi serat">Tinggi serat</button>
                </div>
                <input type="text" class="extra-input" placeholder="Lainnya, pisahkan dengan koma">
            </section>

            <div class="personal-actions">
                <button type="submit" class="save-button" id="saveButton">Simpan personalisasi</button>
                <span class="save-status" id="saveStatus" role="status"></span>
            </div>
        </form>
    </main>

    <script src="../js/personalisasi.js?v=20261216b"></script>
</body>
</html>
