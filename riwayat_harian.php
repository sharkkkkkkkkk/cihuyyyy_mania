<?php
require 'koneksi.php';
cekLogin();

$user_id = getUserId();
$read_only = isReadOnly();

// Get active cycle
$q_siklus = mysqli_query($conn, "SELECT * FROM siklus WHERE user_id='$user_id' AND status='aktif' ORDER BY id DESC LIMIT 1");
$siklus = mysqli_fetch_assoc($q_siklus);

if (!$siklus) {
    header("Location: index.php");
    exit;
}

// Mode View: 'harian' or 'mingguan'
$view_mode = isset($_GET['view']) ? $_GET['view'] : 'harian';

// Pagination for Harian
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20; 
$offset = ($page - 1) * $limit;

// Logic Data
if ($view_mode == 'mingguan') {
    // Query Weekly Aggregation (Week 1 = Day 1-7, Week 2 = Day 8-14, etc.)
    // SQLite/MySQL compatible logic for grouping might differ, assuming MySQL here based on previous context.
    // Using CEIL(umur_hari / 7) to group by week.
    $q_weekly = mysqli_query($conn, "
        SELECT 
            CEIL(umur_hari / 7) as minggu_ke,
            MIN(tanggal) as tgl_mulai,
            MAX(tanggal) as tgl_akhir,
            SUM(mati) as total_mati,
            SUM(pakan_harian) as total_pakan,
            MAX(body_weight) as bw_akhir,
            COUNT(*) as hari_input
        FROM rekapan_harian 
        WHERE user_id='$user_id' AND id_siklus='$siklus[id]' 
        GROUP BY minggu_ke 
        ORDER BY minggu_ke DESC
    ");
} else {
    // Query Harian
    $q_count = mysqli_query($conn, "SELECT COUNT(*) as total FROM rekapan_harian WHERE user_id='$user_id' AND id_siklus='$siklus[id]'");
    $count_data = mysqli_fetch_assoc($q_count);
    $total_records = $count_data['total'];
    $total_pages = ceil($total_records / $limit);

    $q_hist = mysqli_query($conn, "SELECT * FROM rekapan_harian WHERE user_id='$user_id' AND id_siklus='$siklus[id]' ORDER BY tanggal DESC LIMIT $limit OFFSET $offset");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Input - <?= $siklus['nama_kandang'] ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', sans-serif; padding-bottom: 30px; }
        .header { background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; padding: 16px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header-brand { font-size: 18px; font-weight: 700; }
        .history-card { background: white; border-radius: 12px; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .nav-pills .nav-link.active { background-color: #4f46e5; }
        .nav-pills .nav-link { color: #4f46e5; }
        .week-badge { background-color: #e0e7ff; color: #4338ca; font-weight: bold; padding: 5px 10px; border-radius: 8px; }
    </style>
</head>
<body>

<div class="header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <a href="index.php" class="btn btn-sm btn-light me-2"><i class="fas fa-arrow-left"></i></a>
            <span class="header-brand">Riwayat & Laporan</span>
        </div>
        <span class="badge bg-light text-dark"><?= $siklus['nama_kandang'] ?></span>
    </div>
</div>

<div class="container-fluid px-3">
    
    <!-- Tab Navigation -->
    <ul class="nav nav-pills mb-4 justify-content-center">
        <li class="nav-item">
            <a class="nav-link <?= $view_mode == 'harian' ? 'active' : '' ?>" href="?view=harian">
                <i class="fas fa-list me-1"></i> Harian
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $view_mode == 'mingguan' ? 'active' : '' ?>" href="?view=mingguan">
                <i class="fas fa-calendar-week me-1"></i> Mingguan (7 Hari)
            </a>
        </li>
    </ul>

    <?php if ($view_mode == 'mingguan'): ?>
        <!-- VIEW MINGGUAN -->
        <?php if(mysqli_num_rows($q_weekly) > 0): ?>
            <?php while($w = mysqli_fetch_assoc($q_weekly)): ?>
                <div class="history-card border-start border-4 border-primary">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="week-badge">Minggu ke-<?= $w['minggu_ke'] ?></span>
                            <div class="small text-muted mt-1">
                                <?= date('d M', strtotime($w['tgl_mulai'])) ?> - <?= date('d M', strtotime($w['tgl_akhir'])) ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-secondary"><?= $w['hari_input'] ?> Hari Input</span>
                        </div>
                    </div>
                    
                    <div class="row text-center g-2">
                        <div class="col-4">
                            <div class="bg-light rounded p-2">
                                <strong class="text-danger"><?= number_format($w['total_mati']) ?></strong><br>
                                <small class="text-muted" style="font-size: 0.7rem;">Total Mati</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-light rounded p-2">
                                <strong class="text-primary"><?= number_format($w['total_pakan'], 1) ?></strong><br>
                                <small class="text-muted" style="font-size: 0.7rem;">Total Pakan</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-light rounded p-2">
                                <strong class="text-success"><?= number_format($w['bw_akhir'], 2) ?></strong><br>
                                <small class="text-muted" style="font-size: 0.7rem;">BW Akhir</small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info text-center">Belum ada data mingguan.</div>
        <?php endif; ?>

    <?php else: ?>
        <!-- VIEW HARIAN -->
        <div class="mb-3">
            <strong>Total: <?= number_format($total_records) ?> record</strong>
            <span class="text-muted ms-2">Halaman <?= $page ?> dari <?= $total_pages ?></span>
        </div>

        <?php if(mysqli_num_rows($q_hist) > 0): ?>
            <?php while($r = mysqli_fetch_assoc($q_hist)): ?>
            <div class="history-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <strong><?= date('d M Y', strtotime($r['tanggal'])) ?></strong>
                    <div>
                        <span class="badge bg-primary">Hari <?= $r['umur_hari'] ?></span>
                        <?php if (!$read_only): ?>
                        <a href="hapus_harian.php?id=<?= $r['id'] ?>" onclick="return confirm('Yakin hapus?')" class="text-danger ms-2" title="Hapus">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="row text-center g-2">
                    <div class="col-4">
                        <div class="bg-light rounded p-2">
                            <strong class="text-danger"><?= $r['mati'] ?></strong><br>
                            <small class="text-muted">Mati</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-light rounded p-2">
                            <strong class="text-primary"><?= $r['pakan_harian'] ?></strong><br>
                            <small class="text-muted">Pakan</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-light rounded p-2">
                            <strong class="text-success"><?= $r['body_weight'] ?></strong><br>
                            <small class="text-muted">BW</small>
                        </div>
                    </div>
                </div>
                <?php if($r['obat_harian']): ?>
                <div class="mt-2 small text-muted"><i class="fas fa-pills me-1"></i> <?= $r['obat_harian'] ?></div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?view=harian&page=<?= $page - 1 ?>">
                            <i class="fas fa-chevron-left"></i> Prev
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == $page): ?>
                        <li class="page-item active"><span class="page-link"><?= $i ?></span></li>
                        <?php elseif($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                        <li class="page-item"><a class="page-link" href="?view=harian&page=<?= $i ?>"><?= $i ?></a></li>
                        <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                        <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?view=harian&page=<?= $page + 1 ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>

        <?php else: ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                Belum ada input harian
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="index.php" class="btn btn-primary">
            <i class="fas fa-home me-2"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
