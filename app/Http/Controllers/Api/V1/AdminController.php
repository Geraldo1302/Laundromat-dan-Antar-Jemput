<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignCourierRequest;
use App\Http\Requests\ServiceRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflow;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

/** API admin: statistik + CRUD layanan. */
class AdminController extends Controller
{
    public function stats(ReportService $reports): JsonResponse
    {
        return response()->json(['data' => [
            'summary' => $reports->summary(),
            'top_services' => $reports->topServices(5),
            'monthly_revenue' => $reports->monthlyRevenue(6),
        ]]);
    }

    public function assign(AssignCourierRequest $request, Order $order, OrderWorkflow $workflow)
    {
        $courier = User::findOrFail($request->validated('courier_id'));

        return new OrderResource($workflow->assignCourier($order, $courier, $request->validated('task'), $request->user()));
    }

    public function services()
    {
        return ServiceResource::collection(Service::orderBy('name')->get());
    }

    public function storeService(ServiceRequest $request)
    {
        return (new ServiceResource(Service::create($request->validated())))->response()->setStatusCode(201);
    }

    public function updateService(ServiceRequest $request, Service $service)
    {
        $service->update($request->validated());

        return new ServiceResource($service);
    }

    public function destroyService(Service $service): JsonResponse
    {
        if ($service->orderItems()->exists()) {
            $service->update(['is_active' => false]);

            return response()->json(['message' => 'Layanan sudah pernah dipesan, dinonaktifkan.']);
        }

        $service->delete();

        return response()->json(['message' => 'Layanan dihapus.']);
    }
}
