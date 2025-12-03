<?php
require 'koneksi.php';
cekLogin();
$read_only = isReadOnly();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Form Panen Digital<?= $read_only ? ' (Mode Lihat)' : '' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <style>
        /* --- STYLE KHUSUS MOBILE FORM --- */
        body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; padding-bottom: 100px; }
        
        .mobile-card {
            background: white; border-radius: 15px; padding: 20px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 15px;
        }
        .section-title { font-weight: 700; color: #0d6efd; margin-bottom: 15px; display: flex; align-items: center; }
        .section-title i { margin-right: 10px; background: #e7f1ff; padding: 8px; border-radius: 50%; }
        
        .form-label { font-size: 0.85rem; color: #666; font-weight: 600; }
        .form-control { border-radius: 8px; padding: 10px; border: 1px solid #dee2e6; }
        .form-control:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.15); }

        /* Grid Input Mobile (Scrollable) */
        .grid-scroller { overflow-x: auto; white-space: nowrap; padding-bottom: 10px; }
        .grid-box { display: inline-block; width: 160px; margin-right: 10px; vertical-align: top; }
        .grid-header { background: #343a40; color: white; text-align: center; padding: 5px; border-radius: 5px 5px 0 0; font-weight: bold; font-size: 0.9rem; }
        .grid-row { display: flex; border: 1px solid #ddd; border-top: none; }
        .grid-cell { padding: 5px; }
        .grid-cell input { text-align: center; font-weight: bold; }
        
        /* Tanda Tangan Canvas Mobile */
        .sig-pad { border: 2px dashed #ccc; border-radius: 10px; height: 120px; width: 100%; background: #fff; touch-action: none; }
        
        /* --- STYLE A4 (TERSEMBUNYI / GHOST ELEMENT) --- */
        #ghost-a4 {
            position: absolute; left: -9999px; top: 0;
            width: 297mm; min-height: 210mm; 
            background: white; padding: 10mm; color: black;
            font-family: 'Times New Roman', serif;
        }
        
        /* Table Style A4 */
        .tbl-a4 { width: 100%; border-collapse: collapse; font-size: 10pt; }
        .tbl-a4 td, .tbl-a4 th { border: 1px solid black; padding: 4px; }
        .input-a4 { border: none; border-bottom: 1px dotted black; width: 60%; font-family: inherit; background: transparent; }
        .grid-a4 { border: 2px solid black; margin-top: 5px; width: 100%; border-collapse: collapse; }
        .grid-a4 th { border-bottom: 2px solid black; background: #eee; }
        .b-double { border-right: 4px double black !important; }
        .inp-grid-a4 { width: 100%; border: none; text-align: center; background: transparent; font-size: 11pt; }
        
        /* Floating Save Button */
        .fab-save {
            position: fixed; bottom: 20px; left: 20px; right: 20px;
            background: linear-gradient(135deg, #0d6efd, #0056b3);
            color: white; padding: 15px; border-radius: 50px;
            text-align: center; font-weight: bold; font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
            cursor: pointer; z-index: 9999; border: none;
        }
        .fab-save:active { transform: scale(0.98); }
        .fab-save:disabled { opacity: 0.6; cursor: not-allowed; }
    </style>
</head>
<body>

<div class="container mt-3">
    <div class="d-flex align-items-center mb-3">
        <a href="index.php" class="btn btn-light rounded-circle shadow-sm me-3"><i class="fas fa-arrow-left"></i></a>
        <h5 class="mb-0 fw-bold">Form Panen Digital</h5>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-info"></i> Info Surat Jalan</div>
        <div class="row g-2">
            <div class="col-6"><label class="form-label">Unit</label><input type="text" id="m_unit" class="form-control" oninput="sync('unit')"></div>
            <div class="col-6"><label class="form-label">No. SPA</label><input type="text" id="m_spa" class="form-control" oninput="sync('spa')"></div>
            <div class="col-12"><label class="form-label">Peternak</label><input type="text" id="m_peternak" class="form-control" oninput="sync('peternak')"></div>
            <div class="col-12"><label class="form-label">Alamat Peternak</label><input type="text" id="m_alamat_peternak" class="form-control" oninput="sync('alamat_peternak')"></div>
        </div>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-truck"></i> Info Pengambilan</div>
        <div class="row g-2">
            <div class="col-12"><label class="form-label">Pelanggan</label><input type="text" id="m_pelanggan" class="form-control" oninput="sync('pelanggan')"></div>
            <div class="col-12"><label class="form-label">Alamat Pelanggan</label><input type="text" id="m_alamat" class="form-control" oninput="sync('alamat')"></div>
            <div class="col-6"><label class="form-label">Nopol</label><input type="text" id="m_nopol" class="form-control" oninput="sync('nopol')"></div>
            <div class="col-6"><label class="form-label">Sopir</label><input type="text" id="m_sopir" class="form-control" oninput="sync('sopir')"></div>
        </div>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-clock"></i> Waktu Panen</div>
        <div class="row g-2">
            <div class="col-6"><label class="form-label">Nomor</label><input type="text" id="m_nomor" class="form-control" oninput="sync('nomor')"></div>
            <div class="col-6"><label class="form-label">Tanggal</label><input type="text" class="form-control" value="<?= date('d/m/Y') ?>" readonly></div>
            <div class="col-4"><label class="form-label">Datang</label><input type="time" id="m_jam_datang" class="form-control" oninput="sync('jam_datang')"></div>
            <div class="col-4"><label class="form-label">Mulai</label><input type="time" id="m_jam_mulai" class="form-control" oninput="sync('jam_mulai')"></div>
            <div class="col-4"><label class="form-label">Selesai</label><input type="time" id="m_jam_selesai" class="form-control" oninput="sync('jam_selesai')"></div>
        </div>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-weight-hanging"></i> Data Timbangan</div>
        <p class="small text-muted mb-2">Geser ke kanan untuk mengisi kolom selanjutnya.</p>
        
        <div class="grid-scroller">
            <?php for($col=0; $col<6; $col++): ?>
            <div class="grid-box">
                <div class="grid-header">Kolom <?= $col+1 ?></div>
                <div class="border rounded p-1 bg-light">
                    <div class="d-flex text-center small text-muted mb-1">
                        <div style="width:20%">No</div><div style="width:40%">Ekor</div><div style="width:40%">Kg</div>
                    </div>
                    <?php for($row=1; $row<=10; $row++): $id = "c{$col}_r{$row}"; ?>
                    <div class="d-flex mb-1 align-items-center">
                        <div style="width:20%; text-align:center; font-weight:bold"><?= ($col*10)+$row ?></div>
                        <div style="width:40%" class="px-1"><input type="tel" id="m_e_<?= $id ?>" class="form-control form-control-sm text-center p-0" placeholder="0" onkeyup="syncGrid(<?= $col ?>, <?= $row ?>)"></div>
                        <div style="width:40%" class="px-1"><input type="number" step="0.01" id="m_k_<?= $id ?>" class="form-control form-control-sm text-center p-0" placeholder="0" onkeyup="syncGrid(<?= $col ?>, <?= $row ?>)"></div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
        
        <div class="alert alert-primary mt-3 mb-0">
            <div class="d-flex justify-content-between"><span>Total Ekor:</span> <strong id="m_tot_ekor">0</strong></div>
            <div class="d-flex justify-content-between"><span>Total Berat:</span> <strong id="m_tot_kg">0.00 Kg</strong></div>
        </div>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-box"></i> Potongan Berat</div>
        <div class="row align-items-center">
            <div class="col-8"><label class="form-label">Berat Keranjang / Susut (Kg)</label></div>
            <div class="col-4"><input type="number" step="0.1" id="m_keranjang" class="form-control fw-bold text-danger" placeholder="0" onkeyup="sync('keranjang')"></div>
        </div>
        <hr>
        <div class="text-center">
            <div class="text-muted small">BERAT BERSIH</div>
            <h2 class="fw-bold text-success" id="m_bersih">0.00 Kg</h2>
            <div class="badge bg-secondary" id="m_rata">Rata-rata: 0.00 Kg/Ekor</div>
        </div>
    </div>

    <div class="mobile-card">
        <div class="section-title"><i class="fas fa-signature"></i> Tanda Tangan</div>
        
        <label class="form-label mt-2">Sales Support</label>
        <canvas id="c_sig1" class="sig-pad"></canvas>
        <button class="btn btn-sm btn-outline-danger w-100 mt-1" onclick="clearSig('c_sig1', 'p_sig1')">Hapus</button>

        <label class="form-label mt-3">Peternak / Kandang</label>
        <canvas id="c_sig2" class="sig-pad"></canvas>
        <button class="btn btn-sm btn-outline-danger w-100 mt-1" onclick="clearSig('c_sig2', 'p_sig2')">Hapus</button>
        
        <label class="form-label mt-3">Pelanggan / Sopir</label>
        <canvas id="c_sig3" class="sig-pad"></canvas>
        <button class="btn btn-sm btn-outline-danger w-100 mt-1" onclick="clearSig('c_sig3', 'p_sig3')">Hapus</button>
    </div>
</div>

<button class="fab-save" onclick="generateJPG()">
    <i class="fas fa-camera me-2"></i> SIMPAN & DOWNLOAD JPG
</button>


<div id="ghost-a4">
    <table class="tbl-a4" style="border:none;">
        <tr>
            <td width="35%" style="border:1px solid black;">
                <b>JAPFA</b><br><small>PT CIOMAS ADISATWA</small><br><br>
                <table>
                    <tr><td>Unit</td><td>: <input class="input-a4" id="p_unit"></td></tr>
                    <tr><td>No. SPA</td><td>: <input class="input-a4" id="p_spa"></td></tr>
                    <tr><td>Peternak</td><td>: <input class="input-a4" id="p_peternak"></td></tr>
                    <tr><td>Alamat</td><td>: <input class="input-a4" id="p_alamat_peternak"></td></tr>
                </table>
            </td>
            <td width="35%" align="center" style="border:1px solid black;">
                <br><b><span style="font-size:14pt">BUKTI TIMBANG (BTPA)</span></b><br><br>
                <div style="text-align:left; font-size:9pt; margin-left:10px;">
                    Pelanggan: <input class="input-a4" id="p_pelanggan"><br>
                    Alamat: <input class="input-a4" id="p_alamat"><br>
                    Nopol: <input class="input-a4" id="p_nopol"><br>
                    Sopir: <input class="input-a4" id="p_sopir">
                </div>
            </td>
            <td width="30%" style="border:1px solid black;">
                Nomor: <input class="input-a4" id="p_nomor"><br>
                Tanggal: <?= date('d/m/Y') ?><br>
                Jam Datang: <input class="input-a4" id="p_jam_datang"><br>
                Jam Mulai: <input class="input-a4" id="p_jam_mulai"><br>
                Jam Selesai: <input class="input-a4" id="p_jam_selesai">
            </td>
        </tr>
    </table>

    <table class="grid-a4">
        <thead>
            <tr>
                <?php for($k=1; $k<=6; $k++): $cls = ($k==6)?'':'b-double'; ?>
                <th width="3%" style="border-right:1px solid black">No</th>
                <th width="5%" style="border-right:1px solid black">Ekor</th>
                <th width="8%" class="<?= $cls ?>">Kg</th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php for($row=1; $row<=10; $row++): ?>
            <tr>
                <?php for($col=0; $col<6; $col++): 
                    $no = ($col*10)+$row; $cls = ($col==5)?'':'b-double'; $id = "c{$col}_r{$row}";
                ?>
                <td align="center" style="border-right:1px solid black; border-bottom:1px solid #ccc"><?= $no ?></td>
                <td style="border-right:1px solid black; border-bottom:1px solid #ccc"><input class="inp-grid-a4" id="p_e_<?= $id ?>"></td>
                <td class="<?= $cls ?>" style="border-bottom:1px solid #ccc"><input class="inp-grid-a4" id="p_k_<?= $id ?>"></td>
                <?php endfor; ?>
            </tr>
            <?php endfor; ?>
            <tr style="background:#eee; font-weight:bold;">
                <?php for($c=0; $c<6; $c++): $cls = ($c==5)?'':'b-double'; ?>
                <td align="center" style="border-right:1px solid black; border-top:2px solid black">T</td>
                <td style="border-right:1px solid black; border-top:2px solid black"><input class="inp-grid-a4" id="sub_e_<?= $c ?>" readonly></td>
                <td class="<?= $cls ?>" style="border-top:2px solid black"><input class="inp-grid-a4" id="sub_k_<?= $c ?>" readonly></td>
                <?php endfor; ?>
            </tr>
        </tbody>
    </table>

    <table class="tbl-a4" style="margin-top:5px; border:1px solid black;">
        <tr>
            <td width="60%">
                <b style="color:blue">Barang diambil langsung oleh pembeli</b>
                <br><br>
                <table width="100%" style="text-align:center">
                    <tr>
                        <td width="33%" style="border:none">
                            <canvas id="p_sig1" width="100" height="60" style="border-bottom:1px solid black"></canvas><br><small>Sales Support</small>
                        </td>
                        <td width="33%" style="border:none">
                            <canvas id="p_sig2" width="100" height="60" style="border-bottom:1px solid black"></canvas><br><small>Peternak</small>
                        </td>
                        <td width="33%" style="border:none">
                            <canvas id="p_sig3" width="100" height="60" style="border-bottom:1px solid black"></canvas><br><small>Pelanggan</small>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="40%">
                <table width="100%" style="border:none">
                    <tr><td style="border:none">Jml Ekor</td><td style="border:none">: <span id="p_tot_ekor">0</span></td></tr>
                    <tr><td style="border:none">Berat Kotor</td><td style="border:none">: <span id="p_tot_kg">0.00</span> Kg</td></tr>
                    <tr><td style="border:none">Keranjang</td><td style="border:none">: <input class="input-a4" id="p_keranjang" style="width:50px"> Kg</td></tr>
                    <tr><td style="border-top:2px solid black; border-bottom:none"><b>Bersih</b></td><td style="border-top:2px solid black; border-bottom:none">: <b><span id="p_bersih">0.00</span> Kg</b></td></tr>
                    <tr><td style="border:none">Rata-rata</td><td style="border:none">: <span id="p_rata">0.00</span> Kg/Ek</td></tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<script>
    // --- 1. SINKRONISASI DATA (Mobile -> A4) ---
    function sync(id) {
        let val = document.getElementById('m_' + id).value;
        if(document.getElementById('p_' + id)) {
            document.getElementById('p_' + id).value = val;
        }
        if(id === 'keranjang') calculateAll();
    }

    function syncGrid(col, row) {
        let id = `c${col}_r${row}`;
        let ekor = document.getElementById(`m_e_${id}`).value;
        let kg = document.getElementById(`m_k_${id}`).value;
        document.getElementById(`p_e_${id}`).value = ekor;
        document.getElementById(`p_k_${id}`).value = kg;
        calculateAll();
    }

    function calculateAll() {
        let grandEkor = 0;
        let grandKg = 0;
        
        for(let c=0; c<6; c++) {
            let colE = 0; let colK = 0;
            for(let r=1; r<=10; r++) {
                let id = `c${c}_r${r}`;
                let e = parseInt(document.getElementById(`m_e_${id}`).value) || 0;
                let k = parseFloat(document.getElementById(`m_k_${id}`).value) || 0;
                colE += e; colK += k;
            }
            document.getElementById(`sub_e_${c}`).value = colE > 0 ? colE : '';
            document.getElementById(`sub_k_${c}`).value = colK > 0 ? colK.toFixed(2) : '';
            grandEkor += colE;
            grandKg += colK;
        }

        document.getElementById('m_tot_ekor').innerText = grandEkor;
        document.getElementById('p_tot_ekor').innerText = grandEkor;
        document.getElementById('m_tot_kg').innerText = grandKg.toFixed(2) + ' Kg';
        document.getElementById('p_tot_kg').innerText = grandKg.toFixed(2);
        
        let keranjang = parseFloat(document.getElementById('m_keranjang').value) || 0;
        let bersih = grandKg - keranjang;
        let rata = grandEkor > 0 ? (bersih/grandEkor) : 0;

        document.getElementById('m_bersih').innerText = bersih.toFixed(2) + ' Kg';
        document.getElementById('p_bersih').innerText = bersih.toFixed(2);
        document.getElementById('m_rata').innerText = "Rata-rata: " + rata.toFixed(3) + " Kg/Ekor";
        document.getElementById('p_rata').innerText = rata.toFixed(3);
    }

    // --- 2. TANDA TANGAN (CANVAS) ---
    function setupCanvas(canvasId, targetId) {
        let canvas = document.getElementById(canvasId);
        let ctx = canvas.getContext('2d');
        canvas.width = canvas.offsetWidth;
        canvas.height = canvas.offsetHeight;
        ctx.strokeStyle = "blue"; ctx.lineWidth = 2;
        let drawing = false;

        function copyToTarget() {
            let targetCanvas = document.getElementById(targetId);
            let targetCtx = targetCanvas.getContext('2d');
            targetCtx.clearRect(0, 0, targetCanvas.width, targetCanvas.height);
            targetCtx.drawImage(canvas, 0, 0, targetCanvas.width, targetCanvas.height);
        }

        const start = (x, y) => { drawing = true; ctx.beginPath(); ctx.moveTo(x, y); };
        const move = (x, y) => { if(drawing) { ctx.lineTo(x, y); ctx.stroke(); copyToTarget(); } };
        const end = () => { drawing = false; };

        canvas.addEventListener('touchstart', (e) => {
            e.preventDefault();
            let rect = canvas.getBoundingClientRect();
            start(e.touches[0].clientX - rect.left, e.touches[0].clientY - rect.top);
        }, {passive: false});
        canvas.addEventListener('touchmove', (e) => {
            e.preventDefault();
            let rect = canvas.getBoundingClientRect();
            move(e.touches[0].clientX - rect.left, e.touches[0].clientY - rect.top);
        }, {passive: false});
        canvas.addEventListener('touchend', end);
        canvas.addEventListener('mousedown', (e) => start(e.offsetX, e.offsetY));
        canvas.addEventListener('mousemove', (e) => move(e.offsetX, e.offsetY));
        canvas.addEventListener('mouseup', end);
    }

    function clearSig(sourceId, targetId) {
        let c1 = document.getElementById(sourceId);
        c1.getContext('2d').clearRect(0, 0, c1.width, c1.height);
        let c2 = document.getElementById(targetId);
        c2.getContext('2d').clearRect(0, 0, c2.width, c2.height);
    }

    // Init Canvas
    window.onload = function() {
        setupCanvas('c_sig1', 'p_sig1');
        setupCanvas('c_sig2', 'p_sig2');
        setupCanvas('c_sig3', 'p_sig3');
    };

    // --- 3. GENERATE JPG (OPTIMIZED - NO LAG!) ---
    function generateJPG() {
        const btn = document.querySelector('.fab-save');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
        showLoading();
        
        setTimeout(() => {
            html2canvas(document.getElementById("ghost-a4"), { 
                scale: 1.5,
                logging: false,
                useCORS: true
            }).then(canvas => {
                let link = document.createElement('a');
                link.download = 'BTPA_' + Date.now() + '.jpg';
                link.href = canvas.toDataURL("image/jpeg", 0.85);
                link.click();
                
                btn.innerHTML = '<i class="fas fa-check"></i> Berhasil!';
                btn.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
                
                setTimeout(() => {
                    btn.innerHTML = '<i class="fas fa-camera me-2"></i> SIMPAN & DOWNLOAD JPG';
                    btn.style.background = 'linear-gradient(135deg, #0d6efd, #0056b3)';
                    btn.disabled = false;
                }, 2000);
                hideLoading();
            }).catch(error => {
                console.error('Error:', error);
                alert('Gagal menyimpan. Coba lagi.');
                btn.innerHTML = '<i class="fas fa-camera me-2"></i> SIMPAN & DOWNLOAD JPG';
                btn.disabled = false;
                hideLoading();
            });
        }, 150);
    }
    
    function showLoading() {
        let overlay = document.getElementById('loadingOverlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100vh"><div style="background:white;padding:30px;border-radius:15px;box-shadow:0 5px 25px rgba(0,0,0,0.2);text-align:center"><div class="spinner-border text-primary mb-3" style="width:3rem;height:3rem"></div><h5 class="fw-bold">Sedang Memproses...</h5><p class="text-muted mb-0">Mohon tunggu</p></div></div>';
            overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:10000;display:none';
            document.body.appendChild(overlay);
        }
        overlay.style.display = 'block';
    }
    
    function hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) overlay.style.display = 'none';
    }
</script>

</body>
</html>