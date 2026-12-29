<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/db_connect.php';
sec_require_login(false);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('Invalid receipt ID.');
}

$sale = $conn->fetchOne(
    'SELECT s.id, s.ref_no, s.customer_id, s.total_amount, s.amount_tendered, s.amount_change, s.date_updated, c.name AS customer_name
     FROM sales_list s
     LEFT JOIN customer_list c ON c.id = s.customer_id
     WHERE s.id = ?
     LIMIT 1',
    array($id)
);

if (!$sale) {
    http_response_code(404);
    exit('Sale receipt not found.');
}

$invRows = $conn->fetchAll(
    'SELECT i.qty, i.other_details, p.name, p.measurement, p.price AS current_price
     FROM inventory i
     INNER JOIN product_list p ON p.id = i.product_id
     WHERE i.type = 2 AND i.form_id = ?
     ORDER BY i.id ASC',
    array($id)
);

$customerName = ((int) $sale['customer_id'] === 0) ? 'Guest' : ($sale['customer_name'] ? $sale['customer_name'] : 'Guest');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Receipt #<?php echo e($sale['ref_no']); ?></title>
  <style>
    body { font-family: Arial, sans-serif; font-size: 12px; color: #222; max-width: 600px; margin: 20px auto; padding: 15px; border: 1px solid #ddd; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 6px 8px; }
    .bbottom { border-bottom: 1px solid #000; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .text-left { text-align: left; }
    .no-print { margin-bottom: 12px; text-align: right; }
    .items th, .items td { border-bottom: 1px dashed #ccc; }
    @media print { .no-print { display: none; } body { border: none; margin: 0; } }
  </style>
</head>
<body>
  <div class="no-print">
    <button type="button" onclick="window.print()">Print Receipt</button>
  </div>
  <table>
    <tr>
      <th class="text-center">
        <p style="margin:0;font-size:16px;"><b>Pharmacy Sales and Inventory System</b></p>
        <p style="margin:4px 0 12px 0;font-weight:normal;">Unofficial Receipt</p>
      </th>
    </tr>
  </table>
  <table class="items">
    <thead>
      <tr>
        <th width="12%" class="text-center">Qty</th>
        <th width="58%" class="text-left">Product</th>
        <th width="30%" class="text-right">Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($invRows as $row):
          $details = json_decode((string) $row['other_details'], true);
          $price = is_array($details) && isset($details['price']) ? (float) $details['price'] : (float) $row['current_price'];
          $qty = (float) $row['qty'];
          $lineAmt = $price * $qty;
      ?>
      <tr>
        <td class="text-center"><?php echo $qty; ?></td>
        <td>
          <?php echo e($row['name']); ?> <sup><?php echo e($row['measurement']); ?></sup>
          <?php if ($qty > 1): ?>
            <small>(<?php echo number_format($price, 2); ?> ea)</small>
          <?php endif; ?>
        </td>
        <td class="text-right"><?php echo number_format($lineAmt, 2); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <th colspan="2" class="text-right">Total</th>
        <th class="text-right"><?php echo number_format((float) $sale['total_amount'], 2); ?></th>
      </tr>
      <tr>
        <th colspan="2" class="text-right">Amount Tendered</th>
        <th class="text-right"><?php echo number_format((float) $sale['amount_tendered'], 2); ?></th>
      </tr>
      <tr>
        <th colspan="2" class="text-right">Change</th>
        <th class="text-right"><?php echo number_format((float) $sale['amount_change'], 2); ?></th>
      </tr>
    </tfoot>
  </table>
  <br>
  <table>
    <tr>
      <td width="22%" class="text-right">Customer:</td>
      <td width="38%" class="bbottom"><?php echo e(ucwords($customerName)); ?></td>
      <td width="15%" class="text-right">Date:</td>
      <td width="25%" class="bbottom"><?php echo e(date('Y-m-d', strtotime((string) $sale['date_updated']))); ?></td>
    </tr>
    <tr>
      <td class="text-right">Reference #:</td>
      <td class="bbottom" colspan="3"><?php echo e($sale['ref_no']); ?></td>
    </tr>
  </table>
</body>
</html>
