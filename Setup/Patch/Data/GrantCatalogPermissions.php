<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use MessagePolly\Signals\Model\ConnectService;

/**
 * Grants category, inventory, and attribute permissions to stores connected before 1.0.4.
 */
class GrantCatalogPermissions implements DataPatchInterface
{
    public function __construct(
        private readonly ConnectService $connectService
    ) {
    }

    public function apply(): self
    {
        $this->connectService->refreshPermissions();
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
