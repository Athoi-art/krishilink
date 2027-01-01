<?php
require_once 'auth.php';
require_once 'db_connect.php';
require_once 'includes/layout.php';
require_once 'includes/report.php';
require_role(['finance_officer', 'admin']);

// [heading, message when no rows, SQL]
$reports = [
    ["Payment records", "No payments recorded.",
        "SELECT v.payment_id AS 'Payment ID', v.farmer_name AS 'Farmer', v.lot_id AS 'Lot',
                p.payment_date AS 'Date', v.payout_method AS 'Method', v.gross_amount AS 'Gross',
                v.commission AS 'Commission', v.transport_deduction AS 'Transport',
                v.net_amount AS 'Net', v.transaction_ref AS 'Transaction Ref'
         FROM v_farmer_payment v
         JOIN farmer_payment p ON p.payment_id = v.payment_id
         ORDER BY v.payment_id"],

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
