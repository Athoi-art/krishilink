<?php
require_once 'db_connect.php';
echo "<pre>Seeding KrishiLink demo data...\n";

/* ---------- 1. Users (8 roles) ---------- */
$users = [
    ['System Admin',         'admin',              'admin@kl.local', 'admin123', 'admin'],
    ['Collection Officer 1', 'collection_officer', 'coll@kl.local',  'coll123',  'collection_officer'],
    ['Subsidy Dealer 1',     'subsidy_dealer',     'sub@kl.local',   'sub123',   'subsidy_dealer'],
    ['Warehouse Manager 1',  'warehouse_manager',  'wh@kl.local',    'wh123',    'warehouse_manager'],
    ['Ayesha Traders',       'wholesaler',         'whol@kl.local',  'whol123',  'wholesaler'],
    ['Finance Officer 1',    'finance_officer',    'fin@kl.local',   'fin123',   'finance_officer'],
    ['Quality Inspector 1',  'quality_inspector',  'qi@kl.local',    'qi123',    'quality_inspector'],
    ['Dispatcher 1',         'dispatcher',         'disp@kl.local',  'disp123',  'dispatcher'],
];

$uid = [];
foreach ($users as [$name, $uname, $email, $pw, $role]) {
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    $stmt = $con->prepare(
        "INSERT INTO app_user (full_name, username, email, password_hash, role, account_status)
         VALUES (?, ?, ?, ?, ?, 'active')
         ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),
                                 password_hash=VALUES(password_hash),
                                 role=VALUES(role)"
    );
    $stmt->bind_param('sssss', $name, $uname, $email, $hash, $role);
    $stmt->execute();
    $r = $con->query("SELECT user_id FROM app_user WHERE username='$uname'")->fetch_assoc();
    $uid[$role] = $r['user_id'];
}
echo "✓ Users: " . json_encode($uid) . "\n";

/* ---------- 2. Wholesaler profile ---------- */
$con->query(
    "INSERT INTO wholesaler (user_id, name, phone, business_name, credit_limit)
     VALUES ({$uid['wholesaler']}, 'Ayesha Traders', '01700000000', 'Ayesha Wholesale', 100000.00)
     ON DUPLICATE KEY UPDATE name=VALUES(name)"
);
$wholesaler_id = $con->query("SELECT wholesaler_id FROM wholesaler WHERE user_id={$uid['wholesaler']}")
                    ->fetch_assoc()['wholesaler_id'];
echo "✓ Wholesaler id=$wholesaler_id\n";

