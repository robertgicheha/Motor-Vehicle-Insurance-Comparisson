<x-app-layout>
<div class="space-y-6 pt-10 fade-in">
    <div class="rounded-2xl bg-micblue px-6 py-7 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-400">Email Settings</p>
                <h1 class="mt-0.5 text-xl font-bold text-white">Sticker Email Settings</h1>
                <p class="mt-0.5 text-xs text-slate-400">Configure outbound email, templates, and track delivery to underwriters</p>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <div class="flex gap-1 bg-gray-100 dark:bg-gray-700 p-0.5 rounded-lg">
                <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-config']) }}"
                   class="px-4 py-2 text-xs font-semibold rounded-lg transition {{ $tab === 'email-config' ? 'bg-white dark:bg-gray-600 text-gray-800 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700' }}">
                    Email Configuration
                </a>
                <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-templates']) }}"
                   class="px-4 py-2 text-xs font-semibold rounded-lg transition {{ $tab === 'email-templates' ? 'bg-white dark:bg-gray-600 text-gray-800 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700' }}">
                    Email Templates
                </a>
                <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-logs']) }}"
                   class="px-4 py-2 text-xs font-semibold rounded-lg transition {{ $tab === 'email-logs' ? 'bg-white dark:bg-gray-600 text-gray-800 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700' }}">
                    Email Logs
                </a>
            </div>
        </div>

        <div class="p-6">
            @if($tab === 'email-config')
                <form method="POST" action="{{ route('admin.stickers.settings.email') }}" class="space-y-6">
                    @csrf
                    <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 bg-gray-50/70 dark:bg-gray-900/20">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-gray-800 dark:text-white">Email Environment</p>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">Use <strong>Test</strong> for Postmark test emails, or <strong>Live</strong> for normal production delivery.</p>
                            </div>
                            <div class="w-full md:w-56">
                                <select name="mail_environment" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                    <option value="test" {{ ($emailConfig['mail_environment'] ?? 'live') === 'test' ? 'selected' : '' }}>Test Environment</option>
                                    <option value="live" {{ ($emailConfig['mail_environment'] ?? 'live') === 'live' ? 'selected' : '' }}>Live Environment</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-amber-200 dark:border-amber-800 p-4">
                        <h3 class="text-xs font-semibold text-amber-800 dark:text-amber-300">Test Environment (Postmark)</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 mb-4">Used when Test Environment is selected. Quotations, claim notifications, and KYC package emails will be sent using these credentials.</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test SMTP Host</label>
                                <input type="text" name="test_mail_host" value="{{ $emailConfig['test_mail_host'] ?? 'smtp.postmarkapp.com' }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test SMTP Port</label>
                                <input type="number" name="test_mail_port" value="{{ $emailConfig['test_mail_port'] ?? 587 }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test Username</label>
                                <input type="text" name="test_mail_username" value="{{ $emailConfig['test_mail_username'] ?? '' }}" autocomplete="off" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test Password</label>
                                <input type="password" name="test_mail_password" value="" autocomplete="new-password" placeholder="{{ !empty($emailConfig['test_mail_password']) ? 'Leave blank to keep current password' : 'Enter Postmark password/token' }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test Encryption</label>
                                <select name="test_mail_encryption" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                    <option value="tls" {{ ($emailConfig['test_mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                    <option value="ssl" {{ ($emailConfig['test_mail_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                    <option value="" {{ ($emailConfig['test_mail_encryption'] ?? '') === '' ? 'selected' : '' }}>None</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test From Address</label>
                                <input type="email" name="test_mail_from_address" value="{{ $emailConfig['test_mail_from_address'] ?? config('mail.from.address') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test From Name</label>
                                <input type="text" name="test_mail_from_name" value="{{ $emailConfig['test_mail_from_name'] ?? config('mail.from.name') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test CC (Claims/General)</label>
                                <input type="email" name="test_mail_cc_address" value="{{ $emailConfig['test_mail_cc_address'] ?? '' }}" placeholder="optional test cc address" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Test KYC CC</label>
                                <input type="email" name="test_mail_kyc_cc_address" value="{{ $emailConfig['test_mail_kyc_cc_address'] ?? '' }}" placeholder="KYC copy recipient in test mode" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                        <h3 class="text-xs font-semibold text-gray-800 dark:text-white">Live Environment Settings</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 mb-4">Used when Live Environment is selected (or when LOLC provider is active, LOLC transport takes precedence for delivery).</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">From Email Address</label>
                                <input type="email" name="from_address" value="{{ $emailConfig['sticker_email_from_address'] ?? config('mail.from.address') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                <p class="text-[10px] text-gray-400 mt-1">Outbound emails will be sent from this address (e.g. a noreply@ address)</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">From Name</label>
                                <input type="text" name="from_name" value="{{ $emailConfig['sticker_email_from_name'] ?? config('mail.from.name') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Reply-To Address</label>
                                <input type="email" name="reply_to" value="{{ $emailConfig['sticker_email_reply_to'] ?? config('mail.from.address') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">CC Address (MIC / Claims)</label>
                                <input type="email" name="cc_address" value="{{ $emailConfig['sticker_email_cc'] ?? config('mail.from.address') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">KYC Documents CC (Live)</label>
                                <input type="email" name="kyc_documents_cc_email" value="{{ $emailConfig['kyc_documents_cc_email'] ?? '' }}" placeholder="e.g. kyc@micglobalrisks.com" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                <p class="text-[10px] text-gray-400 mt-1">Receives KYC copy on claim/sticker document package emails.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Turnaround Time (minutes)</label>
                                <input type="number" name="turnaround_minutes" value="{{ $emailConfig['sticker_turnaround_minutes'] ?? 30 }}" min="5" max="1440" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Subject Template</label>
                                <input type="text" name="subject_template" value="{{ $emailConfig['sticker_email_subject_template'] ?? 'Sticker Request - {sticker_number}' }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                <p class="text-[10px] text-gray-400 mt-1">Available variables: {!! '{'.'{sticker_number}'.'}' !!}, {!! '{'.'{quotation_number}'.'}' !!}, {!! '{'.'{company}'.'}' !!}, {!! '{'.'{registration}'.'}' !!}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 p-4">
                        <h3 class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">Postmark Broadcast SMTP (Account &amp; Password Emails)</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 mb-4">Used for user account creation, password reset/change, and expiry notices. Requires the X-PM-Message-Stream: broadcast header.</p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast SMTP Host</label>
                                <input type="text" name="postmark_broadcast_host" value="{{ $emailConfig['postmark_broadcast_host'] ?? config('mail.mailers.postmark_broadcast.host') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast SMTP Port</label>
                                <input type="number" name="postmark_broadcast_port" value="{{ $emailConfig['postmark_broadcast_port'] ?? config('mail.mailers.postmark_broadcast.port') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast Username / Server Token</label>
                                <input type="text" name="postmark_broadcast_username" value="{{ $emailConfig['postmark_broadcast_username'] ?? config('mail.mailers.postmark_broadcast.username') }}" autocomplete="off" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast Password / Server Token</label>
                                <input type="password" name="postmark_broadcast_password" value="" autocomplete="new-password" placeholder="{{ !empty($emailConfig['postmark_broadcast_password']) ? 'Leave blank to keep current token' : 'Enter server token' }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast Encryption</label>
                                <select name="postmark_broadcast_encryption" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                    <option value="tls" {{ ($emailConfig['postmark_broadcast_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                    <option value="ssl" {{ ($emailConfig['postmark_broadcast_encryption'] ?? '') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                    <option value="" {{ ($emailConfig['postmark_broadcast_encryption'] ?? '') === '' ? 'selected' : '' }}>None</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Message Stream</label>
                                <input type="text" name="postmark_broadcast_message_stream_id" value="{{ $emailConfig['postmark_broadcast_message_stream_id'] ?? config('mail.mailers.postmark_broadcast.stream_id', 'broadcast') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                                <p class="text-[10px] text-gray-400 mt-1">Sets X-PM-Message-Stream header.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast From Address</label>
                                <input type="email" name="postmark_broadcast_from_address" value="{{ $emailConfig['postmark_broadcast_from_address'] ?? config('mail.from.address') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Broadcast From Name</label>
                                <input type="text" name="postmark_broadcast_from_name" value="{{ $emailConfig['postmark_broadcast_from_name'] ?? config('mail.from.name') }}" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-1">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold bg-blue-500 hover:bg-blue-400 text-white rounded-lg transition">
                            Save Configuration
                        </button>
                    </div>
                </form>

            @elseif($tab === 'email-templates')
                <div class="space-y-4">
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-lg p-4">
                        <p class="text-xs text-blue-700 dark:text-blue-300">
                            <strong>Note:</strong> Email templates are managed through the <a href="{{ route('admin.email-settings.index') }}" class="underline">Email Templates</a> section. The sticker issuance template uses the key <code>certificate_issued</code>.
                        </p>
                    </div>
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-xs font-semibold text-gray-800 dark:text-white">Available Variables for Sticker Issuance Template</h3>
                        </div>
                        <div class="p-5 grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{sticker_number}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Sticker ID</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{quotation_number}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Quotation number</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{company}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Insurance company</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{registration}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Vehicle registration</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{premium}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Total premium amount</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{cover_type}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Cover type (Private/PSV)</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{underwriter_email}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Underwriter email</p></div>
                            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg px-3 py-2"><code class="text-blue-600">{!! '{'.'{issued_at}'.'}' !!}</code><p class="text-gray-400 text-[10px] mt-0.5">Issuance date/time</p></div>
                        </div>
                    </div>
                </div>

            @elseif($tab === 'email-logs')
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-semibold text-gray-800 dark:text-white">Email Delivery Log</h3>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-logs', 'filter' => 'all']) }}" class="px-3 py-1 text-xs rounded-lg {{ request('filter', 'all') === 'all' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">All</a>
                            <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-logs', 'filter' => 'failed']) }}" class="px-3 py-1 text-xs rounded-lg {{ request('filter') === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">Failed</a>
                            <a href="{{ route('admin.stickers.email-settings', ['tab' => 'email-logs', 'filter' => 'sent']) }}" class="px-3 py-1 text-xs rounded-lg {{ request('filter') === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">Sent</a>
                        </div>
                    </div>
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-700/40">
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Sticker</th>
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Type</th>
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Recipient/Sender</th>
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Subject</th>
                                    <th class="px-4 py-2.5 text-center font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Status</th>
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Sent At</th>
                                    <th class="px-4 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Error</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @forelse($recentLogs as $log)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                        <td class="px-4 py-2.5 font-mono text-[10px] font-bold text-gray-800 dark:text-white">{{ $log->sticker->sticker_number }}</td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium {{ $log->isOutbound() ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' }}">
                                                {{ $log->isOutbound() ? 'Outbound' : 'Inbound' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">{{ $log->recipient ?? $log->sender }}</td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400 max-w-xs truncate">{{ $log->subject }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            @php
                                                $color = match($log->status) {
                                                    'sent', 'delivered', 'opened' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                                                    'failed', 'bounced' => 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                                    'received', 'processing', 'completed' => 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
                                                    default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium {{ $color }}">
                                                {{ ucfirst($log->status) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">{{ $log->sent_at?->format('d M Y, H:i') ?? '-' }}</td>
                                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400 max-w-xs truncate">{{ $log->error_message ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-5 py-10 text-center text-xs text-gray-400">No email logs found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($recentLogs->hasPages())
                        <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700">{{ $recentLogs->links() }}</div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
</x-app-layout>
