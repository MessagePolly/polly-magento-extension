<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use MessagePolly\Signals\Model\EventClient;
use MessagePolly\Signals\Model\OrderSerializer;

class ShipmentSaveAfter implements ObserverInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly OrderSerializer $serializer
    ) {
    }

    public function execute(Observer $observer): void
    {
        $shipment = $observer->getEvent()->getShipment();
        if (!$shipment instanceof Shipment) {
            return;
        }
        $order = $shipment->getOrder();
        if (!$order instanceof Order || $order->canShip()) {
            return;
        }
        $this->eventClient->send('orders/fulfilled', [
            'order' => $this->serializer->withShipment($order, $shipment),
        ]);
    }
}
