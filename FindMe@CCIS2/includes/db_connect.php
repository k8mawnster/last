<?php
// Database connection parameters for the NEW database
$host = 'localhost';
$dbname = 'findme_ccis_new'; // <--- UPDATED DATABASE NAME
$user = 'root';
$pass = '';

try {
    // Establish PDO connection
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Start session management
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
} catch (PDOException $e) {
    // In case of connection failure
    die("Database Connection Error: Could not connect to {$dbname}. Please ensure MySQL is running and database exists. Error: " . $e->getMessage());
}

/**
 * Ensures the user is logged in and has the required role to access the page.
 * @param string $required_role 'Student' or 'Admin'
 */
function check_login($required_role = 'Student') {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        // Redirect to index (login) if not logged in
        header("Location: index.php");
        exit();
    }

    // Check if user has the required role
    if ($_SESSION['user_role'] !== $required_role) {
        // Redirect to their own dashboard if they are logged in but on the wrong page
        header("Location: " . strtolower($_SESSION['user_role']) . "-dashboard.php");
        exit();
    }
}

/**
 * Fetches the course code (e.g., BSIT) for a logged-in user.
 */
function get_user_course_code($db) {
    if (!isset($_SESSION['user_id'])) return 'N/A';
    
    try {
        $stmt = $db->prepare("SELECT co.course_code FROM users u JOIN courses co ON u.course_id = co.course_id WHERE u.user_id = :id");
        $stmt->bindParam(':id', $_SESSION['user_id']);
        $stmt->execute();
        return $stmt->fetchColumn() ?: 'N/A';
    } catch (PDOException $e) {
        return 'DB Error';
    }
}
?>