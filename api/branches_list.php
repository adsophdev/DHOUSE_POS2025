
<?php
require_once __DIR__.'/_db.php'; require_auth();
$u = $_SESSION['user_id']; $t = $_SESSION['tenant_id'];
$st = $pdo->prepare("SELECT b.branch_id, b.name
                     FROM user_branch_assignments uba
                     JOIN branches b ON b.branch_id = uba.branch_id
                     WHERE uba.user_id = ? AND uba.tenant_id = ?
                     ORDER BY b.name");
$st->execute([$u,$t]);
echo json_encode($st->fetchAll());
