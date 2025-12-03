<?php
require_once 'includes/db_connect.php';
// Enforce user must be logged in as a Student
check_login('Student');

// ADDED: Notification Count Logic for consistent header
$user_id = $_SESSION['user_id'];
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


// --- 1. Get Search Parameters ---
$search_query = trim($_GET['q'] ?? '');
$filter_category = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';

// --- 2. Build Dynamic SQL Query ---
$sql = "
    SELECT 
        i.item_id, i.name, i.description, i.image_url, 
        DATE_FORMAT(i.date_reported, '%d-%m-%Y') AS date_reported_formatted, 
        i.last_known_location, i.item_status, c.name AS category 
    FROM items i
    JOIN categories c ON i.category_id = c.category_id
    WHERE i.verification_status = 'Approved'
";
$params = [];

// Apply search query filter
if (!empty($search_query)) {
    // Searches item name or description
    $sql .= " AND (i.name LIKE :search OR i.description LIKE :search)";
    $params[':search'] = '%' . $search_query . '%';
}

// Apply category filter
if (!empty($filter_category)) {
    $sql .= " AND c.name = :category";
    $params[':category'] = $filter_category;
}

// Apply status filter
if (!empty($filter_status)) {
    $sql .= " AND i.item_status = :status";
    $params[':status'] = $filter_status;
}

$sql .= " ORDER BY i.date_reported DESC";

// --- 3. Execute Query ---
try {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $items = [];
    // Database error is suppressed in the live view but logged here
}

