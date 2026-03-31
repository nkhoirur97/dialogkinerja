<!DOCTYPE html>
<html>
<head>
    <style>
        @page { margin: 1cm; }
        body { font-family: Arial, sans-serif; font-size: 12pt; }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            border: 1px solid black !important; 
        }
        
        /* Header: Latar Hitam, Tulisan Putih */
        thead tr th { 
            background-color: #E9E9E9 !important; 
            color: #000000 !important; 
            border: 1px solid black !important; 
            padding: 12px 5px;
            text-align: center;
            vertical-align: middle !important;
        }

        /* Border tebal untuk semua sel */
        th, td { 
            border: 1px solid black !important; 
            padding: 8px 5px; 
            vertical-align: top; 
            word-wrap: break-word; 
        }

        .text-center { text-align: center; }
        .row-pimpinan { background-color: #d1e7dd !important; font-weight: bold; }
        .kolom-kosong { background-color: #e9ecef !important; } /* Warna abu-abu untuk kolom kosong */
        
        /* Garis bawah thead yang tegas */
        thead { border-bottom: 2px solid black; }

        tr {
            page-break-inside: avoid;
        }
        thead {
            display: table-header-group; /* Judul kolom muncul lagi di setiap halaman baru */
        }

        .area-ttd {
            margin-left: 20cm;
            text-align: left; 
        }

        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
        }

        .clear {
            clear: both;
        }

        .nama-pejabat {
            margin-bottom: 0; 
            padding-bottom: 0;
            font-weight: bold; 
        }

        .nama-pejabat + p {
            margin-top: 0;    
            padding-top: 0;
        }
    </style>
</head>
<body>
    <h3 class="text-center">MATRIKS HASIL DIALOG KINERJA</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Pegawai<br>NIP<br>Jabatan</th>
                <th colspan="<?= count($pimpinan_kinerja) ?>">INDIKATOR</th>
            </tr>
        </thead>
        <tbody>
    <?php foreach ($matriks_data as $index => $row): ?>
        <tr class="<?= ($row['level'] == 'pimpinan') ? 'row-pimpinan' : '' ?>">
            <td class="text-center" style="width: 20px; vertical-align: top; border: 1px solid #000;"><?= $index + 1 ?></td>
            
            <td style="width: 280px; vertical-align: top; border: 1px solid #000; padding: 5px;">
                <strong><?= htmlspecialchars($row['nama']) ?></strong><br>
                <small style="color: #666;">NIP. <?= htmlspecialchars($row['nip']) ?></small><br>
                <small class="badge <?= $row['level'] == 'pimpinan' ? 'bg-success' : 'bg-secondary' ?>">
					<?= ucfirst($row['level']) ?>
				</small>
            </td>

            <?php foreach ($pimpinan_kinerja as $no => $pimp): ?>
                <?php 
                    // Logika penentuan class kolom kosong
                    $is_empty = ($row['level'] != 'pimpinan' && empty($row['isi_kolom'][$no]));
                    $class_empty = $is_empty ? 'kolom-kosong' : '';
                ?>
                <td class="<?= $class_empty ?>" style="vertical-align: top; border: 1px solid #000; padding: 5px;">
                    <?php if ($row['level'] == 'pimpinan'): ?>
                        <strong><?= htmlspecialchars($pimp['rhk']) ?></strong>
                    <?php else: ?>
                        <?php if (!empty($row['isi_kolom'][$no])): ?>
                            <div style="margin-bottom: 5px;"><?= htmlspecialchars($row['isi_kolom'][$no]['indikator']) ?></div>
                            <div style="margin-top: 5px; font-size: 12pt; border-top: 0.5px solid #ccc; padding-top: 2px;">
                                <strong>Target:</strong> <?= htmlspecialchars($row['isi_kolom'][$no]['target']) ?> <?= htmlspecialchars($row['isi_kolom'][$no]['satuan']) ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; color: #999; padding-top: 10px;">-</div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            <?php endforeach; ?>
        </tr>
    <?php endforeach; ?>
</tbody>
    </table>

    <br><br>

    <div class="area-ttd">
        <p>Tangerang, <?= date('d F Y') ?></p>
        <p>Pejabat Penilai,</p>
        <br><br><br><br>
        <p class="nama-pejabat" style="margin-bottom: 0; padding-bottom: 0;">
        <?= htmlspecialchars($pegawai->nama) ?>
        </p>
        <p style="margin-top: 0; padding-top: 0;">
        NIP. <?= htmlspecialchars($pegawai->nip) ?>
        </p>
    </div>

<div class="clear"></div>
</body>
</html>


