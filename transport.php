<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/report.php';
require_role(['dispatcher', 'admin']);

// [heading, message when no rows, SQL]
$reports = [
    ["Trip, truck and driver details", "No trips recorded.",
        "SELECT t.trip_id AS 'Trip', k.plate_no AS 'Truck', k.truck_type AS 'Type',
                d.name AS 'Driver', d.license_no AS 'License', t.dispatch_date AS 'Dispatch',
                t.expected_arrival AS 'Expected', t.actual_arrival AS 'Arrived', t.status AS 'Status'
         FROM trip t
         JOIN truck k ON k.truck_id = t.truck_id
         JOIN driver d ON d.driver_id = t.driver_id
         ORDER BY t.trip_id"],

    ["Registered drivers", "No drivers registered.",
        "SELECT driver_id AS 'ID', name AS 'Name', license_no AS 'License', license_expiry AS 'License Expiry'
         FROM driver ORDER BY driver_id"],

    ["Registered trucks", "No trucks registered.",
        "SELECT truck_id AS 'ID', plate_no AS 'Plate No', truck_type AS 'Type', capacity AS 'Capacity'
         FROM truck ORDER BY truck_id"],

    ["Trips by status", "No trips recorded.",
        "SELECT status AS 'Status', COUNT(*) AS 'Trips'
         FROM trip GROUP BY status ORDER BY status"],

    ["Drivers without trips", "Every driver has at least one trip.",
        "SELECT d.driver_id AS 'ID', d.name AS 'Name', d.license_no AS 'License'
         FROM driver d
         LEFT JOIN trip t ON t.driver_id = d.driver_id
         WHERE t.trip_id IS NULL
         ORDER BY d.driver_id"],

    ["Drivers assigned to multiple trips", "No driver has more than one trip.",
        "SELECT d.driver_id AS 'ID', d.name AS 'Name', COUNT(*) AS 'Trips'
         FROM driver d
         JOIN trip t ON t.driver_id = d.driver_id
         GROUP BY d.driver_id, d.name
         HAVING COUNT(*) > 1
         ORDER BY d.driver_id"],
];

page_header("Transportation");
render_reports($con, $reports);
page_footer();
