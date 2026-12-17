<?php
declare(strict_types=1);

function double_quotes() {
    return
    '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
          stroke="#f78b9c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
          class="lucide lucide-quote w-8 h-8 text-wheat-400/50 mb-4">
          <path d="M16 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"></path>
          <path d="M5 3a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2 1 1 0 0 1 1 1v1a2 2 0 0 1-2 2 1 1 0 0 0-1 1v2a1 1 0 0 0 1 1 6 6 0 0 0 6-6V5a2 2 0 0 0-2-2z"></path>
     </svg>';
}

require __DIR__ . '/../includes/common.php';

$errors  = [];
$callUs  = false;
$ordered = ($_GET['ordered'] ?? '') === '1';
$old     = ['name' => '', 'phone' => '', 'email' => '', 'items' => '', 'pickup' => '', 'notes' => ''];

$earliest = (new DateTimeImmutable('today'))->modify('+' . MIN_LEAD_DAYS . ' days');

$sent      = ($_GET['sent'] ?? '') === '1';
$msgErrors = [];
$msgFailed = false;
$msg       = ['name' => '', 'email' => '', 'message' => ''];
$isMessage = ($_POST['form'] ?? '') === 'message';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isMessage) {
    foreach ($msg as $field => $_) {
        $value = $_POST['msg_' . $field] ?? '';
        $msg[$field] = is_string($value) ? trim($value) : '';
    }

    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
    // Honeypot: people never see this field, so anything in it came from a bot.
    if (($_POST['website'] ?? '') !== '') {
        header('Location: ' . $path . '?sent=1#contact', true, 303);
        exit;
    }

    try {
        require __DIR__ . '/../includes/bootstrap.php';

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !csrf_valid($token)) {
            $msgErrors[] = 'Your form timed out or could not be verified, so your message was not sent. Please try again.';
        } else {
            if ($msg['name'] === '' || mb_strlen($msg['name']) > 100) {
                $msgErrors[] = 'Please enter your name.';
            }
            if (!filter_var($msg['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($msg['email']) > 254) {
                $msgErrors[] = 'Please enter a valid email address.';
            }
            if ($msg['message'] === '' || mb_strlen($msg['message']) > 2000) {
                $msgErrors[] = 'Please enter a message (up to 2000 characters).';
            }

            if (!$msgErrors) {
                // Saved first, so the message survives even if the email fails.
                db()->prepare('INSERT INTO messages (name, email, message) VALUES (?, ?, ?)')
                    ->execute([$msg['name'], $msg['email'], $msg['message']]);

                if (send_contact_email($msg['name'], $msg['email'], $msg['message'])) {
                    header('Location: ' . $path . '?sent=1#contact', true, 303);
                    exit;
                }
                $msgFailed = true;
            }
        }
    } catch (Throwable $ex) {
        error_log('Contact message failed: ' . $ex->getMessage());
        $msgFailed = true;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $_) {
        $value = $_POST[$field] ?? '';
        $old[$field] = is_string($value) ? trim($value) : '';
    }

    try {
        // Database/storage setup only happens once the form is submitted.
        require __DIR__ . '/../includes/bootstrap.php';

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !csrf_valid($token)) {
            // Nothing is validated or saved when the token check fails.
            $errors[] = 'Your form timed out or could not be verified, so your order was not sent. Please try submitting again.';
        } else {
            if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
                $errors[] = 'Please enter your name.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 254) {
                $errors[] = 'Please enter a valid email address.';
            }
            if (mb_strlen($old['phone']) > 40) {
                $errors[] = 'That phone number looks too long.';
            }
            if ($old['items'] === '' || mb_strlen($old['items']) > 2000) {
                $errors[] = 'Please tell us what you would like to order.';
            }
            if (mb_strlen($old['notes']) > 1000) {
                $errors[] = 'Please keep notes under 1000 characters.';
            }

            $pickup = DateTimeImmutable::createFromFormat('!Y-m-d', $old['pickup']);
            if (!$pickup || $pickup->format('Y-m-d') !== $old['pickup']) {
                $errors[] = 'Please choose a pickup date.';
            } elseif ($pickup < $earliest) {
                $errors[] = 'Orders need at least 2 full days notice. The earliest pickup date is '
                    . $earliest->format('l, F j') . '.';
            }

            if (!$errors) {
                db()->prepare(
                    'INSERT INTO orders (name, email, phone, items, pickup_date, notes)
                     VALUES (:name, :email, :phone, :items, :pickup, :notes)'
                )->execute([
                    ':name'   => $old['name'],
                    ':email'  => $old['email'],
                    ':phone'  => $old['phone'] !== '' ? $old['phone'] : null,
                    ':items'  => $old['items'],
                    ':pickup' => $old['pickup'],
                    ':notes'  => $old['notes'] !== '' ? $old['notes'] : null,
                ]);

                if (!send_order_email($old)) {
                    error_log('Order was saved, but the notification email could not be sent.');
                }

                // Post/redirect/get so a refresh can't resubmit the order.
                $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
                header('Location: ' . $path . '?ordered=1#contact', true, 303);
                exit;
            }
        }
    } catch (Throwable $ex) {
        error_log('Order submission failed: ' . $ex->getMessage());
        $callUs = true;
    }
}

