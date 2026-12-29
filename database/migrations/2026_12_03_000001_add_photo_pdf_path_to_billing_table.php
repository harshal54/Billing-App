<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Path (on the private "bill_photos" disk) of the PDF holding the photos
     * attached to a bill. Same value on every billing row of the invoice.
     */
    public function up(): void
    {
        Schema::table(config('tables.billing'), function (Blueprint $table) {
            $table->string('photo_pdf_path')->nullable()->after('pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table(config('tables.billing'), function (Blueprint $table) {
            $table->dropColumn('photo_pdf_path');
        });
    }
};
