<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';

$expired = $conn->fetchAll(
    'SELECT e.id, e.qty, e.date_expired, e.date_created, p.name, p.sku, p.measurement
     FROM expired_product e
     INNER JOIN product_list p ON p.id = e.product_id
     ORDER BY e.date_created DESC, e.id DESC'
);
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <b>Expired Product List</b>
        <button class="btn btn-primary btn-sm float-right" id="new_expired"><i class="fa fa-plus"></i> New Entry</button>
      </div>
      <div class="card-body">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th class="text-center">#</th>
              <th class="text-center">Date Encoded</th>
              <th class="text-center">Date Expired</th>
              <th class="text-center">Product</th>
              <th class="text-center">Qty</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; foreach ($expired as $row): ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('M d, Y', strtotime((string) $row['date_created']))); ?></td>
              <td><?php echo e(date('M d, Y', strtotime((string) $row['date_expired']))); ?></td>
              <td>
                <p class="mb-0">SKU: <b><?php echo e($row['sku']); ?></b></p>
                <p class="mb-0">Name: <b><?php echo e($row['name']); ?></b> <sup><?php echo e($row['measurement']); ?></sup></p>
              </td>
              <td class="text-right"><?php echo (float) $row['qty']; ?></td>
              <td class="text-center">
                <a class="btn btn-sm btn-danger delete_expired" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>">Delete</a>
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
  $('table').dataTable();
  $('#new_expired').click(function() {
    location.href = "index.php?page=manage_expired";
  });
  $(document).on('click', '.delete_expired', function() {
    _conf("Are you sure to delete this expired entry?", "delete_expired", [$(this).attr('data-id')]);
  });
  function delete_expired($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_expired',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete entry.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Entry successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete entry.", 'danger');
        }
      }
    });
  }
</script>
