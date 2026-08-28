<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $status = $_GET['status'] ?? '';
    $equipment = $_GET['equipment'] ?? '';
    $search = $_GET['search'] ?? '';

    $pdo = Database::getConnection();
    if ($pdo) {
        try {
            $sql = "SELECT * FROM loads WHERE 1=1";
            $params = [];

            if (!empty($status)) {
                $sql .= " AND status = ?";
                $params[] = $status;
            }
            if (!empty($equipment)) {
                $sql .= " AND equipment_type LIKE ?";
                $params[] = "%$equipment%";
            }
            if (!empty($search)) {
                $sql .= " AND (shipper_name LIKE ? OR origin_city LIKE ? OR dest_city LIKE ? OR load_number LIKE ?)";
                $sw = "%$search%";
                $params[] = $sw;
                $params[] = $sw;
                $params[] = $sw;
                $params[] = $sw;
            }

            $sql .= " ORDER BY id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $loads = $stmt->fetchAll();

            echo json_encode(['success' => true, 'data' => $loads]);
            exit;
        } catch (Exception $e) {}
    }

    $loads = Database::readJson('loads');
    if (!empty($status)) {
        $loads = array_values(array_filter($loads, fn($l) => ($l['status'] ?? '') === $status));
    }
    if (!empty($equipment)) {
        $loads = array_values(array_filter($loads, fn($l) => str_contains($l['equipment_type'] ?? '', $equipment)));
    }
    if (!empty($search)) {
        $sw = strtolower($search);
        $loads = array_values(array_filter($loads, function($l) use ($sw) {
            return str_contains(strtolower($l['shipper_name'] ?? ''), $sw)
                || str_contains(strtolower($l['origin_city'] ?? ''), $sw)
                || str_contains(strtolower($l['dest_city'] ?? ''), $sw)
                || str_contains(strtolower($l['load_number'] ?? ''), $sw);
        }));
    }

    echo json_encode(['success' => true, 'data' => $loads]);
    exit;
}

if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?? $_POST;

    $action = $_GET['action'] ?? ($data['action'] ?? 'create');

    // Update status / carrier booking action
    if ($action === 'update_status') {
        $load_id = (int)($data['id'] ?? 0);
        $status = trim($data['status'] ?? 'Booked');
        $carrier = trim($data['assigned_carrier'] ?? '');
        $carrier_phone = trim($data['carrier_phone'] ?? '');
        $carrier_mc_dot = trim($data['carrier_mc_dot'] ?? '');

        $pdo = Database::getConnection();
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE loads SET 
                        status = ?, 
                        assigned_carrier = COALESCE(NULLIF(?, ''), assigned_carrier),
                        carrier_phone = COALESCE(NULLIF(?, ''), carrier_phone),
                        carrier_mc_dot = COALESCE(NULLIF(?, ''), carrier_mc_dot)
                    WHERE id = ?
                ");
                $stmt->execute([$status, $carrier, $carrier_phone, $carrier_mc_dot, $load_id]);
                echo json_encode(['success' => true, 'message' => 'Load status updated']);
                exit;
            } catch (Exception $e) {}
        }

        $loads = Database::readJson('loads');
        foreach ($loads as &$l) {
            if ($l['id'] == $load_id) {
                $l['status'] = $status;
                if ($carrier) $l['assigned_carrier'] = $carrier;
                if ($carrier_phone) $l['carrier_phone'] = $carrier_phone;
                if ($carrier_mc_dot) $l['carrier_mc_dot'] = $carrier_mc_dot;
                break;
            }
        }
        Database::writeJson('loads', $loads);
        echo json_encode(['success' => true, 'message' => 'Load updated (JSON)']);
        exit;
    }

    // Create / Post new load
    $load_number = 'LD-' . rand(9030, 9999);
    $quote_id = !empty($data['quote_id']) ? (int)$data['quote_id'] : null;
    $shipper_name = trim($data['shipper_name'] ?? 'Shipper Dealership');
    $origin_city = trim($data['origin_city'] ?? '');
    $origin_state = trim($data['origin_state'] ?? '');
    $origin_zip = trim($data['origin_zip'] ?? '');
    $dest_city = trim($data['dest_city'] ?? '');
    $dest_state = trim($data['dest_state'] ?? '');
    $dest_zip = trim($data['dest_zip'] ?? '');
    $equipment_type = trim($data['equipment_type'] ?? 'Open Carrier');
    $cargo_details = trim($data['cargo_details'] ?? 'Automotive Freight');
    $weight_lbs = (int)($data['weight_lbs'] ?? 5000);
    $distance_miles = (int)($data['distance_miles'] ?? 400);
    $rate_to_carrier = (float)($data['rate_to_carrier'] ?? 1000.00);
    $pickup_date = !empty($data['pickup_date']) ? $data['pickup_date'] : date('Y-m-d', strtotime('+1 day'));
    $delivery_date = !empty($data['delivery_date']) ? $data['delivery_date'] : date('Y-m-d', strtotime('+3 days'));
    $remarks = trim($data['remarks'] ?? '');

    $pdo = Database::getConnection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO loads (
                    load_number, quote_id, shipper_name, origin_city, origin_state, origin_zip,
                    dest_city, dest_state, dest_zip, equipment_type, cargo_details, weight_lbs,
                    distance_miles, rate_to_carrier, pickup_date, delivery_date, status, remarks
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available', ?)
            ");
            $stmt->execute([
                $load_number, $quote_id, $shipper_name, $origin_city, $origin_state, $origin_zip,
                $dest_city, $dest_state, $dest_zip, $equipment_type, $cargo_details, $weight_lbs,
                $distance_miles, $rate_to_carrier, $pickup_date, $delivery_date, $remarks
            ]);
            $newId = (int)$pdo->lastInsertId();
            echo json_encode(['success' => true, 'message' => 'Load posted to board', 'load_number' => $load_number, 'id' => $newId]);
            exit;
        } catch (Exception $e) {}
    }

    $loads = Database::readJson('loads');
    $newId = count($loads) > 0 ? (max(array_column($loads, 'id')) + 1) : 1;
    $newLoad = [
        'id' => $newId,
        'load_number' => $load_number,
        'quote_id' => $quote_id,
        'shipper_name' => $shipper_name,
        'origin_city' => $origin_city,
        'origin_state' => $origin_state,
        'origin_zip' => $origin_zip,
        'dest_city' => $dest_city,
        'dest_state' => $dest_state,
        'dest_zip' => $dest_zip,
        'equipment_type' => $equipment_type,
        'cargo_details' => $cargo_details,
        'weight_lbs' => $weight_lbs,
        'distance_miles' => $distance_miles,
        'rate_to_carrier' => $rate_to_carrier,
        'pickup_date' => $pickup_date,
        'delivery_date' => $delivery_date,
        'assigned_carrier' => null,
        'status' => 'Available',
        'remarks' => $remarks
    ];
    $loads[] = $newLoad;
    Database::writeJson('loads', $loads);

    echo json_encode(['success' => true, 'message' => 'Load posted to board (JSON)', 'load_number' => $load_number, 'id' => $newId]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
