<?php
// Member 2 (22201732, Puspita Banik): shared code for the warehouse, transfer,
// order, allocation, price rule and wholesaler credit pages.

const STAFF = ['admin', 'warehouse_manager', 'dispatcher', 'finance_officer',
               'quality_inspector', 'collection_officer'];

// Grade of a lot: the latest verified grade, or the initial grade if it was not inspected yet.
const GRADE_SQL = "COALESCE((SELECT qi.verified_grade FROM quality_inspection qi
                             WHERE qi.lot_id = l.lot_id
                             ORDER BY qi.inspected_at DESC, qi.inspection_id DESC LIMIT 1), l.initial_grade)";

const EXPIRY_SQL = "DATE_ADD(l.harvest_date, INTERVAL l.shelf_life_days DAY)";

// Stock that may be sold: approved, not empty and not expired.
const SELLABLE_SQL = "l.status = 'approved' AND s.quantity > 0 AND " . EXPIRY_SQL . " >= CURDATE()";

// A business rule was broken. The message is shown to the user.
class RuleError extends Exception {}

/* ---------- database helpers ---------- */

function run_sql($con, $sql, $params = []) {
    $stmt = $con->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function all_rows($con, $sql, $params = []) {
    return run_sql($con, $sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function one_row($con, $sql, $params = []) {
    return run_sql($con, $sql, $params)->get_result()->fetch_assoc();
}

// Run $work as one transaction: everything is saved, or nothing is.
function in_transaction($con, $work) {
    $con->begin_transaction();
    try {
        $result = $work();
        $con->commit();
        return $result;
    } catch (Throwable $e) {
        $con->rollback();
        throw $e;
    }
}

// Write one row to audit_log. Call it inside the transaction that makes the change,
// so a rejected change leaves no audit entry.
function audit_entry($con, $user_id, $entity, $action, $new_value, $order_id = null, $lot_id = null) {
    run_sql($con,
        "INSERT INTO audit_log (user_id, order_id, lot_id, entity_name, action_type, new_value)
         VALUES (?,?,?,?,?,?)", [$user_id, $order_id, $lot_id, $entity, $action, $new_value]);
}

function error_text($e) {
    if ($e instanceof RuleError) return $e->getMessage();
    if ($e->getCode() == 1644)   return $e->getMessage() . ".";   // SIGNAL from a trigger
    return "Database error: " . $e->getMessage();
}

/* ---------- input and output helpers ---------- */

function h($value) {
    return htmlspecialchars((string)($value ?? ''));
}

// Number from a form, rounded to 2 decimals like the DECIMAL columns. Anything invalid becomes 0.
function form_number($value, $max = 99999999.99) {
    if (!is_numeric($value)) return 0.0;
    $number = round((float)$value, 2);
    return $number > $max ? 0.0 : $number;
}

function kg($n)   { return number_format((float)$n, 2) . " kg"; }
function taka($n) { return "৳" . number_format((float)$n, 2); }

// Safe JSON for use inside a <script> block.
function js($value) {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function usage_bar($used, $total) {
    $pct = $total > 0 ? min(100, 100 * $used / $total) : 100;
    return '<div class="bar" title="' . round($pct, 1) . '% used"><i style="width:' . round($pct, 1) . '%"></i></div>';
}

function member2_styles() {
    echo <<<'CSS'
<style>
  .num, th.num { text-align: right; white-space: nowrap; }
  .scroll { overflow-x: auto; }
  tr.active td { background: #fff8e1; font-weight: bold; }
  .bar { width: 120px; height: 10px; background: #e0e5e0; border-radius: 5px; overflow: hidden; }
  .bar i { display: block; height: 100%; background: #2e7d32; }
  .hint { color: #5f6b5f; font-size: 13px; font-weight: normal; margin-top: 4px; }
  .hint.warn { color: #b45309; }
  .item { border: 1px solid #dde3dd; border-radius: 6px; padding: 12px 14px 0; margin-bottom: 12px;
          display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 0 16px; }
  .item .item-head { grid-column: 1 / -1; display: flex; justify-content: space-between; margin-bottom: 10px; }
  button.plain { background: #fff; color: #2e7d32; border: 1px solid #2e7d32; }
  button.plain:hover { background: #e8f5e9; }
</style>
CSS;
}

/* ---------- warehouses and transfers ---------- */

function warehouses_with_stock($con) {
    return all_rows($con,
        "SELECT w.warehouse_id, w.name, w.warehouse_type, w.capacity, d.district_name,
                (SELECT COALESCE(SUM(s.quantity),0) FROM stored_at s
                 WHERE s.warehouse_id = w.warehouse_id) AS used_qty
         FROM warehouse w
         JOIN district d ON d.district_id = w.district_id
         ORDER BY w.warehouse_id");
}

function transfer_stock($con, $user_id, $lot_id, $from, $to, $qty) {
    if ($from === $to) throw new RuleError("Source and target warehouse must be different.");

    in_transaction($con, function () use ($con, $user_id, $lot_id, $from, $to, $qty) {
        $target = one_row($con, "SELECT warehouse_type FROM warehouse WHERE warehouse_id = ? FOR UPDATE", [$to]);
        $crop   = one_row($con,
            "SELECT c.crop_name, c.requires_cold_chain
             FROM lot l JOIN crop c ON c.crop_id = l.crop_id WHERE l.lot_id = ?", [$lot_id]);
        if (!$target || !$crop) throw new RuleError("Lot or target warehouse not found.");
        if ($crop['requires_cold_chain'] && $target['warehouse_type'] !== 'cold') {
            throw new RuleError("{$crop['crop_name']} needs cold storage.");
        }

        $stock = one_row($con,
            "SELECT quantity FROM stored_at WHERE lot_id = ? AND warehouse_id = ? FOR UPDATE", [$lot_id, $from]);
        if (!$stock || $stock['quantity'] < $qty) {
            throw new RuleError("Not enough stock in the source warehouse.");
        }

        run_sql($con, "UPDATE stored_at SET quantity = quantity - ? WHERE lot_id = ? AND warehouse_id = ?",
                [$qty, $lot_id, $from]);
        // trg_capacity runs on this INSERT and rejects it when the target would be over capacity.
        run_sql($con,
            "INSERT INTO stored_at (lot_id, warehouse_id, quantity) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)", [$lot_id, $to, $qty]);
        run_sql($con,
            "INSERT INTO transfer (lot_id, from_warehouse_id, to_warehouse_id, quantity, transfer_date, status)
             VALUES (?,?,?,?,NOW(),'completed')", [$lot_id, $from, $to, $qty]);
        $transfer_id = $con->insert_id;
        audit_entry($con, $user_id, 'transfer', 'INSERT',
                    "Transfer #$transfer_id: " . kg($qty) . " of lot #$lot_id, warehouse #$from to #$to", null, $lot_id);
    });
}

/* ---------- price rules and credit ---------- */

// Ceiling price in force today for a crop in a district, or null.
function active_rule($con, $crop_id, $district_id) {
    return one_row($con,
        "SELECT rate_id, ceiling_price FROM price_rule
         WHERE crop_id = ? AND district_id = ? AND effective_from <= CURDATE()
           AND (effective_to IS NULL OR effective_to >= CURDATE())
         ORDER BY effective_from DESC LIMIT 1", [$crop_id, $district_id]);
}

// Save a new ceiling price. The old rule is closed, not overwritten, and the change is logged.
function save_price_rule($con, $user_id, $crop_id, $district_id, $price, $from) {
    return in_transaction($con, function () use ($con, $user_id, $crop_id, $district_id, $price, $from) {
        $old = one_row($con,
            "SELECT rate_id, ceiling_price, effective_from FROM price_rule
             WHERE crop_id = ? AND district_id = ?
             ORDER BY effective_from DESC LIMIT 1 FOR UPDATE", [$crop_id, $district_id]);
        if ($old) {
            if ($from <= $old['effective_from']) {
                throw new RuleError("The new rule must start after {$old['effective_from']}, when the latest rule starts.");
            }
            run_sql($con, "UPDATE price_rule SET effective_to = DATE_SUB(?, INTERVAL 1 DAY) WHERE rate_id = ?",
                    [$from, $old['rate_id']]);
        }
        run_sql($con, "INSERT INTO price_rule (crop_id, district_id, ceiling_price, effective_from) VALUES (?,?,?,?)",
                [$crop_id, $district_id, $price, $from]);
        $rate_id = $con->insert_id;
        run_sql($con,
            "INSERT INTO audit_log (user_id, rate_id, entity_name, action_type, field_name, old_value, new_value)
             VALUES (?,?,'price_rule',?,'ceiling_price',?,?)",
            [$user_id, $rate_id, $old ? 'UPDATE' : 'INSERT', $old['ceiling_price'] ?? null, $price]);
        return $rate_id;
    });
}

// Unpaid balance per wholesaler: every order that is not Settled, Expired or Delivered counts.
// Pass a user id to get only that user's wholesaler profile.
function credit_rows($con, $user_id = null) {
    return all_rows($con,
        "SELECT w.wholesaler_id, w.name, w.business_name, w.credit_limit,
                COALESCE(SUM(oi.quantity * oi.unit_price),0) AS outstanding,
                w.credit_limit - COALESCE(SUM(oi.quantity * oi.unit_price),0) AS available
         FROM wholesaler w
         LEFT JOIN orders o ON o.wholesaler_id = w.wholesaler_id AND o.status NOT IN ('Settled','Expired','Delivered')
         LEFT JOIN order_item oi ON oi.order_id = o.order_id " .
        ($user_id === null ? "" : "WHERE w.user_id = ? ") .
        "GROUP BY w.wholesaler_id, w.name, w.business_name, w.credit_limit
         ORDER BY w.business_name", $user_id === null ? [] : [$user_id]);
}

/* ---------- orders and FIFO allocation ---------- */

// Approved lots that can fill an order item, oldest intake first.
function fifo_lots($con, $crop_id, $grade, $lock = false) {
    return all_rows($con,
        "SELECT s.lot_id, s.warehouse_id, w.name AS warehouse_name, s.quantity, l.intake_date
         FROM stored_at s
         JOIN lot l ON l.lot_id = s.lot_id
         JOIN warehouse w ON w.warehouse_id = s.warehouse_id
         WHERE l.crop_id = ? AND " . SELLABLE_SQL . " AND " . GRADE_SQL . " = ?
         ORDER BY l.intake_date, l.lot_id, s.warehouse_id" . ($lock ? " FOR UPDATE" : ""), [$crop_id, $grade]);
}

// Reserve stock for one order item from the oldest lots first.
function allocate_fifo($con, $order_id, $seq, $item) {
    $remaining = $item['quantity'];
    foreach (fifo_lots($con, $item['crop_id'], $item['grade'], true) as $lot) {
        if ($remaining <= 0) break;
        $take = min($remaining, (float)$lot['quantity']);
        run_sql($con, "UPDATE stored_at SET quantity = quantity - ? WHERE lot_id = ? AND warehouse_id = ?",
                [$take, $lot['lot_id'], $lot['warehouse_id']]);
        run_sql($con,
            "INSERT INTO lot_allocation (order_id, item_seq_no, lot_id, warehouse_id, allocated_qty)
             VALUES (?,?,?,?,?)", [$order_id, $seq, $lot['lot_id'], $lot['warehouse_id'], $take]);
        run_sql($con,
            "UPDATE lot SET status = 'depleted' WHERE lot_id = ?
             AND (SELECT SUM(quantity) FROM stored_at WHERE lot_id = ?) = 0", [$lot['lot_id'], $lot['lot_id']]);
        $remaining = round($remaining - $take, 2);
    }
    // No partial allocation: this error rolls back the whole order.
    if ($remaining > 0) {
        throw new RuleError("Item $seq: not enough approved stock of grade {$item['grade']}. Short by " . kg($remaining) . ".");
    }
}

// Check price ceiling and credit limit, save the order and reserve its stock, all in one transaction.
// $items: list of ['crop_id', 'grade', 'quantity', 'unit_price']. Returns the new order id.
function place_order($con, $user_id, $district_id, $items) {
    return in_transaction($con, function () use ($con, $user_id, $district_id, $items) {
        // Locking the wholesaler row stops two orders from using the same credit at the same time.
        $w = one_row($con, "SELECT wholesaler_id FROM wholesaler WHERE user_id = ? FOR UPDATE", [$user_id]);
        if (!$w) throw new RuleError("No wholesaler profile is linked to your account.");

        $total = 0;
        foreach ($items as $i => $item) {
            $no   = $i + 1;
            $rule = active_rule($con, $item['crop_id'], $district_id);
            if (!$rule) throw new RuleError("Item $no: no active price rule for this crop and district.");
            if ($item['unit_price'] > $rule['ceiling_price']) {
                throw new RuleError("Item $no: unit price " . taka($item['unit_price']) .
                                    " is above the ceiling price " . taka($rule['ceiling_price']) . ".");
            }
            $total += $item['quantity'] * $item['unit_price'];
        }

        $credit = credit_rows($con, $user_id)[0];
        if (round($total, 2) > round($credit['available'], 2)) {
            throw new RuleError("Credit limit exceeded. This order is " . taka($total) .
                                " but only " . taka($credit['available']) . " of credit is available.");
        }

        run_sql($con,
            "INSERT INTO orders (wholesaler_id, district_id, status, reserved_until)
             VALUES (?,?,'Placed',DATE_ADD(NOW(), INTERVAL 24 HOUR))", [$w['wholesaler_id'], $district_id]);
        $order_id = $con->insert_id;

        foreach ($items as $i => $item) {
            run_sql($con,
                "INSERT INTO order_item (order_id, item_seq_no, crop_id, requested_grade, quantity, unit_price)
                 VALUES (?,?,?,?,?,?)",
                [$order_id, $i + 1, $item['crop_id'], $item['grade'], $item['quantity'], $item['unit_price']]);
            allocate_fifo($con, $order_id, $i + 1, $item);
        }

        run_sql($con,
            "INSERT INTO order_status_history (order_id, history_seq_no, changed_by, old_status, new_status, remarks)
             VALUES (?,1,?,NULL,'Placed','Order placed, stock reserved (FIFO)')", [$order_id, $user_id]);
        audit_entry($con, $user_id, 'orders', 'INSERT',
                    "Order placed: " . count($items) . " item(s), total " . number_format($total, 2), $order_id);
        return $order_id;
    });
}
