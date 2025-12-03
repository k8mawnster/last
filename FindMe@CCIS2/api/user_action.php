<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php';

$response = ['success' => false, 'message' => 'Invalid request method.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $userId = $data['id'] ?? null;
    $actionType = $data['action'] ?? null; // 'delete'

    if (!$userId || $actionType !== 'delete') {
        $response['message'] = 'Missing or invalid user ID or action type.';
    } else {
        try {
            // IMPORTANT: In a real system, you must prevent deletion of a user
            // if they still have open posts or claims (due to foreign keys).
            // This simple query deletes the user regardless.
            
            $stmt = $db->prepare("DELETE FROM users WHERE user_id = :id AND user_role = 'Student'");
            $stmt->bindParam(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = "User ID {$userId} successfully deleted.";
            } else {
                $response['message'] = "User ID {$userId} not found or is an Admin (cannot delete).";
            }

        } catch (PDOException $e) {
            $response['message'] = "Database error (Check for foreign key constraints if deletion fails): " . $e->getMessage();
        }
    }
}

echo json_encode($response);
?>