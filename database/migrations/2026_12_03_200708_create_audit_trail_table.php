<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_trail', function (Blueprint $table) {
            $table->id('audit_id');
            $table->string('actor_id', 100)->nullable();
            $table->string('actor_type', 50)->nullable();
            $table->string('event_type', 60);
            $table->string('action', 60)->nullable();
            $table->string('object_type', 100)->nullable();
            $table->string('object_id', 100)->nullable();
            $table->string('route', 255)->nullable();
            $table->string('method', 10)->nullable();
            $table->string('result', 30);
            $table->integer('status_code')->nullable();
            $table->string('request_id', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('actor_id');
            $table->index('event_type');
            $table->index('result');
            $table->index(['object_type', 'object_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trail');
    }
};
