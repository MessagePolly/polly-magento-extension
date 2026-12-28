<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order\Invoice;
use MessagePolly\Signals\Model\EventClient;
use MessagePolly\Signals\Model\OrderSerializer;

class InvoicePay implements ObserverInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly OrderSerializer $serializer
    ) {
    }

    public function execute(Observer $observer): void
    {
        $invoice = $observer->getEvent()->getInvoice();
        if (!$invoice instanceof Invoice) {
            return;
        }
        $order = $invoice->getOrder();
        if (!$order) {
            return;
        }
        $this->eventClient->send('orders/paid', [
            'order' => $this->serializer->fromOrder($order),
        ]);
    }
}
