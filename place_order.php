<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role(['wholesaler']);

const MAX_ITEMS = 20;

$uid    = current_user()['user_id'];
$errors = [];
$items  = [['crop_id' => 0, 'grade' => 'A', 'quantity' => '', 'unit_price' => '']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $district = (int)($_POST['district_id'] ?? 0);
    $posted   = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];

    if (!one_row($con, "SELECT 1 FROM district WHERE district_id = ?", [$district])) $errors[] = "Select a district.";
    if (!$posted)                    $errors[] = "Add at least one item.";
    if (count($posted) > MAX_ITEMS)  $errors[] = "An order can have up to " . MAX_ITEMS . " items.";

    $clean = [];
    foreach (array_slice($posted, 0, MAX_ITEMS) as $i => $p) {
        $p    = is_array($p) ? $p : [];
        $item = [
            'crop_id'    => (int)($p['crop_id'] ?? 0),
            'grade'      => in_array($p['grade'] ?? '', ['A', 'B', 'C'], true) ? $p['grade'] : '',
            'quantity'   => form_number($p['quantity'] ?? ''),
            'unit_price' => form_number($p['unit_price'] ?? ''),
        ];
        $no = $i + 1;
        if ($item['crop_id'] <= 0)    $errors[] = "Item $no: select a crop.";
        if ($item['grade'] === '')    $errors[] = "Item $no: select a grade.";
        if ($item['quantity'] <= 0)   $errors[] = "Item $no: quantity must be a number above 0.";
        if ($item['unit_price'] <= 0) $errors[] = "Item $no: unit price must be a number above 0.";
        $clean[] = $item;
    }
    if ($clean) $items = $clean;

    if (!$errors) {
        try {
            $order_id = place_order($con, $uid, $district, $items);
            header("Location: allocations.php?order=$order_id&placed=1");
            exit;
        } catch (RuleError | mysqli_sql_exception $e) {
            $errors[] = error_text($e);
        }
    }
}

$credit    = credit_rows($con, $uid)[0] ?? null;
$districts = all_rows($con, "SELECT district_id, district_name FROM district ORDER BY district_name");
$crops     = all_rows($con, "SELECT crop_id, crop_name FROM crop ORDER BY crop_name");

// Ceiling price per "crop-district" and available stock per "crop-grade", for the hints in the form.
// The server checks both again when the order is submitted.
$ceilings = [];
foreach ($crops as $c) {
    foreach ($districts as $d) {
        $rule = active_rule($con, $c['crop_id'], $d['district_id']);
        if ($rule) $ceilings["{$c['crop_id']}-{$d['district_id']}"] = (float)$rule['ceiling_price'];
    }
}
$available = [];
foreach (all_rows($con,
    "SELECT l.crop_id, " . GRADE_SQL . " AS grade, s.quantity
     FROM stored_at s JOIN lot l ON l.lot_id = s.lot_id
     WHERE " . SELLABLE_SQL) as $r) {
    $key = "{$r['crop_id']}-{$r['grade']}";
    $available[$key] = ($available[$key] ?? 0) + (float)$r['quantity'];
}

page_header("Place Order");
member2_styles();
?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= h($e) ?></p>
<?php endforeach; ?>

<?php if (!$credit): ?>
  <p class="err">No wholesaler profile is linked to your account, so you cannot place an order.</p>
<?php else: ?>
<p>Available credit: <strong><?= taka($credit['available']) ?></strong> of <?= taka($credit['credit_limit']) ?></p>

<form method="post" id="form">
  <label>District *
    <select name="district_id" id="district" required>
      <option value="">— Select —</option>
      <?php foreach ($districts as $d): ?>
        <option value="<?= $d['district_id'] ?>" <?= ($_POST['district_id'] ?? '') == $d['district_id'] ? 'selected' : '' ?>>
          <?= h($d['district_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>

  <div id="items"></div>
  <p><button type="button" class="plain" id="add">+ Add Item</button></p>

  <p>Order total: <strong id="total">৳0.00</strong> <span class="hint warn" id="credit-hint"></span></p>
  <button type="submit">Place Order</button>
  <a href="orders.php" style="margin-left:12px;">Cancel</a>
</form>

<template id="item-template">
  <div class="item">
    <div class="item-head"><strong class="item-no"></strong>
      <button type="button" class="plain remove">Remove</button></div>
    <label>Crop *
      <select class="crop" required>
        <option value="">— Select —</option>
        <?php foreach ($crops as $c): ?>
          <option value="<?= $c['crop_id'] ?>"><?= h($c['crop_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Grade *
      <select class="grade" required><option>A</option><option>B</option><option>C</option></select>
    </label>
    <label>Quantity (kg) *
      <input type="number" class="quantity" step="0.01" min="0.01" required>
      <div class="hint stock"></div>
    </label>
    <label>Unit price (taka per kg) *
      <input type="number" class="price" step="0.01" min="0.01" required>
      <div class="hint ceiling"></div>
    </label>
  </div>
</template>

<script>
const ceilings  = <?= js((object)$ceilings) ?>;
const available = <?= js((object)$available) ?>;
const credit    = <?= js((float)$credit['available']) ?>;
const maxItems  = <?= MAX_ITEMS ?>;
const box       = document.getElementById('items');
const district  = document.getElementById('district');
const money     = n => '৳' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function addItem(values) {
    const row = document.getElementById('item-template').content.firstElementChild.cloneNode(true);
    if (values) {
        row.querySelector('.crop').value     = values.crop_id || '';
        row.querySelector('.grade').value    = values.grade || 'A';
        row.querySelector('.quantity').value = values.quantity || '';
        row.querySelector('.price').value    = values.unit_price || '';
    }
    row.querySelector('.remove').addEventListener('click', () => { row.remove(); refresh(); });
    box.appendChild(row);
    refresh();
}

function refresh() {
    const rows = [...box.children];
    let total = 0;
    rows.forEach((row, i) => {
        const field = c => row.querySelector('.' + c);
        row.querySelector('.item-no').textContent = 'Item ' + (i + 1);
        row.querySelector('.remove').hidden = rows.length === 1;
        field('crop').name     = `items[${i}][crop_id]`;
        field('grade').name    = `items[${i}][grade]`;
        field('quantity').name = `items[${i}][quantity]`;
        field('price').name    = `items[${i}][unit_price]`;

        const crop = field('crop').value, qty = +field('quantity').value, price = +field('price').value;
        const stock   = available[crop + '-' + field('grade').value] || 0;
        const ceiling = ceilings[crop + '-' + district.value];
        const stockHint = field('stock'), priceHint = field('ceiling');
        stockHint.textContent = crop ? stock.toFixed(2) + ' kg available' : '';
        stockHint.classList.toggle('warn', qty > stock);
        priceHint.textContent = !crop || !district.value ? ''
            : ceiling === undefined ? 'No active price rule here' : 'Ceiling price ' + money(ceiling);
        priceHint.classList.toggle('warn', ceiling === undefined || price > ceiling);
        total += qty * price;
    });
    document.getElementById('total').textContent = money(total);
    document.getElementById('credit-hint').textContent = total > credit ? 'This is above your available credit.' : '';
    document.getElementById('add').hidden = rows.length >= maxItems;
}

document.getElementById('add').addEventListener('click', () => addItem());
document.getElementById('form').addEventListener('input', refresh);
document.getElementById('form').addEventListener('change', refresh);
<?= js($items) ?>.forEach(addItem);
</script>
<?php endif; ?>

<?php page_footer(); ?>
