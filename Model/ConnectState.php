<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

class ConnectState
{
    public const COOKIE_NAME = 'messagepolly_connect';
    private const TTL_SECONDS = 600;

    public function __construct(
        private readonly CookieManagerInterface $cookieManager,
        private readonly CookieMetadataFactory $cookieMetadataFactory,
        private readonly DeploymentConfig $deploymentConfig,
        private readonly HttpRequest $request
    ) {
    }

    public function save(string $state, string $appUrl, string $storeCode): void
    {
        $payload = json_encode([
            'state' => $state,
            'app_url' => $appUrl,
            'store_code' => $storeCode,
            'exp' => time() + self::TTL_SECONDS,
        ], JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \RuntimeException('Unable to encode MessagePolly connect state');
        }

        $value = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=') . '.' . $this->sign($payload);
        $metadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setDuration(self::TTL_SECONDS)
            ->setPath('/')
            ->setHttpOnly(true)
            ->setSecure($this->request->isSecure())
            ->setSameSite('Lax');
        $this->cookieManager->setPublicCookie(self::COOKIE_NAME, $value, $metadata);
    }

    /**
     * @return array{state: string, app_url: string, store_code: string}|null
     */
    public function read(): ?array
    {
        $raw = (string)$this->cookieManager->getCookie(self::COOKIE_NAME);
        if ($raw === '' || !str_contains($raw, '.')) {
            return null;
        }

        [$encoded, $signature] = explode('.', $raw, 2);
        $payload = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($payload === false || !hash_equals($this->sign($payload), $signature)) {
            return null;
        }

        $data = json_decode($payload, true);
        if (!is_array($data)) {
            return null;
        }

        $state = (string)($data['state'] ?? '');
        $appUrl = (string)($data['app_url'] ?? '');
        $storeCode = (string)($data['store_code'] ?? '');
        $exp = (int)($data['exp'] ?? 0);
        if ($state === '' || $appUrl === '' || $exp < time()) {
            return null;
        }

        return [
            'state' => $state,
            'app_url' => $appUrl,
            'store_code' => $storeCode,
        ];
    }

    public function hasPending(): bool
    {
        return $this->read() !== null;
    }

    public function clear(): void
    {
        $metadata = $this->cookieMetadataFactory->createPublicCookieMetadata()
            ->setPath('/')
            ->setHttpOnly(true)
            ->setSecure($this->request->isSecure())
            ->setSameSite('Lax');
        $this->cookieManager->deleteCookie(self::COOKIE_NAME, $metadata);
    }

    private function sign(string $payload): string
    {
        $key = $this->deploymentConfig->get('crypt/key');
        if (is_array($key)) {
            $key = (string)reset($key);
        }
        return hash_hmac('sha256', $payload, (string)$key);
    }
}