// Fresh token for the form; if storage is unavailable, the form still renders.
try {
    $formToken = csrf_token();
} catch (Throwable $ex) {
    error_log('Could not create form token: ' . $ex->getMessage());
    $formToken = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fina's Bakery & Treats &dash; Homemade Baked Goods in Hollywood, FL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@300;400;500;600&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="icon" href="img/favicon.ico" sizes="any">
</head>
<body>

<header class="nav" id="nav">
    <div class="wrap">
        <a class="brand" href="#top">
            <img src="img/WhiskLogo.png" alt="">
            <span class="name">Fina's Bakery & Treats</span>
        </a>
        <ul>
            <li><a href="#about">About</a></li>
            <li><a href="#gallery">Gallery</a></li>
            <li><a href="#reviews">Reviews</a></li>
            <li><a class="pill" href="#contact">Order</a></li>
        </ul>
    </div>
</header>

<main id="top">
    <section class="hero hero-flush">
        <div class="wrap wrap-full">
            <h1>From our Kitchen<br><em>with Care</em></h1>
            <p>Fina's Bakery & Treats creates beautiful, delicious baked goods for every occasion &dash; from birthdays to
                thank-yous to treating yourself.</p>
            <div class="btns">
                <a class="pill btn-pink" href="#contact">Place an Order</a>
                <a class="pill btn-ghost" href="#about">About Us</a>
            </div>
        </div>
        <div class="scroll">SCROLL<br>⌄</div>
    </section>

    <section class="about" id="about">
        <div class="wrap grid">
            <div class="zoom main"><img src="img/about-baker.jpg" alt="Fina and the baker"></div>
            <div>
                <div class="eyebrow">About Us</div>
                <h2>About Fina's<br>Bakery and Treats</h2>
                <div class="spacer-24"></div>
                <p>Fina's Bakery and Treats began with a love of food, family, and bringing people together. Growing up
                    in a big family, I learned that food was about more than what was on the table. It was the care that
                    went into every homemade meal and the joy of sharing it.</p>
                <p>When my parents started their own food business, they inspired my love of creating, baking, and
                    entertaining. Those family traditions became the foundation for Fina's Bakery and Treats &dash; named in
                    honor of my mother, Fina's is a tribute to the love and inspiration she passed on to me.</p>
                <p>Our mission is to bake every treat to order from scratch, never from a mix box. We use real ingredients, premium products, low on sugar, no preservatives or artificial colors, so you get balanced flavor on each bite. Each order is freshly baked from our kitchen with care.</p>
                <p class="sig">Homemade with care, straight from our kitchen.</p>
                <div class="stats">
                    <div><b>100%</b><span>Made from scratch</span></div>
                    <div><b>Organic</b><span>Options available</span></div>
                    <div><b>Family</b><span>Recipes &amp; tradition</span></div>
                    <div><b>Every</b><span>Occasion welcomed</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="gallery" id="gallery">
        <div class="wrap">
            <div class="eyebrow center">The Gallery</div>
            <h2>A look inside our kitchen</h2>
            <div class="gal">
                <div class="zoom tall"><img src="img/tall-tower.jpg" alt="Chocolate Chip Cookies" title="Chocolate Chip Cookies"></div>
                <div class="zoom"><img src="img/brownie-cubes.jpg" alt="Brownies" title="Brownies"></div>
                <div class="zoom"><img src="img/cinnamon-blueberries.jpg" alt="Cinnamon roll with blueberries" title="Cinnamon roll with blueberries"></div>
                <div class="zoom tall"><img src="img/plate-cookies.jpeg" alt="Chocolate Chip Cookies" title="Chocolate Chip Cookies"></div>
                <div class="zoom"><img src="img/flax_hemp_sourdough.jpg" alt="Sourdough Bread with Hemp and Flax Seed" title="Sourdough Bread with Hemp and Flax Seed"></div>
                <div class="zoom"><img src="img/pumpkin.jpg" alt="Pumpkin cookies" title="Pumpkin cookies"></div>
                <div class="zoom"><img src="img/cookies.jpg" alt="Chocolate chip cookies" title="Chocolate chip cookies"></div>
                <div class="zoom wide"><img src="img/cinnamon-rolls.jpeg" alt="Cinnamon Rolls" title="Cinnamon Rolls"></div>
                <div class="zoom"><img src="img/chocolate-chip-muffins.jpg" alt="Chocolate Chip Muffins" title="Chocolate Chip Muffins"></div>
            </div>
        </div>
    </section>

    <section class="reviews" id="reviews">
        <div class="wrap">
            <div class="eyebrow center">Kind Words</div>
            <h2>Loved by our community</h2>
            <div class="carousel" id="carousel">
                <button type="button" class="car-btn prev" aria-label="Previous reviews">&#8249;</button>
                <div class="cards" tabindex="0" aria-label="Customer reviews">
                    <!-- Lily B. -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"My son Lucas and I can't get enough of your fresh-baked sweets, wishing you so much success!"</p>
                        <div class="stars">&starf;&starf;&starf;&starf;&starf;</div>
                        <div class="who">Lily B.</div>
                        <div class="role">Local Customer</div>
                    </div>
                    <!-- Janette Flores -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"Hands down the best, freshest baked brownies you will find in town!"</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Janette Flores</div>
                        <div class="role">Soleado Real Estate Group</div>
                    </div>
                    <!-- Sylvia -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"I love the rich flavor of the brownies and the fresh tiramisu is truly out of this world! Thank you!"</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Sylvia</div>
                        <div class="role">Qspa</div>
                    </div>
                    <!-- Monica A. -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"I absolutely loved the brownies! Rich, fudgy, fresh, with just a hint of coffee flavor that elevates the chocolate taste."</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Monica A.</div>
                        <div class="role"></div>
                    </div>
                    <!-- Yovanna -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"Nothing beats these warm, freshly baked brownies and cinnamon rolls. So delicious and full of flavor!"</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Yovanna</div>
                        <div class="role">yovicrafts</div>
                    </div>
                    <!-- Norma G. -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"These are the absolute best fresh-out-of-the-oven cookies in town! Thank you for putting so much care into your baking!"</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Norma G.</div>
                        <div class="role"></div>
                    </div>
                    <!-- Karla -->
                    <div class="card">
                        <?= double_quotes(); ?>
                        <p>"Freshly baked treats… simply delicious!!"</p>
                        <div class="stars">★★★★★</div>
                        <div class="who">Karla</div>
                        <div class="role"></div>
                    </div>

                </div>
                <button type="button" class="car-btn next" aria-label="Next reviews">&#8250;</button>
            </div>
        </div>
    </section>

    <section class="contact" id="contact">
        <div class="wrap grid">
            <div>
                <div class="eyebrow">Get in Touch</div>
                <h2>Send us a hello</h2>
                <p class="lead">We are a homemade bakery based in Hollywood, FL. Order online to reserve your treats for
                    any occasion.</p>
                <div class="info">
                    <div class="ico">⌖</div>
                    <div><b>Location</b><span>Hollywood, FL</span></div>
                </div>
                <div class="info">
                    <div class="ico">✆</div>
                    <div><b>Phone</b><span><a href="tel:+17542757237">(754) 275-7237</a></span></div>
                </div>
                <div class="ask">
                    <h3>Don't see what you're looking for?</h3>
                    <p>Reach out about other options, custom orders or a special event. We'd be happy to hear what you have in mind.</p>
                    <details<?= $sent || $msgErrors || $msgFailed ? ' open' : '' ?>>
                        <summary class="pill">Email us about a custom order</summary>
                        <form method="post" action="#contact">
                            <input type="hidden" name="form" value="message">
                            <input type="hidden" name="csrf_token" value="<?= e($formToken) ?>">
                            <div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
                            <?php if ($sent): ?>
                                <div class="notice ok" role="status">Thank you! Your message was sent, and we'll be in touch soon.</div>
                            <?php endif; ?>
                            <?php if ($msgFailed): ?>
                                <div class="notice err" role="alert">We're so sorry, we couldn't send your message right now.
                                    Please give us a call at <a href="tel:+17542757237"><?= e(PHONE_DISPLAY) ?></a>.</div>
                            <?php elseif ($msgErrors): ?>
                                <div class="notice err" role="alert">
                                    <ul><?php foreach ($msgErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                                </div>
                            <?php endif; ?>
                            <label for="msg_name">Name <i>*</i></label>
                            <input id="msg_name" name="msg_name" value="<?= e($msg['name']) ?>" maxlength="100" autocomplete="name" required>
                            <label for="msg_email">Email <i>*</i></label>
                            <input id="msg_email" type="email" name="msg_email" value="<?= e($msg['email']) ?>" maxlength="254" autocomplete="email" required>
                            <label for="msg_message">Message <i>*</i></label>
                            <textarea id="msg_message" name="msg_message" maxlength="2000" required><?= e($msg['message']) ?></textarea>
                            <button type="submit">Send Message</button>
                        </form>
                    </details>
                </div>
            </div>
            <form method="post" action="#contact">
                <input type="hidden" name="csrf_token" value="<?= e($formToken) ?>">
                <h3>Order Form</h3>
                <div class="hint">Orders need at least 2 full days notice before pickup.</div>
                <?php if ($ordered): ?>
                    <div class="notice ok" role="status">Thank you! We received your order and will be in touch soon.</div>
                <?php endif; ?>
                <?php if ($callUs): ?>
                    <div class="notice err" role="alert">We're so sorry, we couldn't take your order online right now.
                        Please give us a call at <a href="tel:+17542757237"><?= e(PHONE_DISPLAY) ?></a> and we'll be happy to take it by phone.</div>
                <?php elseif ($errors): ?>
                    <div class="notice err" role="alert">
                        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <div class="row">
                    <div><label for="name">Name <i>*</i></label><input id="name" name="name" value="<?= e($old['name']) ?>" maxlength="100" placeholder="Jane Doe" required></div>
                    <div><label for="phone">Phone</label><input id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="40" placeholder="(754) 275-7237"></div>
                </div>
                <label for="email">Email <i>*</i></label><input id="email" type="email" name="email" value="<?= e($old['email']) ?>" maxlength="254" placeholder="jane@example.com" required>
                <label for="items">What would you like? <i>*</i></label>
                <textarea id="items" name="items" maxlength="2000" placeholder="2x Brownies, 6x Cookies, 4x Cinnamon Rolls, 1x Tiramisu..." required><?= e($old['items']) ?></textarea>
                <div class="row">
                    <div><label for="pickup">Pickup Date <i>*</i></label><input type="date" id="pickup" name="pickup" value="<?= e($old['pickup']) ?>" min="<?= e($earliest->format('Y-m-d')) ?>" required></div>
                    <div>
                        <label for="notes">Notes (optional)</label>
                        <input id="notes" name="notes" value="<?= e($old['notes']) ?>" maxlength="1000" placeholder="Allergies, special requests...">
                    </div>
                </div>
                <button type="submit">Submit Order</button>
            </form>
        </div>
    </section>
</main>

<footer>
    <div class="wrap">
        <div class="cols">
            <div>
                <a class="brand brand-footer" href="#top">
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
                    <li><a href="#about">About Us</a></li>
                    <li><a href="#gallery">Gallery</a></li>
                    <li><a href="#contact">Order</a></li>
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
    const nav = document.getElementById('nav');
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 40);
    addEventListener('scroll', onScroll);
    onScroll();

    const carousel = document.getElementById('carousel');
    if (carousel) {
        const track = carousel.querySelector('.cards');
        const prev = carousel.querySelector('.prev');
        const next = carousel.querySelector('.next');
        const step = () => {
            const card = track.querySelector('.card');
            return card.offsetWidth + parseFloat(getComputedStyle(track).columnGap || 0);
        };
        const update = () => {
            prev.disabled = track.scrollLeft <= 2;
            next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
        };
        prev.addEventListener('click', () => track.scrollBy({left: -step(), behavior: 'smooth'}));
        next.addEventListener('click', () => track.scrollBy({left: step(), behavior: 'smooth'}));
        track.addEventListener('scroll', update, {passive: true});
        addEventListener('resize', update);
        update();
    }
</script>
</body>
</html>
