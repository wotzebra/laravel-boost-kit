# Extra Guidelines and Skills for Laravel Boost

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wotz/laravel-boost-kit.svg?style=flat-square)](https://packagist.org/packages/wotz/laravel-boost-kit)
[![Total Downloads](https://img.shields.io/packagist/dt/wotz/laravel-boost-kit.svg?style=flat-square)](https://packagist.org/packages/wotz/laravel-boost-kit)

This package adds Laravel & PHP coding guidelines and skills used by Who Owns The Zebra to your AI-assisted development workflow with Laravel Boost.

## Installation

Install the package via Composer:

```bash
composer require wotz/laravel-boost-kit --dev
```

Then install the guidelines with Boost:

```bash
php artisan boost:install
```

Select the guidelines and skills from the list and they'll be installed.

To keep the installed guidelines and skills up to date, add the following command to "post-update-cmd" composer script:

```bash
php artisan boost:update
```

## Claude Code plugin

The skills are also available as a Claude Code plugin, so you can use them outside a Laravel project or in a project without Boost. The guidelines are not part of the plugin, since they depend on Boost.

Add the marketplace and install the plugin from within Claude Code:

```
/plugin marketplace add wotzebra/laravel-boost-kit
/plugin install laravel-boost-kit@wotz
```

Pull in new skills and changes with:

```
/plugin marketplace update wotz
```

To enable the plugin for a whole team, add this to a shared `settings.json`:

```json
{
    "extraKnownMarketplaces": {
        "wotz": {
            "source": {
                "source": "github",
                "repo": "wotzebra/laravel-boost-kit"
            }
        }
    },
    "enabledPlugins": {
        "laravel-boost-kit@wotz": true
    }
}
```

In a project that also installs the skills through Boost, each skill shows up twice. Skip the skills during `boost:install` there, or leave the plugin disabled for that project.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for recent changes.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
