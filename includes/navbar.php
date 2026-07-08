<?php
/**
 * includes/navbar.php
 * Topbar aplikasi: judul halaman, tombol toggle sidebar (mobile), info user.
 */
$user = currentUser();
$initial = $user['nama'] ? strtoupper(substr($user['nama'], 0, 1)) : 'U';
$flash = getFlash();
?>
<div class="app-main">
  <header class="app-topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle-btn" id="sidebarToggle" type="button" aria-label="Toggle menu">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="page-title"><?= clean($pageTitle ?? '') ?></h1>
    </div>
    <div class="user-chip">
      <div class="user-avatar"><?= clean($initial) ?></div>
      <div>
        <div class="user-name"><?= clean($user['nama'] ?? '-') ?></div>
        <div class="user-role"><?= clean(ucfirst($user['role'] ?? '-')) ?></div>
      </div>
    </div>
  </header>

  <main class="app-content">
    <?php if ($flash): ?>
      <div class="alert alert-<?= clean($flash['type']) ?> alert-dismissible fade show auto-dismiss" role="alert">
        <?= clean($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
