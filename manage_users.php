<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role('admin');

$errors  = [];
$success = '';

$roles = ['admin','collection_officer','subsidy_dealer','warehouse_manager',
          'wholesaler','finance_officer','quality_inspector','dispatcher'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* ---------- CREATE USER ---------- */
    if ($action === 'add') {
        $full  = trim($_POST['full_name'] ?? '');
        $uname = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pw    = $_POST['password'] ?? '';
        $role  = $_POST['role'] ?? '';

        if ($full === '')                               $errors[] = "Full name required.";
        if ($uname === '')                              $errors[] = "Username required.";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))$errors[] = "Valid email required.";
        if (strlen($pw) < 6)                            $errors[] = "Password at least 6 chars.";
        if (!in_array($role, $roles, true))             $errors[] = "Invalid role.";

        if (!$errors) {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $stmt = $con->prepare(
                "INSERT INTO app_user (full_name, username, email, password_hash, role, account_status)
                 VALUES (?,?,?,?,?,'active')"
            );
            $stmt->bind_param('sssss', $full, $uname, $email, $hash, $role);
            try {
                $stmt->execute();
                $success = "User '$uname' created.";
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $errors[] = "Duplicate username or email.";
                } else {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
    }

    /* ---------- TOGGLE ACTIVE / INACTIVE ---------- */
    elseif ($action === 'toggle') {
        $id = (int)($_POST['user_id'] ?? 0);

        if ($id === current_user()['user_id']) {
            $errors[] = "You can't deactivate your own account.";
        } elseif ($id > 0) {
            $row = $con->query("SELECT username, account_status FROM app_user WHERE user_id=$id")->fetch_assoc();
            if (!$row) {
                $errors[] = "User #$id not found.";
            } else {
                $con->query(
                    "UPDATE app_user
                     SET account_status = IF(account_status='active','inactive','active')
                     WHERE user_id = $id"
                );
                $newStatus = ($row['account_status'] === 'active') ? 'inactive' : 'active';
                $success = "Account status toggled for {$row['username']} → $newStatus.";
            }
        }
    }
}

$users = $con->query(
    "SELECT user_id, full_name, username, email, role, account_status
     FROM app_user ORDER BY user_id"
);

page_header("Manage Users");
?>

<?php if ($success): ?><p class="ok"><?= htmlspecialchars($success) ?></p><?php endif; ?>
<?php foreach ($errors as $e): ?><p class="err"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

<h3>Add New User</h3>
<form method="post">
  <input type="hidden" name="action" value="add">
  <label>Full Name * <input type="text" name="full_name" required></label>
  <label>Username * <input type="text" name="username" required></label>
  <label>Email * <input type="email" name="email" required></label>
  <label>Password (min 6) * <input type="password" name="password" minlength="6" required></label>
  <label>Role *
    <select name="role" required>
      <?php foreach ($roles as $r): ?>
        <option value="<?= $r ?>"><?= $r ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Create User</button>
</form>

<h3>All Users</h3>
<table>
  <tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
  <?php while ($u = $users->fetch_assoc()): ?>
    <tr>
      <td><?= $u['user_id'] ?></td>
      <td><?= htmlspecialchars($u['full_name']) ?></td>
      <td><?= htmlspecialchars($u['username']) ?></td>
      <td><?= htmlspecialchars($u['email']) ?></td>
      <td><?= $u['role'] ?></td>
      <td><?= $u['account_status'] === 'active' ? '<span class="ok">active</span>' : '<span class="err">inactive</span>' ?></td>
      <td>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
          <button type="submit"><?= $u['account_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
        </form>
      </td>
    </tr>
  <?php endwhile; ?>
</table>

<?php page_footer(); ?>