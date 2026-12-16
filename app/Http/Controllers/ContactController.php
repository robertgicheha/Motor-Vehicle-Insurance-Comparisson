<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Notifications\EnquiryResponse;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function create()
    {
        return view('contact');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = Enquiry::query();

        if (! $user->hasAnyRole(['super-admin', 'admin'])) {
            $query->where(function ($enquiryQuery) use ($user) {
                $enquiryQuery->where('user_id', $user->id);
                if ($user->email) {
                    $enquiryQuery->orWhere('email', $user->email);
                }
            });
        }

        $dashboardEnquiryCount = (clone $query)->count();
        $dashboardEnquiryOpenCount = (clone $query)->where('status', '!=', 'resolved')->count();
        $enquiries = (clone $query)
            ->with(['user', 'replies.user'])
            ->withCount('replies')
            ->latest()
            ->paginate(12);

        return view('enquiries.index', compact('enquiries', 'dashboardEnquiryCount', 'dashboardEnquiryOpenCount'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:5000',
        ]);

        $user = $request->user();

        $enquiry = Enquiry::create([
            'user_id' => $user?->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => 'open',
        ]);

        AuditService::activity('enquiry_submitted', "Enquiry #{$enquiry->id} submitted");

        return back()->with('success', 'Thank you. Your message has been received and will appear in your dashboard.');
    }

    public function reply(Request $request, Enquiry $enquiry)
    {
        $request->validate([
            'message' => 'required|string|max:5000',
        ]);

        $user = $request->user();
        $isStaff = $user->hasAnyRole(['super-admin', 'admin']);
        $isOwner = (int) $enquiry->user_id === (int) $user->id
            || ($enquiry->email && $enquiry->email === $user->email);

        abort_unless($isStaff || $isOwner, 403);

        $reply = $enquiry->replies()->create([
            'user_id' => $user->id,
            'author_name' => $user->username,
            'author_email' => $user->email,
            'author_role' => $user->getRoleNames()->first() ?? 'user',
            'message' => $request->message,
        ]);

        $enquiry->update(['status' => 'in_progress']);

        if ($isStaff && $enquiry->user) {
            $enquiry->user->notify(new EnquiryResponse($enquiry, $request->message));
        }

        AuditService::activity('enquiry_replied', "Reply #{$reply->id} added to enquiry #{$enquiry->id}");

        return back()->with('success', 'Reply added to the enquiry.');
    }
}
