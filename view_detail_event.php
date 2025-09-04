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

if (!isset($_GET['id'])) {
    header("Location: manage_events.php");
    exit();
}

$event_id = mysqli_real_escape_string($connection, $_GET['id']);
$query = "SELECT * FROM events WHERE id = '$event_id'";
$result = mysqli_query($connection, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    echo "Event not found!";
    exit();
}

$event = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Details - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --sidebar-width: 250px;
            --header-height: 70px;
        }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background-color: #2a3042;
            color: white;
            z-index: 1000;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a.active, .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid var(--primary-color);
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
        }
        .header {
            height: var(--header-height);
            background-color: white;
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            padding: 0 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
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
        }
        .content-container {
            margin-top: calc(var(--header-height) + 20px);
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        .event-image {
            width: 100%;
            max-height: 350px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .detail-label {
            font-weight: 600;
            color: #495057;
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
        <a href="manage_events.php" class="active"><i class="fas fa-calendar"></i> Manage Events</a>
        <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
        <a href="view_events.php"><i class="fas fa-list"></i> View Events</a>
        <a href="all_ticket_report.php"><i class="fas fa-ticket-alt"></i> Ticket Info</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>
<div class="header">
    <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
    <div>
        <div class="fw-bold"><?php echo $_SESSION['username']; ?></div>
        <small class="text-muted">Admin</small>
    </div>
</div>
<div class="main-content">
    <div class="content-container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h4">Event Details</h1>
            <a href="manage_events.php" class="btn btn-secondary">Back</a>
        </div>
        <?php if (!empty($event['event_image'])): ?>
            <img src="uploads/events/<?php echo htmlspecialchars($event['event_image']); ?>" class="event-image" alt="Event Image">
        <?php endif; ?>
        <div class="mb-3">
            <span class="detail-label">Name:</span> <?php echo htmlspecialchars($event['event_name']); ?>
        </div>
        <div class="mb-3">
            <span class="detail-label">Description:</span><br> <?php echo nl2br(htmlspecialchars($event['event_description'])); ?>
        </div>
        <div class="mb-3">
            <span class="detail-label">Date:</span> <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
        </div>
        <div class="mb-3">
            <span class="detail-label">Location:</span> <?php echo htmlspecialchars($event['event_location']); ?>
        </div>
        <div class="mb-3">
            <span class="detail-label">Price:</span> ₹<?php echo number_format($event['event_price'], 2); ?>
        </div>
        <div class="mb-3">
            <span class="detail-label">Booking Status:</span>
            <span class="badge bg-<?php echo ($event['book_status'] == 'Sold Out') ? 'danger' : (($event['book_status'] == 'Open') ? 'success' : 'warning'); ?>">
                <?php echo htmlspecialchars($event['book_status']); ?>
            </span>
        </div>
        <div class="d-flex justify-content-end gap-3">
            <a href="edit_event.php?id=<?php echo $event_id; ?>" class="btn btn-primary">
                <i class="fas fa-edit me-2"></i>Edit Event
            </a>
            <a href="event_bookings.php?id=<?php echo $event_id; ?>" class="btn btn-info">
                <i class="fas fa-users me-2"></i>View Bookings
            </a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
