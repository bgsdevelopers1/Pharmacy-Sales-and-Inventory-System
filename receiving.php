<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';

$receivings = $conn->fetchAll(
    'SELECT r.id, r.ref_no, r.total_amount, r.date_added, s.supplier_name
     FROM receiving_list r
     LEFT JOIN supplier_list s ON s.id = r.supplier_id
     ORDER BY r.date_added DESC, r.id DESC'
);
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <b>Receiving List</b>
        <button class="btn btn-primary btn-sm float-right" id="new_receiving"><i class="fa fa-plus"></i> New Receiving</button>
      </div>
      <div class="card-body">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th class="text-center">#</th>
              <th class="text-center">Date</th>
              <th class="text-center">Reference #</th>
              <th class="text-center">Supplier</th>
              <th class="text-center">Total Amount</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; foreach ($receivings as $row): ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('M d, Y', strtotime((string) $row['date_added']))); ?></td>
              <td><?php echo e($row['ref_no']); ?></td>
              <td><?php echo e($row['supplier_name'] ? $row['supplier_name'] : 'N/A'); ?></td>
              <td class="text-right"><?php echo number_format((float) $row['total_amount'], 2); ?></td>
              <td class="text-center">
                <a class="btn btn-sm btn-primary" href="index.php?page=manage_receiving&id=<?php echo (int) $row['id']; ?>">Edit</a>
                <a class="btn btn-sm btn-danger delete_receiving" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>">Delete</a>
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
  $('#new_receiving').click(function() {
    location.href = "index.php?page=manage_receiving";
  });
  $(document).on('click', '.delete_receiving', function() {
    _conf("Are you sure to delete this receiving record?", "delete_receiving", [$(this).attr('data-id')]);
  });
  function delete_receiving($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_receiving',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete receiving record.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Receiving record deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete receiving record.", 'danger');
        }
      }
    });
  }
</script>