/* ---------- 3. Farmers ---------- */
$farmers = [
    ['Rahim Ahmed',  '01711111111', '1111111111', 5.5, 'SC-001', 'Sadar',   1],
    ['Karim Hasan',  '01822222222', '2222222222', 3.0, 'SC-002', 'Sherpur', 1],
    ['Abdul Karim',  '01933333333', '3333333333', 8.0, 'SC-003', 'Gabtoli', 1],
];
foreach ($farmers as [$name, $phone, $nid, $area, $card, $upz, $dist]) {
    $stmt = $con->prepare(
        "INSERT INTO farmer (name, phone, NID, land_area, subsidy_card_no, upazila, district_id)
         VALUES (?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE name=VALUES(name)"
    );
    $stmt->bind_param('sssdsis', $name, $phone, $nid, $area, $card, $upz, $dist);
    $stmt->execute();
}
$farmer_ids = array_column(
    $con->query("SELECT farmer_id FROM farmer ORDER BY farmer_id LIMIT 3")->fetch_all(MYSQLI_ASSOC),
    'farmer_id'
);
echo "✓ Farmers: " . json_encode($farmer_ids) . "\n";

/* ---------- 4. Drivers ---------- */
$drivers = [
    ['Hasan Ali',    'DL-001', '2027-12-31'],
    ['Abdul Rahman', 'DL-002', '2028-06-30'],
    ['Rashid Khan',  'DL-003', '2027-06-30'],
];
foreach ($drivers as [$name, $lic, $exp]) {
    $stmt = $con->prepare(
        "INSERT INTO driver (name, license_no, license_expiry) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE name=VALUES(name)"
    );
    $stmt->bind_param('sss', $name, $lic, $exp);
    $stmt->execute();
}
echo "✓ Drivers seeded\n";

/* ---------- 5. Trucks ---------- */
$trucks = [
    ['DHA-1234', 15000, 'regular',      'Open body'],
    ['DHA-5678', 25000, 'regular',      'Container'],
    ['COLD-01',  10000, 'refrigerated', null, 2.0, 8.0],
];
foreach ($trucks as $t) {
    $stmt = $con->prepare(
        "INSERT INTO truck (plate_no, capacity, truck_type) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE capacity=VALUES(capacity)"
    );
    $stmt->bind_param('sds', $t[0], $t[1], $t[2]);
    $stmt->execute();
    $tid = $con->query("SELECT truck_id FROM truck WHERE plate_no='{$t[0]}'")->fetch_assoc()['truck_id'];

    if ($t[2] === 'regular') {
        $con->query("INSERT INTO regular_truck (truck_id, body_type) VALUES ($tid, '{$t[3]}')
                     ON DUPLICATE KEY UPDATE body_type=VALUES(body_type)");
    } else {
        $con->query("INSERT INTO refrigerated_truck (truck_id, min_temp_c, max_temp_c)
                     VALUES ($tid, {$t[4]}, {$t[5]})
                     ON DUPLICATE KEY UPDATE min_temp_c=VALUES(min_temp_c)");
    }
}
echo "✓ Trucks created\n";

/* ---------- 6. Subsidy quotas ---------- */
$quotas = [
    [$farmer_ids[0], 1, 'Fertilizer (Urea)', 100, 'Rabi 2026'],
    [$farmer_ids[0], 2, 'Seed (Wheat)',       20, 'Rabi 2026'],
    [$farmer_ids[1], 1, 'Fertilizer (Urea)',  60, 'Rabi 2026'],
    [$farmer_ids[2], 1, 'Fertilizer (Urea)', 150, 'Rabi 2026'],
];
foreach ($quotas as [$fid, $qid, $item, $qty, $season]) {
    $stmt = $con->prepare(
        "INSERT INTO subsidy_quota (farmer_id, quota_id, item_type, quota_quantity, season)
         VALUES (?,?,?,?,?)
         ON DUPLICATE KEY UPDATE quota_quantity=VALUES(quota_quantity)"
    );
    $stmt->bind_param('iisds', $fid, $qid, $item, $qty, $season);
    $stmt->execute();
}
echo "✓ Subsidy quotas\n";

/* ---------- 7. Price rules ---------- */
$con->query("INSERT INTO price_rule (crop_id, district_id, ceiling_price, effective_from, effective_to)
             VALUES (1, 1, 3000.00, '2026-01-01', NULL)");
$con->query("INSERT INTO price_rule (crop_id, district_id, ceiling_price, effective_from, effective_to)
             VALUES (2, 1, 2500.00, '2026-01-01', NULL)");
echo "✓ Price rules\n";

/* ---------- 8. Lots + Inspection + Storage ---------- */
$lot_specs = [
    [$farmer_ids[0], 1, 1, 5000, '2026-12-20', '2026-12-21', 60, 'A', 12.5, 'approved'],
    [$farmer_ids[1], 2, 2, 2000, '2026-12-22', '2026-12-23', 15, 'A', 20.0, 'approved'],
    [$farmer_ids[2], 1, 1, 3000, '2026-12-25', '2026-12-26', 60, 'B', 13.0, 'approved'],
];
$lot_ids = [];
foreach ($lot_specs as [$fid, $cid, $wid, $wt, $hd, $id, $sl, $g, $moist, $stat]) {
    $recby = $uid['collection_officer'];
    $con->query(
        "INSERT INTO lot (farmer_id, crop_id, recorded_by, intake_warehouse_id,
                          weight_kg, harvest_date, intake_date, shelf_life_days,
                          initial_grade, initial_moisture_pct, status)
         VALUES ($fid, $cid, $recby, $wid, $wt, '$hd', '$id', $sl, '$g', $moist, '$stat')"
    );
    $lid = $con->insert_id;
    $lot_ids[] = $lid;

    $insp = $uid['quality_inspector'];
    $con->query(
        "INSERT INTO quality_inspection (lot_id, inspected_by, verified_grade,
                                         verified_moisture_pct, is_approved)
         VALUES ($lid, $insp, '$g', $moist, 1)"
    );

    $con->query("INSERT INTO stored_at (lot_id, warehouse_id, quantity)
                 VALUES ($lid, $wid, $wt)");
}
echo "✓ Lots + Inspection + Storage: " . json_encode($lot_ids) . "\n";

echo "\n=== DONE ===\n\nLogin credentials:\n";
echo "  admin              / admin123\n";
echo "  collection_officer / coll123\n";
echo "  subsidy_dealer     / sub123\n";
echo "  warehouse_manager  / wh123\n";
echo "  wholesaler         / whol123\n";
echo "  finance_officer    / fin123\n";
echo "  quality_inspector  / qi123\n";
echo "  dispatcher         / disp123\n";
echo "</pre>";
?>
