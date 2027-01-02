<?php
require_once 'db_connect.php';
require_once 'auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $con->prepare(
        "SELECT user_id, full_name, username, role, password_hash, account_status
         FROM app_user WHERE username = ? LIMIT 1"
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        $error = "Incorrect username or password.";
    } elseif ($row['account_status'] !== 'active') {
        $error = "Account is inactive. Contact administrator.";
    } elseif (!password_verify($password, $row['password_hash'])) {
        $error = "Incorrect username or password.";
    } else {
        $_SESSION['user_id']   = $row['user_id'];
        $_SESSION['username']  = $row['username'];
        $_SESSION['full_name'] = $row['full_name'];
        $_SESSION['role']      = $row['role'];
        header("Location: dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>KrishiLink — Login</title>
  <style>
    body { font-family: Arial; background: #2e7d32; color: #fff;
           display: flex; justify-content: center; align-items: center;
           height: 100vh; margin: 0; }
    .box { background: #fff; color: #222; padding: 30px;
           border-radius: 8px; width: 340px; }
    h1 { color: #2e7d32; margin: 0 0 16px; text-align: center; }
    label { display: block; margin: 10px 0; }
    input { width: 100%; padding: 6px; box-sizing: border-box; }
    button { width: 100%; padding: 8px; background: #2e7d32;
             color: #fff; border: none; cursor: pointer; margin-top: 10px; }
    .err { color: #c62828; margin-top: 8px; }
  </style>
</head>
<body>
  <form class="box" method="post">
    <h1>KrishiLink</h1>
    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <label>Username <input type="text" name="username" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button type="submit">Sign In</button>
  </form>
</body>
</html>
