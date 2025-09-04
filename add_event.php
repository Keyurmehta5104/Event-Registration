<?php
session_start();
include('db/db_connect.php');


// Restrict access to users only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    header("Location: login.html");  
    exit();
}

// Check database connection
if (!$connection) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Initialize variables
$event_name = $event_description = $event_date = $event_location = $event_price = $book_status = $event_image = $guest_count = $event_type = $venue_id = "";
$errors = [];
$payment_status = 'Pending'; // Default payment status


// Venue data (would normally come from database)
$venues = [
    1 => ['name' => 'Grand Ballroom',      'capacity' => 500,  'base_price' => 50000],
    2 => ['name' => 'Garden Pavilion',     'capacity' => 2000, 'base_price' => 25000],
    3 => ['name' => 'Banquet Hall',        'capacity' => 180,  'base_price' => 28000],
    4 => ['name' => 'Rooftop Lounge',      'capacity' => 150,  'base_price' => 30000],
    5 => ['name' => 'Executive Boardroom', 'capacity' => 50,   'base_price' => 8000],
    6 => ['name' => 'Conference Hall',     'capacity' => 120,  'base_price' => 12000],
    7 => ['name' => 'Beachfront Villa',    'capacity' => 250,  'base_price' => 65000],
    8 => ['name' => 'Crystal Ballroom',    'capacity' => 220,  'base_price' => 32000],
    9 => ['name' => 'Poolside Garden',     'capacity' => 180,  'base_price' => 20000],
    10=> ['name' => 'Royal Suite',         'capacity' => 100,  'base_price' => 45000],
    11=> ['name' => 'Sunset Terrace',      'capacity' => 150,  'base_price' => 28000],
    12=> ['name' => 'Executive Meeting Room','capacity'=> 30,  'base_price' => 6500]
];


// Additional services with prices
$services = [
    'catering' => ['name' => 'Catering', 'price_per_guest' => 500],
    'photography' => ['name' => 'Photography', 'fixed_price' => 10000],
    'decoration' => ['name' => 'Decoration', 'fixed_price' => 15000],
    'music' => ['name' => 'Music/DJ', 'fixed_price' => 8000]
];


// Payment methods
$payment_methods = [
    'card' => 'Credit/Debit Card',
    'upi' => 'UPI Payment',
    'netbanking' => 'Net Banking'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle form submission
     if (isset($_POST['submit_event'])) {
        $show_payment_section = true;
        $event_id = mysqli_insert_id($connection);
        
    } elseif (isset($_POST['process_payment'])) {
        // Handle payment processing
        $event_id = intval($_POST['event_id']);
        $payment_method = mysqli_real_escape_string($connection, $_POST['payment_method']);
        $payment_amount = floatval($_POST['payment_amount']);
        
        // Validate payment
        if (empty($payment_method)) {
            $errors[] = "Please select a payment method.";
        }
        
        // Simulate payment processing (in a real app, you'd integrate with a payment gateway)
        if (empty($errors)) {
            $payment_status = 'Completed';
            $transaction_id = 'TXN' . uniqid();
            $payment_date = date('Y-m-d H:i:s');
            
            // Update event with payment info
            $update_query = "UPDATE events SET 
                            payment_status = ?,
                            payment_method = ?,
                            payment_amount = ?,
                            transaction_id = ?,
                            payment_date = ?,
                            book_status = 'Booked'
                            WHERE id = ? AND user_id = ?";
            
            $stmt = mysqli_prepare($connection, $update_query);
            mysqli_stmt_bind_param($stmt, "ssdssii", 
                $payment_status, $payment_method, $payment_amount, 
                $transaction_id, $payment_date, $event_id, $_SESSION['user_id']);
            
            if (mysqli_stmt_execute($stmt)) {
                // Payment successful - redirect to confirmation
                header("Location: payment_confirmation.php?id=$event_id");
                exit();
            } else {
                $errors[] = "Payment processing failed: " . mysqli_error($connection);
            }
        }
    }
}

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
    if (empty($event_type)) $errors[] = "Event type is required.";
    if ($venue_id == 0) $errors[] = "Please select a venue.";

    // Check if venue can accommodate guest count
    if ($venue_id > 0 && $guest_count > $venues[$venue_id]['capacity']) {
        $errors[] = "Selected venue cannot accommodate $guest_count guests. Maximum capacity is {$venues[$venue_id]['capacity']}.";
    }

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

    // Calculate price
   // Initialize venue price
$venue_price = 0;

// Check if the selected venue exists and has a base price
if (isset($venues[$venue_id]) && isset($venues[$venue_id]['base_price'])) {
    $venue_price = $venues[$venue_id]['base_price'];
} else {
    // Handle missing venue error (optional)
    $errors[] = "Selected venue is invalid or not found.";
}

// Initialize total service cost
$service_total = 0;

// Make sure selected_services is an array and not empty
if (!empty($selected_services) && is_array($selected_services)) {
    foreach ($selected_services as $service) {
        if (isset($services[$service]['price_per_guest'])) {
            $service_total += $services[$service]['price_per_guest'] * $guest_count;
        } elseif (isset($services[$service]['fixed_price'])) {
            $service_total += $services[$service]['fixed_price'];
        }
    }
}

