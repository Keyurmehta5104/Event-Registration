<?php
session_start();
include('db/db_connect.php'); 


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html"); 
    exit();
}


$search_term = '';
if (isset($_GET['search'])) {
    $search_term = mysqli_real_escape_string($connection, $_GET['search']);
}


$date_filter = '';
if (isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
    $date_filter = mysqli_real_escape_string($connection, $_GET['date_filter']);
}


$query = "
SELECT 
    bookings.id AS ticket_id,
    bookings.user_id,
    bookings.event_id,
    bookings.ticket_number,
    bookings.created_at,
    events.event_name,
    events.event_date,
    events.event_location,
    user.name AS user_name,
    user.email AS user_email
FROM bookings
JOIN events ON bookings.event_id = events.id
JOIN user ON bookings.user_id = user.id
";


if (!empty($search_term)) {
    $query .= " WHERE (user.name LIKE '%$search_term%' 
              OR user.email LIKE '%$search_term%' 
              OR events.event_name LIKE '%$search_term%'
              OR bookings.ticket_number LIKE '%$search_term%')";
}


if (!empty($date_filter)) {
    $query .= (strpos($query, 'WHERE') !== false) ? " AND " : " WHERE ";
    $query .= "DATE(bookings.created_at) = '$date_filter'";
}


$query .= " ORDER BY bookings.created_at DESC";

$result = mysqli_query($connection, $query);


$no_tickets = false;
if (mysqli_num_rows($result) === 0) {
    $no_tickets = true;
}


$ticket_details = [];
while ($row = mysqli_fetch_assoc($result)) {
    $ticket_details[] = $row;
}


mysqli_close($connection);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Ticket Report - Admin Panel</title>
    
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

        .btn-print {
            background-color: #6c757d;
            color: white;
        }

        .btn-view:hover { background-color: #3a56d4; }
        .btn-print:hover { background-color: #5a6268; }

        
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

        
        .search-filter-box {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        
        .badge-upcoming {
            background-color: #28a745;
        }
        .badge-past {
            background-color: #6c757d;
        }
        .badge-cancelled {
            background-color: #dc3545;
        }

        
        @media print {
            .sidebar, .header, .search-filter-box, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .content-container {
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }
            body {
                background-color: white !important;
            }
            table {
                width: 100% !important;
            }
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
            <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
            <a href="view_events.php"><i class="fas fa-list"></i> View Events</a>
            <a href="all_ticket_report.php" class="active"><i class="fas fa-ticket-alt"></i> Ticket Reports</a>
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
            <h1 class="page-title">Ticket Reports</h1>

           
            <div class="search-filter-box no-print">
                <form method="GET" action="all_ticket_report.php" class="row g-3">
                    <div class="col-md-6">
                        <label for="search" class="form-label">Search Tickets</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="search" name="search" placeholder="Search by name, email, event or ticket number..." value="<?php echo htmlspecialchars($search_term); ?>">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
                            <?php if (!empty($search_term)) : ?>
                                <a href="all_ticket_report.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i> Clear</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="date_filter" class="form-label">Filter by Booking Date</label>
                        <input type="date" class="form-control" id="date_filter" name="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-secondary me-2"><i class="fas fa-filter"></i> Filter</button>
                        <a href="all_ticket_report.php" class="btn btn-outline-secondary"><i class="fas fa-sync-alt"></i> Reset</a>
                    </div>
                </form>
            </div>

           
            <div class="row mb-4 no-print">
                <div class="col-md-4">
                    <div class="card text-white bg-primary mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Total Tickets</h5>
                            <p class="card-text display-6"><?php echo count($ticket_details); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-success mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Upcoming Events</h5>
                            <?php 
                            $upcoming = 0;
                            foreach ($ticket_details as $ticket) {
                                if (strtotime($ticket['event_date']) >= strtotime('today')) {
                                    $upcoming++;
                                }
                            }
                            ?>
                            <p class="card-text display-6"><?php echo $upcoming; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-white bg-info mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Unique Events</h5>
                            <?php 
                            $unique_events = array_unique(array_column($ticket_details, 'event_id'));
                            ?>
                            <p class="card-text display-6"><?php echo count($unique_events); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="mb-3 no-print">
                <button onclick="window.print()" class="btn btn-action btn-print">
                    <i class="fas fa-print"></i> Print Report
                </button>
                <a href="export_tickets.php?format=csv&search=<?php echo urlencode($search_term); ?>&date_filter=<?php echo urlencode($date_filter); ?>" class="btn btn-action btn-secondary">
                    <i class="fas fa-file-csv"></i> Export as CSV
                </a>
                <a href="export_tickets.php?format=excel&search=<?php echo urlencode($search_term); ?>&date_filter=<?php echo urlencode($date_filter); ?>" class="btn btn-action btn-secondary">
                    <i class="fas fa-file-excel"></i> Export as Excel
                </a>
            </div>

            
            <div class="table-responsive">
                <table id="ticketTable" class="table table-hover">
                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>User Name</th>
                            <th>User Email</th>
                            <th>Event Name</th>
                            <th>Event Date</th>
                            <th>Event Location</th>
                            <th>Booking Date</th>
                            <th>Ticket No</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($no_tickets): ?>
                            <tr>
                                <td colspan="9" class="text-center">No tickets found matching your criteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ticket_details as $ticket): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ticket['ticket_id']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['user_email']); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['event_name']); ?></td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($ticket['event_date'])); ?>
                                        <?php if (strtotime($ticket['event_date']) < strtotime('today')): ?>
                                            <span class="badge badge-past">Past</span>
                                        <?php else: ?>
                                            <span class="badge badge-upcoming">Upcoming</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($ticket['event_location']); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($ticket['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                                    <td class="no-print">
                                        <a href="ticket_details.php?id=<?php echo $ticket['ticket_id']; ?>" class="btn btn-action btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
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
            $('#ticketTable').DataTable({
                responsive: true,
                dom: '<"top"f>rt<"bottom"lip><"clear">',
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search tickets...",
                    lengthMenu: "Show _MENU_ tickets per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ tickets",
                    infoEmpty: "No tickets found",
                    infoFiltered: "(filtered from _MAX_ total tickets)"
                },
                columnDefs: [
                    { orderable: false, targets: [8] } // Disable sorting on Actions column
                ]
            });
        });
    </script>
</body>
</html>