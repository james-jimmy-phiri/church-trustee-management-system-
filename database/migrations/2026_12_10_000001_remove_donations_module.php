<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('donations');

        $donationFundIds = DB::table('funds')->where('type', 'donation')->pluck('id');

        if ($donationFundIds->isNotEmpty()) {
            DB::table('fund_transactions')->whereIn('fund_id', $donationFundIds)->delete();
            DB::table('funds')->whereIn('id', $donationFundIds)->delete();
        }

        $permissionIds = DB::table('permissions')->where('name', 'like', 'donations.%')->pluck('id');

        if ($permissionIds->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
