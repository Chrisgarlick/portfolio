<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|------------------------------------------------------------------------------
| The guide sign-up: consent as proof, unsubscribe, and less kept
|------------------------------------------------------------------------------
|
| From the email sign-up card on the redesign board (run_01M98GZ5B688):
|
|   - consent is stored as proof: the wording's version, when, and on which
|     page, alongside the existing yes/no;
|   - unsubscribing is recorded on the lead, and in email_suppressions, which
|     keeps only a hash of the address so it can outlive the lead;
|   - last_requested_at is when the guide was last sent, which is what the
|     90-day deletion of leads without consent counts from;
|   - IP addresses and user agents are no longer kept: the rate limit reads
|     the request, not the table. Existing values are cleared.
|
| Downloads outlive their lead with lead_id set to null, so the counts stay
| once the person is gone.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resource_leads', function (Blueprint $table): void {
            $table->text('consent_wording_version')->nullable();
            $table->timestampTz('consented_at')->nullable();
            $table->text('consent_page')->nullable();
            $table->timestampTz('unsubscribed_at')->nullable();
            $table->timestampTz('last_requested_at')->nullable();

            $table->index(['marketing_consent', 'last_requested_at']);
        });

        DB::table('resource_leads')->update([
            'ip' => null,
            'user_agent' => null,
            'last_requested_at' => DB::raw('created_at'),
        ]);

        Schema::table('resource_downloads', function (Blueprint $table): void {
            $table->dropForeign(['lead_id']);
        });

        Schema::table('resource_downloads', function (Blueprint $table): void {
            $table->uuid('lead_id')->nullable()->change();
            $table->foreign('lead_id')->references('id')->on('resource_leads')->nullOnDelete();
        });

        DB::table('resource_downloads')->update(['ip' => null]);

        Schema::create('email_suppressions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->char('email_hash', 64)->unique();
            $table->text('reason');
            $table->timestampTz('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_suppressions');

        Schema::table('resource_downloads', function (Blueprint $table): void {
            $table->dropForeign(['lead_id']);
        });

        DB::table('resource_downloads')->whereNull('lead_id')->delete();

        Schema::table('resource_downloads', function (Blueprint $table): void {
            $table->uuid('lead_id')->nullable(false)->change();
            $table->foreign('lead_id')->references('id')->on('resource_leads')->cascadeOnDelete();
        });

        Schema::table('resource_leads', function (Blueprint $table): void {
            $table->dropIndex(['marketing_consent', 'last_requested_at']);
            $table->dropColumn(['consent_wording_version', 'consented_at', 'consent_page', 'unsubscribed_at', 'last_requested_at']);
        });
    }
};
