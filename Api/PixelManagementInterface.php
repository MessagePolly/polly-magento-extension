<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Api;

use MessagePolly\Signals\Api\Data\PixelConfigInterface;

interface PixelManagementInterface
{
    /**
     * @param \MessagePolly\Signals\Api\Data\PixelConfigInterface $config
     * @return bool
     */
    public function save(PixelConfigInterface $config): bool;
}
