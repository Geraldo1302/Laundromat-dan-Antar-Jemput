<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewRequest;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Support\Facades\Gate;

/** Rating & ulasan: satu kali per pesanan yang sudah selesai. */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Order $order)
    {
        Gate::authorize('review', $order);

        $review = new Review($request->safe()->only(['rating', 'comment']));
        $review->order_id = $order->id;
        $review->user_id = $request->user()->id;
        $review->save();

        return redirect()->route('customer.orders.show', $order)->with('success', 'Terima kasih! Ulasan Anda tersimpan.');
    }
}
