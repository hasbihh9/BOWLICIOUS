<?php
// admin.php
session_start();
require 'koneksi.php';

// 1. LOGOUT
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// 2. LOGIN DARI DATABASE
$error_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error_msg = "Username dan kata sandi wajib diisi.";
    } else {
        try {
            $stmtUser = $pdo->prepare("SELECT id, username, password FROM admins WHERE username = ? LIMIT 1");
            $stmtUser->execute([$username]);
            $admin = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['is_admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: admin.php");
                exit;
            } else {
                $error_msg = "Username atau kata sandi salah.";
            }
        } catch (Exception $e) {
            $error_msg = "Terjadi kesalahan koneksi database.";
        }
    }
}

// 3. HALAMAN LOGIN
if (!isset($_SESSION['is_admin_logged_in']) || $_SESSION['is_admin_logged_in'] !== true) {
?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="shortcut icon" href="foto_produk/logo-bowlicious.png" type="image/x-icon" />
        <title>Login Admin | BOWLICIOUS</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body { font-family: 'Inter', sans-serif; background-color: #191919; height: 100vh; display: flex; justify-content: center; align-items: center; margin: 0; color: #fff; }
            .login-box { background: #FFFFFF; color: #191919; padding: 3rem; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); text-align: center; }
            .login-box h2 { font-family: 'Oswald', sans-serif; font-size: 2rem; margin-bottom: 0.5rem; color: #F28C38; letter-spacing: 1px; }
            .login-box p { color: #666; margin-bottom: 2rem; font-size: 0.95rem; }
            .form-group { text-align: left; margin-bottom: 1.25rem; }
            .form-group label { display: block; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.9rem; }
            .form-group input[type="text"],
            .password-wrapper input { width: 100%; padding: 0.8rem; border: 1px solid #ccc; border-radius: 6px; font-family: 'Inter', sans-serif; font-size: 1rem; box-sizing: border-box; }
            .password-wrapper { position: relative; }
            .password-wrapper input { padding-right: 2.8rem; }
            .form-group input:focus { outline: none; border-color: #F28C38; }
            .toggle-password { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #888; font-size: 1.05rem; }
            .btn-login { background: #F28C38; color: #fff; border: none; padding: 0.85rem; width: 100%; border-radius: 6px; font-family: 'Oswald', sans-serif; font-size: 1.1rem; cursor: pointer; letter-spacing: 1px; margin-top: 0.5rem; }
            .btn-login:hover { background: #d9772a; }
            .error { color: #dc3545; font-size: 0.85rem; margin-bottom: 1rem; background: #ffe6e6; padding: 10px; border-radius: 4px; border-left: 4px solid #dc3545; text-align: left; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2>BOWLICIOUS ADMIN</h2>
            <p>Masuk menggunakan akun administrator.</p>
            <?php if ($error_msg): ?>
                <div class="error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" required placeholder="••••••••">
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                </div>
                <button type="submit" class="btn-login">MASUK</button>
            </form>
        </div>
        <script>
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            togglePassword.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        </script>
    </body>
    </html>
<?php
    exit;
}

// 4. PROSES GANTI KATA SANDI ADMIN
$pw_alert = '';
$pw_alert_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $old_pw = $_POST['old_password'] ?? '';
    $new_pw = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';
    $admin_id = $_SESSION['admin_id'] ?? 0;

    if ($old_pw === '' || $new_pw === '' || $confirm_pw === '') {
        $pw_alert = "Semua kolom kata sandi wajib diisi.";
        $pw_alert_type = "error";
    } elseif (strlen($new_pw) < 6) {
        $pw_alert = "Kata sandi baru minimal harus 6 karakter.";
        $pw_alert_type = "error";
    } elseif ($new_pw !== $confirm_pw) {
        $pw_alert = "Konfirmasi kata sandi baru tidak cocok.";
        $pw_alert_type = "error";
    } else {
        try {
            $stmtCheck = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
            $stmtCheck->execute([$admin_id]);
            $currentAdmin = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($currentAdmin && password_verify($old_pw, $currentAdmin['password'])) {
                $hashedNewPw = password_hash($new_pw, PASSWORD_DEFAULT);
                $stmtUpdPw = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
                $stmtUpdPw->execute([$hashedNewPw, $admin_id]);
                $pw_alert = "Kata sandi berhasil diperbarui!";
                $pw_alert_type = "success";
            } else {
                $pw_alert = "Kata sandi lama Anda salah.";
                $pw_alert_type = "error";
            }
        } catch (Exception $e) {
            $pw_alert = "Gagal memperbarui kata sandi.";
            $pw_alert_type = "error";
        }
    }
}

// 5. PROSES UBAH STATUS PESANAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];
    $redirect_query = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
    try {
        $stmtUpdate = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmtUpdate->execute([$new_status, $order_id]);
        header("Location: admin.php" . $redirect_query);
        exit;
    } catch (Exception $e) {
        echo "<script>alert('Gagal memperbarui status!');</script>";
    }
}

// 6. FILTER & AMBIL DATA
$filter_bulan = trim($_GET['bulan'] ?? '');
$filter_pelanggan = trim($_GET['pelanggan'] ?? '');

$conditions = [];
$params = [];

if ($filter_bulan !== '') {
    $conditions[] = "DATE_FORMAT(o.created_at, '%Y-%m') = :bulan";
    $params[':bulan'] = $filter_bulan;
}
if ($filter_pelanggan !== '') {
    $conditions[] = "o.customer_name LIKE :pelanggan";
    $params[':pelanggan'] = '%' . $filter_pelanggan . '%';
}

$where_sql = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';

try {
    $sql = "
        SELECT o.id AS order_id, o.order_code, o.customer_name, o.whatsapp_number,
               o.delivery_method, o.delivery_address, o.pickup_date, o.total_price,
               o.payment_method, o.payment_proof, o.notes, o.status, o.created_at,
               p.name AS product_name, oi.quantity
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        JOIN products p ON oi.product_id = p.id
        $where_sql
        ORDER BY o.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Gagal mengambil data: " . $e->getMessage());
}

$total_keseluruhan = 0;
$total_porsi = 0;
foreach ($orders as $item) {
    if ($item['status'] !== 'dibatalkan') {
        $total_keseluruhan += (float)$item['total_price'];
        $total_porsi += (int)$item['quantity'];
    }
}

// 7. EXPORT EXCEL
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $label_bulan = $filter_bulan !== '' ? '_' . $filter_bulan : '_Semua_Waktu';
    $filename = "Laporan_Pesanan_BOWLICIOUS" . $label_bulan . "_" . date('Ymd') . ".xls";

    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    $status_labels = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diproses'            => 'Sedang Diproses',
        'diantar'             => 'Sedang Diantar / Siap Ambil',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan'
    ];
    $grand_total = 0;
    ?>
    <html xmlns:x="urn:schemas-microsoft-com:office:excel">
    <head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /></head>
    <body>
        <table border="1">
            <thead>
                <tr>
                    <th colspan="13" style="font-size: 16px; font-weight: bold; background-color: #F28C38; color: #FFFFFF; height: 35px;">
                        LAPORAN DATA PESANAN - BOWLICIOUS
                    </th>
                </tr>
                <tr style="background-color: #191919; color: #FFFFFF; font-weight: bold;">
                    <th>No</th>
                    <th>Kode Pesanan</th>
                    <th>Waktu Pesan</th>
                    <th>Nama Pelanggan</th>
                    <th>Nomor WhatsApp</th>
                    <th>Menu Pesanan</th>
                    <th>Porsi</th>
                    <th>Pengiriman</th>
                    <th>Alamat Antar</th>
                    <th>Tanggal</th>
                    <th>Pembayaran</th>
                    <th>Total Harga (Rp)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($orders) > 0): ?>
                    <?php $no = 1; foreach ($orders as $row): ?>
                        <?php if ($row['status'] !== 'dibatalkan') $grand_total += (float)$row['total_price']; ?>
                        <tr>
                            <td align="center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['order_code']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                            <td><?= htmlspecialchars($row['customer_name']) ?></td>
                            <td style="mso-number-format:'\@';"><?= htmlspecialchars($row['whatsapp_number']) ?></td>
                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                            <td align="center"><?= (int)$row['quantity'] ?></td>
                            <td><?= $row['delivery_method'] === 'delivery' ? 'Diantar Kurir' : 'Ambil di Tempat' ?></td>
                            <td><?= htmlspecialchars($row['delivery_address'] ?: '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($row['pickup_date'])) ?></td>
                            <td><?= strtoupper($row['payment_method']) ?></td>
                            <td align="right"><?= (float)$row['total_price'] ?></td>
                            <td><?= $status_labels[$row['status']] ?? $row['status'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight: bold; background-color: #FFF3CD;">
                        <td colspan="11" align="right">TOTAL KESELURUHAN HARGA:</td>
                        <td align="right"><?= $grand_total ?></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <tr><td colspan="13" align="center">Tidak ada data pesanan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </body>
    </html>
    <?php
    exit;
}

$export_params = $_GET;
$export_params['export'] = 'excel';
$export_url = 'admin.php?' . http_build_query($export_params);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="foto_produk/logo-bowlicious.png" type="image/x-icon" />
    <title>Admin Dashboard | BOWLICIOUS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Oswald:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --color-black: #191919; --color-orange: #F28C38; --color-cream: #F5F1E8; --color-white: #FFFFFF; }
        body { font-family: 'Inter', sans-serif; background-color: var(--color-cream); margin: 0; padding: 1.5rem; color: var(--color-black); }
        .admin-container { max-width: 1400px; margin: 0 auto; background: var(--color-white); padding: 2rem; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 3px solid var(--color-orange); padding-bottom: 1.2rem; flex-wrap: wrap; gap: 1rem; }
        .header-title { display: flex; align-items: center; gap: 15px; }
        .header-title i { font-size: 2rem; color: var(--color-orange); }
        h1 { font-family: 'Oswald', sans-serif; margin: 0; font-size: 2rem; letter-spacing: 1px; }
        .admin-badge { font-size: 0.85rem; color: #666; }
        .header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-action { color: var(--color-white); text-decoration: none; padding: 0.7rem 1.1rem; border-radius: 6px; font-family: 'Oswald', sans-serif; text-transform: uppercase; letter-spacing: 1px; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 6px; border: none; cursor: pointer; }
        .btn-excel { background: #1D6F42; }
        .btn-pw { background: #495057; }
        .btn-home { background: var(--color-black); }
        .btn-logout { background: #dc3545; }

        .alert-banner { padding: 1rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #d4edda; color: #155724; border-left: 5px solid #28a745; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 5px solid #dc3545; }

        .summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .summary-card { background: #f9f8f6; border: 1px solid #e5e0d8; border-left: 5px solid var(--color-orange); padding: 1rem 1.3rem; border-radius: 8px; }
        .summary-card.highlight { background: var(--color-black); color: var(--color-white); border-color: var(--color-black); border-left: 5px solid var(--color-orange); }
        .summary-card span { display: block; font-size: 0.78rem; text-transform: uppercase; opacity: 0.8; margin-bottom: 4px; font-weight: 600; }
        .summary-card strong { font-family: 'Oswald', sans-serif; font-size: 1.6rem; }
        .summary-card.highlight strong { color: var(--color-orange); }

        .filter-bar { background-color: #f9f8f6; border: 1px solid #e5e0d8; padding: 1rem 1.3rem; border-radius: 8px; margin-bottom: 1.2rem; display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 200px; }
        .filter-group label { font-size: 0.78rem; font-weight: 600; text-transform: uppercase; color: #555; }
        .filter-group input { padding: 0.6rem 0.8rem; border: 1px solid #ccc; border-radius: 6px; font-family: 'Inter', sans-serif; font-size: 0.9rem; }
        .btn-filter { background: var(--color-orange); color: #fff; border: none; padding: 0.65rem 1.2rem; border-radius: 6px; font-family: 'Oswald', sans-serif; cursor: pointer; }
        .btn-reset { background: #6c757d; color: #fff; text-decoration: none; padding: 0.65rem 1rem; border-radius: 6px; font-family: 'Oswald', sans-serif; }

        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 0.9rem 0.75rem; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        th { background-color: var(--color-black); color: var(--color-white); text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.5px; white-space: nowrap; }
        tfoot tr { background-color: #FFF3CD; border-top: 2px solid var(--color-orange); }
        tfoot td { padding: 1rem 0.75rem; font-weight: 700; }

        .badge-qty { background: var(--color-orange); color: #fff; padding: 3px 8px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; white-space: nowrap; }
        .badge-pay { padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; display: inline-block; }
        .pay-qris { background: #e0f2fe; color: #0369a1; }
        .pay-cod { background: #f3f4f6; color: #374151; }
        .proof-link { display: inline-block; margin-top: 4px; font-size: 0.78rem; color: #d9772a; font-weight: 600; text-decoration: underline; }
        .wa-link { color: #25D366; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; }
        .status-select { padding: 6px; border-radius: 4px; border: 1px solid #ccc; font-size: 0.82rem; font-weight: 600; cursor: pointer; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 999; justify-content: center; align-items: center; padding: 1rem; }
        .modal-overlay.active { display: flex; }
        .modal-card { background: #fff; width: 100%; max-width: 420px; border-radius: 12px; padding: 2rem; position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--color-orange); padding-bottom: 0.8rem; margin-bottom: 1.5rem; }
        .modal-header h3 { font-family: 'Oswald', sans-serif; margin: 0; }
        .modal-close { background: none; border: none; font-size: 1.3rem; cursor: pointer; }
        .modal-group { margin-bottom: 1rem; }
        .modal-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.4rem; }
        .modal-group input { width: 100%; padding: 0.7rem; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        .btn-save-pw { width: 100%; background: var(--color-orange); color: #fff; border: none; padding: 0.8rem; border-radius: 6px; font-family: 'Oswald', sans-serif; cursor: pointer; }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header">
            <div class="header-title">
                <i class="fas fa-clipboard-list"></i>
                <div>
                    <h1>PANEL ADMIN PESANAN</h1>
                    <div class="admin-badge">Admin: <strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></strong></div>
                </div>
            </div>
            <div class="header-actions">
                <a href="<?= htmlspecialchars($export_url) ?>" class="btn-action btn-excel"><i class="fas fa-file-excel"></i> Export Excel</a>
                <button type="button" class="btn-action btn-pw" id="openPwModal"><i class="fas fa-key"></i> Ubah Sandi</button>
                <a href="index.html" class="btn-action btn-home" target="_blank"><i class="fas fa-external-link-alt"></i> Lihat Web</a>
                <a href="admin.php?logout=1" class="btn-action btn-logout"><i class="fas fa-sign-out-alt"></i> Keluar</a>
            </div>
        </div>

        <?php if ($pw_alert !== ''): ?>
            <div class="alert-banner <?= $pw_alert_type === 'success' ? 'alert-success' : 'alert-error' ?>">
                <span><?= htmlspecialchars($pw_alert) ?></span>
            </div>
        <?php endif; ?>

        <div class="summary-cards">
            <div class="summary-card">
                <span><i class="fas fa-receipt"></i> Jumlah Transaksi</span>
                <strong><?= count($orders) ?> Pesanan</strong>
            </div>
            <div class="summary-card">
                <span><i class="fas fa-bowl-rice"></i> Total Porsi Terjual</span>
                <strong><?= $total_porsi ?> Porsi</strong>
            </div>
            <div class="summary-card highlight">
                <span><i class="fas fa-wallet"></i> Total Keseluruhan Harga</span>
                <strong>Rp<?= number_format($total_keseluruhan, 0, ',', '.') ?></strong>
            </div>
        </div>

        <form method="GET" action="admin.php" class="filter-bar">
            <div class="filter-group">
                <label for="pelanggan">Cari Nama Pelanggan</label>
                <input type="text" id="pelanggan" name="pelanggan" value="<?= htmlspecialchars($filter_pelanggan) ?>" placeholder="Ketik nama pelanggan...">
            </div>
            <div class="filter-group">
                <label for="bulan">Filter Per Bulan</label>
                <input type="month" id="bulan" name="bulan" value="<?= htmlspecialchars($filter_bulan) ?>">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Terapkan</button>
                <?php if ($filter_bulan !== '' || $filter_pelanggan !== ''): ?>
                    <a href="admin.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (count($orders) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kode & Struk</th>
                            <th>Pelanggan</th>
                            <th>Pesanan</th>
                            <th>Pengiriman & Tgl</th>
                            <th>Pembayaran</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $row): ?>
                            <?php
                                $bg_status = '#fff3cd';
                                if ($row['status'] === 'diproses') $bg_status = '#d1ecf1';
                                elseif ($row['status'] === 'diantar') $bg_status = '#cce5ff';
                                elseif ($row['status'] === 'selesai') $bg_status = '#d4edda';
                                elseif ($row['status'] === 'dibatalkan') $bg_status = '#f8d7da';
                            ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--color-orange);"><?= htmlspecialchars($row['order_code']) ?></strong><br>
                                    <small style="color:#777;"><?= date('d/m/y H:i', strtotime($row['created_at'])) ?></small><br>
                                    <a href="struk.php?code=<?= urlencode($row['order_code']) ?>" target="_blank" style="font-size:0.78rem; color:#191919; font-weight:600;">
                                        <i class="fas fa-receipt"></i> Struk
                                    </a>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($row['customer_name']) ?></strong><br>
                                    <a href="https://wa.me/<?= htmlspecialchars($row['whatsapp_number']) ?>" class="wa-link" target="_blank">
                                        <i class="fab fa-whatsapp"></i> <?= htmlspecialchars($row['whatsapp_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['product_name']) ?> <span class="badge-qty"><?= $row['quantity'] ?> porsi</span>
                                    <?php if (!empty($row['notes'])): ?>
                                        <div style="font-size:0.78rem; color:#666; font-style:italic; margin-top:3px;">Catatan: <?= htmlspecialchars($row['notes']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= $row['delivery_method'] === 'delivery' ? 'Diantar Kurir' : 'Ambil di Tempat' ?></strong><br>
                                    <small><?= date('d M Y', strtotime($row['pickup_date'])) ?></small>
                                    <?php if ($row['delivery_method'] === 'delivery' && !empty($row['delivery_address'])): ?>
                                        <div style="font-size:0.78rem; color:#555; max-width:190px; margin-top:2px;">
                                            <i class="fas fa-map-marker-alt" style="color:var(--color-orange);"></i> <?= htmlspecialchars($row['delivery_address']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['payment_method'] === 'qris'): ?>
                                        <span class="badge-pay pay-qris">QRIS DIGITAL</span><br>
                                        <?php if (!empty($row['payment_proof'])): ?>
                                            <a href="bukti_bayar/<?= urlencode($row['payment_proof']) ?>" target="_blank" class="proof-link">
                                                <i class="fas fa-image"></i> Lihat Bukti
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge-pay pay-cod">TUNAI / COD</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700;">Rp<?= number_format($row['total_price'], 0, ',', '.') ?></td>
                                <td>
                                    <form method="POST" action="" style="margin: 0;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                                        <select name="status" class="status-select" onchange="this.form.submit()" style="background-color: <?= $bg_status ?>;">
                                            <option value="menunggu_konfirmasi" <?= $row['status'] == 'menunggu_konfirmasi' ? 'selected' : '' ?>>Menunggu</option>
                                            <option value="diproses" <?= $row['status'] == 'diproses' ? 'selected' : '' ?>>Diproses / Dimasak</option>
                                            <option value="diantar" <?= $row['status'] == 'diantar' ? 'selected' : '' ?>>Sedang Diantar</option>
                                            <option value="selesai" <?= $row['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                            <option value="dibatalkan" <?= $row['status'] == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" style="text-align:right; font-family:'Oswald',sans-serif; font-size:1.05rem;">
                                TOTAL KESELURUHAN HARGA (<?= $total_porsi ?> Porsi Aktif/Selesai):
                            </td>
                            <td colspan="2" style="font-family:'Oswald',sans-serif; font-size:1.3rem; color:#d9772a;">
                                Rp<?= number_format($total_keseluruhan, 0, ',', '.') ?>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <h3 style="color: #777;">Tidak ada pesanan yang ditemukan.</h3>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal-overlay" id="pwModal">
        <div class="modal-card">
            <div class="modal-header">
                <h3>UBAH KATA SANDI ADMIN</h3>
                <button type="button" class="modal-close" id="closePwModal">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="change_password">
                <div class="modal-group">
                    <label>Kata Sandi Lama</label>
                    <input type="password" name="old_password" required>
                </div>
                <div class="modal-group">
                    <label>Kata Sandi Baru (Min. 6 karakter)</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                <div class="modal-group">
                    <label>Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" class="btn-save-pw">SIMPAN KATA SANDI BARU</button>
            </form>
        </div>
    </div>

    <script>
        const pwModal = document.getElementById('pwModal');
        document.getElementById('openPwModal').addEventListener('click', () => pwModal.classList.add('active'));
        document.getElementById('closePwModal').addEventListener('click', () => pwModal.classList.remove('active'));
    </script>
</body>
</html>