<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/db_connect.php';
sec_require_login(false);

$isAdmin = sec_is_admin();
$isOwn = isset($_GET['mtype']) && $_GET['mtype'] === 'own';
$reqId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$isAdmin) {
    // Non-admins can only edit their own account
    $reqId = (int) $_SESSION['login_id'];
    $isOwn = true;
}

$meta = array();
if ($reqId > 0) {
    $row = $conn->fetchOne('SELECT id, name, username, type FROM users WHERE id = ? LIMIT 1', array($reqId));
    if ($row) {
        $meta = $row;
    }
}
$isEditing = !empty($meta['id']);
?>
<div class="container-fluid">
  <form action="" id="manage-user">
    <input type="hidden" name="id" value="<?php echo $isEditing ? (int) $meta['id'] : ''; ?>">
    <div class="form-group">
      <label for="name">Name</label>
      <input type="text" name="name" id="name" class="form-control" value="<?php echo $isEditing ? e($meta['name']) : ''; ?>" required>
    </div>
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" class="form-control" value="<?php echo $isEditing ? e($meta['username']) : ''; ?>" required>
    </div>
    <div class="form-group">
      <label for="password">Password <?php echo $isEditing ? '<small class="text-muted">(Leave blank to keep current password)</small>' : ''; ?></label>
      <input type="password" name="password" id="password" class="form-control" value="" <?php echo $isEditing ? '' : 'required minlength="6"'; ?> autocomplete="new-password">
    </div>
    <?php if ($isAdmin && !$isOwn): ?>
    <div class="form-group">
      <label for="type">User Type</label>
      <select name="type" id="type" class="custom-select">
        <option value="1" <?php echo (isset($meta['type']) && (int) $meta['type'] === 1) ? 'selected' : ''; ?>>Admin</option>
        <option value="2" <?php echo (!isset($meta['type']) || (int) $meta['type'] === 2) ? 'selected' : ''; ?>>Cashier</option>
      </select>
    </div>
    <?php endif; ?>
  </form>
</div>
<script>
  $('#manage-user').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_user',
      method: 'POST',
      data: $(this).serialize(),
      error: function() {
        end_load();
        alert_toast("Failed to save user.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("User successfully saved", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          end_load();
          alert_toast("Username already exists.", 'danger');
        } else if (resp == 3) {
          end_load();
          alert_toast("Password must be at least 6 characters.", 'warning');
        } else {
          end_load();
          alert_toast("Unable to save user.", 'danger');
        }
      }
    });
  });
</script>
