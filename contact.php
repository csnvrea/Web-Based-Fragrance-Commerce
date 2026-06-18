<?php
$page_title = 'Contact';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/db.php';
include_once __DIR__ . '/includes/functions.php';

$errors  = [];
$success = false;
$contact_name    = '';
$contact_email   = '';
$contact_subject = '';
$contact_message = '';

if (isset($_POST['send_message'])) {

    $contact_name    = trim($_POST['contact_name']    ?? '');
    $contact_email   = trim($_POST['contact_email']   ?? '');
    $contact_subject = trim($_POST['contact_subject'] ?? '');
    $contact_message = trim($_POST['contact_message'] ?? '');

    if (empty($contact_name))    $errors[] = "Your name is required.";
    if (empty($contact_email))   $errors[] = "Your email is required.";
    if (empty($contact_subject)) $errors[] = "A subject is required.";
    if (empty($contact_message)) $errors[] = "Your message is required.";

    if (!empty($contact_name) && !preg_match('/^[\p{L}\s\-\'\.]+$/u', $contact_name)) {
        $errors[] = "Name contains invalid characters.";
    }
    if (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!empty($contact_message) && strlen($contact_message) < 10) {
        $errors[] = "Message is too short. Please write at least 10 characters.";
    }
    if (!empty($contact_subject) && strlen($contact_subject) > 100) {
        $errors[] = "Subject is too long (max 100 characters).";
    }

    $spam_words    = ['viagra', 'casino', 'lottery', 'click here', 'free money'];
    $message_lower = strtolower($contact_message);
    foreach ($spam_words as $spam) {
        if (strpos($message_lower, $spam) !== false) {
            $errors[] = "Your message was flagged. Please revise it.";
            break;
        }
    }

    if (empty($errors)) {
        $user_id = current_user_id();
        $stmt = mysqli_prepare($conn,
            "INSERT INTO contact_messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "issss", $user_id, $contact_name, $contact_email, $contact_subject, $contact_message);
        mysqli_stmt_execute($stmt);
        $success = true;
    }
}

date_default_timezone_set('Asia/Manila');
$current_day  = date('l');
$current_time = date('h:i A');
$hour         = (int)date('H');
$day_num      = (int)date('N');
$is_open      = ($day_num >= 1 && $day_num <= 5 && $hour >= 9 && $hour < 18);

$contact_info = [
    'Maison'   => 'Delina Universe',
    'Email'    => 'contact@delinastore.com',
    'Phone'    => '+63 912 345 6789',
    'Hours'    => 'Mon&ndash;Fri, 9AM&ndash;6PM (PHT)',
];

$faqs = [
    'How long does shipping take?'   => 'Complimentary standard shipping takes 3&ndash;5 business days. Express options are available at checkout.',
    'Can I return a fragrance?'      => 'Unopened items may be returned within 30 days of purchase with original packaging intact.',
    'Are your fragrances authentic?' => 'Every fragrance is sourced directly from the maison. All items are 100% authentic with certificate.',
    'Do you offer gift wrapping?'    => 'Yes, complimentary gift wrapping is available on all orders. Select the option at checkout.',
];
?>

<div class="inner-page">
<div class="inner-page-wrap">

    <!-- Breadcrumb -->
    <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="/delina_store/index.php">Home</a>
        <span class="breadcrumb-sep" aria-hidden="true">&#47;</span>
        <span>Contact</span>
    </nav>

    <div class="page-header reveal">
        <p class="page-header-eyebrow">Get in Touch</p>
        <h1 class="page-header-title">Contact Us</h1>
        <p class="page-header-sub">
            Today is <?php echo $current_day; ?> &middot; Local time <?php echo $current_time; ?>
        </p>
    </div>

    <div class="row g-5" style="margin-bottom:80px;">

        <!-- Left: Contact form -->
        <div class="col-lg-7 reveal">

            <?php if ($success): ?>
                <div class="alert-success glass-card" role="status" aria-live="polite">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
                        <i class="fa-solid fa-circle-check" style="color:var(--success);font-size:24px;" aria-hidden="true"></i>
                        <p style="font-family:var(--ff-display);font-size:24px;font-style:italic;color:var(--ink);margin:0;">
                            Message Sent
                        </p>
                    </div>
                    <p style="font-size:11px;color:var(--ink3);line-height:2;margin-bottom:8px;">
                        Thank you, <?php echo htmlspecialchars($contact_name); ?>.<br>
                        We will reply to <?php echo htmlspecialchars($contact_email); ?> within 24 hours.
                    </p>
                    <p style="font-size:9px;color:var(--blush3);letter-spacing:0.05em;">
                        Sent on <?php echo date('F d, Y \a\t h:i A'); ?>
                    </p>
                </div>

            <?php else: ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert-error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p>&bull; <?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/delina_store/contact.php" aria-label="Contact form">
                    <div class="field-group">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="field-label" for="contact_name">Your Name <span aria-hidden="true">*</span></label>
                                <input type="text" id="contact_name" name="contact_name" class="field-input"
                                       autocomplete="name" required
                                       value="<?php echo isset($_POST['contact_name']) ? htmlspecialchars($_POST['contact_name']) : ''; ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label" for="contact_email">Email Address <span aria-hidden="true">*</span></label>
                                <input type="email" id="contact_email" name="contact_email" class="field-input"
                                       autocomplete="email" required
                                       value="<?php echo isset($_POST['contact_email']) ? htmlspecialchars($_POST['contact_email']) : ''; ?>">
                            </div>
                        </div>

                        <div>
                            <label class="field-label" for="contact_subject">Subject <span aria-hidden="true">*</span></label>
                            <input type="text" id="contact_subject" name="contact_subject" class="field-input"
                                   required maxlength="100"
                                   value="<?php echo isset($_POST['contact_subject']) ? htmlspecialchars($_POST['contact_subject']) : ''; ?>">
                        </div>

                        <div>
                            <label class="field-label" for="contact_message">Message <span aria-hidden="true">*</span></label>
                            <textarea id="contact_message" name="contact_message"
                                      rows="6" class="field-textarea" required
                                      oninput="document.getElementById('charCount').textContent=this.value.length"><?php echo isset($_POST['contact_message']) ? htmlspecialchars($_POST['contact_message']) : ''; ?></textarea>
                            <p style="font-size:9px;color:var(--blush3);margin-top:6px;">
                                <span id="charCount"><?php echo isset($_POST['contact_message']) ? strlen($_POST['contact_message']) : '0'; ?></span> characters
                            </p>
                        </div>

                        <button type="submit" name="send_message"
                                class="btn-primary-rose" style="align-self:flex-start;">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            Send Message
                        </button>

                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Right: Contact details -->
        <div class="col-lg-5 reveal reveal-delay-2">
            <div class="glass-card" style="margin-bottom:20px;">

                <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;
                           color:var(--rose);margin-bottom:24px;font-family:var(--ff-sans);">
                    Our Details
                </p>

                <?php foreach ($contact_info as $label => $value): ?>
                    <div style="margin-bottom:22px;">
                        <p class="info-box-label"><?php echo htmlspecialchars($label); ?></p>
                        <p class="info-box-value"><?php echo $value; ?></p>
                    </div>
                <?php endforeach; ?>

                <?php if ($is_open): ?>
                    <span class="status-open">
                        <i class="fa-solid fa-circle" style="font-size:8px;" aria-hidden="true"></i>
                        Currently Open
                    </span>
                <?php else: ?>
                    <span class="status-closed">
                        <i class="fa-solid fa-circle" style="font-size:8px;" aria-hidden="true"></i>
                        Currently Closed
                    </span>
                <?php endif; ?>
            </div>

            <!-- Quick links -->
            <div class="glass-card">
                <p style="font-size:9px;letter-spacing:0.3em;text-transform:uppercase;
                           color:var(--rose);margin-bottom:20px;font-family:var(--ff-sans);">
                    Quick Links
                </p>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <a href="/delina_store/shop.php" style="font-size:11px;color:var(--rose2);display:flex;align-items:center;gap:8px;transition:color .3s;"
                       onmouseover="this.style.color='var(--rose3)'" onmouseout="this.style.color='var(--rose2)'">
                        <i class="fa-solid fa-arrow-right" style="font-size:9px;" aria-hidden="true"></i>
                        Browse Fragrances
                    </a>
                    <a href="/delina_store/cart.php" style="font-size:11px;color:var(--rose2);display:flex;align-items:center;gap:8px;transition:color .3s;"
                       onmouseover="this.style.color='var(--rose3)'" onmouseout="this.style.color='var(--rose2)'">
                        <i class="fa-solid fa-arrow-right" style="font-size:9px;" aria-hidden="true"></i>
                        Your Bag
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="reveal">
        <p class="page-header-eyebrow">Common Questions</p>
        <h2 style="font-family:var(--ff-display);font-size:clamp(28px,3vw,40px);font-weight:700;
                   font-style:italic;color:var(--ink);margin-bottom:44px;line-height:1.2;">
            Frequently Asked
        </h2>

        <div class="row g-3">
            <?php foreach ($faqs as $question => $answer): ?>
                <div class="col-md-6">
                    <div class="glass-card reveal" style="height:100%;">
                        <p style="font-family:var(--ff-display);font-size:16px;font-style:italic;
                                  color:var(--ink);margin-bottom:12px;line-height:1.4;">
                            <?php echo htmlspecialchars($question); ?>
                        </p>
                        <p style="font-size:11px;color:var(--ink3);line-height:1.9;
                                  letter-spacing:0.04em;margin:0;">
                            <?php echo $answer; ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
