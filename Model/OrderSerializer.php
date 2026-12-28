<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;

class OrderSerializer
{
    public function fromOrder(OrderInterface $order): array
    {
        $billing = $order->getBillingAddress();
        $shipping = $order->getShippingAddress();
        $items = [];
        foreach ($order->getAllVisibleItems() as $item) {
            $items[] = [
                'product_id' => $item->getProductId(),
                'sku' => $item->getSku(),
                'name' => $item->getName(),
                'qty_ordered' => (float)$item->getQtyOrdered(),
                'price' => (float)$item->getPrice(),
            ];
        }

        $payment = $order->getPayment();
        return [
            'entity_id' => $order->getEntityId(),
            'increment_id' => $order->getIncrementId(),
            'quote_id' => $order->getQuoteId(),
            'state' => $order->getState(),
            'status' => $order->getStatus(),
            'grand_total' => (float)$order->getGrandTotal(),
            'order_currency_code' => $order->getOrderCurrencyCode(),
            'customer_id' => $order->getCustomerId(),
            'customer_email' => $order->getCustomerEmail(),
            'customer_firstname' => $order->getCustomerFirstname(),
            'customer_lastname' => $order->getCustomerLastname(),
            'billing_telephone' => $billing ? $billing->getTelephone() : null,
            'shipping_telephone' => $shipping ? $shipping->getTelephone() : null,
            'remote_ip' => $order->getRemoteIp(),
            'created_at' => $order->getCreatedAt(),
            'items' => $items,
            'payment_method' => $payment ? $payment->getMethod() : null,
            'total_paid' => (float)$order->getTotalPaid(),
            'is_fully_shipped' => $order instanceof Order ? !$order->canShip() && (float)$order->getTotalQtyOrdered() > 0 : false,
            'consent_status' => (int)$order->getCustomerIsGuest() === 0 ? 1 : 0,
        ];
    }

    public function withShipment(OrderInterface $order, Shipment $shipment): array
    {
        $payload = $this->fromOrder($order);
        $tracks = $shipment->getAllTracks();
        if ($tracks) {
            $track = reset($tracks);
            $payload['tracking_number'] = $track->getTrackNumber();
            $payload['tracking_company'] = $track->getTitle();
        }
        $payload['is_fully_shipped'] = $order instanceof Order ? !$order->canShip() : true;
        return $payload;
    }
}
