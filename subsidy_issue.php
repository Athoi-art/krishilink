<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['subsidy_dealer', 'admin']);

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $farmer_id  = (int)($_POST['farmer_id'] ?? 0);
    $quota_id   = (int)($_POST['quota_id'] ?? 0);
    $qty        = (float)($_POST['quantity'] ?? 0);
    $issue_date = $_POST['issue_date'] ?? date('Y-m-d');
    $uid        = current_user()['user_id'];

    if ($farmer_id <= 0) $errors[] = "Select a farmer.";
    if ($quota_id <= 0)  $errors[] = "Select a quota.";
    if ($qty <= 0)       $errors[] = "Quantity must be > 0.";

    if (!$errors) {
        // Next issue_no = max(issue_no) + 1 for (farmer, quota)
        $stmt = $con->prepare(
            "SELECT COALESCE(MAX(issue_no),0)+1 AS n
             FROM subsidy_issue WHERE farmer_id=? AND quota_id=?"
        );
        $stmt->bind_param('ii', $farmer_id, $quota_id);
        $stmt->execute();
        $issue_no = (int)$stmt->get_result()->fetch_assoc()['n'];

        $stmt = $con->prepare(
            "INSERT INTO subsidy_issue (farmer_id, quota_id, issue_no, issue_date, quantity, issued_by)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param('iissdi', $farmer_id, $quota_id, $issue_no, $issue_date, $qty, $uid);

        try {
            if ($stmt->execute()) {
                $con->query(
                    "INSERT INTO audit_log (user_id, farmer_id, entity_name, action_type, new_value)
                     VALUES ($uid, $farmer_id, 'subsidy_issue', 'INSERT',
                             'Qty $qty issued (quota $quota_id, #$issue_no)')"
                );
                $success = "Subsidy issued (issue #$issue_no).";
            }
        } catch (mysqli_sql_exception $e) {
            // Trigger SIGNAL SQLSTATE '45000' → errno 1644
            if ($e->getCode() == 1644 || strpos($e->getMessage(), 'Subsidy quota exceeded') !== false) {
                $errors[] = "❌ Subsidy quota exceeded! Remaining quota is insufficient for this issue.";
            } else {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Dropdown data
$farmers = $con->query(
    "SELECT DISTINCT f.farmer_id, f.name
     FROM farmer f JOIN subsidy_quota q ON q.farmer_id = f.farmer_id
     ORDER BY f.name"
);
$quotas = $con->query(
    "SELECT q.farmer_id, q.quota_id, q.item_type, q.season, q.quota_quantity,
            COALESCE(v.remaining_quota, q.quota_quantity) AS remaining
     FROM subsidy_quota q
     LEFT JOIN v_remaining_quota v ON v.farmer_id=q.farmer_id AND v.quota_id=q.quota_id
     ORDER BY q.farmer_id, q.quota_id"
);

// Build a list for JS to filter
$quota_json = [];
while ($q = $quotas->fetch_assoc()) {
    $quota_json[] = [
        'farmer_id' => (int)$q['farmer_id'],
        'quota_id'  => (int)$q['quota_id'],
        'label'     => "#{$q['quota_id']} — {$q['item_type']} ({$q['season']}) — remaining {$q['remaining']}",
    ];
}

page_header("Issue Subsidy");
?>

<?php if ($success): ?><p class="ok"><?= htmlspecialchars($success) ?></p><?php endif; ?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= htmlspecialchars($e) ?></p>
<?php endforeach; ?>

<form method="post">
  <label>Farmer *
    <select name="farmer_id" id="farmer_id" required>
      <option value="">— Select —</option>
      <?php while ($f = $farmers->fetch_assoc()): ?>
        <option value="<?= $f['farmer_id'] ?>" <?= (isset($_POST['farmer_id']) && $_POST['farmer_id'] == $f['farmer_id']) ? 'selected' : '' ?>>
          #<?= $f['farmer_id'] ?> — <?= htmlspecialchars($f['name']) ?>
        </option>
      <?php endwhile; ?>
    </select>
  </label>

  <label>Quota *
    <select name="quota_id" id="quota_id" required>
      <option value="">— Select farmer first —</option>
    </select>
  </label>

  <label>Issue Date *
    <input type="date" name="issue_date" required value="<?= htmlspecialchars($_POST['issue_date'] ?? date('Y-m-d')) ?>">
  </label>

  <label>Quantity *
    <input type="number" step="0.01" min="0.01" name="quantity" required value="<?= htmlspecialchars($_POST['quantity'] ?? '') ?>">
  </label>

  <button type="submit">Issue</button>
  <a href="subsidy_quotas.php" style="margin-left:12px;">View Quotas</a>
</form>

<script>
const quotas = <?= json_encode($quota_json) ?>;
const farmerSel = document.getElementById('farmer_id');
const quotaSel  = document.getElementById('quota_id');

function refreshQuotas(keepValue) {
    const fid = farmerSel.value;
    quotaSel.innerHTML = '<option value="">— Select —</option>';
    quotas.filter(q => q.farmer_id == fid)
          .forEach(q => {
              const opt = document.createElement('option');
              opt.value = q.quota_id;
              opt.textContent = q.label;
              if (keepValue && q.quota_id == keepValue) opt.selected = true;
              quotaSel.appendChild(opt);
          });
}

farmerSel.addEventListener('change', () => refreshQuotas());
refreshQuotas(<?= (int)($_POST['quota_id'] ?? 0) ?>);
</script>

<?php page_footer(); ?>