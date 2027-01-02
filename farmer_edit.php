<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['collection_officer', 'admin']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { die("Invalid farmer id."); }

$errors = [];

// Load current row
$stmt = $con->prepare("SELECT * FROM farmer WHERE farmer_id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$f = $stmt->get_result()->fetch_assoc();
if (!$f) { die("Farmer not found."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $nid      = trim($_POST['nid'] ?? '');
    $land     = (float)($_POST['land_area'] ?? 0);
    $card     = trim($_POST['subsidy_card_no'] ?? '');
    $upazila  = trim($_POST['upazila'] ?? '');
    $district = (int)($_POST['district_id'] ?? 0);

    if ($name === '')                          $errors[] = "Name is required.";
    if (!preg_match('/^01[0-9]{9}$/', $phone)) $errors[] = "Phone invalid.";
    if ($nid === '')                           $errors[] = "NID is required.";
    if ($land <= 0)                            $errors[] = "Land area must be > 0.";
    if ($upazila === '')                       $errors[] = "Upazila is required.";
    if ($district <= 0)                        $errors[] = "Select district.";

    // Uniqueness (excluding self)
    if (!$errors) {
        $stmt = $con->prepare("SELECT 1 FROM farmer WHERE NID = ? AND farmer_id <> ?");
        $stmt->bind_param('si', $nid, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) $errors[] = "NID '{$nid}' already used by another farmer.";

        if ($card !== '') {
            $stmt = $con->prepare("SELECT 1 FROM farmer WHERE subsidy_card_no = ? AND farmer_id <> ?");
            $stmt->bind_param('si', $card, $id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) $errors[] = "Subsidy card '{$card}' already used.";
        }
    }

    if (!$errors) {
        $cardVal = $card !== '' ? $card : null;
        $stmt = $con->prepare(
            "UPDATE farmer
             SET name=?, phone=?, NID=?, land_area=?, subsidy_card_no=?, upazila=?, district_id=?
             WHERE farmer_id=?"
        );
        $stmt->bind_param('sssdssii', $name, $phone, $nid, $land, $cardVal, $upazila, $district, $id);

        try {
            if ($stmt->execute()) {
                $uid = current_user()['user_id'];
                $con->query(
                    "INSERT INTO audit_log (user_id, farmer_id, entity_name, action_type, new_value)
                     VALUES ($uid, $id, 'farmer', 'UPDATE', 'Updated farmer record')"
                );
                header("Location: farmers.php?updated=$id");
                exit;
            }
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

$districts = $con->query("SELECT district_id, district_name FROM district ORDER BY district_name");

// Merge POST values over DB values for redisplay
$vals = [
    'name'             => $_POST['name']             ?? $f['name'],
    'phone'            => $_POST['phone']            ?? $f['phone'],
    'nid'              => $_POST['nid']              ?? $f['NID'],
    'land_area'        => $_POST['land_area']        ?? $f['land_area'],
    'subsidy_card_no'  => $_POST['subsidy_card_no']  ?? $f['subsidy_card_no'] ?? '',
    'upazila'          => $_POST['upazila']          ?? $f['upazila'],
    'district_id'      => $_POST['district_id']      ?? $f['district_id'],
];

page_header("Edit Farmer #$id");
?>

<?php foreach ($errors as $e): ?>
  <p class="err"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="post">
  <label>Name * <input type="text" name="name" required value="<?= htmlspecialchars($vals['name']) ?>"></label>
  <label>Phone * <input type="text" name="phone" pattern="01[0-9]{9}" required value="<?= htmlspecialchars($vals['phone']) ?>"></label>
  <label>NID * <input type="text" name="nid" required value="<?= htmlspecialchars($vals['nid']) ?>"></label>
  <label>Land Area (acre) * <input type="number" step="0.01" min="0.01" name="land_area" required value="<?= htmlspecialchars($vals['land_area']) ?>"></label>
  <label>Subsidy Card No <input type="text" name="subsidy_card_no" value="<?= htmlspecialchars($vals['subsidy_card_no']) ?>"></label>
  <label>Upazila * <input type="text" name="upazila" required value="<?= htmlspecialchars($vals['upazila']) ?>"></label>
  <label>District *
    <select name="district_id" required>
      <?php while ($d = $districts->fetch_assoc()): ?>
        <option value="<?= $d['district_id'] ?>" <?= $vals['district_id'] == $d['district_id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($d['district_name']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </label>
  <button type="submit">Save Changes</button>
  <a href="farmers.php" style="margin-left:12px;">Cancel</a>
</form>

<?php page_footer(); ?>
