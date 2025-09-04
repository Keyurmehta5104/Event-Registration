<?php
session_start();
include('db/db_connect.php');

// Restrict access to admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");  
    exit();
}

// Check database connection
if (!$connection) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Initialize variables
$event_name = $event_description = $event_date = $event_location = $event_image = $guest_count = $event_type = $venue_id = "";
$errors = [];

// Venue data (from database)
$venues = [
    1 => ['name' => 'Small Garden', 'capacity' => 100],
    2 => ['name' => 'Medium Hall', 'capacity' => 200],
    3 => ['name' => 'Grand Ballroom', 'capacity' => 500],
    4 => ['name' => 'Outdoor Pavilion', 'capacity' => 1000]
];

// Additional services
$services = [
    'catering' => ['name' => 'Catering'],
    'photography' => ['name' => 'Photography'],
    'decoration' => ['name' => 'Decoration'],
    'music' => ['name' => 'Music/DJ']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and assign form data
    $event_name = mysqli_real_escape_string($connection, $_POST['event_name']);
    $event_description = mysqli_real_escape_string($connection, $_POST['event_description']);
    $event_date = mysqli_real_escape_string($connection, $_POST['event_date']);
    $event_location = mysqli_real_escape_string($connection, $_POST['event_location']);
    $guest_count = intval($_POST['guest_count']);
    $event_type = mysqli_real_escape_string($connection, $_POST['event_type']);
    $venue_id = intval($_POST['venue']);
    $selected_services = isset($_POST['services']) ? $_POST['services'] : [];
    $book_status = 'Available'; // Default status
    $user_id = $_SESSION['user_id'];

    // Validate inputs
    if (empty($event_name)) $errors[] = "Event name is required.";
    if (empty($event_description)) $errors[] = "Event description is required.";
    if (empty($event_date)) $errors[] = "Event date is required.";
    if (empty($event_location)) $errors[] = "Event location is required.";
    if ($guest_count < 10) $errors[] = "Minimum 10 guests required.";

    // Note: Venue capacity check removed for now

    // Handle image upload
    $uploadOk = true;
    if (isset($_FILES['event_image']) && $_FILES['event_image']['name']) {
        $target_dir = "uploads/";  
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0777, true)) {
                $errors[] = "Failed to create upload directory.";
                $uploadOk = false;
            }
        } elseif (!is_writable($target_dir)) {
            $errors[] = "Upload directory is not writable.";
            $uploadOk = false;
        }
        
        if ($uploadOk) {
            $file_name = uniqid() . '_' . basename($_FILES['event_image']['name']);
            $target_file = $target_dir . $file_name;
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            // Check if image file is a actual image
            $check = getimagesize($_FILES['event_image']['tmp_name']);
            if (!$check) {
                $errors[] = "File is not an image.";
                $uploadOk = false;
            }

            // Allow certain file formats
            if (!in_array($imageFileType, ['jpg', 'png', 'jpeg', 'gif'])) {
                $errors[] = "Only JPG, JPEG, PNG & GIF files are allowed.";
                $uploadOk = false;
            }

            // Check file size (5MB max)
            if ($_FILES['event_image']['size'] > 5000000) {
                $errors[] = "Image file is too large (max 5MB).";
                $uploadOk = false;
            }

            // Upload image if no errors
            if ($uploadOk) {
                if (!move_uploaded_file($_FILES['event_image']['tmp_name'], $target_file)) {
                    $errors[] = "Failed to upload image.";
                    $uploadOk = false;
                } else {
                    $event_image = $target_file;
                }
            }
        }
    }

    // Insert event into the database if no errors
    if (empty($errors)) {
        // Set default price based on guest count
        $event_price = $guest_count * 100; // ₹100 per guest
        
        $query = "INSERT INTO events 
                 (event_name, event_description, event_date, event_location, 
                  event_price, event_image, book_status) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($connection, $query);
        if (!$stmt) {
            $errors[] = "Database error: " . mysqli_error($connection);
        } else {
            mysqli_stmt_bind_param($stmt, "ssssdss", 
                $event_name, $event_description, $event_date, $event_location,
                $event_price, $event_image, $book_status);
            
            if (mysqli_stmt_execute($stmt)) {
                $event_id = mysqli_insert_id($connection);
                
                // Generate invitation card
                $invitation_content = generateInvitationCard($event_name, $event_date, $event_location, $event_type, $guest_count);
                $invitation_dir = "invitations/";
                
                if (!is_dir($invitation_dir)) {
                    if (!mkdir($invitation_dir, 0777, true)) {
                        $errors[] = "Failed to create invitations directory.";
                    }
                }
                
                if (is_dir($invitation_dir) && is_writable($invitation_dir)) {
                    $invitation_file = $invitation_dir . "invitation_$event_id.html";
                    file_put_contents($invitation_file, $invitation_content);
                }
                
                // Redirect to manage events with success message
                header("Location: manage_events.php?success=Event created successfully!");
                exit();
            } else {
                $errors[] = "Error adding event: " . mysqli_error($connection);
            }
        }
    }
}

