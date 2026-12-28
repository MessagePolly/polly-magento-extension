<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use MessagePolly\Signals\Model\EventClient;
use MessagePolly\Signals\Model\OrderSerializer;

class CheckoutSubmitAllAfter implements ObserverInterface
{
    public function __construct(
        private readonly EventClient $eventClient,
        private readonly OrderSerializer $serializer
    ) {
    }

    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getQuote();
        if (!$quote instanceof Quote) {
            return;
        }
        $order = $this->serializer->fromQuote($quote);
        $token = [
            'quote_id' => (string)$quote->getId(),
            'checkout_token' => (string)$quote->getId(),
            'order' => $order,
        ];
        $this->eventClient->send('checkout/started', $token);
        if ($quote->getPayment() && $quote->getPayment()->getMethod()) {
            $this->eventClient->send('checkout/payment', $token);
        }
    }
}
