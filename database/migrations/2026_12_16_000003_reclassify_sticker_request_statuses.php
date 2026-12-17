<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stickers')
            ->whereIn('status', ['issued', 'generated'])
            ->update(['status' => 'processing']);

        DB::table('stickers')
            ->where('status', 'pending')
            ->whereNotNull('email_sent_at')
            ->update(['status' => 'processing']);
    }

    public function down(): void
    {
        DB::table('stickers')
            ->where('status', 'processing')
            ->update(['status' => 'issued']);
    }
};
