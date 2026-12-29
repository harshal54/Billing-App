<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra billing addresses (CC'd on invoice emails). The primary address
     * stays in `billing_email` so older app versions keep working.
     */
    public function up(): void
    {
        Schema::table(config('tables.users'), function (Blueprint $table) {
            $table->json('billing_cc_emails')->nullable()->after('billing_email');
        });
    }

    public function down(): void
    {
        Schema::table(config('tables.users'), function (Blueprint $table) {
            $table->dropColumn('billing_cc_emails');
        });
    }
};
