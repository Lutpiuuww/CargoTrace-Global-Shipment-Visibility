<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        return Notification::query()->where('user_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('shipment_id')->orWhereHas('shipment'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($data['per_page'] ?? 20)
            ->through(fn (Notification $notification) => [
                'id' => $notification->id, 'shipment_id' => $notification->shipment_id,
                'type' => $notification->type, 'title' => $notification->title,
                'message' => $notification->message,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ]);
    }

    public function read(Request $request, int $notification): JsonResponse
    {
        $record = Notification::query()->where('user_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('shipment_id')->orWhereHas('shipment'))
            ->findOrFail($notification);
        if ($record->read_at === null) {
            $record->update(['read_at' => now()]);
        }
        return response()->json(['data' => ['id' => $record->id, 'read_at' => $record->read_at->toISOString()]]);
    }
}
