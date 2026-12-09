<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

use function Globalis\WP\Cubi\password_weakness;

/**
 * wp-cubi weak passwords (web/app/mu-modules/00-wp-cubi-core-mu/src/40-disallow-weak-passwords.php): refused by the
 * server too, not only hidden in the forms
 */
class WeakPasswordsTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!function_exists('Globalis\WP\Cubi\add_filter')) {
            eval('namespace Globalis\WP\Cubi; function add_filter() {} function add_action() {}');
        }
        defined('WP_CUBI_DISALLOW_WEAK_PASSWORDS') || define('WP_CUBI_DISALLOW_WEAK_PASSWORDS', true);
        require_once dirname(__DIR__, 2) . '/web/app/mu-modules/00-wp-cubi-core-mu/src/40-disallow-weak-passwords.php';
    }

    public function testTooShort(): void
    {
        $this->assertNotNull(password_weakness('1234'));
        $this->assertNotNull(password_weakness('Court-mais'));
    }

    public function testContainsTheIdentity(): void
    {
        $this->assertNotNull(password_weakness('thierry-jardins-2026', 'Thierry'));
        $this->assertNotNull(password_weakness('xx-thierry.dupont-xx', 'gestion', 'thierry.dupont@example.org'));
    }

    public function testAccepted(): void
    {
        $this->assertNull(password_weakness('violette sous la pluie', 'thierry', 'thierry@example.org'));
    }
}
