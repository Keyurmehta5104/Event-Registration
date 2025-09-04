<?php
session_start();
include('db/db_connect.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events - Admin Panel</title>
    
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
        
        .stats-card.sold-out {
            background: linear-gradient(135deg, #f8961e, #f3722c);
        }
        
        
        .dataTables_wrapper {
            margin-top: 20px;
        }
        
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            background-color: #f8f9fa;
            border-bottom-width: 1px;
            font-weight: 600;
            color: #495057;
        }
        
        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        
        .btn-action {
            padding: 6px 12px;
            border-radius: 5px;
            font-size: 0.85rem;
            margin-right: 5px;
            border: none;
            transition: all 0.2s;
        }
        
        .btn-view {
            background-color: #4361ee;
            color: white;
        }
        
        .btn-edit {
            background-color: #f39c12;
            color: white;
        }
        
        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }
        
        .btn-view:hover { background-color: #3a56d4; }
        .btn-edit:hover { background-color: #db8b11; }
        .btn-delete:hover { background-color: #d62c1a; }
        
       
        .badge {
            padding: 6px 10px;
            font-weight: 500;
            font-size: 0.75rem;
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
        
        
        .search-filter {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
        
        
        .date-time {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        
        .price-tag {
            font-weight: bold;
            color: var(--primary-color);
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
            <h1 class="page-title">Manage Events</h1>
            
            
            <div class="row">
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
            
            
            <div class="mb-4">
                <a href="addevent_admin.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Add New Event
                </a>
            </div>
            
            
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
                        <?php while ($event = mysqli_fetch_assoc($events_result)) { ?>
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
                                    <div class="btn-group">
                                        <a href="view_events.php?id=<?php echo $event['id']; ?>" class="btn btn-action btn-view">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-action btn-edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete_event.php?id=<?php echo $event['id']; ?>" class="btn btn-action btn-delete" onclick="return confirm('Are you sure?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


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
                    { orderable: false, targets: [5] } 
                ]
            });
        });
    </script>
</body>
</html>

<?php mysqli_close($connection); ?>