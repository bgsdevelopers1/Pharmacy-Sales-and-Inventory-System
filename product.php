<?php
if (!defined('APP_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/security.php';
    sec_require_admin(false);
}
require_once __DIR__ . '/db_connect.php';

$sku = sec_random_ref(8);
for ($attempt = 0; $attempt < 15; $attempt++) {
    $exists = $conn->fetchOne('SELECT id FROM product_list WHERE sku = ? LIMIT 1', array($sku));
    if (!$exists) {
        break;
    }
    $sku = sec_random_ref(8);
}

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

$products = $conn->fetchAll('SELECT id, category_id, type_id, sku, price, name, measurement, description, prescription FROM product_list ORDER BY id ASC');
?>
<style>
  input[type=checkbox] {
    transform: scale(1.4);
    margin-right: 6px;
  }
  td { vertical-align: middle !important; }
  td p { margin: unset; }
</style>
<div class="container-fluid">
  <div class="col-lg-12">
    <div class="row">
      <div class="col-md-4">
        <form action="" id="manage-product">
          <div class="card">
            <div class="card-header">Product Form</div>
            <div class="card-body">
              <input type="hidden" name="id">
              <div class="form-group">
                <label class="control-label">SKU</label>
                <input type="text" class="form-control" name="sku" value="<?php echo e($sku); ?>" required>
              </div>
              <div class="form-group">
                <label class="control-label">Category</label>
                <select name="category_id[]" class="custom-select browser-default select2" multiple="multiple">
                  <?php foreach ($categories as $row): ?>
                    <option value="<?php echo (int) $row['id']; ?>"><?php echo e($row['name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="control-label">Type</label>
                <select name="type_id" class="custom-select browser-default select2" required>
                  <option value=""></option>
                  <?php foreach ($types as $row): ?>
                    <option value="<?php echo (int) $row['id']; ?>"><?php echo e($row['name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="control-label">Product Name</label>
                <input type="text" class="form-control" name="name" required>
              </div>
              <div class="form-group">
                <label class="control-label">Measurement</label>
                <input type="text" class="form-control" name="measurement" required>
              </div>
              <div class="form-group">
                <label class="control-label">Description</label>
                <textarea class="form-control" cols="30" rows="3" name="description"></textarea>
              </div>
              <div class="form-group">
                <label class="control-label">Product Price</label>
                <input type="number" step="0.01" min="0" class="form-control text-right" name="price" required>
              </div>
              <div class="form-group">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" value="1" id="prescription" name="prescription">
                  <label class="form-check-label" for="prescription">Medicine requires prescription.</label>
                </div>
              </div>
            </div>
            <div class="card-footer">
              <div class="row">
                <div class="col-md-12 text-center">
                  <button type="submit" class="btn btn-sm btn-primary col-sm-4">Save</button>
                  <button class="btn btn-sm btn-secondary col-sm-4" type="button" onclick="frm_reset()">Cancel</button>
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <div class="col-md-8">
        <div class="card">
          <div class="card-header"><b>Product List</b></div>
          <div class="card-body">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th class="text-center">#</th>
                  <th class="text-center">Product Info</th>
                  <th class="text-center">Type</th>
                  <th class="text-center">Price</th>
                  <th class="text-center">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php $i = 1; foreach ($products as $row):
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
                <tr>
                  <td class="text-center"><?php echo $i++; ?></td>
                  <td>
                    <p>SKU : <b><?php echo e($row['sku']); ?></b></p>
                    <p><small>Category : <b><?php echo e($catText); ?></b></small></p>
                    <p><small>Name : <b><?php echo e($row['name']); ?></b> <sup><?php echo e($row['measurement']); ?></sup></small></p>
                    <p><small>Description : <b><?php echo e($row['description']); ?></b></small></p>
                    <?php if ((int) $row['prescription'] === 1): ?>
                      <span class="badge badge-warning">Medicine requires prescription</span>
                    <?php endif; ?>
                  </td>
                  <td><small><b><?php echo e($typeText); ?></b></small></td>
                  <td class="text-right"><small><b><?php echo number_format((float) $row['price'], 2); ?></b></small></td>
                  <td class="text-center">
                    <button class="btn btn-sm btn-primary edit_product" type="button"
                      data-id="<?php echo (int) $row['id']; ?>"
                      data-name="<?php echo e($row['name']); ?>"
                      data-sku="<?php echo e($row['sku']); ?>"
                      data-category_id="<?php echo e($row['category_id']); ?>"
                      data-description="<?php echo e($row['description']); ?>"
                      data-price="<?php echo e($row['price']); ?>"
                      data-type_id="<?php echo (int) $row['type_id']; ?>"
                      data-measurement="<?php echo e($row['measurement']); ?>"
                      data-prescription="<?php echo (int) $row['prescription']; ?>">Edit</button>
                    <button class="btn btn-sm btn-danger delete_product" type="button" data-id="<?php echo (int) $row['id']; ?>">Delete</button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  var defaultSku = <?php echo json_encode($sku); ?>;
  $('.select2').select2({
    placeholder: "Please select here",
    width: "100%"
  });
  function frm_reset() {
    var frm = $('#manage-product');
    frm.get(0).reset();
    frm.find("[name='id']").val('');
    frm.find("[name='sku']").val(defaultSku);
    frm.find("[name='prescription']").prop('checked', false);
    frm.find('select').val(null).trigger('change');
  }
  $('#manage-product').submit(function(e) {
    e.preventDefault();
    start_load();
    $.ajax({
      url: 'ajax.php?action=save_product',
      data: new FormData($(this)[0]),
      cache: false,
      contentType: false,
      processData: false,
      method: 'POST',
      error: function() {
        end_load();
        alert_toast("Failed to save product.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Product successfully added", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else if (resp == 2) {
          alert_toast("Product successfully updated", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to save product. Check SKU uniqueness and required fields.", 'danger');
        }
      }
    });
  });
  $(document).on('click', '.edit_product', function() {
    var frm = $('#manage-product');
    frm.get(0).reset();
    frm.find("[name='id']").val($(this).attr('data-id'));
    frm.find("[name='name']").val($(this).attr('data-name'));
    frm.find("[name='sku']").val($(this).attr('data-sku'));
    var rawCat = $(this).attr('data-category_id') || '';
    var catArr = rawCat ? rawCat.split(',').map(function(k) { return k.trim(); }).filter(Boolean) : [];
    frm.find("[name='category_id[]']").val(catArr);
    frm.find("[name='type_id']").val($(this).attr('data-type_id'));
    frm.find("[name='measurement']").val($(this).attr('data-measurement'));
    frm.find("[name='description']").val($(this).attr('data-description'));
    frm.find("[name='price']").val($(this).attr('data-price'));
    frm.find("[name='prescription']").prop('checked', $(this).attr('data-prescription') === '1');
    $('.select2').trigger('change');
  });
  $(document).on('click', '.delete_product', function() {
    _conf("Are you sure to delete this product?", "delete_product", [$(this).attr('data-id')]);
  });
  function delete_product($id) {
    start_load();
    $.ajax({
      url: 'ajax.php?action=delete_product',
      method: 'POST',
      data: { id: $id },
      error: function() {
        end_load();
        alert_toast("Failed to delete product.", 'danger');
      },
      success: function(resp) {
        if (resp == 1) {
          alert_toast("Product successfully deleted", 'success');
          setTimeout(function() { location.reload(); }, 900);
        } else {
          end_load();
          alert_toast("Unable to delete product.", 'danger');
        }
      }
    });
  }
  $('table').dataTable();
</script>
