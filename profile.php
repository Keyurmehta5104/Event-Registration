<?php
session_start();
include('db/db_connect.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$query = "SELECT username, email, created_at FROM user WHERE id = '$user_id'";
$result = mysqli_query($connection, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
} else {
    echo "<div class='alert alert-danger'>User not found.</div>";
    exit();
}

mysqli_close($connection);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>User Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    :root {
      --primary-color: #4361ee;
      --header-height: 70px;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
      margin: 0;
    }

    .header {
      height: var(--header-height);
      background-color: white;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 30px;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .header h4 {
      margin: 0;
      color: var(--primary-color);
      font-weight: 600;
    }

    .content-container {
      max-width: 700px;
      margin: 40px auto;
      background-color: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    }

    .user-avatar-large {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      background-color: var(--primary-color);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      font-weight: bold;
      margin: 0 auto 15px;
    }

    .page-title {
      font-weight: 600;
      color: #2c3e50;
      text-align: center;
      margin-bottom: 25px;
    }

    .btn-custom {
      min-width: 130px;
      margin: 5px;
    }

    .fw-semibold {
      font-weight: 600;
    }

    .profile-row {
      margin-bottom: 15px;
    }

    .text-muted {
      font-size: 0.9rem;
    }

    .back-box {
      display: inline-block;
      margin-bottom: 20px;
      padding: 10px 18px;
      background-color: #f1f3f5;
      border-radius: 10px;
      color: #2c3e50;
      text-decoration: none;
      font-weight: 500;
      transition: 0.3s ease;
    }

    .back-box i {
      margin-right: 8px;
    }

    .back-box:hover {
      background-color: #e0e0e0;
      color: #000;
      text-decoration: none;
    }
  </style>
</head>
<body>

  
  <div class="header">
    <h4>Event Management - User Panel</h4>
    <div>
      <i class="fas fa-user-circle me-2"></i>
      <?php echo htmlspecialchars($user['username']); ?>
    </div>
  </div>

 
  <div class="content-container">

    
    <a href="user_dashboard.php" class="back-box">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <h1 class="page-title">My Profile</h1>

    <div class="text-center">
      <div class="user-avatar-large">
        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
      </div>
      <h3 class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></h3>
      <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
    </div>

    <hr class="my-4"/>

    <div class="row profile-row">
      <div class="col-6 text-end fw-semibold">Username:</div>
      <div class="col-6"><?php echo htmlspecialchars($user['username']); ?></div>
    </div>
    <div class="row profile-row">
      <div class="col-6 text-end fw-semibold">Email:</div>
      <div class="col-6"><?php echo htmlspecialchars($user['email']); ?></div>
    </div>
    <div class="row profile-row">
      <div class="col-6 text-end fw-semibold">Account Created:</div>
      <div class="col-6">
        <?php echo date('F j, Y, g:i A', strtotime($user['created_at'])); ?>
      </div>
    </div>

    <div class="text-center mt-4">
      <a href="edit_profile.php" class="btn btn-primary btn-custom"><i class="fas fa-edit me-2"></i>Edit Profile</a>
      <a href="index.php" class="btn btn-secondary btn-custom"><i class="fas fa-home me-2"></i>Home</a>
      <a href="logout.php" class="btn btn-danger btn-custom"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
