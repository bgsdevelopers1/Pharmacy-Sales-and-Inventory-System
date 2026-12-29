<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/db_connect.php';
sec_require_login(false);

$categories = $conn->fetchAll('SELECT id, name FROM category_list ORDER BY name ASC');
$catArr = array();
foreach ($categories as $c) {
    $catArr[(int) $c['id']] = $c['name'];
}

$types = $conn->fetchAll('SELECT id, name FROM type_list ORDER BY name ASC');
$typeArr = array();
foreach ($types as $t) {
    $typeArr[(int) $t['id']] = $t['name'];
}

// Single aggregated query — avoids N+1 HTTP calls to Cloudflare D1
$products = $conn->fetchAll(
    'SELECT p.id, p.name, p.measurement, p.category_id, p.type_id, p.description, p.price, p.prescription,
            COALESCE(si.total_in, 0) AS stock_in,
            COALESCE(so.total_out, 0) AS stock_out,
            COALESCE(ex.total_ex, 0) AS stock_expired
     FROM product_list p
     LEFT JOIN (SELECT product_id, SUM(qty) AS total_in FROM inventory WHERE type = 1 GROUP BY product_id) si ON si.product_id = p.id
     LEFT JOIN (SELECT product_id, SUM(qty) AS total_out FROM inventory WHERE type = 2 GROUP BY product_id) so ON so.product_id = p.id
     LEFT JOIN (SELECT product_id, SUM(qty) AS total_ex FROM expired_product GROUP BY product_id) ex ON ex.product_id = p.id
     ORDER BY p.name ASC'
);
?>
<style>
  table.table-hover tbody tr { cursor: pointer !important; }
  #uni_modal .modal-footer { display: none; }
  #uni_modal .modal-footer.display { display: block; }
</style>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row mb-2">
      <div class="form-group col-md-5">
        <small>Search for product</small>
        <input type="text" class="form-control form-control-sm" id="search" placeholder="Type medicine name, category, type...">
      </div>
    </div>
    <div class="row">
      <table class="table table-condensed table-hover table-bordered" id="plist">
        <thead>
          <tr>
            <th>Product Name</th>
            <th>Category</th>
            <th>Type</th>
            <th>Description</th>
            <th class="text-right">Price</th>
            <th class="text-right">Available</th>
            <th class="text-center">Prescription</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $row):
              $available = (float) $row['stock_in'] - (float) $row['stock_out'] - (float) $row['stock_expired'];
              if ($available <= 0) {
                  continue;
              }
              $catNames = array();
              if (!empty($row['category_id'])) {
                  foreach (explode(',', (string) $row['category_id']) as $cid) {
                      $cidInt = (int) trim($cid);
                      if (isset($catArr[$cidInt])) {
                          $catNames[] = $catArr[$cidInt];
                      }
                  }
              }
              $catText = !empty($catNames) ? implode(', ', $catNames) : 'Uncategorized';
              $typeText = isset($typeArr[(int) $row['type_id']]) ? $typeArr[(int) $row['type_id']] : 'N/A';
          ?>
          <tr data-id="<?php echo (int) $row['id']; ?>">
            <td><b><?php echo e($row['name']); ?></b> <sup><?php echo e($row['measurement']); ?></sup></td>
            <td><?php echo e($catText); ?></td>
            <td><?php echo e($typeText); ?></td>
            <td><?php echo e($row['description']); ?></td>
            <td class="text-right"><b><?php echo number_format((float) $row['price'], 2); ?></b></td>
            <td class="text-right"><b><?php echo $available; ?></b></td>
            <td class="text-center">
              <?php if ((int) $row['prescription'] === 0): ?>
                <span class="badge badge-danger"><span class="fa fa-times"></span></span>
              <?php else: ?>
                <span class="badge badge-success"><span class="fa fa-check"></span></span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<div class="modal-footer display">
  <div class="col-lg-12">
    <button class="btn btn-secondary float-right" type="button" data-dismiss="modal">Close</button>
  </div>
</div>
<script>
  $('#search').on('keyup', function() {
    var txt = $(this).val().toLowerCase();
    $('#plist tbody tr').each(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(txt) !== -1);
    });
  });
  $('#plist tbody tr').click(function() {
    select_prod($(this).attr('data-id'));
  });
</script>
