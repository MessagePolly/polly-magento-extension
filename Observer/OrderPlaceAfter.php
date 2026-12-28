<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\Data\OrderInterface;
use MessagePolly\Signals\Model\EventClient;
use MessagePolly\Signals\Model\OrderSerializer;

class OrderPlaceAfter implements ObserverInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly OrderSerializer $serializer
    ) {
    }

    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order instanceof OrderInterface) {
            return;
        }
        $payload = $this->serializer->fromOrder($order);
        $this->eventClient->send('orders/create', ['order' => $payload]);
        $state = strtolower((string)$order->getState());
        if (in_array($state, ['processing', 'complete'], true) || (float)$order->getTotalPaid() > 0) {
            $this->eventClient->send('orders/paid', ['order' => $payload]);
        }
    }
}
