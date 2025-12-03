<?php
require 'koneksi.php';
cekLogin();

$user_id = getUserId();
$read_only = isReadOnly();

// Cek Siklus Aktif (FILTER BY user_id)
$q_siklus = mysqli_query($conn, "SELECT * FROM siklus WHERE user_id='$user_id' AND status='aktif' ORDER BY id DESC LIMIT 1");
$siklus = mysqli_fetch_assoc($q_siklus);

// PROSES SIMPAN KE DATABASE (HANYA JIKA BUKAN READ-ONLY)
if (isset($_POST['simpan_penjualan']) && $siklus && !$read_only) {
    $tgl        = $_POST['tanggal'];
    $no_do      = $_POST['no_do'];
    $bakul      = $_POST['nama_bakul'];
    $waktu      = $_POST['waktu_panen'];
    $jenis      = $_POST['jenis_panen'];
    $kg         = (float)str_replace(',', '', $_POST['kg_total']);
    $ekor       = (int)str_replace(',', '', $_POST['ekor_total']);
    $bw         = (float)$_POST['bw_rata2'];
    $harga      = (float)str_replace(',', '', $_POST['harga_per_kg']);
    $total      = (float)str_replace(',', '', $_POST['total_nominal']);
    $catatan    = $_POST['catatan'];

    $q = "INSERT INTO penjualan (user_id, id_siklus, tanggal, no_do, nama_bakul, waktu_panen, jenis_panen, kg_total, ekor_total, bw_rata2, harga_per_kg, total_bayar, catatan)
          VALUES ('$user_id', '$siklus[id]', '$tgl', '$no_do', '$bakul', '$waktu', '$jenis', '$kg', '$ekor', '$bw', '$harga', '$total', '$catatan')";

    if (mysqli_query($conn, $q)) {
        echo "<script>alert('Data Penjualan Tersimpan!'); window.location='index.php';</script>";
    } else {
        echo "<script>alert('Gagal: ".mysqli_error($conn)."');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Input Penjualan<?= $read_only ? ' (Mode Lihat)' : '' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; padding-bottom: 100px; }
        .readonly-banner { background: linear-gradient(135deg, #6610f2, #520dc2); color: white; padding: 10px 20px; text-align: center; font-weight: 600; }
        .card-form { border-radius: 15px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-label { font-weight: 600; font-size: 0.85rem; color: #555; }
        .input-group-text { background: #e9ecef; border: none; }
        .form-control { border: 1px solid #ddd; padding: 10px; }
        .form-control:focus { box-shadow: none; border-color: #0d6efd; }
        
        .nota-wrapper {
            background: white; width: 100%; max-width: 400px; margin: 20px auto;
            padding: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-radius: 5px;
            position: relative; border-top: 5px solid #0d6efd;
        }
        .nota-header { text-align: center; border-bottom: 2px dashed #ccc; padding-bottom: 15px; margin-bottom: 15px; }
        .nota-title { font-weight: 800; font-size: 1.2rem; text-transform: uppercase; color: #333; }
        .nota-sub { font-size: 0.9rem; color: #666; }
        .nota-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 0.95rem; }
        .nota-label { color: #666; }
        .nota-val { font-weight: 700; color: #000; text-align: right; }
        .nota-total { border-top: 2px dashed #ccc; margin-top: 10px; padding-top: 10px; font-size: 1.2rem; font-weight: 800; color: #0d6efd; }
        .nota-footer { text-align: center; margin-top: 20px; font-size: 0.8rem; color: #888; font-style: italic; }

        .btn-float-save {
            position: fixed; bottom: 20px; right: 20px; z-index: 100;
            padding: 15px 25px; border-radius: 50px; font-weight: bold;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
        }
    </style>
</head>
<body>

<?php if ($read_only): ?>
<div class="readonly-banner">
    <i class="fas fa-eye me-2"></i> MODE LIHAT DATA - Anda tidak dapat mengubah data
    &nbsp;&nbsp;|&nbsp;&nbsp;
    <a href="logout.php" class="text-white"><i class="fas fa-arrow-left me-1"></i> Kembali ke Admin Panel</a>
</div>
<?php endif; ?>

<div class="container mt-3">
    <div class="d-flex align-items-center mb-3">
        <a href="index.php" class="btn btn-light rounded-circle shadow-sm me-3"><i class="fas fa-arrow-left"></i></a>
        <h5 class="mb-0 fw-bold">Input Penjualan Ayam<?= $read_only ? ' (Lihat Saja)' : '' ?></h5>
    </div>

    <form method="POST" id="formJual">
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card card-form p-3">
                    <h6 class="text-primary fw-bold mb-3"><i class="fas fa-edit me-2"></i>Data Transaksi</h6>
                    
                    <input type="hidden" name="total_nominal" id="input_total_nominal">
                    
                    <div class="mb-2">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" id="tgl" class="form-control" value="<?= date('Y-m-d') ?>" onchange="updateNota()" <?= $read_only ? 'disabled' : 'required' ?>>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">Tonase (Kg)</label>
                            <input type="number" step="0.01" name="kg_total" id="kg" class="form-control fw-bold" placeholder="0.00" oninput="hitung()" <?= $read_only ? 'disabled' : 'required' ?>>
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Qty (Ekor)</label>
                            <input type="tel" name="ekor_total" id="ekor" class="form-control fw-bold" placeholder="0" oninput="hitung()" <?= $read_only ? 'disabled' : 'required' ?>>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">BW (Otomatis)</label>
                            <input type="number" step="0.001" name="bw_rata2" id="bw" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Harga / Kg (Rp)</label>
                            <input type="number" name="harga_per_kg" id="harga" class="form-control fw-bold text-success" placeholder="Rp 0" oninput="hitung()" <?= $read_only ? 'disabled' : 'required' ?>>
                        </div>
                    </div>

                    <div class="alert alert-primary mt-2 mb-3 text-center">
                        <small>Total Penjualan</small>
                        <h3 class="fw-bold mb-0" id="display_total">Rp 0</h3>
                    </div>

                    <hr>
                    <h6 class="text-muted fw-bold mb-3"><i class="fas fa-info-circle me-2"></i>Informasi Tambahan</h6>

                    <div class="mb-2">
                        <label class="form-label">Nomor DO</label>
                        <input type="text" name="no_do" id="do" class="form-control" placeholder="Nomor Surat Jalan" oninput="updateNota()" <?= $read_only ? 'disabled' : '' ?>>
                    </div>
                    
                    <div class="mb-2">
                        <label class="form-label">Nama Bakul / Pembeli</label>
                        <input type="text" name="nama_bakul" id="bakul" class="form-control" placeholder="Nama Pembeli" oninput="updateNota()" <?= $read_only ? 'disabled' : '' ?>>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">Waktu Panen</label>
                            <input type="time" name="waktu_panen" id="waktu" class="form-control" value="<?= date('H:i') ?>" oninput="updateNota()" <?= $read_only ? 'disabled' : '' ?>>
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Jenis Panen</label>
                            <select name="jenis_panen" id="jenis" class="form-select" onchange="updateNota()" <?= $read_only ? 'disabled' : '' ?>>
                                <option value="Panen Raya">Panen Raya (Habis)</option>
                                <option value="Penjarangan">Penjarangan (Partial)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Keterangan / Catatan</label>
                        <textarea name="catatan" id="catatan" class="form-control" rows="2" placeholder="Misal: Ayam sehat, pembayaran tunai" oninput="updateNota()" <?= $read_only ? 'disabled' : '' ?>></textarea>
                    </div>

                </div>
            </div>

            <div class="col-md-6 text-center">
                <label class="fw-bold text-muted mb-2">Preview Nota (Otomatis)</label>
                
                <div id="areaNota" class="nota-wrapper text-start">
                    <div class="nota-header">
                        <div class="nota-title">NOTA PENJUALAN</div>
                        <div class="nota-sub"><?= $siklus ? $siklus['nama_kandang'] : 'KANDANG AYAM' ?></div>
                        <small class="text-muted" id="view_tgl"><?= date('d F Y') ?></small>
                    </div>
                    
                    <div class="nota-row"><span>No. DO</span><span class="nota-val" id="view_do">-</span></div>
                    <div class="nota-row"><span>Pembeli</span><span class="nota-val" id="view_bakul">-</span></div>
                    <div class="nota-row"><span>Waktu</span><span class="nota-val" id="view_waktu">-</span></div>
                    <div class="nota-row"><span>Jenis</span><span class="nota-val" id="view_jenis">Panen Raya</span></div>
                    <hr style="margin: 10px 0; border-style: dashed;">
                    
                    <div class="nota-row"><span>Tonase</span><span class="nota-val"><span id="view_kg">0</span> Kg</span></div>
                    <div class="nota-row"><span>Jumlah</span><span class="nota-val"><span id="view_ekor">0</span> Ekor</span></div>
                    <div class="nota-row"><span>BW Rata-rata</span><span class="nota-val"><span id="view_bw">0.00</span> Kg</span></div>
                    <div class="nota-row"><span>Harga/Kg</span><span class="nota-val">Rp <span id="view_harga">0</span></span></div>
                    
                    <div class="nota-row nota-total">
                        <span>TOTAL</span>
                        <span>Rp <span id="view_total">0</span></span>
                    </div>

                    <div class="mt-3 p-2 bg-light rounded border border-secondary" style="font-size: 0.85rem;">
                        <b>Catatan:</b> <br> <span id="view_catatan">-</span>
                    </div>

                    <div class="nota-footer">
                        Terima kasih atas kerjasamanya.<br>
                        Dicetak otomatis oleh Sistem AyamPintar
                    </div>
                </div>

                <button type="button" onclick="downloadNota()" class="btn btn-warning w-100 fw-bold mt-3 shadow-sm">
                    <i class="fas fa-image me-2"></i> Simpan Nota ke Galeri
                </button>
            </div>
        </div>

        <?php if (!$read_only): ?>
        <button type="submit" name="simpan_penjualan" class="btn btn-primary btn-float-save" onclick="return confirm('Sudah download nota? Data akan disimpan ke database.')">
            <i class="fas fa-save me-2"></i> SIMPAN DATA
        </button>
        <?php endif; ?>
    </form>
</div>

<script>
    const formatRupiah = (number) => {
        return new Intl.NumberFormat('id-ID').format(number);
    }

    function hitung() {
        let kg = parseFloat(document.getElementById('kg').value) || 0;
        let ekor = parseInt(document.getElementById('ekor').value) || 0;
        let harga = parseFloat(document.getElementById('harga').value) || 0;

        let bw = 0;
        if (ekor > 0) {
            bw = kg / ekor;
        }
        document.getElementById('bw').value = bw.toFixed(3);

        let total = kg * harga;
        
        document.getElementById('display_total').innerText = "Rp " + formatRupiah(total);
        document.getElementById('input_total_nominal').value = total;

        updateNota(kg, ekor, bw, harga, total);
    }

    function updateNota(kg=null, ekor=null, bw=null, harga=null, total=null) {
        if(kg === null) kg = parseFloat(document.getElementById('kg').value) || 0;
        if(ekor === null) ekor = parseInt(document.getElementById('ekor').value) || 0;
        if(bw === null) bw = parseFloat(document.getElementById('bw').value) || 0;
        if(harga === null) harga = parseFloat(document.getElementById('harga').value) || 0;
        if(total === null) total = kg * harga;

        document.getElementById('view_tgl').innerText = document.getElementById('tgl').value;
        document.getElementById('view_do').innerText = document.getElementById('do').value || '-';
        document.getElementById('view_bakul').innerText = document.getElementById('bakul').value || '-';
        document.getElementById('view_waktu').innerText = document.getElementById('waktu').value;
        document.getElementById('view_jenis').innerText = document.getElementById('jenis').value;
        document.getElementById('view_catatan').innerText = document.getElementById('catatan').value || '-';

        document.getElementById('view_kg').innerText = kg.toLocaleString('id-ID');
        document.getElementById('view_ekor').innerText = ekor.toLocaleString('id-ID');
        document.getElementById('view_bw').innerText = bw.toFixed(3);
        document.getElementById('view_harga').innerText = formatRupiah(harga);
        document.getElementById('view_total').innerText = formatRupiah(total);
    }

    function downloadNota() {
        const area = document.getElementById("areaNota");
        window.scrollTo(0,0);
        
        html2canvas(area, {scale: 2}).then(canvas => {
            let link = document.createElement('a');
            link.download = 'Nota_Jual_' + Date.now() + '.jpg';
            link.href = canvas.toDataURL("image/jpeg", 0.9);
            link.click();
        });
    }
</script>

</body>
</html>