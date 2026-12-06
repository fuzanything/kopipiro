<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
$config = require __DIR__.'/config.php';
try {
    $db = new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4", $config['username'], $config['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    http_response_code(503); exit('Database belum terhubung. Nyalakan MySQL, import database.sql dan periksa config.php.');
}
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rupiah(int $n): string { return 'Rp '.number_format($n,0,',','.'); }
function go(string $page='menu'): never { header('Location: index.php?page='.$page); exit; }
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = [$message,$type]; }
function takeFlash(): ?array { $f=$_SESSION['flash']??null; unset($_SESSION['flash']); return $f; }
function user(): ?array { return $_SESSION['user']??null; }
function role(): string { return user()['role']??'guest'; }
function requireRole(string ...$roles): void { if (!in_array(role(),$roles,true)) { http_response_code(403); exit('403 - Akses ditolak.'); } }
function token(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function csrf(): void { if (!hash_equals(token(), (string)($_POST['csrf']??''))) { http_response_code(403); exit('Token keamanan tidak valid.'); } }
function field(): string { return '<input type="hidden" name="csrf" value="'.e(token()).'">'; }
function cartCount(): int { return array_sum($_SESSION['cart']??[]); }
function cartData(PDO $db): array {
    $cart=$_SESSION['cart']??[]; $items=[]; $subtotal=0;
    if ($cart) {
        $q=$db->prepare('SELECT * FROM products WHERE active=1 AND id IN ('.implode(',',array_fill(0,count($cart),'?')).')'); $q->execute(array_keys($cart));
        foreach ($q->fetchAll() as $p) { $p['quantity']=(int)$cart[$p['id']]; $p['line_total']=(int)$p['price']*$p['quantity']; $subtotal+=$p['line_total']; $items[]=$p; }
    }
    $discount=role()==='customer' ? intdiv($subtotal,10) : 0;
    return ['items'=>$items,'subtotal'=>$subtotal,'discount'=>$discount,'total'=>$subtotal-$discount];
}
function categoryLabel(string $c): string { return ['coffee'=>'Coffee','non-coffee'=>'Non-coffee','food'=>'Food'][$c]??$c; }
function statusLabel(string $s): string { return ['pending'=>'Menunggu','processing'=>'Diproses','completed'=>'Selesai','cancelled'=>'Dibatalkan'][$s]??$s; }
function post(string $key): string { return trim((string)($_POST[$key]??'')); }
function imageUpload(): ?string {
    if (!isset($_FILES['image']) || $_FILES['image']['error']===UPLOAD_ERR_NO_FILE) return null;
    $f=$_FILES['image'];
    if ($f['error']!==UPLOAD_ERR_OK || $f['size']>3*1024*1024) throw new RuntimeException('Gambar maksimal 3 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if (!$ext || !getimagesize($f['tmp_name'])) throw new RuntimeException('Gunakan gambar JPG, PNG atau WEBP yang valid.');
    $path='uploads/'.bin2hex(random_bytes(16)).'.'.$ext;
    if (!move_uploaded_file($f['tmp_name'],__DIR__.'/'.$path)) throw new RuntimeException('Gagal menyimpan gambar.');
    return $path;
}
