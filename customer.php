<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';
$customers = $conn->fetchAll('SELECT id, name, contact, address FROM customer_list ORDER BY id ASC');
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row">
      <div class="col-md-4">
        <form action="" id="manage-customer">
          <div class="card">
            <div class="card-header">Customer Form</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="form-group">
                <label class="control-label">Customer Name</label>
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
                  <button class="btn btn-sm btn-secondary col-sm-4" type="button" onclick="$('#manage-customer').get(0).reset(); $('#manage-customer [name=id]').val('');">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header"><b>Customer List</b></div>
          <div class="card-body">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th class="text-center">#</th>
                  <th class="text-center">Customer</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $i = 1; foreach ($customers as $row): ?>
                <tr>
                  <td class="text-center"><?php echo $i++; ?></td>
                  <td>
                    <p>Name : <b><?php echo e($row['name']); ?></b></p>
                    <p><small>Contact : <b><?php echo e($row['contact']); ?></b></small></p>
                    <p><small>Address : <b><?php echo e($row['address']); ?></b></small></p>
                  </td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-primary edit_customer" type="button"
                      data-id="<?php echo (int) $row['id']; ?>"
                      data-name="<?php echo e($row['name']); ?>"
                      data-contact="<?php echo e($row['contact']); ?>"
                      data-address="<?php echo e($row['address']); ?>">Edit</button>
                    <button class="btn btn-sm btn-danger delete_customer" type="button" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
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
  $('#manage-customer').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_customer',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast("Failed to save customer.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Customer successfully added", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          alert_toast("Customer successfully updated", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to save customer.", 'danger');
        }
      }
    });
  });
  $(document).on('click', '.edit_customer', function() {
    var frm = $('#manage-customer');
    frm.get(0).reset();
    frm.find("[name='id']").val($(this).attr('data-id'));
    frm.find("[name='name']").val($(this).attr('data-name'));
    frm.find("[name='contact']").val($(this).attr('data-contact'));
    frm.find("[name='address']").val($(this).attr('data-address'));
  });
  $(document).on('click', '.delete_customer', function() {
    _conf("Are you sure to delete this customer?", "delete_customer", [$(this).attr('data-id')]);
  });
  function delete_customer($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_customer',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete customer.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Customer successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete customer.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
