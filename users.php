<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';
$users = $conn->fetchAll('SELECT id, name, username, type FROM users ORDER BY name ASC');
?>
<div class="container-fluid">
  <div class="row mb-3">
    <div class="col-lg-12">
      <button class="btn btn-primary float-right btn-sm" id="new_user"><i class="fa fa-plus"></i> New User</button>
    </div>
  </div>
  <div class="row">
    <div class="card col-lg-12">
      <div class="card-header"><b>Users</b></div>
      <div class="card-body">
        <table class="table table-striped table-bordered">
          <thead>
            <tr>
              <th class="text-center">#</th>
              <th class="text-center">Name</th>
              <th class="text-center">Username</th>
              <th class="text-center">Role</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; foreach ($users as $row): ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e($row['name']); ?></td>
              <td><?php echo e($row['username']); ?></td>
              <td class="text-center">
                <?php if ((int) $row['type'] === 1): ?>
                  <span class="badge badge-primary">Admin</span>
                <?php else: ?>
                  <span class="badge badge-secondary">Cashier</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <div class="btn-group">
                  <button type="button" class="btn btn-sm btn-primary edit_user" data-id="<?php echo (int) $row['id']; ?>">Edit</button>
                  <?php if ((int) $row['id'] !== (int) $_SESSION['login_id']): ?>
                    <button type="button" class="btn btn-sm btn-danger delete_user" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
  $('#new_user').click(function() {
    uni_modal('New User', 'manage_user.php');
  });
  $(document).on('click', '.edit_user', function() {
    uni_modal('Edit User', 'manage_user.php?id=' + parseInt($(this).attr('data-id'), 10));
  });
  $(document).on('click', '.delete_user', function() {
    _conf("Are you sure to delete this user?", "delete_user", [$(this).attr('data-id')]);
  });
  function delete_user($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_user',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete user.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("User successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete user.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
