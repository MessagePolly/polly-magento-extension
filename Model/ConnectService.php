<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Api\OauthServiceInterface;
use Magento\Integration\Model\AuthorizationService;
use Magento\Integration\Model\Integration;
use Magento\Integration\Model\Oauth\ConsumerFactory;
use Magento\Integration\Model\Oauth\Token;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

class ConnectService
{
    public const INTEGRATION_NAME = 'MessagePolly Signals';

    private const ACL_RESOURCES = [
        'Magento_Sales::sales',
        'Magento_Sales::sales_operation',
        'Magento_Sales::sales_order',
        'Magento_Sales::actions',
        'Magento_Sales::actions_view',
        'Magento_Sales::shipment',
        'Magento_Sales::creditmemo',
        'Magento_Customer::customer',
        'Magento_Customer::manage',
        'Magento_Catalog::catalog',
        'Magento_Catalog::catalog_inventory',
        'Magento_Catalog::products',
        'Magento_Catalog::categories',
        'Magento_Catalog::attributes_attributes',
        // Magento ignores this resource when the multi-source inventory modules are absent.
        'Magento_InventorySalesApi::stock',
        'Magento_Backend::store',
        'Magento_Config::config',
        'MessagePolly_Signals::config',
    ];

    public function __construct(
        private readonly IntegrationServiceInterface $integrationService,
        private readonly AuthorizationService $authorizationService,
        private readonly ConsumerFactory $consumerFactory,
        private readonly OauthServiceInterface $oauthService,
        private readonly StoreManagerInterface $storeManager,
        private readonly Curl $curl,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return array{
     *   store_base_url: string,
     *   store_code: string,
     *   consumer_key: string,
     *   consumer_secret: string,
     *   access_token: string,
     *   access_token_secret: string
     * }
     */
    public function createCredentials(?string $storeCode = null): array
    {
        $integration = $this->integrationService->findByName(self::INTEGRATION_NAME);
        if (!$integration->getId()) {
            $integration = $this->integrationService->create([
                'name' => self::INTEGRATION_NAME,
                'email' => 'signals@messagepolly.com',
                'endpoint' => '',
                'status' => Integration::STATUS_ACTIVE,
                'setup_type' => Integration::TYPE_MANUAL,
            ]);
        } else {
            $integration->setStatus(Integration::STATUS_ACTIVE);
            $this->integrationService->update($integration->getData());
        }

        $this->authorizationService->grantPermissions(
            (int)$integration->getId(),
            self::ACL_RESOURCES
        );

        $consumerId = (int)$integration->getConsumerId();
        $consumer = $this->consumerFactory->create()->load($consumerId);
        $access = $this->ensureAccessToken($consumerId);

        $store = $storeCode
            ? $this->storeManager->getStore($storeCode)
            : $this->storeManager->getStore();

        return [
            'store_base_url' => rtrim((string)$store->getBaseUrl(), '/'),
            'store_code' => (string)$store->getCode(),
            'consumer_key' => (string)$consumer->getKey(),
            'consumer_secret' => (string)$consumer->getSecret(),
            'access_token' => (string)$access->getToken(),
            'access_token_secret' => (string)$access->getSecret(),
        ];
    }

    /**
     * @param array<string, string> $payload
     * @return array{redirect?: string}
     */
    public function postCallback(string $appUrl, array $payload): array
    {
        $url = rtrim($appUrl, '/') . '/auth/callback';
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Unable to encode Magento connect payload');
        }
        $this->curl->setTimeout(20);
        $this->curl->addHeader('Content-Type', 'application/json');
        $this->curl->post($url, $json);
        $status = $this->curl->getStatus();
        $body = $this->curl->getBody();
        if ($status < 200 || $status >= 300) {
            $this->logger->error('MessagePolly connect callback failed: ' . $body);
            throw new \RuntimeException('MessagePolly connect callback failed');
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Apply the current permissions to an existing integration without changing its credentials.
     */
    public function refreshPermissions(): void
    {
        $integration = $this->integrationService->findByName(self::INTEGRATION_NAME);
        if (!$integration->getId() || (int)$integration->getStatus() !== Integration::STATUS_ACTIVE) {
            return;
        }

        $this->authorizationService->grantPermissions(
            (int)$integration->getId(),
            self::ACL_RESOURCES
        );
    }

    public function revoke(): void
    {
        $integration = $this->integrationService->findByName(self::INTEGRATION_NAME);
        if ($integration->getId()) {
            $this->integrationService->delete((int)$integration->getId());
        }
    }

    private function ensureAccessToken(int $consumerId): Token
    {
        $existing = $this->oauthService->getAccessToken($consumerId);
        if ($existing instanceof Token && $existing->getToken() && $existing->getSecret()) {
            return $existing;
        }

        $this->oauthService->createAccessToken($consumerId, false);
        $created = $this->oauthService->getAccessToken($consumerId);
        if (!$created instanceof Token || !$created->getToken() || !$created->getSecret()) {
            throw new \RuntimeException('Unable to create Magento integration access token');
        }

        return $created;
    }
}
