<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/report.php';
require_role(['dispatcher', 'admin']);

// [heading, message when no rows, SQL]
$reports = [
    ["Orders with wholesalers and districts", "No orders yet.",
        "SELECT o.order_id AS 'Order', w.business_name AS 'Wholesaler', dt.district_name AS 'District',
                o.order_date AS 'Ordered', o.status AS 'Status', o.reserved_until AS 'Reserved Until'
         FROM orders o
         JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
         JOIN district dt ON dt.district_id = o.district_id
         ORDER BY o.order_id"],

    ["Orders by status", "No orders yet.",
        "SELECT status AS 'Status', COUNT(*) AS 'Orders'
         FROM orders GROUP BY status ORDER BY status"],

    ["Order status history", "No status changes have been recorded yet.",
        "SELECT h.order_id AS 'Order', h.history_seq_no AS 'Step', h.old_status AS 'From',
                h.new_status AS 'To', u.full_name AS 'Changed By', h.changed_at AS 'Changed At',
                h.remarks AS 'Remarks'
         FROM order_status_history h
         JOIN app_user u ON u.user_id = h.changed_by
         ORDER BY h.order_id, h.history_seq_no"],

    ["Undelivered orders", "All orders are delivered.",
        "SELECT o.order_id AS 'Order', w.business_name AS 'Wholesaler', dt.district_name AS 'District',
                o.order_date AS 'Ordered', o.status AS 'Status', o.reserved_until AS 'Reserved Until'
         FROM orders o
         JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
         JOIN district dt ON dt.district_id = o.district_id
         WHERE o.status NOT IN ('Delivered', 'Settled')
         ORDER BY o.order_id"],

    ["Orders without trips", "Every order has a trip.",
        "SELECT o.order_id AS 'Order', w.business_name AS 'Wholesaler', dt.district_name AS 'District',
                o.order_date AS 'Ordered', o.status AS 'Status', o.reserved_until AS 'Reserved Until'
         FROM orders o
         JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
         JOIN district dt ON dt.district_id = o.district_id
         WHERE o.trip_id IS NULL
         ORDER BY o.order_id"],

    ["Transportation details", "No orders yet.",
        "SELECT o.order_id AS 'Order', o.trip_id AS 'Trip', k.plate_no AS 'Truck', d.name AS 'Driver',
                t.dispatch_date AS 'Dispatch', t.expected_arrival AS 'Expected',
                t.actual_arrival AS 'Arrived', t.status AS 'Trip Status'
         FROM orders o
         LEFT JOIN trip t ON t.trip_id = o.trip_id
         LEFT JOIN truck k ON k.truck_id = t.truck_id
         LEFT JOIN driver d ON d.driver_id = t.driver_id
         ORDER BY o.order_id"],

    ["Expired orders", "No expired orders.",
        "SELECT o.order_id AS 'Order', w.business_name AS 'Wholesaler', dt.district_name AS 'District',
                o.order_date AS 'Ordered', o.status AS 'Status', o.reserved_until AS 'Reserved Until'
         FROM orders o
         JOIN wholesaler w ON w.wholesaler_id = o.wholesaler_id
         JOIN district dt ON dt.district_id = o.district_id
         WHERE o.status = 'Expired'
            OR (o.status = 'Placed' AND o.reserved_until < NOW())
         ORDER BY o.order_id"],

    ["Orders per wholesaler", "No wholesalers registered.",
        "SELECT w.wholesaler_id AS 'ID', w.business_name AS 'Wholesaler', COUNT(o.order_id) AS 'Orders'
         FROM wholesaler w
         LEFT JOIN orders o ON o.wholesaler_id = w.wholesaler_id
         GROUP BY w.wholesaler_id, w.business_name
         ORDER BY w.wholesaler_id"],
];

page_header("Order Workflow");
render_reports($con, $reports);
page_footer();
