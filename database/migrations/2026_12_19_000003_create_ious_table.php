<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ious', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lender_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3)->default('USD');
            $table->string('description');
            $table->date('due_date');
            $table->string('status', 30)->default('pending_approval');
            $table->text('dispute_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('reminded_approaching_at')->nullable();
            $table->timestamp('reminded_due_at')->nullable();
            $table->timestamp('reminded_overdue_at')->nullable();
            $table->timestamps();

            $table->index(['borrower_id', 'status']);
            $table->index(['lender_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ious');
    }
};
