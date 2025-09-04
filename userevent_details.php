<?php
// ✅ Always start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // redirect to login if not logged in
    exit();
}

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "eventmanagement";

$conn = new mysqli($host, $user, $pass, $dbname);

// ✅ Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// ✅ Fetch only logged-in user's events (using user_id column)
$sql = "SELECT id, event_name, event_description, event_date, event_venue, event_price, guest_count, 
               event_type, event_location, book_status, created_at, event_image 
        FROM events 
        WHERE user_id = ? 
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Event Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .event-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <h2 class="text-center mb-4">Your Event Details</h2>

    <?php if ($result && $result->num_rows > 0): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark text-center">
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Event Name</th>
                    <th>Description</th>
                    <th>Date & Time</th>
                    <th>Venue</th>
                    <th>Location</th>
                    <th>Type</th>
                    <th>Guests</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?php echo htmlspecialchars($row['id']); ?></td>
                        <td class="text-center">
                            <?php if (!empty($row['event_image'])): ?>
                                <img src="uploads/<?php echo htmlspecialchars($row['event_image']); ?>" class="event-img" alt="Event Image">
                            <?php else: ?>
                                <span class="text-muted">No Image</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['event_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_description']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_venue']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_location']); ?></td>
                        <td><?php echo htmlspecialchars($row['event_type']); ?></td>
                        <td><?php echo htmlspecialchars($row['guest_count']); ?></td>
                        <td>₹<?php echo htmlspecialchars($row['event_price']); ?></td>
                        <td><?php echo htmlspecialchars($row['book_status']); ?></td>
                        <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-warning text-center">👉 You haven’t created any events yet.</div>
    <?php endif; ?>

</div>
</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
