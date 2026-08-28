<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Ensure recordings folder exists
$recordingsDir = __DIR__ . '/../recordings';
if (!is_dir($recordingsDir)) {
    @mkdir($recordingsDir, 0777, true);
}

// GET: Fetch call history and recordings
if ($method === 'GET') {
    $lead_id = isset($_GET['lead_id']) ? (int)$_GET['lead_id'] : 0;
    $pdo = Database::getConnection();

    // 1. Get history for single lead
    if ($action === 'get_history' || $lead_id > 0) {
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("
                    SELECT cl.*, dl.dealership_name, dl.contact_number
                    FROM call_logs cl
                    LEFT JOIN dealership_leads dl ON cl.lead_id = dl.id
                    WHERE cl.lead_id = ?
                    ORDER BY cl.id DESC
                ");
                $stmt->execute([$lead_id]);
                $history = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $history]);
                exit;
            } catch (Exception $e) {}
        }

        $logs = Database::readJson('call_logs');
        $filtered = array_values(array_filter($logs, fn($l) => ($l['lead_id'] ?? 0) == $lead_id));
        echo json_encode(['success' => true, 'data' => $filtered]);
        exit;
    }

    // 2. Get all recordings across all dealerships
    if ($pdo) {
        try {
            $stmt = $pdo->query("
                SELECT cl.*, dl.dealership_name, dl.contact_number, dl.city, dl.state
                FROM call_logs cl
                LEFT JOIN dealership_leads dl ON cl.lead_id = dl.id
                ORDER BY cl.id DESC
            ");
            $allCalls = $stmt->fetchAll();
            echo json_encode(['success' => true, 'data' => $allCalls]);
            exit;
        } catch (Exception $e) {}
    }

    $logs = Database::readJson('call_logs');
    echo json_encode(['success' => true, 'data' => $logs]);
    exit;
}

// DELETE or POST ?action=delete_recording or clear_all_recordings
if ($action === 'delete_recording' || $action === 'clear_all' || $action === 'clear_all_recordings') {
    $pdo = Database::getConnection();
    $id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));

    if ($action === 'clear_all' || $action === 'clear_all_recordings') {
        // Delete all physical audio files in recordings/
        $files = glob($recordingsDir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) @unlink($file);
        }

        if ($pdo) {
            try {
                $pdo->exec("DELETE FROM call_logs");
            } catch (Exception $e) {}
        }
        Database::writeJson('call_logs', []);
        echo json_encode(['success' => true, 'message' => 'All call voice recordings deleted successfully']);
        exit;
    }

    if ($id > 0) {
        // Delete single recording
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT recording_url FROM call_logs WHERE id = ?");
                $stmt->execute([$id]);
                $log = $stmt->fetch();
                if ($log && !empty($log['recording_url'])) {
                    $filePath = __DIR__ . '/../' . $log['recording_url'];
                    if (file_exists($filePath)) @unlink($filePath);
                }
                $del = $pdo->prepare("DELETE FROM call_logs WHERE id = ?");
                $del->execute([$id]);
            } catch (Exception $e) {}
        }

        $logs = Database::readJson('call_logs');
        $filtered = [];
        foreach ($logs as $l) {
            if (($l['id'] ?? 0) == $id) {
                if (!empty($l['recording_url'])) {
                    $filePath = __DIR__ . '/../' . $l['recording_url'];
                    if (file_exists($filePath)) @unlink($filePath);
                }
            } else {
                $filtered[] = $l;
            }
        }
        Database::writeJson('call_logs', $filtered);

        echo json_encode(['success' => true, 'message' => 'Voice recording deleted successfully']);
        exit;
    }
}

