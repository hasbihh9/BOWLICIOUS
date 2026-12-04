<?php
// proses_pemesanan.php
require 'koneksi.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $wa = trim($_POST['wa'] ?? '');
    $qty = (int)($_POST['qty'] ?? 0);
    $date = $_POST['date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $delivery_method = ($_POST['delivery_method'] ?? 'pickup') === 'delivery' ? 'delivery' : 'pickup';
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $payment_method = ($_POST['payment_method'] ?? 'cod') === 'qris' ? 'qris' : 'cod';
    $product_id = 1;

    if (empty($name) || empty($wa) || $qty <= 0 || empty($date)) {
        echo json_encode(["status" => "error", "message" => "Data wajib tidak lengkap atau tidak valid."]);
        exit;
    }
    if (strtotime($date) < strtotime(date('Y-m-d'))) {
        echo json_encode(["status" => "error", "message" => "Tanggal tidak boleh di masa lalu."]);
        exit;
    }
    if ($delivery_method === 'delivery' && empty($delivery_address)) {
        echo json_encode(["status" => "error", "message" => "Alamat pengantaran wajib diisi jika memilih Diantar Kurir."]);
        exit;
    }

    // Validasi & Upload Bukti Pembayaran jika memilih QRIS
    $proof_filename = null;
    if ($payment_method === 'qris') {
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(["status" => "error", "message" => "Silakan unggah foto/screenshot bukti pembayaran QRIS."]);
            exit;
        }

        $file = $_FILES['payment_proof'];
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(["status" => "error", "message" => "Ukuran file bukti bayar maksimal 5 MB."]);
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed_mimes[$mime])) {
            echo json_encode(["status" => "error", "message" => "Format bukti bayar harus berupa gambar JPG, PNG, atau WEBP."]);
            exit;
        }

        $upload_dir = __DIR__ . '/bukti_bayar/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $proof_filename = 'QRIS_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $allowed_mimes[$mime];
        if (!move_uploaded_file($file['tmp_name'], $upload_dir . $proof_filename)) {
            echo json_encode(["status" => "error", "message" => "Gagal menyimpan file bukti pembayaran."]);
            exit;
        }
    }

    try {
        $stmtProd = $pdo->prepare("SELECT name, price, is_available FROM products WHERE id = ?");
        $stmtProd->execute([$product_id]);
        $product = $stmtProd->fetch(PDO::FETCH_ASSOC);

        if (!$product || $product['is_available'] != 1) {
            echo json_encode(["status" => "error", "message" => "Produk tidak tersedia."]);
            exit;
        }

        $total_price = $product['price'] * $qty;
        $order_code = 'BWL' . strtoupper(substr(uniqid(), -5));

        $pdo->beginTransaction();

        $stmtOrder = $pdo->prepare("
            INSERT INTO orders (order_code, customer_name, whatsapp_number, delivery_method, delivery_address, pickup_date, notes, total_price, payment_method, payment_proof, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_konfirmasi')
        ");
        $stmtOrder->execute([
            $order_code,
            $name,
            $wa,
            $delivery_method,
            $delivery_method === 'delivery' ? $delivery_address : null,
            $date,
            $notes,
            $total_price,
            $payment_method,
            $proof_filename
        ]);
        $order_id = $pdo->lastInsertId();

        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $stmtItem->execute([$order_id, $product_id, $qty, $product['price']]);

        $pdo->commit();

        $label_kirim = $delivery_method === 'delivery' ? "Diantar Kurir ($delivery_address)" : "Ambil di Tempat (Pick-up)";
        $label_bayar = $payment_method === 'qris' ? "QRIS Digital (Bukti Terlampir)" : "Tunai / COD (PO)";

        $waBisnis = "6285782419964";
        $pesanWA = "Halo BOWLICIOUS,\nSaya ingin mengonfirmasi pesanan saya:\n\n"
                 . "*Kode:* $order_code\n"
                 . "*Nama:* $name\n"
                 . "*Pesanan:* {$product['name']} ($qty porsi)\n"
                 . "*Pengiriman:* $label_kirim\n"
                 . "*Tanggal:* $date\n"
                 . "*Pembayaran:* $label_bayar\n"
                 . "*Total:* Rp" . number_format($total_price, 0, ',', '.') . "\n\n"
                 . "Mohon konfirmasi pesanan saya. Terima kasih!";

        $wa_link = "https://wa.me/$waBisnis?text=" . urlencode($pesanWA);

        echo json_encode([
            "status"      => "success",
            "message"     => "Pesanan berhasil dicatat! Kode Pesanan Anda: $order_code",
            "order_code"  => $order_code,
            "receipt_url" => "struk.php?code=" . urlencode($order_code),
            "track_url"   => "lacak.php?code=" . urlencode($order_code),
            "wa_link"     => $wa_link
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["status" => "error", "message" => "Terjadi kesalahan sistem saat menyimpan pesanan."]);
    }
}
?>