# MessagePolly Signals for Magento

Magento 2 module `MessagePolly_Signals`. It installs the MessagePolly Signals pixel on the storefront, sends order and checkout events, and completes the Magento Integration handshake with the hosted MessagePolly Magento app.

Magento Open Source and Adobe Commerce PaaS/on-prem, Magento 2.4.6+ and PHP 8.2 or 8.3.

The hosted connect and event service lives in the private `magento-app` repository. This repository is only the code that runs on the Magento store.

## Install with Composer

```bash
composer require messagepolly/module-signals
bin/magento module:enable MessagePolly_Signals
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

Until the package is on Packagist, install from this GitHub repository:

```bash
composer config repositories.messagepolly vcs https://github.com/MessagePolly/module-signals
composer require messagepolly/module-signals:^1.0
bin/magento module:enable MessagePolly_Signals
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
bin/magento cache:flush
```

Developer-mode stores can skip `setup:di:compile` and `setup:static-content:deploy`.

## Install by copying files

Copy this repository to `app/code/MessagePolly/Signals`, then run the same Magento commands.

## Adobe Commerce Cloud

Add the package to the Cloud project `composer.json`, commit `composer.lock`, and deploy. Cloud runs upgrade, compile, and static content deploy.

## Connect

After the module is enabled:

1. Open MessagePolly and connect the Magento store.
2. Approve the integration in Magento Admin.
3. MessagePolly writes the pixel settings. A later pixel change does not need another module deploy.

## License

Proprietary. See [LICENSE](LICENSE).
