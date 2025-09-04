<?php
session_start();
include('db/db_connect.php');


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'User') {
    header("Location: login.html");
    exit();
}

if (isset($_GET['ticket_id'])) {
    $ticket_id = $_GET['ticket_id'];
    
    if (!filter_var($ticket_id, FILTER_VALIDATE_INT)) {
        die("Invalid Ticket ID");
    }

    $query = "SELECT bookings.id AS ticket_id, bookings.ticket_number, bookings.created_at,
              events.event_name, events.event_date, events.event_location, events.event_image
              FROM bookings JOIN events ON bookings.event_id = events.id
              WHERE bookings.id = $ticket_id AND bookings.user_id = {$_SESSION['user_id']}";
    
    $result = mysqli_query($connection, $query);
    
    if (mysqli_num_rows($result) === 0) {
        die("Ticket not found or access denied");
    }

    $ticket = mysqli_fetch_assoc($result);
} else {
    die("Ticket ID is required");
}

mysqli_close($connection);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Details</title>
  
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
       
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --sidebar-width: 250px;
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
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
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
        
        .table-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .event-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
        }
        
       
        @media print {
    body * {
        visibility: hidden;
    }
    .table-container, .table-container * {
        visibility: visible;
    }
    .event-image {
        display: inline-block !important;
        visibility: visible !important;
    }
    .table-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        margin: 0;
        padding: 20px;
        box-shadow: none;
        border: none;
    }
    .no-print {
        display: none !important;
    }
    @page {
        size: auto;
        margin: 10mm;
    }
}

        @media (max-width: 992px) {
            .sidebar {
                left: -250px;
            }
            .sidebar.active {
                left: 0;
            }
            .main-content {
                margin-left: 0;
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
            <a href="profile.php"><i class="fas fa-user"></i> My Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

   
    <div class="main-content">
        <!-- Header -->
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

        
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-white">
                        <div class="card-body">
                            <h2 class="card-title">Ticket Details</h2>
                            <p class="card-text">View and print your event ticket details</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="table-container">
                        <div class="d-flex align-items-center mb-4">
                            <?php
                            if (!empty($ticket['event_image']) && file_exists('images/' . $ticket['event_image'])) {
                                echo '<img src="images/' . htmlspecialchars($ticket['event_image']) . '" class="event-image me-3" alt="Event Image">';
                            } else {
                                echo '<div class="event-image me-3 d-flex align-items-center justify-content-center bg-light" style="width:60px;height:60px;"><i class="fas fa-calendar-alt fa-2x text-muted"></i></div>';
                            }
                            ?>
                            <div>
                                <h4 class="mb-1"><?php echo htmlspecialchars($ticket['event_name']); ?></h4>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($ticket['event_location']); ?></p>
                                <span class="badge bg-primary mt-1">Ticket #<?php echo htmlspecialchars($ticket['ticket_number']); ?></span>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block">Event Date</small>
                                    <span><?php echo htmlspecialchars($ticket['event_date']); ?></span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block">Location</small>
                                    <span><?php echo htmlspecialchars($ticket['event_location']); ?></span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block">Booking Date</small>
                                    <span><?php echo htmlspecialchars($ticket['created_at']); ?></span>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block">Status</small>
                                    <span class="text-success">Confirmed</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4 no-print">
                            <a href="user_events.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i> Back to Events
                            </a>
                            <button onclick="window.print()" class="btn btn-primary">
                                <i class="fas fa-print me-2"></i> Print Ticket
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        
        document.querySelector('.menu-toggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>