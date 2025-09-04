<?php
session_start();
include('db/db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Handle event booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_event'])) {
    $event_id = $_POST['event_id'];
    $user_id = $_SESSION['user_id'];

    // Check if user already booked this event
    $check_booking = "SELECT id FROM bookings WHERE event_id = $event_id AND user_id = $user_id";
    $check_result = mysqli_query($connection, $check_booking);
    
    if (mysqli_num_rows($check_result) > 0) {
        $_SESSION['error'] = "You have already booked this event.";
    } else {
        // Check event availability
        $event_query = "SELECT book_status, event_name FROM events WHERE id = $event_id";
        $event_result = mysqli_query($connection, $event_query);
        $event = mysqli_fetch_assoc($event_result);

        if ($event['book_status'] != 'Available') {
            $_SESSION['error'] = "This event is no longer available for booking.";
        } else {
            // Generate unique ticket number
            $ticket_number = 'TICKET-' . strtoupper(uniqid());
            
            // Book the event
            $insert_booking = "INSERT INTO bookings (event_id, user_id, ticket_number) VALUES ($event_id, $user_id, '$ticket_number')";
            $booking_result = mysqli_query($connection, $insert_booking);

            if ($booking_result) {
                // Update event status to Booked
                $update_event = "UPDATE events SET book_status = 'Booked' WHERE id = $event_id";
                mysqli_query($connection, $update_event);
                
                $_SESSION['success'] = "Event booked successfully! Your ticket number is: " . $ticket_number;
            } else {
                $_SESSION['error'] = "Error booking event: " . mysqli_error($connection);
            }
        }
    }
    header("Location: view_event_user.php");
    exit();
}

// Get events created by admins only
$events_query = "SELECT e.*, u.name as creator_name 
                 FROM events e 
                 JOIN user u ON e.created_by = u.id 
                 WHERE u.role = 'Admin' AND e.event_date >= CURDATE() 
                 ORDER BY e.event_date ASC";
$events_result = mysqli_query($connection, $events_query);

if (!$events_result) {
    die("Error fetching events: " . mysqli_error($connection));
}

// Get event statistics for admin-created events only
$stats_query = "SELECT 
    COUNT(*) as total_events,
    SUM(e.event_date >= CURDATE()) as upcoming_events,
    SUM(e.event_date < CURDATE()) as past_events,
    SUM(e.book_status = 'Booked') as booked_events
    FROM events e 
    JOIN user u ON e.created_by = u.id 
    WHERE u.role = 'Admin'";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Handle search
