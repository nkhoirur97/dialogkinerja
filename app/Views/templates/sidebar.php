<!-- Sidebar -->
<style>
  .sidebar {
    position: fixed;
    top: 60px;
    left: 0;
    width: 250px;
    height: calc(100vh - 60px);
    background: #212529;
    color: #fff;
    overflow-y: auto;
    z-index: 1000;
    padding-bottom: 20px;
  }
  .sidebar .nav-link {
    color: #adb5bd;
    padding: 10px 20px;
    margin: 4px 0;
    border-radius: 0 8px 8px 0;
  }
  .sidebar .nav-link:hover, .sidebar .nav-link.active {
    color: #fff;
    background: #343a40;
  }
  .sidebar .dropdown-menu {
    background: #343a40;
    border: none;
    border-radius: 0;
    min-width: 100%;
  }
  .sidebar .dropdown-item {
    color: #adb5bd;
    padding: 8px 20px;
  }
  .sidebar .dropdown-item:hover {
    color: #fff;
    background: #495057;
  }
  .sidebar-overlay {
    display: none;
    position: fixed;
    top: 60px;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.4);
    z-index: 999;
    cursor: pointer;
  }
  @media (max-width: 768px) {
    .sidebar {
      left: -250px;
      transition: left 0.3s ease;
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.2);
      display: block !important;
    }
    .sidebar.show {
      left: 0;
    }
    .sidebar-overlay.show {
      display: block;
    }
    .sidebar .nav-link {
      padding: 12px 20px !important;
    }
  }
</style>

<div class="sidebar">
  <hr class="text-secondary mx-3">

  <?php
  $user_role = session()->get('role');
  $user_nama = session()->get('nama_pegawai') ?? 'Pengguna';
  $unor_id   = session()->get('unor_id');
  ?>

  <ul class="nav flex-column px-3">

    <!-- SUPERADMIN -->
    <?php if ($user_role === 'superadmin'): ?>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'dashboard' ? 'active' : '' ?>" 
           href="<?= base_url('dashboard') ?>">
          <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'daftar-pegawai' ? 'active' : '' ?>" 
           href="<?= base_url('daftar-pegawai') ?>">
          <i class="bi bi-people me-2"></i>Daftar Pegawai
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'unor' ? 'active' : '' ?>" 
           href="<?= base_url('unor') ?>">
          <i class="bi bi-building me-2"></i>Daftar UNOR
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'admin_group' ? 'active' : '' ?>" 
           href="<?= base_url('admin_group') ?>">
          <i class="bi bi-shield-lock me-2"></i>Manajemen Admin
        </a>
      </li>

      <!-- DIALOG KINERJA BARU (Superadmin) -->
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'dialog_kinerja' ? 'active' : '' ?>" 
           href="<?= base_url('dialog_kinerja') ?>">
          <i class="bi bi-chat-square-text me-2"></i>Dialog Kinerja
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'laporan' ? 'active' : '' ?>" 
           href="<?= base_url('laporan') ?>">
          <i class="bi bi-file-earmark-text me-2"></i>Laporan
        </a>
      </li>

    <!-- ADMIN OPD -->
    <?php elseif ($user_role === 'admin_opd'): ?>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'dashboard' ? 'active' : '' ?>" 
           href="<?= base_url('dashboard') ?>">
          <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'daftar-pegawai' ? 'active' : '' ?>" 
           href="<?= base_url('daftar-pegawai') ?>">
          <i class="bi bi-people me-2"></i>Daftar Pegawai
        </a>
      </li>

      <!-- DIALOG KINERJA BARU (Admin OPD) -->
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'dialog_kinerja' ? 'active' : '' ?>" 
           href="<?= base_url('dialog_kinerja') ?>">
          <i class="bi bi-chat-square-text me-2"></i>Dialog Kinerja
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'laporan' ? 'active' : '' ?>" 
           href="<?= base_url('laporan') ?>">
          <i class="bi bi-file-earmark-text me-2"></i>Laporan
        </a>
      </li>

    <!-- USER (ASN) -->
    <?php elseif ($user_role === 'user'): ?>
      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'dashboard' ? 'active' : '' ?>" 
           href="<?= base_url('dashboard') ?>">
          <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
      </li>

      <!-- DIALOG KINERJA BARU (User/ASN) -->
      <?php
      $pegawai_id = session()->get('pegawai_id');
      if (!empty($pegawai_id)):
      ?>
        <li class="nav-item">
          <a class="nav-link <?= strpos(service('request')->getUri()->getPath(), 'dialog_kinerja') !== false ? 'active' : '' ?>" 
             href="<?= base_url("dialog_kinerja/template/{$pegawai_id}/1") ?>">
            <i class="bi bi-chat-square-text me-2"></i>Dialog Saya
          </a>
        </li>
      <?php endif; ?>

      <li class="nav-item">
        <a class="nav-link <?= service('request')->getUri()->getSegment(2) === 'laporan' ? 'active' : '' ?>" 
           href="<?= base_url('laporan') ?>">
          <i class="bi bi-file-earmark-text me-2"></i>Laporan
        </a>
      </li>
    <?php endif; ?>

  </ul>

  <!-- PROFIL & LOGOUT -->
  <div class="px-3 mt-4">
    <div class="dropdown">
      <a class="nav-link text-white d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
        <i class="bi bi-person-circle me-2"></i>
        <span class="d-none d-md-inline"><?= htmlspecialchars($user_nama, ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <ul class="dropdown-menu bg-dark text-white">
        <li><a class="dropdown-item text-white" href="<?= base_url('profil') ?>">Profil</a></li>
        <li><hr class="dropdown-divider bg-secondary"></li>
        <li><a class="dropdown-item text-danger" href="<?= base_url('auth/logout') ?>">Logout</a></li>
      </ul>
    </div>
  </div>
</div>

<!-- Sidebar Overlay -->
<div id="sidebarOverlay" class="sidebar-overlay"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  
  if (sidebarToggle && sidebar && overlay) {
    // Toggle sidebar (open/close)
    const toggleSidebar = () => {
      const isShown = sidebar.classList.contains('show');
      
      if (isShown) {
        // Close sidebar
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
      } else {
        // Open sidebar
        sidebar.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
      }
    };
    
    // Toggle on hamburger click
    sidebarToggle.addEventListener('click', toggleSidebar);
    
    // Close on overlay click
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('show');
      overlay.classList.remove('show');
      document.body.style.overflow = '';
    });
    
    // Close on ESC key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
      }
    });
    
    // Close when clicking nav links on mobile
    document.querySelectorAll('.sidebar .nav-link').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 768) {
          sidebar.classList.remove('show');
          overlay.classList.remove('show');
          document.body.style.overflow = '';
        }
      });
    });
  }
});
</script>

