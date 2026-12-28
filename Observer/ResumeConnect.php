<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Backend\Model\UrlInterface as BackendUrl;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use MessagePolly\Signals\Model\ConnectState;

class ResumeConnect implements ObserverInterface
{
    public function __construct(
        private readonly AdminSession $adminSession,
        private readonly ConnectState $connectState,
        private readonly BackendUrl $backendUrl,
        private readonly HttpResponse $response,
        private readonly ActionFlag $actionFlag
    ) {
    }

    public function execute(Observer $observer): void
    {
        if (!$this->adminSession->isLoggedIn() || !$this->connectState->hasPending()) {
            return;
        }

        $request = $observer->getEvent()->getRequest();
        $module = (string)$request->getModuleName();
        $controller = (string)$request->getControllerName();
        if ($module === 'messagepolly' && $controller === 'connect') {
            return;
        }

        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $this->response->setRedirect($this->backendUrl->getUrl('messagepolly/connect/complete'));
    }
}
