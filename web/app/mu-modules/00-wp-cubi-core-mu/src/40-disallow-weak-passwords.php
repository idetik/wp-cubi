<?php

namespace Globalis\WP\Cubi;

if (!defined('WP_CUBI_DISALLOW_WEAK_PASSWORDS') || !WP_CUBI_DISALLOW_WEAK_PASSWORDS) {
    return;
}

add_filter('admin_head', __NAMESPACE__ . '\\hide_confirm_use_of_weak_password', 10);
add_filter('login_head', __NAMESPACE__ . '\\hide_confirm_use_of_weak_password', 10);

// The "confirm use of weak password" checkbox is only hidden: the server refuses the weak passwords too
add_action('user_profile_update_errors', __NAMESPACE__ . '\\refuse_weak_password_on_profile', 10, 3);
add_action('validate_password_reset', __NAMESPACE__ . '\\refuse_weak_password_on_reset', 10, 2);

function hide_confirm_use_of_weak_password()
{
    ?><style type="text/css">.pw-weak { display: none !important;}</style><?php
}

/**
 * Why the password is too weak, null when it is accepted: at least WP_CUBI_PASSWORD_MIN_LENGTH characters (12 by
 * default), not the login nor the email
 */
function password_weakness(string $password, string $login = '', string $email = ''): ?string
{
    $min_length = defined('WP_CUBI_PASSWORD_MIN_LENGTH') ? (int) WP_CUBI_PASSWORD_MIN_LENGTH : 12;

    if (mb_strlen($password) < $min_length) {
        return sprintf('Le mot de passe doit contenir au moins %d caractères.', $min_length);
    }

    $lower = mb_strtolower($password);
    foreach ([$login, $email, strstr($email, '@', true) ?: ''] as $identity) {
        if ('' !== $identity && str_contains($lower, mb_strtolower($identity))) {
            return 'Le mot de passe ne doit pas contenir l\'identifiant ni l\'adresse e-mail.';
        }
    }

    return null;
}

/**
 * Profile, user edit and new user screens of wp-admin: $user->user_pass is set only when the password changes
 *
 * @param \WP_Error $errors
 * @param bool $update
 * @param \stdClass $user
 */
function refuse_weak_password_on_profile($errors, $update, $user)
{
    if (empty($user->user_pass)) {
        return;
    }
    $weakness = password_weakness((string) $user->user_pass, (string) ($user->user_login ?? ''), (string) ($user->user_email ?? ''));
    if (null !== $weakness) {
        $errors->add('weak_password', $weakness, ['form-field' => 'pass1']);
    }
}

/**
 * Lost password form of wp-login.php
 *
 * @param \WP_Error $errors
 * @param \WP_User|\WP_Error $user
 */
function refuse_weak_password_on_reset($errors, $user)
{
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by wp-login.php (reset key)
    $password = isset($_POST['pass1']) ? (string) wp_unslash($_POST['pass1']) : '';
    if ('' === $password || !$user instanceof \WP_User) {
        return;
    }
    $weakness = password_weakness($password, $user->user_login, $user->user_email);
    if (null !== $weakness) {
        $errors->add('weak_password', $weakness);
    }
}
