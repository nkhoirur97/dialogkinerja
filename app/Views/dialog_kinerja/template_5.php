<div class="main-content">
  <div class="container-fluid" style="margin-top: 50px;">


<h2><i class="bi bi-clipboard-check"></i> Template 5: Evaluasi Dialog Kinerja</h2>

<form method="post" action="<?= base_url("dialog_kinerja/save/{$pegawai_id}/5") ?>">
  <div class="card mb-4">
    <div class="card-body">
      <p><strong>Pegawai:</strong> <?= htmlspecialchars($pegawai->nama) ?></p>
      <p><strong>Atasan:</strong> <?= htmlspecialchars($pegawai->unor_atasan_nama ?? 'Tidak tersedia') ?></p>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header bg-secondary text-white">Penilaian Kepuasan (1–5)</div>
    <div class="card-body">
      <?php
      $eval_items = [
        'Persiapan dan perencanaan dialog',
        'Kesesuaian agenda dengan kebutuhan',
        'Kualitas komunikasi pimpinan',
        'Keterbukaan dan kejujuran diskusi',
        'Konsistensi dan follow-up',
        'Kesesuaian waktu dengan topik',
        'Dukungan dan motivasi dari pimpinan',
        'Kejelasan ekspektasi dan target',
        'Identifikasi kendala dan solusi',
        'Rencana tindak lanjut yang konkrit'
      ];
      ?>
      <?php foreach ($eval_items as $i => $item): ?>
        <div class="mb-3">
          <label><?= ($i+1).'. '.$item ?></label>
          <select name="eval_<?= $i ?>" class="form-control">
            <option value="">-- Pilih --</option>
            <option value="1" <?= ($form_data["eval_{$i}"] ?? '') == '1' ? 'selected' : '' ?>>1 (Tidak Puas)</option>
            <option value="2" <?= ($form_data["eval_{$i}"] ?? '') == '2' ? 'selected' : '' ?>>2 (Kurang)</option>
            <option value="3" <?= ($form_data["eval_{$i}"] ?? '') == '3' ? 'selected' : '' ?>>3 (Cukup)</option>
            <option value="4" <?= ($form_data["eval_{$i}"] ?? '') == '4' ? 'selected' : '' ?>>4 (Puas)</option>
            <option value="5" <?= ($form_data["eval_{$i}"] ?? '') == '5' ? 'selected' : '' ?>>5 (Sangat Puas)</option>
          </select>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header bg-danger text-white">Saran Perbaikan</div>
    <div class="card-body">
      <textarea name="saran" class="form-control" rows="5"><?= htmlspecialchars($form_data['saran'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="d-flex gap-2 mt-3">
    <a href="<?= base_url("dialog_kinerja/template/{$pegawai_id}/4") ?>" class="btn btn-secondary">Back</a>
    <button type="submit" class="btn btn-success">Simpan & Selesai</button>
  </div>
</form>

