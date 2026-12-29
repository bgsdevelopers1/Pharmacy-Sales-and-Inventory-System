<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_login(false);
}
require_once __DIR__ . '/db_connect.php';

$today = date('Y-m-d');
$salesStats = $conn->fetchOne(
    'SELECT COALESCE(SUM(total_amount), 0) AS amount, COUNT(*) AS cnt FROM sales_list WHERE date(date_updated) = ?',
    array($today)
);
$todaySales = $salesStats ? (float) $salesStats['amount'] : 0.0;
$todayCount = $salesStats ? (int) $salesStats['cnt'] : 0;

$expiredAlerts = array();
if (sec_is_admin()) {
    $expiredAlerts = $conn->fetchAll(
        'SELECT i.id, i.expiry_date, p.name, p.measurement, p.sku
         FROM inventory i
         INNER JOIN product_list p ON p.id = i.product_id
         WHERE i.type = 1
           AND i.expiry_date IS NOT NULL
           AND i.expiry_date != \'\'
           AND date(i.expiry_date) <= ?
           AND i.expired_confirmed = 0
         ORDER BY i.expiry_date ASC',
        array($today)
    );
}
?>
<div class="container-fluid">
  <div class="row mt-3 ml-1 mr-1">
    <div class="col-lg-12">
      <div class="row">
        <div class="col-sm-4 offset-sm-2 mb-3">
          <div class="card bg-primary">
            <div class="card-body text-white">
              <p><b>Total Sales Today</b></p>
              <hr class="bg-light">
              <p class="text-right h4 mb-0"><b><?php echo number_format($todaySales, 2); ?></b></p>
            </div>
          </div>
        </div>
        <div class="col-sm-4 mb-3">
          <div class="card bg-success">
            <div class="card-body text-white">
              <p><b>Total Transactions Today</b></p>
              <hr class="bg-light">
              <p class="text-right h4 mb-0"><b><?php echo number_format($todayCount); ?></b></p>
            </div>
          </div>
        </div>
      </div>
      <hr>
      <div class="row">
        <div class="<?php echo sec_is_admin() ? 'col-md-8' : 'col-md-12'; ?> mb-3">
          <div class="card">
            <div class="card-body">
              <h5>Welcome back, <?php echo e($_SESSION['login_name']); ?>!</h5>
              <p class="text-muted mb-3">Quick actions for your pharmacy shift:</p>
              <a href="index.php?page=pos" class="btn btn-primary btn-sm mr-2"><i class="fa fa-cash-register"></i> New Sale (POS)</a>
              <a href="index.php?page=inventory" class="btn btn-info btn-sm mr-2"><i class="fa fa-boxes"></i> Check Inventory</a>
              <?php if (sec_is_admin()): ?>
                <a href="index.php?page=manage_receiving" class="btn btn-success btn-sm"><i class="fa fa-truck-loading"></i> Receive Stock</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php if (sec_is_admin()): ?>
        <div class="col-md-4 mb-3">
          <div class="card">
            <div class="card-header">
              <b>Expired Product Alerts</b>
            </div>
            <div class="card-body">
              <?php if (empty($expiredAlerts)): ?>
                <p class="text-muted mb-0">No unconfirmed expired stock.</p>
              <?php else: ?>
                <ul class="list-group">
                  <?php foreach ($expiredAlerts as $row): ?>
                    <li class="list-group-item bg-danger text-white mb-2 rounded">
                      <b><?php echo e($row['name']); ?></b> <sup><?php echo e($row['measurement']); ?></sup>
                      <div><small>Expiry: <?php echo e($row['expiry_date']); ?></small></div>
                      <hr class="bg-light my-2">
                      <a href="index.php?page=manage_expired&iid=<?php echo (int) $row['id']; ?>" class="btn badge badge-light text-dark float-right">Confirm Now</a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
