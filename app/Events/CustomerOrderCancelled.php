<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class CustomerOrderCancelled implements ShouldBroadcast
{
    use InteractsWithSockets;

    public function __construct(public int $id, public string $orderCode) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('admin.orders');
    }

    public function broadcastAs(): string
    {
        return 'order.customer-cancelled';
    }
}
