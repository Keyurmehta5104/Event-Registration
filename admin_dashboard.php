<?php
session_start();


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    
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
        
        .stat-card.users {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
        }
        
        .stat-card.events {
            background: linear-gradient(135deg, #4895ef, #4cc9f0);
            color: white;
        }
        
        .stat-card.sales {
            background: linear-gradient(135deg, #7209b7, #b5179e);
            color: white;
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
            <h4>Admin Panel</h4>
        </div>
        <div class="sidebar-menu">
            <a href="admin_dashboard.php"class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="manage_events.php" ><i class="fas fa-calendar"></i> Manage Events</a>
            <a href="addevent_admin.php"><i class="fas fa-plus-circle"></i> Add Event</a>
            <a href="view_events.php"><i class="fas fa-list"></i> View Events</a>
            <a href="all_ticket_report.php"><i class="fas fa-ticket-alt"></i> Ticket Informations</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    
    <div class="main-content">
        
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

        
        <div class="container-fluid">
            
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card bg-white">
                        <div class="card-body">
                            <h2 class="card-title">Welcome, <?php echo $_SESSION['username']; ?>!</h2>
                            <p class="card-text">You can manage all system operations from this dashboard.</p>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="stat-card users">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <h5 class="card-title">Total Users</h5>
                            <h2 class="mb-0">1,254</h2>
                            <p class="mb-0">12.5% increase</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card events">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <h5 class="card-title">Total Events</h5>
                            <h2 class="mb-0">342</h2>
                            <p class="mb-0">8.3% increase</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="stat-card sales">
                        <div class="card-body">
                            <div class="card-icon">
                                <i class="fas fa-ticket-alt"></i>
                            </div>
                            <h5 class="card-title">Total Tickets</h5>
                            <h2 class="mb-0">5,678</h2>
                            <p class="mb-0">15.2% increase</p>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Recent Activity</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <a href="#" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">New user registered</h6>
                                        <small>10 minutes ago</small>
                                    </div>
                                    <p class="mb-1">Riya signed up for an account</p>
                                </a>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">Event created</h6>
                                        <small>1 hour ago</small>
                                    </div>
                                    <p class="mb-1">"Summer Music Festival" was added</p>
                                </a>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">Ticket purchase</h6>
                                        <small>3 hours ago</small>
                                    </div>
                                    <p class="mb-1">5 tickets sold for "Tech Conference"</p>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                
                <div class="col-lg-4 mb-4">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <a href="addevent_admin.php" class="btn btn-primary">
                                    <i class="fas fa-plus-circle me-2"></i> Add New Event
                                </a>
                                <a href="register.html" class="btn btn-outline-primary">
                                    <i class="fas fa-user-plus me-2"></i> Create User
                                </a>
                                <a href="all_ticket_report.php" class="btn btn-outline-primary">
                                    <i class="fas fa-ticket-alt me-2"></i> Manage Tickets
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        
        document.querySelector('.menu-toggle').addEventListener('click', function() {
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
        animateOnScroll(); // Run once on load
    </script>
</body>
</html>