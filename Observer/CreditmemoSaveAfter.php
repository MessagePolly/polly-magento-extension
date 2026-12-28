<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Creditmemo;
use MessagePolly\Signals\Model\EventClient;
use MessagePolly\Signals\Model\OrderSerializer;

class CreditmemoSaveAfter implements ObserverInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly OrderSerializer $serializer
    ) {
    }

    public function execute(Observer $observer): void
    {
        $creditmemo = $observer->getEvent()->getCreditmemo();
        if (!$creditmemo instanceof Creditmemo) {
            return;
        }
        $order = $creditmemo->getOrder();
        if (!$order) {
            return;
        }
        $this->eventClient->send('refunds/create', [
            'order' => $this->serializer->fromOrder($order),
        ]);
    }
}
