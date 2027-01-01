<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['subsidy_dealer', 'admin', 'collection_officer']);

$res = $con->query(
    "SELECT v.farmer_id, f.name AS farmer_name,
            v.quota_id, v.item_type, v.season,
            q.quota_quantity, v.remaining_quota
     FROM v_remaining_quota v
     JOIN farmer f ON f.farmer_id = v.farmer_id
     JOIN subsidy_quota q ON q.farmer_id = v.farmer_id AND q.quota_id = v.quota_id
     ORDER BY v.farmer_id, v.quota_id"
);

page_header("Remaining Subsidy Quotas");
?>
<p><a href="subsidy_issue.php">+ Issue Subsidy</a></p>

<table>
  <tr>
    <th>Farmer ID</th><th>Farmer</th><th>Quota #</th>
    <th>Item</th><th>Season</th>
    <th>Total Quota</th><th>Remaining</th>
  </tr>
  <?php while ($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['farmer_id'] ?></td>
      <td><?= htmlspecialchars($r['farmer_name']) ?></td>
      <td><?= $r['quota_id'] ?></td>
      <td><?= htmlspecialchars($r['item_type']) ?></td>
      <td><?= htmlspecialchars($r['season']) ?></td>
      <td><?= $r['quota_quantity'] ?></td>
      <td><strong><?= $r['remaining_quota'] ?></strong></td>
    </tr>
  <?php endwhile; ?>
</table>

<?php page_footer(); ?>