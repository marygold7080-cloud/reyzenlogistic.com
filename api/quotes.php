<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET Endpoints
if ($method === 'GET') {
    $pdo = Database::getConnection();

    // 1. Check Agent Alerts (Newly priced quotes from Dispatcher)
    if ($action === 'check_agent_alerts') {
        if ($pdo) {
            try {
                $stmt = $pdo->query("
                    SELECT * FROM quotes 
                    WHERE is_dispatcher_priced = 1 AND agent_alert_seen = 0 
                    ORDER BY priced_at DESC
                ");
                $alerts = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $alerts]);
                exit;
            } catch (Exception $e) {}
        }

        $quotes = Database::readJson('quotes');
        $alerts = array_values(array_filter($quotes, fn($q) => !empty($q['is_dispatcher_priced']) && empty($q['agent_alert_seen'])));
        echo json_encode(['success' => true, 'data' => $alerts]);
        exit;
    }

    // 2. Pending Dispatcher Review Queue
    if ($action === 'pending_dispatcher') {
        if ($pdo) {
            try {
                $stmt = $pdo->query("
                    SELECT * FROM quotes 
                    WHERE is_dispatcher_priced = 0 
                    ORDER BY id DESC
                ");
                $pending = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $pending]);
                exit;
            } catch (Exception $e) {}
        }

        $quotes = Database::readJson('quotes');
        $pending = array_values(array_filter($quotes, fn($q) => empty($q['is_dispatcher_priced'])));
        echo json_encode(['success' => true, 'data' => $pending]);
        exit;
    }

    // 3. Single Quote Details
    if ($action === 'get_quote') {
        $id = (int)($_GET['id'] ?? 0);
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM quotes WHERE id = ?");
                $stmt->execute([$id]);
                $q = $stmt->fetch();
                if ($q) {
                    echo json_encode(['success' => true, 'data' => $q]);
                    exit;
                }
            } catch (Exception $e) {}
        }

        $quotes = Database::readJson('quotes');
        foreach ($quotes as $q) {
            if ($q['id'] == $id) {
                echo json_encode(['success' => true, 'data' => $q]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Quote not found']);
        exit;
    }

    // 4. Default: All quotes list
    if ($pdo) {
        try {
            $stmt = $pdo->query("SELECT * FROM quotes ORDER BY id DESC");
            $quotes = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $quotes]);
            exit;
        } catch (Exception $e) {}
    }

    $quotes = Database::readJson('quotes');
    echo json_encode(['success' => true, 'data' => $quotes]);
    exit;
}

