<?php
// Page frame shared by every page: header, menu links, styles and footer.

function page_header($title) {
    $u = current_user();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>KrishiLink — <?= htmlspecialchars($title) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: Arial, sans-serif; margin: 0; background: #f4f6f4; color: #222; }
    a { color: #2e7d32; }
    .top { background: #2e7d32; color: #fff; padding: 12px 24px;
           display: flex; flex-wrap: wrap; gap: 8px 20px; align-items: center; }
    .top a { color: #fff; }
    .top .brand { font-size: 20px; font-weight: bold; text-decoration: none; }
    .top .user { margin-left: auto; }
    main { max-width: 1100px; margin: 24px auto; padding: 20px 24px; background: #fff;
           border: 1px solid #dde3dd; border-radius: 8px; }
    h1 { font-size: 24px; color: #2e7d32; margin: 0 0 16px; }
    h3 { margin: 24px 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #dde3dd; padding: 8px 10px; text-align: left; }
    th { background: #e8f5e9; }
    form label { display: block; margin: 0 0 14px; max-width: 460px; font-weight: bold; font-size: 14px; }
    input, select { display: block; width: 100%; padding: 8px; margin-top: 4px; font: inherit; font-weight: normal;
                    border: 1px solid #b5c0b5; border-radius: 4px; background: #fff; }
    button { padding: 9px 18px; background: #2e7d32; color: #fff; border: 0; border-radius: 4px;
             font: inherit; cursor: pointer; }
    button:hover { background: #1b5e20; }
    .ok  { background: #e8f5e9; color: #1b5e20; padding: 10px 12px; border-radius: 4px; }
    .err { background: #fdecea; color: #b71c1c; padding: 10px 12px; border-radius: 4px; }
  </style>
</head>
<body>
  <div class="top">
    <a class="brand" href="dashboard.php">KrishiLink</a>
    <a href="dashboard.php">Dashboard</a>
    <span class="user"><?= htmlspecialchars($u['full_name'] ?? '') ?> (<?= htmlspecialchars($u['role'] ?? '') ?>)</span>
    <a href="logout.php">Logout</a>
  </div>
  <main>
    <h1><?= htmlspecialchars($title) ?></h1>
<?php
}

function page_footer() {
    echo "  </main>\n</body>\n</html>\n";
}
