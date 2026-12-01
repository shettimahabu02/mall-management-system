<?php
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/data/mms.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, role TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS products(id INTEGER PRIMARY KEY, name TEXT, barcode TEXT UNIQUE, price REAL, stock INTEGER, reorder_level INTEGER DEFAULT 5)");
$db->exec("CREATE TABLE IF NOT EXISTS sales(id INTEGER PRIMARY KEY, receipt_no TEXT, total REAL, payment_method TEXT, cashier TEXT, created_at TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS sale_items(id INTEGER PRIMARY KEY, sale_id INTEGER, product_id INTEGER, product_name TEXT, qty INTEGER, unit_price REAL)");
if (!$db->query("SELECT COUNT(*) FROM users")->fetchColumn()) {
  $s=$db->prepare("INSERT INTO users(username,password,role) VALUES(?,?,?)");
  $s->execute(['admin',password_hash('ChangeMe123!', PASSWORD_DEFAULT),'admin']);
}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
if (isset($_GET['logout'])) { session_destroy(); header('Location: /'); exit; }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['login'])) {
  $q=$db->prepare("SELECT * FROM users WHERE username=?"); $q->execute([trim($_POST['username'])]); $u=$q->fetch(PDO::FETCH_ASSOC);
  if ($u && password_verify($_POST['password'],$u['password'])) { $_SESSION['user']=$u['username']; $_SESSION['role']=$u['role']; header('Location: /'); exit; }
  $error='Incorrect username or password.';
}
if (!isset($_SESSION['user'])) {
?><!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>MMS Login</title><style>body{font:16px Arial;background:#eef2f7;display:grid;place-items:center;height:100vh;margin:0}.box{background:white;padding:32px;border-radius:16px;width:min(360px,85vw);box-shadow:0 8px 30px #0001}input,button{box-sizing:border-box;width:100%;padding:12px;margin:8px 0;border:1px solid #ccd3df;border-radius:8px}button{background:#174ea6;color:white;border:0;font-weight:bold;cursor:pointer}.muted{color:#64748b;font-size:13px}</style></head><body><form class="box" method="post"><h2>MMS · Mall Management</h2><p class="muted">Sign in to the test system</p><?= $error?'<p style="color:#b91c1c">'.h($error).'</p>':'' ?><input name="username" placeholder="Username" required><input name="password" type="password" placeholder="Password" required><button name="login">Sign in</button><p class="muted">First login: admin / ChangeMe123!</p></form></body></html><?php exit; }
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_product'])) {
  try {$q=$db->prepare("INSERT INTO products(name,barcode,price,stock,reorder_level) VALUES(?,?,?,?,?)");$q->execute([trim($_POST['name']),trim($_POST['barcode']),floatval($_POST['price']),intval($_POST['stock']),intval($_POST['reorder'])]);}
  catch(Throwable $e){$error='Could not save product. Barcode may already exist.';}
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['checkout'])) {
  $ids=$_POST['pid']??[]; $qtys=$_POST['qty']??[]; $cart=[]; $total=0;
  foreach($ids as $i=>$id){$qty=max(1,(int)($qtys[$i]??1));$q=$db->prepare("SELECT * FROM products WHERE id=?");$q->execute([(int)$id]);$p=$q->fetch(PDO::FETCH_ASSOC);if($p && $p['stock'] >= $qty){$cart[]=[$p,$qty];$total += $p['price']*$qty;}}
  if ($cart) {
    $db->beginTransaction();
    try {
      $receipt='MMS-'.date('Ymd-His').'-'.random_int(100,999);
      $q=$db->prepare("INSERT INTO sales(receipt_no,total,payment_method,cashier,created_at) VALUES(?,?,?,?,?)");
      $q->execute([$receipt,$total,$_POST['payment']??'Cash',$_SESSION['user'],date('Y-m-d H:i:s')]);$saleId=$db->lastInsertId();
      foreach($cart as [$p,$qty]){$db->prepare("INSERT INTO sale_items(sale_id,product_id,product_name,qty,unit_price) VALUES(?,?,?,?,?)")->execute([$saleId,$p['id'],$p['name'],$qty,$p['price']]);$db->prepare("UPDATE products SET stock=stock-? WHERE id=?")->execute([$qty,$p['id']]);}
      $db->commit(); header('Location: /?receipt='.$saleId); exit;
    } catch(Throwable $e){$db->rollBack();$error='Sale could not be completed.';}
  } else {$error='No valid items in the cart, or stock is insufficient.';}
}
$products=$db->query("SELECT * FROM products ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sales=$db->query("SELECT * FROM sales ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
$revenue=$db->query("SELECT COALESCE(SUM(total),0) FROM sales WHERE date(created_at)=date('now','localtime')")->fetchColumn();
$count=$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$low=$db->query("SELECT COUNT(*) FROM products WHERE stock<=reorder_level")->fetchColumn();
?><!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>MMS Dashboard</title><style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fb;color:#172033;font:14px Arial}.top{background:#142d55;color:white;padding:18px 24px;display:flex;justify-content:space-between;align-items:center}.wrap{max-width:1200px;margin:24px auto;padding:0 16px}.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.card,.panel{background:white;border-radius:13px;padding:18px;box-shadow:0 2px 12px #15294b0c;margin-bottom:16px}.num{font-size:26px;font-weight:bold;margin-top:8px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}input,select{padding:10px;border:1px solid #ccd4e0;border-radius:7px;margin:5px 0;max-width:100%}button{background:#1755a5;color:white;border:0;border-radius:7px;padding:10px 14px;cursor:pointer}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:9px;border-bottom:1px solid #e8edf4}th{color:#64748b}.muted{color:#64748b}.danger{color:#b45309}.row{display:flex;gap:8px;flex-wrap:wrap}.row input{flex:1;min-width:100px}@media(max-width:760px){.grid,.cards{grid-template-columns:1fr}.top{padding:14px;}}
@media print{body *{visibility:hidden}.receipt,.receipt *{visibility:visible}.receipt{position:absolute;left:0;top:0;width:72mm}}
</style></head><body><div class="top"><strong>MMS · Mall Management System</strong><span><?=h($_SESSION['user'])?> · <a style="color:white" href="?logout=1">Logout</a></span></div><div class="wrap">
<?php if($error):?><p style="color:#b91c1c"><?=h($error)?></p><?php endif;?>
<div class="cards"><div class="card">Today's sales<div class="num">₦<?=number_format((float)$revenue,2)?></div></div><div class="card">Registered products<div class="num"><?=h($count)?></div></div><div class="card">Low-stock products<div class="num danger"><?=h($low)?></div></div></div>
<?php if(isset($_GET['receipt'])): $q=$db->prepare("SELECT * FROM sales WHERE id=?");$q->execute([(int)$_GET['receipt']]);$sale=$q->fetch(PDO::FETCH_ASSOC);if($sale):?><div class="panel receipt"><h3>MALL MANAGEMENT SYSTEM</h3><p>Receipt: <?=h($sale['receipt_no'])?><br>Date: <?=h($sale['created_at'])?><br>Cashier: <?=h($sale['cashier'])?></p><table><tr><th>Item</th><th>Qty</th><th>Amount</th></tr><?php $q=$db->prepare("SELECT * FROM sale_items WHERE sale_id=?");$q->execute([$sale['id']]);foreach($q as $it):?><tr><td><?=h($it['product_name'])?></td><td><?=h($it['qty'])?></td><td>₦<?=number_format($it['qty']*$it['unit_price'],2)?></td></tr><?php endforeach;?></table><h3>Total: ₦<?=number_format($sale['total'],2)?></h3><p>Payment: <?=h($sale['payment_method'])?></p><p>Thank you for shopping with us.</p><button onclick="window.print()">Print receipt</button></div><?php endif;endif;?>
<div class="grid"><section class="panel"><h3>Register product</h3><form method="post"><input name="name" placeholder="Product name" required style="width:100%"><input name="barcode" placeholder="Barcode (existing or internal)" required style="width:100%"><div class="row"><input name="price" type="number" min="0" step=".01" placeholder="Selling price ₦" required><input name="stock" type="number" min="0" placeholder="Opening stock" required><input name="reorder" type="number" min="0" value="5" placeholder="Alert level"></div><button name="add_product">Save product</button></form><h3>Products & stock</h3><table><tr><th>Product</th><th>Barcode</th><th>Price</th><th>Stock</th></tr><?php foreach($products as $p):?><tr><td><?=h($p['name'])?></td><td><?=h($p['barcode'])?></td><td>₦<?=number_format($p['price'],2)?></td><td class="<?=$p['stock']<=$p['reorder_level']?'danger':''?>"><?=h($p['stock'])?></td></tr><?php endforeach;?></table></section>
<section class="panel"><h3>Point of Sale</h3><form method="post" id="pos"><p class="muted">Select products and quantities. A USB barcode scanner can type into the barcode field in a later POS upgrade.</p><div id="lines"><div class="row"><select name="pid[]" required style="flex:2"><option value="">Choose product</option><?php foreach($products as $p):?><option value="<?=$p['id']?>"><?=h($p['name'])?> — ₦<?=number_format($p['price'],2)?> (stock <?=$p['stock']?>)</option><?php endforeach;?></select><input name="qty[]" type="number" min="1" value="1" style="width:70px"></div></div><button type="button" onclick="addLine()">Add item</button><p>Payment method</p><select name="payment"><option>Cash</option><option>Bank transfer</option><option>Card / POS terminal</option></select><p><button name="checkout">Complete sale & deduct stock</button></p></form><h3>Recent sales</h3><table><tr><th>Receipt</th><th>Total</th><th>Payment</th><th>Cashier</th></tr><?php foreach($sales as $s):?><tr><td><?=h($s['receipt_no'])?></td><td>₦<?=number_format($s['total'],2)?></td><td><?=h($s['payment_method'])?></td><td><?=h($s['cashier'])?></td></tr><?php endforeach;?></table></section></div><p class="muted">MMS test starter. Use sample data only. Change the default password before sharing access.</p></div><script>function addLine(){let d=document.querySelector('#lines .row').cloneNode(true);d.querySelector('select').selectedIndex=0;d.querySelector('input').value=1;document.getElementById('lines').appendChild(d)}</script></body></html>