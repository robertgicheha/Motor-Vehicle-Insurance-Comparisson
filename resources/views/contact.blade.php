<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="{{ asset('favicon-lolc.png') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<title>Contact Us &mdash; {{ config('app.name') }}</title>
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased">

<x-public-header/>

<main>
    <section class="bg-[#263B8B] relative overflow-hidden">
        <div class="absolute inset-y-0 left-0 w-1.5 bg-[#ED1D25]"></div>
        <div class="max-w-6xl mx-auto px-6 sm:px-10 py-12 sm:py-16">
            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#f8b4b8]">Get in touch</p>
            <h1 class="mt-2 text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Contact Us</h1>
            <p class="mt-3 max-w-2xl text-sm text-white/70 leading-relaxed">Send us a message about quotations, stickers, claims, your account, or anything else. Your enquiry is tracked in the dashboard and our team can reply in the same thread.</p>
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-6 sm:px-10 -mt-6 pb-16">
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#e9ecf7] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#263B8B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Send a message</h2>
                        <p class="text-[11px] text-slate-400 mt-0.5">All fields are required.</p>
                    </div>
                </div>

                <form action="{{ route('contact.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf

                    @if(session('success'))
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-700">{{ session('success') }}</div>
                    @endif

                    @if($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                            <ul class="list-disc list-inside space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Your name</label>
                            <input id="name" name="name" type="text" value="{{ old('name', auth()->user()->username ?? '') }}" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#263B8B] focus:ring-2 focus:ring-[#263B8B]/15" placeholder="e.g. Jane Doe">
                        </div>
                        <div>
                            <label for="email" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email ?? '') }}" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#263B8B] focus:ring-2 focus:ring-[#263B8B]/15" placeholder="you@example.com">
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Subject</label>
                        <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required maxlength="150"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#263B8B] focus:ring-2 focus:ring-[#263B8B]/15" placeholder="How can we help?">
                    </div>

                    <div>
                        <label for="message" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Message</label>
                        <textarea id="message" name="message" rows="7" required maxlength="5000"
                            class="w-full resize-y rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-[#263B8B] focus:ring-2 focus:ring-[#263B8B]/15" placeholder="Tell us what you need help with...">{{ old('message') }}</textarea>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                        <p class="text-[10px] text-slate-400">We use this only to respond to your enquiry.</p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#ED1D25] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#B6161C]">
                            Send Message
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </form>
            </div>

            <aside class="lg:col-span-2 space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="w-10 h-10 rounded-xl bg-[#e9ecf7] flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#263B8B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-900">Tracked conversations</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Every message and reply is kept in one thread so you can follow what was asked, who answered, and when.</p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <div class="w-10 h-10 rounded-xl bg-red-50 flex items-center justify-center">
                        <svg class="w-5 h-5 text-[#ED1D25]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-900">Signed-in users</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Your enquiry is linked to your account automatically, so it appears in your dashboard alongside replies from the team.</p>
                </div>

                <div class="rounded-2xl bg-[#263B8B] p-6 text-white">
                    <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-[#f8b4b8]">Need a faster answer?</p>
                    <p class="mt-2 text-sm font-semibold leading-relaxed">Include your quotation, sticker, or claim reference in the subject so we can find the record quickly.</p>
                </div>
            </aside>
        </div>
    </section>
</main>

<x-public-footer/>

</body>
</html>
