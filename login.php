<?php

declare(strict_types=1);
/**
 * login.php — sign in. Client-side checks in the form attributes,
 * full server-side validation here, 5-attempt lockout via Auth.
 */
require_once __DIR__ . '/app/helpers.php';

if (is_logged_in()) {
    redirect(base_url('index.php'));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = "Email can't be empty.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if ($password === '') {
            $errors['password'] = "Password can't be empty.";
        }

        if ($errors !== []) {
            set_old(['email' => $email]);
            set_form_errors($errors);
            flash('error', 'Please fix the errors and try again.');
            redirect(base_url('login.php'));
        }

        [$ok, $message] = Auth::attempt($email, $password);
        if (!$ok) {
            set_old(['email' => $email]);
            flash('error', $message);
            redirect(base_url('login.php'));
        }

        flash('success', $message);
        redirect(intended_url());
    } catch (Throwable) {
        flash('error', 'Something went wrong, please try again.');
        redirect(base_url('login.php'));
    }
}

$errors = take_form_errors();
require __DIR__ . '/partials/nav.php';
?>

<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card shadow-sm border-0">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">Welcome back</h1>
        <p class="text-secondary small">Log in to post items and claim what's yours.</p>

        <form method="post" action="<?= e(base_url('login.php')) ?>" novalidate data-validate="1">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email"
                   class="form-control<?= is_invalid($errors, 'email') ?>"
                   value="<?= e(old('email')) ?>"
                   data-required="1" data-msg="Email can't be empty."
                   autocomplete="email" required>
            <?= error_for($errors, 'email') ?>
          </div>

          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input type="password" id="password" name="password"
                   class="form-control<?= is_invalid($errors, 'password') ?>"
                   data-required="1" data-msg="Password can't be empty."
                   autocomplete="current-password" required>
            <?= error_for($errors, 'password') ?>
          </div>

          <button type="submit" class="btn btn-fi w-100">Log in</button>
        </form>

        <p class="small text-secondary mt-3 mb-0">
          New here? <a href="<?= e(base_url('signup.php')) ?>">Create an account</a>
        </p>
      </div>
    </div>

    <div class="card border-0 shadow-sm mt-3">
      <div class="card-body small text-secondary">
        <strong>Demo accounts</strong><br>
        admin@campus.edu / Admin@123 (admin)<br>
        student@campus.edu / Student@123 (student)
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
