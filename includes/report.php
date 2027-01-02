<?php
// Shows a list of read-only reports, one table each.
// Used by order_status.php, payments.php and transport.php.
// Each report is [heading, message when there are no rows, SQL].

function render_reports($con, $reports) {
    foreach ($reports as [$heading, $empty_message, $sql]) {
        $rows = $con->query($sql)->fetch_all(MYSQLI_ASSOC);
        echo "<h3>" . htmlspecialchars($heading) . "</h3>\n";

        if (!$rows) {
            echo "<p>" . htmlspecialchars($empty_message) . "</p>\n";
            continue;
        }

        echo "<div style=\"overflow-x:auto\">\n<table>\n  <tr>";
        foreach (array_keys($rows[0]) as $column) {
            echo "<th>" . htmlspecialchars($column) . "</th>";
        }
        echo "</tr>\n";
        foreach ($rows as $row) {
            echo "  <tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '—') . "</td>";
            }
            echo "</tr>\n";
        }
        echo "</table>\n</div>\n";
    }
}
