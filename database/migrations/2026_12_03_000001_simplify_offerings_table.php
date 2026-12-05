<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offerings', function (Blueprint $table) {
            if (Schema::hasColumn('offerings', 'counted_by')) {
                $table->dropConstrainedForeignId('counted_by');
            }
            if (Schema::hasColumn('offerings', 'confirmed_by')) {
                $table->dropConstrainedForeignId('confirmed_by');
            }
            if (Schema::hasColumn('offerings', 'voided_by')) {
                $table->dropConstrainedForeignId('voided_by');
            }

            $columnsToDrop = array_values(array_filter([
                'cash_amount',
                'mobile_money_amount',
                'confirmed_at',
                'unconfirmed_reminder_sent_at',
                'voided_at',
                'void_reason',
            ], fn (string $col) => Schema::hasColumn('offerings', $col)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }

    public function down(): void
    {
        Schema::table('offerings', function (Blueprint $table) {
            $table->decimal('cash_amount', 15, 2)->default(0)->after('amount');
            $table->decimal('mobile_money_amount', 15, 2)->default(0)->after('cash_amount');
            $table->foreignId('counted_by')->nullable()->constrained('users')->nullOnDelete()->after('fund_id');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete()->after('counted_by');
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
            $table->timestamp('unconfirmed_reminder_sent_at')->nullable()->after('confirmed_at');
            $table->timestamp('voided_at')->nullable()->after('created_by');
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete()->after('voided_at');
            $table->string('void_reason')->nullable()->after('voided_by');
        });
    }
};
