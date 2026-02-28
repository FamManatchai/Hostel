<?php
require_once __DIR__ . '/config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$resource = $_GET['resource'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

$pdo = getDB();

try {
    switch ($resource) {

        // =====================================================
        // DASHBOARD
        // =====================================================
        case 'dashboard':
            $stats = [];
            
            $stats['total_rooms'] = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
            $stats['occupied'] = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='occupied'")->fetchColumn();
            $stats['available'] = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='available'")->fetchColumn();
            $stats['maintenance'] = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status='maintenance'")->fetchColumn();
            $stats['active_tenants'] = $pdo->query("SELECT COUNT(*) FROM tenants WHERE status='active'")->fetchColumn();
            
            // Revenue this month
            $monthStart = date('Y-m-01');
            $monthEnd = date('Y-m-t');
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND paid_date BETWEEN ? AND ?");
            $stmt->execute([$monthStart, $monthEnd]);
            $stats['revenue_month'] = (float)$stmt->fetchColumn();
            
            // Overdue count
            $stats['overdue_count'] = $pdo->query("SELECT COUNT(*) FROM payments WHERE status='pending' AND due_date < CURDATE()")->fetchColumn();
            
            // Upcoming payments (next 7 days)
            $stmt = $pdo->prepare("
                SELECT p.*, t.name AS tenant_name, r.room_number
                FROM payments p
                JOIN tenants t ON p.tenant_id = t.id
                JOIN rooms r ON p.room_id = r.id
                WHERE p.status IN ('pending','partial')
                AND p.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                ORDER BY p.due_date ASC
                LIMIT 10
            ");
            $stmt->execute();
            $stats['upcoming_payments'] = $stmt->fetchAll();
            
            // Overdue payments
            $stmt = $pdo->prepare("
                SELECT p.*, t.name AS tenant_name, r.room_number
                FROM payments p
                JOIN tenants t ON p.tenant_id = t.id
                JOIN rooms r ON p.room_id = r.id
                WHERE p.status='pending' AND p.due_date < CURDATE()
                ORDER BY p.due_date ASC
                LIMIT 10
            ");
            $stmt->execute();
            $stats['overdue_payments'] = $stmt->fetchAll();
            
            // Monthly revenue chart (last 6 months)
            $stmt = $pdo->query("
                SELECT DATE_FORMAT(paid_date,'%Y-%m') as month, SUM(amount) as total
                FROM payments WHERE status='paid' AND paid_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                GROUP BY month ORDER BY month ASC
            ");
            $stats['revenue_chart'] = $stmt->fetchAll();
            
            jsonResponse(['success' => true, 'data' => $stats]);
            break;

        // =====================================================
        // ROOMS
        // =====================================================
        case 'rooms':
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id) {
                    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
                    $stmt->execute([$id]);
                    $room = $stmt->fetch();
                    jsonResponse($room ? ['success' => true, 'data' => $room] : ['error' => 'Not found'], $room ? 200 : 404);
                } else {
                    $filter = $_GET['status'] ?? '';
                    if ($filter) {
                        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE status = ? ORDER BY floor, room_number");
                        $stmt->execute([$filter]);
                    } else {
                        $stmt = $pdo->query("SELECT * FROM rooms ORDER BY floor, room_number");
                    }
                    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
                }
            }
            elseif ($method === 'POST') {
                $stmt = $pdo->prepare("INSERT INTO rooms (room_number, floor, type, monthly_price, deposit_amount, status, description) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$input['room_number'], $input['floor'], $input['type'], $input['monthly_price'], $input['deposit_amount'], $input['status'] ?? 'available', $input['description'] ?? '']);
                $id = $pdo->lastInsertId();
                jsonResponse(['success' => true, 'id' => $id], 201);
            }
            elseif ($method === 'PUT') {
                $id = $_GET['id'] ?? $input['id'];
                $stmt = $pdo->prepare("UPDATE rooms SET room_number=?, floor=?, type=?, monthly_price=?, deposit_amount=?, status=?, description=? WHERE id=?");
                $stmt->execute([$input['room_number'], $input['floor'], $input['type'], $input['monthly_price'], $input['deposit_amount'], $input['status'], $input['description'] ?? '', $id]);
                jsonResponse(['success' => true]);
            }
            elseif ($method === 'DELETE') {
                $id = $_GET['id'];
                // Check no active tenants
                $cnt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE room_id=? AND status='active'");
                $cnt->execute([$id]);
                if ($cnt->fetchColumn() > 0) {
                    jsonResponse(['error' => 'ไม่สามารถลบได้: ยังมีผู้เช่าอยู่'], 400);
                }
                $pdo->prepare("DELETE FROM rooms WHERE id=?")->execute([$id]);
                jsonResponse(['success' => true]);
            }
            break;

        // =====================================================
        // TENANTS
        // =====================================================
        case 'tenants':
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id) {
                    $stmt = $pdo->prepare("
                        SELECT t.*, r.room_number, r.monthly_price, r.deposit_amount, r.type AS room_type
                        FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id
                        WHERE t.id = ?
                    ");
                    $stmt->execute([$id]);
                    $tenant = $stmt->fetch();
                    if ($tenant) {
                        // Get deposit info
                        $dep = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE tenant_id=? AND type='deposit' AND status='paid'");
                        $dep->execute([$id]);
                        $tenant['paid_deposit'] = (float)$dep->fetchColumn();
                        jsonResponse(['success' => true, 'data' => $tenant]);
                    } else {
                        jsonResponse(['error' => 'Not found'], 404);
                    }
                } else {
                    $stmt = $pdo->query("
                        SELECT t.*, r.room_number, r.monthly_price
                        FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id
                        ORDER BY t.status DESC, t.name ASC
                    ");
                    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
                }
            }
            elseif ($method === 'POST') {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO tenants (room_id, name, phone, id_card, start_date, end_date, payment_due_day, status, notes) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$input['room_id'], $input['name'], $input['phone'] ?? '', $input['id_card'] ?? '', $input['start_date'] ?? null, $input['end_date'] ?? null, $input['payment_due_day'] ?? 1, $input['status'] ?? 'active', $input['notes'] ?? '']);
                $tenantId = $pdo->lastInsertId();
                // Update room status if active
                if (($input['status'] ?? 'active') === 'active') {
                    $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$input['room_id']]);
                }
                $pdo->commit();
                jsonResponse(['success' => true, 'id' => $tenantId], 201);
            }
            elseif ($method === 'PUT') {
                $id = $_GET['id'] ?? $input['id'];
                $old = $pdo->prepare("SELECT * FROM tenants WHERE id=?");
                $old->execute([$id]);
                $oldData = $old->fetch();
                
                $stmt = $pdo->prepare("UPDATE tenants SET room_id=?, name=?, phone=?, id_card=?, start_date=?, end_date=?, payment_due_day=?, status=?, notes=? WHERE id=?");
                $stmt->execute([$input['room_id'], $input['name'], $input['phone'] ?? '', $input['id_card'] ?? '', $input['start_date'] ?? null, $input['end_date'] ?? null, $input['payment_due_day'] ?? 1, $input['status'] ?? 'active', $input['notes'] ?? '', $id]);
                
                // Update room statuses
                if ($oldData && $oldData['room_id'] && $oldData['room_id'] != $input['room_id']) {
                    $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$oldData['room_id']]);
                }
                if (($input['status'] ?? 'active') === 'active') {
                    $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=?")->execute([$input['room_id']]);
                } else {
                    // check if other active tenant
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE room_id=? AND status='active' AND id!=?");
                    $cnt->execute([$input['room_id'], $id]);
                    if ($cnt->fetchColumn() == 0) {
                        $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$input['room_id']]);
                    }
                }
                jsonResponse(['success' => true]);
            }
            elseif ($method === 'DELETE') {
                $id = $_GET['id'];
                $t = $pdo->prepare("SELECT * FROM tenants WHERE id=?");
                $t->execute([$id]);
                $tenant = $t->fetch();
                $pdo->prepare("DELETE FROM tenants WHERE id=?")->execute([$id]);
                if ($tenant && $tenant['room_id']) {
                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE room_id=? AND status='active'");
                    $cnt->execute([$tenant['room_id']]);
                    if ($cnt->fetchColumn() == 0) {
                        $pdo->prepare("UPDATE rooms SET status='available' WHERE id=?")->execute([$tenant['room_id']]);
                    }
                }
                jsonResponse(['success' => true]);
            }
            break;

        // =====================================================
        // PAYMENTS
        // =====================================================
        case 'payments':
            if ($method === 'GET') {
                $id = $_GET['id'] ?? null;
                if ($id) {
                    $stmt = $pdo->prepare("
                        SELECT p.*, t.name AS tenant_name, t.phone, r.room_number
                        FROM payments p
                        JOIN tenants t ON p.tenant_id = t.id
                        JOIN rooms r ON p.room_id = r.id
                        WHERE p.id = ?
                    ");
                    $stmt->execute([$id]);
                    $payment = $stmt->fetch();
                    jsonResponse($payment ? ['success' => true, 'data' => $payment] : ['error' => 'Not found'], $payment ? 200 : 404);
                } else {
                    $where = ['1=1'];
                    $params = [];
                    if (!empty($_GET['tenant_id'])) { $where[] = 'p.tenant_id=?'; $params[] = $_GET['tenant_id']; }
                    if (!empty($_GET['type'])) { $where[] = 'p.type=?'; $params[] = $_GET['type']; }
                    if (!empty($_GET['status'])) { $where[] = 'p.status=?'; $params[] = $_GET['status']; }
                    if (!empty($_GET['month'])) { $where[] = 'DATE_FORMAT(p.due_date,"%Y-%m")=?'; $params[] = $_GET['month']; }
                    
                    $sql = "
                        SELECT p.*, t.name AS tenant_name, r.room_number
                        FROM payments p
                        JOIN tenants t ON p.tenant_id = t.id
                        JOIN rooms r ON p.room_id = r.id
                        WHERE " . implode(' AND ', $where) . "
                        ORDER BY p.due_date DESC
                        LIMIT 200
                    ";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
                }
            }
            elseif ($method === 'POST') {
                // Auto-update overdue status first
                $pdo->query("UPDATE payments SET status='overdue' WHERE status='pending' AND due_date < CURDATE()");
                
                $ref = 'PAY-' . strtoupper(uniqid());
                $stmt = $pdo->prepare("INSERT INTO payments (tenant_id, room_id, type, amount, due_date, status, qr_ref, note) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$input['tenant_id'], $input['room_id'], $input['type'], $input['amount'], $input['due_date'], $input['status'] ?? 'pending', $ref, $input['note'] ?? '']);
                $id = $pdo->lastInsertId();
                jsonResponse(['success' => true, 'id' => $id, 'ref' => $ref], 201);
            }
            elseif ($method === 'PUT') {
                $id = $_GET['id'] ?? $input['id'];
                if (isset($input['action']) && $input['action'] === 'mark_paid') {
                    $stmt = $pdo->prepare("UPDATE payments SET status='paid', paid_date=? WHERE id=?");
                    $stmt->execute([$input['paid_date'] ?? date('Y-m-d'), $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE payments SET type=?, amount=?, due_date=?, status=?, note=? WHERE id=?");
                    $stmt->execute([$input['type'], $input['amount'], $input['due_date'], $input['status'], $input['note'] ?? '', $id]);
                }
                jsonResponse(['success' => true]);
            }
            elseif ($method === 'DELETE') {
                $id = $_GET['id'];
                $pdo->prepare("DELETE FROM payments WHERE id=?")->execute([$id]);
                jsonResponse(['success' => true]);
            }
            break;

        // =====================================================
        // SETTINGS
        // =====================================================
        case 'settings':
            if ($method === 'GET') {
                $stmt = $pdo->query("SELECT `key`, `value` FROM settings WHERE `key` NOT IN ('admin_password')");
                $rows = $stmt->fetchAll();
                $data = [];
                foreach ($rows as $r) $data[$r['key']] = $r['value'];
                jsonResponse(['success' => true, 'data' => $data]);
            }
            elseif ($method === 'POST' || $method === 'PUT') {
                foreach ($input as $k => $v) {
                    if ($k === 'admin_password' && !empty($v)) {
                        $v = password_hash($v, PASSWORD_DEFAULT);
                    } elseif ($k === 'admin_password') {
                        continue;
                    }
                    $stmt = $pdo->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=?");
                    $stmt->execute([$k, $v, $v]);
                }
                jsonResponse(['success' => true]);
            }
            break;

        default:
            jsonResponse(['error' => 'Unknown resource'], 404);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}
