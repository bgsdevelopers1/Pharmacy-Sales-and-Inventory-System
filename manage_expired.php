<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';

$products = $conn->fetchAll('SELECT id, name, sku, measurement, description FROM product_list ORDER BY name ASC');
$prefillRows = array();
$iid = isset($_GET['iid']) ? (int) $_GET['iid'] : 0;
if ($iid > 0) {
    // Only prefill on GET; expired_confirmed is set to 1 strictly on POST save_expired!
    $prefillRows = $conn->fetchAll(
        'SELECT i.id, i.product_id, i.qty, i.expiry_date, p.name, p.measurement, p.sku, p.description
         FROM inventory i
         INNER JOIN product_list p ON p.id = i.product_id
         WHERE i.id = ? AND i.type = 1',
        array($iid)
    );
}
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <h4 class="mb-0">Record Expired Product</h4>
      </div>
      <div class="card-body">
        <form action="" id="manage-expired">
          <div class="row mb-3">
            <div class="col-md-5">
              <label class="control-label">Product</label>
              <select id="product" class="custom-select browser-default select2">
                <option value=""></option>
                <?php foreach ($products as $row): ?>
                  <option value="<?php echo (int) $row['id']; ?>"
                    data-name="<?php echo e($row['name']); ?>"
                    data-measurement="<?php echo e($row['measurement']); ?>"
                    data-description="<?php echo e($row['description']); ?>"><?php echo e($row['name'] . ' | ' . $row['sku']); ?></option>
                <?php endforeach; ?>
              </select>
              <small><a href="javascript:void(0)" id="search_prod">Search product in details.</a></small>
            </div>
            <div class="col-md-2">
              <label class="control-label">Qty</label>
              <input type="number" min="1" step="any" class="form-control text-right" id="qty">
            </div>
            <div class="col-md-3">
              <label class="control-label">&nbsp;</label>
              <button class="btn btn-block btn-sm btn-primary" type="button" id="add_list"><i class="fa fa-plus"></i> Add to List</button>
            </div>
          </div>
          <div class="row">
            <table class="table table-bordered" id="list">
              <colgroup>
                <col width="22%">
                <col width="45%">
                <col width="23%">
                <col width="10%">
              </colgroup>
              <thead>
                <tr>
                  <th class="text-center">Date Expired</th>
                  <th class="text-center">Product</th>
                  <th class="text-center">Qty</th>
                  <th class="text-center"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($prefillRows as $row):
                    $expVal = (!empty($row['expiry_date'])) ? date('Y-m-d', strtotime((string) $row['expiry_date'])) : date('Y-m-d');
                ?>
                <tr class="item-row" data-id="<?php echo (int) $row['product_id']; ?>">
                  <td><input type="date" name="expiry_date[]" class="form-control form-control-sm" value="<?php echo e($expVal); ?>" required></td>
                  <td>
                    <input type="hidden" name="inv_id[]" value="<?php echo (int) $row['id']; ?>">
                    <input type="hidden" name="product_id[]" value="<?php echo (int) $row['product_id']; ?>">
                    <p class="pname">Name: <b><?php echo e($row['name']); ?></b> <sup><?php echo e($row['measurement']); ?></sup></p>
                    <p class="pdesc"><small><i>Description: <b><?php echo e($row['description']); ?></b></i></small></p>
                  </td>
                  <td><input type="number" min="1" step="any" name="qty[]" value="<?php echo e($row['qty']); ?>" class="form-control form-control-sm text-right" required></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" onclick="rem_list($(this))"><i class="fa fa-trash"></i></button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="row mt-2">
            <div class="col-lg-12">
              <button type="submit" class="btn btn-primary col-sm-3 btn-sm float-right">Save</button>
              <a href="index.php?page=expired_product" class="btn btn-secondary col-sm-2 btn-sm float-right mr-2">Back</a>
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
      <td><input type="date" name="expiry_date[]" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required></td>
      <td>
        <input type="hidden" name="inv_id[]" value="">
        <input type="hidden" name="product_id[]" value="">
        <p class="pname">Name: <b>product</b></p>
        <p class="pdesc"><small><i>Description: <b>Description</b></i></small></p>
      </td>
      <td><input type="number" min="1" step="any" name="qty[]" value="" class="form-control form-control-sm text-right" required></td>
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
  $('#search_prod').click(function() {
    uni_modal("Find Available Product", "find_product.php", "large");
  });
  function rem_list(_this) {
    _this.closest('tr').remove();
  }
  function select_prod($id) {
    $('#product').val($id).trigger('change');
    $('#uni_modal').modal('hide');
  }
  $('#add_list').click(function() {
    var tr = $('#tr_clone tr.item-row').clone();
    var product = $('#product').val();
    var qty = parseFloat($('#qty').val());
    if (!product || isNaN(qty) || qty <= 0) {
      alert_toast("Please select a product and enter a valid quantity.", 'danger');
      return false;
    }
    if ($('#list').find('tr[data-id="' + product + '"]').length > 0) {
      alert_toast("Product already on the list.", 'danger');
      return false;
    }
    var $opt = $("#product option[value='" + product + "']");
    tr.attr('data-id', product);
    tr.find('.pname').empty().append('Name: ').append($('<b>').text($opt.attr('data-name') || '')).append(' ').append($('<sup>').text($opt.attr('data-measurement') || ''));
    tr.find('.pdesc b').text($opt.attr('data-description') || '');
    tr.find('[name="product_id[]"]').val(product);
    tr.find('[name="qty[]"]').val(qty);
    $('#list tbody').append(tr);
    $('#product').val('').trigger('change');
    $('#qty').val('');
  });
  $('#manage-expired').submit(function(e) {
    e.preventDefault();
    if ($("#list .item-row").length <= 0) {
      alert_toast("Please insert at least 1 item first.", 'danger');
      return false;
    }
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_expired',
      method: 'POST',
      data: $(this).serialize(),
      error: function() {
        end_load();
        alert_toast("Failed to save expired product entry.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Expired product entry saved", 'success');
          setTimeout(function() { location.href = "index.php?page=expired_product"; }, 900);
        } else {
          end_load();
          alert_toast("Unable to save entry. Ensure expiry dates are valid.", 'danger');
        }
      }
    });
  });
</script>
