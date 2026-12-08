<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    private ?array $payload = null;

    public function __construct(public Order $order)
    {
        $this->payload = $this->formatStatus($order);
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('order.'.$this->order->id);
    }

    public function broadcastAs(): string
    {
        return 'status.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload ?? $this->formatStatus($this->order);
    }

    private function formatStatus(Order $order): array
    {
        return [
            'status' => $order->status,
            'status_label' => $order->status_label,
            'status_color' => $order->status_color,
        ];
    }
}
