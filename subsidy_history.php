<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['subsidy_dealer', 'admin']);

$res = $con->query(
    "SELECT i.farmer_id, f.name AS farmer_name,
            i.quota_id, q.item_type, q.season,
            i.issue_no, i.issue_date, i.quantity,
            u.full_name AS issued_by_name
     FROM subsidy_issue i
     JOIN farmer f ON f.farmer_id = i.farmer_id
     JOIN subsidy_quota q ON q.farmer_id = i.farmer_id AND q.quota_id = i.quota_id
     JOIN app_user u ON u.user_id = i.issued_by
     ORDER BY i.issue_date DESC, i.farmer_id, i.issue_no DESC"
);

page_header("Subsidy Issue History");
?>
<table>
  <tr>
    <th>Date</th><th>Farmer</th><th>Quota</th>
    <th>Item</th><th>Season</th>
    <th>Issue #</th><th>Quantity</th><th>Issued By</th>
  </tr>
  <?php while ($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= htmlspecialchars($r['issue_date']) ?></td>
      <td>#<?= $r['farmer_id'] ?> — <?= htmlspecialchars($r['farmer_name']) ?></td>
      <td><?= $r['quota_id'] ?></td>
      <td><?= htmlspecialchars($r['item_type']) ?></td>
      <td><?= htmlspecialchars($r['season']) ?></td>
      <td><?= $r['issue_no'] ?></td>
      <td><?= $r['quantity'] ?></td>
      <td><?= htmlspecialchars($r['issued_by_name']) ?></td>
    </tr>
  <?php endwhile; ?>
</table>

<?php page_footer(); ?>