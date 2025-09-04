<?php
session_start();
include('db/db_connect.php');


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}


if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Event ID is missing.");
}
$event_id = intval($_GET['id']);

// Fetch event details
$event_query = "SELECT * FROM events WHERE id = $event_id";
$event_result = mysqli_query($connection, $event_query);
$event = mysqli_fetch_assoc($event_result);
if (!$event) {
    die("Event not found.");
}


$stats_query = "
    SELECT 
        COUNT(*) as total_bookings,
        SUM(b.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_bookings,
        (SELECT COUNT(*) FROM bookings WHERE event_id = $event_id AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)) as today_bookings
    FROM bookings b
    WHERE b.event_id = $event_id
";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);


$bookings_query = "
    SELECT 
        b.id, 
        b.ticket_number, 
        b.created_at, 
        u.name AS user_name, 
        u.email,
        u.id as user_id
    FROM bookings b
    JOIN user u ON b.user_id = u.id
    WHERE b.event_id = $event_id
    ORDER BY b.created_at DESC
";
$bookings_result = mysqli_query($connection, $bookings_query);
if (!$bookings_result) {
    die("Error fetching bookings: " . mysqli_error($connection));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Bookings - Admin Panel</title>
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

        /* Sidebar Styles */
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

        .stats-card.recent-bookings {
            background: linear-gradient(135deg, #4895ef, #4cc9f0);
        }

        .stats-card.today-bookings {
            background: linear-gradient(135deg, #f8961e, #f3722c);
        }

        
        .event-details-card {
            background-color: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
        }

        .event-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 20px;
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

        
        .table thead th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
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
            <h1 class="page-title">Event Bookings: <?php echo htmlspecialchars($event['event_name']); ?></h1>
            
            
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
                    <div class="stats-card recent-bookings">
                        <div class="card-icon">
                            <i class="fas fa-calendar-week"></i>
                        </div>
                        <h5>Recent (7 days)</h5>
                        <h2><?php echo $stats['recent_bookings']; ?></h2>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card today-bookings">
                        <div class="card-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <h5>Today's Bookings</h5>
                        <h2><?php echo $stats['today_bookings']; ?></h2>
                    </div>
                </div>
            </div>
            
            
            <div class="event-details-card">
                <div class="row">
                    <div class="col-md-4">
                        <?php if (!empty($event['event_image'])): ?>
                            <img src="<?php echo htmlspecialchars($event['event_image']); ?>" alt="Event Image" class="event-image">
                        <?php else: ?>
                            <div class="event-image bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-calendar-alt fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <div class="mb-4">
                            <div class="detail-label">Event Date</div>
                            <div class="detail-value">
                                <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="detail-label">Event Location</div>
                            <div class="detail-value"><?php echo htmlspecialchars($event['event_location']); ?></div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="detail-label">Event Description</div>
                            <div class="detail-value"><?php echo htmlspecialchars($event['event_description']); ?></div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="manage_events.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i> Back to Events
                            </a>
                            <div>
                                <a href="edit_event.php?id=<?php echo $event_id; ?>" class="btn btn-primary me-2">
                                    <i class="fas fa-edit me-2"></i> Edit Event
                                </a>
                                <a href="delete_event.php?id=<?php echo $event_id; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this event?');">
                                    <i class="fas fa-trash me-2"></i> Delete Event
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-ticket-alt me-2"></i>Event Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($bookings_result) > 0): ?>
                        <div class="table-responsive">
                            <table id="bookingsTable" class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>User Name</th>
                                        <th>Email</th>
                                        <th>Ticket Number</th>
                                        <th>Booked On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; while ($booking = mysqli_fetch_assoc($bookings_result)): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                            <td><?php echo htmlspecialchars($booking['email']); ?></td>
                                            <td>#<?php echo htmlspecialchars($booking['ticket_number']); ?></td>
                                            <td><?php echo date('M j, Y H:i A', strtotime($booking['created_at'])); ?></td>
                                            <td>
                                                <a href="view_user.php?id=<?php echo $booking['user_id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-user"></i> View User
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            No bookings found for this event.
                        </div>
                    <?php endif; ?>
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
            $('#bookingsTable').DataTable({
                responsive: true,
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search bookings..."
                }
            });
        });
    </script>
</body>
</html>

<?php mysqli_close($connection); ?>