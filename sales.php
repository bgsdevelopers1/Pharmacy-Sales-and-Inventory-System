<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_login(false);
}
require_once __DIR__ . '/db_connect.php';

$sales = $conn->fetchAll(
    'SELECT s.id, s.ref_no, s.customer_id, s.total_amount, s.date_updated, c.name AS customer_name
     FROM sales_list s
     LEFT JOIN customer_list c ON c.id = s.customer_id
     ORDER BY s.date_updated DESC, s.id DESC'
);
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <b>Sales List</b>
        <button class="btn btn-primary btn-sm float-right" id="new_sales"><i class="fa fa-plus"></i> New Sales</button>
      </div>
      <div class="card-body">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th class="text-center">#</th>
              <th class="text-center">Date</th>
              <th class="text-center">Reference #</th>
              <th class="text-center">Customer</th>
              <th class="text-center">Total Amount</th>
              <th class="text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; foreach ($sales as $row):
                $customerLabel = ((int) $row['customer_id'] === 0) ? 'GUEST' : ($row['customer_name'] ? $row['customer_name'] : 'N/A');
            ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e(date('M d, Y', strtotime((string) $row['date_updated']))); ?></td>
              <td><?php echo e($row['ref_no']); ?></td>
              <td><?php echo e($customerLabel); ?></td>
              <td class="text-right"><?php echo number_format((float) $row['total_amount'], 2); ?></td>
              <td class="text-center">
                <a class="btn btn-sm btn-info" target="_blank" href="print_sales.php?id=<?php echo (int) $row['id']; ?>">Print</a>
                <a class="btn btn-sm btn-primary" href="index.php?page=pos&id=<?php echo (int) $row['id']; ?>">Edit</a>
                <a class="btn btn-sm btn-danger delete_sales" href="javascript:void(0)" data-id="<?php echo (int) $row['id']; ?>">Delete</a>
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
  $('#new_sales').click(function() {
    location.href = "index.php?page=pos";
  });
  $(document).on('click', '.delete_sales', function() {
    _conf("Are you sure to delete this sale?", "delete_sales", [$(this).attr('data-id')]);
  });
  function delete_sales($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_sales',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete sale.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Sale successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete sale.", 'danger');
        }
      }
    });
  }
</script>
