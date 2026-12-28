<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use MessagePolly\Signals\Api\Data\PixelConfigInterface;
use MessagePolly\Signals\Api\PixelManagementInterface;

class PixelManagement implements PixelManagementInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function save(PixelConfigInterface $config): bool
    {
        $toSave = [];
        $enabled = $config->getEnabled();
        if ($enabled !== null) {
            $toSave['enabled'] = filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
        }
        $map = [
            'pixelId' => $config->getPixelId(),
            'merchantId' => $config->getMerchantId(),
            'appUrl' => $config->getAppUrl(),
            'routingHost' => $config->getRoutingHost(),
            'eventsApiUrl' => $config->getEventsApiUrl(),
            'eventSecret' => $config->getEventSecret(),
        ];
        foreach ($map as $key => $value) {
            if ($value !== null && $value !== '') {
                $toSave[$key] = $value;
            }
        }
        $this->config->save($toSave);
        return true;
    }
}
