<form class="order-reorder" method="POST" action="{{ route('orders.reorder', $order->id) }}">@csrf<button class="btn btn-secondary btn-sm">Mua lại</button></form>
