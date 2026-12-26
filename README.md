# Pushimo for PrestaShop

Get a push notification on your phone for each new order, payment problem, customer message and low stock.

The official [Pushimo](https://pushimo.com) module. Free, no cron job, nothing added to your shop's pages.

<p align="center"><a href="https://github.com/pushimo/pushimo-prestashop/releases/latest"><img src="docs/images/download.png" alt="Download the free module" width="380"></a></p>

<p align="center">Click the button, then click <b>pushimo.zip</b> on the page that opens.<br>Do not use the green <b>Code</b> button or "Source code": PrestaShop cannot install those files.</p>

<p align="center"><img src="docs/images/overview.png" alt="Pushimo in the PrestaShop back office" width="860"></p>

## What you need

- PrestaShop 8.0 to 9.x
- PHP 8.1 or newer
- A free [Pushimo account](https://pushimo.com/signup/) and the [Pushimo app](https://pushimo.com/app/) on your phone

## Install

1. Download **pushimo.zip** from the [latest release](https://github.com/pushimo/pushimo-prestashop/releases/latest).
2. In your back office, open **Modules > Module Manager**, click **Upload a module** and choose the file.
3. Click **Configure**.

## Connect your shop

Click **Connect to Pushimo**. Log in or sign up on pushimo.com, click **Connect shop**, and you are back in your shop.

<img src="docs/images/connect.png" alt="The Connect to Pushimo screen" width="860">

If your phone is not linked yet, the module shows the three steps to do it.

You can also connect with a one-time code from your [Pushimo dashboard](https://pushimo.com/dashboard/?tab=sites) or with an API key: open **Connect with a code or an API key**.

Then click **Send test notification**. Your phone rings.

## Choose your alerts

Open **Notifications**. Every switch is saved at once.

<img src="docs/images/notifications.png" alt="The list of alerts" width="860">

| Alert | On at first | Options |
| --- | --- | --- |
| New order | Yes | Minimum amount |
| Payment problem | Yes | |
| Order status change | Yes | Choose the statuses |
| Refund | Yes | |
| Return request | Yes | |
| New customer | Yes | |
| Customer message | Yes | |
| Newsletter sign-up | No | |
| Out of stock | Yes | |
| Low stock | Yes | Your own level |
| Daily summary | No | Hour |

In **Settings** you choose which devices receive them, set quiet hours, and decide if customer names are shown. They are hidden at first.

### Website Health Check

With a paid [website plan](https://pushimo.com/pricing/#wordpress-plans), Pushimo opens your shop from outside every 5 minutes. You get an alert when it goes down and another when it is back, plus reminders before your SSL certificate and domain name expire. These alerts are not counted in your monthly notifications. Turn it on at the top of **Notifications**.

## Good to know

- **Your customers never wait.** The order page is sent first, the notification after it.
- **Page caches do not matter.** Notifications start from the order itself, on the server, not from a page.
- **No doubles.** Each event is stored once, and Pushimo refuses a second copy.
- **Bulk changes are grouped.** Change 200 orders at once and you get 5 alerts and one summary, not 200. New orders are never grouped.
- **If Pushimo cannot be reached**, the module tries again for up to 24 hours. **History** shows what was sent and lets you send a failed alert again.
- **Multistore** works: choose a shop at the top of the page to give it its own settings or its own account.
- **Send a push:** write your own notification in the module, choose the phones and send it, or send it as a TODO that stays on top until you complete it.
- **Languages:** English, French, Spanish, Italian and German.

## Privacy and security

- The API key is stored encrypted with your shop's own secret.
- Customer names, e-mails and messages are not sent unless you turn on **Show customer details**.
- Only employees who may edit the module can change anything.
- Uninstalling removes the settings, the history and, with one-click connect, the shop's API key.

Found a security problem? See [SECURITY.md](SECURITY.md).

## Questions

**Do I need a cron job?** No. Retries and the daily summary run when someone visits your shop. If your shop has very few visits, **Settings > Connection** has an address you can call every 5 minutes.

**I moved my shop and it says "Paused".** The key cannot be read with the new shop's secret. Click **Connect again**. Your settings are kept.

**Does it work with PrestaShop 1.7?** No. It needs PHP 8.1, which PrestaShop 1.7 does not support.

**Something else?** [Write to us](https://pushimo.com/contact/).

## For developers

```bash
composer install
composer test        # unit tests
composer cs          # code style
bin/build.sh         # build/pushimo.zip
```

`tests/Integration` runs in a real test shop: every event, and delivery errors against a fake API. The module sends with the official [PHP SDK](https://github.com/pushimo/pushimo-php). See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[Academic Free License 3.0](LICENSE.md)