// POST Endpoints
if ($method === 'POST') {
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true) ?? $_POST;
    $action = $_GET['action'] ?? ($data['action'] ?? '');

    $pdo = Database::getConnection();

    // 1. Agent Submits Second Page Form ("Get a Quote" Button)
    if ($action === 'request_quote') {
        $lead_id = !empty($data['lead_id']) ? (int)$data['lead_id'] : null;
        $quote_number = 'QTE-' . strtoupper(substr(uniqid(), -6));
        $client_name = trim($data['client_name'] ?? '');
        $client_phone = trim($data['client_phone'] ?? '');
        $dealership_name = trim($data['dealership_name'] ?? '');
        $dealership_phone = trim($data['dealership_phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $vehicle_condition = trim($data['vehicle_condition'] ?? 'Operable');
        $pickup_from_type = trim($data['pickup_from_type'] ?? 'dealer to dealer');
        $pickup_zip = trim($data['pickup_zip'] ?? '');
        $dropoff_zip = trim($data['dropoff_zip'] ?? '');
        $vehicle_ymm = trim($data['vehicle_ymm'] ?? '');
        $specific_budget = trim($data['specific_budget'] ?? '');

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO quotes (
                        lead_id, quote_number, client_name, client_phone, dealership_name, dealership_phone,
                        email, vehicle_condition, pickup_from_type, pickup_zip, dropoff_zip,
                        vehicle_ymm, specific_budget, is_dispatcher_priced, agent_alert_seen, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 'Pending Dispatcher Review')
                ");
                $stmt->execute([
                    $lead_id, $quote_number, $client_name, $client_phone, $dealership_name, $dealership_phone,
                    $email, $vehicle_condition, $pickup_from_type, $pickup_zip, $dropoff_zip,
                    $vehicle_ymm, $specific_budget
                ]);
                $newId = (int)$pdo->lastInsertId();

                echo json_encode([
                    'success' => true,
                    'message' => 'Quote request sent to Dispatcher for pricing review',
                    'quote_number' => $quote_number,
                    'quote_id' => $newId
                ]);
                exit;
            } catch (Exception $e) {}
        }

        // JSON Fallback
        $quotes = Database::readJson('quotes');
        $newId = count($quotes) > 0 ? (max(array_column($quotes, 'id')) + 1) : 1;
        $newQuote = [
            'id' => $newId,
            'lead_id' => $lead_id,
            'quote_number' => $quote_number,
            'client_name' => $client_name,
            'client_phone' => $client_phone,
            'dealership_name' => $dealership_name,
            'dealership_phone' => $dealership_phone,
            'email' => $email,
            'vehicle_condition' => $vehicle_condition,
            'pickup_from_type' => $pickup_from_type,
            'pickup_zip' => $pickup_zip,
            'dropoff_zip' => $dropoff_zip,
            'vehicle_ymm' => $vehicle_ymm,
            'specific_budget' => $specific_budget,
            'is_dispatcher_priced' => 0,
            'agent_alert_seen' => 0,
            'status' => 'Pending Dispatcher Review',
            'created_at' => date('Y-m-d H:i:s')
        ];
        $quotes[] = $newQuote;
        Database::writeJson('quotes', $quotes);

        echo json_encode([
            'success' => true,
            'message' => 'Quote request sent to Dispatcher for pricing review (JSON)',
            'quote_number' => $quote_number,
            'quote_id' => $newId
        ]);
        exit;
    }

    // 2. Dispatcher / Project Manager Gives the Quote
    if ($action === 'dispatcher_price') {
        $id = (int)($data['id'] ?? 0);
        $estimated_miles = (int)($data['estimated_miles'] ?? 450);
        $rate_per_mile = (float)($data['rate_per_mile'] ?? 2.50);
        $dispatcher_quote_amount = (float)($data['dispatcher_quote_amount'] ?? ($estimated_miles * $rate_per_mile));
        $dispatcher_carrier_pay = (float)($data['dispatcher_carrier_pay'] ?? ($dispatcher_quote_amount * 0.80));
        $dispatcher_profit_margin = $dispatcher_quote_amount - $dispatcher_carrier_pay;
        $dispatcher_notes = trim($data['dispatcher_notes'] ?? '');
        $trailer_type = trim($data['trailer_type'] ?? 'Open Carrier');

        if ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE quotes SET
                        estimated_miles = ?,
                        rate_per_mile = ?,
                        dispatcher_quote_amount = ?,
                        dispatcher_carrier_pay = ?,
                        dispatcher_profit_margin = ?,
                        dispatcher_notes = ?,
                        trailer_type = ?,
                        is_dispatcher_priced = 1,
                        agent_alert_seen = 0,
                        status = 'Priced by Dispatcher',
                        priced_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([
                    $estimated_miles,
                    $rate_per_mile,
                    $dispatcher_quote_amount,
                    $dispatcher_carrier_pay,
                    $dispatcher_profit_margin,
                    $dispatcher_notes,
                    $trailer_type,
                    $id
                ]);

                // Retrieve quote info
                $qStmt = $pdo->prepare("SELECT * FROM quotes WHERE id = ?");
                $qStmt->execute([$id]);
                $quote = $qStmt->fetch();

                echo json_encode([
                    'success' => true,
                    'message' => 'Quote calculated and instant alert sent to Agent!',
                    'quote' => $quote
                ]);
                exit;
            } catch (Exception $e) {}
        }

        $quotes = Database::readJson('quotes');
        $updatedQuote = null;
        foreach ($quotes as &$q) {
            if ($q['id'] == $id) {
                $q['estimated_miles'] = $estimated_miles;
                $q['rate_per_mile'] = $rate_per_mile;
                $q['dispatcher_quote_amount'] = $dispatcher_quote_amount;
                $q['dispatcher_carrier_pay'] = $dispatcher_carrier_pay;
                $q['dispatcher_profit_margin'] = $dispatcher_profit_margin;
                $q['dispatcher_notes'] = $dispatcher_notes;
                $q['trailer_type'] = $trailer_type;
                $q['is_dispatcher_priced'] = 1;
                $q['agent_alert_seen'] = 0;
                $q['status'] = 'Priced by Dispatcher';
                $q['priced_at'] = date('Y-m-d H:i:s');
                $updatedQuote = $q;
                break;
            }
        }
        Database::writeJson('quotes', $quotes);

        echo json_encode([
            'success' => true,
            'message' => 'Quote calculated and instant alert sent to Agent! (JSON)',
            'quote' => $updatedQuote
        ]);
        exit;
    }

    // 3. Agent Acknowledges Alert
    if ($action === 'mark_alert_read') {
        $id = (int)($data['id'] ?? 0);
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("UPDATE quotes SET agent_alert_seen = 1 WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true]);
                exit;
            } catch (Exception $e) {}
        }

        $quotes = Database::readJson('quotes');
        foreach ($quotes as &$q) {
            if ($q['id'] == $id) {
                $q['agent_alert_seen'] = 1;
                break;
            }
        }
        Database::writeJson('quotes', $quotes);
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
