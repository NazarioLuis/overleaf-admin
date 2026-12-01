<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlite';

    public function up(): void
    {
        Schema::connection('sqlite')->create('google_invitation_sources', function (Blueprint $table) {
            $table->string('actor_id', 24)->primary();
            $table->text('url');
            $table->boolean('enabled')->default(false);
            $table->boolean('auto_invite')->default(true);
            $table->unsignedInteger('interval_minutes')->default(1440);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->longText('results')->nullable();
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('google_invitation_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('actor_id', 24)->index();
            $table->string('email', 254);
            $table->string('state', 20);
            $table->text('message')->nullable();
            $table->timestamps();
            $table->unique(['actor_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::connection('sqlite')->dropIfExists('google_invitation_attempts');
        Schema::connection('sqlite')->dropIfExists('google_invitation_sources');
    }
};
