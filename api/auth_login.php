
<?php
require_once __DIR__.'/_db.php';

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

$st = $pdo->prepare("SELECT user_id, tenant_id, username, password_hash, role, is_active
                     FROM users WHERE username=? AND is_active=1 LIMIT 1");
$st->execute([$username]);
$user = $st->fetch();

if (!$user) { http_response_code(401); echo json_encode(["error"=>"invalid"]); exit; }

$passOK = ($password === $user['password_hash']) || password_verify($password, $user['password_hash']);
if (!$passOK) { http_response_code(401); echo json_encode(["error"=>"invalid"]); exit; }

$b = $pdo->prepare("SELECT b.branch_id, b.name
                    FROM user_branch_assignments uba
                    JOIN branches b ON b.branch_id = uba.branch_id
                    WHERE uba.user_id = ? AND uba.tenant_id = ?
                    ORDER BY b.name");
$b->execute([$user['user_id'], $user['tenant_id']]);
$branches = $b->fetchAll();

$def = $pdo->prepare("SELECT branch_id FROM user_branch_assignments
                      WHERE user_id=? AND tenant_id=? AND is_default=1 LIMIT 1");
$def->execute([$user['user_id'], $user['tenant_id']]);
$default = $def->fetchColumn() ?: ($branches[0]['branch_id'] ?? null);

$_SESSION['user_id']   = $user['user_id'];
$_SESSION['tenant_id'] = $user['tenant_id'];
$_SESSION['role']      = $user['role'];
$_SESSION['branch_id'] = $default;

echo json_encode([
  "userId" => $user['user_id'],
  "tenantId" => $user['tenant_id'],
  "role" => $user['role'],
  "branches" => $branches,
  "defaultBranchId" => $default
]);
