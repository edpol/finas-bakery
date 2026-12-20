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
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Place an Order &dash; Fina's Bakery & Treats</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@300;400;500;600&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="img/favicon.ico" sizes="any">
</head>
<body class="order-body">

<header class="nav scrolled" id="nav">
    <div class="wrap">
        <a class="brand" href="index.php">
            <img src="img/WhiskLogo.png" alt="">
            <span class="name">Fina's Bakery & Treats</span>
        </a>
        <ul>
            <li><a href="index.php#about">About</a></li>
            <li><a href="index.php#gallery">Gallery</a></li>
            <li><a href="index.php#reviews">Reviews</a></li>
            <li><a class="pill" href="order.php" aria-current="page">Order</a></li>
        </ul>
    </div>
</header>

<main id="top">
    <section class="order-page">
        <div class="wrap">
            <h1>Select Items</h1>

            <form method="POST" action="" class="order-form">
                <?php if (!empty($submittedLines)): ?>
                    <div class="notice ok" role="status">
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

                <ul class="menu">
                    <?php foreach ($items as $id => $item): ?>
                        <li class="menu-item item-row"
                            data-id="<?= (int) $id ?>"
                            data-name="<?= htmlspecialchars($item['name']) ?>"
                            data-price="<?= number_format($item['price'], 2, '.', '') ?>">
                            <img class="menu-photo" src="<?= 'img/' . htmlspecialchars($item['img']) ?>"
                                 width="500" height="500" alt="<?= htmlspecialchars($item['name']) ?>">

                            <div class="menu-body">
                                <h2 class="menu-name"><?= htmlspecialchars($item['name']) ?></h2>
                                <div class="menu-price">$<?= number_format($item['price'], 2) ?></div>

                                <?php if (!empty($item['toppings'])): ?>
                                    <fieldset class="toppings">
                                        <legend>Topping</legend>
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
                                    </fieldset>
                                <?php endif; ?>
                            </div>

                            <div class="menu-controls">
                                <label class="pick">
                                    <input type="checkbox"
                                           class="item-check"
                                           name="selected[<?= (int) $id ?>]"
                                           value="1">
                                    Add
                                </label>
                                <label class="qty">
                                    <span>Qty</span>
                                    <input type="number"
                                           class="item-qty"
                                           name="qty[<?= (int) $id ?>]"
                                           min="0"
                                           value="0"
                                           inputmode="numeric">
                                </label>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="summary-bar">
                    <div class="summary-inner">
                        <ul id="summary-list" class="summary-list" aria-live="polite"></ul>
                        <div class="grand-total">
                            <span>Grand Total</span>
                            <span id="grand-total">$0.00</span>
                        </div>
                        <button type="submit">Submit Order</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <div class="cols">
            <div>
                <a class="brand brand-footer" href="index.php">
                    <img src="img/WhiskLogo.png" alt="">
                    <span class="name name-footer">Fina's Bakery & Treats</span>
                </a>
                <p>
                    Homemade baked goods and treats made with high-quality ingredients and organic
                    options whenever possible. Homemade with care, straight from our kitchen.
                </p>
            </div>
            <div><h4>Explore</h4>
                <ul>
                    <li><a href="index.php#about">About Us</a></li>
                    <li><a href="index.php#gallery">Gallery</a></li>
                    <li><a href="order.php">Order</a></li>
                </ul>
            </div>
            <div><h4>Find Us</h4>
                <ul>
                    <li>Hollywood, FL</li>
                    <li>(754) 275-7237</li>
                </ul>
            </div>
            <div><h4>Follow Along</h4>
                <div class="social">
                    <a href="https://www.instagram.com/finasbakerytreats" aria-label="Instagram" rel="noopener" target="_blank">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"/>
                            <circle cx="12" cy="12" r="4"/>
                            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>
                        </svg>
                    </a>
                    <a href="https://www.facebook.com/finasbakeryandtreats" aria-label="Facebook" rel="noopener" target="_blank">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.6-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H8v3h2.5V21h3z"/>
                        </svg>
                    </a>
                </div>
                <p class="footer-note">Daily updates on what is fresh out of the oven.</p></div>
        </div>
        <div class="legal">
            <div class="line">
                <span>© <?= date('Y') ?> Fina's Bakery & Treats. All rights reserved.</span><span>Homemade with care, straight from our kitchen.</span>
            </div>
            <div class="cottage">
                Made in a cottage food operation that is not subject to Florida's food safety regulations
            </div>
        </div>
    </div>
</footer>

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

            row.classList.toggle('is-picked', checkbox.checked && qty > 0);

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

        if (!summaryList.children.length) {
            const empty = document.createElement('li');
            empty.className = 'summary-empty';
            empty.textContent = 'No items yet. Tick Add and set a quantity.';
            summaryList.appendChild(empty);
        }

        grandTotalEl.textContent = formatMoney(grandTotal);
    }

    rows.forEach((row) => {
        const checkbox = row.querySelector('.item-check');
        const qtyInput = row.querySelector('.item-qty');

        // Keep Add and Qty in step, so an item with a quantity is never left out.
        checkbox.addEventListener('change', () => {
            if (checkbox.checked && (parseInt(qtyInput.value, 10) || 0) < 1) qtyInput.value = 1;
            updateSummary();
        });
        qtyInput.addEventListener('input', () => {
            checkbox.checked = (parseInt(qtyInput.value, 10) || 0) > 0;
            updateSummary();
        });

        row.querySelectorAll('.item-topping').forEach((topping) => {
            topping.addEventListener('change', updateSummary);
        });
    });

    updateSummary();
</script>
</body>
</html>
