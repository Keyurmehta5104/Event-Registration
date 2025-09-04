<?php
session_start();


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    header("Location: login.html");
    exit();
}

include('db/db_connect.php');

$user_id = $_SESSION['user_id'];


$query = "
    SELECT 
        bookings.id as ticket_id,
        bookings.ticket_number,
        bookings.created_at,
        events.event_name,
        events.event_date,
        events.event_location,
        events.event_image
    FROM bookings
    JOIN events ON bookings.event_id = events.id
    WHERE bookings.user_id = $user_id
    ORDER BY bookings.created_at DESC
";

$result = mysqli_query($connection, $query);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Your Booked Events - User Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        :root {
            --primary-color: #4361ee;
            --sidebar-width: 250px;
            --header-height: 70px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            background-color: rgba(0, 0, 0, 0.2);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu a {
            display: block;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: 0.3s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid var(--primary-color);
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
        }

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
        }

        .header-right {
            margin-left: auto;
        }

        .user-profile {
            display: flex;
            align-items: center;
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

        .content-container {
            margin-top: calc(var(--header-height) + 20px);
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        .event-card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .event-card:hover {
            transform: translateY(-5px);
            transition: 0.3s;
        }

        .event-card-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .event-card-body {
            padding: 20px;
        }

        .event-card-title {
            font-size: 1.25rem;
            color: #2c3e50;
        }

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
    </style>
</head>
<body>

    
    <div class="sidebar">
        <div class="sidebar-header">
            <h4>User Panel</h4>
        </div>
       <div class="sidebar-menu">
            <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="user_events.php"class="active"><i class="fas fa-calendar"></i> My Events</a>
            <a href="view_event_user.php"><i class="fas fa-search"></i> Browse Events</a>
            <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
            <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    
    <div class="header">
        <div class="header-right">
            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                </div>
                <div>
                    <div class="fw-bold"><?php echo $_SESSION['username']; ?></div>
                    <small class="text-muted">User</small>
                </div>
            </div>
        </div>
    </div>

    
    <div class="main-content">
        <div class="content-container">
            <h1 class="page-title">Your Booked Events</h1>

            <?php if (empty($events)): ?>
                <div class="alert alert-info">
                    You haven't booked any events yet. <a href="view_events.php">Browse events</a> to get started.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($events as $event): ?>
                        <div class="col-md-6">
                            <div class="event-card">
                                <?php if (!empty($event['event_image'])): ?>
                                    <img src="images/<?php echo htmlspecialchars($event['event_image']); ?>" class="event-card-img" alt="Event Image" />
                                <?php else: ?>
                                    <div class="event-card-img bg-light d-flex align-items-center justify-content-center">
                                        <i class="fas fa-calendar-alt fa-4x text-muted"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="event-card-body">
                                    <h5 class="event-card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                                    <div class="d-flex justify-content-between mb-3">
                                        <span><i class="fas fa-calendar-day me-1"></i>
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </span>
                                        <span><i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($event['event_location']); ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-primary">
                                            Ticket #<?php echo htmlspecialchars($event['ticket_number']); ?>
                                        </span>
                                        <small class="text-muted">
                                            Booked on <?php echo date('M j, Y', strtotime($event['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="p-3">
                                    <a href="ticket_details.php?ticket_id=<?php echo $event['ticket_id']; ?>" class="btn btn-primary w-100">
                                        <i class="fas fa-ticket-alt me-2"></i> View Ticket Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
</body>
</html>
