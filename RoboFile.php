<?php

use Globalis\WP\Cubi\Robo\BuildTrait;
use Globalis\WP\Cubi\Robo\DeployTrait;
use Globalis\WP\Cubi\Robo\InstallTrait;
use Globalis\WP\Cubi\Robo\WordPressTrait;
use Idetik\Robo\BuildAssetsTrait;
use Idetik\Robo\GenerateBlocksThumbnailTrait;
use Idetik\Robo\ReleaseTrait;

class RoboFile extends \Globalis\WP\Cubi\Robo\RoboFile
{
    use BuildTrait;
    use DeployTrait {
        deploy as protected traitDeploy;
    }
    // git-flow releases driven by Conventional Commits (release:start, release:finish, commits:check…)
    use ReleaseTrait;
    use InstallTrait {
        install as traitInstall;
    }
    use WordPressTrait {
        wpUrl as wpUrlInherited;
    }
    use BuildAssetsTrait;
    use GenerateBlocksThumbnailTrait;

    const ROOT                          = __DIR__;

    const PATH_DIRECTORY_CONFIG         = 'config';
    const PATH_DIRECTORY_WEB            = 'web';
    const PATH_DIRECTORY_MEDIA          = 'web/media';
    const PATH_DIRECTORY_LOG            = 'log';

    const PATH_FILE_WP_CLI_EXECUTABLE   = __DIR__ . '/vendor/bin/wp';
    const PATH_FILE_PROPERTIES          = __DIR__ . '/.robo/properties.php';
    const PATH_FILE_PROPERTIES_REMOTE   = __DIR__ . '/.robo/properties.remote.php';
    const PATH_FILE_CONFIG_VARS         = 'config/vars.php';
    const PATH_FILE_CONFIG_VARS_REMOTE  = 'config/vars.%s.php';
    const PATH_FILE_CONFIG_APPLICATION  = 'config/application.php';
    const PATH_FILE_CONFIG_LOCAL        = 'config/local.php';
    const PATH_FILE_CONFIG_LOCAL_SAMPLE = 'config/local.sample.php';
    const PATH_FILE_CONFIG_SALT_KEYS    = 'config/salt-keys.php';

    const PATH_FILES_BUILD_ASSETS       = [];

    const HTACCESS_BUILD                = 'web/.htaccess';
    const HTACCESS_CONFIG_DIRECTORY     = 'config/htaccess';
    const HTACCESS_PARTS                = [
        'htaccess-general',
        'htaccess-seo',
        'htaccess-performances',
        'htaccess-redirect',
        'htaccess-security',
        'htaccess-urls',
        'htaccess-wp-permalinks',
    ];

    const PATH_VENDORS = [
        '/vendor',
        '/web/wpcb',
        '/web/app/modules',
    ];

    const CONFIRM_CONFIG_BEFORE_DEPLOY  = true;
    const THEME_SLUG  = 'starter';
    const SEED_LANGUAGE = 'fr_FR';
    // Theme migrations run by deploy:seed (wp app migrate <key>...)
    const SEED_MIGRATIONS = ['initial-seeder'];

