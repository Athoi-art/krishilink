<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role([...STAFF, 'wholesaler']);

$u = current_user();
$is_wholesaler = $u['role'] === 'wholesaler';
$order_id = (int)($_GET['order'] ?? 0);

// A wholesaler can open only their own orders.
$where  = $is_wholesaler ? "WHERE w.user_id = ?" : "";
$params = $is_wholesaler ? [$u['user_id']] : [];
$orders = all_rows($con,
    "SELECT o.order_id, o.order_date, o.status, o.reserved_until, w.business_name, d.district_name
     FROM orders o
     JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
     JOIN district d ON d.district_id = o.district_id
     $where ORDER BY o.order_id DESC", $params);

$order = null;
foreach ($orders as $o) {
    if ((int)$o['order_id'] === $order_id) $order = $o;
}

$items = $allocations = $history = [];
if ($order) {
    $items = all_rows($con,
        "SELECT oi.item_seq_no, oi.crop_id, c.crop_name, oi.requested_grade, oi.quantity, oi.unit_price
         FROM order_item oi JOIN crop c ON c.crop_id = oi.crop_id
         WHERE oi.order_id = ? ORDER BY oi.item_seq_no", [$order_id]);
    foreach (all_rows($con,
        "SELECT a.item_seq_no, a.lot_id, a.allocated_qty, l.intake_date, w.name AS warehouse_name
         FROM lot_allocation a
         JOIN lot l ON l.lot_id = a.lot_id
         JOIN warehouse w ON w.warehouse_id = a.warehouse_id
         WHERE a.order_id = ? ORDER BY a.allocation_id", [$order_id]) as $a) {
        $allocations[$a['item_seq_no']][] = $a;
    }
    $history = all_rows($con,
        "SELECT h.changed_at, h.old_status, h.new_status, h.remarks, u.full_name
         FROM order_status_history h JOIN app_user u ON u.user_id = h.changed_by
         WHERE h.order_id = ? ORDER BY h.history_seq_no", [$order_id]);
}

page_header("Order Allocation");
member2_styles();
?>
<?php if ($order && isset($_GET['placed'])): ?>
  <p class="ok">Order #<?= $order_id ?> placed and stock reserved.</p>
<?php elseif ($order_id && !$order): ?>
  <p class="err">Order #<?= $order_id ?> not found.</p>
<?php endif; ?>

<p>Lots reserved for each order item, oldest intake date first (FIFO).</p>

<form method="get">
  <label>Order
    <select name="order" onchange="this.form.submit()">
      <option value="">— Select —</option>
      <?php foreach ($orders as $o): ?>
        <option value="<?= $o['order_id'] ?>" <?= $order && $o['order_id'] == $order_id ? 'selected' : '' ?>>
          #<?= $o['order_id'] ?> — <?= h($o['business_name']) ?>, <?= h($o['district_name']) ?> (<?= h($o['status']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <noscript><button type="submit">Show</button></noscript>
</form>

<?php if ($order): ?>
  <p>Ordered <?= h(substr($order['order_date'], 0, 16)) ?> by <strong><?= h($order['business_name']) ?></strong>.
     Status: <strong><?= h($order['status']) ?></strong>.
     <?php if ($order['status'] === 'Placed' && $order['reserved_until']): ?>
       Stock reserved until <?= h(substr($order['reserved_until'], 0, 16)) ?>.
     <?php endif; ?></p>

  <?php foreach ($items as $it):
      $lots = $allocations[$it['item_seq_no']] ?? [];
      $sum  = array_sum(array_column($lots, 'allocated_qty'));
      $queue = fifo_lots($con, $it['crop_id'], $it['requested_grade']); ?>
    <h3>Item <?= $it['item_seq_no'] ?>: <?= h($it['crop_name']) ?>, grade <?= h($it['requested_grade']) ?></h3>
    <p><?= kg($it['quantity']) ?> ordered at <?= taka($it['unit_price']) ?> per kg, <?= kg($sum) ?> allocated.</p>
    <?php if ($lots): ?>
    <div class="scroll">
    <table>
      <tr><th>Step</th><th>Lot</th><th>Intake date</th><th>Warehouse</th><th class="num">Allocated</th></tr>
      <?php foreach ($lots as $n => $a): ?>
        <tr>
          <td><?= $n + 1 ?></td>
          <td>#<?= $a['lot_id'] ?></td>
          <td><?= h($a['intake_date']) ?></td>
          <td><?= h($a['warehouse_name']) ?></td>
          <td class="num"><?= kg($a['allocated_qty']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>

    <p>Approved lots still in stock for this crop and grade, in FIFO order:</p>
    <?php if (!$queue): ?>
      <p>None.</p>
    <?php else: ?>
    <div class="scroll">
    <table>
      <tr><th>Next</th><th>Lot</th><th>Intake date</th><th>Warehouse</th><th class="num">In stock</th></tr>
      <?php foreach ($queue as $n => $l): ?>
        <tr>
          <td><?= $n + 1 ?></td>
          <td>#<?= $l['lot_id'] ?></td>
          <td><?= h($l['intake_date']) ?></td>
          <td><?= h($l['warehouse_name']) ?></td>
          <td class="num"><?= kg($l['quantity']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if ($history): ?>
    <h3>Status history</h3>
    <div class="scroll">
    <table>
      <tr><th>Changed</th><th>From</th><th>To</th><th>Changed by</th><th>Remarks</th></tr>
      <?php foreach ($history as $r): ?>
        <tr>
          <td><?= h(substr($r['changed_at'], 0, 16)) ?></td>
          <td><?= h($r['old_status'] ?? '—') ?></td>
          <td><?= h($r['new_status']) ?></td>
          <td><?= h($r['full_name']) ?></td>
          <td><?= h($r['remarks'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php page_footer(); ?>
