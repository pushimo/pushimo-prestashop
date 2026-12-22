# Contributing

Bug reports and pull requests are welcome.

1. `composer install`
2. Put the folder in `modules/pushimo` of a **test** shop.
3. Make your change. Run `composer test` and `composer cs-fix`.

## Rules

- Every text goes through `trans()` or `{l}` and is added to the four files in `translations/`. A test checks it.
- Escape every value in the templates.
- A hook only queues a notification. It never calls the API.
- An error in the module must never stop an order.
- Files in `controllers/` and `pushimo.php` must stay readable by PHP 7.2: an old server then shows a message, not an error page.

## Integration tests

They place orders and change settings, so use a test shop only.

```bash
php tests/Integration/events.php /path/to/prestashop
php tests/Integration/delivery.php /path/to/prestashop http://127.0.0.1:8095 /path/to/mode
```

`delivery.php` needs a small HTTP server that answers with the status written in the `mode` file (`ok`, `500`, `429`, `422`, `401`, `402`) and adds one line per request to `log` next to it.

## Release

1. Change the version in `pushimo.php` and `src/Config.php`, and add it to `CHANGELOG.md`.
2. Push a tag such as `v1.0.1`. GitHub builds `pushimo.zip` and adds it to the release.
