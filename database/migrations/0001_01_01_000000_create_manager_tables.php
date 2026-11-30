<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sqlite';

    public function up(): void
    {
        Schema::connection('sqlite')->create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('user_id', 24)->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        Schema::connection('sqlite')->create('manager_audits', function (Blueprint $table) {
            $table->id();
            $table->string('actor_id', 24)->nullable()->index();
            $table->string('action', 100);
            $table->string('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->index();
        });
        Schema::connection('sqlite')->create('manager_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['sessions', 'manager_audits', 'manager_settings'] as $table) {
            Schema::connection('sqlite')->dropIfExists($table);
        }
    }
};
