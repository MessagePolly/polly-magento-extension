<?php
declare(strict_types=1);

namespace MessagePolly\Signals\Block;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use MessagePolly\Signals\Model\Config;

class Pixel extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly Registry $registry,
        private readonly CheckoutSession $checkoutSession,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled() && $this->config->get('pixelId') !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function getPixelConfig(): array
    {
        $product = $this->registry->registry('current_product');
        $category = $this->registry->registry('current_category');
        $order = $this->checkoutSession->getLastRealOrder();
        $quote = $this->checkoutSession->getQuote();
        $request = $this->getRequest();

        $pageType = 'page';
        $fullAction = (string)$request->getFullActionName();
        if ($fullAction === 'catalog_product_view') {
            $pageType = 'product';
        } elseif ($fullAction === 'catalogsearch_result_index') {
            $pageType = 'search';
        } elseif (str_starts_with($fullAction, 'checkout_index')) {
            $pageType = 'checkout';
        } elseif ($fullAction === 'checkout_onepage_success') {
            $pageType = 'success';
        } elseif ($fullAction === 'checkout_cart_index') {
            $pageType = 'cart';
        }

        $currency = (string)$this->_storeManager->getStore()->getCurrentCurrencyCode();
        $cartItems = [];
        $cartValue = 0.0;
        $cartQty = 0.0;
        if ($quote && $quote->getId()) {
            foreach ($quote->getAllVisibleItems() as $item) {
                $qty = (float)$item->getQty();
                $cartQty += $qty;
                $cartItems[] = [
                    'id' => (string)$item->getProductId(),
                    'sku' => (string)$item->getSku(),
                    'name' => (string)$item->getName(),
                    'quantity' => $qty,
                    'price' => (float)$item->getPrice(),
                ];
            }
            $cartValue = (float)$quote->getGrandTotal();
        }

        return [
            'pixelId' => $this->config->get('pixelId'),
            'merchantId' => $this->config->get('merchantId'),
            'appUrl' => $this->config->get('appUrl'),
            'routingHost' => $this->config->get('routingHost') ?: 'routing.messagepolly.com',
            'eventsApiUrl' => $this->config->get('eventsApiUrl') ?: 'https://events-api.polymessage.com/events',
            'pageType' => $pageType,
            'searchQuery' => (string)$request->getParam('q'),
            'quoteId' => $quote && $quote->getId() ? (string)$quote->getId() : '',
            'cartId' => $quote && $quote->getId() ? (string)$quote->getId() : '',
            'cart' => [
                'items' => $cartItems,
                'value' => $cartValue,
                'numItems' => $cartQty,
                'currency' => $currency,
            ],
            'product' => $product ? [
                'id' => (string)$product->getId(),
                'sku' => (string)$product->getSku(),
                'name' => (string)$product->getName(),
                'price' => (float)$product->getFinalPrice(),
                'currency' => $currency,
                'category' => $category ? (string)$category->getName() : '',
            ] : null,
            'order' => $order && $order->getId() ? (function () use ($order, $currency) {
                $billing = $order->getBillingAddress();
                $shipping = $order->getShippingAddress();
                $addr = $shipping ?: $billing;
                $phone = $shipping ? (string)$shipping->getTelephone() : '';
                if ($phone === '' && $billing) {
                    $phone = (string)$billing->getTelephone();
                }
                $items = [];
                foreach ($order->getAllVisibleItems() as $item) {
                    $items[] = [
                        'id' => (string)$item->getProductId(),
                        'sku' => (string)$item->getSku(),
                        'name' => (string)$item->getName(),
                        'quantity' => (float)$item->getQtyOrdered(),
                        'price' => (float)$item->getPrice(),
                    ];
                }
                $gender = $order->getCustomerGender();
                return [
                    'incrementId' => (string)$order->getIncrementId(),
                    'quoteId' => (string)$order->getQuoteId(),
                    'grandTotal' => (float)$order->getGrandTotal(),
                    'currency' => (string)$order->getOrderCurrencyCode() ?: $currency,
                    'email' => (string)$order->getCustomerEmail(),
                    'firstName' => $addr ? (string)$addr->getFirstname() : (string)$order->getCustomerFirstname(),
                    'lastName' => $addr ? (string)$addr->getLastname() : (string)$order->getCustomerLastname(),
                    'phone' => $phone,
                    'city' => $addr ? (string)$addr->getCity() : '',
                    'region' => $addr ? (string)($addr->getRegionCode() ?: $addr->getRegion()) : '',
                    'postcode' => $addr ? (string)$addr->getPostcode() : '',
                    'country' => $addr ? (string)$addr->getCountryId() : '',
                    'gender' => $gender !== null && $gender !== '' ? (string)$gender : '',
                    'dob' => (string)$order->getCustomerDob(),
                    'paymentMethod' => $order->getPayment() ? (string)$order->getPayment()->getMethod() : '',
                    'items' => $items,
                    'totalPaid' => (float)$order->getTotalPaid(),
                    'state' => (string)$order->getState(),
                ];
            })() : null,
        ];
    }
}
