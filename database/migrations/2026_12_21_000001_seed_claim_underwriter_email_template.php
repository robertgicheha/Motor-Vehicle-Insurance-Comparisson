<?php

use App\Mail\ClaimLoggedMail;
use App\Models\EmailSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_settings')) {
            return;
        }

        // Never overwrite a template an admin has already customised.
        if (EmailSetting::where('key', ClaimLoggedMail::TEMPLATE_KEY)->exists()) {
            return;
        }

        EmailSetting::create(ClaimLoggedMail::defaultTemplate() + [
            'key' => ClaimLoggedMail::TEMPLATE_KEY,
            'letterhead_company' => 'LOLC Microfinance Bank',
            'letterhead_color' => '#263B8B',
            'letterhead_logo' => null,
            'letterhead_address' => 'LOLC Microfinance Bank, P.O. Box 10000 - 00100 Nairobi, Kenya',
            'letterhead_website' => 'www.micglobalrisks.com',
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('email_settings')) {
            EmailSetting::where('key', ClaimLoggedMail::TEMPLATE_KEY)->delete();
        }
    }
};
