<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';
$suppliers = $conn->fetchAll('SELECT id, supplier_name, contact, address FROM supplier_list ORDER BY id ASC');
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row">
      <div class="col-md-4">
        <form action="" id="manage-supplier">
          <div class="card">
            <div class="card-header">Supplier Form</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="form-group">
                <label class="control-label">Supplier</label>
                <input type="text" class="form-control" name="name" required>
              </div>
              <div class="form-group">
                <label class="control-label">Contact</label>
                <input type="text" class="form-control" name="contact">
              </div>
              <div class="form-group">
                <label class="control-label">Address</label>
                <textarea class="form-control" cols="30" rows="3" name="address"></textarea>
              </div>
            </div>
            <div class="card-footer">
              <div class="row">
                <div class="col-md-12 text-center">
                  <button type="submit" class="btn btn-sm btn-primary col-sm-4">Save</button>
                  <button class="btn btn-sm btn-secondary col-sm-4" type="button" onclick="$('#manage-supplier').get(0).reset(); $('#manage-supplier [name=id]').val('');">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header"><b>Supplier List</b></div>
          <div class="card-body">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th class="text-center">#</th>
                  <th class="text-center">Supplier Info</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $i = 1; foreach ($suppliers as $row): ?>
                <tr>
                  <td class="text-center"><?php echo $i++; ?></td>
                  <td>
                    <p>Name : <b><?php echo e($row['supplier_name']); ?></b></p>
                    <p><small>Contact : <b><?php echo e($row['contact']); ?></b></small></p>
                    <p><small>Address : <b><?php echo e($row['address']); ?></b></small></p>
                  </td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-primary edit_supplier" type="button"
                      data-id="<?php echo (int) $row['id']; ?>"
                      data-name="<?php echo e($row['supplier_name']); ?>"
                      data-contact="<?php echo e($row['contact']); ?>"
                      data-address="<?php echo e($row['address']); ?>">Edit</button>
                    <button class="btn btn-sm btn-danger delete_supplier" type="button" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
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
  td p { margin: unset; }
</style>
<script>
  $('#manage-supplier').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_supplier',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast("Failed to save supplier.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Supplier successfully added", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          alert_toast("Supplier successfully updated", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to save supplier.", 'danger');
        }
      }
    });
  });
  $(document).on('click', '.edit_supplier', function() {
    var frm = $('#manage-supplier');
    frm.get(0).reset();
    frm.find("[name='id']").val($(this).attr('data-id'));
    frm.find("[name='name']").val($(this).attr('data-name'));
    frm.find("[name='contact']").val($(this).attr('data-contact'));
    frm.find("[name='address']").val($(this).attr('data-address'));
  });
  $(document).on('click', '.delete_supplier', function() {
    _conf("Are you sure to delete this supplier?", "delete_supplier", [$(this).attr('data-id')]);
  });
  function delete_supplier($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_supplier',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete supplier.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Supplier successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          end_load();
          alert_toast("Cannot delete supplier: referenced by receiving records.", 'warning');
        } else {
          end_load();
          alert_toast("Unable to delete supplier.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
