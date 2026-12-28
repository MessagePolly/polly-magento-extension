<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Setup;

use Magento\Framework\Setup\UninstallInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use MessagePolly\Signals\Model\Config;
use MessagePolly\Signals\Model\ConnectService;
use MessagePolly\Signals\Model\EventClient;

class Uninstall implements UninstallInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly ConnectService $connectService,
        private readonly Config $config
    ) {
    }

    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        $this->eventClient->send('app/uninstalled');
        try {
            $this->connectService->revoke();
        } catch (\Throwable $e) {
            // Best-effort revoke during uninstall.
        }
        $this->config->save(['enabled' => false]);
    }
}
