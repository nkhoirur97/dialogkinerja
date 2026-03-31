<div class="main-content">
    <div class="container-fluid" style="margin-top: 50px;">
        <h2><i class="bi bi-grid-3x3-gap"></i> Template 2: Matriks Pembagian Peran</h2>

        <form method="post" action="<?= base_url("dialog_kinerja/save/{$pegawai_id}/2") ?>">
            <div class="card mb-4">
                <div class="card-body">
                    <p><strong>OPD:</strong> <?= htmlspecialchars($pegawai->unor_induk_nama ?? 'Tidak tersedia') ?></p>
                    <p><strong>Nama Pimpinan:</strong> <?= htmlspecialchars($pegawai->nama) ?></p>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    Kontribusi terhadap IKI OPD (Matriks Peran)
                </div>
                <div class="card-body">
					<div class="mb-3 text-end">
						<a href="<?= base_url('dialog_kinerja/cetak_pdf/' . service('request')->getUri()->getSegment(3)) ?>" 
						target="_blank" 
						class="btn btn-danger btn-sm">
							<i class="fa fa-file-pdf"></i> Cetak PDF
						</a>
					</div>
                    <div class="table-responsive">
						<table class="table table-bordered" id="iki-table">
							<thead>
								<tr>
									<th rowspan="2" class="text-center" style="vertical-align: middle; width: 50px;">No</th>
									<th rowspan="2" class="text-center" style="vertical-align: middle; width: 300px;">
										Nama Pegawai<br>NIP<br>Jabatan
									</th>
									<th colspan="<?= count($pimpinan_kinerja) ?>" class="text-center align-middle">
										INDIKATOR
									</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($matriks_data as $index => $row): ?>
									<tr class="<?= ($row['level'] == 'pimpinan') ? 'row-pimpinan' : '' ?>">
										<td class="text-center"><?= $index + 1 ?></td>
										<td>
											<strong><?= htmlspecialchars($row['nama']) ?></strong><br>
											<small>NIP. <?= htmlspecialchars($row['nip']) ?></small><br>
											<span class="badge <?= $row['level'] == 'pimpinan' ? 'bg-success' : 'bg-secondary' ?>">
												<?= ucfirst($row['level']) ?>
											</span>
										</td>
										
										<?php foreach ($pimpinan_kinerja as $no => $pimp): ?>
											<?php if ($row['level'] == 'pimpinan'): ?>
												<td>
													<strong><?= htmlspecialchars($pimp['rhk']) ?></strong>
												</td>
											<?php else: ?>
												<?php if (!empty($row['isi_kolom'][$no])): ?>
													<td>
														<strong><?= htmlspecialchars($row['isi_kolom'][$no]['indikator']) ?></strong><br>
														<small>Target: <?= htmlspecialchars($row['isi_kolom'][$no]['target']) ?> <?= htmlspecialchars($row['isi_kolom'][$no]['satuan']) ?></small>
													</td>
												<?php else: ?>
													<td class="kolom-kosong text-center">
														<span style="color: #adb5bd;">-</span>
													</td>
												<?php endif; ?>
											<?php endif; ?>
										<?php endforeach; ?>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <a href="<?= base_url("dialog_kinerja/template/{$pegawai_id}/1") ?>" class="btn btn-secondary">Back</a>
                <button type="submit" class="btn btn-primary">Next</button>
            </div>
        </form>
    </div>
</div>


