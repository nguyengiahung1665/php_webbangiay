<?php

namespace App\Services;

use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public const DUPLICATE_MESSAGE = 'Bạn đã đánh giá sản phẩm này rồi!';

    public function create(User $user, int $productId, array $data): ?Review
    {
        try {
            return DB::transaction(function () use ($user, $productId, $data): ?Review {
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($user->reviews()->where('product_id', $productId)->exists()) {
                    return null;
                }

                return $user->reviews()->create([
                    'product_id' => $productId,
                    'rating' => $data['rating'],
                    'comment' => $data['comment'] ?? null,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            if ($user->reviews()->where('product_id', $productId)->exists()) {
                return null;
            }

            throw $exception;
        }
    }
}
