<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\DataObject;
use MessagePolly\Signals\Api\Data\PixelConfigInterface;

class PixelConfig extends DataObject implements PixelConfigInterface
{
    public function getEnabled()
    {
        return $this->getData('enabled');
    }

    public function setEnabled($enabled)
    {
        return $this->setData('enabled', $enabled);
    }

    public function getPixelId()
    {
        return $this->getData('pixel_id') ?? $this->getData('pixelId');
    }

    public function setPixelId($pixelId)
    {
        return $this->setData('pixel_id', $pixelId);
    }

    public function getMerchantId()
    {
        return $this->getData('merchant_id') ?? $this->getData('merchantId');
    }

    public function setMerchantId($merchantId)
    {
        return $this->setData('merchant_id', $merchantId);
    }

    public function getAppUrl()
    {
        return $this->getData('app_url') ?? $this->getData('appUrl');
    }

    public function setAppUrl($appUrl)
    {
        return $this->setData('app_url', $appUrl);
    }

    public function getRoutingHost()
    {
        return $this->getData('routing_host') ?? $this->getData('routingHost');
    }

    public function setRoutingHost($routingHost)
    {
        return $this->setData('routing_host', $routingHost);
    }

    public function getEventsApiUrl()
    {
        return $this->getData('events_api_url') ?? $this->getData('eventsApiUrl');
    }

    public function setEventsApiUrl($eventsApiUrl)
    {
        return $this->setData('events_api_url', $eventsApiUrl);
    }

    public function getEventSecret()
    {
        return $this->getData('event_secret') ?? $this->getData('eventSecret');
    }

    public function setEventSecret($eventSecret)
    {
        return $this->setData('event_secret', $eventSecret);
    }
}
