<?php
require_once 'db/db_connect.php';

if (isset($_GET['id'])) {
    $user_id = $_GET['id'];

    // Fetch user details from the database
    $result = mysqli_query($conn, "SELECT * FROM user WHERE id = $user_id");
    $user = mysqli_fetch_assoc($result);
}

if (isset($_POST['update'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $wedding_date = $_POST['wedding_date'];

    $sql = "UPDATE user SET 
                user_firstname = '$first_name',
                user_lastname = '$last_name',
                user_email = '$email',
                user_phone = '$phone',
                wedding_date = '$wedding_date'
            WHERE id = $user_id";

    if (mysqli_query($conn, $sql)) {
        echo "User updated successfully.";
        header("Location: user_list.php");
        exit();
    } else {
        echo "Error updating user: " . mysqli_error($conn);
    }
}
?>


<?php include('Admin/header.php'); ?>
<?php include('Admin/sidebar.php'); ?>


<main class="main-content">
    <div class="container">
        <h1>Edit User</h1>

        <form action="edit_user.php?id=<?php echo $user_id; ?>" method="POST">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-control" required>
                    <option value="Admin" <?php if ($user['role'] === 'Admin') echo 'selected'; ?>>Admin</option>
                    <option value="User" <?php if ($user['role'] === 'User') echo 'selected'; ?>>User</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Update User</button>
            <a href="manage_users.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</main>


<?php include('Admin/footer.php'); ?>


<style>
    .container {
        max-width: 600px;
        margin: 0 auto;
        background-color: #f9f9f9;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 50px;
    }

    h1 {
        color: #2c3e50;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
    }

    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
    }

    .btn-primary {
        background-color: #4CAF50;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .btn-primary:hover {
        background-color: #45a049;
    }

    .btn-secondary {
        background-color: #ccc;
        color: #333;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
    }

    .btn-secondary:hover {
        background-color: #bbb;
    }
</style>
