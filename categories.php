<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';
$cats = $conn->fetchAll('SELECT id, name FROM category_list ORDER BY id ASC');
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row">
      <div class="col-md-4">
        <form action="" id="manage-category">
          <div class="card">
            <div class="card-header">Medicine Category Form</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="form-group">
                <label class="control-label">Category</label>
                <input type="text" class="form-control" name="name" required>
              </div>
            </div>
            <div class="card-footer">
              <div class="row">
                <div class="col-md-12 text-center">
                  <button type="submit" class="btn btn-sm btn-primary col-sm-4">Save</button>
                  <button class="btn btn-sm btn-secondary col-sm-4" type="button" onclick="$('#manage-category').get(0).reset(); $('#manage-category [name=id]').val('');">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header"><b>Category List</b></div>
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
                <?php $i = 1; foreach ($cats as $row): ?>
                <tr>
                  <td class="text-center"><?php echo $i++; ?></td>
                  <td><?php echo e($row['name']); ?></td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-primary edit_cat" type="button" data-id="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['name']); ?>">Edit</button>
                    <button class="btn btn-sm btn-danger delete_cat" type="button" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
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
  $('#manage-category').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_category',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast("Failed to save category.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Category successfully added", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          alert_toast("Category successfully updated", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Could not save category (check for duplicates).", 'danger');
        }
      }
    });
  });
  $(document).on('click', '.edit_cat', function() {
    var cat = $('#manage-category');
    cat.get(0).reset();
    cat.find("[name='id']").val($(this).attr('data-id'));
    cat.find("[name='name']").val($(this).attr('data-name'));
  });
  $(document).on('click', '.delete_cat', function() {
    _conf("Are you sure to delete this category?", "delete_cat", [$(this).attr('data-id')]);
  });
  function delete_cat($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_category',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete category.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Category successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete category.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
