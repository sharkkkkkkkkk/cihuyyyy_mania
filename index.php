<?php
// ==========================================
// BAGIAN LOGIKA PHP (TIDAK ADA YANG DIUBAH)
// ==========================================
require 'koneksi.php';
cekLogin();

$user_id = getUserId();
$read_only = isReadOnly();

$q_siklus = mysqli_query($conn, "SELECT * FROM siklus WHERE user_id='$user_id' AND status='aktif' ORDER BY id DESC LIMIT 1");
$siklus = mysqli_fetch_assoc($q_siklus);

if (isset($_POST['simpan_harian']) && $siklus && !$read_only) {
    $tgl = $_POST['tanggal']; 
    $mati = (int) $_POST['mati'];
    $pakan = (float) $_POST['pakan'] * 50; // Konversi Sak ke KG
    $bw = (float) $_POST['bw'];
    $obat = mysqli_real_escape_string($conn, $_POST['obat']); 

    // Algoritma baru: Umur dihitung berurutan (1, 2, 3...) berdasarkan input terakhir
    // "ketika membuka kandang hitung 0 hari, ketika mulai input mulai dari hari ke 1"
    $q_last = mysqli_query($conn, "SELECT MAX(umur_hari) as max_umur FROM rekapan_harian WHERE id_siklus='$siklus[id]'");
    $d_last = mysqli_fetch_assoc($q_last);
    $umur = ($d_last['max_umur'] ?? 0) + 1;

    $q_insert = "INSERT INTO rekapan_harian (user_id, id_siklus, tanggal, umur_hari, mati, pakan_harian, body_weight, obat_harian) 
                 VALUES ('$user_id', '$siklus[id]', '$tgl', '$umur', '$mati', '$pakan', '$bw', '$obat')";
    
    if(mysqli_query($conn, $q_insert)){
        header("Location: index.php");
        exit;
    }
}

$stat = ['hidup' => 0, 'fcr' => 0, 'ip' => 0, 'sisa_pakan' => 0, 'umur' => 0, 'bw_last' => 0];
$sales = ['omzet' => 0, 'ekor' => 0, 'kg' => 0];

