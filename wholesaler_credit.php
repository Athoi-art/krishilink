<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role([...STAFF, 'wholesaler']);

$u        = current_user();
$is_admin = $u['role'] === 'admin';
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin']);
    $id    = (int)($_POST['wholesaler_id'] ?? 0);
    $raw   = $_POST['credit_limit'] ?? '';
    $limit = form_number($raw, 9999999999.99);

    if (!one_row($con, "SELECT 1 FROM wholesaler WHERE wholesaler_id = ?", [$id])) $errors[] = "Select a wholesaler.";
    // 0 is a valid limit (no credit), so check the raw text too.
    if (!is_numeric($raw) || $raw < 0 || ($limit == 0 && (float)$raw != 0)) {
        $errors[] = "Credit limit must be a number, 0 or more.";
    }

    if (!$errors) {
        try {
            in_transaction($con, function () use ($con, $u, $id, $limit) {
                $old = one_row($con, "SELECT credit_limit FROM wholesaler WHERE wholesaler_id = ? FOR UPDATE", [$id]);
                run_sql($con, "UPDATE wholesaler SET credit_limit = ? WHERE wholesaler_id = ?", [$limit, $id]);
                run_sql($con,
                    "INSERT INTO audit_log (user_id, entity_name, action_type, field_name, old_value, new_value)
                     VALUES (?,'wholesaler','UPDATE','credit_limit',?,?)", [$u['user_id'], $old['credit_limit'], $limit]);
            });
            header("Location: wholesaler_credit.php?saved=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = error_text($e);
        }
    }
}

// A wholesaler sees only their own balance.
$rows = credit_rows($con, $u['role'] === 'wholesaler' ? $u['user_id'] : null);

page_header("Wholesaler Credit");
member2_styles();
?>
<?php if (isset($_GET['saved'])): ?>
  <p class="ok">Credit limit updated.</p>
<?php endif; ?>
<?php foreach ($errors as $e): ?>
  <p class="err"><?= h($e) ?></p>
<?php endforeach; ?>

<p>Unpaid balance is the total of all orders that are not Delivered, Settled or Expired. A new order must fit in the available credit.</p>

<?php if (!$rows): ?>
  <p>No wholesaler found.</p>
<?php else: ?>
<div class="scroll">
<table>
  <tr><th>ID</th><th>Business</th><th>Name</th><th class="num">Credit limit</th><th class="num">Unpaid balance</th><th class="num">Available</th><th>Used</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= $r['wholesaler_id'] ?></td>
      <td><?= h($r['business_name']) ?></td>
      <td><?= h($r['name']) ?></td>
      <td class="num"><?= taka($r['credit_limit']) ?></td>
      <td class="num"><?= taka($r['outstanding']) ?></td>
      <td class="num"><?= taka($r['available']) ?></td>
      <td><?= usage_bar($r['outstanding'], $r['credit_limit']) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<?php if ($is_admin && $rows): ?>
<h3>Change a credit limit</h3>
<form method="post">
  <label>Wholesaler *
    <select name="wholesaler_id" required>
      <option value="">— Select —</option>
      <?php foreach ($rows as $r): ?>
        <option value="<?= $r['wholesaler_id'] ?>" <?= ($_POST['wholesaler_id'] ?? '') == $r['wholesaler_id'] ? 'selected' : '' ?>>
          <?= h($r['business_name']) ?> (now <?= taka($r['credit_limit']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>New credit limit (৳) *
    <input type="number" step="0.01" min="0" name="credit_limit" required value="<?= h($_POST['credit_limit'] ?? '') ?>">
  </label>
  <button type="submit">Save Limit</button>
</form>
<?php endif; ?>

<?php page_footer(); ?>
