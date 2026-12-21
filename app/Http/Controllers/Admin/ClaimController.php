<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\ClaimsImport;
use App\Models\Claim;
use App\Models\ClaimEmailLog;
use App\Models\User;
use App\Notifications\ClaimStatusChanged;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function index(Request $request)
    {
        $query = Claim::with(['user', 'onBehalfOfUser'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('registration_number')) {
            $query->whereLikeCI('registration_number', $request->registration_number);
        }

        if ($request->filled('claim_number')) {
            $query->where('claim_number', 'like', '%'.$request->claim_number.'%');
        }

        $claims = $query->paginate(20);

        $stats = ['total' => Claim::count()];
        foreach (array_keys(Claim::statuses()) as $status) {
            $stats[$status] = Claim::where('status', $status)->count();
        }

        return view('admin.claims.index', compact('claims', 'stats'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx|max:10240',
        ]);

        $file = $request->file('file');
        $type = in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true) ? 'csv' : 'xlsx';

        $result = (new ClaimsImport)->import($file->getRealPath(), $type);

        AuditService::activity(
            'claims_imported',
            "Imported claim updates from {$file->getClientOriginalName()}: {$result['updated']} updated, {$result['acknowledged']} acknowledged, ".count($result['errors']).' errors'
        );

        $message = "Import complete: {$result['processed']} rows processed, {$result['updated']} claims updated, {$result['acknowledged']} newly acknowledged, {$result['unchanged']} unchanged.";

        if ($result['errors']) {
            return back()->with('success', $message)->with('import_result', $result);
        }

        return back()->with('success', $message);
    }

    public function show(Claim $claim)
    {
        $claim->load(['user', 'onBehalfOfUser', 'documents', 'emailLogs']);

        return view('admin.claims.show', compact('claim'));
    }

    public function updateStatus(Request $request, Claim $claim)
    {
        $request->validate([
            'status' => 'required|string|in:'.implode(',', array_keys(Claim::statuses())),
            'admin_notes' => 'nullable|string|max:2000',
            'settlement_amount' => 'nullable|numeric|min:0',
            'settlement_notes' => 'nullable|string|max:2000',
        ]);

        $oldStatus = $claim->status;
        $newStatus = $request->status;

        if ($oldStatus === $newStatus) {
            return back()->with('info', 'Claim status is already '.Claim::statuses()[$newStatus].'.');
        }

        $updateData = array_merge([
            'status' => $newStatus,
            'admin_notes' => $request->admin_notes,
        ], $claim->statusTimestampAttributes($newStatus));

        $claim->update($updateData);

        if ($claim->user) {
            $claim->user->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }
        if ($claim->onBehalfOfUser) {
            $claim->onBehalfOfUser->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }

        $admins = User::role(['super-admin', 'admin'])->where('id', '!=', auth()->id())->get();
        foreach ($admins as $admin) {
            $admin->notify(new ClaimStatusChanged($claim, $oldStatus, $newStatus));
        }

        return back()->with('success', 'Claim status updated to '.Claim::statuses()[$newStatus].'.');
    }

    public function emailLogs(Request $request)
    {
        $query = ClaimEmailLog::with(['claim', 'triggeredBy']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $logs = $query->latest()->paginate(25)->withQueryString();

        $stats = [
            'total' => ClaimEmailLog::count(),
            'sent' => ClaimEmailLog::where('status', 'sent')->count(),
            'failed' => ClaimEmailLog::where('status', 'failed')->count(),
        ];

        return view('admin.claims.email-logs', compact('logs', 'stats'));
    }
}
