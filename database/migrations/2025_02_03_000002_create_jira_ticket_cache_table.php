<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jira_ticket_cache', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('jira_issue_key', 32);
            $table->string('summary')->nullable();
            $table->string('issue_type', 64)->nullable();
            $table->string('project_key', 32)->nullable();
            $table->timestamp('cached_at')->nullable();
            $table->timestamps();
        });

        Schema::table('jira_ticket_cache', function (Blueprint $table) {
            $table->unique(['user_id', 'jira_issue_key']);
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jira_ticket_cache');
    }
};
