<?php
/**
 * ==============================================================================
 * Abyssinian Tour Operator — Master Site Settings & Account Configuration
 * Location: public/admin/settings.php
 * ==============================================================================
 */

$activePage = 'settings';
$pageTitle  = 'Website Settings & Configuration';

require_once __DIR__ . '/header.php';
$pdo = get_db();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        set_flash('error', 'Security session expired. Please try again.');
        header('Location: /admin/settings.php');
        exit;
    }

    $formType = $_POST['form_type'] ?? '';

    // 1. General Site & Contact Settings Update
    if ($formType === 'site_settings') {
        $settingsToSave = [
            'site_name'            => trim($_POST['site_name'] ?? ''),
            'tagline'              => trim($_POST['tagline'] ?? ''),
            'phone_primary'        => trim($_POST['phone_primary'] ?? ''),
            'phone_display'        => trim($_POST['phone_display'] ?? ''),
            'phone_office'         => trim($_POST['phone_office'] ?? ''),
            'phone_office_display' => trim($_POST['phone_office_display'] ?? ''),
            'whatsapp'             => trim($_POST['whatsapp'] ?? ''),
            'email_general'        => trim($_POST['email_general'] ?? ''),
            'email_booking'        => trim($_POST['email_booking'] ?? ''),
            'email_b2b'            => trim($_POST['email_b2b'] ?? ''),
            'office_address'       => trim($_POST['office_address'] ?? ''),
            'office_hours'         => trim($_POST['office_hours'] ?? ''),
            'years_experience'     => trim($_POST['years_experience'] ?? ''),
            'rating_display'       => trim($_POST['rating_display'] ?? ''),
            'total_expeditions'    => trim($_POST['total_expeditions'] ?? ''),
            'meta_default_title'   => trim($_POST['meta_default_title'] ?? ''),
            'meta_default_description' => trim($_POST['meta_default_description'] ?? '')
        ];

        foreach ($settingsToSave as $k => $v) {
            update_setting($k, $v);
        }

        set_flash('success', 'Website configuration successfully updated.');
        header('Location: /admin/settings.php');
        exit;
    }

    // 2. Change Admin Account / Password
    if ($formType === 'admin_account') {
        $userId       = $_SESSION['admin_user_id'] ?? 1;
        $fullName     = trim($_POST['full_name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $currPassword = $_POST['current_password'] ?? '';
        $newPassword  = $_POST['new_password'] ?? '';
        $confirmPass  = $_POST['confirm_password'] ?? '';

        // Verify current password
        $stmt = $pdo->prepare("SELECT password_hash FROM admin_users WHERE id = ?");
        $stmt->execute([$userId]);
        $currentHash = $stmt->fetchColumn();

        if (!$currentHash || !password_verify($currPassword, $currentHash)) {
            set_flash('error', 'Your current password was incorrect. Profile not updated.');
            header('Location: /admin/settings.php');
            exit;
        }

        if (!empty($newPassword)) {
            if (strlen($newPassword) < 8) {
                set_flash('error', 'New password must be at least 8 characters long.');
                header('Location: /admin/settings.php');
                exit;
            }
            if ($newPassword !== $confirmPass) {
                set_flash('error', 'New password and confirmation do not match.');
                header('Location: /admin/settings.php');
                exit;
            }
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE admin_users SET full_name = ?, email = ?, password_hash = ? WHERE id = ?");
            $upd->execute([$fullName, $email, $newHash, $userId]);
            set_flash('success', 'Account profile and password successfully updated.');
        } else {
            $upd = $pdo->prepare("UPDATE admin_users SET full_name = ?, email = ? WHERE id = ?");
            $upd->execute([$fullName, $email, $userId]);
            set_flash('success', 'Account profile updated successfully.');
        }

        $_SESSION['admin_fullname'] = $fullName;
        $_SESSION['admin_email']    = $email;

        header('Location: /admin/settings.php');
        exit;
    }
}

// Fetch all current settings into key-value map
$allSettingsStmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $allSettingsStmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Fetch current admin user
$userId = $_SESSION['admin_user_id'] ?? 1;
$userStmt = $pdo->prepare("SELECT username, email, full_name, role FROM admin_users WHERE id = ?");
$userStmt->execute([$userId]);
$currentUser = $userStmt->fetch();
?>

<!-- General Contact & Website Settings -->
<div class="admin-card">
  <div class="card-header-row">
    <h2>Company Contact &amp; Operations Details</h2>
  </div>

  <form method="POST" action="/admin/settings.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
    <input type="hidden" name="form_type" value="site_settings">

    <div class="form-grid">
      <div class="form-group">
        <label for="site_name">Brand Name</label>
        <input type="text" id="site_name" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? 'Abyssinian Tour Operator') ?>">
      </div>

      <div class="form-group">
        <label for="tagline">Official Tagline</label>
        <input type="text" id="tagline" name="tagline" class="form-control" value="<?= htmlspecialchars($settings['tagline'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label for="phone_primary">24/7 Field Support Phone (E.164 tel: format)</label>
        <input type="text" id="phone_primary" name="phone_primary" class="form-control" value="<?= htmlspecialchars($settings['phone_primary'] ?? '+251920009100') ?>" placeholder="+251920009100">
      </div>

      <div class="form-group">
        <label for="phone_display">24/7 Field Support Phone (Display)</label>
        <input type="text" id="phone_display" name="phone_display" class="form-control" value="<?= htmlspecialchars($settings['phone_display'] ?? '+251 920 009 100') ?>" placeholder="+251 920 009 100">
      </div>

      <div class="form-group">
        <label for="phone_office">Office Landline (tel: format)</label>
        <input type="text" id="phone_office" name="phone_office" class="form-control" value="<?= htmlspecialchars($settings['phone_office'] ?? '+251116123456') ?>">
      </div>

      <div class="form-group">
        <label for="phone_office_display">Office Landline (Display)</label>
        <input type="text" id="phone_office_display" name="phone_office_display" class="form-control" value="<?= htmlspecialchars($settings['phone_office_display'] ?? '+251 11 6 123 456') ?>">
      </div>

      <div class="form-group">
        <label for="whatsapp">WhatsApp Number (e.g. +251920009100)</label>
        <input type="text" id="whatsapp" name="whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp'] ?? '+251920009100') ?>">
      </div>

      <div class="form-group">
        <label for="email_general">General Inquiries Email</label>
        <input type="email" id="email_general" name="email_general" class="form-control" value="<?= htmlspecialchars($settings['email_general'] ?? 'info@abyssiniatouroperator.com') ?>">
      </div>

      <div class="form-group">
        <label for="email_booking">Bookings Desk Email</label>
        <input type="email" id="email_booking" name="email_booking" class="form-control" value="<?= htmlspecialchars($settings['email_booking'] ?? 'booking@abyssiniatouroperator.com') ?>">
      </div>

      <div class="form-group">
        <label for="email_b2b">Wholesale B2B Desk Email</label>
        <input type="email" id="email_b2b" name="email_b2b" class="form-control" value="<?= htmlspecialchars($settings['email_b2b'] ?? 'b2b@abyssiniatouroperator.com') ?>">
      </div>

      <div class="form-group full-width">
        <label for="office_address">Physical Headquarters Address</label>
        <input type="text" id="office_address" name="office_address" class="form-control" value="<?= htmlspecialchars($settings['office_address'] ?? 'Gerji Mebrat Tango Bldg, Office 201, Addis Ababa, Ethiopia') ?>">
      </div>

      <div class="form-group full-width">
        <label for="office_hours">Business Hours Notice</label>
        <input type="text" id="office_hours" name="office_hours" class="form-control" value="<?= htmlspecialchars($settings['office_hours'] ?? 'Monday – Saturday: 8:00 AM – 6:00 PM (EAT) | 24/7 Field Line Active') ?>">
      </div>

      <!-- Trust Stats -->
      <div class="form-group">
        <label for="years_experience">Years of Experience Stat</label>
        <input type="text" id="years_experience" name="years_experience" class="form-control" value="<?= htmlspecialchars($settings['years_experience'] ?? '20+') ?>">
      </div>

      <div class="form-group">
        <label for="rating_display">Rating Display Stat</label>
        <input type="text" id="rating_display" name="rating_display" class="form-control" value="<?= htmlspecialchars($settings['rating_display'] ?? '4.9 / 5.0') ?>">
      </div>

      <div class="form-group">
        <label for="total_expeditions">Total Expeditions Stat</label>
        <input type="text" id="total_expeditions" name="total_expeditions" class="form-control" value="<?= htmlspecialchars($settings['total_expeditions'] ?? '350+') ?>">
      </div>

      <!-- SEO Meta Defaults -->
      <div class="form-group full-width" style="margin-top: 1rem; border-top: 1px solid var(--admin-card-border); padding-top: 1.5rem;">
        <h3 style="font-size: 1rem; color: var(--admin-gold); margin-bottom: 0.75rem;">Default SEO Meta Tags</h3>
      </div>

      <div class="form-group full-width">
        <label for="meta_default_title">Default Page Title</label>
        <input type="text" id="meta_default_title" name="meta_default_title" class="form-control" value="<?= htmlspecialchars($settings['meta_default_title'] ?? '') ?>">
      </div>

      <div class="form-group full-width">
        <label for="meta_default_description">Default Meta Description</label>
        <textarea id="meta_default_description" name="meta_default_description" class="form-control" rows="2"><?= htmlspecialchars($settings['meta_default_description'] ?? '') ?></textarea>
      </div>
    </div>

    <div style="margin-top: 1.5rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">Save Website Settings</button>
    </div>
  </form>