// Calculate total event price
$event_price = $venue_price + $service_total;

    // Insert event into the database if no errors
    if (empty($errors)) {
        $query = "INSERT INTO events 
                 (event_name, event_description, event_date, event_location, event_price, 
                  book_status, event_image, guest_count, event_type, venue_id, user_id) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($connection, $query);
        if (!$stmt) {
            $errors[] = "Database error: " . mysqli_error($connection);
        } else {
            mysqli_stmt_bind_param($stmt, "ssssdssisii", 
                $event_name, $event_description, $event_date, $event_location, $event_price,
                $book_status, $event_image, $guest_count, $event_type, $venue_id, $user_id);
            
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
                
                // Redirect to event details with success message
                header("Location:userevent_details.php?id=$event_id&success=Event created successfully!");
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

<script>
document.addEventListener("DOMContentLoaded", function () {
  const priceInput = document.querySelector("input[name='event_price']");
  const paymentSection = document.getElementById("payment_section");
  const amountDisplay = document.getElementById("amount_display");
  const payNowBtn = document.getElementById("payNowBtn");
  const paymentMethod = document.getElementById("payment_method");

  if (!priceInput || !paymentSection || !amountDisplay || !payNowBtn || !paymentMethod) {
    console.error("Missing one or more payment elements.");
    return;
  }

  priceInput.addEventListener("input", function () {
    const price = parseFloat(priceInput.value);
    if (!isNaN(price) && price > 0) {
      amountDisplay.textContent = price.toFixed(2);
      paymentSection.style.display = "block";
    } else {
      paymentSection.style.display = "none";
    }
  });

  payNowBtn.addEventListener("click", function () {
    const method = paymentMethod.value;
    const amount = amountDisplay.textContent;

    if (!method) {
      alert("Please select a payment method.");
      return;
    }

    const receipt =
      "====== Payment Receipt ======\n" +
      "Amount: ₹" + amount + "\n" +
      "Method: " + method.toUpperCase() + "\n" +
      "Thank you for your payment!";

    alert(receipt);
    window.print();
  });
});
</script>

</body>
</html>
HTML;
}

// Fetch existing events for the current user
$user_id = $_SESSION['user_id'];
$events_query = "SELECT * FROM events WHERE user_id = $user_id ORDER BY event_date DESC";
$events_result = mysqli_query($connection, $events_query);

if (!$events_result) {
    die("Error fetching events: " . mysqli_error($connection));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Event - User Panel</title>
    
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
        
        /* Price breakdown */
        .price-breakdown {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .price-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .price-total {
            font-weight: bold;
            font-size: 1.2rem;
            color: var(--primary-color);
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
        
        .venue-price {
            font-weight: bold;
            color: var(--primary-color);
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

         /* Payment method styles */
        .payment-method {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: #4361ee;
            background-color: #f8f9fa;
        }
        
        .payment-method.selected {
            border-color: #4361ee;
            background-color: #e8f0fe;
        }
        
        .payment-method i {
            font-size: 1.5rem;
            margin-right: 10px;
            color: #4361ee;
        }
        
        .payment-details {
            display: none;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            margin-top: 10px;
        }
        
        /* UPI QR code styling */
        .upi-qr-code {
            width: 200px;
            height: 200px;
            background-color: #fff;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        /* Card payment form */
        .card-element {
            border: 1px solid #ced4da;
            border-radius: 8px;
            padding: 12px;
            background: white;
        }
        
        /* Payment section */
        .payment-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>User Panel</h4>
        </div>
        <div class="sidebar-menu">
            <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="user_events.php"><i class="fas fa-calendar"></i> My Events</a>
            <a href="view_events.php"><i class="fas fa-search"></i> Browse Events</a>
            <a href="add_event.php" class="active"><i class="fas fa-plus-circle"></i> Add Event</a>
            <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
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
                <small class="text-muted">User</small>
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

        <form action="add_event.php" method="POST" enctype="multipart/form-data" id="eventForm" novalidate>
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
                                <select name="event_type" id="event_type" class="form-select" required>
                                    <option value="">Select Event Type</option>
                                    <option value="Birthday">Birthday Party</option>
                                    <option value="Wedding">Wedding</option>
                                    <option value="Corporate">Corporate Event</option>
                                    <option value="Anniversary">Anniversary</option>
                                    <option value="Graduation">Graduation</option>
                                    <option value="Conference">Conference</option>
                                    <option value="Other">Other</option>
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
                                       class="form-range" value="50" min="10" max="500" step="5">
                                <div class="d-flex justify-content-between small">
                                    <span>10</span>
                                    <span>250</span>
                                    <span>500+</span>
                                </div>
                                <div class="input-group mt-2">
                                    <span class="input-group-text">Guests</span>
                                    <input type="number" class="form-control" id="guest_count_display" value="50" min="10" max="500">
                                </div>
                                <div class="form-text mt-1" id="guestCountFeedback"></div>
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
                <label for="event_location" class="form-label">Preferred Location</label>
                <input type="text" name="event_location" id="event_location" class="form-control <?php echo (isset($errors) && in_array("Event location is required.", $errors)) ? 'is-invalid' : ''; ?>" 
                       value="<?php echo htmlspecialchars($event_location); ?>" required>
                <div class="invalid-feedback">Please provide an event location.</div>
            </div>

            <!-- Venue Search and Filters -->
            <div class="row mb-3">
                <div class="col-md-8">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" id="venueSearch" class="form-control" placeholder="Search venues...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select class="form-select" id="venueFilter">
                        <option value="all">All Venues</option>
                        <option value="indoor">Indoor</option>
                        <option value="outdoor">Outdoor</option>
                        <option value="premium">Premium</option>
                        <option value="standard">Standard</option>
                        <option value="luxury">Luxury</option>
                    </select>
                </div>
            </div>

            <!-- Venue Cards -->
            <div class="venue-container" id="venueContainer" style="max-height: 400px; overflow-y: auto;">
                <div class="row g-3">
                    <!-- Venue 1 - Luxury Indoor -->
                    <div class="col-12 venue-card" data-name="grand ballroom" data-type="indoor" data-tier="luxury">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Grand Ballroom</h6>
                                <span class="badge bg-danger">Luxury</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Grand Ballroom">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 500 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★★</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹50,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_1" value="1" data-price="50000">
                                                <label class="form-check-label" for="venue_1">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 2 - Standard Outdoor -->
                    <div class="col-12 venue-card" data-name="garden pavilion" data-type="outdoor" data-tier="standard">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Garden Pavilion</h6>
                                <span class="badge bg-success">Standard</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1604118552074-6e8dd5aa130d?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Garden Pavilion">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 2000 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Outdoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹25,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_2" value="2" data-price="25000">
                                                <label class="form-check-label" for="venue_2">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 3 - Premium Indoor -->
                    <div class="col-12 venue-card" data-name="banquet hall" data-type="indoor" data-tier="premium">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Banquet Hall</h6>
                                <span class="badge bg-warning">Premium</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1524156868115-0f8e9c66d1fd?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Banquet Hall">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 180 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹28,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_3" value="3" data-price="28000">
                                                <label class="form-check-label" for="venue_3">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 4 - Premium Outdoor -->
                    <div class="col-12 venue-card" data-name="rooftop lounge" data-type="outdoor" data-tier="premium">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Rooftop Lounge</h6>
                                <span class="badge bg-warning">Premium</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1512917774080-9991f1c4c750?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80" 
                                             class="img-fluid rounded" 
                                             alt="Rooftop Lounge">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 150 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Outdoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★★</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹30,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_4" value="4" data-price="30000">
                                                <label class="form-check-label" for="venue_4">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 5 - Standard Indoor -->
                    <div class="col-12 venue-card" data-name="executive boardroom" data-type="indoor" data-tier="standard">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Executive Boardroom</h6>
                                <span class="badge bg-primary">Standard</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1497366811353-6870744d04b2?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80" 
                                             class="img-fluid rounded" 
                                             alt="Executive Boardroom">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 50 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★☆☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹8,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_5" value="5" data-price="8000">
                                                <label class="form-check-label" for="venue_5">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 6 - Standard Indoor -->
                    <div class="col-12 venue-card" data-name="conference hall" data-type="indoor" data-tier="standard">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Conference Hall</h6>
                                <span class="badge bg-primary">Standard</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1497032628192-86f99bcd76bc?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80" 
                                             class="img-fluid rounded" 
                                             alt="Conference Hall">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 120 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★☆☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹12,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_6" value="6" data-price="12000">
                                                <label class="form-check-label" for="venue_6">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 7 - Luxury Outdoor -->
                    <div class="col-12 venue-card" data-name="beachfront villa" data-type="outdoor" data-tier="luxury">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Beachfront Villa</h6>
                                <span class="badge bg-danger">Luxury</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1519046904884-53103b34b206?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Beachfront Villa">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 250 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Outdoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★★</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹65,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_7" value="7" data-price="65000">
                                                <label class="form-check-label" for="venue_7">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 8 - Premium Indoor -->
                    <div class="col-12 venue-card" data-name="crystal ballroom" data-type="indoor" data-tier="premium">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Crystal Ballroom</h6>
                                <span class="badge bg-warning">Premium</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1519671482749-fd09be7ccebf?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Crystal Ballroom">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 220 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹32,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_8" value="8" data-price="32000">
                                                <label class="form-check-label" for="venue_8">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 9 - Standard Outdoor -->
                    <div class="col-12 venue-card" data-name="poolside garden" data-type="outdoor" data-tier="standard">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Poolside Garden</h6>
                                <span class="badge bg-success">Standard</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1575425186775-b8de9a427e67?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Poolside Garden">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 180 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Outdoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹20,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_9" value="9" data-price="20000">
                                                <label class="form-check-label" for="venue_9">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 10 - Luxury Indoor -->
                    <div class="col-12 venue-card" data-name="royal suite" data-type="indoor" data-tier="luxury">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Royal Suite</h6>
                                <span class="badge bg-danger">Luxury</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Royal Suite">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 100 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★★</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹45,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_10" value="10" data-price="45000">
                                                <label class="form-check-label" for="venue_10">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 11 - Premium Outdoor -->
                    <div class="col-12 venue-card" data-name="sunset terrace" data-type="outdoor" data-tier="premium">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Sunset Terrace</h6>
                                <span class="badge bg-warning">Premium</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1518630386542-61c336564a8e?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Sunset Terrace">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 150 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Outdoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★★☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹28,000</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_11" value="11" data-price="28000">
                                                <label class="form-check-label" for="venue_11">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Venue 12 - Standard Indoor -->
                    <div class="col-12 venue-card" data-name="meeting room" data-type="indoor" data-tier="standard">
                        <div class="card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">Executive Meeting Room</h6>
                                <span class="badge bg-primary">Standard</span>
                            </div>
                            <div class="card-body">
                                <div class="d-flex">
                                    <div class="flex-shrink-0">
                                        <img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?ixlib=rb-1.2.1&auto=format&fit=crop&w=150&q=80"
                                             class="img-fluid rounded"
                                             alt="Meeting Room">
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="small mb-2"><i class="fas fa-users"></i> <strong>Capacity:</strong> 30 guests</p>
                                        <p class="small mb-2"><i class="fas fa-map-marker-alt"></i> <strong>Location:</strong> Indoor</p>
                                        <p class="small mb-2"><i class="fas fa-star"></i> <strong>Rating:</strong> ★★★☆☆</p>
                                        <div class="d-flex justify-content-between align-items-center mt-3">
                                            <h5 class="mb-0 text-primary">₹6,500</h5>
                                            <div class="form-check">
                                                <input class="form-check-input venue-radio" type="radio" name="venue" id="venue_12" value="12" data-price="6500">
                                                <label class="form-check-label" for="venue_12">Select</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript for filtering venues
document.addEventListener('DOMContentLoaded', function() {
    const venueSearch = document.getElementById('venueSearch');
    const venueFilter = document.getElementById('venueFilter');
    const venueCards = document.querySelectorAll('.venue-card');

    function filterVenues() {
        const searchTerm = venueSearch.value.toLowerCase();
        const filterValue = venueFilter.value;
        
        venueCards.forEach(card => {
            const name = card.dataset.name.toLowerCase();
            const type = card.dataset.type;
            const tier = card.dataset.tier;
            
            const matchesSearch = name.includes(searchTerm);
            const matchesFilter = filterValue === 'all' || 
                                 (filterValue === 'indoor' && type === 'indoor') ||
                                 (filterValue === 'outdoor' && type === 'outdoor') ||
                                 (filterValue === 'premium' && tier === 'premium') ||
                                 (filterValue === 'standard' && tier === 'standard') ||
                                 (filterValue === 'luxury' && tier === 'luxury');
            
            if (matchesSearch && matchesFilter) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    venueSearch.addEventListener('input', filterVenues);
    venueFilter.addEventListener('change', filterVenues);
});
</script>

           <!-- Additional Services -->
<div class="row">
  <div class="col-12">
    <div class="card mb-4">
      <div class="card-header">
        <h5>Additional Services</h5>
      </div>
      <div class="card-body">
        <div class="alert alert-info mb-3">
          <i class="fas fa-lightbulb"></i> Select services to enhance your event experience. 
          Prices will be calculated based on your guest count.
        </div>

        <div class="row g-3" id="servicesContainer">

          <!-- Catering Service -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox" 
                             type="checkbox" 
                             name="services[]" 
                             id="service_catering" 
                             value="catering"
                             data-price="1550"
                             data-type="per-guest">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Catering</h6>
                    <p class="small text-muted mb-2">₹1550 per guest</p>
                    <p class="small mb-0 service-description">Delicious multi-cuisine meals and beverages</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Decoration -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_decoration" 
                             value="decoration"
                             data-price="250000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Decoration</h6>
                    <p class="small text-muted mb-2">₹2,50,000 flat rate</p>
                    <p class="small mb-0 service-description">Theme-based floral and lighting decoration</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Photography -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_photography" 
                             value="photography"
                             data-price="20000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Photography</h6>
                    <p class="small text-muted mb-2">₹20,000 flat rate</p>
                    <p class="small mb-0 service-description">Professional photography and videography coverage</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Entertainment -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_entertainment" 
                             value="entertainment"
                             data-price="150000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Entertainment</h6>
                    <p class="small text-muted mb-2">₹1,50,000 flat rate</p>
                    <p class="small mb-0 service-description">Live music, DJ, and special performances</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

        

          <!-- Security Personnel -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_security" 
                             value="security"
                             data-price="50000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Security Personnel</h6>
                    <p class="small text-muted mb-2">₹50,000 flat rate</p>
                    <p class="small mb-0 service-description">Trained security staff for guest safety for VIP's</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Luxury Car Rental -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_car_rental" 
                             value="car_rental"
                             data-price="12000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Luxury Car Rental</h6>
                    <p class="small text-muted mb-2">₹12,000 flat rate</p>
                    <p class="small mb-0 service-description">Premium vehicle for couple or VIP guests</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Makeup & Styling -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_makeup" 
                             value="makeup"
                             data-price="58000"
                             data-type="fixed">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Makeup & Styling</h6>
                    <p class="small text-muted mb-2">₹58,000 flat rate</p>
                    <p class="small mb-0 service-description">Professional bridal and family makeup</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Guest Welcome Gifts -->
          <div class="col-md-6 col-lg-4 service-card">
            <div class="card h-100">
              <div class="card-body">
                <div class="d-flex align-items-start">
                  <div class="flex-shrink-0 me-3">
                    <div class="form-check form-switch">
                      <input class="form-check-input service-checkbox"
                             type="checkbox" 
                             name="services[]" 
                             id="service_gift" 
                             value="gift"
                             data-price="1000"
                             data-type="per-guest">
                    </div>
                  </div>
                  <div class="flex-grow-1">
                    <h6 class="mb-1">Guest Welcome Gifts</h6>
                    <p class="small text-muted mb-2">₹1000 per guest</p>
                    <p class="small mb-0 service-description">Customized gift kits with snacks and souvenirs</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

         

        </div>
      </div>
    </div>
  </div>
</div>

            <!-- Summary and Submission -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5>Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Selected Items</h6>
                                    <ul class="list-group mb-3" id="selectedItems">
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            No items selected yet
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Subtotal:</span>
                                            <span id="subtotal">₹0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Tax (10%):</span>
                                            <span id="tax">₹0.00</span>
                                        </div>
                                        <div class="d-flex justify-content-between fw-bold fs-5">
                                            <span>Total:</span>
                                            <span id="totalPrice">₹0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer text-end">
                            <button type="submit" class="btn btn-primary btn-lg">Create Event</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Venue Details Modal -->
<div class="modal fade" id="venueModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="venueModalTitle">Venue Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="venueModalBody">
                <!-- Dynamic content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary select-venue">Select This Venue</button>
            </div>
        </div>
    </div>
</div>

<!-- Service Details Modal -->
<div class="modal fade" id="serviceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="serviceModalTitle">Service Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="serviceModalBody">
                <!-- Dynamic content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary add-service">Add to My Event</button>
            </div>
        </div>
    </div>
</div>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Payment Section</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .container {
      max-width: 1000px;
      margin-top: 30px;
    }

    .card {
      border-radius: 15px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .form-section {
      margin-bottom: 1.5rem;
    }

    .office-address {
      background: #f8f9fa;
      padding: 10px;
      border-radius: 5px;
      margin-bottom: 5px;
    }

    #cash-addresses {
      display: none;
    }
  </style>
</head>
<body>

<div class="container">
  <div class="card">
    <div class="card-body">
      <h4 class="card-title mb-4 fw-bold">Payment</h4>

      <div class="form-section">
        <label for="payment_method" class="form-label fw-semibold">Select Payment Method</label>
        <select id="payment_method" class="form-select">
          <option selected disabled>Choose a method</option>
          <option value="card">Credit/Debit Card</option>
          <option value="netbanking">Net Banking</option>
          <option value="upi">UPI / QR Code</option>
          <option value="cash">Cash</option>
        </select>
      </div>

      <!-- Credit/Debit Section -->
      <div class="form-section" id="card-section" style="display: none;">
        <p>We accept all major cards (Visa, MasterCard, RuPay, Amex). You’ll be redirected to a secure gateway.</p>
        <form>
                            <div class="mb-3">
                                <label class="form-label">Cardholder Name</label>
                                <input type="text" class="form-control" placeholder="John Doe">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Card Number</label>
                                <input type="text" class="form-control" placeholder="1234 5678 9012 3456">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Expiry Date</label>
                                    <input type="text" class="form-control" placeholder="MM/YY">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">CVV</label>
                                    <input type="password" class="form-control" placeholder="123">
                                </div>
                            </div>
                        </form>
      </div>

      <!-- Net Banking -->
      <div class="form-section" id="netbanking-section" style="display: none;">
        <label for="bank" class="form-label">Select Bank</label>
        <select id="bank" class="form-select">
          <option selected disabled>Select Bank</option>
          <option>State Bank of India</option>
          <option>HDFC Bank</option>
          <option>ICICI Bank</option>
          <option>Axis Bank</option>
          <option>Bank of Baroda</option>
        </select>
        <p class="mt-2">You will be redirected to your bank's login page.</p>
      </div>

      <!-- UPI / QR Code -->
      <div class="form-section" id="upi-section" style="display: none;">
        <p>Scan the QR Code below to complete your payment via UPI:</p>
        <img src="images\qrcode.jpg" alt="QR Code" class="img-fluid rounded border" width="200">
        <p class="text-muted mt-2">After payment, click Pay Now to confirm.</p>
      </div>

      <!-- Cash -->
      <div class="form-section" id="cash-addresses">
        <p>Visit any of our offices to make the payment:</p>
        <div class="office-address">📍 101, Lotus Plaza, Ahmedabad, Gujarat</div>
        <div class="office-address">📍 2nd Floor, Galaxy Mall, Surat, Gujarat</div>
        <div class="office-address">📍 15, Sunrise Complex, Vadodara, Gujarat</div>
        <div class="office-address">📍 402, Central Avenue, Rajkot, Gujarat</div>
        <div class="office-address">📍 88, Emerald Tower, Bhavnagar, Gujarat</div>
      </div>

      <button class="btn btn-success w-100 mt-3">Pay Now</button>
    </div>
  </div>
</div>

<script>
  const methodSelect = document.getElementById("payment_method");
  const cardSection = document.getElementById("card-section");
  const netBanking = document.getElementById("netbanking-section");
  const upiSection = document.getElementById("upi-section");
  const cashAddress = document.getElementById("cash-addresses");

  methodSelect.addEventListener("change", () => {
    const selected = methodSelect.value;
    cardSection.style.display = selected === "card" ? "block" : "none";
    netBanking.style.display = selected === "netbanking" ? "block" : "none";
    upiSection.style.display = selected === "upi" ? "block" : "none";
    cashAddress.style.display = selected === "cash" ? "block" : "none";
  });
</script>

</body>
</html>



<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Venue Search and Filter
    const venueSearch = document.getElementById('venueSearch');
    const venueFilter = document.getElementById('venueFilter');
    const venueCards = document.querySelectorAll('.venue-card');
    const noVenuesMsg = document.getElementById('noVenues');
    
    function filterVenues() {
        const searchTerm = venueSearch.value.toLowerCase();
        const filterValue = venueFilter.value.toLowerCase();
        
        let visibleCount = 0;
        
        venueCards.forEach(card => {
            const nameMatch = card.dataset.name.includes(searchTerm);
            const typeMatch = filterValue === 'all' || 
                            card.dataset.type === filterValue || 
                            card.dataset.tier === filterValue;
            
            if (nameMatch && typeMatch) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        if (noVenuesMsg) {
            noVenuesMsg.style.display = visibleCount > 0 ? 'none' : 'block';
        }
    }
    
    venueSearch.addEventListener('input', filterVenues);
    venueFilter.addEventListener('change', filterVenues);
    
    // Venue Selection
    const venueRadios = document.querySelectorAll('.venue-radio');
    venueRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.venue-card').forEach(card => {
                card.classList.remove('border-primary', 'bg-light');
            });
            
            if (this.checked) {
                this.closest('.venue-card').classList.add('border-primary', 'bg-light');
                updateSelectedItems();
                calculateTotalPrice();
            }
        });
    });
    
    // Service Selection
    const serviceCheckboxes = document.querySelectorAll('.service-checkbox');
    serviceCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                this.closest('.service-card').classList.add('border-success', 'bg-light');
            } else {
                this.closest('.service-card').classList.remove('border-success', 'bg-light');
            }
            updateSelectedItems();
            calculateTotalPrice();
        });
    });
    
    // Guest Count Sync
    const guestCountSlider = document.getElementById('guest_count');
    const guestCountDisplay = document.getElementById('guest_count_display');
    
    function updateGuestCount() {
        guestCountDisplay.value = guestCountSlider.value;
        calculateTotalPrice();
    }
    
    function updateGuestSlider() {
        const value = Math.min(Math.max(guestCountDisplay.value, 10), 500);
        guestCountSlider.value = value;
        guestCountDisplay.value = value;
        calculateTotalPrice();
    }
    
    guestCountSlider.addEventListener('input', updateGuestCount);
    guestCountDisplay.addEventListener('change', updateGuestSlider);
    
    // Event Type Recommendations
    const eventTypeSelect = document.getElementById('event_type');
    const eventTypeTips = document.getElementById('eventTypeTips');
    
    eventTypeSelect.addEventListener('change', function() {
        const recommendations = {
            'Birthday': 'Our birthday packages include fun themes and entertainment options!',
            'Wedding': 'Ask about our all-inclusive wedding packages with catering options.',
            'Corporate': 'We offer AV equipment and professional setups for corporate events.',
            'Anniversary': 'Romantic decor packages available for anniversary celebrations.',
            'Graduation': 'Celebration packages with photo backdrops and custom decorations.',
            'Conference': 'Professional setups with AV equipment and breakout rooms.',
            'Other': 'Our event specialists can help customize any type of event.'
        };
        
        eventTypeTips.textContent = recommendations[this.value] || '';
    });
    
    // Date Availability Check
    const eventDateInput = document.getElementById('event_date');
    const dateAvailability = document.getElementById('dateAvailability');
    
    eventDateInput.addEventListener('change', function() {
        if (!this.value) {
            dateAvailability.textContent = '';
            return;
        }
        
        const date = new Date(this.value);
        const day = date.getDay(); // 0 = Sunday, 6 = Saturday
        
        if (day === 0 || day === 6) {
            dateAvailability.innerHTML = `<span class="text-warning">Weekend dates book fast! Limited availability.</span>`;
        } else {
            dateAvailability.innerHTML = `<span class="text-success">Good availability for weekday events.</span>`;
        }
    });
    
    // Update Selected Items List
    function updateSelectedItems() {
        const selectedItemsList = document.getElementById('selectedItems');
        selectedItemsList.innerHTML = '';
        
        // Add selected venue
        const selectedVenue = document.querySelector('input[name="venue"]:checked');
        if (selectedVenue) {
            const venueCard = selectedVenue.closest('.venue-card');
            const venueName = venueCard.querySelector('.card-header h6').textContent;
            const venuePrice = venueCard.querySelector('.text-primary').textContent;
            
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center';
            li.innerHTML = `
                ${venueName}
                <span class="badge bg-primary rounded-pill">${venuePrice}</span>
            `;
            selectedItemsList.appendChild(li);
        }
        
        // Add selected services
        document.querySelectorAll('input[name="services[]"]:checked').forEach(service => {
            const serviceCard = service.closest('.service-card');
            const serviceName = serviceCard.querySelector('h6').textContent;
            const servicePrice = serviceCard.querySelector('.text-muted').textContent;
            
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center';
            li.innerHTML = `
                ${serviceName}
                <span class="badge bg-success rounded-pill">${servicePrice}</span>
            `;
            selectedItemsList.appendChild(li);
        });
        
        // Show message if no items selected
        if (selectedItemsList.children.length === 0) {
            const li = document.createElement('li');
            li.className = 'list-group-item d-flex justify-content-between align-items-center';
            li.textContent = 'No items selected yet';
            selectedItemsList.appendChild(li);
        }
    }
    
    // Calculate Total Price
    function calculateTotalPrice() {
        const guestCount = parseInt(guestCountDisplay.value) || 0;
        let subtotal = 0;
        
        // Get selected venue price
        const selectedVenue = document.querySelector('input[name="venue"]:checked');
        if (selectedVenue) {
            subtotal += parseFloat(selectedVenue.dataset.price);
        }
        
        // Calculate service costs
        document.querySelectorAll('input[name="services[]"]:checked').forEach(service => {
            const price = parseFloat(service.dataset.price);
            if (service.dataset.type === 'per-guest') {
                subtotal += price * guestCount;
            } else {
                subtotal += price;
            }
        });
        
        // Calculate tax (10%)
        const tax = subtotal * 0.1;
        const total = subtotal + tax;
        
        // Update UI
        document.getElementById('subtotal').textContent = '₹' + subtotal.toFixed(2);
        document.getElementById('tax').textContent = '₹' + tax.toFixed(2);
        document.getElementById('totalPrice').textContent = '₹' + total.toFixed(2);
    }
    
    // Initialize calculations
    updateGuestCount();
    calculateTotalPrice();
});

