<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use MessagePolly\Signals\Model\EventClient;

class CheckoutSubmitAllAfter implements ObserverInterface
{
    public function __construct(private readonly EventClient $eventClient)
    {
    }

    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getQuote();
        if (!$quote instanceof Quote) {
            return;
        }
        $this->eventClient->send('checkout/started', [
            'quote_id' => (string)$quote->getId(),
            'checkout_token' => (string)$quote->getId(),
        ]);
        if ($quote->getPayment() && $quote->getPayment()->getMethod()) {
            $this->eventClient->send('checkout/payment', [
                'quote_id' => (string)$quote->getId(),
                'checkout_token' => (string)$quote->getId(),
            ]);
        }
    }
}
