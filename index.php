<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="index.css">
    <link rel="icon" type="image/x-icon" href="img/2323.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cathedral Management System - Login</title>
</head>
<body>

<!-- ── HEADER ─────────────────────────────────────────────────────────── -->
<header class="header">
    <img class="pic" src="img/2323.png" alt="logo">
    <h2 class="logo">Cathedral Management System</h2>
</header>

<!-- ── HERO SECTION ───────────────────────────────────────────────────── -->
<section class="hero">

    <!-- LEFT: Bulletin Board -->
    <div class="bulletin-board">
        <div class="bulletin-header">
            <i class="fa-solid fa-thumbtack"></i>
            <span>Bulletin Board</span>
        </div>
        <div class="bulletin-body">
            <div class="bulletin-item">
                <div class="bulletin-dot"></div>
                <div>
                    <p class="bulletin-title">Sunday Mass Schedule</p>
                    <p class="bulletin-sub">6:00 AM · 8:00 AM · 10:00 AM · 5:00 PM</p>
                </div>
            </div>
            <div class="bulletin-item">
                <div class="bulletin-dot"></div>
                <div>
                    <p class="bulletin-title">Baptism Registration</p>
                    <p class="bulletin-sub">Every 1st Saturday of the month</p>
                </div>
            </div>
            <div class="bulletin-item">
                <div class="bulletin-dot"></div>
                <div>
                    <p class="bulletin-title">Wedding Inquiry</p>
                    <p class="bulletin-sub">Contact the parish office for schedules</p>
                </div>
            </div>
            <div class="bulletin-item">
                <div class="bulletin-dot"></div>
                <div>
                    <p class="bulletin-title">Fiesta Celebration</p>
                    <p class="bulletin-sub">Coming soon — stay tuned!</p>
                </div>
            </div>
            <div class="bulletin-item">
                <div class="bulletin-dot" style="background:#f96d00;"></div>
                <div>
                    <p class="bulletin-title">Office Hours</p>
                    <p class="bulletin-sub">Mon–Sat: 8:00 AM – 5:00 PM</p>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Login Card -->
    <div class="login-card">
        <div class="login-logo">
            <img src="img/2323.png" alt="logo">
        </div>
        <h2>Cathedral Management System</h2>
        <p class="login-sub">Sign in to your account</p>

        <?php if (isset($_GET['error'])): ?>
            <?php
            $msgs = [
                'empty_all'     => 'Please enter username and password.',
                'empty_user'    => 'Username is required.',
                'empty_pass'    => 'Password is required.',
                'wrong_pass'    => 'Incorrect password.',
                'user_not_found'=> 'User not found.',
            ];
            $msg = $msgs[$_GET['error']] ?? 'An error occurred.';
            ?>
            <div class="alert-error">
                <i class="fa fa-circle-exclamation"></i> <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <form action="authenticate.php" method="POST">
            <div class="input-group">
                <i class="fa fa-user"></i>
                <input type="text" name="user" placeholder="Username" required>
            </div>
            <div class="input-group">
                <i class="fa fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit">
                <i class="fa fa-right-to-bracket"></i> Login
            </button>
        </form>
    </div>

</section>

<!-- ── DONATION SECTION ───────────────────────────────────────────────── -->
<section class="donate-section">

    <div class="donate-header">
        <div class="donate-header-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
        <div>
            <h2>Support Our Parish</h2>
            <p>Your generosity helps maintain our cathedral, fund community programs, and serve those in need.</p>
        </div>
    </div>

    <div class="donate-cards">

        <!-- GCash -->
        <div class="donate-card">
            <div class="donate-card-top gcash-top">
                <div class="donate-fallback-icon gcash-icon"><i class="fa-solid fa-mobile-screen-button"></i></div>
                <span class="donate-method-label">GCash</span>
            </div>
            <div class="donate-card-body">
                <div class="donate-qr-box">
                    <div class="donate-qr-placeholder">
                        <i class="fa-solid fa-qrcode"></i>
                        <span>Place QR Here</span>
                    </div>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Account Name</span>
                    <span class="donate-detail-value">IFI Cathedral Parish</span>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">GCash Number</span>
                    <span class="donate-detail-value copy-text" onclick="copyText(this)" title="Click to copy">
                        0917 123 4567 <i class="fa-regular fa-copy"></i>
                    </span>
                </div>
            </div>
        </div>

        <!-- Bank Transfer -->
        <div class="donate-card">
            <div class="donate-card-top bank-top">
                <div class="donate-fallback-icon bank-icon"><i class="fa-solid fa-building-columns"></i></div>
                <span class="donate-method-label">Bank Transfer</span>
            </div>
            <div class="donate-card-body">
                <div class="donate-qr-box">
                    <div class="donate-qr-placeholder">
                        <i class="fa-solid fa-qrcode"></i>
                        <span>Place QR Here</span>
                    </div>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Bank</span>
                    <span class="donate-detail-value">BDO / BPI</span>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Account Name</span>
                    <span class="donate-detail-value">IFI Cathedral Parish</span>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Account No.</span>
                    <span class="donate-detail-value copy-text" onclick="copyText(this)" title="Click to copy">
                        1234 5678 9012 <i class="fa-regular fa-copy"></i>
                    </span>
                </div>
            </div>
        </div>

        <!-- Maya -->
        <div class="donate-card">
            <div class="donate-card-top maya-top">
                <div class="donate-fallback-icon maya-icon"><i class="fa-solid fa-wallet"></i></div>
                <span class="donate-method-label">Maya</span>
            </div>
            <div class="donate-card-body">
                <div class="donate-qr-box">
                    <div class="donate-qr-placeholder">
                        <i class="fa-solid fa-qrcode"></i>
                        <span>Place QR Here</span>
                    </div>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Account Name</span>
                    <span class="donate-detail-value">IFI Cathedral Parish</span>
                </div>
                <div class="donate-detail-row">
                    <span class="donate-detail-label">Maya Number</span>
                    <span class="donate-detail-value copy-text" onclick="copyText(this)" title="Click to copy">
                        0999 876 5432 <i class="fa-regular fa-copy"></i>
                    </span>
                </div>
            </div>
        </div>

    </div>

    <p class="donate-note">
        <i class="fa-solid fa-circle-info"></i>
        After donating, please send your proof of payment to the parish office.
        All donations are acknowledged and go directly to parish programs.
    </p>

