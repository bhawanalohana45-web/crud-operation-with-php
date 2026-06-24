<?php
include 'db.php';
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$msg = "";
$msg_type = "";


if (isset($_POST['save_record'])) {
    $name = trim($_POST['student_name']);
    $attendance = $_POST['attendance_status'];
    $fee = $_POST['fee_status'];
    
    if ($fee === "Unpaid") {
        $amount = 0.00;
    } else {
        $amount = !empty($_POST['amount_paid']) ? floatval($_POST['amount_paid']) : 0.00;
    }

    if (empty($attendance) || empty($fee)) {
        $msg = "Please explicitly select both Attendance and Fee Status options.";
        $msg_type = "error";
    } else {
        // CONDITION: Verification check if the student actually exists in the registration database
        $user_verify = $conn->prepare("SELECT id FROM users WHERE username = ? AND role = 'student'");
        $user_verify->bind_param("s", $name);
        $user_verify->execute();
        $user_res = $user_verify->get_result();

        if ($user_res->num_rows === 0) {
            // Block insertion if registration trace doesn't exist
            $msg = "Cannot add/update record! The student '$name' has not registered an account yet.";
            $msg_type = "error";
        } else {
            // Process record update or insertion securely
            $check = $conn->prepare("SELECT id FROM student_records WHERE student_name = ?");
            $check->bind_param("s", $name);
            $check->execute();
            $res = $check->get_result();

            if ($res->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE student_records SET attendance_status = ?, fee_status = ?, amount_paid = ? WHERE student_name = ?");
                $stmt->bind_param("ssss", $attendance, $fee, $amount, $name);
            } else {
                $stmt = $conn->prepare("INSERT INTO student_records (student_name, attendance_status, fee_status, amount_paid) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $name, $attendance, $fee, $amount);
            }

            if ($stmt->execute()) {
                $msg = "Data saved successfully for student '$name'.";
                $msg_type = "success";
            } else {
                $msg = "Database writing execution error.";
                $msg_type = "error";
            }
        }
    }
}

// Inline Row Deletion Block
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM student_records WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit();
}

$records = $conn->query("SELECT * FROM student_records");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #f8f9fa; padding: 30px; color: #333; }
        .container { max-width: 1100px; margin: auto; }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .logout { background: #e74c3c; color: white; padding: 10px 18px; text-decoration: none; border-radius: 5px; font-weight: bold; transition: 0.2s; }
        .logout:hover { background: #c0392b; }
        
        .form-section { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .form-section h3 { margin-bottom: 15px; color: #34495e; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; align-items: center; }
        
        input, select { padding: 10px; border: 1px solid #ccc; border-radius: 5px; width: 100%; font-size: 14px; outline: none; }
        input:focus, select:focus { border-color: #3498db; }
        input:read-only { background-color: #e9ecef; color: #6c757d; cursor: not-allowed; }
        
        .status-msg { padding: 12px; margin-bottom: 20px; border-radius: 5px; font-weight: 500; font-size: 14px; text-align: center; }
        .status-msg.error { background: #fdf2f2; color: #c0392b; border: 1px solid #f5c6cb; }
        .status-msg.success { background: #e8f8f5; color: #27ae60; border: 1px solid #c3e6cb; }

        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        th, td { padding: 14px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #34495e; color: white; font-weight: 600; }
        tr:hover { background: #fdfdfd; }
        
        .btn { padding: 10px 20px; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block; text-align: center; }
        .btn-add { background: #3498db; width: 100%; }
        .btn-add:hover { background: #2980b9; }
        .btn-del { background: #e74c3c; padding: 6px 12px; font-size: 13px; }
        .btn-del:hover { background: #c0392b; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-present { background: #d4edda; color: #155724; }
        .badge-absent { background: #f8d7da; color: #721c24; }
        .badge-marked { background: #e8f4f8; color: #2980b9; }
        .badge-paid { background: #e2f0d9; color: #385723; }
        .badge-unpaid { background: #fff2cc; color: #7f6000; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div>
            <h2>Teacher Panel</h2>
            <p style="font-size: 14px; color: #bdc3c7;">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>! (Verified Registration Mode)</p>
        </div>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="status-msg <?php echo $msg_type; ?>">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <div class="form-section">
        <h3>Add or Update Records</h3>
        <form method="POST">
            <div class="form-grid">
                <input type="text" name="student_name" placeholder="Enter Student Name" required>
                
                <select name="attendance_status" required>
                    <option value="" disabled selected hidden>Attendance</option>
                    <option value="Present">Present</option>
                    <option value="Absent">Absent</option>
                    <option value="Not Marked">Not Marked</option>
                </select>
                
                <select name="fee_status" id="fee_status" required>
                    <option value="" disabled selected hidden>Fee Status</option>
                    <option value="Paid">Paid</option>
                    <option value="Unpaid">Unpaid</option>
                </select>
                
                <input type="number" name="amount_paid" id="amount_paid" placeholder="Amount (Rs.)" step="0.01">
                <button type="submit" name="save_record" class="btn btn-add">Save Data</button>
            </div>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Attendance</th>
                <th>Fee Status</th>
                <th>Amount Paid</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $records->fetch_assoc()): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($row['student_name']); ?></strong></td>
                <td>
                    <?php 
                        $class = 'badge-marked';
                        if($row['attendance_status'] == 'Present') $class = 'badge-present';
                        if($row['attendance_status'] == 'Absent') $class = 'badge-absent';
                    ?>
                    <span class="badge <?php echo $class; ?>">
                        <?php echo htmlspecialchars($row['attendance_status']); ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?php echo ($row['fee_status'] == 'Paid') ? 'badge-paid' : 'badge-unpaid'; ?>">
                        <?php echo htmlspecialchars($row['fee_status']); ?>
                    </span>
                </td>
                <td>Rs. <?php echo number_format($row['amount_paid'], 2); ?></td>
                <td>
                    <a href="admin_dashboard.php?delete=<?php echo $row['id']; ?>" class="btn btn-del" onclick="return confirm('Are you sure you want to drop this entry?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
    const feeStatusDropdown = document.getElementById('fee_status');
    const amountPaidInput = document.getElementById('amount_paid');

    feeStatusDropdown.addEventListener('change', function() {
        if (this.value === 'Unpaid') {
            amountPaidInput.value = '0.00';
            amountPaidInput.readOnly = true;
        } else {
            amountPaidInput.readOnly = false;
            if(amountPaidInput.value === '0.00' || amountPaidInput.value === '0') {
                amountPaidInput.value = '';
            }
        }
    });
</script>

</body>
</html>