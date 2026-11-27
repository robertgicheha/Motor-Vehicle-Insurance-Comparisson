<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Reports\Datasets\ErrorLogs;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ErrorLogController extends Controller
{
    public function index(Request $request, ErrorLogs $dataset)
    {
        $entries = collect($dataset->entries($request));
        $perPage = 25;
        $page = max(1, (int) $request->page);

        $logs = new LengthAwarePaginator(
            $entries->slice(($page - 1) * $perPage, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('admin.logs.errors', compact('logs'));
    }
}
