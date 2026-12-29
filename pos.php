<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_login(false);
}
require_once __DIR__ . '/db_connect.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$refNo = '';
$customerId = 0;
$amountTendered = 0.0;
$amountChange = 0.0;
$invRows = array();

if ($id > 0) {
    $qry = $conn->fetchOne('SELECT id, ref_no, customer_id, total_amount, amount_tendered, amount_change FROM sales_list WHERE id = ? LIMIT 1', array($id));
    if ($qry) {
        $refNo = (string) $qry['ref_no'];
        $customerId = (int) $qry['customer_id'];
        $amountTendered = (float) $qry['amount_tendered'];
        $amountChange = (float) $qry['amount_change'];
        $invRows = $conn->fetchAll('SELECT id, product_id, qty, other_details FROM inventory WHERE type = 2 AND form_id = ? ORDER BY id ASC', array($id));
    } else {
        $id = 0;
    }
}

$customers = $conn->fetchAll('SELECT id, name FROM customer_list ORDER BY name ASC');
$products  = $conn->fetchAll('SELECT id, name, sku, measurement, description, price FROM product_list ORDER BY name ASC');
$prodMap   = array();
foreach ($products as $p) {
    $prodMap[(int) $p['id']] = $p;
}
?>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="card">
      <div class="card-header">
        <h4 class="mb-0"><?php echo $id > 0 ? 'Edit Sale' : 'Point of Sale (POS)'; ?></h4>
      </div>
      <div class="card-body">
        <form action="" id="manage-sales">
          <input type="hidden" name="id" value="<?php echo $id > 0 ? $id : ''; ?>">
          <input type="hidden" name="ref_no" value="<?php echo e($refNo); ?>">
          <div class="row">
            <div class="form-group col-md-5">
              <label class="control-label">Customer</label>
              <select name="customer_id" class="custom-select browser-default select2">
                <option value="0" <?php echo ($customerId === 0) ? 'selected' : ''; ?>>Guest</option>
                <?php foreach ($customers as $row): ?>
                  <option value="<?php echo (int) $row['id']; ?>" <?php echo ((int) $row['id'] === $customerId) ? 'selected' : ''; ?>><?php echo e($row['name']); ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <hr>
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
                <col width="35%">
                <col width="12%">
                <col width="20%">
                <col width="23%">
                <col width="10%">
              </colgroup>
              <thead>
                <tr>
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
                    $pid = (int) $row['product_id'];
                    $pName = isset($prodMap[$pid]) ? $prodMap[$pid]['name'] : 'Unknown';
                    $pMeas = isset($prodMap[$pid]) ? $prodMap[$pid]['measurement'] : '';
                    $pDesc = isset($prodMap[$pid]) ? $prodMap[$pid]['description'] : '';
                    $itemPrice = is_array($details) && isset($details['price']) ? (float) $details['price'] : (isset($prodMap[$pid]) ? (float) $prodMap[$pid]['price'] : 0.0);
                ?>
                <tr class="item-row" data-id="<?php echo $pid; ?>">
                  <td>
                    <input type="hidden" name="inv_id[]" value="<?php echo (int) $row['id']; ?>">
                    <input type="hidden" name="product_id[]" value="<?php echo $pid; ?>">
                    <p class="pname">Name: <b><?php echo e($pName); ?></b> <sup><?php echo e($pMeas); ?></sup></p>
                    <p class="pdesc"><small><i>Description: <b><?php echo e($pDesc); ?></b></i></small></p>
                  </td>
                  <td><input type="number" min="1" step="any" name="qty[]" value="<?php echo e($row['qty']); ?>" class="form-control form-control-sm text-right" required></td>
                  <td>
                    <input type="hidden" name="price[]" value="<?php echo e($itemPrice); ?>">
                    <p class="price text-right"><?php echo number_format($itemPrice, 2); ?></p>
                  </td>
                  <td><p class="amount text-right">0.00</p></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" onclick="rem_list($(this))"><i class="fa fa-trash"></i></button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th class="text-right" colspan="3">Total</th>
                  <th class="text-right tamount">0.00</th>
                  <th></th>
                </tr>
              </tfoot>
            </table>
          </div>
          <div class="row mt-2">
            <div class="col-lg-12">
              <button class="btn btn-primary col-sm-3 btn-sm float-right" type="button" id="pay">Pay</button>
              <a href="index.php?page=sales" class="btn btn-secondary col-sm-2 btn-sm float-right mr-2">Back</a>
            </div>
          </div>

          <div class="modal fade" id="pay_modal" role="dialog">
            <div class="modal-dialog modal-md" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title">Payment</h5>
                </div>
                <div class="modal-body">
                  <div class="container-fluid">
                    <div class="form-group">
                      <label class="control-label">Total Amount</label>
                      <input type="text" name="tamount" value="0.00" class="form-control text-right" readonly>
                    </div>
                    <div class="form-group">
                      <label class="control-label">Amount Tendered</label>
                      <input type="number" step="0.01" min="0" name="amount_tendered" value="<?php echo $id > 0 ? e($amountTendered) : '0'; ?>" class="form-control text-right">
                    </div>
                    <div class="form-group">
                      <label class="control-label">Change</label>
                      <input type="text" name="change" value="<?php echo $id > 0 ? number_format($amountChange, 2, '.', '') : '0.00'; ?>" class="form-control text-right" readonly>
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="submit" class="btn btn-primary">Confirm Payment</button>
                  <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                </div>
              </div>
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
      <td>
        <input type="hidden" name="inv_id[]" value="">
        <input type="hidden" name="product_id[]" value="">
        <p class="pname">Name: <b>product</b></p>
        <p class="pdesc"><small><i>Description: <b>Description</b></i></small></p>
      </td>
      <td><input type="number" min="1" step="any" name="qty[]" value="" class="form-control form-control-sm text-right" required></td>
      <td>
        <input type="hidden" name="price[]" value="">
        <p class="price text-right">0.00</p>
      </td>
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
  $('#pay').click(function() {
    if ($("#list .item-row").length <= 0) {
      alert_toast("Please insert at least 1 item first.", 'danger');
      return false;
    }
    calculate_total();
    $('#pay_modal').modal('show');
  });
  $('#search_prod').click(function() {
    uni_modal("Find Available Product", "find_product.php", "large");
  });
  function rem_list(_this) {
    _this.closest('tr').remove();
    calculate_total();
  }
  function select_prod($id) {
    $('#product').val($id).trigger('change');
    $('#uni_modal').modal('hide');
  }
  $(document).on('keyup change', '#list [name="qty[]"]', function() {
    calculate_total();
  });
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
    start_load();
    $.ajax({
      url: 'ajax.php?action=chk_prod_availability',
      method: 'POST',
      data: { id: product },
      error: function() {
        end_load();
        alert_toast("Unable to verify product availability.", 'danger');
      },
      success: function(raw) {
        end_load();
        var resp;
        try {
          resp = JSON.parse(raw);
        } catch (err) {
          alert_toast("Invalid response from server.", 'danger');
          return;
        }
        if (Number(resp.available) >= qty) {
          var $opt = $("#product option[value='" + product + "']");
          var unitPrice = Number(resp.price) || 0;
          tr.attr('data-id', product);
          tr.find('.pname').empty().append('Name: ').append($('<b>').text($opt.attr('data-name') || '')).append(' ').append($('<sup>').text($opt.attr('data-measurement') || ''));
          tr.find('.pdesc b').text($opt.attr('data-description') || '');
          tr.find('.price').text(unitPrice.toFixed(2));
          tr.find('[name="product_id[]"]').val(product);
          tr.find('[name="qty[]"]').val(qty);
          tr.find('[name="price[]"]').val(unitPrice);
          $('#list tbody').append(tr);
          calculate_total();
          $('#product').val('').trigger('change');
          $('#qty').val('');
        } else {
          alert_toast("Requested quantity exceeds available stock (" + resp.available + ").", 'danger');
        }
      }
    });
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
    $('[name="tamount"]').val(total.toFixed(2));
    $('#list .tamount').text(total.toLocaleString('en-US', { style: 'decimal', maximumFractionDigits: 2, minimumFractionDigits: 2 }));
    update_change();
  }
  function update_change() {
    var tendered = parseFloat($('[name="amount_tendered"]').val()) || 0;
    var tamount = parseFloat($('[name="tamount"]').val()) || 0;
    $('[name="change"]').val((tendered - tamount).toFixed(2));
  }
  $('[name="amount_tendered"]').on('keyup change', update_change);
  $('#manage-sales').submit(function(e) {
    e.preventDefault();
    if ($("#list .item-row").length <= 0) {
      alert_toast("Please insert at least 1 item first.", 'danger');
      return false;
    }
    var tendered = parseFloat($('[name="amount_tendered"]').val()) || 0;
    var tamount = parseFloat($('[name="tamount"]').val()) || 0;
    if (tendered < tamount) {
      alert_toast("Amount tendered must be at least " + tamount.toFixed(2), 'danger');
      return false;
    }
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_sales',
      method: 'POST',
      data: $(this).serialize(),
      error: function() {
        end_load();
        alert_toast("Failed to save sale.", 'danger');
      },
      success: function(resp) {
        var saleId = parseInt(resp, 10);
        if (saleId > 0) {
          end_load();
          $('#pay_modal').modal('hide');
          alert_toast("Sale successfully submitted", 'success');
          var nw = window.open("print_sales.php?id=" + saleId, "_blank", "height=700,width=900");
          if (nw) {
            nw.focus();
          }
          setTimeout(function() {
            location.href = "index.php?page=sales";
          }, 900);
        } else if (resp == -1) {
          end_load();
          alert_toast("Insufficient stock for one or more items.", 'danger');
        } else if (resp == -2) {
          end_load();
          alert_toast("Amount tendered is less than the total amount.", 'danger');
        } else {
          end_load();
          alert_toast("Unable to save sale.", 'danger');
        }
      }
    });
  });
</script>
