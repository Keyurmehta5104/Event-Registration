<?php
session_start();
include('db/db_connect.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit();
}

$user_id = mysqli_real_escape_string($connection, $_GET['id']);


$user_query = "SELECT * FROM user WHERE id = '$user_id'";
$user_result = mysqli_query($connection, $user_query);

if (!$user_result || mysqli_num_rows($user_result) === 0) {
    echo "User not found!";
    exit();
}

$user = mysqli_fetch_assoc($user_result);


$stats_query = "
    SELECT 
        COUNT(*) as total_bookings,
        SUM(events.event_date >= CURDATE()) as upcoming_events,
        SUM(events.event_date < CURDATE()) as past_events
    FROM bookings
    JOIN events ON bookings.event_id = events.id
    WHERE bookings.user_id = '$user_id'
";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);


$bookings_query = "
    SELECT 
        bookings.id AS booking_id,
        events.event_name,
        events.event_date,
        bookings.created_at,
        bookings.ticket_number
    FROM bookings
    JOIN events ON bookings.event_id = events.id
    WHERE bookings.user_id = '$user_id'
    ORDER BY bookings.created_at DESC
    LIMIT 5
";
$bookings_result = mysqli_query($connection, $bookings_query);

mysqli_close($connection);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - Admin Panel</title>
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

       
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: all 0.3s;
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

        
        .content-container {
            margin-top: calc(var(--header-height) + 20px);
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

      
        .stats-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stats-card .card-icon {
            font-size: 2rem;
            margin-bottom: 15px;
        }

        .stats-card h5 {
            font-size: 1rem;
            margin-bottom: 5px;
            opacity: 0.9;
        }

        .stats-card h2 {
            font-size: 2rem;
            margin-bottom: 0;
        }

        .stats-card.total-bookings {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
        }

        .stats-card.upcoming-events {
            background: linear-gradient(135deg, #4895ef, #4cc9f0);
        }

        .stats-card.past-events {
            background: linear-gradient(135deg, #f8961e, #f3722c);
        }

        
        .user-profile-card {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .user-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            margin: 0 auto 20px;
        }

        .detail-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 1.1rem;
            margin-bottom: 15px;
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
            <h4>Admin Panel</h4>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="manage_users.php" class="active"><i class="fas fa-users"></i> Manage Users</a>
            <a href="manage_events.php"><i class="fas fa-calendar"></i> Manage Events</a>
            <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
            <a href="view_events.php"><i class="fas fa-list"></i> View Events</a>
            <a href="all_ticket_report.php"><i class="fas fa-ticket-alt"></i> Ticket Informations</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

   
    <div class="header">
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
            <h1 class="page-title">User Details</h1>
            
            
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="stats-card total-bookings">
                        <div class="card-icon">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <h5>Total Bookings</h5>
                        <h2><?php echo $stats['total_bookings']; ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card upcoming-events">
                        <div class="card-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <h5>Upcoming Events</h5>
                        <h2><?php echo $stats['upcoming_events']; ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card past-events">
                        <div class="card-icon">
                            <i class="fas fa-calendar-minus"></i>
                        </div>
                        <h5>Past Events</h5>
                        <h2><?php echo $stats['past_events']; ?></h2>
                    </div>
                </div>
            </div>
            
           
            <div class="user-profile-card">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <div class="user-avatar-large">
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        </div>
                        <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                        <span class="badge bg-<?php echo ($user['role'] === 'Admin') ? 'primary' : 'success'; ?>">
                            <?php echo htmlspecialchars($user['role']); ?>
                        </span>
                    </div>
                    <div class="col-md-8">
                        <div class="mb-4">
                            <div class="detail-label">User ID</div>
                            <div class="detail-value"><?php echo htmlspecialchars($user['id']); ?></div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="detail-label">Email</div>
                            <div class="detail-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="detail-label">Account Created</div>
                            <div class="detail-value">
                                <?php 
                                    $created_at = new DateTime($user['created_at']);
                                    echo $created_at->format('F j, Y, g:i a'); 
                                ?>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="manage_users.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i> Back to Users
                            </a>
                            <div>
                                <a href="edit_user.php?id=<?php echo $user_id; ?>" class="btn btn-primary me-2">
                                    <i class="fas fa-edit me-2"></i> Edit User
                                </a>
                                <a href="delete_user.php?id=<?php echo $user_id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this user?');">
                                    <i class="fas fa-trash me-2"></i> Delete User
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
           
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-ticket-alt me-2"></i>Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($bookings_result) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Event</th>
                                        <th>Event Date</th>
                                        <th>Booking Date</th>
                                        <th>Ticket Number</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($booking = mysqli_fetch_assoc($bookings_result)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($booking['event_name']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($booking['event_date'])); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($booking['created_at'])); ?></td>
                                            <td>#<?php echo htmlspecialchars($booking['ticket_number']); ?></td>
                                            <td>
                                                <a href="view_booking.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="user_bookings.php?id=<?php echo $user_id; ?>" class="btn btn-sm btn-primary">
                                View All Bookings <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            This user hasn't made any bookings yet.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
</body>
</html>