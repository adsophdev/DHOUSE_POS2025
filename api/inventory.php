
<?php
require_once __DIR__.'/_db.php'; require_auth();

$branchId = $_GET['branch_id'] ?? ($_SESSION['branch_id'] ?? '');
if (!$branchId) { http_response_code(400); echo json_encode(["error"=>"branch_id required"]); exit; }
$t = $_SESSION['tenant_id'];

// Guard: staff must belong to branch (admins/managers can see all in the tenant)
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'manager') {
  $chk = $pdo->prepare("SELECT 1 FROM user_branch_assignments WHERE user_id=? AND tenant_id=? AND branch_id=?");
  $chk->execute([$_SESSION['user_id'], $t, $branchId]);
  if (!$chk->fetchColumn()) { http_response_code(403); echo json_encode(["error"=>"forbidden"]); exit; }
}

// Use the view to resolve price and image
$st = $pdo->prepare("
SELECT v.product_id, v.sku, v.name, v.price, v.image_url, v.stock_level, v.reorder_point, v.is_active, p.category
FROM v_inventory_branch v
JOIN products p ON p.product_id = v.product_id
WHERE v.tenant_id = ? AND v.branch_id = ? AND v.is_active = 1
ORDER BY v.name");
$st->execute([$t, $branchId]);
echo json_encode($st->fetchAll());
