<?php
// Sample catalog (replace with your database query)
$items = [
    1 => ['img' => 'one-brownie.jpg',               'name' => 'Brown Butter Brownie',   'price' => 30.00],
    2 => ['img' => 'one-chocolate-chip-cookie.jpg', 'name' => 'Chocolate Chip Cookies', 'price' => 20.00],
    3 => [
        'img' => 'one-cinnamon.jpg',
        'name' => 'Cinnamon Rolls',
        'price' => 35.00,
        'toppings' => [
            'topping_1' => ['name' => 'Espresso', 'price' => 1.00],
            'topping_2' => ['name' => 'Biscoff',  'price' => 1.00],
        ],
    ],
];

$submittedLines = [];
$serverTotal = 0.0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['selected'] ?? [];
    $quantities = $_POST['qty'] ?? [];
    $chosenToppings = $_POST['toppings'] ?? [];

    foreach ($selected as $id => $checked) {
        $id = (int) $id;
        $qty = isset($quantities[$id]) ? (int) $quantities[$id] : 0;

        if (isset($items[$id]) && $qty > 0) {
            $item = $items[$id];
            $unitPrice = $item['price'];
            $label = $item['name'];

            $toppingKey = $chosenToppings[$id] ?? '';
            if (is_string($toppingKey) && isset($item['toppings'][$toppingKey])) {
                $unitPrice += $item['toppings'][$toppingKey]['price'];
                $label .= ' (' . $item['toppings'][$toppingKey]['name'] . ')';
            }

            $lineTotal = $unitPrice * $qty;
            $serverTotal += $lineTotal;

            $submittedLines[] = [
                'name' => $label,
                'qty' => $qty,
                'lineTotal' => $lineTotal,
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Selector</title>
    <style>
        body {
            font-family: system-ui, sans-serif;
            max-width: 640px;
            margin: 24px auto;
            padding: 0 16px 180px; /* space for fixed bottom bar */
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px 8px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            vertical-align: top;
        }
        input[type="number"] {
            width: 72px;
            padding: 4px;
        }
        .toppings {
            margin-top: 6px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 0.9rem;
            color: #444;
        }
        .summary-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            background: #f8f9fa;
            border-top: 2px solid #222;
            padding: 12px 16px;
        }
        .summary-inner {
            max-width: 640px;
            margin: 0 auto;
        }
        .summary-list {
            list-style: none;
            padding: 0;
            margin: 0 0 8px;
            max-height: 120px;
            overflow-y: auto;
        }
        .summary-list li {
            display: flex;
            justify-content: space-between;
            padding: 2px 0;
            font-size: 0.95rem;
        }
        .grand-total {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 1.1rem;
            border-top: 1px solid #ccc;
            padding-top: 6px;
        }
        .server-result {
            margin-bottom: 16px;
            padding: 12px;
            background: #eef7ee;
            border: 1px solid #8bc38b;
        }
    </style>
</head>
<body>
    <h2>Select Items</h2>

    <?php if (!empty($submittedLines)): ?>
        <div class="server-result">
            <strong>Order submitted (verified server total: $<?= number_format($serverTotal, 2) ?>)</strong>
            <ul>
                <?php foreach ($submittedLines as $line): ?>
                    <li>
                        <?= htmlspecialchars($line['name']) ?> × <?= (int) $line['qty'] ?>
                        ($<?= number_format($line['lineTotal'], 2) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <table>
            <thead>
                <tr>
                    <th>Pick</th>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Qty</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $id => $item): ?>
                    <tr class="item-row"
                        data-id="<?= (int) $id ?>"
                        data-name="<?= htmlspecialchars($item['name']) ?>"
                        data-price="<?= number_format($item['price'], 2, '.', '') ?>">
                        <td>
                            <img src="<?= 'img/' . $item['img'] ?>" width="100" height="100" alt="<?= $item['name']?>">
                        </td>
                        <td>
                            <input type="checkbox"
                                   class="item-check"
                                   name="selected[<?= (int) $id ?>]"
                                   value="1">
                        </td>
                        <td>
                            <div><?= htmlspecialchars($item['name']) ?></div>
                            <?php if (!empty($item['toppings'])): ?>
                                <div class="toppings">
                                    <label>
                                        <input type="radio"
                                               class="item-topping"
                                               name="toppings[<?= (int) $id ?>]"
                                               value=""
                                               data-name=""
                                               data-price="0"
                                               checked>
                                        None (+$0.00)
                                    </label>
                                    <?php foreach ($item['toppings'] as $key => $topping): ?>
                                        <label>
                                            <input type="radio"
                                                   class="item-topping"
                                                   name="toppings[<?= (int) $id ?>]"
                                                   value="<?= htmlspecialchars($key) ?>"
                                                   data-name="<?= htmlspecialchars($topping['name']) ?>"
                                                   data-price="<?= number_format($topping['price'], 2, '.', '') ?>">
                                            <?= htmlspecialchars($topping['name']) ?>
                                            (+$<?= number_format($topping['price'], 2) ?>)
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>$<?= number_format($item['price'], 2) ?></td>
                        <td>
                            <input type="number"
                                   class="item-qty"
                                   name="qty[<?= (int) $id ?>]"
                                   min="0"
                                   value="0">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="summary-bar">
            <div class="summary-inner">
                <ul id="summary-list" class="summary-list"></ul>
                <div class="grand-total">
                    <span>Grand Total</span>
                    <span id="grand-total">$0.00</span>
                </div>
                <button type="submit" style="margin-top: 8px;">Submit Order</button>
            </div>
        </div>
    </form>

    <script>
        const rows = document.querySelectorAll('.item-row');
        const summaryList = document.getElementById('summary-list');
        const grandTotalEl = document.getElementById('grand-total');

        function formatMoney(amount) {
            return '$' + amount.toFixed(2);
        }

        function updateSummary() {
            summaryList.innerHTML = '';
            let grandTotal = 0;

            rows.forEach((row) => {
                const checkbox = row.querySelector('.item-check');
                const qtyInput = row.querySelector('.item-qty');
                const name = row.dataset.name;
                const basePrice = parseFloat(row.dataset.price) || 0;
                const qty = parseInt(qtyInput.value, 10) || 0;

                if (checkbox.checked && qty > 0) {
                    let unitPrice = basePrice;
                    let labelText = `${name} × ${qty}`;

                    const selectedTopping = row.querySelector('.item-topping:checked');
                    if (selectedTopping && selectedTopping.value !== '') {
                        unitPrice += parseFloat(selectedTopping.dataset.price) || 0;
                        labelText = `${name} (${selectedTopping.dataset.name}) × ${qty}`;
                    }

                    const lineTotal = unitPrice * qty;
                    grandTotal += lineTotal;

                    const li = document.createElement('li');
                    const label = document.createElement('span');
                    label.textContent = labelText;

                    const amount = document.createElement('span');
                    amount.textContent = formatMoney(lineTotal);

                    li.appendChild(label);
                    li.appendChild(amount);
                    summaryList.appendChild(li);
                }
            });

            grandTotalEl.textContent = formatMoney(grandTotal);
        }

        rows.forEach((row) => {
            const checkbox = row.querySelector('.item-check');
            const qtyInput = row.querySelector('.item-qty');

            checkbox.addEventListener('change', updateSummary);
            qtyInput.addEventListener('input', updateSummary);

            row.querySelectorAll('.item-topping').forEach((topping) => {
                topping.addEventListener('change', updateSummary);
            });
        });

        updateSummary();
    </script>
</body>
</html>
