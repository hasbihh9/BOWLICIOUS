<?php
// struk.php
require 'koneksi.php';

$code = trim($_GET['code'] ?? '');
$order = null;

if ($code !== '') {
    $stmt = $pdo->prepare("
        SELECT o.*, p.name AS product_name, oi.quantity, oi.unit_price
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        WHERE o.order_code = ?
        LIMIT 1
    ");
    $stmt->execute([$code]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}

$status_map = [
    'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'color' => '#856404', 'bg' => '#fff3cd'],
    'diproses'            => ['label' => 'Sedang Diproses / Dimasak', 'color' => '#0c5460', 'bg' => '#d1ecf1'],
    'diantar'             => ['label' => 'Sedang Diantar / Siap Diambil', 'color' => '#004085', 'bg' => '#cce5ff'],
    'selesai'             => ['label' => 'Selesai', 'color' => '#155724', 'bg' => '#d4edda'],
    'dibatalkan'          => ['label' => 'Dibatalkan', 'color' => '#721c24', 'bg' => '#f8d7da']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="foto_produk/logo-bowlicious.png" type="image/x-icon" />
    <title>Struk Pembayaran <?= $order ? htmlspecialchars($order['order_code']) : '' ?> | BOWLICIOUS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #F5F1E8;
            color: #191919;
            margin: 0;
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .receipt-card {
            background: #FFFFFF;
            width: 100%;
            max-width: 480px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 2.2rem 2rem;
            border-top: 6px solid #F28C38;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #ddd;
            padding-bottom: 1.2rem;
            margin-bottom: 1.2rem;
        }
        .receipt-header img { height: 52px; margin-bottom: 6px; }
        .receipt-header h1 {
            font-family: 'Oswald', sans-serif;
            margin: 0;
            font-size: 1.8rem;
            letter-spacing: 1.5px;
        }
        .receipt-header p { margin: 4px 0 0; font-size: 0.85rem; color: #666; }
        .order-code-box {
            background: #191919;
            color: #fff;
            text-align: center;
            padding: 0.85rem;
            border-radius: 8px;
            margin-bottom: 1.2rem;
        }
        .order-code-box span { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: #ccc; }
        .order-code-box strong { font-family: 'Oswald', sans-serif; font-size: 1.6rem; color: #F28C38; letter-spacing: 2px; }
        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            font-size: 0.9rem;
            padding: 0.45rem 0;
        }
        .info-row span:first-child { color: #666; }
        .info-row strong { text-align: right; }
        .divider { border-top: 2px dashed #ddd; margin: 1rem 0; }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 1.15rem;
            font-weight: 700;
            padding-top: 0.5rem;
        }
        .total-row strong { font-family: 'Oswald', sans-serif; font-size: 1.6rem; color: #F28C38; }
        .status-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .receipt-footer {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.82rem;
            color: #777;
            border-top: 1px solid #eee;
            padding-top: 1rem;
        }
        .action-bar {
            width: 100%;
            max-width: 480px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 1.2rem;
        }
        .btn {
            padding: 0.8rem 1rem;
            border-radius: 8px;
            font-family: 'Oswald', sans-serif;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.95rem;
            text-align: center;
            text-decoration: none;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-print { background: #191919; color: #fff; }
        .btn-track { background: #F28C38; color: #fff; }
        .btn-back { grid-column: span 2; background: #e2dcd0; color: #191919; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-card { box-shadow: none; border: 1px solid #ccc; }
            .action-bar { display: none; }
        }
    </style>
</head>
<body>
    <?php if ($order): ?>
        <?php $st = $status_map[$order['status']] ?? ['label' => $order['status'], 'color' => '#333', 'bg' => '#eee']; ?>
        <div class="receipt-card">
            <div class="receipt-header">
                <img src="foto_produk/logo-bowlicious.png" alt="Logo BOWLICIOUS">
                <h1>BOWLICIOUS</h1>
                <p>Premium Modern Street Food<br>Ciawi, Kabupaten Bogor | WA: +6285782419964</p>
            </div>

            <div class="order-code-box">
                <span>Kode Struk / Pesanan</span>
                <strong><?= htmlspecialchars($order['order_code']) ?></strong>
            </div>

            <div class="info-row">
                <span>Waktu Transaksi</span>
                <strong><?= date('d M Y, H:i', strtotime($order['created_at'])) ?> WIB</strong>
            </div>
            <div class="info-row">
                <span>Nama Pelanggan</span>
                <strong><?= htmlspecialchars($order['customer_name']) ?></strong>
            </div>
            <div class="info-row">
                <span>No. WhatsApp</span>
                <strong><?= htmlspecialchars($order['whatsapp_number']) ?></strong>
            </div>
            <div class="info-row">
                <span>Metode Pengiriman</span>
                <strong><?= $order['delivery_method'] === 'delivery' ? 'Diantar Kurir' : 'Ambil di Tempat' ?></strong>
            </div>
            <?php if ($order['delivery_method'] === 'delivery' && !empty($order['delivery_address'])): ?>
                <div class="info-row">
                    <span>Alamat Antar</span>
                    <strong style="max-width: 60%;"><?= htmlspecialchars($order['delivery_address']) ?></strong>
                </div>
            <?php endif; ?>
            <div class="info-row">
                <span>Tanggal Pengambilan</span>
                <strong><?= date('d M Y', strtotime($order['pickup_date'])) ?></strong>
            </div>
            <div class="info-row">
                <span>Metode Pembayaran</span>
                <strong><?= $order['payment_method'] === 'qris' ? 'QRIS Digital' : 'Tunai / COD (PO)' ?></strong>
            </div>
            <div class="info-row">
                <span>Status Pembayaran</span>
                <strong>
                    <?php if ($order['payment_method'] === 'qris'): ?>
                        <?= $order['status'] === 'menunggu_konfirmasi' ? 'Menunggu Verifikasi Bukti' : 'Terverifikasi / Lunas' ?>
                    <?php else: ?>
                        <?= $order['status'] === 'selesai' ? 'Lunas (Tunai)' : 'Bayar Saat Ambil / COD' ?>
                    <?php endif; ?>
                </strong>
            </div>
            <div class="info-row">
                <span>Status Pesanan</span>
                <span class="status-pill" style="background: <?= $st['bg'] ?>; color: <?= $st['color'] ?>;">
                    <?= $st['label'] ?>
                </span>
            </div>

            <div class="divider"></div>

            <div class="info-row">
                <span><?= htmlspecialchars($order['product_name']) ?> (x<?= (int)$order['quantity'] ?>)</span>
                <strong>Rp<?= number_format($order['total_price'], 0, ',', '.') ?></strong>
            </div>
            <?php if (!empty($order['notes'])): ?>
                <div class="info-row">
                    <span>Catatan</span>
                    <em style="color: #555;"><?= htmlspecialchars($order['notes']) ?></em>
                </div>
            <?php endif; ?>

            <div class="divider"></div>

            <div class="total-row">
                <span>TOTAL BAYAR</span>
                <strong>Rp<?= number_format($order['total_price'], 0, ',', '.') ?></strong>
            </div>

            <div class="receipt-footer">
                Simpan kode pesanan <strong><?= htmlspecialchars($order['order_code']) ?></strong> untuk melacak status pesanan Anda.<br>
                Terima kasih telah memesan di BOWLICIOUS!
            </div>
        </div>

        <div class="action-bar">
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> Cetak / PDF</button>
            <a href="lacak.php?code=<?= urlencode($order['order_code']) ?>" class="btn btn-track"><i class="fas fa-shipping-fast"></i> Lacak Pesanan</a>
            <a href="pemesanan.html" class="btn btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Pemesanan</a>
        </div>
    <?php else: ?>
        <div class="receipt-card" style="text-align: center;">
            <i class="fas fa-receipt" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
            <h2>Struk Tidak Ditemukan</h2>
            <p style="color: #666;">Kode pesanan tidak valid atau belum dimasukkan.</p>
            <a href="lacak.php" class="btn btn-track" style="margin-top: 1rem;">Cari Pesanan Anda</a>
        </div>
    <?php endif; ?>
</body>
</html>