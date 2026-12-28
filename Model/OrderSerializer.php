<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Model;

use Magento\Framework\App\RequestInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Shipment;
use Magento\Store\Model\StoreManagerInterface;

class OrderSerializer
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function fromQuote(Quote $quote): array
    {
        $billing = $quote->getBillingAddress();
        $shipping = $quote->getShippingAddress();
        $items = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $items[] = [
                'product_id' => $item->getProductId(),
                'sku' => $item->getSku(),
                'name' => $item->getName(),
                'qty_ordered' => (float)$item->getQty(),
                'price' => (float)$item->getPrice(),
            ];
        }
        return array_merge(
            $this->addressFields($billing, $shipping),
            $this->sessionAttribution(),
            [
                'quote_id' => $quote->getId(),
                'grand_total' => (float)$quote->getGrandTotal(),
                'order_currency_code' => (string)$quote->getQuoteCurrencyCode(),
                'customer_id' => $quote->getCustomerId(),
                'customer_email' => $quote->getCustomerEmail(),
                'customer_firstname' => $quote->getCustomerFirstname(),
                'customer_lastname' => $quote->getCustomerLastname(),
                'customer_gender' => $quote->getCustomerGender(),
                'customer_dob' => $quote->getCustomerDob(),
                'remote_ip' => $quote->getRemoteIp(),
                'items' => $items,
                'consent_status' => $quote->getCustomerId() ? 1 : 0,
            ]
        );
    }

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
        return array_merge(
            $this->addressFields($billing, $shipping),
            $this->sessionAttribution(),
            [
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
                'customer_gender' => $order instanceof Order ? $order->getCustomerGender() : null,
                'customer_dob' => $order instanceof Order ? $order->getCustomerDob() : null,
                'remote_ip' => $order->getRemoteIp(),
                'created_at' => $order->getCreatedAt(),
                'items' => $items,
                'payment_method' => $payment ? $payment->getMethod() : null,
                'total_paid' => (float)$order->getTotalPaid(),
                'is_fully_shipped' => $order instanceof Order ? !$order->canShip() && (float)$order->getTotalQtyOrdered() > 0 : false,
                'order_status_url' => $this->orderStatusUrl($order),
                'consent_status' => (int)$order->getCustomerIsGuest() === 0 ? 1 : 0,
            ]
        );
    }

    /**
     * First ad landing URL and referrer from the pixel cookie (set in the browser).
     *
     * @return array{landing_url: string|null, referrer_url: string|null}
     */
    private function sessionAttribution(): array
    {
        $landing = $this->request->getCookie('_mp_landing', '');
        $referrer = $this->request->getCookie('_mp_referrer', '');
        return [
            'landing_url' => is_string($landing) && $landing !== '' ? $landing : null,
            'referrer_url' => is_string($referrer) && $referrer !== '' ? $referrer : null,
        ];
    }

    private function orderStatusUrl(OrderInterface $order): ?string
    {
        try {
            $store = $this->storeManager->getStore($order->getStoreId());
            $base = rtrim((string)$store->getBaseUrl(), '/');
            if ($base === '') {
                return null;
            }
            if ($order->getCustomerId() && $order->getEntityId()) {
                return $base . '/sales/order/view/order_id/' . $order->getEntityId() . '/';
            }
            return $base . '/checkout/onepage/success/';
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param \Magento\Sales\Api\Data\OrderAddressInterface|\Magento\Quote\Api\Data\AddressInterface|null $billing
     * @param \Magento\Sales\Api\Data\OrderAddressInterface|\Magento\Quote\Api\Data\AddressInterface|null $shipping
     * @return array<string, mixed>
     */
    private function addressFields($billing, $shipping): array
    {
        $billingRegion = $billing ? ($billing->getRegionCode() ?: $billing->getRegion()) : null;
        $shippingRegion = $shipping ? ($shipping->getRegionCode() ?: $shipping->getRegion()) : null;
        return [
            'billing_firstname' => $billing ? $billing->getFirstname() : null,
            'billing_lastname' => $billing ? $billing->getLastname() : null,
            'billing_telephone' => $billing ? $billing->getTelephone() : null,
            'billing_city' => $billing ? $billing->getCity() : null,
            'billing_region' => $billingRegion,
            'billing_postcode' => $billing ? $billing->getPostcode() : null,
            'billing_country_id' => $billing ? $billing->getCountryId() : null,
            'shipping_telephone' => $shipping ? $shipping->getTelephone() : null,
            'shipping_firstname' => $shipping ? $shipping->getFirstname() : null,
            'shipping_lastname' => $shipping ? $shipping->getLastname() : null,
            'shipping_city' => $shipping ? $shipping->getCity() : null,
            'shipping_region' => $shippingRegion,
            'shipping_postcode' => $shipping ? $shipping->getPostcode() : null,
            'shipping_country_id' => $shipping ? $shipping->getCountryId() : null,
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
            $payload['shipment_id'] = $shipment->getEntityId();
        }
        $payload['is_fully_shipped'] = $order instanceof Order ? !$order->canShip() : true;
        return $payload;
    }
}
