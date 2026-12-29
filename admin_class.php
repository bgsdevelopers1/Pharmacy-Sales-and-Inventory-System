<?php
/**
 * Application action controller backed by Cloudflare D1 (SQLite).
 * Enforces parameterized queries, bcrypt passwords, and server-side RBAC.
 */

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/db_connect.php';

sec_session_start();

class Action
{
    /** @var D1Client */
    private $db;

    public function __construct($db = null)
    {
        if ($db instanceof D1Client) {
            $this->db = $db;
        } else {
            global $conn;
            $this->db = ($conn instanceof D1Client) ? $conn : new D1Client();
        }
    }

    /**
     * Authenticate staff/admin user using bcrypt password_verify().
     * Returns: 1 = success, 3 = invalid credentials
     */
    public function login()
    {
        $username = sec_clean_str(isset($_POST['username']) ? $_POST['username'] : '', 100);
        $password = (string) (isset($_POST['password']) ? $_POST['password'] : '');

        if ($username === '' || $password === '') {
            return 3;
        }

        $user = $this->db->fetchOne(
            'SELECT id, name, username, password, type FROM users WHERE username = ? LIMIT 1',
            array($username)
        );

        if (!$user || !isset($user['password']) || !password_verify($password, (string) $user['password'])) {
            return 3;
        }

        // Prevent session fixation
        session_regenerate_id(true);
        $_SESSION['login_id']       = (int) $user['id'];
        $_SESSION['login_name']     = (string) $user['name'];
        $_SESSION['login_username'] = (string) $user['username'];
        $_SESSION['login_type']     = (int) $user['type'];
        // Rotate CSRF token on login
        $_SESSION['_csrf_token']    = bin2hex(random_bytes(32));

        // Load system settings into session safely
        $setting = $this->db->fetchOne('SELECT id, name, email, contact, cover_img, about_content FROM system_settings ORDER BY id ASC LIMIT 1');
        if ($setting) {
            foreach ($setting as $key => $value) {
                $_SESSION['setting_' . $key] = (string) $value;
            }
        }

        return 1;
    }

    public function logout()
    {
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        session_destroy();
        header('Location: login.php');
        exit;
    }

    /**
     * Save (create/update) user.
     * Admin can manage any user and set role. Cashier can only edit their own account.
     * Returns: 1 = saved, 2 = duplicate username, 0 = error
     */
    public function save_user()
    {
        sec_require_login(true);

        $id       = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name     = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 200);
        $username = sec_clean_str(isset($_POST['username']) ? $_POST['username'] : '', 100);
        $password = (string) (isset($_POST['password']) ? $_POST['password'] : '');
        $isAdmin  = sec_is_admin();

        if (!$isAdmin) {
            // Non-admins may only update their own account
            $selfId = (int) $_SESSION['login_id'];
            if ($id !== $selfId) {
                http_response_code(403);
                return 0;
            }
        }

        if ($name === '' || $username === '') {
            return 0;
        }

        // Duplicate username check
        if ($id === 0) {
            $dup = $this->db->fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', array($username));
        } else {
            $dup = $this->db->fetchOne('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1', array($username, $id));
        }
        if ($dup) {
            return 2;
        }

        if ($id === 0) {
            if (strlen($password) < 6) {
                return 3; // password too short
            }
            $type = (isset($_POST['type']) && (int) $_POST['type'] === 1) ? 1 : 2;
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $this->db->execute(
                'INSERT INTO users (name, username, password, type) VALUES (?, ?, ?, ?)',
                array($name, $username, $hash, $type)
            );
            return 1;
        }

        // Update existing user
        $existing = $this->db->fetchOne('SELECT id, type FROM users WHERE id = ? LIMIT 1', array($id));
        if (!$existing) {
            return 0;
        }

        $type = $isAdmin && isset($_POST['type'])
            ? (((int) $_POST['type'] === 1) ? 1 : 2)
            : (int) $existing['type'];

