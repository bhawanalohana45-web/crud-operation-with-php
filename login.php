<?php
include 'db.php';
session_start();

$error_msg = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error_msg = "Please fill in all fields!";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                if ($user['role'] == 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: student_dashboard.php");
                }
                exit();
            } else {
                $error_msg = "Incorrect Password!";
            }
        } else {
            $error_msg = "User does not exist!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Student Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #2b384b;; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .box { background: white; padding: 35px; border-radius: 10px; box-shadow: 0px 4px 20px rgba(0,0,0,0.08); width: 380px; }
        h2 { margin-bottom: 25px; color: #2c3e50; text-align: center; font-size: 28px; }
        input, button { width: 100%; padding: 14px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; outline: none; }
        input:focus { border-color: #3498db; }
        button { background: #3498db; color: white; border: none; font-weight: bold; cursor: pointer; transition: 0.2s; font-size: 16px; margin-top: 15px; }
        button:hover { background: #2980b9; }
        .error { color: #e74c3c; font-size: 13px; text-align: center; margin-bottom: 10px; font-weight: 500; }
        .link { display: block; text-align: center; margin-top: 20px; color: #2ecc71; text-decoration: none; font-size: 14px; font-weight: 500; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="box">
        <h2>User Login</h2>
        
        <?php if(!empty($error_msg)): ?>
            <div class="error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" id="username" placeholder="Username" autocomplete="off" required>
            
            <input type="password" name="password" id="password" placeholder="Password" onfocus="verifyFirstStep();" required>
            
            <button type="submit" name="login">Login</button>
            
            <a href="register.php" class="link">Don't have an account? Register</a>
        </form>
    </div>

    <script>
        var usernameField = document.getElementById('username');
        function verifyFirstStep() {
            var username = usernameField.value.trim();
            if (username.length === 0) {
                alert("Please fill the Username field first!");
                usernameField.focus();
            }
        }
    </script>
</body>
</html>