document.addEventListener("DOMContentLoaded", function () {
  // Payment calculation function
  function calculatePaymentAmount() {
    // Get selected venue price
    const venuePrice = parseFloat(document.querySelector('input[name="venue"]:checked')?.dataset?.price) || 0;
    
    // Get guest count
    const guestCount = parseInt(document.getElementById('guest_count').value) || 0;
    
    // Calculate service costs
    let serviceTotal = 0;
    document.querySelectorAll('input[name="services[]"]:checked').forEach(service => {
      const serviceId = service.value;
      
      <?php foreach ($services as $key => $service): ?>
        if (serviceId === '<?php echo $key; ?>') {
          <?php if (isset($service['price_per_guest'])): ?>
            serviceTotal += <?php echo $service['price_per_guest']; ?> * guestCount;
          <?php else: ?>
            serviceTotal += <?php echo $service['fixed_price']; ?>;
          <?php endif; ?>
        }
      <?php endforeach; ?>
    });
    
    // Calculate total
    const totalAmount = venuePrice + serviceTotal;
    document.getElementById('paymentAmount').textContent = totalAmount.toFixed(2);
  }

  // Set up event listeners for calculation triggers
  document.getElementById('guest_count').addEventListener('input', calculatePaymentAmount);
  document.querySelectorAll('input[name="venue"]').forEach(radio => {
    radio.addEventListener('change', calculatePaymentAmount);
  });
  document.querySelectorAll('input[name="services[]"]').forEach(checkbox => {
    checkbox.addEventListener('change', calculatePaymentAmount);
  });

  // Initial calculation
  calculatePaymentAmount();

 <script>
document.addEventListener("DOMContentLoaded", function () {
  const priceInput = document.querySelector("input[name='event_price']");
  const paymentSection = document.getElementById("payment_section");
  const amountDisplay = document.getElementById("paymentAmount");
  const payNowBtn = document.getElementById("payNowBtn");
  const paymentMethodInputs = document.querySelectorAll("input[name='payment_method']");
  const paymentDetails = document.getElementById("paymentDetails");
  const upiQR = document.getElementById("upiQR");

  if (!priceInput || !paymentSection || !amountDisplay || !payNowBtn) {
    console.error("Missing one or more payment elements.");
    return;
  }

  // Show payment section when price is entered
  priceInput.addEventListener("input", function () {
    const price = parseFloat(priceInput.value);
    if (!isNaN(price) && price > 0) {
      amountDisplay.textContent = price.toFixed(2);
      paymentSection.style.display = "block";
    } else {
      paymentSection.style.display = "none";
    }
  });

  // Payment method details update
  paymentMethodInputs.forEach(input => {
    input.addEventListener("change", function () {
      const method = this.value;
      let html = "";
      upiQR.style.display = "none";

      if (method === "upi") {
        html = `
          <label class="form-label mt-3">Enter UPI ID</label>
          <input type="text" class="form-control" id="upi_id" placeholder="example@upi">
        `;
        upiQR.style.display = "block";
      } else if (method === "card") {
        html = `
          <label class="form-label mt-3">Card Number</label>
          <input type="text" class="form-control mb-2" placeholder="XXXX XXXX XXXX XXXX">
          <label class="form-label">Expiry Date</label>
          <input type="text" class="form-control mb-2" placeholder="MM/YY">
          <label class="form-label">CVV</label>
          <input type="text" class="form-control" placeholder="123">
        `;
      } else if (method === "net_banking") {
        html = `
          <label class="form-label mt-3">Select Your Bank</label>
          <select class="form-select">
            <option value="SBI">State Bank of India</option>
            <option value="HDFC">HDFC Bank</option>
            <option value="ICICI">ICICI Bank</option>
            <option value="AXIS">Axis Bank</option>
            <option value="PNB">Punjab National Bank</option>
            <option value="BOI">Bank of India</option>
          </select>
        `;
      }

      paymentDetails.innerHTML = html;
    });
  });

  // Generate & print receipt on Pay Now
  payNowBtn.addEventListener("click", function () {
    const selectedMethod = Array.from(paymentMethodInputs).find(input => input.checked);
    const method = selectedMethod ? selectedMethod.value : null;
    const amount = amountDisplay.textContent;

    if (!method) {
      alert("Please select a payment method.");
      return;
    }

    // Collect event details
    const eventName = document.querySelector("input[name='event_name']")?.value || "N/A";
    const eventDate = document.querySelector("input[name='event_date']")?.value || "N/A";

    // Prepare receipt HTML
    const receiptHTML = `
      <div style="font-family: Arial; padding: 20px;">
        <h2 style="color: green;">Payment Receipt</h2>
        <p><strong>Event:</strong> ${eventName}</p>
        <p><strong>Date:</strong> ${eventDate}</p>
        <p><strong>Amount Paid:</strong> ₹${amount}</p>
        <p><strong>Payment Method:</strong> ${method.toUpperCase()}</p>
        <p style="margin-top:20px;">✅ Thank you for your payment!</p>
      </div>
    `;

    // Open new window for printing
    const printWindow = window.open('', '_blank');
    printWindow.document.write('<html><head><title>Payment Receipt</title></head><body>');
    printWindow.document.write(receiptHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
  });
});

</script>
<style>
/* Responsive adjustments */
@media (max-width: 768px) {
    .btn-group {
        flex-wrap: wrap;
    }
    .btn-group .btn {
        margin-bottom: 5px;
    }
}

/* Card hover effects */
.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

/* Sticky summary */
.sticky-top {
    z-index: 1020;
}

/* Form element styling */
.form-range::-webkit-slider-thumb {
    background: #0d6efd;
}
.form-range::-moz-range-thumb {
    background: #0d6efd;
}
.form-range::-ms-thumb {
    background: #0d6efd;
}

/* Badge styling */
.badge {
    font-weight: normal;
    padding: 0.35em 0.65em;
}
</style>



            <div class="content-container mt-4">
                <h2 class="page-title">Your Events</h2>
                <div class="table-responsive">
                    <table id="eventsTable" class="table table-hover">
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Type</th>
                                <th>Guests</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($event['event_name']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($event['event_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($event['event_location']); ?></td>
                                    <td><?php echo htmlspecialchars($event['event_type']); ?></td>
                                    <td><?php echo $event['guest_count']; ?></td>
                                    <td>₹<?php echo number_format($event['event_price'], 2); ?></td>
                                    <td>
                                        <?php if ($event['book_status'] == 'Available'): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo $event['book_status']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="view_event_user.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this event?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#eventsTable').DataTable({`
                responsive: true,
                dom: '<"top"f>rt<"bottom"lip><"clear">',
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search events...",
                    lengthMenu: "Show _MENU_ events per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ events",
                    infoEmpty: "No events found",
                    infoFiltered: "(filtered from _MAX_ total events)"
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

            // Price calculation
            function calculatePrice() {
                const guestCount = parseInt($('#guest_count').val()) || 0;
                const venuePrice = parseFloat($('input[name="venue"]:checked').data('price')) || 0;
                let serviceTotal = 0;
                
                // Calculate service costs
                $('input[name="services[]"]:checked').each(function() {
                    const serviceId = $(this).val();
                    <?php foreach ($services as $key => $service): ?>
                        if (serviceId === '<?php echo $key; ?>') {
                            <?php if (isset($service['price_per_guest'])): ?>
                                serviceTotal += <?php echo $service['price_per_guest']; ?> * guestCount;
                            <?php else: ?>
                                serviceTotal += <?php echo $service['fixed_price']; ?>;
                            <?php endif; ?>
                        }
                    <?php endforeach; ?>
                });
                
                // Update price display
                $('#venuePrice').text('₹' + venuePrice.toFixed(2));
                
                // Update services display
                let serviceHtml = '';
                $('input[name="services[]"]:checked').each(function() {
                    const serviceId = $(this).val();
                    const serviceName = $('label[for="service_' + serviceId + '"]').text().split(' (')[0];
                    let servicePrice = 0;
                    
                    <?php foreach ($services as $key => $service): ?>
                        if (serviceId === '<?php echo $key; ?>') {
                            <?php if (isset($service['price_per_guest'])): ?>
                                servicePrice = <?php echo $service['price_per_guest']; ?> * guestCount;
                            <?php else: ?>
                                servicePrice = <?php echo $service['fixed_price']; ?>;
                            <?php endif; ?>
                        }
                    <?php endforeach; ?>
                    
                    serviceHtml += `<div class="price-item">
                        <span>${serviceName}:</span>
                        <span>₹${servicePrice.toFixed(2)}</span>
                    </div>`;
                });
                
                $('#servicePrices').html(serviceHtml);
                
                const totalPrice = venuePrice + serviceTotal;
                $('#totalPrice').text('₹' + totalPrice.toFixed(2));
            }
            
            // Event listeners for price calculation
            $('#guest_count, #venueOptions input, #serviceOptions input').on('change keyup', calculatePrice);
            
            // Initial calculation
            calculatePrice();
            
            // Venue selection styling
            $('.venue-option').click(function() {
                $('.venue-option').removeClass('selected');
                $(this).addClass('selected');
                $(this).find('input').prop('checked', true).trigger('change');
                calculatePrice();
            });

            // Menu toggle for mobile
            $('.menu-toggle').click(function() {
                $('.sidebar').toggleClass('active');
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
                
                // Check venue selection
                if (!$('input[name="venue"]:checked').val()) {
                    $('#venueOptions').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#venueOptions').removeClass('is-invalid');
                }
                
                if (!isValid) {
                    e.preventDefault();
                    $('html, body').animate({
                        scrollTop: $('.is-invalid').first().offset().top - 100
                    }, 500);
                }
            });
        });
    </script>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const priceInput = document.querySelector("input[name='event_price']");
  const paymentSection = document.getElementById("payment_section");
  const amountDisplay = document.getElementById("amount_display");
  const payNowBtn = document.getElementById("payNowBtn");
  const paymentMethod = document.getElementById("payment_method");

  if (!priceInput || !paymentSection || !amountDisplay || !payNowBtn || !paymentMethod) {
    console.error("Missing one or more payment elements.");
    return;
  }

  priceInput.addEventListener("input", function () {
    const price = parseFloat(priceInput.value);
    if (!isNaN(price) && price > 0) {
      amountDisplay.textContent = price.toFixed(2);
      paymentSection.style.display = "block";
    } else {
      paymentSection.style.display = "none";
    }
  });

  payNowBtn.addEventListener("click", function () {
    const method = paymentMethod.value;
    const amount = amountDisplay.textContent;

    if (!method) {
      alert("Please select a payment method.");
      return;
    }

    const receipt =
      "====== Payment Receipt ======\n" +
      "Amount: ₹" + amount + "\n" +
      "Method: " + method.toUpperCase() + "\n" +
      "Thank you for your payment!";

    alert(receipt);
    window.print();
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
