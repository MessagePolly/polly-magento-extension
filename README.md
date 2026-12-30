# MessagePolly for Magento

This module connects a Magento store to MessagePolly. After it is installed and enabled:

- the storefront loads the MessagePolly Signals pixel
- Magento sends checkout, order, shipment, invoice, cancel, and refund events
- the merchant can approve the MessagePolly integration in Magento Admin

MessagePolly then writes the pixel settings. A later pixel change does not need another module deploy. A new module version does.

Supported stores: Magento Open Source and Adobe Commerce PaaS or on-prem, Magento 2.4.6 or later, PHP 8.2 or 8.3.

## Who installs it

A Magento developer or the store host installs this module on the Magento server. Magento has no remote app install, so the files have to land on that store, then Magento has to enable the module.

After the module is live, the merchant connects the store from the MessagePolly dashboard.

## Install with Composer

The package is on Packagist: [messagepolly/polly-magento-extension](https://packagist.org/packages/messagepolly/polly-magento-extension). Run these commands in the Magento root:

```bash
composer require messagepolly/polly-magento-extension
bin/magento module:enable MessagePolly_Signals
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

## Install by copying files

Copy this repository into `app/code/MessagePolly/Signals`, then run the same `bin/magento` commands.

## Adobe Commerce Cloud

Add `messagepolly/polly-magento-extension` to the Cloud project `composer.json`, commit `composer.lock`, and deploy. Cloud runs upgrade, compile, and static content deploy.

## Connect

1. Install and enable this module on the store.
2. In MessagePolly, open Integrations and choose Connect Magento.
3. Enter the public storefront URL.
4. Sign in to Magento Admin and approve the MessagePolly Signals integration.
5. Return to MessagePolly and check the connection.

Connect starts at `{store}/messagepolly/connect/start`. If that URL returns a Magento 404 page, the module is not installed or not enabled yet.

## Update

When Packagist publishes a new version, MessagePolly shows an update notice on the connected Magento store. Update the module in the Magento root. You do not need to disconnect MessagePolly.

Stores on 1.0.3 or later report the installed version at `{store}/messagepolly/module/status`.

Version 1.0.4 adds category, inventory, and product attribute permissions for catalogue sync. `bin/magento setup:upgrade` applies them to stores that are already connected.

```bash
composer update messagepolly/polly-magento-extension
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

Adobe Commerce Cloud: bump the package in `composer.json`, commit `composer.lock`, and deploy.

## After connect

MessagePolly stores the Magento Integration credentials and writes pixel settings under Stores → Configuration → MessagePolly → Signals. Keep the module enabled so the pixel and order events continue to send.

## License

Proprietary. See [LICENSE](LICENSE).