if ($siklus) {
    $q_data = mysqli_query($conn, "SELECT SUM(mati) as tot_mati, SUM(pakan_harian) as tot_pakan, MAX(body_weight) as last_bw, MAX(umur_hari) as last_umur FROM rekapan_harian WHERE user_id='$user_id' AND id_siklus='$siklus[id]'");
    $d = mysqli_fetch_assoc($q_data);

    $q_restock = mysqli_query($conn, "SELECT SUM(jumlah) as tot_masuk FROM stok_masuk WHERE user_id='$user_id' AND id_siklus='$siklus[id]' AND jenis='pakan'");
    $restock = mysqli_fetch_assoc($q_restock);
    
    $q_jual = mysqli_query($conn, "SELECT SUM(total_bayar) as omzet, SUM(ekor_total) as ekor_jual, SUM(kg_total) as kg_jual FROM penjualan WHERE user_id='$user_id' AND id_siklus='$siklus[id]'");
    $j = mysqli_fetch_assoc($q_jual);
    $sales['omzet'] = $j['omzet'] ?? 0;
    $sales['ekor'] = $j['ekor_jual'] ?? 0;
    $sales['kg'] = $j['kg_jual'] ?? 0;

    $total_stok_tersedia = $siklus['stok_pakan_awal'] + ($restock['tot_masuk'] ?? 0);
    $stat['sisa_pakan'] = $total_stok_tersedia - ($d['tot_pakan']??0);
    
    $populasi_kandang = $siklus['populasi_awal'] - ($d['tot_mati']??0) - $sales['ekor'];
    $stat['hidup'] = $populasi_kandang;
    
    $biomassa_kandang = $populasi_kandang * ($d['last_bw']??0);
    $biomassa_total = $biomassa_kandang + $sales['kg'];
    
    $stat['fcr'] = ($biomassa_total > 0) ? round(($d['tot_pakan']??0) / $biomassa_total, 3) : 0;
    
    if($stat['fcr'] > 0 && ($d['last_umur']??0) > 0) {
        $daya_hidup = (($siklus['populasi_awal'] - ($d['tot_mati']??0)) / $siklus['populasi_awal']) * 100;
        $stat['ip'] = round(($daya_hidup * ($d['last_bw']??0) * 100) / ($stat['fcr'] * ($d['last_umur']??0)));
    }

    $stat['umur'] = $d['last_umur'] ?? 0;
    $stat['bw_last'] = $d['last_bw'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#059669">
    <title>Dashboard - AyamPintar</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #059669 0%, #10b981 100%);
            --primary-color: #059669;
            --bg-light: #f3f4f6;
            --card-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }

        body { 
            background: var(--bg-light); 
            font-family: 'Poppins', sans-serif; 
            padding-bottom: 100px; 
            color: #1f2937;
        }

        /* HEADER SECTION */
        .mobile-header {
            background: var(--primary-gradient);
            padding: 20px 20px 60px 20px;
            color: white;
            border-bottom-left-radius: 30px;
            border-bottom-right-radius: 30px;
            position: relative;
            z-index: 1;
            box-shadow: 0 4px 15px rgba(5, 150, 105, 0.2);
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header-info h2 {
            font-weight: 700;
            font-size: 1.5rem;
            margin: 0;
        }

        .header-chip {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(5px);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
            margin-top: 8px;
        }

        /* MAIN CONTENT OVERLAP */
        .content-overlap {
            margin-top: -40px;
            padding: 0 20px;
            position: relative;
            z-index: 2;
        }

        /* STAT CARDS */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 16px;
            box-shadow: var(--card-shadow);
            transition: transform 0.2s;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:active { transform: scale(0.98); }

        .stat-icon {
            position: absolute;
            right: -10px;
            bottom: -10px;
            font-size: 3rem;
            opacity: 0.05;
            color: var(--primary-color);
        }

        .stat-label { 
            font-size: 0.75rem; 
            color: #6b7280; 
            font-weight: 500; 
            text-transform: uppercase; 
            letter-spacing: 0.5px;
        }
        
        .stat-value { 
            font-size: 1.4rem; 
            font-weight: 700; 
            margin-top: 2px; 
            color: #111827;
        }

        /* OMZET CARD */
        .omzet-card {
            background: linear-gradient(135deg, #1e293b, #334155);
            color: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 10px 25px rgba(30, 41, 59, 0.3);
        }

        /* ACTION GRID */
        .action-section-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #374151;
            display: flex;
            align-items: center;
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 25px;
        }

        .action-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #4b5563;
        }

        .action-btn-circle {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 8px;
            box-shadow: var(--card-shadow);
            transition: all 0.2s;
        }
        
        .action-item span { font-size: 0.75rem; font-weight: 500; text-align: center; }

        /* Color variations for buttons */
        .btn-input { background: #ecfdf5; color: #059669; }
        .btn-jual { background: #eff6ff; color: #2563eb; }
        .btn-stok { background: #fff7ed; color: #ea580c; }
        .btn-panen { background: #fef2f2; color: #dc2626; }

        /* LIST HISTORY */
        .history-card {
            background: white;
            border-radius: 16px;
            padding: 15px;
            margin-bottom: 12px;
            box-shadow: var(--card-shadow);
            border-left: 4px solid var(--primary-color);
        }

        /* BOTTOM NAV */
        .bottom-nav {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: white;
            padding: 12px 20px 25px;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-around;
            z-index: 1000;
            border-top-left-radius: 20px;
            border-top-right-radius: 20px;
        }

        .nav-btn {
            flex: 1;
            text-align: center;
            color: #9ca3af;
            text-decoration: none;
            font-size: 0.75rem;
            transition: color 0.3s;
        }

        .nav-btn i { font-size: 1.3rem; margin-bottom: 4px; display: block; }
        .nav-btn.active { color: var(--primary-color); font-weight: 600; }

        /* FAB (Floating Action Button) */
        .fab {
            position: fixed;
            bottom: 95px;
            right: 20px;
            width: 58px;
            height: 58px;
            background: var(--primary-gradient);
            color: white;
            border-radius: 50%;
            border: none;
            box-shadow: 0 4px 15px rgba(5, 150, 105, 0.4);
            font-size: 24px;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s;
        }
        .fab:active { transform: scale(0.9); }

        /* FORM MODALS */
        .form-control, .form-select {
            border-radius: 12px;
            padding: 12px;
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
            background-color: white;
        }
        .modal-content { border-radius: 24px; border: none; }
        .modal-header { border-bottom: none; padding-bottom: 0; }
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<?php if ($read_only): ?>
    <div class="alert alert-danger text-center m-0 rounded-0 small fw-bold">
        <i class="fas fa-eye me-1"></i> Mode Read Only (Hanya Lihat)
    </div>
<?php endif; ?>

<?php if (!$siklus): ?>
    <div class="mobile-header text-center" style="height: 100vh; border-radius: 0; display: flex; flex-direction: column; justify-content: center; align-items: center;">
        <div class="mb-4 bg-white p-4 rounded-circle" style="width: 120px; height: 120px; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-kiwi-bird fa-3x text-success"></i>
        </div>
        <h2 class="fw-bold mb-2">Belum Ada Siklus</h2>
        <p class="opacity-75 mb-4">Kandang Anda sedang kosong saat ini.</p>
        
        <?php if (!$read_only): ?>
        <button class="btn btn-light text-success fw-bold px-4 py-3 rounded-pill shadow-lg w-75" data-bs-toggle="modal" data-bs-target="#modalMulai">
            <i class="fas fa-plus me-2"></i> Mulai Ternak Baru
        </button>
        <?php endif; ?>
        
        <div class="mt-5">
            <a href="history.php" class="text-white text-decoration-none opacity-75 small">
                <i class="fas fa-history me-1"></i> Lihat Riwayat Panen
            </a>
            <?php if (!$read_only): ?>
            <span class="mx-2">|</span>
            <a href="logout.php" class="text-white text-decoration-none opacity-75 small">Logout</a>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>

    <div class="mobile-header">
        <div class="header-top">
            <div class="d-flex align-items-center">
                <div class="bg-white rounded-circle p-2 me-2 text-success">
                    <i class="fas fa-kiwi-bird"></i>
                </div>
                <span class="fw-bold">AyamPintar</span>
            </div>
            <div>
                <?php if (!$read_only): ?>
                    <a href="logout.php" class="text-white opacity-75"><i class="fas fa-sign-out-alt fa-lg"></i></a>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="header-info mt-3">
            <h1 class="mb-0 fw-bold"><?= $siklus['nama_kandang'] ?></h1>
            <div class="d-flex gap-2">
                <span class="header-chip"><i class="fas fa-calendar-day me-1"></i> Hari ke-<?= $stat['umur'] ?></span>
                <span class="header-chip"><i class="fas fa-paw me-1"></i> <?= number_format($stat['hidup']) ?> Ekor</span>
            </div>
        </div>
    </div>

    <div class="content-overlap">
        
        <div class="stat-grid">
            <div class="stat-card">
                <i class="fas fa-chart-line stat-icon"></i>
                <div class="stat-label">FCR (Rasio)</div>
                <div class="stat-value text-primary"><?= $stat['fcr'] ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-trophy stat-icon"></i>
                <div class="stat-label">Indeks (IP)</div>
                <div class="stat-value text-success"><?= $stat['ip'] ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-weight-hanging stat-icon"></i>
                <div class="stat-label">Bobot (BW)</div>
                <div class="stat-value text-warning"><?= $stat['bw_last'] ?> <small style="font-size:0.8rem">kg</small></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-cubes stat-icon"></i>
                <div class="stat-label">Sisa Pakan</div>
                <div class="stat-value text-danger">
                    <?= number_format($stat['sisa_pakan']) ?> <small style="font-size:0.8rem">kg</small>
                    <div style="font-size: 0.65rem; opacity: 0.7; font-weight: normal; margin-top: -2px;">
                        Est. <?= number_format($stat['sisa_pakan'] / 50, 1) ?> Sak
                    </div>
                </div>
            </div>
        </div>

        <div class="omzet-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="small opacity-75">Estimasi Penjualan</span>
                <i class="fas fa-wallet opacity-50"></i>
            </div>
            <h2 class="fw-bold mb-3">Rp <?= number_format($sales['omzet'], 0, ',', '.') ?></h2>
            <div class="row g-2 border-top border-secondary pt-3 mt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <div class="col-6">
                    <small class="d-block opacity-75 text-uppercase" style="font-size: 0.65rem;">Terjual (Ekor)</small>
                    <span class="fw-bold"><?= number_format($sales['ekor']) ?></span>
                </div>
                <div class="col-6">
                    <small class="d-block opacity-75 text-uppercase" style="font-size: 0.65rem;">Terjual (KG)</small>
                    <span class="fw-bold"><?= number_format($sales['kg'], 1) ?></span>
                </div>
            </div>
        </div>

        <?php if (!$read_only): ?>
        <div class="action-section-title">
            <i class="fas fa-bolt me-2 text-warning"></i> Aksi Cepat
        </div>
        <div class="action-grid">
            <a href="#" class="action-item" data-bs-toggle="modal" data-bs-target="#modalInput">
                <div class="action-btn-circle btn-input">
                    <i class="fas fa-pen"></i>
                </div>
                <span>Input</span>
            </a>
            <a href="jual.php" class="action-item">
                <div class="action-btn-circle btn-jual">
                    <i class="fas fa-coins"></i>
                </div>
                <span>Jual</span>
            </a>
            <a href="#" class="action-item" data-bs-toggle="modal" data-bs-target="#modalStok">
                <div class="action-btn-circle btn-stok">
                    <i class="fas fa-box-open"></i>
                </div>
                <span>Stok</span>
            </a>
            <a href="panen.php" class="action-item">
                <div class="action-btn-circle btn-panen">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <span>BTPA</span>
            </a>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="action-section-title mb-0">
                <i class="fas fa-history me-2 text-primary"></i> 5 Hari Terakhir
            </div>
            <a href="riwayat_harian.php" class="text-decoration-none small text-primary fw-bold">Semua</a>
        </div>

        <?php 
        // Menggunakan query LIMIT 5 seperti kode asli
        $hist = mysqli_query($conn, "SELECT * FROM rekapan_harian WHERE user_id='$user_id' AND id_siklus='$siklus[id]' ORDER BY tanggal DESC LIMIT 5");
        
        if(mysqli_num_rows($hist) > 0):
            while($r = mysqli_fetch_assoc($hist)): ?>
            <div class="history-card position-relative">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="fw-bold text-dark"><?= date('d M Y', strtotime($r['tanggal'])) ?></div>
                    <span class="badge bg-light text-dark border rounded-pill">Hari ke-<?= $r['umur_hari'] ?></span>
                </div>
                
                <div class="d-flex justify-content-between small text-muted mt-2">
                    <div class="text-center">
                        <i class="fas fa-skull text-danger me-1"></i> <?= $r['mati'] ?>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-utensils text-primary me-1"></i> <?= $r['pakan_harian'] ?>
                    </div>
                    <div class="text-center">
                        <i class="fas fa-weight text-warning me-1"></i> <?= $r['body_weight'] ?>
                    </div>
                </div>

                <?php if (!$read_only): ?>
                <a href="hapus_harian.php?id=<?= $r['id'] ?>" onclick="return confirm('Yakin hapus?')" class="position-absolute top-0 end-0 mt-2 me-2 text-danger opacity-50 p-2">
                    <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endwhile;
        else: ?>
            <div class="text-center py-4 text-muted small bg-white rounded-3">
                Belum ada data harian masuk.
            </div>
        <?php endif; ?>

        <?php if (!$read_only): ?>
        <div class="mt-4 mb-3 text-center">
            <a href="tutup_siklus.php?id=<?= $siklus['id'] ?>" class="btn btn-outline-danger w-100 rounded-pill" onclick="return confirm('Yakin tutup siklus? Pastikan semua data sudah benar.')">
                <i class="fas fa-lock me-2"></i> Tutup Siklus / Panen Raya
            </a>
        </div>
        
        <button class="fab" data-bs-toggle="modal" data-bs-target="#modalInput">
            <i class="fas fa-plus"></i>
        </button>
        <?php endif; ?>

    </div> <?php endif; // End if siklus ?>

<div class="bottom-nav">
    <a href="index.php" class="nav-btn active">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="jual.php" class="nav-btn">
        <i class="fas fa-money-bill-wave"></i>
        <span>Jual</span>
    </a>
    <a href="panen.php" class="nav-btn">
        <i class="fas fa-clipboard-list"></i>
        <span>Laporan</span>
    </a>
    <a href="history.php" class="nav-btn">
        <i class="fas fa-clock"></i>
        <span>Riwayat</span>
    </a>
</div>

<?php if (!$read_only && $siklus): ?>

<div class="modal fade" id="modalInput">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Input Harian</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">TANGGAL</label>
                        <input type="date" name="tanggal" class="form-control form-control-lg" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-muted fw-bold">MATI (Ekor)</label>
                            <input type="tel" name="mati" class="form-control form-control-lg" placeholder="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-muted fw-bold">BW RATA2 (Kg)</label>
                            <input type="number" step="0.001" name="bw" class="form-control form-control-lg" value="<?= $stat['bw_last'] ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">PAKAN TERPAKAI (Sak)</label>
                        <input type="number" step="0.01" name="pakan" class="form-control form-control-lg" placeholder="0.00" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small text-muted fw-bold">OBAT / VITAMIN (Opsional)</label>
                        <input type="text" name="obat" class="form-control form-control-lg" placeholder="Contoh: Vita Stress">
                    </div>
                    <button type="submit" name="simpan_harian" class="btn btn-primary w-100 py-3 shadow">SIMPAN DATA</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalStok">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Stok Gudang</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="tambah_stok.php" method="POST">
                    <input type="hidden" name="id_siklus" value="<?= $siklus['id'] ?>">
                    
                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">TANGGAL MASUK</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">JENIS STOK</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="jenis" id="optPakan" value="pakan" checked>
                            <label class="btn btn-outline-success" for="optPakan">Pakan</label>
                            
                            <input type="radio" class="btn-check" name="jenis" id="optObat" value="obat">
                            <label class="btn btn-outline-info" for="optObat">Obat/OVK</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-muted fw-bold">NAMA BARANG</label>
                        <input type="text" name="nama_item" class="form-control" placeholder="Cth: BR1 Comfeed">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label small text-muted fw-bold">SATUAN</label>
                            <select name="unit" id="unitSelect" class="form-select" onchange="updateStokDisplay()">
                                <option value="kg">KG</option>
                                <option value="sak">SAK (50kg)</option>
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small text-muted fw-bold">JUMLAH</label>
                            <input type="number" step="0.01" name="jumlah" id="jumlahStok" class="form-control" placeholder="0" oninput="updateStokDisplay()">
                        </div>
                    </div>

                    <div class="alert alert-warning small py-2" id="stokConvert" style="display:none;">
                        <i class="fas fa-calculator me-1"></i> Konversi: <strong><span id="totalKg">0</span> KG</strong>
                    </div>

                    <button class="btn btn-success w-100 py-3 shadow mt-3">TAMBAH KE GUDANG</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php if (!$read_only): ?>
<div class="modal fade" id="modalMulai">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Mulai Periode Baru</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form action="mulai_siklus.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nama Kandang</label>
                        <input type="text" name="kandang" class="form-control" placeholder="Contoh: Kandang 01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal DOC Masuk</label>
                        <input type="date" name="tgl_mulai" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Populasi Awal (Ekor)</label>
                        <input type="tel" name="populasi" class="form-control" placeholder="Jumlah bibit ayam" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok Pakan Awal</label>
                        <div class="input-group">
                            <input type="number" step="0.01" name="stok_pakan" class="form-control" placeholder="0" required>
                            <select name="satuan_pakan" class="form-select" style="max-width: 100px;">
                                <option value="sak" selected>SAK</option>
                                <option value="kg">KG</option>
                            </select>
                        </div>
                        <div class="form-text small text-muted"><i class="fas fa-info-circle me-1"></i> 1 Sak = 50 Kg (Otomatis dikonversi)</div>
                    </div>
                    <button class="btn btn-primary w-100 py-3">MULAI PERIODE</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi Menghitung Konversi Sak ke KG (Sama persis dengan kode lama, hanya UI dipercantik)
function updateStokDisplay() {
    const unit = document.getElementById('unitSelect').value;
    const jumlah = parseFloat(document.getElementById('jumlahStok').value) || 0;
    
    if (unit === 'sak') {
        const totalKg = jumlah * 50;
        document.getElementById('stokConvert').style.display = 'block';
        document.getElementById('totalKg').innerText = totalKg.toFixed(2);
    } else {
        document.getElementById('stokConvert').style.display = 'none';
    }
}
</script>

</body>
</html>