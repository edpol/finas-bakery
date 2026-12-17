<?php
declare(strict_types=1);

require __DIR__ . '/../includes/common.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$password = env_value('ADMIN_PASSWORD');
if ($password === '') {
    http_response_code(503);
    exit('This page is locked. Set ADMIN_PASSWORD in .env to use it.');
}

$given = $_SERVER['PHP_AUTH_PW'] ?? null;
if ($given === null) {
    // Some hosts pass the Authorization header through without parsing it.
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (stripos($header, 'Basic ') === 0) {
        $pair  = explode(':', (string) base64_decode(substr($header, 6)), 2);
        $given = $pair[1] ?? null;
    }
}
if (!is_string($given) || !hash_equals($password, $given)) {
    if ($given !== null) {
        sleep(1); // slow down password guessing
    }
    http_response_code(401);
    header('WWW-Authenticate: Basic realm="Fina\'s Bakery admin", charset="UTF-8"');
    exit('Password required.');
}

require __DIR__ . '/../includes/bootstrap.php';

/** Format a UTC timestamp from SQLite in the bakery's timezone. */
function local_time(string $utc): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()))
        ->format('M j, Y g:i a');
}

$tables = [
    'Orders' => [
        'query'   => 'SELECT id, created_at, pickup_date, name, email, phone, items, notes, status FROM orders ORDER BY id DESC',
        'columns' => ['id' => '#', 'created_at' => 'Received', 'pickup_date' => 'Pickup', 'name' => 'Name', 'email' => 'Email',
                      'phone' => 'Phone', 'items' => 'Order', 'notes' => 'Notes', 'status' => 'Status'],
    ],
    'Messages' => [
        'query'   => 'SELECT id, created_at, name, email, message FROM messages ORDER BY id DESC',
        'columns' => ['id' => '#', 'created_at' => 'Received', 'name' => 'Name', 'email' => 'Email', 'message' => 'Message'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Orders &amp; messages | Fina's Bakery &amp; Treats</title>
    <link rel="icon" href="img/favicon.ico" sizes="any">
    <style>
        body { margin: 0; padding: 32px; background: #fbf7f0; color: #3a2218; font: 15px/1.5 system-ui, sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        h1, h2 { color: #5d3a2c; font-family: Georgia, serif; font-weight: 400; }
        h2 { margin: 40px 0 12px; }
        button { border: 0; border-radius: 999px; padding: 10px 24px; background: #714533; color: #fbf7f0; font: inherit; cursor: pointer; }
        .scroll { overflow-x: auto; }
        table { width: 100%; min-width: 720px; border-collapse: collapse; background: #fff; font-variant-numeric: tabular-nums; }
        th, td { padding: 8px 10px; border: 1px solid #ecd9c4; text-align: left; vertical-align: top; }
        th { background: #f5ece0; font-weight: 600; }
        td { white-space: pre-wrap; overflow-wrap: break-word; }
        @media print {
            @page { size: landscape; margin: 12mm; }
            body { padding: 0; background: #fff; font-size: 11px; }
            button { display: none; }
            .scroll { overflow: visible; }
            table { min-width: 0; }
            th, td { padding: 4px 5px; overflow-wrap: anywhere; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
<header>
    <h1>Fina's Bakery &amp; Treats</h1>
    <button type="button" onclick="print()">Print</button>
</header>
<?php foreach ($tables as $title => $table): $rows = db()->query($table['query'])->fetchAll(); ?>
    <h2><?= e($title) ?> (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p>Nothing here yet.</p>
    <?php else: ?>
        <div class="scroll"><table>
            <thead><tr><?php foreach ($table['columns'] as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><?php foreach ($table['columns'] as $key => $label): ?><td><?= e($key === 'created_at' ? local_time($row[$key]) : (string) $row[$key]) ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
<?php endforeach; ?>
</body>
</html>
