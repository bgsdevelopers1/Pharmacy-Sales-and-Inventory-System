<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_login(false);
}
require_once __DIR__ . '/db_connect.php';

// Single aggregated query — avoids N+1 HTTP calls to Cloudflare D1
$rows = $conn->fetchAll(
    'SELECT p.id, p.name, p.measurement,
            COALESCE(si.total_in, 0) AS stock_in,
            COALESCE(so.total_out, 0) AS stock_out,
            COALESCE(ex.total_ex, 0) AS stock_expired
     FROM product_list p
     LEFT JOIN (
       SELECT product_id, SUM(qty) AS total_in FROM inventory WHERE type = 1 GROUP BY product_id
     ) si ON si.product_id = p.id
     LEFT JOIN (
       SELECT product_id, SUM(qty) AS total_out FROM inventory WHERE type = 2 GROUP BY product_id
     ) so ON so.product_id = p.id
     LEFT JOIN (
       SELECT product_id, SUM(qty) AS total_ex FROM expired_product GROUP BY product_id
     ) ex ON ex.product_id = p.id
     ORDER BY p.name ASC'
);
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <h4 class="mb-0"><b>Inventory</b></h4>
      </div>
      <div class="card-body">
        <table class="table table-bordered table-hover">
          <thead>
            <tr>
              <th class="text-center">#</th>
              <th class="text-center">Product Name</th>
              <th class="text-center">Stock In</th>
              <th class="text-center">Stock Out</th>
              <th class="text-center">Expired</th>
              <th class="text-center">Stock Available</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 1; foreach ($rows as $row):
                $inn = (float) $row['stock_in'];
                $out = (float) $row['stock_out'];
                $ex  = (float) $row['stock_expired'];
                $available = $inn - $out - $ex;
            ?>
            <tr>
              <td class="text-center"><?php echo $i++; ?></td>
              <td><?php echo e($row['name']); ?> <sup><?php echo e($row['measurement']); ?></sup></td>
              <td class="text-right"><?php echo $inn; ?></td>
              <td class="text-right"><?php echo $out; ?></td>
              <td class="text-right"><?php echo $ex; ?></td>
              <td class="text-right"><b><?php echo $available; ?></b></td>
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
</script>
