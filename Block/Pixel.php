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
            'product' => $product ? [
                'id' => (string)$product->getId(),
                'sku' => (string)$product->getSku(),
                'name' => (string)$product->getName(),
                'price' => (float)$product->getFinalPrice(),
                'currency' => (string)$this->_storeManager->getStore()->getCurrentCurrencyCode(),
            ] : null,
            'order' => $order && $order->getId() ? [
                'incrementId' => (string)$order->getIncrementId(),
                'quoteId' => (string)$order->getQuoteId(),
                'grandTotal' => (float)$order->getGrandTotal(),
                'currency' => (string)$order->getOrderCurrencyCode(),
                'email' => (string)$order->getCustomerEmail(),
                'paymentMethod' => $order->getPayment() ? (string)$order->getPayment()->getMethod() : '',
            ] : null,
        ];
    }
}
