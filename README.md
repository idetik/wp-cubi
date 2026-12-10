# [wp-cubi](https://github.com/globalis-ms/wp-cubi/)

[![PHP Version Require](https://img.shields.io/packagist/dependency-v/globalis/wp-cubi/php?color=%233fb911)](https://github.com/globalis-ms/wp-cubi/blob/master/composer.json)
[![Latest Stable Version](https://poser.pugx.org/globalis/wp-cubi/v/stable)](https://packagist.org/packages/globalis/wp-cubi)
[![License](https://poser.pugx.org/globalis/wp-cubi/license)](https://github.com/globalis-ms/wp-cubi/blob/master/LICENSE.md)

WordPress modern stack for developers

[![wp-cubi](https://github.com/globalis-ms/wp-cubi/raw/master/.resources/wp-cubi-500x175.jpg)](https://github.com/globalis-ms/wp-cubi/)


## Overview

wp-cubi provides a modern stack and project structure to make professional web applications with WordPress.

Built with [Composer](http://getcomposer.org) dependency manager and [Robo](http://robo.li/) task runner.


## Features

* Environment-specific configuration
* Automated `no-index` and mail-trapper on development / staging environments
* Command-line administration with [wp-cli](http://wp-cli.org/)
* Monitoring tools ([query-monitor](https://wordpress.org/plugins/query-monitor/), [wp-crontrol](https://wordpress.org/plugins/wp-crontrol/), [user-switching](https://wordpress.org/plugins/user-switching/), [wp-cubi-admin-bar](https://github.com/globalis-ms/wp-cubi/tree/master/web/app/mu-modules/10-wp-cubi-admin-bar))
* Cleaner wp-admin with [globalis/wp-unhooked](https://github.com/globalis-ms/wp-unhooked)
* Gitflow integration with Robo commands
* Optimized `.htaccess` generation
* Logging system with [inpsyde/wonolog](https://github.com/inpsyde/Wonolog) and [monolog](https://github.com/Seldaek/monolog)
* Standalone image minification plugin with [globalis/wp-cubi-imagemin](https://github.com/globalis-ms/wp-cubi-imagemin)
* Additional functions with [globalis/wp-cubi-helpers](https://github.com/globalis-ms/wp-cubi-helpers)
* [advanced-custom-fields-pro](https://www.advancedcustomfields.com/pro/) installed with composer, if license key provided
* SEO friendly, with [The SEO Framework](https://wordpress.org/plugins/autodescription/) plugin and [roots/soil](https://github.com/roots/soil) DOM optimizations
* Lighter and faster than a default WordPress application, by disabling things we don't use from core
* Comments disabled by default
* Automatically cache nav-menus with [globalis/wp-cubi-transient-cache](https://github.com/globalis-ms/wp-cubi-transient-cache/)


## Security optimizations

* Separated web root folder
* `.htaccess` security directives
* Deactivation of REST API and `xmlrpc.php` unless explicitly activated
* Better password encryption with [roots/wp-password-bcrypt](https://github.com/roots/wp-password-bcrypt)
* Anti brute-force protection on `wp-login.php` with [Limit Login Attempts Reloaded](https://wordpress.org/plugins/limit-login-attempts-reloaded/)


## Requirements

* [PHP](http://php.net/) >=8.1 <8.5
* [Composer](http://getcomposer.org)
* [Git](https://git-scm.com/)


## Installation

1. Create a new project: ~~`composer create-project --remove-vcs globalis/wp-cubi your-project && cd your-project`~~ `git clone git@github.com:idetik/wp-cubi.git your-project && cd your-project && composer install && composer run-script clean`
   `clean` removes the wp-cubi history and ends with `./vendor/bin/robo project:init`: theme folder, name and PHP namespace of the project (the starter theme is renamed, every reference to it updated, the `idetik/starter` package removed).
2. Run installation command and answer the questions: `./vendor/bin/robo install --setup-wordpress`
3. Access your new site administration: `/wpcb/wp-admin/`
4. Versioning: `git init && composer git-hooks` (commit message hook), branches `master` and `develop`, then protect them (see [CONTRIBUTING.md](CONTRIBUTING.md)).
5. Fill `docs/maquettes/` (UX handoff, `tokens.css`) and `CLAUDE.md`.

Workflow, tests and production checklist: [CONTRIBUTING.md](CONTRIBUTING.md).


## Configuration

* Edit `WP_UNHOOKED_CONFIG` constant, according to your needs, in [`config/application.php`](https://github.com/globalis-ms/wp-cubi/blob/master/config/application.php)
* Login page logo: Replace `./web/logo.png` with your application logo (or edit [`00-wp-cubi-core-mu/20-wp-login.php`](https://github.com/globalis-ms/wp-cubi/blob/master/web/app/mu-modules/00-wp-cubi-core-mu/src/20-wp-login.php))
* If your application uses a SMTP server for outgoing emails, configure it in `config/local.php`
* Image minification: Configure [globalis/wp-cubi-imagemin](https://github.com/globalis-ms/wp-cubi-imagemin) to enable a meaningfull level of uploads / image minification

## Coretik public assets

`vendor/` is out of the web root: `composer install` and `composer update` copy the public assets of Coretik (the prebuilt forms scripts, `window.CoretikForms`) into `extra.coretik.assets-dir` of `composer.json`, `web/app/themes/<theme>/dist/coretik` (ignored by git, published again by each install, deployments included). The starter enqueues them with its `forms.scripts` service when a JSON form or a tunnel is rendered; run `composer run-script coretik-assets` to publish them again by hand. A theme importing the forms sources in its own build removes the service.

## wp-cron tasks

For an optimal wp-cron setup in production, apply following configuration :

- `DISABLE_WP_CRON` is `true` in `./config/environments/production.php` and `staging.php`: the server crontab is required (the Coretik queue relies on it)
- Add to your production server crontab :

```
*/1 * * * * /usr/bin/php8.4 /var/www/my-app/web/wpcb/wp-cron.php &>/dev/null
```

Notes :
- Be sure you adapt PHP binary path (with accurate version) and your application path in above command
- Using absolute paths is recommended


## WordPress core automatic updates

Even though WordPress does not comply with semantic versioning specification, core minor updates generally respect backward compatibility and could be applied automatically, for security purposes.

It can be done by adding to your staging and production server crontabs :

```
*/30 * * * *  /usr/bin/php8.4 /var/www/my-app/vendor/bin/wp core update --minor  &>/dev/null
```

Notes :
- Be sure you adapt PHP binary path (with accurate version) and your application path in above command
- Using absolute paths is recommended

This cron task will ensure, every 30 minutes, that WordPress instance running on server is up-to-date with latest minor version of its current branch.

This cron task will **not** automatically change roots/wordpress version in your composer.lock file.

To avoid unwanted rollbacks when deploying, wp-cubi deploy command will check before every deployment that you're about to deploy last minor version of your WordPress current branch. If not, it will invite you to abort deployment and run `./vendor/bin/robo wp:apply-available-patch`.



## Commands

### wp-cli

* `./vendor/bin/wp <command>` (see [complete list](https://developer.wordpress.org/cli/commands/))

### Quality

* `composer test`, `composer test:db`, `composer test:integration`: unit and integration tests (see [CONTRIBUTING.md](CONTRIBUTING.md))
* `composer analyse`: static analysis (PHPStan)

### Coding standards

* `./vendor/bin/phpcs [directory]` : Check coding standards (see [`./phpcs.xml`](https://github.com/globalis-ms/wp-cubi/blob/master/phpcs.xml))
* `./vendor/bin/phpcbf [directory]` : Fix coding standards auto-fixable violations

### Robo

* `./vendor/bin/robo install [--setup-wordpress]`
* `./vendor/bin/robo configure`
* `./vendor/bin/robo build`
* `./vendor/bin/robo build:composer`
* `./vendor/bin/robo build:config`
* `./vendor/bin/robo build:htaccess`
* `./vendor/bin/robo wp:apply-available-patch`
* `./vendor/bin/robo wp:language-install [<language>] [--activate]`
* `./vendor/bin/robo wp:language-update [<language>] [--activate]`
* `./vendor/bin/robo wp:update-timezone`
* `./vendor/bin/robo wp:install-acf-pro [--username="<username>"] [--password="<password>"]`
* `./vendor/bin/robo feature:start <feature-name>`
* `./vendor/bin/robo feature:finish <feature-name>`
* `./vendor/bin/robo project:init`
* `./vendor/bin/robo hotfix:start [--semversion=<version>]`
* `./vendor/bin/robo hotfix:finish [--semversion=<version>]`
* `./vendor/bin/robo release:preview [<branch>]`
* `./vendor/bin/robo release:start [--semversion=<version>] [--type=<major|minor|patch>]`: version computed from the Conventional Commits when omitted
* `./vendor/bin/robo release:finish [--semversion=<version>]`: CHANGELOG.md committed in the release, tagged
* `./vendor/bin/robo commits:check [<range>]`
* `./vendor/bin/robo git:hooks`
* `./vendor/bin/robo deploy <environment> <version> [--ignore-assets] [--ignore-composer]`
* `./vendor/bin/robo deploy:setup <environment>`
* `./vendor/bin/robo deploy:seed <environment>`
* `./vendor/bin/robo media:dump <environment> [--delete]`
* `./vendor/bin/robo media:push <environment> [--delete]`


## WordPress plugins

wp-cubi handles WordPress plugin dependencies (including [wordpress.org](https://wordpress.org/) plugins) through Composer.

If you want to use plugins that are not available through [wordpress.org](https://wordpress.org/) or a public Composer repository, you have two options:

1. **Simplest:** Manually add the plugin in your `./web/app/modules/` directory, then whitelist it in your `./gitignore` file
2. **Recommanded:** Create a [private Composer repository](https://getcomposer.org/doc/articles/handling-private-packages-with-satis.md) to host your plugin


## Logs

wp-cubi comes with [inpsyde/wonolog](https://github.com/inpsyde/Wonolog), which allows to log anything with a single line of code, and automatically writes logs for multiple events like PHP errors, DB errors, HTTP API errors, `wp_mail()` errors, and more.

Basic configuration is possible in wp-cubi [`./config/application.php`](https://github.com/globalis-ms/wp-cubi/blob/master/config/application.php) and [`./config/environments/`](https://github.com/globalis-ms/wp-cubi/tree/master/config/environments) files, where you can change the maximum number of log files and the log level.

For advanced configuration (adding channels or handlers), you can edit [`./web/app/mu-modules/00-wp-cubi-core-mu/src/00-wonolog.php`](https://github.com/globalis-ms/wp-cubi/blob/master/web/app/mu-modules/00-wp-cubi-core-mu/src/00-wonolog.php) (see [inpsyde/wonolog documentation](https://inpsyde.github.io/Wonolog/) and [monolog documentation](https://github.com/Seldaek/monolog/tree/master/doc))


## Deploys

wp-cubi provides a basic deploy command `./vendor/bin/robo deploy` that builds the application and deploys it with `rsync`.

You can build your own deploy method using [Deployer](https://deployer.org/), [Capistrano](https://capistranorb.com/) or any other tool by editing [`./RoboFile.php`](https://github.com/globalis-ms/wp-cubi/blob/master/RoboFile.php).

### First deployment

Starting from an empty database, instead of uploading a local one:

1. Create the empty database on the server (credentials of `config/vars.<environment>.php`)
2. `./vendor/bin/robo deploy:setup <environment>`
3. `./vendor/bin/robo deploy <environment> <version>`: once deployed, it offers to run `deploy:seed`, since WordPress is not installed yet (`install.php` stays public until then)

`./vendor/bin/robo deploy:seed <environment>` runs the deployed WP-CLI (`vendor/bin/wp`) through SSH: `core install` (the admin password goes through stdin, not the remote command line), theme and plugins activation, `SEED_LANGUAGE` activation (translations of `web/app/languages` must be committed), then the theme migrations of `SEED_MIGRATIONS` with `wp app migrate <key>...`. It stops when WordPress is already installed: an existing database is never replaced.

The `initial-seeder` migration of the starter theme saves the Coretik roles, the settings (timezone, date formats, permalinks, comments, indexation on production only), deletes the default content, creates a draft contact page and an empty menu for each location. Edit it, or add migrations to `SEED_MIGRATIONS`, for the content of your application. `wp app migrate` runs any migration of the theme, as `?migration-request=<key>` does from the back-office.


## Where is the block editor gone ?

We use [globalis/wp-unhooked](https://github.com/globalis-ms/wp-unhooked) to disable a lot of things from WordPress core, such as block editor, REST-API, xmlrpc, comments, most of dashboard widgets and a few admin menus entries.

It allows your application to be cleaner, faster and lighter. It also improves security, by disabling potential attack routes when you don't need them.

If you need to activate one of those things, edit `WP_UNHOOKED_CONFIG` constant in [`config/application.php`](https://github.com/globalis-ms/wp-cubi/blob/master/config/application.php).
