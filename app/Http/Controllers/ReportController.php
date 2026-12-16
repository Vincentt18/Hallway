<?php

namespace App\Http\Controllers;

use App\Http\Requests\Report\StoreReportRequest;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): JsonResponse
    {
        $type = $request->string('type')->toString();
        $id = $request->integer('id');
        $map = [
            'post' => Post::class,
            'comment' => Comment::class,
            'user' => User::class,
            'message' => Message::class,
        ];
        abort_unless(isset($map[$type]) && $map[$type]::whereKey($id)->exists(), 422);

        Report::create([
            'reporter_id' => $request->user()->id,
            'reportable_type' => $map[$type],
            'reportable_id' => $id,
            'reason' => $request->validated('reason'),
            'details' => $request->validated('details'),
        ]);

        return response()->json(['ok' => true, 'message' => 'Report submitted for review.']);
    }
}
