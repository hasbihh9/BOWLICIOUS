<?php
// lacak.php
require 'koneksi.php';

$query = trim($_GET['code'] ?? '');
$results = [];

if ($query !== '') {
    $stmt = $pdo->prepare("
        SELECT o.*, p.name AS product_name, oi.quantity
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.order_code = ? OR o.whatsapp_number = ?
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$query, $query]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$steps = [
    'menunggu_konfirmasi' => ['step' => 1, 'title' => 'Menunggu Konfirmasi', 'desc' => 'Pesanan & data pembayaran telah diterima sistem.'],
    'diproses'            => ['step' => 2, 'title' => 'Sedang Diproses / Dimasak', 'desc' => 'Dapur BOWLICIOUS sedang menyiapkan pesanan Anda.'],
    'diantar'             => ['step' => 3, 'title' => 'Sedang Diantar / Siap Diambil', 'desc' => 'Pesanan dalam perjalanan kurir atau siap diambil di lokasi.'],
    'selesai'             => ['step' => 4, 'title' => 'Pesanan Selesai', 'desc' => 'Pesanan telah diterima pelanggan. Selamat menikmati!']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="foto_produk/logo-bowlicious.png" type="image/x-icon" />
    <title>Lacak Pesanan | BOWLICIOUS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .track-section { background: var(--color-cream); min-height: 85vh; padding: 9rem 0 5rem; }
        .track-box { max-width: 720px; margin: 0 auto; background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .search-form { display: flex; gap: 10px; margin: 1.5rem 0 2rem; flex-wrap: wrap; }
        .search-form input { flex: 1; min-width: 220px; padding: 0.85rem 1rem; border: 2px solid #ddd; border-radius: 8px; font-size: 1rem; }
        .search-form input:focus { outline: none; border-color: var(--color-orange); }
        .order-track-card { border: 1px solid #e5e0d8; border-radius: 10px; padding: 1.5rem; margin-bottom: 1.5rem; background: #fcfbf9; }
        .track-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 1rem; margin-bottom: 1.2rem; flex-wrap: wrap; gap: 10px; }
        .timeline { list-style: none; padding-left: 0; position: relative; margin: 1.2rem 0; }
        .timeline li { position: relative; padding-left: 2.2rem; padding-bottom: 1.2rem; border-left: 3px solid #ddd; margin-left: 10px; }
        .timeline li:last-child { border-left: 3px solid transparent; padding-bottom: 0; }
        .timeline li::before {
            content: '';
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ddd;
            position: absolute;
            left: -10px;
            top: 2px;
        }
        .timeline li.done { border-left-color: var(--color-orange); }
        .timeline li.done::before { background: var(--color-orange); box-shadow: 0 0 0 4px rgba(242,140,56,0.2); }
        .timeline li.current::before { background: #28a745; box-shadow: 0 0 0 4px rgba(40,167,69,0.25); }
        .timeline h4 { font-family: 'Inter', sans-serif; text-transform: none; font-size: 1rem; margin: 0 0 3px; }
        .timeline p { font-size: 0.85rem; color: #666; margin: 0; }
        .cancel-alert { background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; font-weight: 600; }
    </style>
</head>
<body>
    <nav id="navbar" class="solid">
        <div class="nav-container">
            <a href="index.html" class="logo">
                <img src="foto_produk/logo-bowlicious.png" alt="Logo BOWLICIOUS" style="height: 40px; width: auto; vertical-align: middle; margin-right: 10px;">
                <span>BOWLICIOUS</span>
            </a>
            <button class="menu-toggle" id="mobile-menu"><i class="fas fa-bars"></i></button>
            <ul class="nav-menu" id="nav-menu">
                <li><a href="index.html" class="nav-link">Home</a></li>
                <li><a href="about.html" class="nav-link">About</a></li>
                <li><a href="menu.html" class="nav-link">Menu</a></li>
                <li><a href="pemesanan.html" class="nav-link">Pemesanan</a></li>
                <li><a href="lacak.php" class="nav-link active">Lacak Pesanan</a></li>
                <li><a href="testimoni.html" class="nav-link">Testimoni</a></li>
                <li><a href="pemesanan.html" class="btn btn-primary nav-cta">Pesan Sekarang</a></li>
            </ul>
        </div>
    </nav>

    <section class="track-section">
        <div class="container">
            <div class="track-box">
                <h1 class="section-title dark-text" style="font-size: 2.3rem; margin-bottom: 0.4rem;">LACAK STATUS PESANAN</h1>
                <p style="color: #666;">Masukkan <strong>Kode Pesanan</strong> (contoh: <code>BWL123AB</code>) atau <strong>Nomor WhatsApp</strong> yang digunakan saat memesan.</p>

                <form method="GET" action="lacak.php" class="search-form">
                    <input type="text" name="code" value="<?= htmlspecialchars($query) ?>" placeholder="Ketik Kode Pesanan atau Nomor WA..." required>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Lacak</button>
                </form>

                <?php if ($query !== ''): ?>
                    <?php if (count($results) > 0): ?>
                        <?php foreach ($results as $row): ?>
                            <div class="order-track-card">
                                <div class="track-header">
                                    <div>
                                        <span style="font-size: 0.8rem; color: #777;">KODE PESANAN</span>
                                        <h3 style="color: var(--color-orange); margin: 0; font-size: 1.5rem;"><?= htmlspecialchars($row['order_code']) ?></h3>
                                        <small style="color: #555;"><?= htmlspecialchars($row['customer_name']) ?> &bull; <?= htmlspecialchars($row['product_name']) ?> (<?= (int)$row['quantity'] ?> porsi)</small>
                                    </div>
                                    <a href="struk.php?code=<?= urlencode($row['order_code']) ?>" class="btn btn-primary" style="padding: 0.55rem 1rem; font-size: 0.85rem;">
                                        <i class="fas fa-receipt"></i> Lihat Struk
                                    </a>
                                </div>

                                <?php if ($row['status'] === 'dibatalkan'): ?>
                                    <div class="cancel-alert">
                                        <i class="fas fa-times-circle"></i> Pesanan ini telah dibatalkan. Hubungi WhatsApp admin jika ada pertanyaan.
                                    </div>
                                <?php else: ?>
                                    <?php $currentStep = $steps[$row['status']]['step'] ?? 1; ?>
                                    <ul class="timeline">
                                        <?php foreach ($steps as $key => $info): ?>
                                            <?php
                                                $cls = '';
                                                if ($info['step'] < $currentStep) $cls = 'done';
                                                elseif ($info['step'] === $currentStep) $cls = 'done current';
                                            ?>
                                            <li class="<?= $cls ?>">
                                                <h4><?= $info['title'] ?></h4>
                                                <p><?= $info['desc'] ?></p>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2rem; background: #f9f9f9; border-radius: 8px;">
                            <i class="fas fa-search" style="font-size: 2.5rem; color: #ccc; margin-bottom: 0.8rem;"></i>
                            <p style="color: #666; margin: 0;">Pesanan dengan kode/nomor <strong>"<?= htmlspecialchars($query) ?>"</strong> tidak ditemukan.</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer>
        <div class="container footer-content">
            <div class="footer-brand">
                <h2>BOWLICIOUS</h2>
                <p>Premium Modern Street Food.</p>
            </div>
            <div class="footer-links">
                <h4>Menu</h4>
                <ul>
                    <li><a href="index.html">Home</a></li>
                    <li><a href="about.html">About</a></li>
                    <li><a href="menu.html">Menu</a></li>
                    <li><a href="pemesanan.html">Pemesanan</a></li>
                    <li><a href="lacak.php">Lacak Pesanan</a></li>
                    <li><a href="testimoni.html">Testimoni</a></li>
                </ul>
            </div>
            <div class="footer-contact">
                <h4>Kontak Bisnis</h4>
                <p><i class="fas fa-map-marker-alt"></i> Jl. Raya Tol Jagorawi No.1, Ciawi, Kecamatan Ciawi, Kabupaten Bogor, Jawa Barat 16720</p>
                <p><i class="fab fa-whatsapp"></i> +6285782419964</p>
                <p><i class="fab fa-instagram"></i> @bow.licius</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <span id="currentYear"></span> BOWLICIOUS. All rights reserved.</p>
        </div>
    </footer>
    <script src="script.js"></script>
</body>
</html>