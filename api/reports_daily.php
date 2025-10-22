
<?php
require_once __DIR__.'/_db.php'; require_auth();

$branchId = $_GET['branch_id'] ?? ($_SESSION['branch_id'] ?? '');
$date = $_GET['date'] ?? date('Y-m-d');
$t = $_SESSION['tenant_id'];

$st = $pdo->prepare("
SELECT COALESCE(SUM(total_amount),0) AS total
FROM transactions
WHERE tenant_id=? AND branch_id=? AND DATE(ts)=?");
$st->execute([$t, $branchId, $date]);
$row = $st->fetch();
echo json_encode(["total" => floatval($row['total'] ?? 0)]);
