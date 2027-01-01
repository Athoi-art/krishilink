<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role(STAFF);

$warehouses = warehouses_with_stock($con);
$can_edit   = in_array(current_user()['role'], ['admin', 'warehouse_manager']);

// Lots inside the warehouse the user clicked on.
$view_id = (int)($_GET['id'] ?? 0);
$view    = $view_id ? one_row($con, "SELECT name FROM warehouse WHERE warehouse_id = ?", [$view_id]) : null;
$lots    = $view ? all_rows($con,
    "SELECT s.lot_id, c.crop_name, " . GRADE_SQL . " AS grade, s.quantity,
            l.intake_date, " . EXPIRY_SQL . " AS expiry_date, l.status
     FROM stored_at s
     JOIN lot l ON l.lot_id = s.lot_id
     JOIN crop c ON c.crop_id = l.crop_id
     WHERE s.warehouse_id = ? AND s.quantity > 0
     ORDER BY l.intake_date, l.lot_id", [$view_id]) : [];

page_header("Warehouses");
member2_styles();
?>
<?php if (isset($_GET['added'])): ?>
  <p class="ok">Warehouse #<?= (int)$_GET['added'] ?> added.</p>
<?php endif; ?>

<p>
  <?php if ($can_edit): ?>
    <a href="warehouse_add.php">+ Add Warehouse</a> &nbsp;|&nbsp;
    <a href="stock_transfer.php">Transfer Stock</a> &nbsp;|&nbsp;
  <?php endif; ?>
  <a href="transfer_list.php">Transfer List</a>
</p>

<div class="scroll">
<table>
  <tr>
    <th>ID</th><th>Name</th><th>District</th><th>Type</th>
    <th class="num">Capacity</th><th class="num">Used</th><th class="num">Free</th><th>Usage</th><th>Action</th>
  </tr>
  <?php foreach ($warehouses as $w): ?>
    <tr>
      <td><?= $w['warehouse_id'] ?></td>
      <td><?= h($w['name']) ?></td>
      <td><?= h($w['district_name']) ?></td>
      <td><?= h($w['warehouse_type']) ?></td>
      <td class="num"><?= kg($w['capacity']) ?></td>
      <td class="num"><?= kg($w['used_qty']) ?></td>
      <td class="num"><?= kg($w['capacity'] - $w['used_qty']) ?></td>
      <td><?= usage_bar($w['used_qty'], $w['capacity']) ?></td>
      <td><a href="warehouses.php?id=<?= $w['warehouse_id'] ?>#stock">View stock</a></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php if ($view): ?>
  <h3 id="stock">Stock in <?= h($view['name']) ?></h3>
  <?php if (!$lots): ?>
    <p>No stock in this warehouse.</p>
  <?php else: ?>
    <div class="scroll">
    <table>
      <tr><th>Lot</th><th>Crop</th><th>Grade</th><th class="num">Quantity</th><th>Intake date</th><th>Expiry date</th><th>Status</th></tr>
      <?php foreach ($lots as $l): ?>
        <tr>
          <td>#<?= $l['lot_id'] ?></td>
          <td><?= h($l['crop_name']) ?></td>
          <td><?= h($l['grade']) ?></td>
          <td class="num"><?= kg($l['quantity']) ?></td>
          <td><?= h($l['intake_date']) ?></td>
          <td><?= h($l['expiry_date']) ?></td>
          <td><?= h($l['status']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php page_footer(); ?>
