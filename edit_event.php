<?php
session_start();
include('db/db_connect.php');


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.html");
    exit();
}


if (!isset($_GET['id'])) {
    header("Location: manage_events.php");
    exit();
}

$event_id = mysqli_real_escape_string($connection, $_GET['id']);


$query = "SELECT * FROM events WHERE id = '$event_id'";
$result = mysqli_query($connection, $query);

if (!$result || mysqli_num_rows($result) === 0) {
    echo "Event not found!";
    exit();
}

$event = mysqli_fetch_assoc($result);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_name = mysqli_real_escape_string($connection, $_POST['event_name']);
    $event_description = mysqli_real_escape_string($connection, $_POST['event_description']);
    $event_date = mysqli_real_escape_string($connection, $_POST['event_date']);
    $event_location = mysqli_real_escape_string($connection, $_POST['event_location']);
    $event_price = mysqli_real_escape_string($connection, $_POST['event_price']);
    $book_status = mysqli_real_escape_string($connection, $_POST['book_status']);
    $event_image = $event['event_image']; 

    
    if (!empty($_FILES['event_image']['name'])) {
        $target_dir = "uploads/events/";

       
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $imageFileType = strtolower(pathinfo($_FILES["event_image"]["name"], PATHINFO_EXTENSION));
        $new_filename = uniqid() . '.' . $imageFileType;
        $target_file = $target_dir . $new_filename;

        
        $check = getimagesize($_FILES["event_image"]["tmp_name"]);
        if ($check !== false) {
            
            if ($_FILES["event_image"]["size"] > 2000000) {
                $error = "Sorry, your file is too large. Max allowed size is 2MB.";
            } elseif (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
                $error = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            } elseif (move_uploaded_file($_FILES["event_image"]["tmp_name"], $target_file)) {
                $event_image = $new_filename;

                
                if (!empty($event['event_image']) && file_exists($target_dir . $event['event_image'])) {
                    unlink($target_dir . $event['event_image']);
                }
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        } else {
            $error = "File is not a valid image.";
        }
    }

    if (!isset($error)) {
        $update_query = "UPDATE events SET 
                            event_name='$event_name', 
                            event_description='$event_description', 
                            event_date='$event_date', 
                            event_location='$event_location', 
                            event_price='$event_price', 
                            book_status='$book_status',
                            event_image='$event_image'
                        WHERE id='$event_id'";

        if (mysqli_query($connection, $update_query)) {
            header("Location: manage_events.php?success=Event updated successfully!");
            exit();
        } else {
            $error = "Error updating event: " . mysqli_error($connection);
        }
    }
}

$stats_query = "SELECT 
    COUNT(*) as total_events,
    SUM(event_date >= CURDATE()) as upcoming_events,
    SUM(event_date < CURDATE()) as past_events,
    SUM(book_status = 'Sold Out') as sold_out_events
    FROM events";
$stats_result = mysqli_query($connection, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

mysqli_close($connection);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Admin Panel</title>
    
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
        
       
        .form-label {
            font-weight: 600;
            color: #495057;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ced4da;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        
        .image-preview {
            width: 200px;
            height: 150px;
            border: 1px dashed #ccc;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 15px;
            background-color: #f8f9fa;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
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
        
       
        .alert-error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
            border-radius: 8px;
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
            <h1 class="page-title">Edit Event</h1>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form action="edit_event.php?id=<?php echo $event_id; ?>" method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-4">
                            <label for="event_name" class="form-label">Event Name</label>
                            <input type="text" class="form-control" id="event_name" name="event_name" 
                                   value="<?php echo htmlspecialchars($event['event_name']); ?>" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="event_description" class="form-label">Event Description</label>
                            <textarea class="form-control" id="event_description" name="event_description" 
                                      rows="5" required><?php echo htmlspecialchars($event['event_description']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="event_date" class="form-label">Event Date</label>
                                <input type="date" class="form-control" id="event_date" name="event_date" 
                                       value="<?php echo htmlspecialchars($event['event_date']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="event_location" class="form-label">Event Location</label>
                                <input type="text" class="form-control" id="event_location" name="event_location" 
                                       value="<?php echo htmlspecialchars($event['event_location']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-4">
                                <label for="event_price" class="form-label">Event Price (₹)</label>
                                <input type="number" step="0.01" class="form-control" id="event_price" name="event_price" 
                                       value="<?php echo htmlspecialchars($event['event_price']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-4">
                                <label for="book_status" class="form-label">Booking Status</label>
                                <select class="form-select" id="book_status" name="book_status" required>
                                    <option value="Open" <?php echo ($event['book_status'] === 'Open') ? 'selected' : ''; ?>>Open</option>
                                    <option value="Closed" <?php echo ($event['book_status'] === 'Closed') ? 'selected' : ''; ?>>Closed</option>
                                    <option value="Sold Out" <?php echo ($event['book_status'] === 'Sold Out') ? 'selected' : ''; ?>>Sold Out</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-4">
                            <label for="event_image" class="form-label">Event Image</label>
                            <div class="image-preview">
                                <?php if (!empty($event['event_image'])): ?>
                                    <img src="uploads/events/<?php echo htmlspecialchars($event['event_image']); ?>" 
                                         alt="Current Event Image" id="imagePreview">
                                <?php else: ?>
                                    <span id="imagePreviewText">No image selected</span>
                                    <img src="" alt="" id="imagePreview" style="display: none;">
                                <?php endif; ?>
                            </div>
                            <input type="file" class="form-control" id="event_image" name="event_image" 
                                   accept="image/*" onchange="previewImage(this)">
                            <small class="text-muted">Max size: 2MB (JPEG, PNG, GIF)</small>
                        </div>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end gap-3">
                    <a href="manage_events.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Event
                    </button>
                </div>
            </form>
        </div>
    </div>

    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <script>
        
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const previewText = document.getElementById('imagePreviewText');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    if (previewText) previewText.style.display = 'none';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        
        document.querySelector('.menu-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>