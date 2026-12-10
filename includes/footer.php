<?php
// Automatically detect if the current page is inside a subfolder like /customer/
$base_path = '';

if (strpos($_SERVER['PHP_SELF'], '/customer/') !== false || strpos($_SERVER['PHP_SELF'], '/backend/') !== false) {
    $base_path = '../';
} elseif (strpos($_SERVER['PHP_SELF'], '/frontend/php/') !== false) {
    $base_path = '../../';
}

// Fetch dynamic categories from your products table
$footer_categories = [];
if (isset($pdo)) {
    try {
        $cat_stmt = $pdo->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC LIMIT 6");
        $footer_categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        $footer_categories = ['Women', 'Men'];
    }
}
if (empty($footer_categories)) {
    $footer_categories = ['Women', 'Men'];
}
?>
<!-- Footer -->
<footer class="bg3 p-t-75 p-b-32">
    <div class="container">
        <div class="row">
            <!-- 1. Dynamic Categories -->
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Categories</h4>
                <ul>
                    <?php foreach ($footer_categories as $cat): ?>
                        <li class="p-b-10">
                            <a href="<?php echo $base_path; ?>frontend/php/product.php?category=<?php echo urlencode(strtolower($cat)); ?>" class="stext-107 cl7 hov-cl1 trans-04">
                                <?php echo htmlspecialchars(ucfirst($cat)); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- 2. Working Help Links -->
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Help</h4>
                <ul>
                    <li class="p-b-10">
                        <a href="<?php echo $base_path; ?>customer/my-orders.php" class="stext-107 cl7 hov-cl1 trans-04">Track Order</a>
                    </li>
                    <li class="p-b-10">
                        <a href="<?php echo $base_path; ?>frontend/php/about.php#shipping" class="stext-107 cl7 hov-cl1 trans-04">Shipping Info</a>
                    </li>
                    <li class="p-b-10">
                        <a href="<?php echo $base_path; ?>frontend/php/contact.php" class="stext-107 cl7 hov-cl1 trans-04">FAQs & Support</a>
                    </li>
                </ul>
            </div>

            <!-- 3. Real Store Info -->
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">GET IN TOUCH</h4>
                <p class="stext-107 cl7 size-201">
                  Any questions? Let us know in store at 8th floor, 379 Hudson St, New York, NY 10018 or call us on (+1) 96 716 6879 <a href="mailto:support@cozastore.site.je" class="cl7 hov-cl1">support@cozastore.site.je</a>
                </p>
                <div class="p-t-27">
                    <a href="https://facebook.com" target="_blank" rel="noopener" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-facebook"></i></a>
                    <a href="https://instagram.com" target="_blank" rel="noopener" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-instagram"></i></a>
                    <a href="https://pinterest.com" target="_blank" rel="noopener" class="fs-18 cl7 hov-cl1 trans-04 m-r-16"><i class="fa fa-pinterest-p"></i></a>
                </div>
            </div>

            <!-- 4. Working Newsletter Form -->
            <div class="col-sm-6 col-lg-3 p-b-50">
                <h4 class="stext-301 cl0 p-b-30">Newsletter</h4>
                <form id="footerNewsletterForm">
                    <div class="wrap-input1 w-full p-b-4">
                        <input class="input1 bg-none plh1 stext-107 cl7" type="email" name="email" id="newsletterEmail" placeholder="email@example.com" required>
                        <div class="focus-input1 trans-04"></div>
                    </div>
                    <div class="p-t-18">
                        <button type="submit" id="newsletterBtn" class="flex-c-m stext-101 cl0 size-103 bg1 bor1 hov-btn2 p-lr-15 trans-04">
                            Subscribe
                        </button>
                    </div>
                    <div id="newsletterMsg" class="stext-107 p-t-10" style="display:none;"></div>
                </form>
            </div>
        </div>

        <div class="p-t-40">
            <div class="flex-c-m flex-w p-b-18">
                <a href="#paymentInfoModal" data-toggle="modal" data-bs-toggle="modal" class="m-all-1" title="PayPal Accepted">
                    <img src="<?php echo $base_path; ?>assests/images/icons/icon-pay-01.png" alt="PayPal">
                </a>
                <a href="#paymentInfoModal" data-toggle="modal" data-bs-toggle="modal" class="m-all-1" title="VISA Accepted">
                    <img src="<?php echo $base_path; ?>assests/images/icons/icon-pay-02.png" alt="VISA">
                </a>
                <a href="#paymentInfoModal" data-toggle="modal" data-bs-toggle="modal" class="m-all-1" title="MasterCard Accepted">
                    <img src="<?php echo $base_path; ?>assests/images/icons/icon-pay-03.png" alt="MasterCard">
                </a>
                <a href="#paymentInfoModal" data-toggle="modal" data-bs-toggle="modal" class="m-all-1" title="American Express Accepted">
                    <img src="<?php echo $base_path; ?>assests/images/icons/icon-pay-04.png" alt="American Express">
                </a>
                <a href="#paymentInfoModal" data-toggle="modal" data-bs-toggle="modal" class="m-all-1" title="Discover Accepted">
                    <img src="<?php echo $base_path; ?>assests/images/icons/icon-pay-05.png" alt="Discover">
                </a>
            </div>
            <p class="stext-107 cl6 txt-center">
                Copyright © <?php echo date('Y'); ?> CozaStore. All rights reserved. | 
                <a href="<?php echo $base_path; ?>frontend/php/about.php#privacy" class="cl6 hov-cl1">Privacy Policy</a> · 
                <a href="<?php echo $base_path; ?>frontend/php/about.php#terms" class="cl6 hov-cl1">Terms of Service</a>
            </p>
        </div>
    </div>
</footer>

<!-- Accepted Payment Methods Modal -->
<div class="modal fade" id="paymentInfoModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius: 12px;">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Accepted Payment Methods</h5>
                <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">All transactions at CozaStore are encrypted and secure. You can choose any of the following options at checkout:</p>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa fa-credit-card mr-2 text-primary"></i> Credit & Debit Cards (Visa, MasterCard, Amex, Discover)</span>
                        <span class="badge badge-success bg-success text-white">Active</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa fa-paypal mr-2 text-info"></i> PayPal Express Checkout</span>
                        <span class="badge badge-success bg-success text-white">Active</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="fa fa-money mr-2 text-success"></i> Cash on Delivery (COD)</span>
                        <span class="badge badge-success bg-success text-white">Active</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('footerNewsletterForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('newsletterBtn');
        const msg = document.getElementById('newsletterMsg');
        const emailInput = document.getElementById('newsletterEmail');

        btn.disabled = true;
        btn.textContent = 'Subscribing...';

        const formData = new FormData();
        formData.append('email', emailInput.value);

        fetch('<?php echo $base_path; ?>frontend/php/subscribe.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            msg.style.display = 'block';
            msg.style.color = (data.status === 'success') ? '#4ade80' : (data.status === 'info' ? '#60a5fa' : '#f87171');
            msg.textContent = data.message;
            if (data.status === 'success') {
                emailInput.value = '';
            }
        })
        .catch(() => {
            msg.style.display = 'block';
            msg.style.color = '#f87171';
            msg.textContent = 'Network error. Please try again.';
        })
        .finally(() => {
            btn.disabled = false;
            btn.textContent = 'Subscribe';
        });
    });
});
</script>