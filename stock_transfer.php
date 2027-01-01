<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role(['admin', 'warehouse_manager']);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from = (int)($_POST['from_warehouse_id'] ?? 0);
    $lot  = (int)($_POST['lot_id'] ?? 0);
    $to   = (int)($_POST['to_warehouse_id'] ?? 0);
    $qty  = form_number($_POST['quantity'] ?? '');

    if ($from <= 0) $errors[] = "Select the source warehouse.";
    if ($lot <= 0)  $errors[] = "Select a lot.";
    if ($to <= 0)   $errors[] = "Select the target warehouse.";
    if ($qty <= 0)  $errors[] = "Quantity must be a number above 0.";

    if (!$errors) {
        try {
            transfer_stock($con, current_user()['user_id'], $lot, $from, $to, $qty);
            header("Location: transfer_list.php?done=1");
            exit;
        } catch (RuleError | mysqli_sql_exception $e) {
            $errors[] = error_text($e);
        }
    }
}

$warehouses = warehouses_with_stock($con);
$stock = all_rows($con,
    "SELECT s.warehouse_id, s.lot_id, s.quantity, c.crop_name, " . GRADE_SQL . " AS grade
     FROM stored_at s
     JOIN lot l ON l.lot_id = s.lot_id
     JOIN crop c ON c.crop_id = l.crop_id
     WHERE s.quantity > 0
     ORDER BY l.intake_date, s.lot_id");

// List for JS to filter by source warehouse
$stock_json = [];
foreach ($stock as $s) {
    $stock_json[] = [
        'warehouse_id' => (int)$s['warehouse_id'],
        'lot_id'       => (int)$s['lot_id'],
        'quantity'     => (float)$s['quantity'],
        'label'        => "Lot #{$s['lot_id']} — {$s['crop_name']}, grade {$s['grade']} — " . kg($s['quantity']),
    ];
}

page_header("Transfer Stock");
member2_styles();
?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
  <label>From warehouse *
    <select name="from_warehouse_id" id="from" required>
      <option value="">— Select —</option>
      <?php foreach ($warehouses as $w): if ($w['used_qty'] <= 0) continue; ?>
        <option value="<?= $w['warehouse_id'] ?>" <?= ($_POST['from_warehouse_id'] ?? '') == $w['warehouse_id'] ? 'selected' : '' ?>>
          <?= h($w['name']) ?> (<?= kg($w['used_qty']) ?> in stock)
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Lot *
    <select name="lot_id" id="lot" required>
      <option value="">— Select source first —</option>
    </select>
  </label>
  <label>To warehouse *
    <select name="to_warehouse_id" id="to" required>
      <option value="">— Select —</option>
      <?php foreach ($warehouses as $w): ?>
        <option value="<?= $w['warehouse_id'] ?>" <?= ($_POST['to_warehouse_id'] ?? '') == $w['warehouse_id'] ? 'selected' : '' ?>>
          <?= h($w['name']) ?> (<?= h($w['warehouse_type']) ?>, <?= kg($w['capacity'] - $w['used_qty']) ?> free)
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Quantity (kg) *
    <input type="number" step="0.01" min="0.01" name="quantity" required value="<?= h($_POST['quantity'] ?? '') ?>">
    <div class="hint" id="hint"></div>
  </label>
  <button type="submit">Transfer</button>
  <a href="transfer_list.php" style="margin-left:12px;">View Transfers</a>
</form>

<script>
const stock = <?= js($stock_json) ?>;
const fromSel = document.getElementById('from');
const lotSel  = document.getElementById('lot');
const toSel   = document.getElementById('to');
const hint    = document.getElementById('hint');

function refreshLots(keepValue) {
    lotSel.innerHTML = '<option value="">— Select —</option>';
    stock.filter(s => s.warehouse_id == fromSel.value).forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.lot_id;
        opt.textContent = s.label;
        if (keepValue && s.lot_id == keepValue) opt.selected = true;
        lotSel.appendChild(opt);
    });
    // The source cannot also be the target.
    [...toSel.options].forEach(o => o.disabled = o.value !== '' && o.value === fromSel.value);
    if (toSel.selectedOptions[0].disabled) toSel.value = '';
    refreshHint();
}

function refreshHint() {
    const s = stock.find(s => s.warehouse_id == fromSel.value && s.lot_id == lotSel.value);
    hint.textContent = s ? 'Up to ' + s.quantity.toFixed(2) + ' kg can be moved.' : '';
}

fromSel.addEventListener('change', () => refreshLots());
lotSel.addEventListener('change', refreshHint);
refreshLots(<?= (int)($_POST['lot_id'] ?? 0) ?>);
</script>

<?php page_footer(); ?>
