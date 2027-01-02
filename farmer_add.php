<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['collection_officer', 'admin']);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $nid      = trim($_POST['nid'] ?? '');
    $land     = (float)($_POST['land_area'] ?? 0);
    $card     = trim($_POST['subsidy_card_no'] ?? '');
    $upazila  = trim($_POST['upazila'] ?? '');
    $district = (int)($_POST['district_id'] ?? 0);

    if ($name === '')                                   $errors[] = "Name is required.";
    if (!preg_match('/^01[0-9]{9}$/', $phone))          $errors[] = "Phone must be 11 digits (01XXXXXXXXX).";
    if ($nid === '')                                    $errors[] = "NID is required.";
    if ($land <= 0)                                     $errors[] = "Land area must be > 0.";
    if ($upazila === '')                                $errors[] = "Upazila is required.";
    if ($district <= 0)                                 $errors[] = "Select a district.";

    // Uniqueness checks (matches DB UNIQUE constraints)
    if (!$errors) {
        $stmt = $con->prepare("SELECT 1 FROM farmer WHERE NID = ?");
        $stmt->bind_param('s', $nid);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = "NID '{$nid}' is already registered.";

        if ($card !== '') {
            $stmt = $con->prepare("SELECT 1 FROM farmer WHERE subsidy_card_no = ?");
            $stmt->bind_param('s', $card);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) $errors[] = "Subsidy card '{$card}' already used.";
        }
    }

    if (!$errors) {
        $cardVal = $card !== '' ? $card : null;
        $stmt = $con->prepare(
            "INSERT INTO farmer (name, phone, NID, land_area, subsidy_card_no, upazila, district_id)
             VALUES (?,?,?,?,?,?,?)"
        );
        $stmt->bind_param('sssdssi', $name, $phone, $nid, $land, $cardVal, $upazila, $district);

        try {
            if ($stmt->execute()) {
                $newId = $con->insert_id;
                $uid   = current_user()['user_id'];
                $con->query(
                    "INSERT INTO audit_log (user_id, farmer_id, entity_name, action_type, new_value)
                     VALUES ($uid, $newId, 'farmer', 'INSERT', 'Registered: $name')"
                );
                header("Location: farmers.php?added=$newId");
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $errors[] = "Duplicate NID or Subsidy Card.";
            } else {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

$districts = $con->query("SELECT district_id, district_name FROM district ORDER BY district_name");

page_header("Register Farmer");
?>

<?php foreach ($errors as $e): ?>
  <p class="err"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="post">
  <label>Name *
    <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
  </label>
  <label>Phone (01XXXXXXXXX) *
    <input type="text" name="phone" pattern="01[0-9]{9}" required
           value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
  </label>
  <label>NID *
    <input type="text" name="nid" required value="<?= htmlspecialchars($_POST['nid'] ?? '') ?>">
  </label>
  <label>Land Area (acre) *
    <input type="number" step="0.01" min="0.01" name="land_area" required
           value="<?= htmlspecialchars($_POST['land_area'] ?? '') ?>">
  </label>
  <label>Subsidy Card No (optional)
    <input type="text" name="subsidy_card_no"
           value="<?= htmlspecialchars($_POST['subsidy_card_no'] ?? '') ?>">
  </label>
  <label>Upazila *
    <input type="text" name="upazila" required value="<?= htmlspecialchars($_POST['upazila'] ?? '') ?>">
  </label>
  <label>District *
    <select name="district_id" required>
      <option value="">— Select —</option>
      <?php while ($d = $districts->fetch_assoc()): ?>
        <option value="<?= $d['district_id'] ?>"
          <?= (isset($_POST['district_id']) && $_POST['district_id'] == $d['district_id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($d['district_name']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </label>
  <button type="submit">Register Farmer</button>
  <a href="farmers.php" style="margin-left:12px;">Cancel</a>
</form>

<?php page_footer(); ?>
