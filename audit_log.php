<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role('admin');

$res = $con->query(
    "SELECT a.log_id, a.entity_name, a.action_type, a.field_name,
            a.old_value, a.new_value, a.changed_at,
            a.order_id, a.farmer_id, a.lot_id, a.payment_id, a.rate_id,
            u.full_name AS user_name, u.role
     FROM audit_log a
     JOIN app_user u ON u.user_id = a.user_id
     ORDER BY a.changed_at DESC, a.log_id DESC
     LIMIT 200"
);

page_header("Audit Log (last 200 entries)");
?>
<table>
  <tr>
    <th>#</th><th>Time</th><th>User (Role)</th><th>Entity</th><th>Action</th>
    <th>Field</th><th>Old</th><th>New</th><th>Refs</th>
  </tr>
  <?php while ($r = $res->fetch_assoc()):
      $refs = [];
      foreach (['order_id'=>'order','farmer_id'=>'farmer','lot_id'=>'lot',
                'payment_id'=>'payment','rate_id'=>'rate'] as $k => $lbl) {
          if ($r[$k]) $refs[] = "$lbl#{$r[$k]}";
      }
      if ($r['entity_name'] === 'app_user') $refs[] = 'user-mgmt';
  ?>
    <tr>
      <td><?= $r['log_id'] ?></td>
      <td><?= $r['changed_at'] ?></td>
      <td><?= htmlspecialchars($r['user_name']) ?>
          <small>(<?= $r['role'] ?>)</small></td>
      <td><?= htmlspecialchars($r['entity_name']) ?></td>
      <td><?= htmlspecialchars($r['action_type']) ?></td>
      <td><?= htmlspecialchars($r['field_name'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['old_value'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['new_value'] ?? '—') ?></td>
      <td><?= $refs ? implode(', ', $refs) : '—' ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<?php page_footer(); ?>
