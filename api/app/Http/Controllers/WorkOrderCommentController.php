<?php

namespace App\Http\Controllers;

use App\Domain\WorkOrders\Actions\CreateWorkOrderComment;
use App\Http\Resources\WorkOrders\WorkOrderCommentResource;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WorkOrderCommentController extends Controller
{
    public function index(WorkOrder $workOrder): AnonymousResourceCollection
    {
        $this->authorize('work_orders.view');

        return WorkOrderCommentResource::collection(
            $workOrder->comments()->with('author')->orderBy('created_at')->get(),
        );
    }

    public function store(
        Request $request,
        WorkOrder $workOrder,
        CreateWorkOrderComment $createComment,
    ): JsonResponse {
        $this->authorize('work_orders.view');

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment = $createComment->execute($workOrder, $validated['body'], $this->staffUser($request));
        $comment->load('author');

        return response()->json([
            'data' => new WorkOrderCommentResource($comment),
        ], 201);
    }
}
