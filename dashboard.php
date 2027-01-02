<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_login();

$u = current_user();

$menus = [
    'admin' => [
        ['Manage Users',            'users.php'],   // GitHub file is users.php
        ['Audit Log',               'audit_log.php'],
        ['Farmer List',             'farmers.php'],
        ['Remaining Quotas',        'subsidy_quotas.php'],
        ['Warehouses',              'warehouses.php'],
        ['Add Warehouse',           'warehouse_add.php'],
        ['Transfer Stock',          'stock_transfer.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
        ['Payments',                'payments.php'],
        ['Transport / Trips',       'transport.php'],
    ],
    'collection_officer' => [
        ['Register New Farmer',     'farmer_add.php'],
        ['Farmer List',             'farmers.php'],
        ['Warehouses',              'warehouses.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
    ],
    'subsidy_dealer' => [
        ['Issue Subsidy',           'subsidy_issue.php'],
        ['Remaining Quotas',        'subsidy_quotas.php'],
        ['Subsidy Issue History',   'subsidy_history.php'],
    ],
    'quality_inspector' => [
        ['Inspection (next batch)', '#'],
        ['Warehouses',              'warehouses.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
    ],
    'warehouse_manager' => [
        ['Temperature (next batch)', '#'],
        ['Warehouses',              'warehouses.php'],
        ['Add Warehouse',           'warehouse_add.php'],
        ['Transfer Stock',          'stock_transfer.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
    ],
    'finance_officer' => [
        ['Payments',                'payments.php'],
        ['Transport / Trips',       'transport.php'],
        ['Warehouses',              'warehouses.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
    ],
    'dispatcher' => [
        ['Transport / Trips',       'transport.php'],
        ['Payments',                'payments.php'],
        ['Warehouses',              'warehouses.php'],
        ['Transfer List',           'transfer_list.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
    ],
    'wholesaler' => [
        ['Place Order',             'place_order.php'],
        ['Orders',                  'orders.php'],
        ['Order Allocation',        'allocations.php'],
        ['Price Rules',             'price_rules.php'],
        ['Wholesaler Credit',       'wholesaler_credit.php'],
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
