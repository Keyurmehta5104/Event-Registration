<?php
session_start();
include('db/db_connect.php');

if (!isset($_SESSION['role'])) {
    header("Location: login.html");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_event'])) {
    $event_id = $_POST['event_id'];
    $user_id = $_SESSION['user_id'];

   
    $event_query = "SELECT book_status, max_tickets FROM events WHERE id = $event_id";
    $event_result = mysqli_query($connection, $event_query);
    $event = mysqli_fetch_assoc($event_result);

    $booking_count_query = "SELECT COUNT(*) as booked FROM bookings WHERE event_id = $event_id";
    $booking_count_result = mysqli_query($connection, $booking_count_query);
    $booking_count = mysqli_fetch_assoc($booking_count_result);

    if ($event['book_status'] != 'Open') {
        $_SESSION['error'] = "This event is no longer available for booking.";
    } elseif ($booking_count['booked'] >= $event['max_tickets']) {
        // Event is full
        $_SESSION['error'] = "It's full.";
        // Optionally, update event status to Sold Out
        $update_status = "UPDATE events SET book_status = 'Sold Out' WHERE id = $event_id";
        mysqli_query($connection, $update_status);
    } else {
        // Book the event
        $insert_booking = "INSERT INTO bookings (event_id, user_id, booking_date) VALUES ($event_id, $user_id, NOW())";
        $booking_result = mysqli_query($connection, $insert_booking);

        if ($booking_result) {
            $_SESSION['success'] = "Event booked successfully! Your ticket number is: " . mysqli_insert_id($connection);
        } else {
            $_SESSION['error'] = "Error booking event: " . mysqli_error($connection);
        }
    }
    header("Location: view_events.php");
    exit();
}


$events_query = "SELECT * FROM events ORDER BY event_date DESC";
$events_result = mysqli_query($connection, $events_query);

if (!$events_result) {
    die("Error fetching events: " . mysqli_error($connection));
}


$stats_query = "SELECT 
    COUNT(*) as total_events,
    SUM(event_date >= CURDATE()) as upcoming_events,
    SUM(event_date < CURDATE()) as past_events,
    SUM(book_status = 'Sold Out') as sold_out_events
    FROM events";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);


$search = isset($_GET['search']) ? mysqli_real_escape_string($connection, $_GET['search']) : '';
if (!empty($search)) {
    $events_query = "SELECT * FROM events 
                    WHERE event_name LIKE '%$search%' 
                    OR event_location LIKE '%$search%'
                    ORDER BY event_date DESC";
    $events_result = mysqli_query($connection, $events_query);
}

