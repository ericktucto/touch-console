# touch-console

A console for [Touch](https://github.com/ericktucto/touch) applications, built on
[symfony/console](https://symfony.com/doc/current/components/console.html) 7.4 or 8. It lists the routes, compiles
the container, empties the caches, tells what is wrong with the configuration and serves the application while you
develop.

- [Installation](#installation)
- [The application](#the-application)
- [Commands](#commands)
- [Deploying](#deploying)
- [Limits](#limits)

## Installation

It needs PHP 8.4 and Touch 1.12 or later.

```bash
composer require ericktucto/touch-console
vendor/bin/touch-console
```

Install it with `require`, not `require --dev`, if you use it to deploy.

## The application

The console loads your application from `bootstrap/app.php`, which creates it, adds its routes and returns it:

```php
<?php
// bootstrap/app.php
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Touch\Application;
use Touch\Core\Kernel;
use Touch\Http\Response;

$app = Application::create(new Kernel(dirname(__DIR__)));

$app->route()->get('/', fn() => Response::json(['message' => 'Hello']))->setName('home');
$app->route()->get('/users/{id}', fn() => Response::json([]))->setName('users.show');

return $app;
```

The front controller, `public/index.php`, only runs it:

```php
<?php
(require dirname(__DIR__) . '/bootstrap/app.php')->run();
```

The project root is the folder that holds `vendor/`.

## Commands

`vendor/bin/touch-console help <command>` shows the arguments and options of each one. A command exits with code `0`
when it works and `1` when it does not. Errors and warnings go to stderr, so what you capture from stdout is only the
result.

| Command | What it does |
|---|---|
| [`route:list`](#routelist) | Lists the routes |
| [`route:url`](#routeurl) | Prints the URL of a named route |
| [`serve`](#serve) | Serves the application, for development |
| [`container:compile`](#containercompile) | Compiles the container |
| [`cache:clear`](#cacheclear) | Deletes the compiled container and empties the caches |
| [`container:list`](#containerlist) | Lists the entries of the container |
| [`about`](#about) | Versions and settings |
| [`config:show`](#configshow) | Prints the config, without secrets |
| [`config:check`](#configcheck) | Tells whether the application starts |

### `route:list`

Method, path, name, handler and the middleware of the route and its group. The routes outside groups come first, in
the order they were defined, then those of the groups. The global middleware of the router is shown above the table.
No controller is created to list them.

```bash
vendor/bin/touch-console route:list
vendor/bin/touch-console route:list --method=GET --path=/users --name=users.
vendor/bin/touch-console route:list --json
```

`--method` matches any method of the route; `--path` and `--name` match a part of the text.

A route that only answers to a scheme, host or port shows them before the path (`https://api.example.com/users`),
with `*` when it has no host (`*:8080/users`).

With `--json` you get a list, `[]` when there are no routes. `name` is `null` when the route has none, and
`middleware` does not include the global one:

```json
[
    {
        "method": ["GET"],
        "path": "/users/{id}",
        "name": "users.show",
        "handler": "Closure (bootstrap/app.php:12)",
        "middleware": []
    }
]
```

### `route:url`

The URL of a named route, without scheme or host.

```bash
vendor/bin/touch-console route:url users.show id=5          # /users/5
vendor/bin/touch-console route:url users.show id=5 tab=all  # /users/5?tab=all
```

Parameters are written as `key=value`. Those of the path are encoded, so a space, `?` or `/` stays inside its
parameter (a slash becomes `%2F`). The ones the path does not use go in the query string.

It fails when the name does not exist, a parameter of the path is missing or empty, a key is empty or repeated, or a
parameter has no `=`.

### `serve`

PHP's built-in web server over `public/`. **For development only.**

```bash
vendor/bin/touch-console serve                              # http://127.0.0.1:8000
vendor/bin/touch-console serve --host=0.0.0.0 --port=9000   # reachable from your network
```

A file that exists in `public/` is served as it is; any other request goes to `public/index.php`. A symbolic link
inside `public/` that points outside it (such as `public/storage`) is not served as a file.

Stop it with Ctrl+C. It exits with code `0` after Ctrl+C, `143` after `SIGTERM` and `1` when it cannot start. Without
the `pcntl` extension, killing only the console process leaves `php -S` running; Ctrl+C still stops both.

### `container:compile`

Compiles the container now, so that the first request does not have to. It needs compilation enabled in
`bootstrap/app.php`, before the application is created:

```php
$kernel = new Kernel(dirname(__DIR__));
$kernel->getBuilder()->enableCompilation(dirname(__DIR__) . '/var/cache/container');
$app = Application::create($kernel);
```

It deletes the compiled file and runs `bootstrap/app.php` in another PHP process, which writes it again. The old file
is deleted before the new one is built: if the build fails there is none, and the first request compiles it. Without
compilation enabled it says how to enable it and exits with code `1`.

The file belongs to the user who runs the command: the web server must be able to read it. A server with
`opcache.validate_timestamps=0` keeps the old one until it restarts.

### `cache:clear`

Deletes the compiled container and empties the folders that the providers declare with
`Touch\Core\Contracts\CachingProvider` (Twig's and `touch-data`'s do). The folders themselves are kept, hidden files
included in what is deleted, and symbolic links are removed without touching what they point to.

The folders must be **absolute** (`dirname(__DIR__) . '/var/cache/twig'`) and inside the project. These are not
emptied, and the command says why and exits with code `1`: a relative path, a symbolic link, a file, the root of the
project, its `bootstrap`, `public`, `src` and `vendor` folders, and anything outside the project.

**Keep sessions and rate limits out of the cache folders** (for example in `var/sessions` and `var/rate-limit`),
or every deploy logs everybody out.

### `container:list`

The names of the entries of the container, sorted, one per line. With an argument, only those that contain it, in any
case.

```bash
vendor/bin/touch-console container:list
vendor/bin/touch-console container:list router
```

It does not tell which provider added each entry: PHP-DI does not keep it.

### `about`

The versions of Touch, of the `touch-*` packages and of PHP; whether `mbstring`, `apcu`, `redis` and `pdo` are
loaded; the root, the environment, the compiled container, the providers and the trusted proxies. The extensions are
those of the command line PHP, which may differ from the web server's.

### `config:show`

The config in YAML, with the environment variables already put, plus what Touch adds (`debug`, `app.project_dir`).

```bash
vendor/bin/touch-console config:show
vendor/bin/touch-console config:show databases.mysql
```

The value of any key whose name contains `password`, `passwd`, `secret`, `token`, `key`, `credential` or `dsn` is
shown as `********`, with everything under it, and so is the password inside a URL. A secret under another name is
shown, so read the output before you share it.

### `config:check`

Loads the application (config, environment variables, providers, definition files and route groups) and prints a line
with the environment and the number of routes and providers. If something fails it prints the error and exits with
code `1`.

It does not create the entries of the container or the controllers, so an error in one of them only shows up when it
is used.

## Deploying

```bash
composer install --no-dev --optimize-autoloader
vendor/bin/touch-console cache:clear
vendor/bin/touch-console container:compile
vendor/bin/touch-console config:check
```

The order matters: `cache:clear` also deletes the compiled container, and `config:check` checks the new one. Run them
as a user whose files the web server can read, with the same environment variables as the application.

`bootstrap/app.php` must not print anything: it would end up in the output of the commands.

### A broken compiled container

The commands load the application, so with a compiled container they use the compiled one. If an old or broken file
keeps the application from starting, not even `cache:clear` works: delete the file by hand (the error says which) and
run `container:compile`.

## Limits

- `route:list` shows neither the middleware added with `wrap()` nor the ones of a `middlewareGroup()` set on the
  router itself.
- With a custom `vendor-dir` that is not directly inside the project, the console does not find the project root.

## License

[MIT](LICENSE.md)
