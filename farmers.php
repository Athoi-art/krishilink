<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_role(['collection_officer', 'admin', 'subsidy_dealer']);

$res = $con->query(
    "SELECT f.farmer_id, f.name, f.phone, f.NID, f.land_area,
            f.subsidy_card_no, f.upazila, d.district_name
     FROM farmer f
     JOIN district d ON f.district_id = d.district_id
     ORDER BY f.farmer_id DESC"
);

page_header("Registered Farmers");
?>
<?php if (isset($_GET['added'])): ?>
  <p class="ok">Farmer #<?= (int)$_GET['added'] ?> registered successfully.</p>
<?php endif; ?>
<?php if (isset($_GET['updated'])): ?>
  <p class="ok">Farmer #<?= (int)$_GET['updated'] ?> updated.</p>
<?php endif; ?>

<?php if (in_array(current_user()['role'], ['collection_officer', 'admin'])): ?>
  <p><a href="farmer_add.php">+ Register New Farmer</a></p>
<?php endif; ?>

<table>
  <tr>
    <th>ID</th><th>Name</th><th>Phone</th><th>NID</th>
    <th>Land (acre)</th><th>Subsidy Card</th><th>Upazila</th><th>District</th><th>Action</th>
  </tr>
  <?php while ($r = $res->fetch_assoc()): ?>
    <tr>
      <td><?= $r['farmer_id'] ?></td>
      <td><?= htmlspecialchars($r['name']) ?></td>
      <td><?= htmlspecialchars($r['phone']) ?></td>
      <td><?= htmlspecialchars($r['NID']) ?></td>
      <td><?= $r['land_area'] ?></td>
      <td><?= htmlspecialchars($r['subsidy_card_no'] ?? '—') ?></td>
      <td><?= htmlspecialchars($r['upazila']) ?></td>
      <td><?= htmlspecialchars($r['district_name']) ?></td>
      <td>
        <?php if (in_array(current_user()['role'], ['collection_officer', 'admin'])): ?>
          <a href="farmer_edit.php?id=<?= $r['farmer_id'] ?>">Edit</a>
        <?php else: ?>—<?php endif; ?>
      </td>
    </tr>
  <?php endwhile; ?>
</table>

<?php page_footer(); ?>
