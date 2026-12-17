<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Run-time state of the canteen. The ontology file holds the starting data (menu, prices, wallets, stock);
 * these tables record what happened afterwards. The knowledge base merges both before it reasons.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();      // R001, R002, ...
            $table->string('student');              // local name of the student individual, e.g. "Sari"
            $table->string('staff');                // local name of the staff individual
            $table->unsignedInteger('total');
            $table->timestamps();
        });

        Schema::create('receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $table->string('item');                 // local name of the item individual
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->timestamps();
        });

        // Every change of a stock quantity or wallet balance is a signed entry. The current value is
        // the value in the ontology plus the sum of the entries.
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('subject');              // local name, e.g. "Air_Mineral" or "Wallet_Sari"
            $table->string('property');             // "stockQuantity" or "amount"
            $table->integer('delta');
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('receipt_lines');
        Schema::dropIfExists('receipts');
    }
};
