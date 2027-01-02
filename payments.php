<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/report.php';
require_role(['finance_officer', 'admin']);

// [heading, message when no rows, SQL]
$reports = [
    ["Payment records", "No payments recorded.",
        "SELECT p.payment_id AS 'Payment ID', f.name AS 'Farmer', p.lot_id AS 'Lot',
                p.payment_date AS 'Date', p.payout_method AS 'Method', p.gross_amount AS 'Gross',
                p.commission AS 'Commission', p.transport_deduction AS 'Transport',
                p.gross_amount - p.commission - p.transport_deduction AS 'Net',
                p.transaction_ref AS 'Transaction Ref'
         FROM farmer_payment p
         JOIN farmer f ON f.farmer_id = p.farmer_id
         ORDER BY p.payment_id"],

    ["Total net payment", "No payments recorded.",
        "SELECT COUNT(*) AS 'Payments',
                COALESCE(SUM(gross_amount - commission - transport_deduction), 0) AS 'Total Net Payment'
         FROM farmer_payment"],

    ["Total deductions", "No payments recorded.",
        "SELECT COALESCE(SUM(commission), 0) AS 'Total Commission',
                COALESCE(SUM(transport_deduction), 0) AS 'Total Transport',
                COALESCE(SUM(commission + transport_deduction), 0) AS 'Total Deductions'
         FROM farmer_payment"],

    ["Missing transaction references", "No payment is missing a transaction reference.",
        "SELECT payment_id AS 'Payment ID', farmer_id AS 'Farmer ID', lot_id AS 'Lot', payment_date AS 'Date'
         FROM farmer_payment
         WHERE transaction_ref IS NULL OR TRIM(transaction_ref) = ''"],

    ["Duplicate transaction references", "No duplicate transaction references.",
        "SELECT transaction_ref AS 'Transaction Ref', COUNT(*) AS 'Times Used'
         FROM farmer_payment
         WHERE TRIM(transaction_ref) <> ''
         GROUP BY transaction_ref
         HAVING COUNT(*) > 1"],
];

page_header("Farmer Payments");
render_reports($con, $reports);
page_footer();
