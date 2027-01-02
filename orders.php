<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/member2.php';
require_role([...STAFF, 'wholesaler']);

$u = current_user();
$is_wholesaler = $u['role'] === 'wholesaler';

// A wholesaler sees only their own orders.
$rows = all_rows($con,
    "SELECT o.order_id, w.business_name, d.district_name, o.order_date, o.status,
            COUNT(oi.item_seq_no) AS total_items,
            COALESCE(SUM(oi.quantity * oi.unit_price),0) AS total_amount
     FROM orders o
     JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
     JOIN district d ON d.district_id = o.district_id
     LEFT JOIN order_item oi ON oi.order_id = o.order_id " .
    ($is_wholesaler ? "WHERE w.user_id = ? " : "") .
    "GROUP BY o.order_id, w.business_name, d.district_name, o.order_date, o.status
     ORDER BY o.order_id DESC", $is_wholesaler ? [$u['user_id']] : []);

page_header("Orders");
member2_styles();
?>
<?php if ($is_wholesaler): ?>
  <p><a href="place_order.php">+ Place Order</a></p>
<?php endif; ?>

<?php if (!$rows): ?>
  <p>No orders yet.</p>
<?php else: ?>
<div class="scroll">
<table>
  <tr>
    <th>Order</th><th>Wholesaler</th><th>District</th><th>Date</th>
    <th class="num">Total items</th><th class="num">Amount</th><th>Status</th><th>Action</th>
  </tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td>#<?= $r['order_id'] ?></td>
      <td><?= h($r['business_name']) ?></td>
      <td><?= h($r['district_name']) ?></td>
      <td><?= h(substr($r['order_date'], 0, 16)) ?></td>
      <td class="num"><?= $r['total_items'] ?></td>
      <td class="num"><?= taka($r['total_amount']) ?></td>
      <td><?= h($r['status']) ?></td>
      <td><a href="allocations.php?order=<?= $r['order_id'] ?>">View allocation</a></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<?php page_footer(); ?>
