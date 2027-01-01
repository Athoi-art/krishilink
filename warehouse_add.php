<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role(['admin', 'warehouse_manager']);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $type     = $_POST['warehouse_type'] ?? '';
    $capacity = form_number($_POST['capacity'] ?? '', 9999999999.99);
    $district = (int)($_POST['district_id'] ?? 0);

    if ($name === '' || strlen($name) > 100)            $errors[] = "Name is required (up to 100 characters).";
    if (!in_array($type, ['regular', 'cold'], true))    $errors[] = "Select a warehouse type.";
    if ($capacity <= 0)                                 $errors[] = "Capacity must be a number above 0.";
    if (!one_row($con, "SELECT 1 FROM district WHERE district_id = ?", [$district])) $errors[] = "Select a district.";

    if (!$errors) {
        try {
            $id = in_transaction($con, function () use ($con, $name, $capacity, $type, $district) {
                run_sql($con, "INSERT INTO warehouse (name, capacity, warehouse_type, district_id) VALUES (?,?,?,?)",
                        [$name, $capacity, $type, $district]);
                $id = $con->insert_id;
                audit_entry($con, current_user()['user_id'], 'warehouse', 'INSERT',
                            "Warehouse #$id: $name, $type, " . kg($capacity));
                return $id;
            });
            header("Location: warehouses.php?added=$id");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = error_text($e);
        }
    }
}

$districts = all_rows($con, "SELECT district_id, district_name FROM district ORDER BY district_name");

page_header("Add Warehouse");
?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
  <label>Name *
    <input type="text" name="name" maxlength="100" required value="<?= h($_POST['name'] ?? '') ?>">
  </label>
  <label>Type *
    <select name="warehouse_type" required>
      <option value="regular" <?= ($_POST['warehouse_type'] ?? '') === 'regular' ? 'selected' : '' ?>>Regular</option>
      <option value="cold" <?= ($_POST['warehouse_type'] ?? '') === 'cold' ? 'selected' : '' ?>>Cold</option>
    </select>
  </label>
  <label>Capacity (kg) *
    <input type="number" step="0.01" min="0.01" name="capacity" required value="<?= h($_POST['capacity'] ?? '') ?>">
  </label>
  <label>District *
    <select name="district_id" required>
      <option value="">— Select —</option>
      <?php foreach ($districts as $d): ?>
        <option value="<?= $d['district_id'] ?>" <?= ($_POST['district_id'] ?? '') == $d['district_id'] ? 'selected' : '' ?>>
          <?= h($d['district_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit">Add Warehouse</button>
  <a href="warehouses.php" style="margin-left:12px;">Cancel</a>
</form>

<?php page_footer(); ?>
