<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET: Fetch leads or single lead
if ($method === 'GET') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $state = $_GET['state'] ?? '';

    $pdo = Database::getConnection();

    if ($pdo) {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM dealership_leads WHERE id = ?");
                $stmt->execute([$id]);
                $lead = $stmt->fetch();
                if ($lead) {
                    echo json_encode(['success' => true, 'data' => $lead]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Lead not found']);
                }
                exit;
            }

            $sql = "SELECT * FROM dealership_leads WHERE 1=1";
            $params = [];

            if (!empty($search)) {
                $sql .= " AND (dealership_name LIKE ? OR contact_number LIKE ? OR person_name LIKE ? OR city LIKE ?)";
                $searchWild = "%$search%";
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
            }

            if (!empty($status)) {
                $sql .= " AND status = ?";
                $params[] = $status;
            }

            if (!empty($state)) {
                $sql .= " AND state = ?";
                $params[] = $state;
            }

            $sql .= " ORDER BY id ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $leads = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $leads, 'source' => 'mysql']);
            exit;
        } catch (Exception $e) {
            // fallback handled below
        }
    }

    // Fallback JSON handling
    $leads = Database::readJson('leads');
    if ($id > 0) {
        foreach ($leads as $l) {
            if ($l['id'] == $id) {
                echo json_encode(['success' => true, 'data' => $l]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Lead not found']);
        exit;
    }

    if (!empty($search)) {
        $searchLower = strtolower($search);
        $leads = array_values(array_filter($leads, function($l) use ($searchLower) {
            return str_contains(strtolower($l['dealership_name'] ?? ''), $searchLower)
                || str_contains(strtolower($l['person_name'] ?? ''), $searchLower)
                || str_contains(strtolower($l['contact_number'] ?? ''), $searchLower)
                || str_contains(strtolower($l['city'] ?? ''), $searchLower);
        }));
    }

    if (!empty($status)) {
        $leads = array_values(array_filter($leads, fn($l) => ($l['status'] ?? '') === $status));
    }

    if (!empty($state)) {
        $leads = array_values(array_filter($leads, fn($l) => ($l['state'] ?? '') === $state));
    }

    echo json_encode(['success' => true, 'data' => $leads, 'source' => 'json']);
    exit;
}

// POST: Update lead / Save call disposition / Add lead
if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?? $_POST;

    $id = isset($data['id']) ? (int)$data['id'] : 0;
    $dealership_name = trim($data['dealership_name'] ?? '');
    $contact_number = trim($data['contact_number'] ?? '');
    $person_name = trim($data['person_name'] ?? '');
    $dealership_address = trim($data['dealership_address'] ?? '');
    $state = trim($data['state'] ?? '');
    $city = trim($data['city'] ?? '');
    $zip_code = trim($data['zip_code'] ?? '');
    $email = trim($data['email'] ?? '');
    $dialing_date = !empty($data['dialing_date']) ? $data['dialing_date'] : date('Y-m-d H:i:s');
    $last_follow_up_date = !empty($data['last_follow_up_date']) ? $data['last_follow_up_date'] : null;
    $status = trim($data['status'] ?? 'Interested');
    $remarks = trim($data['remarks'] ?? '');

    $pdo = Database::getConnection();

    if ($pdo) {
        try {
            if ($id > 0) {
                // Update existing lead
                $stmt = $pdo->prepare("
                    UPDATE dealership_leads SET
                        dealership_name = ?,
                        contact_number = ?,
                        person_name = ?,
                        dealership_address = ?,
                        state = ?,
                        city = ?,
                        zip_code = ?,
                        email = ?,
                        dialing_date = ?,
                        last_follow_up_date = ?,
                        status = ?,
                        remarks = ?,
                        call_count = call_count + 1,
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $dealership_name,
                    $contact_number,
                    $person_name,
                    $dealership_address,
                    $state,
                    $city,
                    $zip_code,
                    $email,
                    $dialing_date,
                    $last_follow_up_date,
                    $status,
                    $remarks,
                    $id
                ]);

                // Insert into call logs
                $logStmt = $pdo->prepare("
                    INSERT INTO call_logs (lead_id, status, person_name, email, remarks, follow_up_date, called_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                $logStmt->execute([$id, $status, $person_name, $email, $remarks, $last_follow_up_date]);

                echo json_encode(['success' => true, 'message' => 'Dealership record updated successfully', 'lead_id' => $id]);
                exit;
            } else {
                // Create new dealership lead
                $stmt = $pdo->prepare("
                    INSERT INTO dealership_leads 
                    (dealership_name, contact_number, person_name, dealership_address, state, city, zip_code, email, dialing_date, last_follow_up_date, status, remarks, call_count)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $dealership_name,
                    $contact_number,
                    $person_name,
                    $dealership_address,
                    $state,
                    $city,
                    $zip_code,
                    $email,
                    $dialing_date,
                    $last_follow_up_date,
                    $status,
                    $remarks
                ]);
                $newId = (int)$pdo->lastInsertId();

                echo json_encode(['success' => true, 'message' => 'New dealership lead created', 'lead_id' => $newId]);
                exit;
            }
        } catch (Exception $e) {
            // fallback below
        }
    }

    // JSON persistence fallback
    $leads = Database::readJson('leads');
    if ($id > 0) {
        $updated = false;
        foreach ($leads as &$l) {
            if ($l['id'] == $id) {
                $l['dealership_name'] = $dealership_name ?: $l['dealership_name'];
                $l['contact_number'] = $contact_number ?: $l['contact_number'];
                $l['person_name'] = $person_name;
                $l['dealership_address'] = $dealership_address ?: $l['dealership_address'];
                $l['state'] = $state ?: $l['state'];
                $l['city'] = $city ?: $l['city'];
                $l['zip_code'] = $zip_code ?: $l['zip_code'];
                $l['email'] = $email;
                $l['dialing_date'] = $dialing_date;
                $l['last_follow_up_date'] = $last_follow_up_date;
                $l['status'] = $status;
                $l['remarks'] = $remarks;
                $l['call_count'] = ($l['call_count'] ?? 0) + 1;
                $l['updated_at'] = date('Y-m-d H:i:s');
                $updated = true;
                break;
            }
        }
        if ($updated) {
            Database::writeJson('leads', $leads);
            echo json_encode(['success' => true, 'message' => 'Dealership record updated successfully (JSON)', 'lead_id' => $id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lead not found']);
        }
        exit;
    } else {
        $newId = count($leads) > 0 ? (max(array_column($leads, 'id')) + 1) : 1;
        $newLead = [
            'id' => $newId,
            'dealership_name' => $dealership_name,
            'contact_number' => $contact_number,
            'person_name' => $person_name,
            'dealership_address' => $dealership_address,
            'state' => $state,
            'city' => $city,
            'zip_code' => $zip_code,
            'email' => $email,
            'dialing_date' => $dialing_date,
            'last_follow_up_date' => $last_follow_up_date,
            'status' => $status,
            'remarks' => $remarks,
            'call_count' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $leads[] = $newLead;
        Database::writeJson('leads', $leads);
        echo json_encode(['success' => true, 'message' => 'New dealership lead created (JSON)', 'lead_id' => $newId]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request method']);
