<?php

declare(strict_types=1);
/**
 * profile.php — edit name/email, change password, theme preference.
 * Theme is toggled in the navbar (saved per user via api/theme.php).
 */
require_once __DIR__ . '/app/helpers.php';
require_login();

$title = 'Profile';
$user  = current_user();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $form = (string) ($_POST['form'] ?? '');

    try {
        if ($form === 'profile') {
            $name  = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));

            $errors = [];
            if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                $errors['name'] = 'Name must be between 2 and 80 characters.';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
                $errors['email'] = 'Please enter a valid email address.';
            }

            if ($errors !== []) {
                set_form_errors($errors);
                flash('error', 'Please fix the errors and try again.');
                redirect(base_url('profile.php'));
            }

            User::update_profile((int) $_SESSION['user_id'], $name, $email);
            flash('success', 'Profile updated.');
            redirect(base_url('profile.php'));
        }

        if ($form === 'password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $new     = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['new_password_confirm'] ?? '');

            $errors = [];
            if ($current === '') {
                $errors['current_password'] = "Current password can't be empty.";
            }
            if (strlen($new) < 8) {
                $errors['new_password'] = 'New password must be at least 8 characters.';
            }
            if ($new !== $confirm) {
                $errors['new_password_confirm'] = "Passwords don't match.";
            }

            if ($errors !== []) {
                set_form_errors($errors);
                flash('error', 'Please fix the errors and try again.');
                redirect(base_url('profile.php'));
            }

            [$ok, $message] = User::change_password((int) $_SESSION['user_id'], $current, $new);
            if (!$ok) {
                set_form_errors(['current_password' => $message]);
                flash('error', 'Please fix the errors and try again.');
                redirect(base_url('profile.php'));
            }

            flash('success', $message);
            redirect(base_url('profile.php'));
        }

        redirect(base_url('profile.php'));
    } catch (RuntimeException $e) {
        set_form_errors([$form === 'profile' ? 'email' : 'current_password' => $e->getMessage()]);
        flash('error', 'Please fix the errors and try again.');
        redirect(base_url('profile.php'));
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
        redirect(base_url('profile.php'));
    }
}

$errors = take_form_errors();
require __DIR__ . '/partials/nav.php';
?>

<h1 class="h3 mb-3">Your profile</h1>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body p-4">
        <h2 class="h5 mb-3">Account details</h2>
        <form method="post" action="<?= e(base_url('profile.php')) ?>" novalidate data-validate="1">
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="profile">

          <div class="mb-3">
            <label class="form-label" for="name">Full name</label>
            <input type="text" id="name" name="name" class="form-control<?= is_invalid($errors, 'name') ?>"
                   value="<?= e(old('name', (string) ($user['name'] ?? ''))) ?>" required
                   data-required="1" data-msg="Name can't be empty.">
            <?= error_for($errors, 'name') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control<?= is_invalid($errors, 'email') ?>"
                   value="<?= e(old('email', (string) ($user['email'] ?? ''))) ?>" required
                   data-required="1" data-msg="Email can't be empty." autocomplete="email">
            <div class="form-text">Used to log in — must stay unique.</div>
            <?= error_for($errors, 'email') ?>
          </div>

          <div class="mb-2">
            <span class="badge text-bg-light border">Role: <?= e($user['role'] ?? 'student') ?></span>
          </div>

          <button type="submit" class="btn btn-fi mt-2">Save changes</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm border-0 h-100">
      <div class="card-body p-4">
        <h2 class="h5 mb-3">Change password</h2>
        <form method="post" action="<?= e(base_url('profile.php')) ?>" novalidate data-validate="1">
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="password">

          <div class="mb-3">
            <label class="form-label" for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password"
                   class="form-control<?= is_invalid($errors, 'current_password') ?>"
                   data-required="1" data-msg="Current password can't be empty."
                   autocomplete="current-password">
            <?= error_for($errors, 'current_password') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" minlength="8"
                   class="form-control<?= is_invalid($errors, 'new_password') ?>"
                   data-required="1" data-minlength="8"
                   data-msg="New password must be at least 8 characters."
                   autocomplete="new-password">
            <div class="form-text">At least 8 characters.</div>
            <?= error_for($errors, 'new_password') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="new_password_confirm">Confirm new password</label>
            <input type="password" id="new_password_confirm" name="new_password_confirm"
                   class="form-control<?= is_invalid($errors, 'new_password_confirm') ?>"
                   data-required="1" data-match="#new_password"
                   data-msg="Passwords don't match."
                   autocomplete="new-password">
            <?= error_for($errors, 'new_password_confirm') ?>
          </div>

          <button type="submit" class="btn btn-outline-fi">Update password</button>
        </form>

        <hr class="my-4">
        <h2 class="h6">Night mode</h2>
        <p class="small text-secondary mb-0">
          FoundIt is designed for night use — the whole app ships in night mode,
          easy on the eyes during late-night study sessions.
        </p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
