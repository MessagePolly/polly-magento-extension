<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Api\Data;

interface PixelConfigInterface
{
    /**
     * @return bool|null
     */
    public function getEnabled();

    /**
     * @param bool|int|string|null $enabled
     * @return $this
     */
    public function setEnabled($enabled);

    /**
     * @return string|null
     */
    public function getPixelId();

    /**
     * @param string|null $pixelId
     * @return $this
     */
    public function setPixelId($pixelId);

    /**
     * @return string|null
     */
    public function getMerchantId();

    /**
     * @param string|null $merchantId
     * @return $this
     */
    public function setMerchantId($merchantId);

    /**
     * @return string|null
     */
    public function getAppUrl();

    /**
     * @param string|null $appUrl
     * @return $this
     */
    public function setAppUrl($appUrl);

    /**
     * @return string|null
     */
    public function getRoutingHost();

    /**
     * @param string|null $routingHost
     * @return $this
     */
    public function setRoutingHost($routingHost);

    /**
     * @return string|null
     */
    public function getEventsApiUrl();

    /**
     * @param string|null $eventsApiUrl
     * @return $this
     */
    public function setEventsApiUrl($eventsApiUrl);

    /**
     * @return string|null
     */
    public function getEventSecret();

    /**
     * @param string|null $eventSecret
     * @return $this
     */
    public function setEventSecret($eventSecret);
}
