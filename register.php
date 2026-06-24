<?php
include 'db.php';
session_start();

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $password_regex = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/";

    if (empty($username) || empty($password)) {
        echo "<script>alert('Error: All fields are required!'); window.history.back();</script>";
        exit();
    } elseif (!preg_match($password_regex, $password)) {
        echo "<script>alert('Error: Password requirements not met!'); window.history.back();</script>";
        exit();
    } else {
        $check_user = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_user->bind_param("s", $username);
        $check_user->execute();
        $result = $check_user->get_result();

        if ($result->num_rows > 0) {
            echo "<script>alert('Error: Username already taken!'); window.history.back();</script>";
            exit();
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashed_password, $role);
            
            if ($stmt->execute()) {
                if ($role == 'student') {
                    $conn->query("INSERT INTO student_records (student_name, attendance_status, fee_status, amount_paid) VALUES ('$username', 'Not Marked', 'Unpaid', 0.00)");
                }
                echo "<script>alert('Registration Successful!'); window.location.href='login.php';</script>";
                exit();
            } else {
                echo "<script>alert('Database Error: Registration failed.'); window.history.back();</script>";
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Student Management</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #2b384b; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .box { background: white; padding: 35px; border-radius: 10px; box-shadow: 0px 4px 20px rgba(0,0,0,0.08); width: 380px; position: relative; }
        h2 { margin-bottom: 15px; color: #2c3e50; text-align: center; }
        input, select, button { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; outline: none; }
        input:focus, select:focus { border-color: #2ecc71; }
        button { background: #2ecc71; color: white; border: none; font-weight: bold; cursor: pointer; transition: 0.2s; }
        button:hover { background: #27ae60; }
        .link { display: block; text-align: center; margin-top: 15px; color: #3498db; text-decoration: none; font-size: 14px; }
        
        .password-popup {
            display: none;
            position: absolute;
            background: #2c3e50;
            color: white;
            padding: 10px 15px;
            border-radius: 6px;
            box-shadow: 0px 4px 12px rgba(0,0,0,0.15);
            width: 320px;
            left: 400px;
            top: 32%;
            font-size: 13px;
            z-index: 100;
            line-height: 1.4;
        }
        .password-popup::after {
            content: "";
            position: absolute;
            top: 50%;
            right: 100%;
            margin-top: -6px;
            border-width: 6px;
            border-style: solid;
            border-color: transparent #2c3e50 transparent transparent;
        }
        .weak-text { color: #ff7675; }
        .perfect-text { color: #2ecc71; font-weight: bold; }
    </style>
</head>
<body>

    <div class="box">
        <h2>Create Account</h2>

        <form method="POST">
            <input type="text" name="username" id="username" placeholder="Choose Username" autocomplete="off" required>
            
            <input type="password" name="password" id="password" placeholder="Choose Password" required>

            <select name="role" id="role">
                <option value="student">Student</option>
                <option value="admin">Teacher / Admin</option>
            </select>

            <button type="submit" name="register">Register</button>
            <a href="login.php" class="link">Already have an account? Login</a>
        </form>

        <div id="messageBox" class="password-popup">
            <span id="popup-text" class="weak-text">Password requires 8+ characters, capital letters, numbers, and a symbol (@$!%*?&).</span>
        </div>
    </div>

    <script>
        var usernameField = document.getElementById('username');
        var passwordField = document.getElementById('password');
        var messageBox = document.getElementById('messageBox');
        var popupText = document.getElementById('popup-text');

        // Username Check on focus
        passwordField.addEventListener('focus', function() {
            var username = usernameField.value.trim();
            if (username.length === 0) {
                alert("Pehle Username wala column fill karein!");
                usernameField.focus();
            } else {
                messageBox.style.display = "block";
            }
        });

      
        passwordField.addEventListener('blur', function() {
            messageBox.style.display = "none";
        });

    
        passwordField.addEventListener('keyup', function() {
            var val = passwordField.value;
            
            var hasUpper = /[A-Z]/.test(val);
            var hasLower = /[a-z]/.test(val);
            var hasDigit = /\d/.test(val);
            var hasSpecial = /[@$!%*?&]/.test(val);
            var isLongEnough = val.length >= 8;

            if (isLongEnough && hasUpper && hasLower && hasDigit && hasSpecial) {
                messageBox.style.borderColor = "#2ecc71";
                popupText.className = "perfect-text";
                popupText.innerHTML = "✔ Password looks perfect!";
            } else {
                popupText.className = "weak-text";
                
    
                if (!isLongEnough) {
                    popupText.innerHTML = "Needs to be at least 8 characters long.";
                } else if (!hasUpper || !hasLower) {
                    popupText.innerHTML = "Mix in both Uppercase and Lowercase letters.";
                } else if (!hasDigit) {
                    popupText.innerHTML = "Add at least one number (0-9).";
                } else if (!hasSpecial) {
                    popupText.innerHTML = "Include a special character like @, $, !, %, *.";
                }
            }
        });
    </script>
</body>
</html>