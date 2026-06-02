<?php
session_start();
include 'db.php';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Check credentials against the teachers table
    $query = "SELECT * FROM teachers WHERE username='$username' AND password='$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $row = mysqli_fetch_assoc($result);
        $_SESSION['teacher'] = $row['faculty_name'];
        $_SESSION['teacher_id'] = (int)$row['id'];
        $_SESSION['teacher_username'] = $row['username'];
        $usernameParts = explode('_', (string)$row['username']);
        $_SESSION['teacher_code'] = strtoupper($usernameParts[0]);
        header("Location: dashboard.php"); // Redirect to your main dashboard
        exit();
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Login - YTC</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); width: 100%; max-width: 350px; box-sizing: border-box; text-align: center; border-top: 5px solid #1a73e8; margin: 0 20px; }
        input, select { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #1a73e8; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold; margin-top: 10px; }
        .error { color: #d93025; margin-bottom: 15px; font-size: 0.9em; }
    </style>
</head>
<body>

<div class="login-card">
    <h2 style="color: #202124;">Faculty Login</h2>
    <p style="color: #5f6368; font-size: 0.9em; margin-bottom: 25px;">Yashoda Technical Campus | AI & DS</p>
    
    <?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>
    
    <form method="POST">
        <select name="username" required>
            <option value="" disabled selected>Select Your Profile</option>
            <option value="srn_ytc">Dr. S.R. Nalawade</option>
            <option value="nmp_ytc">Ms. N.M. Pathan</option>
            <option value="tho_ytc">Mrs. H.O. Tapase</option>
            <option value="adt_ytc">Mr. A.D. Thorat</option>
            <option value="pvs_ytc">Ms. P.V. Sonawane</option>
        </select>
        <input type="password" name="password" placeholder="Enter Password" required>
        <button type="submit" name="login">Access Dashboard</button>
    </form>
</div>

</body>
</html>
