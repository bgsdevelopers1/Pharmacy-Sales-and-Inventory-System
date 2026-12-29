<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$refNo = '';
$supplierId = 0;
$invRows = array();

if ($id > 0) {
    $qry = $conn->fetchOne('SELECT id, ref_no, supplier_id, total_amount FROM receiving_list WHERE id = ? LIMIT 1', array($id));
    if ($qry) {
        $refNo = (string) $qry['ref_no'];
        $supplierId = (int) $qry['supplier_id'];
        $invRows = $conn->fetchAll('SELECT id, product_id, qty, expiry_date, other_details FROM inventory WHERE type = 1 AND form_id = ? ORDER BY id ASC', array($id));
    } else {
        $id = 0;
    }
}

$suppliers = $conn->fetchAll('SELECT id, supplier_name FROM supplier_list ORDER BY supplier_name ASC');
$products  = $conn->fetchAll('SELECT id, name, sku, description FROM product_list ORDER BY name ASC');
$prodMap   = array();
foreach ($products as $p) {
    $prodMap[(int) $p['id']] = $p;
}
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <h4 class="mb-0"><?php echo $id > 0 ? 'Edit Receiving' : 'Manage Receiving'; ?></h4>
      </div>
      <div class="card-body">
        <form action="" id="manage-receiving">
          <input type="hidden" name="id" value="<?php echo $id > 0 ? $id : ''; ?>">
          <input type="hidden" name="ref_no" value="<?php echo e($refNo); ?>">
          <div class="row">
            <div class="form-group col-md-5">
              <label class="control-label">Supplier</label>
              <select name="supplier_id" class="custom-select browser-default select2" required>
                <option value=""></option>
                <?php foreach ($suppliers as $row): ?>
                  <option value="<?php echo (int) $row['id']; ?>" <?php echo ((int) $row['id'] === $supplierId) ? 'selected' : ''; ?>><?php echo e($row['supplier_name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <hr>
          <div class="row mb-3">
            <div class="col-md-4">
              <label class="control-label">Product</label>
              <select id="product" class="custom-select browser-default select2">
                <option value=""></option>
                <?php foreach ($products as $row): ?>
                  <option value="<?php echo (int) $row['id']; ?>" data-name="<?php echo e($row['name']); ?>" data-description="<?php echo e($row['description']); ?>"><?php echo e($row['name'] . ' | ' . $row['sku']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="control-label">Qty</label>
              <input type="number" min="1" step="any" class="form-control text-right" id="qty">
            </div>
            <div class="col-md-3">
              <label class="control-label">Cost Price</label>
              <input type="number" min="0" step="0.01" class="form-control text-right" id="price">
            </div>
            <div class="col-md-3">
              <label class="control-label">&nbsp;</label>
              <button class="btn btn-block btn-sm btn-primary" type="button" id="add_list"><i class="fa fa-plus"></i> Add to List</button>
            </div>
          </div>
          <div class="row">
            <table class="table table-bordered" id="list">
              <colgroup>
                <col width="18%">
                <col width="27%">
                <col width="12%">
                <col width="16%">
                <col width="17%">
                <col width="10%">
              </colgroup>
              <thead>
                <tr>
                  <th class="text-center">Expiry Date</th>
                  <th class="text-center">Product</th>
                  <th class="text-center">Qty</th>
                  <th class="text-center">Price</th>
                  <th class="text-center">Amount</th>
                  <th class="text-center"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($invRows as $row):
                    $details = json_decode((string) $row['other_details'], true);
                    $itemPrice = is_array($details) && isset($details['price']) ? (float) $details['price'] : 0.0;
                    $pid = (int) $row['product_id'];
                    $pName = isset($prodMap[$pid]) ? $prodMap[$pid]['name'] : 'Unknown';
                    $pDesc = isset($prodMap[$pid]) ? $prodMap[$pid]['description'] : '';
                    $expVal = (!empty($row['expiry_date'])) ? date('Y-m-d', strtotime((string) $row['expiry_date'])) : '';
                ?>
                <tr class="item-row" data-id="<?php echo $pid; ?>">
                  <td><input type="date" name="expiry_date[]" class="form-control form-control-sm" value="<?php echo e($expVal); ?>" required></td>
                  <td>
                    <input type="hidden" name="inv_id[]" value="<?php echo (int) $row['id']; ?>">
                    <input type="hidden" name="product_id[]" value="<?php echo $pid; ?>">
                    <p class="pname">Name: <b><?php echo e($pName); ?></b></p>
                    <p class="pdesc"><small><i>Description: <b><?php echo e($pDesc); ?></b></i></small></p>
                  </td>
                  <td><input type="number" min="1" step="any" name="qty[]" value="<?php echo e($row['qty']); ?>" class="form-control form-control-sm text-right" required></td>
                  <td><input type="number" min="0" step="0.01" name="price[]" value="<?php echo e($itemPrice); ?>" class="form-control form-control-sm text-right" required></td>
                  <td><p class="amount text-right"></p></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" onclick="rem_list($(this))"><i class="fa fa-trash"></i></button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th class="text-right" colspan="4">Total</th>
                  <th class="text-right tamount">0.00</th>
                  <th><input type="hidden" name="tamount" value="0"></th>
                </tr>
              </tfoot>
            </table>
          </div>
          <div class="row mt-2">
            <div class="col-lg-12">
              <button type="submit" class="btn btn-primary col-sm-3 btn-sm float-right">Save</button>
              <a href="index.php?page=receiving" class="btn btn-secondary col-sm-2 btn-sm float-right mr-2">Back</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div id="tr_clone" style="display:none;">
  <table>
    <tr class="item-row">
      <td><input type="date" name="expiry_date[]" class="form-control form-control-sm" value="" required></td>
      <td>
        <input type="hidden" name="inv_id[]" value="">
        <input type="hidden" name="product_id[]" value="">
        <p class="pname">Name: <b>product</b></p>
        <p class="pdesc"><small><i>Description: <b>Description</b></i></small></p>
      </td>
      <td><input type="number" min="1" step="any" name="qty[]" value="" class="form-control form-control-sm text-right" required></td>
      <td><input type="number" min="0" step="0.01" name="price[]" value="" class="form-control form-control-sm text-right" required></td>
      <td><p class="amount text-right">0.00</p></td>
      <td class="text-center">
        <button type="button" class="btn btn-sm btn-danger" onclick="rem_list($(this))"><i class="fa fa-trash"></i></button>
      </td>
    </tr>
  </table>
</div>
<style>
  td { vertical-align: middle !important; }
  td p { margin: unset; }
</style>
<script>
  $('.select2').select2({
    placeholder: "Please select here",
    width: "100%"
  });
  $(document).ready(function() {
    calculate_total();
  });
  function rem_list(_this) {
    _this.closest('tr').remove();
    calculate_total();
  }
  $(document).on('keyup change', '#list [name="qty[]"], #list [name="price[]"]', function() {
    calculate_total();
  });
  $('#add_list').click(function() {
    var tr = $('#tr_clone tr.item-row').clone();
    var product = $('#product').val();
    var qty = parseFloat($('#qty').val());
    var price = parseFloat($('#price').val());

    if (!product || isNaN(qty) || qty <= 0 || isNaN(price) || price < 0) {
      alert_toast("Please select a product and enter valid qty and price.", 'danger');
      return false;
    }
    if ($('#list').find('tr[data-id="' + product + '"]').length > 0) {
      alert_toast("Product already on the list.", 'danger');
      return false;
    }
    var $opt = $("#product option[value='" + product + "']");
    tr.attr('data-id', product);
    tr.find('.pname b').text($opt.attr('data-name') || '');
    tr.find('.pdesc b').text($opt.attr('data-description') || '');
    tr.find('[name="product_id[]"]').val(product);
    tr.find('[name="qty[]"]').val(qty);
    tr.find('[name="price[]"]').val(price);
    $('#list tbody').append(tr);
    calculate_total();
    $('#product').val('').trigger('change');
    $('#qty').val('');
    $('#price').val('');
  });
  function calculate_total() {
    var total = 0;
    $('#list tbody').find('.item-row').each(function() {
      var _this = $(this);
      var q = parseFloat(_this.find('[name="qty[]"]').val()) || 0;
      var p = parseFloat(_this.find('[name="price[]"]').val()) || 0;
      var amount = q * p;
      amount = amount > 0 ? amount : 0;
      _this.find('p.amount').text(amount.toLocaleString('en-US', { style: 'decimal', maximumFractionDigits: 2, minimumFractionDigits: 2 }));
      total += amount;
    });
    $('#list [name="tamount"]').val(total.toFixed(2));
    $('#list .tamount').text(total.toLocaleString('en-US', { style: 'decimal', maximumFractionDigits: 2, minimumFractionDigits: 2 }));
  }
  $('#manage-receiving').submit(function(e) {
    e.preventDefault();
    if ($("#list .item-row").length <= 0) {
      alert_toast("Please insert at least 1 item first.", 'danger');
      return false;
    }
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_receiving',
      method: 'POST',
      data: $(this).serialize(),
      error: function() {
        end_load();
        alert_toast("Failed to save receiving record.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Receiving record saved", 'success');
          setTimeout(function() { location.href = "index.php?page=receiving"; }, 900);
        } else {
          end_load();
          alert_toast("Unable to save receiving record. Check supplier and dates.", 'danger');
        }
      }
    });
  });
</script>
