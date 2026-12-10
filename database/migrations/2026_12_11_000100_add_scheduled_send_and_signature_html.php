<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // A draft with scheduled_at set is sent by the dispatcher when that time comes.
            $table->timestamp('scheduled_at')->nullable()->after('date')->index();
        });
        Schema::table('users', function (Blueprint $table) {
            // Styled signature (HTML, sanitized) made with ORYKSA; the plain one stays for text mail.
            $table->text('signature_html')->nullable()->after('signature');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('scheduled_at');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('signature_html');
        });
    }
};
