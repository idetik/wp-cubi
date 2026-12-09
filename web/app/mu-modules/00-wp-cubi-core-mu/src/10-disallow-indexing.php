<?php

namespace Globalis\WP\Cubi;

/*
 * Public in production only, unless the project says otherwise in config/application.php
 * (an intranet or an extranet is never indexed: define('WP_CUBI_SITE_PUBLIC', false))
 */
if (!defined('WP_CUBI_SITE_PUBLIC')) {
    define('WP_CUBI_SITE_PUBLIC', WP_ENV === 'production');
}

if (WP_CUBI_SITE_PUBLIC) {
    add_filter('pre_option_blog_public', function () {
        return '1';
    });
} else {
    add_filter('pre_option_blog_public', function () {
        return '0';
    });

    add_filter('robots_txt', function ($output, $public) {
        $output = "User-agent: *\r\n";
        $output .= "Disallow: /\r\n";
        return $output;
    }, 99, 2);
}

/*
 * Prevent AMP pages being indexed when option blog_public != 1
 */
add_action('amp_post_template_head', 'wp_robots');
