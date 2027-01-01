<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role(STAFF);

$rows = all_rows($con,
    "SELECT t.transfer_id, t.lot_id, c.crop_name, t.quantity, t.transfer_date, t.status,
            a.name AS from_name, b.name AS to_name
     FROM transfer t
     JOIN lot l ON l.lot_id = t.lot_id
     JOIN crop c ON c.crop_id = l.crop_id
     JOIN warehouse a ON a.warehouse_id = t.from_warehouse_id
     JOIN warehouse b ON b.warehouse_id = t.to_warehouse_id
     ORDER BY t.transfer_date DESC, t.transfer_id DESC");

page_header("Transfer List");
member2_styles();
?>
<?php if (isset($_GET['done'])): ?>
  <p class="ok">Stock transferred.</p>
<?php endif; ?>
<?php if (in_array(current_user()['role'], ['admin', 'warehouse_manager'])): ?>
  <p><a href="stock_transfer.php">+ Transfer Stock</a></p>
<?php endif; ?>

<?php if (!$rows): ?>
  <p>No transfers yet.</p>
<?php else: ?>
<div class="scroll">
<table>
  <tr><th>ID</th><th>Date</th><th>Lot</th><th>Crop</th><th>From</th><th>To</th><th class="num">Quantity</th><th>Status</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= $r['transfer_id'] ?></td>
      <td><?= h(substr($r['transfer_date'], 0, 16)) ?></td>
      <td>#<?= $r['lot_id'] ?></td>
      <td><?= h($r['crop_name']) ?></td>
      <td><?= h($r['from_name']) ?></td>
      <td><?= h($r['to_name']) ?></td>
      <td class="num"><?= kg($r['quantity']) ?></td>
      <td><?= h($r['status']) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<?php page_footer(); ?>
