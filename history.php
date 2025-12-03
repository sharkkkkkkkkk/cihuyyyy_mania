<?php
require 'koneksi.php';
cekLogin();

$user_id = getUserId();
$read_only = isReadOnly();

// Ambil semua siklus yang sudah selesai (FILTER BY user_id)
$q_history = mysqli_query($conn, "SELECT * FROM siklus WHERE user_id='$user_id' AND status='selesai' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Siklus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; padding-bottom: 50px; }
        .navbar-custom { background: white; padding: 15px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .brand-text { font-weight: 800; font-size: 1.2rem; color: #212529; }
        .history-item { background: white; border-radius: 15px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); border-left: 5px solid #28a745; }
        .history-badge { background: #d4edda; color: #155724; padding: 5px 15px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; }
        .stat-box { background: #f8f9fa; border-radius: 10px; padding: 10px; text-align: center; }
        .stat-label { font-size: 0.75rem; color: #6c757d; font-weight: 600; }
        .stat-value { font-size: 1.1rem; font-weight: 800; color: #212529; }
    </style>
</head>
<body>

<nav class="navbar-custom d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center">
        <a href="index.php" class="btn btn-light rounded-circle me-3"><i class="fas fa-arrow-left"></i></a>
        <i class="fas fa-history text-success fa-lg me-2"></i>
        <span class="brand-text">Riwayat Siklus</span>
    </div>
    <div>
        <?php if (!$read_only): ?><a href="logout.php" class="btn btn-sm btn-outline-danger rounded-pill"><i class="fas fa-sign-out-alt"></i></a><?php endif; ?>
    </div>
</nav>

<div class="container mt-3">
    <?php if(mysqli_num_rows($q_history) == 0): ?>
    <div class="text-center py-5">
        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">Belum Ada Riwayat Siklus</h5>
        <p class="text-muted">Siklus yang sudah ditutup akan tampil di sini</p>
        <a href="index.php" class="btn btn-primary rounded-pill mt-2">Kembali ke Dashboard</a>
    </div>
    <?php else: ?>
    
    <?php while($siklus = mysqli_fetch_assoc($q_history)): 
        // Hitung statistik per siklus
        $q_stat = mysqli_query($conn, "
            SELECT 
                SUM(mati) as tot_mati, 
                SUM(pakan_harian) as tot_pakan, 
                MAX(body_weight) as last_bw, 
                MAX(umur_hari) as umur_panen
            FROM rekapan_harian 
            WHERE user_id='$user_id' AND id_siklus='$siklus[id]'
        ");
        $stat = mysqli_fetch_assoc($q_stat);
        
        // Data penjualan
        $q_jual = mysqli_query($conn, "
            SELECT 
                SUM(total_bayar) as omzet, 
                SUM(ekor_total) as ekor_jual, 
                SUM(kg_total) as kg_jual 
            FROM penjualan 
            WHERE user_id='$user_id' AND id_siklus='$siklus[id]'
        ");
        $jual = mysqli_fetch_assoc($q_jual);
        
        // Hitung FCR & IP
        $populasi_akhir = $siklus['populasi_awal'] - ($stat['tot_mati'] ?? 0) - ($jual['ekor_jual'] ?? 0);
        $biomassa_akhir = $populasi_akhir * ($stat['last_bw'] ?? 0);
        $biomassa_total = $biomassa_akhir + ($jual['kg_jual'] ?? 0);
        
        $fcr = ($biomassa_total > 0) ? round(($stat['tot_pakan'] ?? 0) / $biomassa_total, 3) : 0;
        
        $ip = 0;
        if($fcr > 0 && ($stat['umur_panen'] ?? 0) > 0) {
            $daya_hidup = (($siklus['populasi_awal'] - ($stat['tot_mati'] ?? 0)) / $siklus['populasi_awal']) * 100;
            $ip = round(($daya_hidup * ($stat['last_bw'] ?? 0) * 100) / ($fcr * ($stat['umur_panen'] ?? 0)));
        }
        
        // Ambil tanggal terakhir dari rekapan_harian sebagai tanggal selesai
        $q_tgl_selesai = mysqli_query($conn, "SELECT MAX(tanggal) as tgl_selesai FROM rekapan_harian WHERE user_id='$user_id' AND id_siklus='$siklus[id]'");
        $tgl_data = mysqli_fetch_assoc($q_tgl_selesai);
        
        $tgl_mulai = date('d M Y', strtotime($siklus['tanggal_mulai']));
        $tgl_selesai = $tgl_data['tgl_selesai'] ? date('d M Y', strtotime($tgl_data['tgl_selesai'])) : 'Ongoing';
    ?>
    <div class="history-item">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h5 class="fw-bold mb-1"><?= $siklus['nama_kandang'] ?></h5>
                <small class="text-muted">
                    <i class="fas fa-calendar me-1"></i> <?= $tgl_mulai ?> - <?= $tgl_selesai ?>
                    <span class="ms-2"><i class="fas fa-clock me-1"></i> <?= $stat['umur_panen'] ?? 0 ?> Hari</span>
                </small>
            </div>
            <span class="history-badge">SELESAI</span>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">Populasi Awal</div>
                    <div class="stat-value"><?= number_format($siklus['populasi_awal']) ?></div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">Total Mati</div>
                    <div class="stat-value text-danger"><?= number_format($stat['tot_mati'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">FCR</div>
                    <div class="stat-value text-info"><?= $fcr ?></div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">IP</div>
                    <div class="stat-value text-success"><?= $ip ?></div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">BW Akhir</div>
                    <div class="stat-value"><?= $stat['last_bw'] ?? 0 ?></div>
                </div>
            </div>
            <div class="col-4 col-md-2">
                <div class="stat-box">
                    <div class="stat-label">Terjual</div>
                    <div class="stat-value text-primary"><?= number_format($jual['ekor_jual'] ?? 0) ?></div>
                </div>
            </div>
        </div>

        <div class="alert alert-success mb-0">
            <strong><i class="fas fa-wallet me-2"></i> Omzet:</strong> 
            Rp <?= number_format($jual['omzet'] ?? 0, 0, ',', '.') ?>
            <span class="ms-3"><i class="fas fa-weight-hanging me-1"></i> <?= number_format($jual['kg_jual'] ?? 0, 2) ?> Kg</span>
        </div>
    </div>
    <?php endwhile; ?>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
