<?php
require_once 'includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student'); 

$user_id = $_SESSION['user_id'];

// ADDED: Notification Count Logic for consistent header
$notification_count = 0;
try {
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM (
            SELECT verification_status FROM items i WHERE i.reported_by_user_id = :user_id AND i.verification_status IN ('Approved', 'Rejected')
            UNION ALL
            SELECT claim_status FROM claims c WHERE c.claimed_by_user_id = :user_id AND c.claim_status IN ('Verified', 'Rejected', 'Resolved')
        ) AS notifications
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $notification_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    $notification_count = 0; 
}
// END ADDED Notification Count Logic


// --- Functions to get user-specific data ---

function get_user_posts($db, $user_id) {
    // Selects user's reported items (Lost or Found)
    $stmt = $db->prepare("
        SELECT 
            i.item_id, i.name, i.description, i.image_url, 
            DATE_FORMAT(i.date_reported, '%d-%m-%Y') AS date_reported_formatted, 
            i.last_known_location, i.item_status, i.verification_status, 
            c.name AS category
        FROM items i
        JOIN categories c ON i.category_id = c.category_id
        WHERE i.reported_by_user_id = :user_id
        ORDER BY i.date_reported DESC
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_user_claims($db, $user_id) {
    // FIX: Updated query to use JOINs for course_code.
    $stmt = $db->prepare("
        SELECT 
            c.claim_id, c.claim_status, c.claim_date,
            i.item_id, i.name AS item_name, i.item_status AS item_found_status, i.image_url, 
            i.last_known_location,
            c.proof_description, c.proof_photo_url, c.claimer_full_name,
            co.course_code AS claimer_course_section /* Get course code from joined tables */
        FROM claims c
        JOIN items i ON c.item_id = i.item_id
        JOIN users u ON c.claimed_by_user_id = u.user_id 
        LEFT JOIN courses co ON u.course_id = co.course_id 
        WHERE c.claimed_by_user_id = :user_id
        ORDER BY c.claim_date DESC
    ");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Fetch data and set tab logic ---
$user_posts = get_user_posts($db, $user_id);
$user_claims = get_user_claims($db, $user_id);

// Logic for Tab Switching
$active_tab = isset($_GET['view']) && $_GET['view'] === 'claims' ? 'claims' : 'posts';
$display_list = ($active_tab === 'posts') ? $user_posts : $user_claims;

// Function to map status to CSS class
function get_status_tag_class($status_value) {
    $status = strtolower($status_value);
    switch ($status) {
        case 'pending': return 'tag-pending';
        case 'approved':
        case 'verified':
        case 'resolved': return 'tag-approved';
        case 'under review': return 'tag-under-review';
        case 'rejected': return 'tag-lost-indicator'; // Red color for rejection
        default: return 'tag-under-review';
    }
}

// Prepare data for JavaScript
$user_posts_json = json_encode($user_posts);
$user_claims_json = json_encode($user_claims);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - My Activity</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <header class="navbar">
        <div class="logo-area">
            <img src="img/logo.png" alt="FindMe@CCIS Logo" class="logo-image">
                <div class="logo-text">
                <h1>FindMe@CCIS</h1>
                <h3>Lost and Found Management System</h3>
            </div>
        </div>
        <div class="user-area">
            <div id="notificationBellContainer" class="notification-bell-container" onclick="toggleNotifications()">
                <i class="fas fa-bell"></i>
                <div id="notificationDropdown" class="notification-dropdown">
                    <div class="notification-header">Notifications</div>
                    <div id="notification-list">
                        <div class="notification-item" style="text-align: center;">Loading...</div>
                    </div>
                </div>
            </div>
            <i class="fas fa-cog"></i>
            <i class="fas fa-user-circle"></i>
            <span><?php echo $_SESSION['user_name'] ?? 'Student'; ?></span>
        </div>
    </header>

    <div class="main-content-wrapper" style="justify-content: flex-start;">
        <div class="my-activity-container">
            
            <a href="student-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text">
                <h2>MY POSTS & CLAIMS</h2>
                <p>Track your reported items and claim requests</p>
            </div>

            <div class="tab-navigation">
                <a href="?view=posts" class="tab-button <?php echo ($active_tab === 'posts' ? 'active' : ''); ?>">Posts (<?php echo count($user_posts); ?>)</a>
                <a href="?view=claims" class="tab-button <?php echo ($active_tab === 'claims' ? 'active' : ''); ?>">Claims (<?php echo count($user_claims); ?>)</a>
            </div>

            <div class="activity-list">
                
                <?php if (empty($display_list)): ?>
                    <p style="text-align: center; margin-top: 50px;">
                        You have no <?php echo $active_tab; ?> to display yet.
                    </p>
                <?php else: ?>
                
                    <?php foreach ($display_list as $item): ?>
                    
                    <div class="activity-item-card">
                        <div class="activity-item-info">
                            <div class="activity-item-image-box">
                                <img src="<?php echo htmlspecialchars($item['image_url'] ?? 'placeholder_default.png'); ?>" alt="<?php echo htmlspecialchars($item['name'] ?? $item['item_name']); ?>">
                            </div>
                            <div class="activity-item-details">
                                <h4><?php echo htmlspecialchars($item['name'] ?? $item['item_name']); ?></h4>
                                
                                <?php if ($active_tab === 'posts'): ?>
                                    <p><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></p>
                                    <p><?php echo htmlspecialchars(substr($item['description'], 0, 30) . '...'); ?></p>
                                    <div class="activity-item-meta">
                                        <span><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($item['date_reported_formatted']); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['last_known_location']); ?></span>
                                    </div>
                                <?php else: ?>
                                    <p>Item: <?php echo htmlspecialchars($item['item_name']); ?></p>
                                    <p>Claimant Info: <?php echo htmlspecialchars($item['claimer_full_name']); ?> (<?php echo htmlspecialchars($item['claimer_course_section']); ?>)</p>
                                    <div class="activity-item-meta">
                                        <span><i class="fas fa-calendar-alt"></i> Claimed: <?php echo htmlspecialchars(date('d-m-Y', strtotime($item['claim_date']))); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="activity-actions">
                            <?php if ($active_tab === 'posts'): 
                                // POSTS ACTIONS/STATUS
                                $status = $item['verification_status'];
                                $tag_class = get_status_tag_class($status);
                            ?>
                                <span class="status-label <?php echo $tag_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                <button class="btn-view-details" onclick="showDetailsModal(<?php echo $item['item_id']; ?>, 'posts')" style="margin-top: 5px;">View Details</button>
                            
                            <?php else: 
                                // CLAIMS ACTIONS/STATUS
                                $claim_status = $item['claim_status'];
                                $item_status = $item['item_found_status'];
                                $claim_tag = get_status_tag_class($claim_status);
                                $item_tag = strtolower($item_status) == 'lost' ? 'tag-lost-indicator' : 'tag-found-indicator';
                            ?>
                                <span class="status-label <?php echo $claim_tag; ?>"><?php echo htmlspecialchars($claim_status); ?></span>
                                <span class="status-label <?php echo $item_tag; ?>" style="min-width: unset;"><?php echo htmlspecialchars($item_status); ?></span>
                                <button class="btn-view-details" onclick="showDetailsModal(<?php echo $item['claim_id']; ?>, 'claims')" style="margin-top: 5px;">View Details</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer class="footer">
        Lost and Found Management System 2025.
    </footer>

    <div id="detailsModal" class="modal-backdrop">
        <div class="modal-content modal-details" style="max-width: 500px;">
            <div class="details-header">
                <h3 id="modal-title">Post Details</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('detailsModal')"></i>
            </div>
            <div id="modal-details-body">
                <p>Loading details...</p>
            </div>
        </div>
    </div>

    <script>
        // Data passed from PHP for quick access
        const postsData = <?php echo $user_posts_json; ?>;
        const claimsData = <?php echo $user_claims_json; ?>;

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        /**
         * Finds item/claim data by ID and type.
         */
        function getDataById(id, type) {
            if (type === 'posts') {
                return postsData.find(item => String(item.item_id) === String(id));
            } else if (type === 'claims') {
                return claimsData.find(item => String(item.claim_id) === String(id));
            }
            return null;
        }

        /**
         * Populates and displays the generic details modal.
         */
        function showDetailsModal(id, type) {
            const data = getDataById(id, type);
            const body = document.getElementById('modal-details-body');
            const modalTitle = document.getElementById('modal-title');
            
            if (!data) {
                body.innerHTML = '<p>Details not found for this entry.</p>';
                document.getElementById('detailsModal').style.display = 'flex';
                return;
            }
            
            // Set Modal Title based on type
            modalTitle.textContent = type === 'posts' ? 'Item Report Details' : 'Claim Request Details';
            
            let contentHtml;

            if (type === 'posts') {
                // Formatting content for POSTS (Reported Items)
                contentHtml = `
                    <div class="details-image" style="height: auto;">
                        <img src="${data.image_url}" alt="${data.name}" style="max-height: 250px; width: auto;">
                    </div>
                    <div class="details-content">
                        <h4 style="font-size: 1.3em;">${data.name}</h4>
                        <div class="detail-row"><i class="fas fa-folder"></i><span>Category: ${data.category}</span></div>
                        <div class="detail-row"><i class="fas fa-calendar-alt"></i><span>Reported: ${data.date_reported_formatted}</span></div>
                        <div class="detail-row"><i class="fas fa-map-marker-alt"></i><span>Location: ${data.last_known_location}</span></div>
                        <div class="detail-row"><i class="fas fa-eye"></i><span>Status: <strong>${data.verification_status}</strong></span></div>
                        
                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Description:</p>
                            <span>${data.description}</span>
                        </div>
                    </div>
                `;
            } else {
                // Formatting content for CLAIMS (Claim Requests)
                contentHtml = `
                    <div class="details-image" style="height: auto;">
                        <img src="${data.image_url}" alt="${data.item_name}" style="max-height: 250px; width: auto;">
                    </div>
                    <div class="details-content">
                        <h4 style="font-size: 1.3em;">Claim for: ${data.item_name}</h4>
                        <div class="detail-row"><i class="fas fa-eye"></i><span>Claim Status: <strong>${data.claim_status}</strong></span></div>
                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Claimant Information</p>
                            <div class="detail-row">Name: <strong>${data.claimer_full_name}</strong></div>
                            <div class="detail-row">Course/Section: ${data.claimer_course_section}</div>
                        </div>

                        <div style="margin-top: 15px; border-top: 1px solid #eee; padding-top: 10px;">
                            <p style="font-weight: bold; margin-bottom: 5px;">Proof of Ownership</p>
                            <p>${data.proof_description}</p>
                            <a href="${data.proof_photo_url}" target="_blank" style="color: var(--color-blue-dark); text-decoration: underline; font-size: 0.9em; display: ${data.proof_photo_url ? 'block' : 'none'};">View Proof Photo</a>
                        </div>
                    </div>
                `;
            }

            body.innerHTML = contentHtml;
            document.getElementById('detailsModal').style.display = 'flex';
        }
        
        // --- Notification Logic (POPOVER FUNCTIONS) ---
        let notificationsLoaded = false;
        
        function renderNotifications(data) {
            const list = document.getElementById('notification-list');
            list.innerHTML = ''; 

            if (data.length === 0) {
                list.innerHTML = '<div class="notification-item" style="text-align: center;">No new notifications.</div>';
                return;
            }

            data.forEach(notif => {
                const status = notif.status.toLowerCase();
                const isRejected = status === 'rejected';
                const isApproved = status === 'approved' || status === 'verified' || status === 'resolved';

                let title = '';
                let description = '';
                let statusColorClass = ''; 
                let dateDisplay = '';

                if (notif.type === 'POST_STATUS') {
                    title = `Post ${status === 'approved' ? 'Approved' : 'Rejected'}`;
                    description = `Report for '${notif.item_name}' has been ${status}.`;
                } else {
                    title = `Claim ${status === 'resolved' ? 'Resolved' : status === 'verified' ? 'Approved' : 'Rejected'}`;
                    description = `Claim on '${notif.item_name}' has been processed as ${status}.`;
                }
                
                if (isRejected) {
                    statusColorClass = 'var(--color-red)';
                } else if (isApproved) {
                    statusColorClass = 'var(--color-green-button-dark)'; 
                } else {
                    statusColorClass = 'var(--color-text-dark)';
                }

                if (notif.date) {
                    const dateObj = new Date(notif.date.replace(' ', 'T'));
                    dateDisplay = `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')} ${String(dateObj.getHours()).padStart(2, '0')}:${String(dateObj.getMinutes()).padStart(2, '0')}:${String(dateObj.getSeconds()).padStart(2, '0')}`;
                }


                list.innerHTML += `
                    <div class="notification-item ${isRejected ? 'rejected' : ''}" onclick="window.location.href='my-posts-claims.php?view=${notif.type === 'POST_STATUS' ? 'posts' : 'claims'}';">
                        <strong style="color: ${statusColorClass};">${title}</strong>
                        <p>${description}</p>
                        <span style="font-size: 0.7em; color: #999; display: block; margin-top: 3px;">${dateDisplay}</span>
                    </div>
                `;
            });
            notificationsLoaded = true;
        }


        async function loadNotifications() {
            try {
                const response = await fetch('api/notifications.php');
                const result = await response.json();

                if (result.success) {
                    renderNotifications(result.data);
                } else {
                    document.getElementById('notification-list').innerHTML = '<div class="notification-item" style="text-align: center; color: red;">Error loading notifications.</div>';
                }
            } catch (error) {
                 document.getElementById('notification-list').innerHTML = '<div class="notification-item" style="text-align: center; color: red;">Network Error.</div>';
            }
        }


        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');

            if (dropdown.style.display === 'block') {
                dropdown.style.display = 'none';
            } else {
                dropdown.style.display = 'block';
                if (!notificationsLoaded) {
                    loadNotifications();
                }
            }
        }

        document.addEventListener('click', function(event) {
            const container = document.getElementById('notificationBellContainer');
            const dropdown = document.getElementById('notificationDropdown');
            
            if (container && dropdown && !container.contains(event.target) && dropdown.style.display === 'block') {
                dropdown.style.display = 'none';
            }
        });
        // --- END NOTIFICATION LOGIC ---
    </script>
</body>
</html>