<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Controller\Adminhtml\Connect;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use MessagePolly\Signals\Model\ConnectService;
use MessagePolly\Signals\Model\ConnectState;
use Psr\Log\LoggerInterface;

class Complete extends Action
{
    public const ADMIN_RESOURCE = 'Magento_Backend::admin';

    public function __construct(
        Context $context,
        private readonly RawFactory $rawFactory,
        private readonly ConnectState $connectState,
        private readonly ConnectService $connectService,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect|Raw
    {
        $pending = $this->connectState->read();
        if ($pending === null) {
            return $this->plain('MessagePolly connect session expired. Start connect again from MessagePolly.', 400);
        }

        try {
            $credentials = $this->connectService->createCredentials($pending['store_code'] ?: null);
            $response = $this->connectService->postCallback($pending['app_url'], array_merge($credentials, [
                'state' => $pending['state'],
            ]));
            $target = (string)($response['redirect'] ?? '');
            if ($target === '') {
                return $this->plain('MessagePolly did not return a redirect URL.', 502);
            }
            $this->connectState->clear();
            $redirect = $this->resultRedirectFactory->create();
            $redirect->setUrl($target);
            return $redirect;
        } catch (\Throwable $e) {
            $this->logger->error('MessagePolly connect failed: ' . $e->getMessage());
            return $this->plain('MessagePolly connect failed. Check Magento logs.', 500);
        }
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
