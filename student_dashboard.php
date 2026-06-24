
<?php
include 'db.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit();
}

$current_student = $_SESSION['username'];

$stmt = $conn->prepare("SELECT * FROM student_records WHERE student_name = ?");
$stmt->bind_param("s", $current_student);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background: #2b384b; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 480px; }
        h2 { color: #2c3e50; font-size: 26px; margin-bottom: 5px; text-align: center; }
        .welcome-text { color: #7f8c8d; text-align: center; margin-bottom: 25px; font-size: 15px; }
        hr { border: 0; height: 1px; background: #eee; margin-bottom: 25px; }
        
        .status-box { padding: 18px; margin: 15px 0; border-radius: 8px; font-size: 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        .attendance { background: #e8f4f8; color: #2980b9; border-left: 5px solid #3498db; }
        .paid { background: #e8f8f5; color: #27ae60; border-left: 5px solid #2ecc71; }
        .unpaid { background: #fdf2f2; color: #c0392b; border-left: 5px solid #e74c3c; }
        
        .logout { display: block; text-align: center; margin-top: 30px; color: #95a5a6; text-decoration: none; font-weight: 600; font-size: 14px; transition: 0.2s; }
        .logout:hover { color: #c0392b; }
        .no-data { text-align: center; color: #e67e22; font-weight: bold; padding: 20px; background: #fff5e6; border-radius: 6px; }
    </style>
</head>
<body>

    <div class="card">
        <h2>Student Portal</h2>
        <p class="welcome-text">Welcome back, <strong><?php echo htmlspecialchars($current_student); ?></strong>!</p>
        <hr>

        <?php if($record): ?>
            <div class="status-box attendance">
                <span>Today's Attendance:</span>
                <strong><?php echo $record['attendance_status']; ?></strong>
            </div>

            <div class="status-box <?php echo ($record['fee_status'] == 'Paid') ? 'paid' : 'unpaid'; ?>">
                <div>
                    <span>Fees Status: <strong><?php echo $record['fee_status']; ?></strong></span>
                    <br>
                    <small style="font-size: 12px; opacity: 0.8;">Paid Amount: Rs. <?php echo number_format($record['amount_paid'], 2); ?></small>
                </div>
                <strong style="font-size: 20px;">✔</strong>
            </div>
        <?php else: ?>
            <div class="no-data">
                Pending! Teacher has not updated your data yet.
            </div>
        <?php endif; ?>

        <a href="logout.php" class="logout">Logout Account</a>
    </div>

</body>
</html>