// Get categories for filter dropdowns
function get_categories_for_dropdown($db) {
    $stmt = $db->query("SELECT name FROM categories ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
$categories = get_categories_for_dropdown($db);

// Prepare the data to be used in JavaScript (for modal population)
$items_json = json_encode($items); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FindMe@CCIS - Search Items</title>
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

    <div class="main-content-wrapper">
        <div class="list-page-container">
            
            <a href="student-dashboard.php" class="back-link" style="margin-bottom: 25px; display: inline-flex;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>

            <div class="page-header-text">
                <h2>SEARCH & ITEM LISTS</h2>
                <p>Browse and search for lost and found items.</p>
            </div>

            <form method="GET" action="search-items.php" class="filter-bar-form">
                <div class="filter-bar">
                    <div class="form-group">
                        <input type="text" name="q" placeholder="Search Items...." value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>
                    <div class="form-group">
                        <select name="category" onchange="this.form.submit()">
                            <option value="" <?php echo empty($filter_category) ? 'selected' : ''; ?>>Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($filter_category === $cat) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <select name="status" onchange="this.form.submit()">
                            <option value="" <?php echo empty($filter_status) ? 'selected' : ''; ?>>Status</option>
                            <option value="Lost" <?php echo ($filter_status === 'Lost') ? 'selected' : ''; ?>>Lost</option>
                            <option value="Found" <?php echo ($filter_status === 'Found') ? 'selected' : ''; ?>>Found</option>
                        </select>
                    </div>
                    <button type="submit" style="display: none;"></button>
                </div>
            </form>

            <div class="item-list">

                <?php if (empty($items)): ?>
                    <p style="text-align: center; margin-top: 20px; color: #666;">No items matched your criteria.</p>
                <?php else: ?>
                    <?php foreach ($items as $item): 
                        $status_tag_class = strtolower($item["item_status"]) == "lost" ? "tag-lost" : "tag-found";
                        $display_status = htmlspecialchars($item["item_status"]);
                        // Only show claim button if item is 'Found' and not already claimed (not checked here but assume needed for claims)
                        $claim_btn_display = strtolower($item["item_status"]) == "Found" ? 'block' : 'none'; 
                        $description_snippet = htmlspecialchars(substr($item["description"], 0, 30)) . (strlen($item["description"]) > 30 ? '...' : '');
                    ?>
                        <div class="item-card">
                            <div class="item-info">
                                <div class="item-image-box">
                                    <img src="<?php echo htmlspecialchars($item["image_url"]); ?>" alt="<?php echo htmlspecialchars($item["name"]); ?>">
                                </div>
                                <div class="item-details">
                                    <h4><?php echo htmlspecialchars($item["name"]); ?></h4>
                                    <p><?php echo htmlspecialchars($item["category"]); ?></p>
                                    <p><?php echo $description_snippet; ?></p>
                                    <div class="item-meta">
                                        <span><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($item["date_reported_formatted"]); ?></span>
                                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item["last_known_location"]); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="item-actions">
                                <span class="status-tag <?php echo $status_tag_class; ?>" style="width: auto;"><?php echo $display_status; ?></span>
                                
                                <button class="btn-view-details" onclick="showItemDetailsModal(<?php echo $item['item_id']; ?>, '<?php echo $display_status; ?>')">View Details</button>
                                
                                <button class="btn-claim-item" style="display: <?php echo $claim_btn_display; ?>;" 
                                    onclick="showClaimModal(<?php echo $item['item_id']; ?>, '<?php echo htmlspecialchars(addslashes($item["name"])); ?>', '<?php echo htmlspecialchars(addslashes($item["description"])); ?>')">
                                    Claim Item
                                </button>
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


    <div id="itemDetailsModal" class="modal-backdrop">
        <div class="modal-content modal-details">
            <div class="details-header">
                <h3>Item Details</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('itemDetailsModal')"></i>
            </div>
            <div id="details-body">
                <p>Loading...</p>
            </div>
            <div id="claim-button-wrapper" style="text-align: center; margin-top: 20px;">
                </div>
            </div>
    </div>

    <div id="claimModal" class="modal-backdrop modal-claim-form">
        <div class="modal-content">
            <div class="details-header">
                <h3>Claim Item</h3>
                <i class="fas fa-times" style="cursor: pointer;" onclick="closeModal('claimModal')"></i>
            </div>

            <div class="claim-item-title">
                <span id="claim-item-title"></span> <span><span id="claim-item-description"></span></span>
            </div>

            <form id="claimForm" action="api/submit_claim.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="item_id" id="claim-item-id">
                <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id'] ?? 0; ?>"> 
                
                <div class="claim-form-group">
                    <label for="claim-name">Full Name</label>
                    <input type="text" id="claim-name" name="claim-name" placeholder="Enter your Full Name" value="<?php echo $_SESSION['user_name'] ?? ''; ?>" required>
                </div>

                <div class="claim-form-group">
                    <label for="claim-email">E-mail</label>
                    <input type="email" id="claim-email" name="claim-email" placeholder="Enter your E-mail address" required>
                </div>

                <div class="claim-form-group">
                    <label for="claim-course">Course & Section</label>
                    <input type="text" id="claim-course" name="claim-course" placeholder="e.g., BSIT - 3A" required>
                </div>

                <div class="claim-form-group">
                    <label for="claim-proof-desc">Proof of Ownership (Description)</label>
                    <textarea id="claim-proof-desc" name="claim-proof-desc" placeholder="Describe how you can prove this item belongs to you..."></textarea>
                </div>

                <div class="claim-form-group">
                    <label for="claim-proof-photo">Upload Proof (Photo)</label>
                    <div class="upload-box" onclick="document.getElementById('claimFile').click();" style="border: 1px dashed #ccc; padding: 20px;">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p style="font-size: 0.9em;">Click to upload photo proof</p>
                        <input type="file" id="claimFile" name="claimFile" accept=".jpg, .jpeg, .png" style="display: none;">
                    </div>
                </div>

                <div class="form-actions" style="justify-content: center; margin-top: 25px;">
                    <button type="submit" class="btn-submit" onclick="return showConfirmation('claim')">Submit Claim</button>
                    <button type="button" class="btn-cancel" onclick="closeModal('claimModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="claimConfirmationModal" class="modal-backdrop modal-confirmation">
        <div class="modal-content">
            <i class="fas fa-times" style="position: absolute; top: 15px; right: 15px; cursor: pointer;" onclick="closeModal('claimConfirmationModal')"></i>
            <h3>Confirmation</h3>
            <p>Are you sure with all the inputted information?</p>
            <div class="modal-actions">
                <button class="btn-modal-ok" onclick="document.getElementById('claimForm').submit();">OK</button>
                <button class="btn-modal-exit" onclick="closeModal('claimConfirmationModal')">Exit</button>
            </div>
        </div>
    </div>

    <div id="claimSuccessModal" class="modal-backdrop modal-success">
        <div class="modal-content" style="border: 3px solid #6aa84f; max-width: 300px;">
            <div class="icon-circle">
                <i class="fas fa-check"></i>
            </div>
            <p>Your Claim is under Admin's verification.</p>
        </div>
    </div>


    <script>
        // Data populated by PHP to avoid excessive mock details
        const itemData = <?php echo $items_json; ?>;

        function getItemDetailsById(id) {
            // Find item in the JSON data passed by PHP
            return itemData.find(item => item.item_id === id);
        }

        function showItemDetailsModal(itemId, status) {
            const item = getItemDetailsById(itemId);
            const body = document.getElementById('details-body');
            
            if (!item) {
                body.innerHTML = '<p>Item details not found. Please refresh.</p>';
                document.getElementById('itemDetailsModal').style.display = 'flex';
                return;
            }

            // Populate the modal content
            body.innerHTML = `
                <div class="details-image">
                    <img id="details-img" src="${item.image_url}" alt="${item.name}">
                </div>
                <div class="detail-tag-wrapper" style="text-align: right; margin-bottom: 15px;">
                    <span id="details-status-tag" class="status-tag ${status.toLowerCase() === 'lost' ? 'tag-lost' : 'tag-found'}" style="width: auto;">${status}</span>
                </div>
                
                <div class="details-content">
                    <h4 id="details-title">${item.name}</h4>
                    
                    <div class="detail-row">
                        <i class="fas fa-folder"></i>
                        <span id="details-category">${item.category}</span>
                    </div>
                    <div class="detail-row">
                        <i class="fas fa-calendar-alt"></i>
                        <span id="details-date">${item.date_reported_formatted}</span>
                    </div>
                    <div class="detail-row">
                        <i class="fas fa-map-marker-alt"></i>
                        <span id="details-location">${item.last_known_location}</span>
                    </div>

                    <div class="detail-desc">
                        <p style="font-weight: bold; margin-bottom: 5px;">Description</p>
                        <span id="details-description">${item.description}</span>
                    </div>
                </div>
            `;
            
            // --- FIX: REMOVED INJECTION OF CLAIM BUTTON INTO MODAL ---
            const claimWrapper = document.getElementById('claim-button-wrapper');
            claimWrapper.innerHTML = ''; // Ensure the wrapper is empty
            // --- END FIX ---
            
            document.getElementById('itemDetailsModal').style.display = 'flex';
        }


        function showClaimModal(itemId, name, description) {
            closeModal('itemDetailsModal');
            document.getElementById('claim-item-id').value = itemId; // Set hidden ID for form submission
            document.getElementById('claim-item-title').textContent = name;
            // The Claim modal has a span for description, ensuring description is safe for injection
            const cleanDescription = description.replace(/'/g, "\\'").replace(/"/g, '\\"');
            document.getElementById('claim-item-description').textContent = cleanDescription;

            document.getElementById('claimModal').style.display = 'flex';
        }

        function showConfirmation(type) {
             if (type === 'claim') {
                if (document.getElementById('claimForm').checkValidity()) {
                    document.getElementById('claimConfirmationModal').style.display = 'flex';
                    return false; // Prevent form submit and show modal
                }
                return true; // Let browser show validation errors
             }
             return true;
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Check for success messages after submission (if using PHP redirect)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('claim_status') === 'success') {
            document.getElementById('claimSuccessModal').style.display = 'flex';
            setTimeout(() => {
                closeModal('claimSuccessModal');
            }, 3000);
        }
        
        // --- Notification Logic (POPOVER) ---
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


        // Display filename when a file is selected in the claim modal
        document.getElementById('claimFile').addEventListener('change', function(e) {
            const uploadBoxP = document.querySelector('#claimModal .upload-box p');
            if (e.target.files.length > 0) {
                uploadBoxP.textContent = 'File selected: ' + e.target.files[0].name;
            } else {
                uploadBoxP.textContent = 'Click to upload photo proof';
            }
        });
    </script>
</body>
</html>