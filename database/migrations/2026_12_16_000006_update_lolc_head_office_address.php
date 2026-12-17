<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD = 'LOLC Microfinance Bank, P.O. Box 10000 - 00100 Nairobi, Kenya';

    private const NEW = 'Head Office, Westpark Towers, Mpesi Lane off Muthithi Road';

    public function up(): void
    {
        DB::table('email_settings')
            ->where('letterhead_address', self::OLD)
            ->update(['letterhead_address' => self::NEW]);
    }

    public function down(): void
    {
        DB::table('email_settings')
            ->where('letterhead_address', self::NEW)
            ->update(['letterhead_address' => self::OLD]);
    }
};
