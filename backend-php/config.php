<?php
// Database configuration
$DB_HOST = 'localhost';
$DB_USER = 'nsb-exam-portal';
$DB_PASSWORD = 'Nsb@20252026';
$DB_NAME = 'exam_portal';

// Other configuration
$JWT_SECRET = 'Nsb@2025';
$API_KEY = 'Nsb@2025';
$FRONTEND_URL = 'https://nsb.edu.in/nsbexams';
$CRM_WEBHOOK_URL = 'https://api-in21.leadsquared.com/v2//LeadManagement.svc/Lead.Update?accessKey=u$rbc9197201d36207ad2c3a7816bfd7d7b&secretKey=ce1f9b0f32e8b47eca0e793bab6571f7c35cdf53&leadId=';

// CORS Headers
function setCorsHeaders() {
    global $FRONTEND_URL;
    
    // Get the origin header
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    // List of allowed origins
    $allowedOrigins = [
        'https://nsb.edu.in',
        'https://www.nsb.edu.in',
        'https://nsb.edu.in/nsbexams',
        'https://www.nsb.edu.in/nsbexams'
    ];
    
    // Check if the origin is allowed
    if (in_array($origin, $allowedOrigins)) {
        header("Access-Control-Allow-Origin: $origin");
    } else {
        // Fallback to the main frontend URL
        header("Access-Control-Allow-Origin: https://nsb.edu.in");
    }
    
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Content-Type: application/json");
    
    // Handle preflight OPTIONS request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// Database connection
function getDBConnection() {
    global $DB_HOST, $DB_USER, $DB_PASSWORD, $DB_NAME;
    
    try {
        $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8", $DB_USER, $DB_PASSWORD);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed']);
        exit();
    }
}

// Hash token function (equivalent to Node.js crypto)
function hashToken($token) {
    return hash('sha256', $token);
}

// JWT-like token verification (simplified)
function verifyToken($token) {
    global $JWT_SECRET;
    
    // Split the JWT token
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return false;
    }
    
    // Decode payload (simplified - in production use a proper JWT library)
    $payload = json_decode(base64_decode($parts[1]), true);
    
    // Check if token is expired
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return false;
    }
    
    return $payload;
}

// Send response
function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit();
}

// Send error response
function sendError($message, $status = 400) {
    sendResponse(['error' => $message], $status);
}

// Alternative name for database connection (for compatibility)
function getPDOConnection() {
    return getDBConnection();
}

// Generate unique ID
function generateUniqueId() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}
?>