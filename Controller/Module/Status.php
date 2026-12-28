<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Controller\Module;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

class Status implements HttpGetActionInterface
{
    public function __construct(
        private readonly JsonFactory $jsonFactory,
        private readonly ComponentRegistrar $componentRegistrar
    ) {
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setHeader('Cache-Control', 'no-store', true);
        $result->setData([
            'installed' => true,
            'module' => 'MessagePolly_Signals',
            'version' => $this->moduleVersion(),
        ]);
        return $result;
    }

    private function moduleVersion(): ?string
    {
        $path = $this->componentRegistrar->getPath(
            ComponentRegistrar::MODULE,
            'MessagePolly_Signals'
        );
        if (!$path) {
            return null;
        }
        $composerFile = $path . '/composer.json';
        if (!is_readable($composerFile)) {
            return null;
        }
        $json = json_decode((string)file_get_contents($composerFile), true);
        $version = is_array($json) ? ($json['version'] ?? null) : null;
        return is_string($version) && $version !== '' ? $version : null;
    }
}