</div>

<!-- Admin Account & Password Management -->
<div class="admin-card">
  <div class="card-header-row">
    <h2>Administrator Profile &amp; Password Security</h2>
  </div>

  <form method="POST" action="/admin/settings.php">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
    <input type="hidden" name="form_type" value="admin_account">

    <div class="form-grid">
      <div class="form-group">
        <label for="admin_username">Username</label>
        <input type="text" id="admin_username" class="form-control" value="<?= htmlspecialchars($currentUser['username'] ?? 'admin') ?>" disabled style="opacity: 0.7;">
      </div>

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= htmlspecialchars($currentUser['full_name'] ?? 'Dessiew Abunie Dejenie') ?>" required>
      </div>

      <div class="form-group full-width">
        <label for="email">Account Email</label>
        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($currentUser['email'] ?? 'info@abyssiniatouroperator.com') ?>" required>
      </div>

      <div class="form-group">
        <label for="current_password">Current Password (Required for any changes) *</label>
        <input type="password" id="current_password" name="current_password" class="form-control" required placeholder="••••••••••••">
      </div>

      <div class="form-group">
        <label for="new_password">New Password (Leave blank to keep unchanged)</label>
        <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimum 8 characters">
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat new password">
      </div>
    </div>

    <div style="margin-top: 1.5rem;">
      <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">Update Admin Profile</button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>