// POST: Upload call recording & log call
if ($method === 'POST') {
    $lead_id = (int)($_POST['lead_id'] ?? ($_GET['lead_id'] ?? 1));
    $status = trim($_POST['status'] ?? 'Interested');
    $person_name = trim($_POST['person_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    $follow_up_date = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
    $duration_seconds = (int)($_POST['duration_seconds'] ?? 0);
    $call_type = trim($_POST['call_type'] ?? 'Outbound Call');

    $recording_url = null;
    $file_size = 0;

    // Handle Uploaded Audio File (Multipart Form-Data)
    if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['audio_file']['tmp_name'];
        $originalName = $_FILES['audio_file']['name'];
        $extension = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'webm';
        $fileName = 'call_lead_' . $lead_id . '_' . time() . '_' . rand(100, 999) . '.' . $extension;
        $targetPath = $recordingsDir . '/' . $fileName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            $recording_url = 'recordings/' . $fileName;
            $file_size = filesize($targetPath);
        }
    } 
    // Handle Raw Binary or Base64 Input
    else {
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput) && strlen($rawInput) > 100) {
            $jsonData = json_decode($rawInput, true);
            if ($jsonData && !empty($jsonData['audio_base64'])) {
                $lead_id = (int)($jsonData['lead_id'] ?? $lead_id);
                $status = trim($jsonData['status'] ?? $status);
                $person_name = trim($jsonData['person_name'] ?? $person_name);
                $email = trim($jsonData['email'] ?? $email);
                $remarks = trim($jsonData['remarks'] ?? $remarks);
                $duration_seconds = (int)($jsonData['duration_seconds'] ?? $duration_seconds);
                $follow_up_date = !empty($jsonData['follow_up_date']) ? $jsonData['follow_up_date'] : $follow_up_date;

                $audioData = base64_decode(preg_replace('#^data:audio/\w+;base64,#i', '', $jsonData['audio_base64']));
                $fileName = 'call_lead_' . $lead_id . '_' . time() . '_' . rand(100, 999) . '.webm';
                $targetPath = $recordingsDir . '/' . $fileName;
                if (file_put_contents($targetPath, $audioData)) {
                    $recording_url = 'recordings/' . $fileName;
                    $file_size = filesize($targetPath);
                }
            }
        }
    }

    $pdo = Database::getConnection();

    if ($pdo) {
        try {
            // 1. Insert into call_logs
            $stmt = $pdo->prepare("
                INSERT INTO call_logs (
                    lead_id, status, person_name, email, remarks, follow_up_date,
                    duration_seconds, recording_url, recording_file_size, call_type, called_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $lead_id, $status, $person_name, $email, $remarks, $follow_up_date,
                $duration_seconds, $recording_url, $file_size, $call_type
            ]);
            $callLogId = (int)$pdo->lastInsertId();

            // 2. Update Dealership lead record
            $upd = $pdo->prepare("
                UPDATE dealership_leads SET
                    status = ?,
                    person_name = COALESCE(NULLIF(?, ''), person_name),
                    email = COALESCE(NULLIF(?, ''), email),
                    remarks = COALESCE(NULLIF(?, ''), remarks),
                    last_follow_up_date = COALESCE(?, last_follow_up_date),
                    dialing_date = NOW(),
                    call_count = call_count + 1,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([$status, $person_name, $email, $remarks, $follow_up_date, $lead_id]);

            echo json_encode([
                'success' => true,
                'message' => 'Call logged and recording saved successfully',
                'call_log_id' => $callLogId,
                'recording_url' => $recording_url,
                'duration_seconds' => $duration_seconds
            ]);
            exit;
        } catch (Exception $e) {}
    }

    // JSON persistence fallback
    $callLogs = Database::readJson('call_logs');
    $newId = count($callLogs) > 0 ? (max(array_column($callLogs, 'id')) + 1) : 1;
    $newLog = [
        'id' => $newId,
        'lead_id' => $lead_id,
        'status' => $status,
        'person_name' => $person_name,
        'email' => $email,
        'remarks' => $remarks,
        'follow_up_date' => $follow_up_date,
        'duration_seconds' => $duration_seconds,
        'recording_url' => $recording_url,
        'recording_file_size' => $file_size,
        'call_type' => $call_type,
        'called_at' => date('Y-m-d H:i:s')
    ];
    $callLogs[] = $newLog;
    Database::writeJson('call_logs', $callLogs);

    echo json_encode([
        'success' => true,
        'message' => 'Call logged and recording saved successfully (JSON)',
        'call_log_id' => $newId,
        'recording_url' => $recording_url,
        'duration_seconds' => $duration_seconds
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
