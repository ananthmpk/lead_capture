<?php
require_once __DIR__ . '/../config.php';

session_name(SESSION_NAME);
session_start();


?>
<!DOCTYPE html>
<html lang="en" data-base="<?= h(rtrim(APP_BASE_URL, '/')) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Submit your enquiry and our team will get back to you promptly.">
    <title>Submit an Enquiry — LeadCapture</title>
    <link rel="stylesheet" href="<?= h(APP_BASE_URL) ?>/public/css/style.css">
</head>

<body class="form-hero">

    <div class="form-hero__bg"></div>

    <div class="form-hero__content">

        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar__inner">
                <span class="topbar__brand">LeadCapture</span>
                <nav class="topbar__nav">
                    <a href="<?= h(APP_BASE_URL) ?>/public/login.php" class="btn btn--ghost btn--sm">Dashboard Login
                        →</a>
                </nav>
            </div>
        </header>

        <!-- Hero heading -->
        <div class="form-hero__header">
            <h1>Get in Touch</h1>
            <p>Fill in your details and we'll reach out within 24 hours.</p>
        </div>

        <!-- Form card -->
        <div class="form-hero__card">

            <!-- Alert box -->
            <div id="form-alert" class="alert hidden" role="alert"></div>

            <div class="glass-card">
                <form id="lead-form" novalidate autocomplete="on">

                    <!-- Honeypot -->
                    <div class="hp-field" aria-hidden="true">
                        <label for="website">Leave this blank</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <!-- Name -->
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" maxlength="100" placeholder="enter your full name"
                            autocomplete="name" required>
                        <span class="field-error" id="error-name" role="alert"></span>
                    </div>

                    <!-- Email -->
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" maxlength="150" placeholder="enter your email"
                            autocomplete="email" required>
                        <span class="field-error" id="error-email" role="alert"></span>
                    </div>

                    <!-- Phone -->
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" maxlength="20" placeholder="enter your phone number"
                            autocomplete="tel" required>
                        <span class="field-error" id="error-phone" role="alert"></span>
                    </div>

                    <!-- Source -->
                    <div class="form-group">
                        <label for="source">How did you hear about us? *</label>
                        <select id="source" name="source" required>
                            <option value="">— Select a source —</option>
                            <option value="website">Website</option>
                            <option value="referral">Referral</option>
                            <option value="social">Social Media</option>
                            <option value="email">Email Campaign</option>
                            <option value="phone">Phone</option>
                            <option value="other">Other</option>
                        </select>
                        <span class="field-error" id="error-source" role="alert"></span>
                    </div>

                    <!-- Notes -->
                    <div class="form-group">
                        <label for="notes">Message / Notes</label>
                        <textarea id="notes" name="notes" maxlength="1000" placeholder="Tell us more about your enquiry"
                            rows="4"></textarea>
                        <span class="field-error" id="error-notes" role="alert"></span>
                    </div>

                    <button type="submit" id="submit-btn" class="btn btn--primary"
                        style="width:100%;margin-top:.5rem;padding:.75rem;font-size:.95rem">
                        Submit Enquiry →
                    </button>
                </form>
            </div>

        </div>

    </div>

    <script>
        var BASE = document.documentElement.dataset.base || '';

        document.getElementById('lead-form').addEventListener('submit', function (e) {
            e.preventDefault();

            var btn   = document.getElementById('submit-btn');
            var alert = document.getElementById('form-alert');
            btn.disabled = true;
            btn.textContent = 'Submitting…';
            alert.className = 'alert hidden';

            var data = {
                name:    document.getElementById('name').value,
                email:   document.getElementById('email').value,
                phone:   document.getElementById('phone').value,
                source:  document.getElementById('source').value,
                notes:   document.getElementById('notes').value,
                website: document.getElementById('website').value
            };

            fetch(BASE + '/leads', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                if (json.success) {
                    document.getElementById('lead-form').reset();
                    alert.textContent = 'Thank you! Your enquiry has been received.';
                    alert.className   = 'alert alert--success';
                } else {
                    alert.textContent = json.message || 'Something went wrong. Please try again.';
                    alert.className   = 'alert alert--error';
                }
            })
            .catch(function () {
                alert.textContent = 'Network error. Please check your connection and try again.';
                alert.className   = 'alert alert--error';
            })
            .finally(function () {
                btn.disabled    = false;
                btn.textContent = 'Submit Enquiry →';
            });
        });
    </script>
</body>

</html>