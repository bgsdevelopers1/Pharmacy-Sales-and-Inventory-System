<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_login(false);
}
?>
<style>
  .topbar-logo {
    font-size: 20px;
    background: #fff;
    padding: 5px 13px;
    border-radius: 50%;
    color: #000000b3;
  }
</style>

<nav class="navbar navbar-expand-lg navbar-dark fixed-top bg-primary" style="padding:0;">
  <div class="container-fluid mt-2 mb-2 d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center">
      <div class="topbar-logo mr-3">
        <i class="fa fa-prescription-bottle-alt"></i>
      </div>
      <span class="text-white"><b>Pharmacy Sales and Inventory System</b></span>
    </div>
    <div class="dropdown mr-4">
      <a href="#" class="text-white dropdown-toggle" id="account_settings" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo e($_SESSION['login_name']); ?></a>
      <div class="dropdown-menu dropdown-menu-right" aria-labelledby="account_settings">
        <a class="dropdown-item" href="javascript:void(0)" id="manage_my_account"><i class="fa fa-cog"></i> Manage Account</a>
        <a class="dropdown-item" href="ajax.php?action=logout"><i class="fa fa-power-off"></i> Logout</a>
      </div>
    </div>
  </div>
</nav>
<script>
  $('#manage_my_account').click(function() {
    uni_modal("Manage Account", "manage_user.php?id=<?php echo (int) $_SESSION['login_id']; ?>&mtype=own");
  });
</script>