mysqli_close($connection);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Events - <?php echo $_SESSION['role'] === 'Admin' ? 'Admin' : 'User '; ?> Panel</title>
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
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .stats-card::after {
            content: '';
            position: absolute;
            top: -20px;
            right: -20px;
            width: 80px;
            height: 80px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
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
            font-weight: 700;
        }

        .total-events { background: linear-gradient(135deg, #4361ee, #3a0ca3); }
        .upcoming-events { background: linear-gradient(135deg, #4cc9f0, #4895ef); }
        .past-events { background: linear-gradient(135deg, #f72585, #b5179e); }
        .sold-out { background: linear-gradient(135deg, #f8961e, #f3722c); }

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

        .view-mode-toggle {
            margin-bottom: 20px;
            display: flex;
            justify-content: flex-end;
        }

        .view-mode-btn {
            border: none;
            background: none;
            font-size: 1.2rem;
            color: #7f8c8d;
            cursor: pointer;
            padding: 5px 10px;
            transition: all 0.2s;
        }

        .view-mode-btn.active {
            color: var(--primary-color);
        }

        .view-mode-btn:hover {
            color: var(--secondary-color);
        }

        .search-box {
            margin-bottom: 20px;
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

        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
            }
            .sidebar.active {
                left: 0;
            }
            .main-content, .header {
                left: 0;
                width: 100%;
            }
            .sidebar.active + .main-content, 
            .sidebar.active ~ .header {
                left: 250px;
                width: calc(100% - 250px);
            }
        }

       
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
            <h4><?php echo $_SESSION['role'] === 'Admin' ? 'Admin' : 'User '; ?> Panel</h4>
        </div>
        <div class="sidebar-menu">
            <?php if ($_SESSION['role'] === 'Admin'): ?>
                <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
                <a href="manage_events.php"><i class="fas fa-calendar"></i> Manage Events</a>
                <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
                <a href="view_events.php" class="active"><i class="fas fa-list"></i> View Events</a>
                <a href="all_ticket_report.php"><i class="fas fa-ticket-alt"></i> Ticket Informations</a>
            <?php else: ?>
                <a href="user_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="view_event_user.php"><i class="fas fa-calendar"></i> My Events</a>
                <a href="view_events.php" class="active"><i class="fas fa-list"></i> Browse Events</a>
                <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
            <?php endif; ?>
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
                    <small class="text-muted"><?php echo $_SESSION['role']; ?></small>
                </div>
            </div>
        </div>
    </div>

    <div class="main-content">
        <div class="content-container">
            <h1 class="page-title">View Events</h1>
            
            
            <div class="search-box">
                <form method="GET" action="view_events.php">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search events..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        <?php if (!empty($search)): ?>
                            <a href="view_events.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i> Clear</a>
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
                    <div class="stats-card sold-out">
                        <div class="card-icon">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <h5>Sold Out</h5>
                        <h2><?php echo $stats['sold_out_events']; ?></h2>
                    </div>
                </div>
            </div>
            
            
            <div class="view-mode-toggle">
                <button id="gridViewBtn" class="view-mode-btn active" title="Grid View">
                    <i class="fas fa-th-large"></i>
                </button>
                <button id="tableViewBtn" class="view-mode-btn" title="Table View">
                    <i class="fas fa-table"></i>
                </button>
            </div>
            
          
            <div id="gridView">
                <div class="row">
                    <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                        <div class="col-md-4">
                            <div class="card event-card">
                                <?php
                                $imagePath = "images/" . $event['event_image'];
                                if (!empty($event['event_image']) && file_exists($imagePath)): ?>
                                    <img src="<?php echo $imagePath; ?>" class="card-img-top event-card-img" alt="Event Image">
                                <?php else: ?>
                                    <img src="images/default_event.png" class="card-img-top event-card-img" alt="Default Event Image">
                                <?php endif; ?>

                                <div class="card-body event-card-body">
                                    <h5 class="card-title event-card-title"><?php echo htmlspecialchars($event['event_name']); ?></h5>
                                    <p class="card-text event-card-text"><?php echo htmlspecialchars(substr($event['event_description'], 0, 150)); ?>...</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-<?php echo ($event['book_status'] == 'Sold Out') ? 'danger' : (($event['book_status'] == 'Open') ? 'success' : 'warning'); ?>">
                                            <?php echo htmlspecialchars($event['book_status']); ?>
                                        </span>
                                        <span class="price-tag">₹<?php echo number_format($event['event_price'], 2); ?></span>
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
    <?php if ($_SESSION['role'] !== 'Admin' && $event['book_status'] === 'Open' && strtotime($event['event_date']) >= strtotime('today')): ?>
        
        <form method="post" action="view_events.php" class="flex-grow-1">
            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
            <button type="submit" name="book_event" class="btn btn-sm btn-info w-100">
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
                                                <strong>Time:</strong>
                                                <?php 
                                               
                                                if (isset($event['event_time'])) {
                                                    echo date('h:i A', strtotime($event['event_time']));
                                                } else {
                                                    echo "Time not available"; 
                                                }
                                                ?>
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
                                                <span class="badge bg-<?php echo ($event['book_status'] == 'Sold Out') ? 'danger' : (($event['book_status'] == 'Open') ? 'success' : 'warning'); ?>">
                                                    <?php echo htmlspecialchars($event['book_status']); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <?php if (true): ?>
                                                <form method="post" action="view_events.php">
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
            
          
            <div id="tableView" class="d-none">
                <div class="table-responsive">
                    <table id="eventsTable" class="table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php mysqli_data_seek($events_result, 0); ?>
                            <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($event['event_name']); ?></strong>
                                        <div class="text-muted small"><?php echo substr(htmlspecialchars($event['event_description']), 0, 50); ?>...</div>
                                    </td>
                                    <td>
                                        <span class="date-time">
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($event['event_location']); ?></td>
                                    <td class="price-tag">₹<?php echo number_format($event['event_price'], 2); ?></td>
                                    <td>
                                        <?php if ($event['book_status'] == 'Sold Out'): ?>
                                            <span class="badge bg-danger">Sold Out</span>
                                        <?php elseif (strtotime($event['event_date']) >= strtotime('today')): ?>
                                            <span class="badge bg-success">Upcoming</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Past Event</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                    <div class="p-3">
    
    <button class="btn btn-sm btn-primary w-100" data-bs-toggle="modal" data-bs-target="#eventModal<?php echo $event['id']; ?>">
        <i class="fas fa-eye me-2"></i> View Details
    </button>
    <?php if ($_SESSION['role'] !== 'Admin' && $event['book_status'] === 'Open' && strtotime($event['event_date']) >= strtotime('today')): ?>
        
        <form method="post" action="view_events.php" class="mt-2">
            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
            <button type="submit" name="book_event" class="btn btn-sm btn-info w-100">
                <i class="fas fa-ticket-alt me-2"></i> Book Now
            </button>
        </form>
    <?php endif; ?>
    <?php if ($_SESSION['role'] === 'Admin'): ?>
        <div class="d-flex mt-2">
            <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-warning flex-grow-1 me-1">
                <i class="fas fa-edit me-1"></i> Edit
            </a>
            <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn btn-sm btn-danger flex-grow-1" onclick="return confirm('Are you sure you want to delete this event?');">
                <i class="fas fa-trash me-1"></i> Delete
            </a>
        </div>
    <?php endif; ?>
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

    
    <?php if (isset($_SESSION['success']) || isset($_SESSION['error'])): ?>
        <div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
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
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            
            $('#eventsTable').DataTable({
                responsive: true,
                dom: '<"top"f>rt<"bottom"lip><"clear">',
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search events...",
                    lengthMenu: "Show _MENU_ events per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ events",
                    infoEmpty: "No events found",
                    infoFiltered: "(filtered from _MAX_ total events)"
                },
                columnDefs: [
                    { orderable: false, targets: [5] } // Disable sorting on Actions column
                ]
            });
            
            
            $('#gridViewBtn').click(function() {
                $('#gridView').removeClass('d-none');
                $('#tableView').addClass('d-none');
                $(this).addClass('active');
                $('#tableViewBtn').removeClass('active');
            });
            
            $('#tableViewBtn').click(function() {
                $('#tableView').removeClass('d-none');
                $('#gridView').addClass('d-none');
                $(this).addClass('active');
                $('#gridViewBtn').removeClass('active');
            });
            
            
            document.querySelector('.menu-toggle').addEventListener('click', function() {
                document.querySelector('.sidebar').classList.toggle('active');
            });
        });
    </script>
</body>
</html>