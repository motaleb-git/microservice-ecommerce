<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['welcome_email', Notification::CHANNEL_EMAIL, 'Welcome Email', 'Welcome to Acme Shop', 'Hi {{name}}, welcome aboard!'],
            ['welcome_in_app', Notification::CHANNEL_IN_APP, 'Welcome In-App', 'Welcome!', 'Thanks for joining Acme Shop.'],
            ['order_confirmation_email', Notification::CHANNEL_EMAIL, 'Order Confirmation', 'Order {{order_number}} confirmed', 'Your order {{order_number}} totaling {{total}} {{currency}} is confirmed.'],
            ['order_confirmation_in_app', Notification::CHANNEL_IN_APP, 'Order Confirmation In-App', 'Order confirmed', 'Order {{order_number}} was created successfully.'],
            ['payment_receipt_email', Notification::CHANNEL_EMAIL, 'Payment Receipt', 'Payment received', 'We received payment of {{amount}} {{currency}} for order {{order_id}}.'],
            ['payment_receipt_in_app', Notification::CHANNEL_IN_APP, 'Payment Receipt In-App', 'Payment successful', 'Payment for order {{order_id}} succeeded.'],
            ['payment_failed_email', Notification::CHANNEL_EMAIL, 'Payment Failed', 'Payment failed', 'Payment for order {{order_id}} failed: {{reason}}'],
            ['payment_failed_in_app', Notification::CHANNEL_IN_APP, 'Payment Failed In-App', 'Payment failed', 'We could not process payment for order {{order_id}}.'],
            ['order_shipped_email', Notification::CHANNEL_EMAIL, 'Order Shipped', 'Order shipped', 'Your order {{order_number}} shipped. Tracking: {{tracking_number}}'],
            ['order_shipped_in_app', Notification::CHANNEL_IN_APP, 'Order Shipped In-App', 'Order shipped', 'Tracking number: {{tracking_number}}'],
            ['order_delivered_email', Notification::CHANNEL_EMAIL, 'Order Delivered', 'Order delivered', 'Your order {{order_number}} was delivered.'],
            ['order_delivered_in_app', Notification::CHANNEL_IN_APP, 'Order Delivered In-App', 'Delivered', 'Order {{order_number}} has been delivered.'],
            ['refund_confirmation_email', Notification::CHANNEL_EMAIL, 'Refund Confirmation', 'Refund processed', 'Refund of {{amount}} for payment {{payment_id}} is complete.'],
            ['refund_confirmation_in_app', Notification::CHANNEL_IN_APP, 'Refund Confirmation In-App', 'Refund processed', 'Your refund has been issued.'],
            ['password_reset_email', Notification::CHANNEL_EMAIL, 'Password Reset', 'Reset your password', 'Use this token to reset your password: {{reset_token}}'],
            ['low_stock_alert_email', Notification::CHANNEL_EMAIL, 'Low Stock Alert', 'Low stock: {{sku}}', 'SKU {{sku}} is low. Available: {{available_quantity}}'],
        ];

        foreach ($templates as [$code, $channel, $name, $subject, $body]) {
            NotificationTemplate::query()->create([
                'id' => (string) Str::uuid(),
                'code' => $code,
                'channel' => $channel,
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'is_active' => true,
            ]);
        }
    }
}
