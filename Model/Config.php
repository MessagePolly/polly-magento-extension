<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const XML_PATH_PREFIX = 'messagepolly_signals/general/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly WriterInterface $configWriter,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_PREFIX . 'enabled',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function get(string $field, ?int $storeId = null): string
    {
        return (string)$this->scopeConfig->getValue(
            self::XML_PATH_PREFIX . $field,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function save(array $config): void
    {
        foreach ($config as $key => $value) {
            $stored = is_bool($value) ? ($value ? '1' : '0') : (string)$value;
            if ($key === 'eventSecret' && $stored !== '') {
                $stored = $this->encryptor->encrypt($stored);
            }
            $this->configWriter->save(self::XML_PATH_PREFIX . $key, $stored);
        }
    }
}
