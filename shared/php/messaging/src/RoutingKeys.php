<?php

declare(strict_types=1);

namespace MicroEcommerce\Messaging;

/**
 * Maps domain event class names to RabbitMQ topic routing keys ({domain}.{action}).
 */
final class RoutingKeys
{
    public const MAP = [
        'UserRegistered' => 'auth.user_registered',
        'PasswordReset' => 'auth.password_reset',
        'ProductCreated' => 'catalog.product_created',
        'ProductUpdated' => 'catalog.product_updated',
        'ProductDeleted' => 'catalog.product_deleted',
        'StockReserved' => 'inventory.stock_reserved',
        'StockReleased' => 'inventory.stock_released',
        'StockDeducted' => 'inventory.stock_deducted',
        'LowStockAlert' => 'inventory.low_stock_alert',
        'CartCheckedOut' => 'cart.checked_out',
        'OrderCreated' => 'order.created',
        'OrderCancelled' => 'order.cancelled',
        'PaymentCreated' => 'payment.created',
        'PaymentSucceeded' => 'payment.succeeded',
        'PaymentFailed' => 'payment.failed',
        'RefundCreated' => 'payment.refund_created',
        'ShipmentCreated' => 'shipping.shipment_created',
        'OrderShipped' => 'shipping.order_shipped',
        'OrderDelivered' => 'shipping.order_delivered',
        'ReviewCreated' => 'review.created',
        'CouponApplied' => 'coupon.applied',
    ];

    public static function for(string $eventName): string
    {
        if (! isset(self::MAP[$eventName])) {
            throw new \InvalidArgumentException("Unknown event routing key for [{$eventName}].");
        }

        return self::MAP[$eventName];
    }
}
