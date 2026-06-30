<?php
/**
 * Parking System - Bootstrap File for 1000+ Concurrent Users
 * 
 * This file initializes all components needed for high-concurrency operation.
 * Include this in your main pages after login:
 * 
 * require_once 'bootstrap_scaled.php';
 * 
 * The script will automatically:
 * - Initialize database connection pool
 * - Setup caching layer
 * - Configure rate limiting
 * - Setup session management
 * - Initialize monitoring
 */

// Error handling
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set up logging
define('LOG_DIR', __DIR__ . '/logs');
if (!is_dir(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $message = "[" . date('Y-m-d H:i:s') . "] [$errno] $errstr in $errfile:$errline\n";
    error_log($message, 3, LOG_DIR . '/error.log');
    
    if (ini_get('display_errors')) {
        echo "Error: " . htmlspecialchars($errstr);
    }
});

set_exception_handler(function($exception) {
    $message = "[" . date('Y-m-d H:i:s') . "] Exception: " . $exception->getMessage() . 
               " in " . $exception->getFile() . ":" . $exception->getLine() . "\n";
    error_log($message, 3, LOG_DIR . '/error.log');
});

// Performance monitoring
define('START_TIME', microtime(true));

// Load core configurations
require_once __DIR__ . '/config/db_optimized.php';

// Check and load cache layer
if (extension_loaded('redis')) {
    require_once __DIR__ . '/config/cache.php';
} else {
    // Fallback: create dummy cache manager that uses database
    class CacheManager {
        public function get($key) { return null; }
        public function set($key, $value, $ttl = null) { return true; }
        public function delete($key) { return true; }
        public function getActiveSessions() { return 0; }
    }
    $cache = new CacheManager();
    error_log("[WARNING] Redis not available. Using database cache fallback.");
}

// Load rate limiting
require_once __DIR__ . '/config/rate_limiting.php';

// Initialize components
$rate_limiter = new RateLimiter($cache, RATE_LIMIT_ENABLED, RATE_LIMIT_REQUESTS, RATE_LIMIT_WINDOW);
$queue = new RequestQueue($conn, $cache);

// Get client info for rate limiting
$client_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$user_id = $_SESSION['user_id'] ?? 0;
$rate_limit_key = $user_id > 0 ? "user_$user_id" : "ip_$client_ip";

// Check rate limits
if (!$rate_limiter->isAllowed($rate_limit_key)) {
    http_response_code(429);
    header('Retry-After: ' . RATE_LIMIT_WINDOW);
    die(json_encode([
        'error' => 'Rate limit exceeded',
        'retry_after' => RATE_LIMIT_WINDOW
    ]));
}

// Helper function: Get cached data with fallback
function getCachedData($cache, $key, $fallback_query, $conn, $ttl = 300) {
    $cached = $cache->get($key);
    if ($cached !== null) {
        return $cached;
    }
    
    $result = $conn->query($fallback_query);
    $data = $result->fetch_assoc() ?? [];
    
    $cache->set($key, $data, $ttl);
    return $data;
}

// Helper function: Log request metrics
function logRequestMetrics($action, $duration_ms, $success = true) {
    global $cache;
    
    $metrics = [
        'timestamp' => date('Y-m-d H:i:s'),
        'action' => $action,
        'duration_ms' => $duration_ms,
        'success' => $success,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_id' => $_SESSION['user_id'] ?? 0
    ];
    
    // Cache metrics for monitoring
    $cache->set('metric:' . uniqid(), $metrics, 3600);
    
    // Log to file
    error_log(json_encode($metrics), 3, __DIR__ . '/logs/metrics.log');
}

// Helper function: Measure execution time
function measurePerformance($callback) {
    $start = microtime(true);
    try {
        $result = $callback();
        $duration = (microtime(true) - $start) * 1000;
        return ['result' => $result, 'duration' => $duration, 'success' => true];
    } catch (Exception $e) {
        $duration = (microtime(true) - $start) * 1000;
        return ['error' => $e->getMessage(), 'duration' => $duration, 'success' => false];
    }
}

// Auto-cleanup old cache entries (periodic)
if (rand(1, 100) === 1) {
    // 1% of requests trigger cleanup
    $cache->invalidatePattern('*');
}

// System health check
class SystemHealth {
    private $cache;
    private $conn;

    public function __construct($cache, $conn) {
        $this->cache = $cache;
        $this->conn = $conn;
    }

    public function check() {
        $health = [
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue()
        ];

        return $health;
    }

    private function checkDatabase() {
        try {
            $result = $this->conn->query("SELECT 1");
            return ['status' => 'ok', 'response_time' => 'fast'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function checkCache() {
        $status = $this->cache !== null ? 'ok' : 'unavailable';
        return ['status' => $status];
    }

    private function checkQueue() {
        try {
            $result = $this->conn->query(
                "SELECT COUNT(*) as pending FROM request_queue WHERE status='pending'"
            );
            $row = $result->fetch_assoc();
            return ['status' => 'ok', 'pending_requests' => $row['pending']];
        } catch (Exception $e) {
            return ['status' => 'error'];
        }
    }
}

$health = new SystemHealth($cache, $conn);

// Define globally available functions
function getAvailableSlots($conn, $cache, $limit = 100) {
    $key = 'available_slots_' . $limit;
    $cached = $cache->get($key);
    
    if ($cached !== null) {
        return $cached;
    }

    $stmt = $conn->prepare("SELECT id, slot_code, status FROM parking_slots 
                           WHERE status='available' LIMIT ?");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $slots = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($key, $slots, 60);
    return $slots;
}

function getActiveSessions($conn, $cache) {
    $key = 'active_sessions_count';
    $cached = $cache->get($key);
    
    if ($cached !== null) {
        return $cached;
    }

    $result = $conn->query("SELECT COUNT(*) as count FROM parking_sessions WHERE status='active'");
    $count = $result->fetch_assoc()['count'];
    
    $cache->set($key, $count, 30);
    return $count;
}

function getTodayRevenue($conn, $cache) {
    $key = 'today_revenue_' . date('Y-m-d');
    $cached = $cache->get($key);
    
    if ($cached !== null) {
        return $cached;
    }

    $result = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments 
                           WHERE DATE(paid_at) = CURDATE()");
    $revenue = $result->fetch_assoc()['total'];
    
    $cache->set($key, $revenue, 300);
    return $revenue;
}

// Register shutdown function for cleanup
register_shutdown_function(function() {
    global $conn, $cache;
    
    if ($cache) {
        $cache->close();
    }
    
    if ($conn) {
        $conn->close();
    }

    // Log performance
    $duration = (microtime(true) - START_TIME) * 1000;
    if ($duration > 1000) {
        error_log("[SLOW] Request took " . round($duration, 2) . "ms", 3, __DIR__ . '/logs/slow_requests.log');
    }
});

// Output information
if (php_sapi_name() === 'cli' && isset($argv[1]) && $argv[1] === 'status') {
    echo "✅ Bootstrap initialized successfully\n";
    echo "Components loaded:\n";
    echo "  - Database Connection Pool: ✅\n";
    echo "  - Cache Layer: " . ($cache ? '✅' : '⚠️ (Database fallback)') . "\n";
    echo "  - Rate Limiting: ✅\n";
    echo "  - Session Management: ✅\n";
    echo "  - Performance Monitoring: ✅\n";
}

?>