    /**
     * New project from the starter: renames the theme (folder, namespace, name) and every reference to it, then removes
     * the idetik/starter package. Run once, right after the clone (composer run-script clean runs it).
     */
    public function projectInit()
    {
        $themes = static::ROOT . '/web/app/themes';
        if (!is_dir($themes . '/starter')) {
            $this->io()->note('No web/app/themes/starter folder: the project is already initialized.');
            return 0;
        }

        $this->io()->title('New project');
        $slug = $this->io()->ask('Theme folder (slug)', basename(static::ROOT), function ($value) {
            if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', (string) $value) || 'starter' === $value) {
                throw new \RuntimeException('Lowercase letters, digits and dashes only, other than "starter".');
            }
            return $value;
        });
        $name = $this->io()->ask('Theme name', ucwords(str_replace('-', ' ', $slug)));
        $namespace = $this->io()->ask('PHP namespace of the theme', str_replace(' ', '', ucwords(preg_replace('/[^a-z0-9]+/', ' ', $slug))), function ($value) {
            if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', (string) $value)) {
                throw new \RuntimeException('A StudlyCase PHP namespace, e.g. Acme.');
            }
            return $value;
        });

        rename($themes . '/starter', $themes . '/' . $slug);

        // Theme: namespace and name
        $replace = function (string $file, array $pairs) {
            $content = file_get_contents($file);
            $replaced = strtr($content, $pairs);
            if ($replaced !== $content) {
                file_put_contents($file, $replaced);
            }
        };
        $files = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($themes . '/' . $slug, \FilesystemIterator::SKIP_DOTS),
            fn (\SplFileInfo $file) => !in_array($file->getFilename(), ['node_modules', 'dist', 'vendor', '.git'], true)
        ));
        foreach ($files as $file) {
            if (in_array($file->getExtension(), ['php', 'js', 'mjs', 'json', 'scss', 'css', 'md', 'twig', 'html'], true)) {
                $replace($file->getPathname(), ['MyNamespace' => $namespace]);
            }
        }
        $replace($themes . '/' . $slug . '/style.css', ['Starter Idetik' => $name]);

        // Project: every reference to the starter theme
        $pairs = ['themes/starter' => 'themes/' . $slug, 'MyNamespace' => $namespace];
        foreach (['composer.json', 'config/application.php', '.mcp.json', 'phpunit.xml.dist', 'phpunit-integration.xml.dist', 'phpstan.neon.dist', '.gitlab-ci.yml', 'CLAUDE.md'] as $file) {
            if (is_file(static::ROOT . '/' . $file)) {
                $replace(static::ROOT . '/' . $file, $pairs);
            }
        }
        if (is_dir(static::ROOT . '/tests')) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(static::ROOT . '/tests', \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ('php' === $file->getExtension()) {
                    $replace($file->getPathname(), $pairs);
                }
            }
        }
        $replace(static::ROOT . '/config/application.php', ["define('WP_DEFAULT_THEME', 'starter');" => sprintf("define('WP_DEFAULT_THEME', '%s');", $slug)]);
        // Patterns, not the literal lines: strtr() would also rewrite them in this method
        $roboFile = preg_replace(
            ['/^(    const THEME_SLUG\s+= )\'starter\';$/m', '/^(    const PATH_FILES_BUILD_ASSETS\s+= )\[\];$/m'],
            ['$1\'' . $slug . '\';', sprintf("\$1[\n        '/web/app/themes/%1\$s/dist',\n        '/web/app/themes/%1\$s/node_modules',\n    ];", $slug)],
            file_get_contents(__FILE__)
        );
        file_put_contents(__FILE__, $roboFile);

        // The theme now belongs to the project: the starter package would install it again
        $this->taskExec('composer')->arg('remove')->arg('idetik/starter')->option('no-scripts')->run();

        $this->io()->success(sprintf('Theme %s (%s, namespace %s) ready in web/app/themes/%s.', $name, $slug, $namespace, $slug));
        $this->io()->text('Next: vendor/bin/robo install --setup-wordpress');
        return 0;
    }

    protected function wpUrl()
    {
        $scheme = $this->getConfig('development', 'WEB_SCHEME');
        $domain = $this->getConfig('development', 'WEB_DOMAIN');
        $path   = $this->getConfig('development', 'WEB_PATH');
        return $scheme . '://' . $domain . $path . '/wpcb';
    }

    public function install($options = ['setup-wordpress' => false])
    {
        $this->traitInstall($options);

        if ($this->io()->confirm('Would you like to generate page builder blocks thumbnails ?', false)) {
            $this->generateThumbs();
        } else {
            return;
        }
    }

    /**
     * Environment being deployed: its webhooks are called with its own secret (sendWebhookHttpRequest())
     */
    protected ?string $deployEnvironment = null;

    public function deploy($environment, $gitRevision, $options = ['ignore-assets' => false, 'ignore-composer' => false])
    {
        $this->deployEnvironment = $environment;
        $deployed = $this->traitDeploy($environment, $gitRevision, $options);

        // First deployment: an empty database must be installed right away (install.php is public until then)
        if ($deployed && !$this->remoteWpInstalled($environment)) {
            $this->io()->warning(sprintf('WordPress is not installed on %s yet.', $environment));
            if ($this->io()->confirm('Install and seed the database now (deploy:seed) ?', true)) {
                $this->deploySeed($environment);
            }
        }

        return $deployed;
    }

    /**
     * wp-cubi-robo reads the secret of the machine that deploys (config/vars.php): each environment has its own
     * (WEBHOOKS_SECRET in config/vars.<environment>.php), no webhook without one
     */
    protected function sendWebhookHttpRequest($site_url, $webhook)
    {
        $secret = (string) ($this->getConfig($this->deployEnvironment ?? 'development')['WEBHOOKS_SECRET'] ?? '');
        if ('' === $secret) {
            $this->io()->warning(sprintf('No webhooks secret for %s: %s skipped.', $this->deployEnvironment, $webhook));
            return;
        }

        $url = self::trailingslashit($site_url) . '?' . http_build_query([
            'wp-cubi-webhooks-run' => $webhook,
            'wp-cubi-webhooks-secret' => $secret,
        ]);

        $this->taskExec((new \Globalis\Robo\Core\Command('curl'))->option('--silent')->option('--show-error')->arg($url)->getCommand())
            ->printOutput(false)
            ->run();
    }

    /**
     * First database of a remote environment: WordPress install, theme, plugins, language, then the theme migrations
     * of SEED_MIGRATIONS (wp app migrate). Run after deploy:setup and deploy. Never on an installed WordPress.
     */
    public function deploySeed($environment)
    {
        $this->io()->title('Seed the database of ' . $environment);
        $config = $this->getConfig($environment);

        if ($this->remoteWpInstalled($environment)) {
            throw new \RuntimeException(sprintf('WordPress is already installed on %s: its database is kept.', $environment));
        }

        $title    = $this->io()->ask('Site title');
        $username = $this->io()->ask('Admin username');
        $email    = $this->io()->ask('Admin email', $config['DEV_MAIL'] ?? null);
        $password = $this->io()->askHidden('Admin password');

        // The password goes through stdin (--prompt), not the remote command line
        $this->remoteWp($environment, sprintf(
            'core install --url=%s --title=%s --admin_user=%s --admin_email=%s --skip-email --prompt=admin_password',
            escapeshellarg($config['WEB_SCHEME'] . '://' . $config['WEB_DOMAIN'] . $config['WEB_PATH'] . '/wpcb'),
            escapeshellarg($title),
            escapeshellarg($username),
            escapeshellarg($email)
        ), $password . PHP_EOL);

        $this->remoteWp($environment, 'theme activate ' . \RoboFile::THEME_SLUG);
        $this->remoteWp($environment, 'plugin activate --all');
        $this->remoteWp($environment, 'cap add administrator view_query_monitor');

        // Translations are versioned (web/app/languages) and deployed: downloaded only when missing
        if (!$this->remoteWp($environment, 'language core activate ' . static::SEED_LANGUAGE, null, false)->isSuccessful()) {
            $this->io()->warning('Translations are missing from web/app/languages: commit them, the next deploy deletes them.');
            $this->remoteWp($environment, 'language core install --activate ' . static::SEED_LANGUAGE);
        }

        if (static::SEED_MIGRATIONS) {
            $this->remoteWp($environment, 'app migrate ' . implode(' ', array_map('escapeshellarg', static::SEED_MIGRATIONS)));
        }

        $this->io()->success(sprintf('Database of %s is ready.', $environment));
    }

    protected function remoteWpInstalled($environment): bool
    {
        $process = $this->remoteWp($environment, 'core is-installed', null, false);

        // 1: not installed; anything else (SSH 255, PHP error…) must not be taken for an empty database
        if (!in_array($process->getExitCode(), [0, 1], true)) {
            throw new \RuntimeException(sprintf('Could not check the WordPress install of %s.', $environment));
        }

        return $process->isSuccessful();
    }

    /**
     * WP-CLI of the deployed application (vendor/bin/wp), through SSH
     */
    protected function remoteWp($environment, string $command, ?string $input = null, bool $mustRun = true): \Symfony\Component\Process\Process
    {
        $config = $this->getConfig($environment);
        $remote = sprintf('cd %s && vendor/bin/wp %s', escapeshellarg($config['REMOTE_PATH']), $command);

        $process = new \Symfony\Component\Process\Process([
            'ssh', '-p', (string) $config['REMOTE_PORT'], $config['REMOTE_USERNAME'] . '@' . $config['REMOTE_HOSTNAME'], $remote,
        ]);
        $process->setTimeout(600);
        $process->setInput($input);

        $this->io()->text('<info>wp ' . $command . '</info>');
        $process->run(fn ($type, $buffer) => $this->output()->write($buffer));

        if ($mustRun && !$process->isSuccessful()) {
            throw new \RuntimeException(sprintf('Remote command failed: wp %s', $command));
        }

        return $process;
    }
}
