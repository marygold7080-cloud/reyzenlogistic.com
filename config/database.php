<?php
/**
 * Ryzen Loadboard - Database Configuration & Resilience Layer
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'ryzen_loadboard';

class Database {
    private static ?PDO $pdo = null;
    private static bool $useFallback = false;
    private static string $dataDir = __DIR__ . '/../data';

    public static function getConnection(): ?PDO {
        global $db_host, $db_user, $db_pass, $db_name;
        
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        try {
            // First connect without db name to ensure database exists
            $initPdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 3
            ]);
            $initPdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            // Connect to specific database
            self::$pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 3
            ]);

            self::ensureTables();
            return self::$pdo;
        } catch (Exception $e) {
            // Fallback to JSON-based persistence
            self::$useFallback = true;
            self::initJsonStore();
            return null;
        }
    }

    public static function isFallback(): bool {
        if (self::$pdo === null) {
            self::getConnection();
        }
        return self::$useFallback;
    }

    private static function ensureTables(): void {
        if (!self::$pdo) return;

        // Check if table exists
        $stmt = self::$pdo->query("SHOW TABLES LIKE 'dealership_leads'");
        if ($stmt->rowCount() === 0) {
            $sqlFile = __DIR__ . '/../sql/schema.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                self::$pdo->exec($sql);
            }
        } else {
            // Ensure new columns in quotes and call_logs table exist
            try {
                $cols = self::$pdo->query("SHOW COLUMNS FROM quotes LIKE 'pickup_from_type'")->fetchAll();
                if (count($cols) === 0) {
                    self::$pdo->exec("DROP TABLE IF EXISTS loads; DROP TABLE IF EXISTS quotes;");
                    $sqlFile = __DIR__ . '/../sql/schema.sql';
                    if (file_exists($sqlFile)) {
                        $sql = file_get_contents($sqlFile);
                        self::$pdo->exec($sql);
                    }
                }

                $callCols = self::$pdo->query("SHOW COLUMNS FROM call_logs LIKE 'recording_url'")->fetchAll();
                if (count($callCols) === 0) {
                    self::$pdo->exec("ALTER TABLE call_logs ADD COLUMN duration_seconds INT DEFAULT 0, ADD COLUMN recording_url VARCHAR(255) NULL, ADD COLUMN recording_file_size INT DEFAULT 0, ADD COLUMN call_type VARCHAR(50) DEFAULT 'Outbound Call'");
                }
            } catch (Exception $e) {}
        }

        // Ensure recordings folder exists
        $recDir = __DIR__ . '/../recordings';
        if (!is_dir($recDir)) {
            @mkdir($recDir, 0777, true);
        }
    }

    public static function initJsonStore(): void {
        if (!is_dir(self::$dataDir)) {
            mkdir(self::$dataDir, 0777, true);
        }

        $leadsFile = self::$dataDir . '/leads.json';
        if (!file_exists($leadsFile)) {
            $seedLeads = [
                [
                    'id' => 1,
                    'dealership_name' => 'Lone Star Auto Mall',
                    'contact_number' => '(512) 555-0143',
                    'person_name' => 'David Miller',
                    'dealership_address' => '4800 S Congress Ave',
                    'city' => 'Austin',
                    'state' => 'TX',
                    'zip_code' => '78745',
                    'email' => 'dmiller@lonestarauto.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-20',
                    'status' => 'Interested',
                    'remarks' => 'Needs 3 SUVs moved from Dallas auction by Friday. Asked for transport pricing.',
                    'call_count' => 2,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 2,
                    'dealership_name' => 'Apex Motors & Luxury Imports',
                    'contact_number' => '(305) 555-0891',
                    'person_name' => 'Sarah Jenkins',
                    'dealership_address' => '1420 Biscayne Blvd',
                    'city' => 'Miami',
                    'state' => 'FL',
                    'zip_code' => '33132',
                    'email' => 'sjenkins@apexmotorsfl.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-22',
                    'status' => 'Need a Quote',
                    'remarks' => 'Looking to ship 5 Corvette C8s enclosed from Bowling Green KY.',
                    'call_count' => 3,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 3,
                    'dealership_name' => 'Pacific Coast Chevrolet',
                    'contact_number' => '(619) 555-3321',
                    'person_name' => 'Robert Chang',
                    'dealership_address' => '8850 Miracle Mile Way',
                    'city' => 'San Diego',
                    'state' => 'CA',
                    'zip_code' => '92111',
                    'email' => 'rchang@pacificcoastchevy.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-24',
                    'status' => 'Follow Up Next Week',
                    'remarks' => 'Spoke to assistant, GM is out on floor. Re-dial next Tuesday morning.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 4,
                    'dealership_name' => 'Buckeye Ford Commercial Fleet',
                    'contact_number' => '(614) 555-7782',
                    'person_name' => '',
                    'dealership_address' => '3200 West Broad St',
                    'city' => 'Columbus',
                    'state' => 'OH',
                    'zip_code' => '43204',
                    'email' => '',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => null,
                    'status' => 'Voicemail-Message Dropped',
                    'remarks' => 'Left detailed voicemail regarding multi-car haul discounts.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 5,
                    'dealership_name' => 'Peachtree Toyota Dealership',
                    'contact_number' => '(404) 555-9214',
                    'person_name' => 'Marcus Thorne',
                    'dealership_address' => '2450 Piedmont Rd NE',
                    'city' => 'Atlanta',
                    'state' => 'GA',
                    'zip_code' => '30324',
                    'email' => 'mthorne@peachtreetoyota.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-18',
                    'status' => 'Busy',
                    'remarks' => 'In the middle of monthly sales meeting. Call back after 4 PM.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 6,
                    'dealership_name' => 'Mile High Auto Gallery',
                    'contact_number' => '(303) 555-4490',
                    'person_name' => 'Elena Rostova',
                    'dealership_address' => '10900 E Colfax Ave',
                    'city' => 'Denver',
                    'state' => 'CO',
                    'zip_code' => '80010',
                    'email' => 'elena@milehighautogallery.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-25',
                    'status' => 'Need a Quote',
                    'remarks' => 'Has 2 Ford F-150s ready in Salt Lake City UT to Denver.',
                    'call_count' => 2,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 7,
                    'dealership_name' => 'Great Lakes Chrysler Dodge',
                    'contact_number' => '(312) 555-6677',
                    'person_name' => '',
                    'dealership_address' => '6300 S Cicero Ave',
                    'city' => 'Chicago',
                    'state' => 'IL',
                    'zip_code' => '60638',
                    'email' => '',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => null,
                    'status' => 'Failed to Connect',
                    'remarks' => 'Line was ringing busy, tried twice.',
                    'call_count' => 2,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 8,
                    'dealership_name' => 'Sunshine State Nissan',
                    'contact_number' => '(407) 555-8833',
                    'person_name' => 'Anthony Vance',
                    'dealership_address' => '5200 S Orange Blossom Trl',
                    'city' => 'Orlando',
                    'state' => 'FL',
                    'zip_code' => '32839',
                    'email' => 'avance@sunshinenissan.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-21',
                    'status' => 'Voicemail-Box Full',
                    'remarks' => 'Voicemail box is currently full, will retry later.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 9,
                    'dealership_name' => 'Keystone Auto Exchange',
                    'contact_number' => '(215) 555-1288',
                    'person_name' => 'Linda Kowalski',
                    'dealership_address' => '7400 Roosevelt Blvd',
                    'city' => 'Philadelphia',
                    'state' => 'PA',
                    'zip_code' => '19152',
                    'email' => 'linda@keystoneautoex.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-15',
                    'status' => 'Not Interested',
                    'remarks' => 'Currently using in-house 2-car hauler, check in next quarter.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ],
                [
                    'id' => 10,
                    'dealership_name' => 'Valley View Honda',
                    'contact_number' => '(602) 555-9922',
                    'person_name' => 'Greg Thompson',
                    'dealership_address' => '1350 E Camelback Rd',
                    'city' => 'Phoenix',
                    'state' => 'AZ',
                    'zip_code' => '85014',
                    'email' => 'gthompson@valleyviewhonda.com',
                    'dialing_date' => date('Y-m-d H:i:s'),
                    'last_follow_up_date' => '2026-08-23',
                    'status' => 'Interested',
                    'remarks' => 'Regular auction buyer from Manheim Riverside. Wants rate sheet.',
                    'call_count' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]
            ];
            file_put_contents($leadsFile, json_encode($seedLeads, JSON_PRETTY_PRINT));
        }

        $loadsFile = self::$dataDir . '/loads.json';
        if (!file_exists($loadsFile)) {
            $seedLoads = [
                [
                    'id' => 1,
                    'load_number' => 'LD-9021',
                    'shipper_name' => 'Apex Motors & Luxury Imports',
                    'origin_city' => 'Bowling Green',
                    'origin_state' => 'KY',
                    'origin_zip' => '42101',
                    'dest_city' => 'Miami',
                    'dest_state' => 'FL',
                    'dest_zip' => '33132',
                    'equipment_type' => 'Enclosed Trailer',
                    'cargo_details' => '2x 2024 Corvette Z06 (Operable)',
                    'weight_lbs' => 7200,
                    'distance_miles' => 940,
                    'rate_to_carrier' => 2450.00,
                    'pickup_date' => '2026-08-29',
                    'delivery_date' => '2026-08-31',
                    'assigned_carrier' => null,
                    'status' => 'Available',
                    'remarks' => 'High value vehicles. Liftgate / soft ties required.'
                ],
                [
                    'id' => 2,
                    'load_number' => 'LD-9022',
                    'shipper_name' => 'Lone Star Auto Mall',
                    'origin_city' => 'Dallas',
                    'origin_state' => 'TX',
                    'origin_zip' => '75201',
                    'dest_city' => 'Austin',
                    'dest_state' => 'TX',
                    'dest_zip' => '78745',
                    'equipment_type' => 'Open Carrier',
                    'cargo_details' => '3x 2023 Ford Explorer SUVs',
                    'weight_lbs' => 13500,
                    'distance_miles' => 195,
                    'rate_to_carrier' => 850.00,
                    'pickup_date' => '2026-08-28',
                    'delivery_date' => '2026-08-29',
                    'assigned_carrier' => 'LoneStar Haulers LLC',
                    'status' => 'Booked',
                    'remarks' => 'Dealer trades. Direct drop at service bay.'
                ],
                [
                    'id' => 3,
                    'load_number' => 'LD-9023',
                    'shipper_name' => 'Mile High Auto Gallery',
                    'origin_city' => 'Salt Lake City',
                    'origin_state' => 'UT',
                    'origin_zip' => '84101',
                    'dest_city' => 'Denver',
                    'dest_state' => 'CO',
                    'dest_zip' => '80202',
                    'equipment_type' => 'Open Carrier',
                    'cargo_details' => '2x 2024 Ford F-150 SuperCrew',
                    'weight_lbs' => 9600,
                    'distance_miles' => 520,
                    'rate_to_carrier' => 1350.00,
                    'pickup_date' => '2026-08-30',
                    'delivery_date' => '2026-09-01',
                    'assigned_carrier' => null,
                    'status' => 'Available',
                    'remarks' => 'Manheim auction pickup. Gate pass provided.'
                ],
                [
                    'id' => 4,
                    'load_number' => 'LD-9024',
                    'shipper_name' => 'Valley View Honda',
                    'origin_city' => 'Riverside',
                    'origin_state' => 'CA',
                    'origin_zip' => '92501',
                    'dest_city' => 'Phoenix',
                    'dest_state' => 'AZ',
                    'dest_zip' => '85014',
                    'equipment_type' => 'Open Carrier',
                    'cargo_details' => '4x 2023 Honda Civic Sedans',
                    'weight_lbs' => 11200,
                    'distance_miles' => 325,
                    'rate_to_carrier' => 1100.00,
                    'pickup_date' => '2026-08-29',
                    'delivery_date' => '2026-08-30',
                    'assigned_carrier' => 'TransWest Express',
                    'status' => 'In Transit',
                    'remarks' => 'Carrier: TransWest Express (MC# 884122). On schedule.'
                ]
            ];
            file_put_contents($loadsFile, json_encode($seedLoads, JSON_PRETTY_PRINT));
        }

        $quotesFile = self::$dataDir . '/quotes.json';
        if (!file_exists($quotesFile)) {
            file_put_contents($quotesFile, json_encode([], JSON_PRETTY_PRINT));
        }
    }

    public static function readJson(string $fileName): array {
        self::initJsonStore();
        $file = self::$dataDir . '/' . $fileName . '.json';
        if (!file_exists($file)) return [];
        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    public static function writeJson(string $fileName, array $data): bool {
        self::initJsonStore();
        $file = self::$dataDir . '/' . $fileName . '.json';
        return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT)) !== false;
    }
}