// Function to generate invitation card HTML
function generateInvitationCard($name, $date, $location, $type, $guests) {
    $formatted_date = date('F j, Y', strtotime($date));
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <title>Event Invitation: $name</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background-color: #f9f3e9; }
        .invitation { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); text-align: center; }
        h1 { color: #d4a76a; font-size: 28px; margin-bottom: 10px; }
        .details { margin: 20px 0; text-align: left; border-top: 1px solid #eee; padding-top: 20px; }
        .detail-item { margin-bottom: 10px; }
        .label { font-weight: bold; color: #555; }
        .footer { margin-top: 30px; font-style: italic; color: #888; }
    </style>
</head>
<body>
    <div class="invitation">
        <h1>You're Invited!</h1>
        <h2>$name</h2>
        
        <div class="details">
            <div class="detail-item"><span class="label">Event Type:</span> $type</div>
            <div class="detail-item"><span class="label">Date:</span> $formatted_date</div>
            <div class="detail-item"><span class="label">Location:</span> $location</div>
            <div class="detail-item"><span class="label">Guests:</span> $guests</div>
        </div>
        
        <div class="footer">
            <p>We look forward to celebrating with you!</p>
        </div>
    </div>
</body>
</html>
HTML;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Event - Admin Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
      :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --sidebar-width: 250px;
            --header-height: 70px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        
        /* Sidebar styles */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background-color: #2a3042;
            color: white;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid var(--primary-color);
        }
        
        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        /* Main content area */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
            min-height: 100vh;
        }
        
        /* Header */
        .header {
            height: var(--header-height);
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            z-index: 999;
            display: flex;
            align-items: center;
            padding: 0 20px;
            transition: all 0.3s;
        }
        
        .header-right {
            margin-left: auto;
            display: flex;
            align-items: center;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-weight: bold;
        }
        
        /* Content container */
        .content-container {
            margin-top: calc(var(--header-height) + 20px);
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        
        /* Page title */
        .page-title {
            color: #2c3e50;
            margin-bottom: 25px;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }
        
        .page-title:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background-color: var(--primary-color);
        }
        
        /* Form styling */
        .form-label {
            font-weight: 600;
            color: #495057;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ced4da;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        /* Buttons */
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
        }
        
        /* Image preview */
        .image-preview {
            width: 200px;
            height: 150px;
            border: 1px dashed #ccc;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 15px;
            background-color: #f8f9fa;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        /* Service options */
        .service-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        
        .service-checkbox {
            margin-right: 10px;
        }
        
        /* Venue options */
        .venue-option {
            padding: 15px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .venue-option:hover {
            border-color: var(--primary-color);
            background-color: #f0f5ff;
        }
        
        .venue-option.selected {
            border-color: var(--primary-color);
            background-color: #e0ebff;
        }
        
        .venue-details {
            margin-left: 25px;
        }
        
        .venue-capacity {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content, .header {
                margin-left: 0;
                left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
        }
        
        /* Menu toggle */
        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
            display: none;
            margin-right: 15px;
        }
        
        /* Error alert */
        .alert-error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
            border-radius: 8px;
        }
        /* Additional error styling */
        .error-message {
            color: #dc3545;
            font-size: 0.875em;
            margin-top: 0.25rem;
        }
        .is-invalid {
            border-color: #dc3545;
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>Admin Panel</h4>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="manage_events.php"><i class="fas fa-calendar"></i> Manage Events</a>
            <a href="addevent_admin.php" class="active"><i class="fas fa-plus-circle"></i> Create Event</a>
            <a href="view_events.php"><i class="fas fa-list"></i> View Events</a>
            <a href="all_ticket_report.php"><i class="fas fa-ticket-alt"></i> Ticket Reports</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="header">
        <button class="menu-toggle d-lg-none">
            <i class="fas fa-bars"></i>
        </button>
        <div class="header-right">
            <div class="user-profile">
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                <div>
                    <div class="fw-bold"><?php echo $_SESSION['username']; ?></div>
                    <small class="text-muted">Admin</small>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="content-container">
            <h1 class="page-title">Create New Event</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <h5>Please fix the following errors:</h5>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="addevent_admin.php" method="POST" enctype="multipart/form-data" id="eventForm" novalidate>
                <div class="row">
                    <!-- Basic Event Information -->
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Event Details</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="event_name" class="form-label">Event Name</label>
                                    <input type="text" name="event_name" id="event_name" class="form-control <?php echo (isset($errors) && in_array("Event name is required.", $errors)) ? 'is-invalid' : ''; ?>" 
                                           value="<?php echo htmlspecialchars($event_name); ?>" required>
                                    <div class="invalid-feedback">Please provide an event name.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="event_description" class="form-label">Event Description</label>
                                    <textarea name="event_description" id="event_description" class="form-control <?php echo (isset($errors) && in_array("Event description is required.", $errors)) ? 'is-invalid' : ''; ?>" 
                                              rows="4" required><?php echo htmlspecialchars($event_description); ?></textarea>
                                    <div class="invalid-feedback">Please provide an event description.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="event_type" class="form-label">Event Type</label>
                                    <select name="event_type" id="event_type" class="form-select">
                                        <option value="">Select Event Type</option>
                                        <option value="Birthday" <?php echo ($event_type === 'Birthday') ? 'selected' : ''; ?>>Birthday Party</option>
                                        <option value="Wedding" <?php echo ($event_type === 'Wedding') ? 'selected' : ''; ?>>Wedding</option>
                                        <option value="Corporate" <?php echo ($event_type === 'Corporate') ? 'selected' : ''; ?>>Corporate Event</option>
                                        <option value="Anniversary" <?php echo ($event_type === 'Anniversary') ? 'selected' : ''; ?>>Anniversary</option>
                                        <option value="Graduation" <?php echo ($event_type === 'Graduation') ? 'selected' : ''; ?>>Graduation</option>
                                        <option value="Conference" <?php echo ($event_type === 'Conference') ? 'selected' : ''; ?>>Conference</option>
                                        <option value="Other" <?php echo ($event_type === 'Other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                    <div class="form-text text-muted mt-1" id="eventTypeTips"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="event_date" class="form-label">Event Date</label>
                                        <input type="date" name="event_date" id="event_date" class="form-control <?php echo (isset($errors) && in_array("Event date is required.", $errors)) ? 'is-invalid' : ''; ?>" 
                                               value="<?php echo htmlspecialchars($event_date); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                                        <div class="invalid-feedback">Please select a valid date.</div>
                                        <div class="form-text" id="dateAvailability"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="event_time" class="form-label">Event Time</label>
                                        <input type="time" name="event_time" id="event_time" class="form-control" value="18:00">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="guest_count" class="form-label">Number of Guests</label>
                                    <input type="range" name="guest_count" id="guest_count" 
                                           class="form-range" value="<?php echo $guest_count ?: 50; ?>" min="10" max="500" step="5">
                                    <div class="d-flex justify-content-between small">
                                        <span>10</span>
                                        <span>250</span>
                                        <span>500+</span>
                                    </div>
                                    <div class="input-group mt-2">
                                        <span class="input-group-text">Guests</span>
                                        <input type="number" class="form-control" id="guest_count_display" value="<?php echo $guest_count ?: 50; ?>" min="10" max="500">
                                    </div>
                                    <div class="form-text mt-1" id="guestCountFeedback">Price will be calculated as ₹100 per guest</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue Selection -->
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Venue Selection</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="event_location" class="form-label">Event Location</label>
                                    <input type="text" name="event_location" id="event_location" class="form-control <?php echo (isset($errors) && in_array("Event location is required.", $errors)) ? 'is-invalid' : ''; ?>" 
                                           value="<?php echo htmlspecialchars($event_location); ?>" required>
                                    <div class="invalid-feedback">Please provide an event location.</div>
                                </div>

                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Venue selection will be added in future updates. For now, please specify the location above.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Services -->
                <div class="row">
                    <div class="col-12">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Additional Services</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info mb-3">
                                    <i class="fas fa-lightbulb"></i> Select services to include with your event
                                </div>

                                <div class="row">
                                    <?php foreach ($services as $key => $service): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="service-item">
                                                <div class="form-check">
                                                    <input class="form-check-input service-checkbox" type="checkbox" 
                                                           name="services[]" id="service_<?php echo $key; ?>" 
                                                           value="<?php echo $key; ?>"
                                                           <?php echo (isset($selected_services) && in_array($key, $selected_services)) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="service_<?php echo $key; ?>">
                                                        <?php echo $service['name']; ?>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Image Upload -->
                <div class="row">
                    <div class="col-12">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Event Image</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label for="event_image" class="form-label">Upload Event Image</label>
                                    <input type="file" name="event_image" id="event_image" class="form-control">
                                    <div class="form-text">Recommended size: 1200x800 pixels (max 5MB)</div>
                                </div>
                                <div class="image-preview">
                                    <div id="imagePreviewText">No image selected</div>
                                    <img id="imagePreview" src="#" alt="Preview" style="display: none;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submission -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-calendar-plus"></i> Create Event
                                </button>
                                <a href="manage_events.php" class="btn btn-outline-secondary btn-lg ms-2">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize Bootstrap tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();

            // Venue selection styling
            $('.venue-option').click(function() {
                $('.venue-option').removeClass('selected');
                $(this).addClass('selected');
                $(this).find('input').prop('checked', true);
            });

            // Guest Count Sync
            const guestCountSlider = $('#guest_count');
            const guestCountDisplay = $('#guest_count_display');
            
            function updateGuestCount() {
                guestCountDisplay.val(guestCountSlider.val());
            }
            
            function updateGuestSlider() {
                const value = Math.min(Math.max(guestCountDisplay.val(), 10), 500);
                guestCountSlider.val(value);
                guestCountDisplay.val(value);
            }
            
            guestCountSlider.on('input', updateGuestCount);
            guestCountDisplay.on('change', updateGuestSlider);

            // Event Type Recommendations
            const eventTypeSelect = $('#event_type');
            const eventTypeTips = $('#eventTypeTips');
            
            eventTypeSelect.on('change', function() {
                const recommendations = {
                    'Birthday': 'Consider adding entertainment and decoration services for birthdays.',
                    'Wedding': 'Wedding packages typically include catering, decoration, and photography.',
                    'Corporate': 'Corporate events often require AV equipment and professional setups.',
                    'Anniversary': 'Romantic decor packages available for anniversary celebrations.',
                    'Graduation': 'Celebration packages with photo backdrops and custom decorations.',
                    'Conference': 'Professional setups with AV equipment and breakout rooms.',
                    'Other': 'Our event specialists can help customize any type of event.'
                };
                
                eventTypeTips.text(recommendations[this.value] || '');
            });

            // Date Availability Check
            const eventDateInput = $('#event_date');
            const dateAvailability = $('#dateAvailability');
            
            eventDateInput.on('change', function() {
                if (!this.value) {
                    dateAvailability.text('');
                    return;
                }
                
                const date = new Date(this.value);
                const day = date.getDay(); // 0 = Sunday, 6 = Saturday
                
                if (day === 0 || day === 6) {
                    dateAvailability.html('<span class="text-warning">Weekend dates book fast! Limited availability.</span>');
                } else {
                    dateAvailability.html('<span class="text-success">Good availability for weekday events.</span>');
                }
            });

            // Image preview
            $('#event_image').change(function() {
                const preview = $('#imagePreview');
                const previewText = $('#imagePreviewText');
                
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    
                    reader.onload = function(e) {
                        preview.attr('src', e.target.result).show();
                        previewText.hide();
                    }
                    
                    reader.readAsDataURL(this.files[0]);
                } else {
                    preview.hide();
                    previewText.show();
                }
            });

            // Form validation
            $('#eventForm').on('submit', function(e) {
                let isValid = true;
                
                // Check required fields
                $(this).find('[required]').each(function() {
                    if (!$(this).val()) {
                        $(this).addClass('is-invalid');
                        isValid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });
                
                // Check guest count
                const guestCount = parseInt($('#guest_count').val());
                if (guestCount < 10) {
                    $('#guest_count').addClass('is-invalid');
                    isValid = false;
                }
                
                // Venue validation removed for now
                
                if (!isValid) {
                    e.preventDefault();
                    $('html, body').animate({
                        scrollTop: $('.is-invalid').first().offset().top - 100
                    }, 500);
                }
            });

            // Menu toggle for mobile
            $('.menu-toggle').click(function() {
                $('.sidebar').toggleClass('active');
            });
        });
    </script>
</body>
</html>

<?php 
// Close database connection
if (isset($connection)) {
    mysqli_close($connection);
}
?>