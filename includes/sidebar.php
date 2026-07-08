<?php
/**
 * includes/sidebar.php
 * Sidebar navigasi utama. Variabel $activeMenu menentukan menu aktif.
 */
$activeMenu = $activeMenu ?? '';

function menuActive(string $menu, string $active): string
{
    return $menu === $active ? 'active' : '';
}
?>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="app-sidebar" id="appSidebar">
  <div class="brand">
    <div class="brand-icon"><i class="bi bi-car-front-fill"></i></div>
    <div class="brand-text">
      RentalKu
      <small>Sistem Penyewaan Kendaraan</small>
    </div>
  </div>

  <div class="nav-section-title">Menu Utama</div>
  <nav class="nav flex-column">
    <a href="<?= BASE_URL ?>dashboard.php" class="nav-link <?= menuActive('dashboard', $activeMenu) ?>">
      <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>
    <a href="<?= BASE_URL ?>kendaraan/index.php" class="nav-link <?= menuActive('kendaraan', $activeMenu) ?>">
      <i class="bi bi-car-front"></i> Kendaraan
    </a>
    <a href="<?= BASE_URL ?>pelanggan/index.php" class="nav-link <?= menuActive('pelanggan', $activeMenu) ?>">
      <i class="bi bi-people-fill"></i> Pelanggan
    </a>
    <a href="<?= BASE_URL ?>penyewaan/index.php" class="nav-link <?= menuActive('penyewaan', $activeMenu) ?>">
      <i class="bi bi-journal-check"></i> Penyewaan
    </a>
    <a href="<?= BASE_URL ?>pengembalian/index.php" class="nav-link <?= menuActive('pengembalian', $activeMenu) ?>">
      <i class="bi bi-arrow-return-left"></i> Pengembalian
    </a>
    <?php if (isAdmin()): ?>
    <a href="<?= BASE_URL ?>laporan/index.php" class="nav-link <?= menuActive('laporan', $activeMenu) ?>">
        <i class="bi bi-bar-chart-fill"></i> Laporan
    </a>
    <?php endif; ?>
  </nav>

  <?php if (isAdmin()): ?>
  <div class="nav-section-title">Administrasi</div>
  <nav class="nav flex-column">
    <a href="<?= BASE_URL ?>user/index.php" class="nav-link <?= menuActive('user', $activeMenu) ?>">
      <i class="bi bi-person-gear"></i> Manajemen Akun
    </a>
  </nav>
  <?php endif; ?>

  <div class="nav-section-title">Akun</div>
  <nav class="nav flex-column mb-3">
    <a href="<?= BASE_URL ?>logout.php" class="nav-link" onclick="return confirm('Yakin ingin keluar dari sistem?');">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </nav>
</aside>
