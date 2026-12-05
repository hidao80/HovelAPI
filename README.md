# HovelAPI

![HovelAPI](docs/social-preview.svg)

![Framework None](https://img.shields.io/badge/Framework-None-blue.svg) [![License](https://img.shields.io/github/license/hidao80/HovelAPI)](/LICENSE) ![phpstan workflow](https://github.com/hidao80/HovelAPI/actions/workflows/phpstan.yml/badge.svg) ![phpunit workflow](https://github.com/hidao80/HovelAPI/actions/workflows/phpunit.yml/badge.svg) ![lint workflow](https://github.com/hidao80/HovelAPI/actions/workflows/lint.yml/badge.svg) ![audit workflow](https://github.com/hidao80/HovelAPI/actions/workflows/audit.yml/badge.svg) ![docker build workflow](https://github.com/hidao80/HovelAPI/actions/workflows/docker-build.yml/badge.svg) ![e2e workflow](https://github.com/hidao80/HovelAPI/actions/workflows/e2e.yml/badge.svg)

## Requirements

- PHP 8.4.1 or later
- Composer (only for running tests)
- Or Docker / Podman ([FrankenPHP](https://frankenphp.dev/) container)

## Quick Start

### Run with Docker

```sh
# Development (source is bind-mounted, dev dependencies installed)
docker compose up

# Production build
docker build --target prod -t hovelapi .
docker run -p 8080:8080 -e HOVELAPI_AUTH_USER=alice -e HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...' hovelapi

# call API (development)
curl -u test:test http://localhost:8080/api/v1/users/7
```

> **Note:** The default account `test:test` is disabled in the production image. Set the [environment variables](#authentication-environment-variables) to run it.

### Run with Podman

```sh
# Development
podman compose up

# Production build
podman build --target prod -t hovelapi .
podman run -p 8080:8080 -e HOVELAPI_AUTH_USER=alice -e HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...' hovelapi
```

## Install

```sh
git clone https://github.com/hidao80/HovelAPI
```

## How to use

```sh:server
# clone repository
git clone https://github.com/hidao80/HovelAPI
cd HovelAPI

# start built-in web server
php -S localhost:8080 -t public &

# call API
curl -X GET -H "Authorization:Basic dGVzdDp0ZXN0" http://localhost:8080/api/v1/users/7
```

See [the AltoRouter site](http://altorouter.com/) for more information on how routing works.

You can make it multilingual with dictionary files in `app/lang/`.  
Each dictionary file returns an associative array of keywords and translations:

```php
<?php

return [
    'hello!' => 'こんにちは！',
];
```

Register the language code and its dictionary file in the `LANG_FILES` constant in `app/framework/lang.php`:

```php
const LANG_FILES = [
    'en' => 'en_US.php',
    'ja' => 'ja_JP.php',
];
```

The language code is taken from the first language tag of the `HTTP_ACCEPT_LANGUAGE` header (e.g. `ja-JP` → `ja`) to automatically switch dictionary files.  
Unregistered languages fall back to English (`en`).  
Translate messages with `__('keyword')`.

BASIC authentication accounts for access restrictions are registered in the `$hashes` associative array in `config/auth.php`.
The hashes are created as follows:

```sh
php -r 'echo password_hash("password_string", PASSWORD_BCRYPT), PHP_EOL;'
```

### Authentication environment variables

The default account is taken from the following environment variables.  
When neither is set, the account `test:test` is used, except when `HOVELAPI_ENV=production` (set in the production image), where no default account is added.  
Startup fails when only one of them is set, when the hash is not a valid bcrypt hash, or when the user name is already defined in `config/auth.php`.

| Variable | Description |
| --- | --- |
| `HOVELAPI_AUTH_USER` | User name of the default account |
| `HOVELAPI_AUTH_PASSWORD_HASH` | bcrypt hash of the password (created with the command above) |
| `HOVELAPI_ENV` | `production` disables the default `test:test` account |

The hash contains `$`, so wrap it in single quotes in the shell.

```sh
# built-in web server
HOVELAPI_AUTH_USER=alice HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...' php -S localhost:8080 -t public

# Docker / Podman
docker run -p 8080:8080 -e HOVELAPI_AUTH_USER=alice -e HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...' hovelapi
```

`docker compose` reads them from the shell or a `.env` file. In `.env`, wrap the hash in single quotes so that `$` is not expanded:

```sh
# .env
HOVELAPI_AUTH_USER=alice
HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...'
```

For mac and LInux, when accessing the API from `curl`, etc., the API can be accessed by sending the http header with the result of the following command:

```sh
echo -n "user_name:password_string" | base64
# default value) echo -n "test:test" | base64
```

## How to edit

Describe the route in `routes/api.php`.

Declare functions to be executed when route is accessed in `app/api/v1/functions.php`.  
You may also directly describe the process in an anonymous function in route without declaring it in `app/api/v1/functions.php`.

Change the BASIC authentication account from the default one.

Access with a basic authentication header from `curl`, javascript's `fetch()`, or jQuery's `$.ajax()`.

Register messages in the dictionary file for multilingualization if necessary.  
When adding a new language, also register it in `LANG_FILES` in `app/framework/lang.php`.  
You can also use a function without a dictionary file by writing messages directly into the source code.

You are free to add more routes files, dictionary files, and api files.  
Additional routes files and api files must be loaded with `require_once` in `public/index.php`.

## Testing

```sh
composer install

# run all tests
composer test

# run unit tests / feature tests only
composer test:unit
composer test:feature

# run tests in the development container
docker compose exec app composer test

# run E2E tests against a running server (requires Hurl: https://hurl.dev/)
hurl --test --variable base_url=http://localhost:8080 tests/e2e/*.hurl
```

## Special Thanks

AltoRouter: <http://altorouter.com/>  
@mpyw@qiita.com <https://github.com/mpyw-yattemita/php-auth-examples>

## License

MIT
