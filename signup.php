<?php

declare(strict_types=1);
/**
 * signup.php — create a student account, then sign straight in.
 */
require_once __DIR__ . '/app/helpers.php';

if (is_logged_in()) {
    redirect(base_url('index.php'));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        $errors = [];
        if ($name === '') {
            $errors['name'] = "Name can't be empty.";
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Name must be between 2 and 80 characters.';
        }
        if ($email === '') {
            $errors['email'] = "Email can't be empty.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = "Passwords don't match.";
        }

        if ($errors !== []) {
            set_old(['name' => $name, 'email' => $email]);
            set_form_errors($errors);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('signup.php'));
        }

        $userId = User::create($name, $email, $password);
        $user   = User::find($userId);
        if ($user !== null) {
            Auth::login($user);
        }
        flash('success', 'Welcome to FoundIt, ' . $name . '! Your account is ready.');
        redirect(base_url('index.php'));
    } catch (RuntimeException $e) {
        set_old(['name' => $name, 'email' => $email]);
        set_form_errors(['email' => $e->getMessage()]);
        flash('error', 'Please fix the errors and try again.');
        redirect(base_url('signup.php'));
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
        redirect(base_url('signup.php'));
    }
}

$errors = take_form_errors();
require __DIR__ . '/partials/nav.php';
?>

<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="card shadow-sm border-0">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">Create your account</h1>
        <p class="text-secondary small">Report lost items, post found ones, and claim what's yours.</p>

        <form method="post" action="<?= e(base_url('signup.php')) ?>" novalidate data-validate="1">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-label" for="name">Full name</label>
            <input type="text" id="name" name="name"
                   class="form-control<?= is_invalid($errors, 'name') ?>"
                   value="<?= e(old('name')) ?>"
                   data-required="1" data-msg="Name can't be empty."
                   autocomplete="name" required>
            <?= error_for($errors, 'name') ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="email">Campus email</label>
            <input type="email" id="email" name="email"
                   class="form-control<?= is_invalid($errors, 'email') ?>"
                   value="<?= e(old('email')) ?>"
                   data-required="1" data-msg="Email can't be empty."
                   autocomplete="email" required>
            <?= error_for($errors, 'email') ?>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="password">Password</label>
              <input type="password" id="password" name="password" minlength="8"
                     class="form-control<?= is_invalid($errors, 'password') ?>"
                     data-required="1" data-minlength="8"
                     data-msg="Password must be at least 8 characters."
                     autocomplete="new-password" required>
              <div class="form-text">At least 8 characters.</div>
              <?= error_for($errors, 'password') ?>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="password_confirm">Confirm password</label>
              <input type="password" id="password_confirm" name="password_confirm"
                     class="form-control<?= is_invalid($errors, 'password_confirm') ?>"
                     data-required="1" data-match="#password"
                     data-msg="Passwords don't match."
                     autocomplete="new-password" required>
              <?= error_for($errors, 'password_confirm') ?>
            </div>
          </div>

          <button type="submit" class="btn btn-fi w-100">Sign up</button>
        </form>

        <p class="small text-secondary mt-3 mb-0">
          Already have an account? <a href="<?= e(base_url('login.php')) ?>">Log in</a>
        </p>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
