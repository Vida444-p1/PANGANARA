<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userName = $_SESSION["user_name"] ?? "Pengguna";
$userEmail = $_SESSION["user_email"] ?? "";

$initials = "";

$nameParts = preg_split('/\s+/', trim($userName));

foreach ($nameParts as $part) {
    if ($part !== "") {
        $initials .= strtoupper(
            substr($part, 0, 1)
        );
    }

    if (strlen($initials) >= 2) {
        break;
    }
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Cek Label | PANANGARA
    </title>

    <link rel="icon" type="image/png" href="../assets/favicon-panangaraku.png">

    <link rel="stylesheet" href="../css/cek-label.css?v=20261216b">

    <link rel="stylesheet" href="../css/feature-common.css?v=20261216b">

</head>

<body>

        <header class="feature-header">
        <a href="cek-label.php" class="header-brand"><img src="../assets/logo-panangaraku.png" alt="Logo panangaraku" width="40" height="40" class="brand-logo-img"><span class="brand-lockup-text"><span class="brand-name">PANANGARA</span><span class="brand-tagline">DATA KANDUNGAN PANGAN</span></span></a>
        <nav class="feature-nav">
            <a href="cek-label.php" class="active">Cek Label</a>
            <a href="cek-fakta.php">Cek Fakta</a>
            <a href="cek-berita.php">Cek Berita</a>
        </nav>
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
            <a href="cek-label.php" class="sidebar-feature active">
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
            <a href="personalisasi.php" class="sidebar-feature">
                <span>Personalisasi</span>
                <small>Atur profil gizimu</small>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout-button">Keluar</a>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <main class="page">

        <section class="page-heading">

            <span class="eyebrow">
                CEK LABEL
            </span>

            <h1>
                Kenali isi
                <br>
                makananmu.
            </h1>

            <p>
                Masukkan informasi gizi yang tertera
                pada kemasan untuk melihat analisisnya.
            </p>

        </section>

        <section class="label-layout">

            <div class="label-card">

                <form id="labelForm">

                    <div class="form-group">

                        <label for="product_name">
                            Nama produk
                        </label>

                        <input
                            type="text"
                            id="product_name"
                            name="product_name"
                            required>

                    </div>

                    <div class="form-group">

                        <label>
                            Jenis produk
                        </label>

                        <div class="product-type">

                            <button
                                type="button"
                                class="type-button active"
                                data-type="food"
                            >
                                Makanan
                            </button>

                            <button
                                type="button"
                                class="type-button"
                                data-type="drink"
                            >
                                Minuman
                            </button>

                        </div>

                        <input
                            type="hidden"
                            id="product_type"
                            name="product_type"
                            value="food">

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="serving_size">
                                Takaran saji (g/ml)
                            </label>

                            <input
                                type="number"
                                id="serving_size"
                                name="serving_size"
                                min="0.1"
                                step="0.1"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="servings_per_package">
                                Sajian per kemasan
                            </label>

                            <input
                                type="number"
                                id="servings_per_package"
                                name="servings_per_package"
                                min="1"
                                step="1"
                                required>

                        </div>

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="energy">
                                Energi (kkal)
                            </label>

                            <input
                                type="number"
                                id="energy"
                                name="energy"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="protein">
                                Protein (g)
                            </label>

                            <input
                                type="number"
                                id="protein"
                                name="protein"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="fat">
                                Lemak total (g)
                            </label>

                            <input
                                type="number"
                                id="fat"
                                name="fat"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="saturated_fat">
                                Lemak jenuh (g)
                            </label>

                            <input
                                type="number"
                                id="saturated_fat"
                                name="saturated_fat"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="sugar">
                                Gula (g)
                            </label>

                            <input
                                type="number"
                                id="sugar"
                                name="sugar"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                        <div class="form-group">

                            <label for="sodium">
                                Natrium (mg)
                            </label>

                            <input
                                type="number"
                                id="sodium"
                                name="sodium"
                                min="0"
                                step="0.01"
                                required>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="composition">
                            Komposisi
                        </label>

                        <textarea
                            id="composition"
                            name="composition"
                            rows="5"
                            placeholder="Tuliskan komposisi yang tertera pada kemasan..."
                            required></textarea>

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            class="check-button"
                            id="checkButton"
                        >
                            Cek label
                        </button>

                        <button
                            type="button"
                            class="reset-button"
                            id="resetButton"
                        >
                            Hapus
                        </button>

                    </div>

                </form>

            </div>

            <div
                class="result-area"
                id="resultArea"
            >

                <div class="empty-result">

                    <span class="result-number">
                        01
                    </span>

                    <h2>
                        Hasil analisis
                    </h2>

                    <p>
                        Isi data nutrisi di sebelah kiri,
                        lalu tekan <strong>Cek label</strong>.
                    </p>

                </div>

            </div>

        </section>

    </main>

    <script src="../js/cek-label.js?v=20261216b"></script>

</body>

</html>
