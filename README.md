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

Until the package is on Packagist, add this GitHub repository as a Composer source:

```bash
composer config repositories.messagepolly vcs https://github.com/MessagePolly/polly-magento-extension
composer require messagepolly/polly-magento-extension:^1.0
bin/magento module:enable MessagePolly_Signals
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

When the package is on Packagist, `composer require messagepolly/polly-magento-extension` is enough for the first command pair.

Production-mode stores need compile and static content deploy so Magento can load the new PHP classes and `pixel.js`. Developer-mode stores can skip those two commands.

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

## After connect

MessagePolly stores the Magento Integration credentials and writes pixel settings under Stores → Configuration → MessagePolly → Signals. Keep the module enabled so the pixel and order events continue to send.

## License

Proprietary. See [LICENSE](LICENSE).