</section>

<!-- ── INFO SECTION ───────────────────────────────────────────────────── -->
<section class="info-section">

    <!-- Mission -->
    <div class="info-card">
        <div class="info-icon"><i class="fa-solid fa-cross"></i></div>
        <h3>Our Mission</h3>
        <p>To proclaim the Gospel of Jesus Christ through sacramental celebrations, faith formation, and community service. We are committed to nurturing a vibrant Catholic community rooted in prayer, charity, and the love of God.</p>
        <ul class="info-list">
            <li><i class="fa-solid fa-check"></i> Sacramental ministry</li>
            <li><i class="fa-solid fa-check"></i> Faith formation programs</li>
            <li><i class="fa-solid fa-check"></i> Community outreach</li>
        </ul>
    </div>

    <!-- Vision -->
    <div class="info-card">
        <div class="info-icon"><i class="fa-solid fa-dove"></i></div>
        <h3>Our Vision</h3>
        <p>A dynamic and unified Catholic community that lives out the Gospel values, fosters spiritual growth, and becomes a beacon of hope, compassion, and service in the diocese and beyond.</p>
        <ul class="info-list">
            <li><i class="fa-solid fa-check"></i> Spiritual excellence</li>
            <li><i class="fa-solid fa-check"></i> Unified parish family</li>
            <li><i class="fa-solid fa-check"></i> Diocesan leadership</li>
        </ul>
    </div>

    <!-- Merchandise -->
    <div class="info-card merch-card">
        <div class="info-icon"><i class="fa-solid fa-store"></i></div>
        <h3>Parish Merchandise</h3>
        <p>Support the cathedral with our official parish merchandise. All proceeds go to church maintenance and community programs.</p>
        <div class="merch-grid">
            <div class="merch-item">
                <div class="merch-img"><i class="fa-solid fa-shirt"></i></div>
                <span>Parish Shirt</span>
            </div>
            <div class="merch-item">
                <div class="merch-img"><i class="fa-solid fa-book-bible"></i></div>
                <span>Prayer Book</span>
            </div>
            <div class="merch-item">
                <div class="merch-img"><i class="fa-solid fa-star-of-life"></i></div>
                <span>Rosary</span>
            </div>
            <div class="merch-item">
                <div class="merch-img"><i class="fa-solid fa-mug-hot"></i></div>
                <span>Parish Mug</span>
            </div>
        </div>
    </div>

</section>

<!-- ── FOOTER ─────────────────────────────────────────────────────────── -->
<footer class="footer">
    <p>© <?php echo date('Y'); ?> Cathedral Management System · All rights reserved</p>
</footer>

<script>
  window.addEventListener("load", function () {
    document.body.classList.add("page-loaded");
  });

  function copyText(el) {
    const text = el.innerText.replace(/\s*\uf0c5\s*$/, '').trim(); // strip icon char
    navigator.clipboard.writeText(text).then(() => {
      el.classList.add('copied');
      const orig = el.innerHTML;
      el.innerHTML = '<i class="fa-solid fa-check"></i> Copied!';
      setTimeout(() => {
        el.innerHTML = orig;
        el.classList.remove('copied');
      }, 2000);
    });
  }
</script>
</body>
</html>