$search = isset($_GET['search']) ? mysqli_real_escape_string($connection, $_GET['search']) : '';
if (!empty($search)) {
    $events_query = "SELECT e.*, u.name as creator_name 
                    FROM events e 
                    JOIN user u ON e.created_by = u.id 
                    WHERE u.role = 'Admin' 
                    AND (e.event_name LIKE '%$search%' OR e.event_location LIKE '%$search%')
                    AND e.event_date >= CURDATE()
                    ORDER BY e.event_date ASC";
    $events_result = mysqli_query($connection, $events_query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events - User Panel</title>
    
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
            margin-bottom: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card .card-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 2.5rem;
            opacity: 0.3;
        }
        
        .stats-card.total-events {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
        }
        
        .stats-card.upcoming-events {
            background: linear-gradient(135deg, #4895ef, #4cc9f0);
        }
        
        .stats-card.past-events {
            background: linear-gradient(135deg, #7209b7, #b5179e);
        }
        
        .stats-card.booked-events {
            background: linear-gradient(135deg, #f8961e, #f3722c);
        }
        
        .event-card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            margin-bottom: 20px;
            height: 100%;
            border: none;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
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
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .event-card-text {
            color: #7f8c8d;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .event-card-footer {
            background-color: #f8f9fa;
            padding: 15px 20px;
            border-top: 1px solid #eee;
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
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .price-tag {
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .creator-info {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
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
        
        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--primary-color);
            cursor: pointer;
            display: none;
            margin-right: 15px;
        }
        
        /* Modal styles */
        .modal-body img {
            max-width: 100%;
            height: auto;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .event-details {
            margin-bottom: 15px;
        }
        .event-details strong {
            display: inline-block;
            width: 120px;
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
            <a href="view_event_user.php" class="active"><i class="fas fa-search"></i> Browse Events</a>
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
            <h1 class="page-title">Browse Events Of EventUniverse</h1>
            
            
            <div class="search-box">
                <form method="GET" action="view_event_user.php">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search events..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        <?php if (!empty($search)): ?>
                            <a href="view_event_user.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i> Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-card total-events">
                        <div class="card-icon">
                            <i class="fas fa-calendar"></i>
                        </div>
                        <h5>Total Events</h5>
                        <h2><?php echo $stats['total_events']; ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card upcoming-events">
                        <div class="card-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <h5>Upcoming</h5>
                        <h2><?php echo $stats['upcoming_events']; ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card past-events">
                        <div class="card-icon">
                            <i class="fas fa-calendar-minus"></i>
                        </div>
                        <h5>Past Events</h5>
                        <h2><?php echo $stats['past_events']; ?></h2>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card booked-events">
                        <div class="card-icon">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <h5>Booked</h5>
                        <h2><?php echo $stats['booked_events']; ?></h2>
                    </div>
                </div>
            </div>
            
            
            <div class="row">
                <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                    <div class="col-md-4">
                        <div class="card event-card">
                            <?php
                            $imagePath = "images/" . $event['event_image'];
                            if (!empty($event['event_image']) && file_exists($imagePath)): ?>
                                <img src="<?php echo $imagePath; ?>" class="card-img-top event-card-img" alt="Event Image">
                            <?php else: ?>
                                <div class="event-card-img bg-light d-flex align-items-center justify-content-center">
                                    <i class="fas fa-calendar-alt fa-4x text-muted"></i>
                                </div>
                            <?php endif; ?>

                            <div class="card-body event-card-body">
                                <h5 class="card-title event-card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                                <p class="card-text event-card-text"><?php echo htmlspecialchars(substr($event['event_description'], 0, 150)); ?>...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-<?php echo ($event['book_status'] == 'Booked') ? 'danger' : 'success'; ?>">
                                        <?php echo htmlspecialchars($event['book_status']); ?>
                                    </span>
                                    <span class="price-tag">₹<?php echo number_format($event['event_price'], 2); ?></span>
                                </div>
                                <div class="creator-info">
                                    <i class="fas fa-user-shield me-1"></i>
                                    Created by: <?php echo htmlspecialchars($event['creator_name']); ?>
                                </div>
                            </div>
                            <div class="card-footer event-card-footer">
                                <div class="d-flex justify-content-between">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar-day me-1"></i>
                                        <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                    </small>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        <?php echo htmlspecialchars($event['event_location']); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="d-flex gap-2 p-3">
                                <button class="btn btn-sm btn-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#eventModal<?php echo $event['id']; ?>">
                                    <i class="fas fa-eye me-2"></i> View Details
                                </button>
                                <?php if ($event['book_status'] === 'Available' && strtotime($event['event_date']) >= strtotime('today')): ?>
                                    <form method="post" action="view_event_user.php" class="flex-grow-1">
                                        <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                        <button type="submit" name="book_event" class="btn btn-sm btn-success w-100">
                                            <i class="fas fa-ticket-alt me-2"></i> Book Now
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        
                        <div class="modal fade" id="eventModal<?php echo $event['id']; ?>" tabindex="-1" aria-labelledby="eventModalLabel<?php echo $event['id']; ?>" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="eventModalLabel<?php echo $event['id']; ?>"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <?php if (!empty($event['event_image']) && file_exists($imagePath)): ?>
                                            <img src="<?php echo $imagePath; ?>" class="img-fluid mb-3" alt="Event Image">
                                        <?php endif; ?>
                                        
                                        <div class="event-details">
                                            <strong>Description:</strong>
                                            <p><?php echo nl2br(htmlspecialchars($event['event_description'])); ?></p>
                                        </div>
                                        
                                        <div class="event-details">
                                            <strong>Date:</strong>
                                            <?php echo date('F j, Y', strtotime($event['event_date'])); ?>
                                        </div>
                                        
                                        <div class="event-details">
                                            <strong>Location:</strong>
                                            <?php echo htmlspecialchars($event['event_location']); ?>
                                        </div>
                                        
                                        <div class="event-details">
                                            <strong>Price:</strong>
                                            ₹<?php echo number_format($event['event_price'], 2); ?>
                                        </div>
                                        
                                        <div class="event-details">
                                            <strong>Status:</strong>
                                            <span class="badge bg-<?php echo ($event['book_status'] == 'Booked') ? 'danger' : 'success'; ?>">
                                                <?php echo htmlspecialchars($event['book_status']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="event-details">
                                            <strong>Created by:</strong>
                                            <?php echo htmlspecialchars($event['creator_name']); ?>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <?php if ($event['book_status'] === 'Available' && strtotime($event['event_date']) >= strtotime('today')): ?>
                                            <form method="post" action="view_event_user.php">
                                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                <button type="submit" name="book_event" class="btn btn-success">
                                                    <i class="fas fa-ticket-alt me-2"></i> Book Event
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    
    <?php if (isset($_SESSION['success']) || isset($_SESSION['error'])): ?>
        <div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo isset($_SESSION['success']) ? 'Success' : 'Error'; ?></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <?php echo isset($_SESSION['success']) ? $_SESSION['success'] : $_SESSION['error']; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            $(document).ready(function() {
                $('#messageModal').modal('show');
            });
        </script>
        <?php 
        unset($_SESSION['success']);
        unset($_SESSION['error']);
        ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        
        document.querySelector('.menu-toggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>

<?php mysqli_close($connection); ?>