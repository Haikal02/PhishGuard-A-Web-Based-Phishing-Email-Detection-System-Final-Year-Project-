<?php
// Auto-highlight the current page
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="dashboard.php">📧 PhishGuard</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <!-- Left-side links -->
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
            🏠 Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'threat_analytics.php' ? 'active' : '' ?>" href="threat_analytics.php">
            📊 Threat Analytics
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">
            👤 Profile
          </a>
        </li>
      </ul>

      <!-- Right-side logout link -->
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a href="#" class="nav-link text-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#logoutConfirmModal">
            🚪 Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>
