<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/db.php';

$rows = [];
$error = '';

try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->query("SELECT * FROM users ORDER BY 1 ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif (isset($conn) && $conn instanceof mysqli) {
        $res = $conn->query("SELECT * FROM users ORDER BY 1 ASC");
        while ($res && $row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
    } else {
        $error = 'Database connection not found in db.php.';
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$columns = !empty($rows) ? array_keys($rows[0]) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Users — KrishiLink</title>
  <style>
    body { font-family: Arial, sans-serif; background: #181818; color: #eee; margin: 0; padding: 24px; }
    a { color: #7cc4ff; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; background: #222; }
    th, td { border: 1px solid #444; padding: 8px 10px; text-align: left; font-size: 14px; }
    th { background: #2c2c2c; }
    .err { color: #ff6b6b; margin-top: 12px; }
  </style>
</head>
<body>
  <div><a href="dashboard.php">← Dashboard</a> | <a href="logout.php">Logout</a></div>
  <h1>System Users</h1>
  <?php if ($error): ?>
    <div class="err"><?= htmlspecialchars($error) ?></div>
  <?php elseif (empty($rows)): ?>
    <p>No users found.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <?php foreach ($columns as $col): ?>
            <?php if (stripos($col, 'password') !== false || stripos($col, 'hash') !== false) continue; ?>
            <th><?= htmlspecialchars($col) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($columns as $col): ?>
              <?php if (stripos($col, 'password') !== false || stripos($col, 'hash') !== false) continue; ?>
              <td><?= htmlspecialchars((string)($row[$col] ?? '')) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</body>
</html>