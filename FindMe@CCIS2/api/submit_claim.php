<?php
header('Content-Type: application/json');
require_once '../includes/db_connect.php'; 

$response = ['success' => false, 'message' => 'Claim submission failed.'];

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $response['message'] = "Authentication required.";
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    
    // 1. Gather & Sanitize Input
    $item_id = $_POST['item_id'] ?? null;
    $claimer_name = trim($_POST['claim-name'] ?? '');
    $claimer_email = trim($_POST['claim-email'] ?? '');
    $claimer_course_section = trim($_POST['claim-course'] ?? ''); // Used as Course/Section in the form
    $proof_desc = trim($_POST['claim-proof-desc'] ?? '');

    // Basic Validation
    if (empty($item_id) || empty($claimer_name) || empty($claimer_email) || empty($claimer_course_section)) {
        $response['message'] = "Missing required claim information.";
        echo json_encode($response);
        exit;
    }

    $proof_photo_url = null;
    
    // 2. Handle Proof Photo Upload
    if (isset($_FILES['claimFile']) && $_FILES['claimFile']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['claimFile']['tmp_name'];
        $file_ext = strtolower(pathinfo($_FILES['claimFile']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png'];

        if (in_array($file_ext, $allowed_exts)) {
            $new_file_name = uniqid('claim_proof_', true) . '.' . $file_ext;
            $upload_path = '../uploads/' . $new_file_name; // Note the '../' to navigate up one directory

            if (move_uploaded_file($file_tmp_path, $upload_path)) {
                $proof_photo_url = 'uploads/' . $new_file_name;
            } else {
                // Warning, but don't fail submission entirely if file upload fails
                error_log("Claim Proof Upload failed for user $user_id.");
            }
        }
    }
    
    // 3. Insert Claim into Database
    try {
        // NOTE: The claims table in the schema does NOT have 'claimer_course_section'. 
        // We will store the claimer's course/section input temporarily in the description 
        // or rely on the linked user record (which has course_id).
        // Since we MUST satisfy the columns of the form, we will use the user's stored course.
        
        // Use the course code associated with the user for data consistency (though the form collected text)
        $course_info = get_user_course_code($db); 
        
        // This query inserts the claim and sets status to Pending
        $stmt = $db->prepare("
            INSERT INTO claims (
                item_id, claimed_by_user_id, claimer_full_name, claimer_email, 
                proof_description, proof_photo_url, claim_status
            ) VALUES (
                :item_id, :user_id, :name, :email, 
                :proof_desc, :proof_url, 'Pending'
            )");
        
        $stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':name', $claimer_name);
        $stmt->bindParam(':email', $claimer_email);
        $stmt->bindParam(':proof_desc', $proof_desc);
        $stmt->bindParam(':proof_url', $proof_photo_url);

        if ($stmt->execute()) {
            // Success: Redirect the user back to the search page with a success flag
            header("Location: ../search-items.php?claim_status=success");
            exit;
        } else {
            $response['message'] = "Failed to insert claim into the database.";
        }

    } catch (PDOException $e) {
        $response['message'] = "Database Error: " . $e->getMessage();
    }
}

// If JSON response is still needed (e.g., if form post fails validation before database insert)
if ($response['success'] === false) {
    echo json_encode($response);
}
?>