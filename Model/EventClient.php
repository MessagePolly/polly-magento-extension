<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class EventClient
{
    public function __construct(
        private readonly Config $config,
        private readonly Curl $curl,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    public function send(string $topic, array $payload = []): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }
        $appUrl = rtrim($this->config->get('appUrl'), '/');
        $secret = $this->config->get('eventSecret');
        if ($appUrl === '' || $secret === '') {
            return;
        }

        try {
            $store = $this->storeManager->getStore();
            $body = array_merge($payload, [
                'topic' => $topic,
                'store_base_url' => rtrim((string)$store->getBaseUrl(), '/'),
                'store_code' => (string)$store->getCode(),
            ]);
            $json = json_encode($body, JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                return;
            }
            $signature = hash_hmac('sha256', $json, $secret);
            $this->curl->setTimeout(3);
            $this->curl->addHeader('Content-Type', 'application/json');
            $this->curl->addHeader('X-MessagePolly-Signature', $signature);
            $this->curl->addHeader('X-Magento-Store-Url', $body['store_base_url']);
            $this->curl->addHeader('X-Magento-Store-Code', $body['store_code']);
            $this->curl->post($appUrl . '/events', $json);
        } catch (\Throwable $e) {
            $this->logger->warning('MessagePolly event send failed: ' . $e->getMessage());
        }
    }
}
