<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact Us | Visit Ethiopia';
$submitted = false;
$error = '';
$name = '';
$email = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please fill in your name, a valid email address, and your message.';
    } else {
        $submitted = true;
        $name = '';
        $email = '';
        $message = '';
    }
}

include __DIR__ . '/includes/public_header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="fw-bold mb-2">Contact Visit Ethiopia</h1>
        <p class="mb-0 text-white-75">Have a question about a tour package or custom trip? Reach out to our team.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-4">
                        <h4 class="section-title mb-3">Get in Touch</h4>
                        <p class="text-muted">We are happy to help you plan your itinerary across Ethiopia.</p>
                        <ul class="list-unstyled d-grid gap-3 mt-4 mb-0">
                            <li class="d-flex gap-3">
                                <i class="bi bi-geo-alt fs-4 text-success"></i>
                                <div><strong>Office</strong><div class="text-muted small">Addis Ababa, Ethiopia</div></div>
                            </li>
                            <li class="d-flex gap-3">
                                <i class="bi bi-telephone fs-4 text-success"></i>
                                <div><strong>Phone</strong><div class="text-muted small">+251 11 000 0000</div></div>
                            </li>
                            <li class="d-flex gap-3">
                                <i class="bi bi-envelope fs-4 text-success"></i>
                                <div><strong>Email</strong><div class="text-muted small">info@visitethiopia.local</div></div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="section-title mb-3">Send Us a Message</h4>

                        <?php if ($submitted): ?>
                            <div class="alert alert-success">
                                Thank you for contacting us! Your message has been validated. (Configure email/SMTP on your live server to deliver inquiries.)
                            </div>
                        <?php endif; ?>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger"><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Full Name</label>
                                <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Message</label>
                                <textarea name="message" class="form-control" rows="5" required><?= e($message) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-success px-4">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
