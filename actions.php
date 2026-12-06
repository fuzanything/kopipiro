<?php
if (!isset($db)) { http_response_code(403); exit; }
// Semua perubahan data hanya melalui POST dan pemeriksaan CSRF.
if ($_SERVER['REQUEST_METHOD']!=='POST') return;
csrf();
$action=post('action');
$back='menu';
try {
    switch ($action) {
        case 'register':
            requireRole('guest'); $back='register';
            $name=post('name'); $email=strtolower(post('email')); $password=(string)($_POST['password']??'');
            if (!$name || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || strlen($password)<8 || strlen($password)>72) throw new RuntimeException('Isi nama, email yang valid, dan password 8–72 karakter.');
            $q=$db->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]); if ($q->fetch()) throw new RuntimeException('Email sudah terdaftar.');
            $q=$db->prepare("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'customer')"); $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
            flash('Registrasi berhasil. Silakan masuk untuk mendapatkan diskon.'); go('login');
        case 'login':
            requireRole('guest'); $back='login';
            $q=$db->prepare('SELECT * FROM users WHERE email=?'); $q->execute([strtolower(post('email'))]); $u=$q->fetch();
            if (!$u || !password_verify((string)($_POST['password']??''),$u['password_hash'])) throw new RuntimeException('Email atau password salah.');
            session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['role']];
            flash('Selamat datang, '.$u['name'].'!'); go($u['role']==='customer'?'menu':'dashboard');
        case 'logout':
            unset($_SESSION['user']); session_regenerate_id(true); flash('Anda telah keluar.'); go();
        case 'add':
            requireRole('guest','customer'); $id=(int)post('id');
            $q=$db->prepare('SELECT id FROM products WHERE id=? AND active=1'); $q->execute([$id]); if (!$q->fetch()) throw new RuntimeException('Produk tidak tersedia.');
            $_SESSION['cart'][$id]=min(99,($_SESSION['cart'][$id]??0)+1); flash('Produk ditambahkan ke keranjang.'); go();
        case 'cart':
            requireRole('guest','customer'); $back='checkout';
            foreach (($_SESSION['cart']??[]) as $id=>$old) {
                if (!isset($_POST['qty'][$id])) continue;
                $n=max(0,min(99,(int)$_POST['qty'][$id])); if ($n===0) unset($_SESSION['cart'][$id]); else $_SESSION['cart'][$id]=$n;
            }
            flash('Keranjang diperbarui.'); go('checkout');
        case 'order':
            requireRole('guest','customer'); $back='checkout'; $name=role()==='customer'?user()['name']:post('name');
            if (!$name || strlen($name)>100) throw new RuntimeException('Masukkan nama pemesan yang valid.');
            $db->beginTransaction();
            // Mengunci daftar kasir agar alokasi pesanan dilakukan bergantian secara konsisten.
            $cashiers=$db->query("SELECT id FROM users WHERE role='cashier' ORDER BY id FOR UPDATE")->fetchAll();
            if (!$cashiers) throw new RuntimeException('Belum ada kasir yang tersedia.');
            $d=cartData($db); if (!$d['items']) throw new RuntimeException('Keranjang masih kosong.');
            if (count($d['items'])!==count($_SESSION['cart']??[])) throw new RuntimeException('Ada produk yang sudah tidak tersedia. Hapus produk tersebut dari keranjang.');
            $cashier=$db->query("SELECT u.id FROM users u LEFT JOIN orders o ON o.cashier_id=u.id AND o.status IN ('pending','processing') WHERE u.role='cashier' GROUP BY u.id ORDER BY COUNT(o.id),u.id LIMIT 1")->fetchColumn();
            $q=$db->prepare('INSERT INTO orders(customer_id,cashier_id,customer_name,subtotal,discount,total) VALUES (?,?,?,?,?,?)');
            $q->execute([role()==='customer'?user()['id']:null,$cashier,$name,$d['subtotal'],$d['discount'],$d['total']]); $id=(int)$db->lastInsertId();
            $q=$db->prepare('INSERT INTO order_items(order_id,product_id,product_name,unit_price,quantity) VALUES (?,?,?,?,?)');
            foreach ($d['items'] as $p) $q->execute([$id,$p['id'],$p['name'],$p['price'],$p['quantity']]);
            $db->commit(); unset($_SESSION['cart']); $_SESSION['last_order']=$id; flash('Pesanan berhasil dibuat. Nomor pesanan #'.$id.'.'); go('success');
        case 'clear_cart':
            requireRole('guest','customer'); unset($_SESSION['cart']); flash('Keranjang dikosongkan.'); go('checkout');
        case 'product':
            requireRole('owner'); $back='products';
            $id=(int)post('id'); $name=post('name'); $category=post('category'); $description=post('description'); $price=filter_var(post('price'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000000]]); $rating=filter_var(post('rating'),FILTER_VALIDATE_FLOAT);
            if (!$name || strlen($name)>120 || !$description || !in_array($category,['coffee','non-coffee','food'],true) || $price===false || $rating===false || $rating<0 || $rating>5) throw new RuntimeException('Periksa nama, kategori, deskripsi, harga dan rating (0–5).');
            $old=null; if ($id) { $q=$db->prepare('SELECT * FROM products WHERE id=?'); $q->execute([$id]); $old=$q->fetch(); if (!$old) throw new RuntimeException('Produk tidak ditemukan.'); }
            $image=imageUpload()??($old['image']??'assets/default.svg');
            if ($id) { $q=$db->prepare('UPDATE products SET name=?,category=?,description=?,price=?,rating=?,image=? WHERE id=?'); $q->execute([$name,$category,$description,$price,$rating,$image,$id]); }
            else { $q=$db->prepare('INSERT INTO products(name,category,description,price,rating,image) VALUES (?,?,?,?,?,?)'); $q->execute([$name,$category,$description,$price,$rating,$image]); }
            flash('Produk berhasil disimpan.'); go('products');
        case 'toggle':
            requireRole('owner'); $q=$db->prepare('UPDATE products SET active=1-active WHERE id=?'); $q->execute([(int)post('id')]); flash('Status produk diperbarui.'); go('products');
        case 'status':
            requireRole('cashier'); $back='dashboard'; $id=(int)post('id'); $status=post('status');
            $db->beginTransaction(); $q=$db->prepare('SELECT status FROM orders WHERE id=? AND cashier_id=? FOR UPDATE'); $q->execute([$id,user()['id']]); $current=$q->fetchColumn();
            $allowed=['pending'=>['processing','cancelled'],'processing'=>['completed','cancelled']];
            if (!$current || !in_array($status,$allowed[$current]??[],true)) throw new RuntimeException('Pesanan bukan milik Anda atau perubahan status tidak diizinkan.');
            $q=$db->prepare('UPDATE orders SET status=? WHERE id=? AND cashier_id=?'); $q->execute([$status,$id,user()['id']]); $db->commit(); flash('Status pesanan diperbarui.'); go('dashboard');
        default: http_response_code(400); exit('Aksi tidak dikenal.');
    }
} catch (Throwable $ex) {
    if ($db->inTransaction()) $db->rollBack();
    if ($ex instanceof PDOException) { error_log($ex->getMessage()); flash('Operasi database gagal. Coba lagi.','error'); }
    else { flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Terjadi kesalahan.','error'); }
    go($back);
}
