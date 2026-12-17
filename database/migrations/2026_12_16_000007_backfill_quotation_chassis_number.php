<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('stickers')
            ->whereNotNull('chassis_number')
            ->where('chassis_number', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($stickers) {
                foreach ($stickers as $sticker) {
                    if (! $sticker->quotation_id) {
                        continue;
                    }

                    DB::table('quotations')
                        ->where('id', $sticker->quotation_id)
                        ->where(function ($query) {
                            $query->whereNull('chassis_number')->orWhere('chassis_number', '');
                        })
                        ->update(['chassis_number' => $sticker->chassis_number]);
                }
            });
    }

    public function down(): void
    {
        // Backfilled values are intentionally kept.
    }
};
