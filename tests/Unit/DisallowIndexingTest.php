<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * wp-cubi indexing (web/app/mu-modules/00-wp-cubi-core-mu/src/10-disallow-indexing.php): public in production only,
 * never when the project defines WP_CUBI_SITE_PUBLIC to false. Each case runs in its own PHP process (constants).
 */
class DisallowIndexingTest extends TestCase
{
    /**
     * @return array{blog_public: string, robots: string}
     */
    protected function indexing(string $environment, ?bool $public): array
    {
        $module = dirname(__DIR__, 2) . '/web/app/mu-modules/00-wp-cubi-core-mu/src/10-disallow-indexing.php';
        $code = sprintf(
            'namespace Globalis\WP\Cubi { $GLOBALS["filters"] = [];
                function add_filter($hook, $callback) { $GLOBALS["filters"][$hook] = $callback; }
                function add_action() {} }
            namespace { define("WP_ENV", %s); %s require %s; $f = $GLOBALS["filters"];
                echo json_encode([
                    "blog_public" => $f["pre_option_blog_public"](),
                    "robots" => isset($f["robots_txt"]) ? $f["robots_txt"]("", "1") : "",
                ]); }',
            var_export($environment, true),
            null === $public ? '' : sprintf('define("WP_CUBI_SITE_PUBLIC", %s);', var_export($public, true)),
            var_export($module, true)
        );

        $output = [];
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1', $output);

        return json_decode(implode("\n", $output), true);
    }

    public function testPublicInProductionByDefault(): void
    {
        $this->assertSame(['blog_public' => '1', 'robots' => ''], $this->indexing('production', null));
    }

    public function testNeverIndexedOutsideProduction(): void
    {
        $indexing = $this->indexing('staging', null);

        $this->assertSame('0', $indexing['blog_public']);
        $this->assertStringContainsString('Disallow: /', $indexing['robots']);
    }

    public function testAnInternalToolIsNeverIndexedInProduction(): void
    {
        $indexing = $this->indexing('production', false);

        $this->assertSame('0', $indexing['blog_public']);
        $this->assertStringContainsString('Disallow: /', $indexing['robots']);
    }

    public function testTheSettingIsDocumentedInTheConfig(): void
    {
        $config = (string) file_get_contents(dirname(__DIR__, 2) . '/config/application.php');

        $this->assertStringContainsString("define('WP_CUBI_SITE_PUBLIC', false);", $config);
    }
}
