<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/db_connect.php';

sec_session_start();
if (sec_is_logged_in()) {
    header('Location: index.php?page=home');
    exit;
}

if (empty($_SESSION['setting_name'])) {
    try {
        $setting = $conn->fetchOne('SELECT id, name, email, contact, cover_img, about_content FROM system_settings ORDER BY id ASC LIMIT 1');
        if ($setting) {
            foreach ($setting as $key => $value) {
                $_SESSION['setting_' . $key] = (string) $value;
            }
        }
    } catch (Exception $ex) {
        error_log('[login.php settings] ' . $ex->getMessage());
    }
}
$appTitle = !empty($_SESSION['setting_name']) ? $_SESSION['setting_name'] : 'Pharmacy Sales and Inventory System';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title><?php echo e($appTitle); ?></title>
  <?php include __DIR__ . '/header.php'; ?>
  <style>
    body {
      width: 100%;
      height: 100vh;
      margin: 0;
    }
    main#main {
      width: 100%;
      height: 100vh;
      background: #fff;
      position: relative;
    }
    #login-right {
      position: absolute;
      right: 0;
      width: 40%;
      height: 100%;
      background: #fff;
      display: flex;
      align-items: center;
    }
    #login-left {
      position: absolute;
      left: 0;
      width: 60%;
      height: 100%;
      background: linear-gradient(135deg, #007bff 0%, #00b4d8 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #fff;
      text-align: center;
      padding: 2rem;
    }
    #login-right .card {
      margin: auto;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    }
    .logo {
      font-size: 6rem;
      background: #fff;
      padding: 0.35em 0.65em;
      border-radius: 50%;
      color: #d9534f;
      margin-bottom: 1rem;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    }
    @media (max-width: 768px) {
      #login-left { display: none; }
      #login-right { width: 100%; position: relative; }
    }
  </style>
</head>

<body>
  <main id="main">
    <div id="login-left">
      <div class="logo">
        <span class="fa fa-prescription-bottle-alt"></span>
      </div>
      <h2><b><?php echo e($appTitle); ?></b></h2>
      <p class="mt-2">Secure Inventory, Receiving, Expiry Alerts &amp; Point of Sale</p>
    </div>
    <div id="login-right">
      <div class="card col-md-9 col-lg-8">
        <div class="card-body p-4">
          <h4 class="text-center mb-4"><b>Sign In</b></h4>
          <form id="login-form" method="POST" autocomplete="off">
            <div class="form-group">
              <label for="username" class="control-label">Username</label>
              <input type="text" id="username" name="username" class="form-control" required autofocus>
            </div>
            <div class="form-group">
              <label for="password" class="control-label">Password</label>
              <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <div class="text-center mt-4">
              <button type="submit" class="btn btn-sm btn-block btn-primary col-md-6 mx-auto">Login</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>

  <script>
    $('#login-form').submit(function(e) {
      e.preventDefault();
      var $btn = $(this).find('button[type="submit"]');
      $btn.attr('disabled', true).html('Logging in...');
      $(this).find('.alert-danger').remove();
      $.ajax({
        url: 'ajax.php?action=login',
        method: 'POST',
        data: $(this).serialize(),
        error: function() {
          $('#login-form').prepend('<div class="alert alert-danger">Unable to reach server. Please try again.</div>');
          $btn.removeAttr('disabled').html('Login');
        },
        success: function(resp) {
          if (resp == 1) {
            location.href = 'index.php?page=home';
          } else {
            $('#login-form').prepend('<div class="alert alert-danger">Username or password is incorrect.</div>');
            $btn.removeAttr('disabled').html('Login');
          }
        }
      });
    });
  </script>
</body>

</html>
