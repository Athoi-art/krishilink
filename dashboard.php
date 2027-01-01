<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_login();

$u = current_user();

$menus = [
    'admin' => [
        ['Manage Users',            'manage_users.php'],
        ['Audit Log',               'audit_log.php'],
        ['Farmer List',             'farmers.php'],
        ['Remaining Quotas',        'subsidy_quotas.php'],
    ],
    'collection_officer' => [
        ['Register New Farmer',     'farmer_add.php'],
        ['Farmer List',             'farmers.php'],
    ],
    'subsidy_dealer' => [
        ['Issue Subsidy',           'subsidy_issue.php'],
        ['Remaining Quotas',        'subsidy_quotas.php'],
        ['Subsidy Issue History',   'subsidy_history.php'],
    ],
    'quality_inspector' => [
        ['Inspection (next batch)', '#'],
    ],
    'warehouse_manager' => [
        ['Temperature (next batch)', '#'],
    ],
    'finance_officer' => [
        ['Payment (Member 3)', '#'],
    ],
    'dispatcher' => [
        ['Trip (Member 3)', '#'],
    ],
    'wholesaler' => [
        ['Orders (Member 2)', '#'],
    ],
];

$my_menu = $menus[$u['role']] ?? [];

page_header("Dashboard");
?>
<p>Welcome, <strong><?= htmlspecialchars($u['full_name']) ?></strong>.
   Role: <strong><?= htmlspecialchars($u['role']) ?></strong></p>

<?php if (empty($my_menu)): ?>
  <p>No pages assigned to your role yet.</p>
<?php else: ?>
  <h3>Your pages</h3>
  <ul>
    <?php foreach ($my_menu as [$label, $url]): ?>
      <li><a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php page_footer(); ?>