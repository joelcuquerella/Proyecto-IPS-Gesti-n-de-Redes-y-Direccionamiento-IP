<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/inventory.php';
require_once __DIR__ . '/../src/auth.php';
security_headers(); start_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET'); http_response_code(405);
    echo json_encode(['error'=>'Method not allowed']); exit;
}
$resource = $_GET['resource'] ?? '';
$sql = match ($resource) {
    'vlans' => 'SELECT id,tag,name FROM vlans ORDER BY tag',
    'networks' => 'SELECT id,name,cidr,vlan_id FROM networks ORDER BY id',
    'devices' => 'SELECT id,name,ip,network_id,notes FROM devices ORDER BY id',
    default => null,
};
if (!$sql) {
    http_response_code(404); echo json_encode(['error'=>'Unknown resource']); exit;
}
try {
    $db=get_connection();
    if(!current_user($db)){http_response_code(401);echo json_encode(['error'=>'Authentication required']);exit;}
    echo json_encode(['data'=>rows($db,$sql)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(503); echo json_encode(['error'=>'Inventory unavailable']);
}
