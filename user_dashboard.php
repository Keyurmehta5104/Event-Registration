<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
   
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
            gap: 15px;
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
        
        
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            color: white;
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card .card-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 2.5rem;
            opacity: 0.2;
        }
        
        .stat-card.events {
            background: linear-gradient(135deg, #4895ef, #4cc9f0);
            color: white;
        }
        
        .stat-card.bookings {
            background: linear-gradient(135deg, #7209b7, #b5179e);
            color: white;
        }
        
        .stat-card.recommended {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
        }
        
        
        .event-card {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            margin-bottom: 20px;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }
        
        .event-card img {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }
        
        .event-card .card-body {
            padding: 15px;
        }
        
        .event-card .event-date {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .event-card .event-location {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .add-event-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .add-event-btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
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
            <a href="user_dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="user_events.php"><i class="fas fa-calendar"></i> My Events</a>
            <a href="view_event_user.php"><i class="fas fa-search"></i> Browse Events</a>
            <a href="add_event.php"><i class="fas fa-plus-circle"></i> Add Event</a>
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
                <a href="add_event.php" class="add-event-btn">
                    <i class="fas fa-plus"></i>
                    <span>Add Event</span>
                </a>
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
            <!-- Welcome Message -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-white">
                        <div class="card-body">
                            <h2 class="card-title">Welcome, <?php echo $_SESSION['username']; ?>!</h2>
                            <p class="card-text">Here you can view your booked events, browse new events, and manage your profile.</p>
                        
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="stat-card events">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <h5 class="card-title">Upcoming Events</h5>
                            <h2 class="mb-0">5</h2>
                            <p class="mb-0">You have 5 events coming up</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card bookings">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h5 class="card-title">Total Bookings</h5>
                            <h2 class="mb-0">12</h2>
                            <p class="mb-0">You've booked 12 events</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card recommended">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <h5 class="card-title">Recommended</h5>
                            <h2 class="mb-0">8</h2>
                            <p class="mb-0">8 events you might like</p>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Your Upcoming Events</h5>
                            
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php
                                include('db/db_connect.php');
                                $user_id = $_SESSION['user_id'];
                                $query = "SELECT events.* FROM bookings 
                                          JOIN events ON bookings.event_id = events.id 
                                          WHERE bookings.user_id = $user_id 
                                          AND events.event_date >= CURDATE() 
                                          ORDER BY events.event_date ASC 
                                          LIMIT 3";
                                $result = mysqli_query($connection, $query);
                                
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo '<div class="col-md-4">';
                                        echo '<div class="event-card">';
                                        echo '<img src="' . htmlspecialchars($row['event_image']) . '" alt="' . htmlspecialchars($row['event_name']) . '">';
                                        echo '<div class="card-body">';
                                        echo '<h5>' . htmlspecialchars($row['event_name']) . '</h5>';
                                        echo '<p class="event-date"><i class="fas fa-calendar-alt me-2"></i>' . htmlspecialchars($row['event_date']) . '</p>';
                                        echo '<p class="event-location"><i class="fas fa-map-marker-alt me-2"></i>' . htmlspecialchars($row['event_location']) . '</p>';
                                        echo '<a href="view_events.php?id=' . $row['id'] . '" class="btn btn-sm btn-primary">View Details</a>';
                                        echo '</div></div></div>';
                                    }
                                } else {
                                    echo '<div class="col-12"><p>You have no upcoming events. <a href="view_events.php">Browse events</a> to book one or <a href="add_event.php">create your own</a>.</p></div>';
                                }
                                mysqli_close($connection);
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recommended For You</h5>
                            
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php
                                include('db/db_connect.php');
                                $query = "SELECT * FROM events 
                                          WHERE event_date >= CURDATE() 
                                          AND book_status = 'Available'
                                          ORDER BY RAND() 
                                          LIMIT 3";
                                $result = mysqli_query($connection, $query);
                                
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        echo '<div class="col-md-4">';
                                        echo '<div class="event-card">';
                                        echo '<img src="' . htmlspecialchars($row['event_image']) . '" alt="' . htmlspecialchars($row['event_name']) . '">';
                                        echo '<div class="card-body">';
                                        echo '<h5>' . htmlspecialchars($row['event_name']) . '</h5>';
                                        echo '<p class="event-date"><i class="fas fa-calendar-alt me-2"></i>' . htmlspecialchars($row['event_date']) . '</p>';
                                        echo '<p class="event-location"><i class="fas fa-map-marker-alt me-2"></i>' . htmlspecialchars($row['event_location']) . '</p>';
                                        echo '<a href="event_detail.php?id=' . $row['id'] . '" class="btn btn-sm btn-primary">View Details</a>';
                                        echo '</div></div></div>';
                                    }
                                } else {
                                    echo '<div class="col-12"><p>No recommended events available at the moment. <a href="add_event.php">Create your own event</a>.</p></div>';
                                }
                                mysqli_close($connection);
                                ?>
                            </div>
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
        
        
        const animateOnScroll = function() {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach(card => {
                const cardPosition = card.getBoundingClientRect().top;
                const screenPosition = window.innerHeight / 1.3;
                
                if (cardPosition < screenPosition) {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }
            });
        };
        
      
        document.querySelectorAll('.stat-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        });
        
        window.addEventListener('scroll', animateOnScroll);
        animateOnScroll(); 
    </script>
</body>
</html>