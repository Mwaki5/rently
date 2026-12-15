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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('serial');
            $table->string('number', 20);
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('method', 20);
            $table->string('channel', 20)->default('manual');
            $table->string('status', 20)->default('settled');
            $table->string('reference')->nullable();
            $table->string('provider', 50)->nullable();
            $table->string('provider_reference')->nullable();
            $table->json('payload')->nullable();
            $table->string('failure_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'number']);
            $table->unique(['account_id', 'serial']);
            $table->unique(['account_id', 'provider', 'provider_reference']);
            $table->index('invoice_id');
            $table->index(['account_id', 'paid_on']);
            $table->index(['account_id', 'status', 'channel']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
