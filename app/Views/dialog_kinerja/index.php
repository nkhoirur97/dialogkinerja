<div class="main-content">
  <div class="container-fluid" style="margin-top: 50px;">


<h2><i class="bi bi-chat-square-text"></i> Dialog Kinerja Berjenjang</h2>

<div class="card">
  <div class="card-body">
    <h5>Pilih Pegawai untuk Memulai Dialog Kinerja</h5>
    <div class="row">
      <?php foreach ($pegawai as $p): ?>
        <div class="col-md-4 mb-3">
          <div class="card">
            <div class="card-body">
              <h6><?= htmlspecialchars($p->nama) ?></h6>
              <p class="text-muted"><?= htmlspecialchars($p->nip) ?><br><?= htmlspecialchars($p->jabatan) ?></p>
              <a href="<?= base_url("dialog_kinerja/pilih/{$p->id_peg}") ?>" 
                 class="btn btn-primary btn-sm">Mulai Dialog</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>


