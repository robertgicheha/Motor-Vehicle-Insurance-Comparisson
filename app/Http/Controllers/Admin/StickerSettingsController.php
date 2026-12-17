<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\EmailSetting;
use App\Models\Sticker;
use App\Models\StickerEmailLog;
use App\Services\AuditService;
use App\Services\ProcessEmailService;
use Illuminate\Http\Request;

class StickerSettingsController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'email-config');

        $companies = Company::active()->get();

        $recentLogs = StickerEmailLog::with(['sticker', 'triggeredBy'])
            ->latest()
            ->paginate(25);

        $stats = [
            'total_sent' => StickerEmailLog::where('type', 'outbound_to_underwriter')->where('status', 'sent')->count(),
            'total_delivered' => StickerEmailLog::where('type', 'outbound_to_underwriter')->where('status', 'delivered')->count(),
            'total_failed' => StickerEmailLog::where('type', 'outbound_to_underwriter')->whereIn('status', ['failed', 'bounced'])->count(),
            'pending_responses' => Sticker::whereIn('status', ['processing', 'issued'])->whereNull('response_received_at')->count(),
        ];

        $emailConfig = EmailSetting::whereIn('key', [
            'sticker_email_from_address', 'sticker_email_from_name', 'sticker_email_reply_to',
            'sticker_email_subject_template', 'sticker_email_cc', 'sticker_turnaround_minutes',
            'mail_environment', 'test_mail_host', 'test_mail_port', 'test_mail_username', 'test_mail_password',
            'test_mail_encryption', 'test_mail_from_address', 'test_mail_from_name', 'test_mail_cc_address', 'test_mail_kyc_cc_address', 'kyc_documents_cc_email',
            'postmark_broadcast_host', 'postmark_broadcast_port', 'postmark_broadcast_encryption', 'postmark_broadcast_username',
            'postmark_broadcast_password', 'postmark_broadcast_from_address', 'postmark_broadcast_from_name', 'postmark_broadcast_message_stream_id',
        ])->pluck('value', 'key');

        return view('admin.stickers.settings', compact('companies', 'recentLogs', 'stats', 'tab', 'emailConfig'));
    }

    public function emailSettings(Request $request)
    {
        $tab = $request->get('tab', 'email-config');

        $companies = Company::active()->get();

        $recentLogs = StickerEmailLog::with(['sticker', 'triggeredBy'])
            ->latest()
            ->paginate(25);

        $stats = [
            'total_sent' => StickerEmailLog::where('type', 'outbound_to_underwriter')->where('status', 'sent')->count(),
            'total_delivered' => StickerEmailLog::where('type', 'outbound_to_underwriter')->where('status', 'delivered')->count(),
            'total_failed' => StickerEmailLog::where('type', 'outbound_to_underwriter')->whereIn('status', ['failed', 'bounced'])->count(),
            'pending_responses' => Sticker::whereIn('status', ['processing', 'issued'])->whereNull('response_received_at')->count(),
        ];

        $emailConfig = EmailSetting::whereIn('key', [
            'sticker_email_from_address', 'sticker_email_from_name', 'sticker_email_reply_to',
            'sticker_email_subject_template', 'sticker_email_cc', 'sticker_turnaround_minutes',
            'mail_environment', 'test_mail_host', 'test_mail_port', 'test_mail_username', 'test_mail_password',
            'test_mail_encryption', 'test_mail_from_address', 'test_mail_from_name', 'test_mail_cc_address', 'test_mail_kyc_cc_address', 'kyc_documents_cc_email',
            'postmark_broadcast_host', 'postmark_broadcast_port', 'postmark_broadcast_encryption', 'postmark_broadcast_username',
            'postmark_broadcast_password', 'postmark_broadcast_from_address', 'postmark_broadcast_from_name', 'postmark_broadcast_message_stream_id',
        ])->pluck('value', 'key');

        return view('admin.stickers.email-settings', compact('companies', 'recentLogs', 'stats', 'tab', 'emailConfig'));
    }

    public function updateEmailConfig(Request $request)
    {
        $validated = $request->validate([
            'mail_environment' => 'required|in:test,live',
            'from_address' => 'nullable|email|max:255',
            'from_name' => 'nullable|string|max:255',
            'reply_to' => 'nullable|email|max:255',
            'subject_template' => 'nullable|string|max:500',
            'cc_address' => 'nullable|email|max:255',
            'turnaround_minutes' => 'nullable|integer|min:5|max:1440',
            'test_mail_host' => 'nullable|string|max:255',
            'test_mail_port' => 'nullable|integer|min:1|max:65535',
            'test_mail_username' => 'nullable|string|max:255',
            'test_mail_password' => 'nullable|string|max:255',
            'test_mail_encryption' => 'nullable|in:tls,ssl,',
            'test_mail_from_address' => 'nullable|email|max:255',
            'test_mail_from_name' => 'nullable|string|max:255',
            'test_mail_cc_address' => 'nullable|email|max:255',
            'test_mail_kyc_cc_address' => 'nullable|email|max:255',
            'kyc_documents_cc_email' => 'nullable|email|max:255',
            'postmark_broadcast_host' => 'nullable|string|max:255',
            'postmark_broadcast_port' => 'nullable|integer|min:1|max:65535',
            'postmark_broadcast_encryption' => 'nullable|in:tls,ssl,',
            'postmark_broadcast_username' => 'nullable|string|max:255',
            'postmark_broadcast_password' => 'nullable|string|max:255',
            'postmark_broadcast_from_address' => 'nullable|email|max:255',
            'postmark_broadcast_from_name' => 'nullable|string|max:255',
            'postmark_broadcast_message_stream_id' => 'nullable|string|max:100',
        ]);

        $settings = [
            'mail_environment' => $validated['mail_environment'],
            'sticker_email_from_address' => $validated['from_address'] ?? null,
            'sticker_email_from_name' => $validated['from_name'] ?? null,
            'sticker_email_reply_to' => $validated['reply_to'] ?? null,
            'sticker_email_subject_template' => $validated['subject_template'] ?? null,
            'sticker_email_cc' => $validated['cc_address'] ?? null,
            'sticker_turnaround_minutes' => $validated['turnaround_minutes'] ?? 30,
            'test_mail_host' => $validated['test_mail_host'] ?? null,
            'test_mail_port' => $validated['test_mail_port'] ?? null,
            'test_mail_username' => $validated['test_mail_username'] ?? null,
            'test_mail_encryption' => $validated['test_mail_encryption'] ?? null,
            'test_mail_from_address' => $validated['test_mail_from_address'] ?? null,
            'test_mail_from_name' => $validated['test_mail_from_name'] ?? null,
            'test_mail_cc_address' => $validated['test_mail_cc_address'] ?? null,
            'test_mail_kyc_cc_address' => $validated['test_mail_kyc_cc_address'] ?? null,
            'kyc_documents_cc_email' => $validated['kyc_documents_cc_email'] ?? null,
            'postmark_broadcast_host' => $validated['postmark_broadcast_host'] ?? null,
            'postmark_broadcast_port' => $validated['postmark_broadcast_port'] ?? null,
            'postmark_broadcast_encryption' => $validated['postmark_broadcast_encryption'] ?? null,
            'postmark_broadcast_username' => $validated['postmark_broadcast_username'] ?? null,
            'postmark_broadcast_from_address' => $validated['postmark_broadcast_from_address'] ?? null,
            'postmark_broadcast_from_name' => $validated['postmark_broadcast_from_name'] ?? null,
            'postmark_broadcast_message_stream_id' => $validated['postmark_broadcast_message_stream_id'] ?? null,
        ];

        if ($request->filled('test_mail_password')) {
            $settings['test_mail_password'] = $validated['test_mail_password'];
        }
        if ($request->filled('postmark_broadcast_password')) {
            $settings['postmark_broadcast_password'] = $validated['postmark_broadcast_password'];
        }

        foreach ($settings as $key => $value) {
            EmailSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => 'admin']
            );
        }

        return back()->with('success', 'Email environment and delivery settings updated successfully.');
    }

    public function logResponse(Request $request, Sticker $sticker)
    {
        $validated = $request->validate([
            'response_status' => 'required|in:pending,received,processing,completed',
            'response_notes' => 'nullable|string|max:2000',
            'response_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
        ]);

        $previousStatus = $sticker->status;

        $data = [
            'response_status' => $validated['response_status'],
            'response_notes' => $validated['response_notes'],
        ];

        if (in_array($validated['response_status'], ['received', 'processing', 'completed'], true) && ! $sticker->reply_received_at) {
            $data['reply_received_at'] = now();
        }

        if ($validated['response_status'] === 'completed') {
            $sticker->update([
                'status' => 'completed',
                'generated_at' => now(),
                'response_received_at' => now(),
            ]);
            $data['response_received_at'] = now();
        }

        if ($request->hasFile('response_document')) {
            $file = $request->file('response_document');
            $filename = time().'_'.uniqid().'_'.preg_replace('/[^A-Za-z0-9_\-\.]/', '', $file->getClientOriginalName());
            $path = $file->storeAs('sticker-responses', $filename, 'public');
            $data['response_document_path'] = $path;
        }

        $sticker->update($data);

        StickerEmailLog::create([
            'sticker_id' => $sticker->id,
            'type' => 'inbound_from_underwriter',
            'subject' => 'Re: Sticker Request - '.$sticker->sticker_number,
            'status' => 'received',
            'attachments' => $data['response_document_path'] ?? null,
            'metadata' => ['response_status' => $validated['response_status']],
        ]);

        AuditService::activity('sticker_response_logged', "Underwriter response logged for certificate {$sticker->sticker_number}: {$validated['response_status']}");

        if ($previousStatus !== 'completed' && $sticker->fresh()->status === 'completed') {
            $underwriterEmail = $sticker->underwriter_email;
            if ($underwriterEmail) {
                ProcessEmailService::sendTo(
                    recipient: $underwriterEmail,
                    action: 'sticker_request_completed',
                    subject: 'Sticker Request Completed - '.$sticker->sticker_number,
                    title: 'Sticker Request Completed',
                    intro: 'A sticker request has been marked completed in the system.',
                    sections: [['heading' => 'Request Details', 'rows' => [
                        'Sticker Number' => $sticker->sticker_number,
                        'Underwriter' => $sticker->company?->name ?? 'Underwriter',
                        'Status' => 'Completed',
                    ]]],
                );
            }

            ProcessEmailService::notifyAdmins(
                action: 'sticker_request_completed',
                subject: 'Sticker Request Completed - '.$sticker->sticker_number,
                title: 'Sticker Request Completed',
                intro: 'A sticker request was marked completed.',
                sections: [['heading' => 'Request Details', 'rows' => [
                    'Sticker Number' => $sticker->sticker_number,
                    'Underwriter' => $sticker->company?->name ?? 'N/A',
                    'Status' => 'Completed',
                ]]],
            );
        }

        return back()->with('success', 'Underwriter response logged successfully.');
    }
}
