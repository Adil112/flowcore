<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Actions\CancelOrderAction;
use App\Modules\Orders\Actions\CreateOrderAction;
use App\Modules\Orders\Actions\PayOrderAction;
use App\Modules\Orders\Actions\SubmitOrderAction;
use App\Modules\Orders\Http\Requests\CreateOrderRequest;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function store(CreateOrderRequest $request, CreateOrderAction $action) : JsonResponse {
        $order = $action->execute($request->validated());
        return response()->json(['data' => $order], 201);
    }

    public function show(int $id) : JsonResponse {
        $order = Order::with('items')->findOrFail($id);
        return response()->json(['data' => $order], 201);
    }

    public function index() : JsonResponse
    {
        $query = Order::query()->with('items')->latest();
        if($status = request('status')) {
            $query->where('status', $status);
        }
        $orders = $query->paginate(10);
        return response()->json(['data' => $orders]);
    }

    public function submit(int $id, SubmitOrderAction $action) : JsonResponse
    {
        $order = $action->execute($id);
        return response()->json(['data' => $order]);
    }

    public function cancel(int $id, CancelOrderAction $action) : JsonResponse
    {
        $order = $action->execute($id);
        return response()->json(['data' => $order]);
    }

    public function pay(int $id, PayOrderAction $action) : JsonResponse
    {
        $order = $action->execute($id);
        return response()->json(['data' => $order]);
    }
}