        if ($password !== '') {
            if (strlen($password) < 6) {
                return 3;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $this->db->execute(
                'UPDATE users SET name = ?, username = ?, password = ?, type = ? WHERE id = ?',
                array($name, $username, $hash, $type, $id)
            );
        } else {
            $this->db->execute(
                'UPDATE users SET name = ?, username = ?, type = ? WHERE id = ?',
                array($name, $username, $type, $id)
            );
        }

        if ($id === (int) $_SESSION['login_id']) {
            $_SESSION['login_name']     = $name;
            $_SESSION['login_username'] = $username;
            $_SESSION['login_type']     = $type;
        }

        return 1;
    }

    public function delete_user()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0 || $id === (int) $_SESSION['login_id']) {
            return 0;
        }
        $this->db->execute('DELETE FROM users WHERE id = ?', array($id));
        return 1;
    }

    public function save_settings()
    {
        sec_require_admin(true);

        $name    = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 200);
        $email   = sec_clean_str(isset($_POST['email']) ? $_POST['email'] : '', 200);
        $contact = sec_clean_str(isset($_POST['contact']) ? $_POST['contact'] : '', 50);
        $about   = sec_clean_str(isset($_POST['about']) ? $_POST['about'] : '', 5000);

        if ($name === '') {
            return 0;
        }

        $chk = $this->db->fetchOne('SELECT id, cover_img FROM system_settings ORDER BY id ASC LIMIT 1');
        $coverImg = $chk ? (string) $chk['cover_img'] : '';

        if (isset($_FILES['img']) && !empty($_FILES['img']['tmp_name'])) {
            $check = sec_validate_upload($_FILES['img']);
            if (!$check['ok']) {
                return 0;
            }
            $uploadDir = __DIR__ . '/assets/uploads';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }
            $fname = time() . '_' . bin2hex(random_bytes(6)) . '.' . $check['ext'];
            if (!move_uploaded_file($_FILES['img']['tmp_name'], $uploadDir . '/' . $fname)) {
                return 0;
            }
            $coverImg = $fname;
        }

        if ($chk) {
            $this->db->execute(
                'UPDATE system_settings SET name = ?, email = ?, contact = ?, cover_img = ?, about_content = ? WHERE id = ?',
                array($name, $email, $contact, $coverImg, $about, (int) $chk['id'])
            );
        } else {
            $this->db->execute(
                'INSERT INTO system_settings (name, email, contact, cover_img, about_content) VALUES (?, ?, ?, ?, ?)',
                array($name, $email, $contact, $coverImg, $about)
            );
        }

        $setting = $this->db->fetchOne('SELECT id, name, email, contact, cover_img, about_content FROM system_settings ORDER BY id ASC LIMIT 1');
        if ($setting) {
            foreach ($setting as $key => $value) {
                $_SESSION['setting_' . $key] = (string) $value;
            }
        }
        return 1;
    }

    public function save_category()
    {
        sec_require_admin(true);
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 150);
        if ($name === '') {
            return 0;
        }

        if ($id === 0) {
            $this->db->execute('INSERT INTO category_list (name) VALUES (?)', array($name));
            return 1;
        }
        $this->db->execute('UPDATE category_list SET name = ? WHERE id = ?', array($name, $id));
        return 2;
    }

    public function delete_category()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->execute('DELETE FROM category_list WHERE id = ?', array($id));
        return 1;
    }

    public function save_type()
    {
        sec_require_admin(true);
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 150);
        if ($name === '') {
            return 0;
        }

        if ($id === 0) {
            $this->db->execute('INSERT INTO type_list (name) VALUES (?)', array($name));
            return 1;
        }
        $this->db->execute('UPDATE type_list SET name = ? WHERE id = ?', array($name, $id));
        return 2;
    }

    public function delete_type()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $inUse = (int) $this->db->fetchValue('SELECT COUNT(*) FROM product_list WHERE type_id = ?', array($id), 0);
        if ($inUse > 0) {
            return 2; // referenced by existing products
        }
        $this->db->execute('DELETE FROM type_list WHERE id = ?', array($id));
        return 1;
    }

    public function save_supplier()
    {
        sec_require_admin(true);
        $id      = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name    = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 200);
        $contact = sec_clean_str(isset($_POST['contact']) ? $_POST['contact'] : '', 50);
        $address = sec_clean_str(isset($_POST['address']) ? $_POST['address'] : '', 500);

        if ($name === '') {
            return 0;
        }

        if ($id === 0) {
            $this->db->execute(
                'INSERT INTO supplier_list (supplier_name, contact, address) VALUES (?, ?, ?)',
                array($name, $contact, $address)
            );
            return 1;
        }
        $this->db->execute(
            'UPDATE supplier_list SET supplier_name = ?, contact = ?, address = ? WHERE id = ?',
            array($name, $contact, $address, $id)
        );
        return 2;
    }

    public function delete_supplier()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $inUse = (int) $this->db->fetchValue('SELECT COUNT(*) FROM receiving_list WHERE supplier_id = ?', array($id), 0);
        if ($inUse > 0) {
            return 2;
        }
        $this->db->execute('DELETE FROM supplier_list WHERE id = ?', array($id));
        return 1;
    }

    public function save_product()
    {
        sec_require_admin(true);
        $id           = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name         = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 150);
        $sku          = sec_clean_code(isset($_POST['sku']) ? $_POST['sku'] : '', 50);
        $typeId       = isset($_POST['type_id']) ? (int) $_POST['type_id'] : 0;
        $measurement  = sec_clean_str(isset($_POST['measurement']) ? $_POST['measurement'] : '', 100);
        $description  = sec_clean_str(isset($_POST['description']) ? $_POST['description'] : '', 1000);
        $price        = isset($_POST['price']) ? (float) $_POST['price'] : 0.0;
        $prescription = !empty($_POST['prescription']) ? 1 : 0;

        $catIds = array();
        if (isset($_POST['category_id']) && is_array($_POST['category_id'])) {
            foreach ($_POST['category_id'] as $cid) {
                $ci = (int) $cid;
                if ($ci > 0) {
                    $catIds[] = $ci;
                }
            }
        }
        $categoryStr = implode(',', array_unique($catIds));

        if ($name === '' || $typeId <= 0 || $price < 0) {
            return 0;
        }

        if ($sku === '') {
            $sku = $this->generateUniqueSku();
        }

        if ($id === 0) {
            $this->db->execute(
                'INSERT INTO product_list (name, sku, category_id, type_id, measurement, description, price, prescription) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                array($name, $sku, $categoryStr, $typeId, $measurement, $description, $price, $prescription)
            );
            return 1;
        }

        $this->db->execute(
            'UPDATE product_list SET name = ?, sku = ?, category_id = ?, type_id = ?, measurement = ?, description = ?, price = ?, prescription = ? WHERE id = ?',
            array($name, $sku, $categoryStr, $typeId, $measurement, $description, $price, $prescription, $id)
        );
        return 2;
    }

    public function delete_product()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->batch(array(
            array('sql' => 'DELETE FROM inventory WHERE product_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM expired_product WHERE product_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM product_list WHERE id = ?', 'params' => array($id)),
        ));
        return 1;
    }

    public function save_receiving()
    {
        sec_require_admin(true);

        $id         = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $supplierId = isset($_POST['supplier_id']) ? (int) $_POST['supplier_id'] : 0;
        $refNo      = sec_clean_code(isset($_POST['ref_no']) ? $_POST['ref_no'] : '', 64);

        $productIds  = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : array();
        $qtys        = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
        $prices      = isset($_POST['price']) && is_array($_POST['price']) ? $_POST['price'] : array();
        $expiryDates = isset($_POST['expiry_date']) && is_array($_POST['expiry_date']) ? $_POST['expiry_date'] : array();
        $invIds      = isset($_POST['inv_id']) && is_array($_POST['inv_id']) ? $_POST['inv_id'] : array();

        if ($supplierId <= 0 || empty($productIds)) {
            return 0;
        }

        $items = array();
        $computedTotal = 0.0;
        foreach ($productIds as $k => $pidRaw) {
            $pid   = (int) $pidRaw;
            $qty   = isset($qtys[$k]) ? (float) $qtys[$k] : 0.0;
            $price = isset($prices[$k]) ? (float) $prices[$k] : 0.0;
            $exp   = isset($expiryDates[$k]) ? sec_validate_date($expiryDates[$k]) : null;
            $invId = isset($invIds[$k]) ? (int) $invIds[$k] : 0;
            if ($pid <= 0 || $qty <= 0 || $price < 0) {
                continue;
            }
            $computedTotal += $qty * $price;
            $items[] = array(
                'inv_id'      => $invId,
                'product_id'  => $pid,
                'qty'         => $qty,
                'price'       => $price,
                'expiry_date' => $exp,
            );
        }

        if (empty($items)) {
            return 0;
        }

        if ($id === 0) {
            if ($refNo === '') {
                $refNo = $this->generateUniqueRef('receiving_list');
            } else {
                $exists = $this->db->fetchOne('SELECT id FROM receiving_list WHERE ref_no = ? LIMIT 1', array($refNo));
                if ($exists) {
                    $refNo = $this->generateUniqueRef('receiving_list');
                }
            }

            $this->db->execute(
                'INSERT INTO receiving_list (ref_no, supplier_id, total_amount) VALUES (?, ?, ?)',
                array($refNo, $supplierId, $computedTotal)
            );
            $newId = $this->db->lastInsertId();
            if ($newId <= 0) {
                $newId = (int) $this->db->fetchValue('SELECT id FROM receiving_list WHERE ref_no = ? LIMIT 1', array($refNo), 0);
            }

            $batch = array();
            foreach ($items as $item) {
                $details = json_encode(array('price' => (string) $item['price'], 'qty' => (string) $item['qty']));
                $batch[] = array(
                    'sql' => 'INSERT INTO inventory (form_id, product_id, qty, expiry_date, type, stock_from, other_details, remarks) VALUES (?, ?, ?, ?, 1, ?, ?, ?)',
                    'params' => array(
                        $newId,
                        $item['product_id'],
                        $item['qty'],
                        $item['expiry_date'],
                        'receiving',
                        $details,
                        'Stock from Receiving-' . $refNo,
                    ),
                );
            }
            $this->db->batch($batch);
            return 1;
        }

        // Update existing receiving record
        $existing = $this->db->fetchOne('SELECT id, ref_no FROM receiving_list WHERE id = ? LIMIT 1', array($id));
        if (!$existing) {
            return 0;
        }
        $refNo = (string) $existing['ref_no'];

        $keepIds = array();
        foreach ($items as $item) {
            if ($item['inv_id'] > 0) {
                $keepIds[] = $item['inv_id'];
            }
        }

        $batch = array();
        $batch[] = array(
            'sql'    => 'UPDATE receiving_list SET supplier_id = ?, total_amount = ? WHERE id = ?',
            'params' => array($supplierId, $computedTotal, $id),
        );

        if (!empty($keepIds)) {
            $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
            $batch[] = array(
                'sql'    => "DELETE FROM inventory WHERE type = 1 AND form_id = ? AND id NOT IN ($placeholders)",
                'params' => array_merge(array($id), $keepIds),
            );
        } else {
            $batch[] = array(
                'sql'    => 'DELETE FROM inventory WHERE type = 1 AND form_id = ?',
                'params' => array($id),
            );
        }

        foreach ($items as $item) {
            $details = json_encode(array('price' => (string) $item['price'], 'qty' => (string) $item['qty']));
            if ($item['inv_id'] > 0) {
                $batch[] = array(
                    'sql' => 'UPDATE inventory SET product_id = ?, qty = ?, expiry_date = ?, other_details = ?, remarks = ?, date_updated = datetime(\'now\') WHERE id = ? AND type = 1 AND form_id = ?',
                    'params' => array(
                        $item['product_id'],
                        $item['qty'],
                        $item['expiry_date'],
                        $details,
                        'Stock from Receiving-' . $refNo,
                        $item['inv_id'],
                        $id,
                    ),
                );
            } else {
                $batch[] = array(
                    'sql' => 'INSERT INTO inventory (form_id, product_id, qty, expiry_date, type, stock_from, other_details, remarks) VALUES (?, ?, ?, ?, 1, ?, ?, ?)',
                    'params' => array(
                        $id,
                        $item['product_id'],
                        $item['qty'],
                        $item['expiry_date'],
                        'receiving',
                        $details,
                        'Stock from Receiving-' . $refNo,
                    ),
                );
            }
        }

        $this->db->batch($batch);
        return 1;
    }

    public function delete_receiving()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->batch(array(
            array('sql' => 'DELETE FROM inventory WHERE type = 1 AND form_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM receiving_list WHERE id = ?', 'params' => array($id)),
        ));
        return 1;
    }

    public function save_customer()
    {
        sec_require_admin(true);
        $id      = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $name    = sec_clean_str(isset($_POST['name']) ? $_POST['name'] : '', 200);
        $contact = sec_clean_str(isset($_POST['contact']) ? $_POST['contact'] : '', 50);
        $address = sec_clean_str(isset($_POST['address']) ? $_POST['address'] : '', 500);

        if ($name === '') {
            return 0;
        }

        if ($id === 0) {
            $this->db->execute(
                'INSERT INTO customer_list (name, contact, address) VALUES (?, ?, ?)',
                array($name, $contact, $address)
            );
            return 1;
        }
        $this->db->execute(
            'UPDATE customer_list SET name = ?, contact = ?, address = ? WHERE id = ?',
            array($name, $contact, $address, $id)
        );
        return 2;
    }

    public function delete_customer()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->execute('DELETE FROM customer_list WHERE id = ?', array($id));
        return 1;
    }

    public function chk_prod_availability()
    {
        sec_require_login(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(array('available' => 0, 'price' => 0));
        }

        $row = $this->db->fetchOne(
            'SELECT p.price,
                COALESCE((SELECT SUM(qty) FROM inventory WHERE type = 1 AND product_id = p.id), 0) AS inn,
                COALESCE((SELECT SUM(qty) FROM inventory WHERE type = 2 AND product_id = p.id), 0) AS out_qty,
                COALESCE((SELECT SUM(qty) FROM expired_product WHERE product_id = p.id), 0) AS ex
             FROM product_list p
             WHERE p.id = ?
             LIMIT 1',
            array($id)
        );

        if (!$row) {
            return json_encode(array('available' => 0, 'price' => 0));
        }

        $available = (float) $row['inn'] - (float) $row['out_qty'] - (float) $row['ex'];
        return json_encode(array(
            'available' => $available,
            'price'     => (float) $row['price'],
        ));
    }

    public function save_sales()
    {
        sec_require_login(true);

        $id             = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $customerId     = isset($_POST['customer_id']) ? (int) $_POST['customer_id'] : 0;
        $refNo          = sec_clean_code(isset($_POST['ref_no']) ? $_POST['ref_no'] : '', 64);
        $amountTendered = isset($_POST['amount_tendered']) ? (float) $_POST['amount_tendered'] : 0.0;

        $productIds = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : array();
        $qtys       = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
        $invIds     = isset($_POST['inv_id']) && is_array($_POST['inv_id']) ? $_POST['inv_id'] : array();

        if (empty($productIds)) {
            return 0;
        }

        $items = array();
        $computedTotal = 0.0;

        foreach ($productIds as $k => $pidRaw) {
            $pid   = (int) $pidRaw;
            $qty   = isset($qtys[$k]) ? (float) $qtys[$k] : 0.0;
            $invId = isset($invIds[$k]) ? (int) $invIds[$k] : 0;
            if ($pid <= 0 || $qty <= 0) {
                continue;
            }

            // Look up authoritative price & available stock server-side
            $prod = $this->db->fetchOne(
                'SELECT p.id, p.price,
                    COALESCE((SELECT SUM(qty) FROM inventory WHERE type = 1 AND product_id = p.id), 0) AS inn,
                    COALESCE((SELECT SUM(qty) FROM inventory WHERE type = 2 AND product_id = p.id AND id != ?), 0) AS out_qty,
                    COALESCE((SELECT SUM(qty) FROM expired_product WHERE product_id = p.id), 0) AS ex
                 FROM product_list p
                 WHERE p.id = ?
                 LIMIT 1',
                array($invId, $pid)
            );
            if (!$prod) {
                return 0;
            }

            $available = (float) $prod['inn'] - (float) $prod['out_qty'] - (float) $prod['ex'];
            if ($qty > $available) {
                return -1; // insufficient stock
            }

            $price = (float) $prod['price'];
            $computedTotal += $qty * $price;
            $items[] = array(
                'inv_id'     => $invId,
                'product_id' => $pid,
                'qty'        => $qty,
                'price'      => $price,
            );
        }

        if (empty($items)) {
            return 0;
        }

        if ($amountTendered < 0) {
            $amountTendered = 0.0;
        }
        if ($amountTendered < $computedTotal) {
            return -2; // insufficient payment tendered
        }
        $amountChange = round($amountTendered - $computedTotal, 2);

        if ($id === 0) {
            if ($refNo === '') {
                $refNo = $this->generateUniqueRef('sales_list');
            } else {
                $exists = $this->db->fetchOne('SELECT id FROM sales_list WHERE ref_no = ? LIMIT 1', array($refNo));
                if ($exists) {
                    $refNo = $this->generateUniqueRef('sales_list');
                }
            }

            $this->db->execute(
                'INSERT INTO sales_list (ref_no, customer_id, total_amount, amount_tendered, amount_change) VALUES (?, ?, ?, ?, ?)',
                array($refNo, $customerId, $computedTotal, $amountTendered, $amountChange)
            );
            $newId = $this->db->lastInsertId();
            if ($newId <= 0) {
                $newId = (int) $this->db->fetchValue('SELECT id FROM sales_list WHERE ref_no = ? LIMIT 1', array($refNo), 0);
            }

            $batch = array();
            foreach ($items as $item) {
                $details = json_encode(array('price' => (string) $item['price'], 'qty' => (string) $item['qty']));
                $batch[] = array(
                    'sql' => 'INSERT INTO inventory (form_id, product_id, qty, type, stock_from, other_details, remarks) VALUES (?, ?, ?, 2, ?, ?, ?)',
                    'params' => array(
                        $newId,
                        $item['product_id'],
                        $item['qty'],
                        'Sales',
                        $details,
                        'Stock out from Sales-' . $refNo,
                    ),
                );
            }
            $this->db->batch($batch);
            return $newId;
        }

        // Update existing sale (bugfix: delete type = 2, NOT type = 1!)
        $existing = $this->db->fetchOne('SELECT id, ref_no FROM sales_list WHERE id = ? LIMIT 1', array($id));
        if (!$existing) {
            return 0;
        }
        $refNo = (string) $existing['ref_no'];

        $keepIds = array();
        foreach ($items as $item) {
            if ($item['inv_id'] > 0) {
                $keepIds[] = $item['inv_id'];
            }
        }

        $batch = array();
        $batch[] = array(
            'sql'    => 'UPDATE sales_list SET customer_id = ?, total_amount = ?, amount_tendered = ?, amount_change = ?, date_updated = datetime(\'now\') WHERE id = ?',
            'params' => array($customerId, $computedTotal, $amountTendered, $amountChange, $id),
        );

        if (!empty($keepIds)) {
            $placeholders = implode(',', array_fill(0, count($keepIds), '?'));
            $batch[] = array(
                'sql'    => "DELETE FROM inventory WHERE type = 2 AND form_id = ? AND id NOT IN ($placeholders)",
                'params' => array_merge(array($id), $keepIds),
            );
        } else {
            $batch[] = array(
                'sql'    => 'DELETE FROM inventory WHERE type = 2 AND form_id = ?',
                'params' => array($id),
            );
        }

        foreach ($items as $item) {
            $details = json_encode(array('price' => (string) $item['price'], 'qty' => (string) $item['qty']));
            if ($item['inv_id'] > 0) {
                $batch[] = array(
                    'sql' => 'UPDATE inventory SET product_id = ?, qty = ?, other_details = ?, remarks = ?, date_updated = datetime(\'now\') WHERE id = ? AND type = 2 AND form_id = ?',
                    'params' => array(
                        $item['product_id'],
                        $item['qty'],
                        $details,
                        'Stock out from Sales-' . $refNo,
                        $item['inv_id'],
                        $id,
                    ),
                );
            } else {
                $batch[] = array(
                    'sql' => 'INSERT INTO inventory (form_id, product_id, qty, type, stock_from, other_details, remarks) VALUES (?, ?, ?, 2, ?, ?, ?)',
                    'params' => array(
                        $id,
                        $item['product_id'],
                        $item['qty'],
                        'Sales',
                        $details,
                        'Stock out from Sales-' . $refNo,
                    ),
                );
            }
        }

        $this->db->batch($batch);
        return $id;
    }

    public function delete_sales()
    {
        sec_require_login(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->batch(array(
            array('sql' => 'DELETE FROM inventory WHERE type = 2 AND form_id = ?', 'params' => array($id)),
            array('sql' => 'DELETE FROM sales_list WHERE id = ?', 'params' => array($id)),
        ));
        return 1;
    }

    public function save_expired()
    {
        sec_require_admin(true);

        $productIds  = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : array();
        $qtys        = isset($_POST['qty']) && is_array($_POST['qty']) ? $_POST['qty'] : array();
        $expiryDates = isset($_POST['expiry_date']) && is_array($_POST['expiry_date']) ? $_POST['expiry_date'] : array();
        $invIds      = isset($_POST['inv_id']) && is_array($_POST['inv_id']) ? $_POST['inv_id'] : array();

        if (empty($productIds)) {
            return 0;
        }

        $batch = array();
        foreach ($productIds as $k => $pidRaw) {
            $pid = (int) $pidRaw;
            $qty = isset($qtys[$k]) ? (float) $qtys[$k] : 0.0;
            $exp = isset($expiryDates[$k]) ? sec_validate_date($expiryDates[$k]) : null;
            $invId = isset($invIds[$k]) ? (int) $invIds[$k] : 0;
            if ($pid <= 0 || $qty <= 0 || $exp === null) {
                continue;
            }
            $batch[] = array(
                'sql'    => 'INSERT INTO expired_product (product_id, qty, date_expired) VALUES (?, ?, ?)',
                'params' => array($pid, $qty, $exp),
            );
            if ($invId > 0) {
                $batch[] = array(
                    'sql'    => 'UPDATE inventory SET expired_confirmed = 1 WHERE id = ?',
                    'params' => array($invId),
                );
            }
        }

        if (empty($batch)) {
            return 0;
        }

        $this->db->batch($batch);
        return 1;
    }

    public function delete_expired()
    {
        sec_require_admin(true);
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            return 0;
        }
        $this->db->execute('DELETE FROM expired_product WHERE id = ?', array($id));
        return 1;
    }

    private function generateUniqueSku()
    {
        for ($i = 0; $i < 20; $i++) {
            $sku = sec_random_ref(8);
            $exists = $this->db->fetchOne('SELECT id FROM product_list WHERE sku = ? LIMIT 1', array($sku));
            if (!$exists) {
                return $sku;
            }
        }
        return strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    }

    private function generateUniqueRef($table)
    {
        $allowedTables = array('receiving_list', 'sales_list');
        if (!in_array($table, $allowedTables, true)) {
            throw new InvalidArgumentException('Invalid reference table');
        }
        for ($i = 0; $i < 20; $i++) {
            $ref = sec_random_ref(8);
            $exists = $this->db->fetchOne("SELECT id FROM {$table} WHERE ref_no = ? LIMIT 1", array($ref));
            if (!$exists) {
                return $ref;
            }
        }
        return strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    }
}
