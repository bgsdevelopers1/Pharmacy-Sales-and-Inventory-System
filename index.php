<?php
require_once __DIR__ . '/includes/security.php';
sec_require_login(false);

define('APP_BOOTSTRAPPED', true);

$page = isset($_GET['page']) ? (string) $_GET['page'] : 'home';

$staffPages = array('home', 'inventory', 'sales', 'pos');
$adminPages = array(
    'receiving', 'manage_receiving',
    'categories', 'types',
    'product',
    'expired_product', 'manage_expired',
    'supplier', 'customer',
    'users',
);
$allowedPages = array_merge($staffPages, $adminPages);

if (!in_array($page, $allowedPages, true)) {
    $page = 'home';
}
$accessDenied = in_array($page, $adminPages, true) && !sec_is_admin();
if ($accessDenied) {
    http_response_code(403);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Pharmacy Sales and Inventory System</title>
  <?php include __DIR__ . '/header.php'; ?>
  <style>
    body {
      background: #80808045;
    }
    .modal-dialog.large {
      width: 80% !important;
      max-width: unset;
    }
    .modal-dialog.mid-large {
      width: 50% !important;
      max-width: unset;
    }
  </style>
</head>

<body>
  <?php include __DIR__ . '/topbar.php'; ?>
  <?php include __DIR__ . '/navbar.php'; ?>
  <div class="toast" id="alert_toast" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="toast-body text-white"></div>
  </div>
  <main id="view-panel">
    <?php
    if ($accessDenied) {
        echo '<div class="container-fluid mt-4"><div class="alert alert-danger"><b>Access Denied:</b> Administrator access is required to view this page.</div></div>';
    } else {
        include __DIR__ . '/' . $page . '.php';
    }
    ?>
  </main>

  <div id="preloader"></div>
  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>

  <div class="modal fade" id="confirm_modal" role="dialog">
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Confirmation</h5>
        </div>
        <div class="modal-body">
          <div id="delete_content"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="confirm" onclick="">Continue</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="uni_modal" role="dialog">
    <div class="modal-dialog modal-md" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"></h5>
        </div>
        <div class="modal-body"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Pure vanilla JS preloader auto-hide fallback so spinner can never get stuck
    (function() {
      function hidePreloader() {
        var el = document.getElementById('preloader');
        if (!el) return;
        el.style.transition = 'opacity 0.2s ease';
        el.style.opacity = '0';
        setTimeout(function() {
          if (el && el.parentNode) {
            el.parentNode.removeChild(el);
          }
        }, 250);
      }
      if (document.readyState === 'interactive' || document.readyState === 'complete') {
        hidePreloader();
      } else {
        document.addEventListener('DOMContentLoaded', hidePreloader);
      }
      window.addEventListener('load', hidePreloader);
      setTimeout(hidePreloader, 2500);
    })();

    window.start_load = function() {
      if ($('#preloader2').length === 0) {
        $('body').prepend('<div id="preloader2"></div>');
      }
    };
    window.end_load = function() {
      $('#preloader2').fadeOut('fast', function() {
        $(this).remove();
      });
    };

    window.uni_modal = function($title, $url, $size) {
      $title = $title || '';
      $url = $url || '';
      $size = $size || '';
      start_load();
      $.ajax({
        url: $url,
        error: function(err) {
          end_load();
          alert_toast("An error occurred while loading content.", "danger");
        },
        success: function(resp) {
          if (resp) {
            $('#uni_modal .modal-title').text($title);
            $('#uni_modal .modal-body').html(resp);
            if ($size !== '') {
              $('#uni_modal .modal-dialog').attr('class', 'modal-dialog ' + $size);
            } else {
              $('#uni_modal .modal-dialog').attr('class', 'modal-dialog modal-md');
            }
            $('#uni_modal').modal({
              show: true,
              backdrop: 'static',
              keyboard: false,
              focus: true
            });
          }
          end_load();
        }
      });
    };

    window._conf = function($msg, $func, $params) {
      $params = ($params || []).map(function(p) { return parseInt(p, 10) || 0; });
      $('#confirm_modal #confirm').attr('onclick', $func + '(' + $params.join(',') + ')');
      $('#confirm_modal .modal-body').text($msg);
      $('#confirm_modal').modal('show');
    };

    window.alert_toast = function($msg, $bg) {
      $msg = $msg || '';
      $bg = $bg || 'success';
      $('#alert_toast').removeClass('bg-success bg-danger bg-info bg-warning');
      if (['success', 'danger', 'info', 'warning'].indexOf($bg) !== -1) {
        $('#alert_toast').addClass('bg-' + $bg);
      }
      $('#alert_toast .toast-body').text($msg);
      $('#alert_toast').toast({ delay: 3000 }).toast('show');
    };
  </script>
</body>

</html>
