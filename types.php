<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';
$types = $conn->fetchAll('SELECT id, name FROM type_list ORDER BY id ASC');
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row">
      <div class="col-md-4">
        <form action="" id="manage-type">
          <div class="card">
            <div class="card-header">Medicine Type Form</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="form-group">
                <label class="control-label">Type</label>
                <input type="text" class="form-control" name="name" required>
              </div>
            </div>
            <div class="card-footer">
              <div class="row">
                <div class="col-md-12 text-center">
                  <button type="submit" class="btn btn-sm btn-primary col-sm-4">Save</button>
                  <button class="btn btn-sm btn-secondary col-sm-4" type="button" onclick="$('#manage-type').get(0).reset(); $('#manage-type [name=id]').val('');">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header"><b>Medicine Type List</b></div>
          <div class="card-body">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th class="text-center">#</th>
                  <th class="text-center">Name</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $i = 1; foreach ($types as $row): ?>
                <tr>
                  <td class="text-center"><?php echo $i++; ?></td>
                  <td><?php echo e($row['name']); ?></td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-primary edit_type" type="button" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['name']); ?>">Edit</button>
                    <button class="btn btn-sm btn-danger delete_type" type="button" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<style>
  td { vertical-align: middle !important; }
</style>
<script>
  $('#manage-type').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_type',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast("Failed to save medicine type.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Medicine type successfully added", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          alert_toast("Medicine type successfully updated", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Could not save medicine type (check for duplicates).", 'danger');
        }
      }
    });
  });
  $(document).on('click', '.edit_type', function() {
    var frm = $('#manage-type');
    frm.get(0).reset();
    frm.find("[name='id']").val($(this).attr('data-id'));
    frm.find("[name='name']").val($(this).attr('data-name'));
  });
  $(document).on('click', '.delete_type', function() {
    _conf("Are you sure to delete this medicine type?", "delete_type", [$(this).attr('data-id')]);
  });
  function delete_type($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_type',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete medicine type.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Medicine type successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          end_load();
          alert_toast("Cannot delete type: it is used by existing medicines.", 'warning');
        } else {
          end_load();
          alert_toast("Unable to delete medicine type.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
