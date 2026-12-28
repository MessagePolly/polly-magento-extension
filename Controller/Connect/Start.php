<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Controller\Connect;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Model\StoreManagerInterface;
use MessagePolly\Signals\Model\ConnectState;

class Start implements HttpGetActionInterface
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RedirectFactory $redirectFactory,
        private readonly RawFactory $rawFactory,
        private readonly DeploymentConfig $deploymentConfig,
        private readonly StoreManagerInterface $storeManager,
        private readonly ConnectState $connectState
    ) {
    }

    public function execute(): Redirect|Raw
    {
        $state = (string)$this->request->getParam('state');
        $appUrl = (string)$this->request->getParam('app_url');
        $storeCode = (string)$this->request->getParam('store_code');

        if ($state === '' || $appUrl === '') {
            return $this->plain('Missing MessagePolly connect parameters.', 400);
        }

        $this->connectState->save($state, $appUrl, $storeCode);

        $adminFront = (string)$this->deploymentConfig->get('backend/frontName') ?: 'admin';
        $base = rtrim((string)$this->storeManager->getStore()->getBaseUrl(), '/');
        $redirect = $this->redirectFactory->create();
        $redirect->setUrl($base . '/' . $adminFront . '/');
        return $redirect;
    }

    private function plain(string $message, int $status): Raw
    {
        $raw = $this->rawFactory->create();
        $raw->setHttpResponseCode($status);
        $raw->setHeader('Content-Type', 'text/plain; charset=UTF-8', true);
        $raw->setContents($message);
        return $raw;
    }
}
