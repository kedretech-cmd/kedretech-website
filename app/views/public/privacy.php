<?= partial('page_head', ['title' => 'Privacy policy', 'lead' => 'What we collect, why, and how we protect it.', 'crumbs' => [['Privacy', null]]]) ?>
<section class="kt-section"><div class="container"><div class="kt-prose">
<h2>What we collect</h2>
<p>When you place an order, create an account or send a message we collect the details you give us: your name, e-mail address, phone number, Telegram username (optional), information about your project and any files you upload. We also store a one-way scrambled (hashed) version of your IP address to stop spam and abuse. We do not use advertising trackers.</p>
<h2>Why we use it</h2>
<p>We use your details only to review and deliver your project, reply to your messages, send updates about your order and keep our records. We never sell or rent your information.</p>
<h2>Who can see it</h2>
<p>Only <?= e(site_name()) ?> staff who work on your order can see your information and files. Uploaded files are stored outside the public part of the website and can only be opened by you and our team.</p>
<h2>How long we keep it</h2>
<p>We keep order records for as long as needed for the project, support and accounting. You can delete your account at any time from your profile; your order records then remain with us without a login attached. To have an order and its files removed, contact us.</p>
<h2>Security</h2>
<p>Passwords are stored as secure hashes, the site uses encrypted connections (HTTPS), and access for staff is limited by role.</p>
<h2>Contact</h2>
<p>Questions about your data: <?= e(setting('contact_email')) ?> or <?= e(setting('contact_phone')) ?>.</p>
</div></div></section>
