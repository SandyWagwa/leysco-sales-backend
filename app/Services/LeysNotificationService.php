<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use App\Jobs\SendNotificationEmail;

class LeysNotificationService
{
    public function createNotification(
        int $userId,
        string $type,
        string $title,
        string $message,
        array $data = []
    ): Notification {
        $notification = Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        // Queue email notification
        Queue::push(new SendNotificationEmail($notification));

        return $notification;
    }

    public function notifyOrderConfirmation(int $userId, $order): void
    {
        $this->createNotification(
            $userId,
            Notification::TYPE_ORDER_CONFIRMATION,
            'Order Confirmed',
            "Order {$order->order_number} has been confirmed successfully.",
            ['order_id' => $order->id, 'order_number' => $order->order_number]
        );
    }

    public function notifyLowStock(int $userId, $product): void
    {
        $this->createNotification(
            $userId,
            Notification::TYPE_LOW_STOCK,
            'Low Stock Alert',
            "Product {$product->name} ({$product->sku}) is below reorder level.",
            ['product_id' => $product->id, 'sku' => $product->sku]
        );
    }

    public function notifyCreditLimitWarning(int $userId, $customer): void
    {
        $this->createNotification(
            $userId,
            Notification::TYPE_CREDIT_LIMIT_WARNING,
            'Credit Limit Warning',
            "Customer {$customer->name} is approaching credit limit.",
            ['customer_id' => $customer->id, 'available_credit' => $customer->available_credit]
        );
    }
}

