<?php

session_start();

if (
    !isset($_SESSION["user_id"])
) {
    header(
        "Location: login.php"
    );

    exit;
}

$userName =
    $_SESSION["user_name"]
    ?? "Pengguna";

$userEmail =
    $_SESSION["user_email"]
    ?? "";

$nameParts =
    preg_split(
        '/\s+/',
        trim($userName)
    );

$initials = "";

foreach (
    array_slice(
        $nameParts,
        0,
        2
    )
    as $part
) {
    $initials .=
        strtoupper(
            substr(
                $part,
                0,
                1
            )
        );
}

?>

<!DOCTYPE html>

<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Cek Fakta | PANANGARA</title>

    <link rel="icon" type="image/png" href="../assets/favicon-panangaraku.png">

    <link rel="stylesheet" href="../css/cek-fakta.css?v=20261216b">

    <link rel="stylesheet" href="../css/feature-common.css?v=20261216b">

</head>

<body>

        <header class="feature-header">
        <a href="cek-label.php" class="header-brand"><img src="../assets/logo-panangaraku.png" alt="Logo panangaraku" width="40" height="40" class="brand-logo-img"><span class="brand-lockup-text"><span class="brand-name">PANANGARA</span><span class="brand-tagline">DATA KANDUNGAN PANGAN</span></span></a>
        <nav class="feature-nav">
            <a href="cek-label.php">Cek Label</a>
            <a href="cek-fakta.php" class="active">Cek Fakta</a>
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
            <a href="cek-label.php" class="sidebar-feature">
                <span>Cek Label</span>
                <small>Analisis kandungan pangan</small>
            </a>

            <a href="cek-fakta.php" class="sidebar-feature active">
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

    <main class="fact-app">

        <aside class="history-panel">

            <button
                type="button"
                class="new-chat-button"
                id="newChatButton"
            >

                <span>＋</span>

                Cek fakta baru

            </button>

            <div class="history-title">
                Riwayat
            </div>

            <div
                class="history-list"
                id="historyList"
            >

                <div class="history-loading">
                    Memuat riwayat...
                </div>

            </div>

        </aside>

        <section class="chat-area">

            <div
                class="empty-state"
                id="emptyState"
            >

                <div class="fact-icon">
                    ✓
                </div>

                <h1>
                    Cek Fakta Pangan.
                </h1>

                <p>
                    Periksa informasi tentang makanan,
                    minuman, nutrisi, dan keamanan pangan
                    berdasarkan sumber yang dapat diverifikasi.
                </p>

                <div class="example-questions">

                    <button
                        type="button"
                        data-question="Benarkah MSG menyebabkan kanker?"
                    >
                        Benarkah MSG menyebabkan kanker?
                    </button>

                    <button
                        type="button"
                        data-question="Benarkah makan malam pasti membuat gemuk?"
                    >
                        Makan malam pasti bikin gemuk?
                    </button>

                    <button
                        type="button"
                        data-question="Benarkah minum air es membuat lemak membeku?"
                    >
                        Air es membuat lemak membeku?
                    </button>

                </div>

            </div>

            <div
                class="messages"
                id="messages"
            ></div>

            <div class="composer-wrapper">

                <form
                    class="composer"
                    id="factForm"
                >

                    <textarea
                        id="questionInput"
                        rows="1"
                        maxlength="500"
                        placeholder="Tanyakan klaim tentang makanan, nutrisi, atau keamanan pangan..."
                    ></textarea>

                    <button
                        type="submit"
                        id="sendButton"
                        aria-label="Kirim pertanyaan"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >

                            <path
                                d="M4 12h15"
                            ></path>

                            <path
                                d="m13 5 7 7-7 7"
                            ></path>

                        </svg>

                    </button>

                </form>

                <p class="composer-note">

                    Jawaban mengacu pada sumber pendukung yang tersedia.
                    Bukan pengganti saran tenaga kesehatan.

                </p>

            </div>

        </section>

    </main>

    <script src="../js/cek-fakta.js?v=20261216b"></script>

</body>

</html>
