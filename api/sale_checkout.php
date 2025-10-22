
<?php
require_once __DIR__.'/_db.php'; require_auth();

$branchId = $_POST['branch_id'] ?? ($_SESSION['branch_id'] ?? '');
$itemsJson = $_POST['items'] ?? '[]';
$items = json_decode($itemsJson, true) ?: [];
$t = $_SESSION['tenant_id'];
$u = $_SESSION['user_id'];

if (!$branchId || !count($items)) { http_response_code(400); echo json_encode(["error"=>"invalid"]); exit; }

try {
  $pdo->beginTransaction();

  // Create transaction id (UUID-like)
  $txn = bin2hex(random_bytes(8));
  $now = date('Y-m-d H:i:s');

  // Compute totals server-side
  $subtotal = 0; $tax = 0; $discount = 0; $total = 0;
  foreach($items as $it){
    $qty = max(1, (int)$it['qty']);
    $price = (float)$it['price'];
    $subtotal += $qty * $price;
  }
  // Simple tax: read from tenant configuration if present
  $confSt = $pdo->prepare("SELECT JSON_EXTRACT(configuration, '$.TaxEnabled') as te, JSON_EXTRACT(configuration, '$.TaxRate') as tr FROM tenants WHERE tenant_id=?");
  $confSt->execute([$t]);
  $conf = $confSt->fetch();
  $taxEnabled = ($conf && intval($conf['te']) == 1) || ($conf && $conf['te'] === 'true');
  $taxRate = $conf && $conf['tr'] !== null ? floatval($conf['tr']) : 0.0;
  $tax = $taxEnabled ? ($subtotal * $taxRate) : 0.0;
  $total = $subtotal - $discount + $tax;

  // Insert transaction
  $insT = $pdo->prepare("INSERT INTO transactions (transaction_id, tenant_id, branch_id, user_id, ts, subtotal, discount_total, tax_total, total_amount, payment_type)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Cash')");
  $insT->execute([$txn, $t, $branchId, $u, $now, $subtotal, $discount, $tax, $total]);

  // Insert items + decrement stock
  $insL = $pdo->prepare("INSERT INTO line_items (line_item_id, transaction_id, product_id, quantity, unit_price, discount_amount, tax_amount, subtotal)
                         VALUES (?, ?, ?, ?, ?, 0, 0, ?)");
  $decS = $pdo->prepare("UPDATE product_branches SET stock_level = stock_level - ?
                         WHERE tenant_id=? AND branch_id=? AND product_id=? AND stock_level >= ?");

  foreach($items as $it){
    $lineId = bin2hex(random_bytes(8));
    $pid = $it['product_id'];
    $qty = max(1, (int)$it['qty']);
    $price = (float)$it['price'];
    $sub = $qty * $price;
    $insL->execute([$lineId, $txn, $pid, $qty, $price, $sub]);
    $decS->execute([$qty, $t, $branchId, $pid, $qty]);
    if ($decS->rowCount() === 0) { throw new Exception('Insufficient stock for product ' . $pid); }
  }

  $pdo->commit();
  echo json_encode(["ok"=>true, "transaction_id"=>$txn, "total"=>$total]);
} catch(Exception $e){
  $pdo->rollBack();
  http_response_code(400);
  echo json_encode(["error"=>$e->getMessage()]);
}
