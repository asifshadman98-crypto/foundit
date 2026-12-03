<?php

declare(strict_types=1);
/**
 * logout.php — destroy the session and go home.
 */
require_once __DIR__ . '/app/helpers.php';

Auth::logout();

// Fresh session so the goodbye flash can survive the redirect.
foundit_session_start();
flash('info', 'You have been logged out. See you soon!');
redirect(base_url('index.php'));
