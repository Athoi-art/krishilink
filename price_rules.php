<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_login();

$u        = current_user();
$is_admin = $u['role'] === 'admin';
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin']);
    $crop     = (int)($_POST['crop_id'] ?? 0);
    $district = (int)($_POST['district_id'] ?? 0);
    $price    = form_number($_POST['ceiling_price'] ?? '');
    $from     = $_POST['effective_from'] ?? '';
    $date     = is_string($from) ? DateTime::createFromFormat('!Y-m-d', $from) : false;

    if (!one_row($con, "SELECT 1 FROM crop WHERE crop_id = ?", [$crop]))             $errors[] = "Select a crop.";
    if (!one_row($con, "SELECT 1 FROM district WHERE district_id = ?", [$district])) $errors[] = "Select a district.";
    if ($price <= 0)                                                                 $errors[] = "Ceiling price must be a number above 0.";
    if (!$date || $date->format('Y-m-d') !== $from)                                  $errors[] = "Enter a valid start date.";

    if (!$errors) {
        try {
            $id = save_price_rule($con, $u['user_id'], $crop, $district, $price, $from);
            header("Location: price_rules.php?saved=$id");
            exit;
        } catch (RuleError | mysqli_sql_exception $e) {
            $errors[] = error_text($e);
        }
    }
}

$rules = all_rows($con,
    "SELECT p.rate_id, p.crop_id, p.district_id, c.crop_name, d.district_name,
            p.ceiling_price, p.effective_from, p.effective_to,
            p.effective_from > CURDATE() AS is_future
     FROM price_rule p
     JOIN crop c ON c.crop_id = p.crop_id
     JOIN district d ON d.district_id = p.district_id
     ORDER BY c.crop_name, d.district_name, p.effective_from");
$today     = one_row($con, "SELECT CURDATE() AS d")['d'];
$crops     = all_rows($con, "SELECT crop_id, crop_name FROM crop ORDER BY crop_name");
$districts = all_rows($con, "SELECT district_id, district_name FROM district ORDER BY district_name");

page_header("Price Rules");
member2_styles();
?>
<?php if (isset($_GET['saved'])): ?>
  <p class="ok">Price rule #<?= (int)$_GET['saved'] ?> saved.</p>
<?php endif; ?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= h($e) ?></p>
<?php endforeach; ?>

<p>The highlighted rule is the one in force today. An order cannot use a price above it.</p>

<div class="scroll">
<table>
  <tr><th>ID</th><th>Crop</th><th>District</th><th class="num">Ceiling price (per kg)</th><th>From</th><th>To</th><th>State</th></tr>
  <?php foreach ($rules as $r):
      // Same rule that place_order() uses, so the highlight always matches the price check.
      $active = (active_rule($con, $r['crop_id'], $r['district_id'])['rate_id'] ?? 0) == $r['rate_id'];
      $state  = $active ? 'Active' : ($r['is_future'] ? 'Starts later' : 'Closed'); ?>
    <tr class="<?= $active ? 'active' : '' ?>">
      <td><?= $r['rate_id'] ?></td>
      <td><?= h($r['crop_name']) ?></td>
      <td><?= h($r['district_name']) ?></td>
      <td class="num"><?= taka($r['ceiling_price']) ?></td>
      <td><?= h($r['effective_from']) ?></td>
      <td><?= h($r['effective_to'] ?? '—') ?></td>
      <td><?= $state ?></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php if ($is_admin): ?>
<h3>Set a new ceiling price</h3>
<form method="post">
  <label>Crop *
    <select name="crop_id" required>
      <option value="">— Select —</option>
      <?php foreach ($crops as $c): ?>
        <option value="<?= $c['crop_id'] ?>" <?= ($_POST['crop_id'] ?? '') == $c['crop_id'] ? 'selected' : '' ?>><?= h($c['crop_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>District *
    <select name="district_id" required>
      <option value="">— Select —</option>
      <?php foreach ($districts as $d): ?>
        <option value="<?= $d['district_id'] ?>" <?= ($_POST['district_id'] ?? '') == $d['district_id'] ? 'selected' : '' ?>><?= h($d['district_name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Ceiling price (৳ per kg) *
    <input type="number" step="0.01" min="0.01" name="ceiling_price" required value="<?= h($_POST['ceiling_price'] ?? '') ?>">
  </label>
  <label>Start date *
    <input type="date" name="effective_from" required value="<?= h($_POST['effective_from'] ?? $today) ?>">
  </label>
  <button type="submit">Save Price Rule</button>
</form>
<?php endif; ?>

<?php page_footer(); ?>
