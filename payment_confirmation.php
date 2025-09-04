<?php
session_start();
include('db/db_connect.php');

// Restrict access to users only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    header("Location: login.html");  
    exit();
}

// Check if event ID is provided
if (!isset($_GET['id'])) {
    header("Location: user_events.php");
    exit();
}

$event_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Fetch event details
$query = "SELECT * FROM events WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($connection, $query);
mysqli_stmt_bind_param($stmt, "ii", $event_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($stmt);

if (!$event) {
    die("Event not found or you don't have permission to view it.");
}

// Format event date
$event_date = date('F j, Y', strtotime($event['event_date']));
$payment_date = date('F j, Y, g:i a', strtotime($event['payment_date']));

// Close statement
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation - Event Management System</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .confirmation-container {
            max-width: 800px;
            margin: 50px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .confirmation-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .confirmation-body {
            padding: 30px;
        }
        
        .confirmation-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 600;
            color: #495057;
        }
        
        .detail-value {
            color: #6c757d;
        }
        
        .payment-details {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .btn-print {
            background-color: #6c757d;
            border: none;
            color: white;
        }
        
        .btn-print:hover {
            background-color: #5a6268;
            color: white;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                background: white;
            }
            
            .confirmation-container {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="confirmation-header">
            <div class="confirmation-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Payment Confirmed!</h1>
            <p class="lead">Thank you for your payment. Your event has been successfully booked.</p>
        </div>
        
        <div class="confirmation-body">
            <h3 class="mb-4">Event Details</h3>
            
            <div class="detail-item">
                <span class="detail-label">Event Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($event['event_name']); ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Event Type:</span>
                <span class="detail-value"><?php echo htmlspecialchars($event['event_type']); ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Event Date:</span>
                <span class="detail-value"><?php echo $event_date; ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Location:</span>
                <span class="detail-value"><?php echo htmlspecialchars($event['event_location']); ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Number of Guests:</span>
                <span class="detail-value"><?php echo $event['guest_count']; ?></span>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Description:</span>
                <span class="detail-value"><?php echo htmlspecialchars($event['event_description']); ?></span>
            </div>
            
            <div class="payment-details">
                <h4 class="mb-3">Payment Information</h4>
                
                <div class="detail-item">
                    <span class="detail-label">Transaction ID:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($event['transaction_id']); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Payment Amount:</span>
                    <span class="detail-value">₹<?php echo number_format($event['event_price'], 2); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Payment Method:</span>
                    <span class="detail-value"><?php echo ucfirst(htmlspecialchars($event['payment_method'])); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Payment Date:</span>
                    <span class="detail-value"><?php echo $payment_date; ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Payment Status:</span>
                    <span class="detail-value badge bg-success"><?php echo htmlspecialchars($event['payment_status']); ?></span>
                </div>
            </div>
            
            <div class="mt-4 no-print">
                <p class="text-muted">A confirmation email has been sent to your registered email address.</p>
                
                <div class="d-flex gap-2 mt-4">
                    <a href="user_events.php" class="btn btn-primary">
                        <i class="fas fa-calendar me-2"></i>View My Events
                    </a>
                    
                    <a href="add_event.php" class="btn btn-outline-primary">
                        <i class="fas fa-plus-circle me-2"></i>Create Another Event
                    </a>
                    
                    <button onclick="window.print()" class="btn btn-print">
                        <i class="fas fa-print me-2"></i>Print Confirmation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Close database connection
if (isset($connection)) {
    mysqli_close($connection);
}
?>