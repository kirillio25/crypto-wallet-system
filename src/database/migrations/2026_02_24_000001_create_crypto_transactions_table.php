<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crypto_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('crypto_wallet_id')->constrained()->cascadeOnDelete();

            $table->string('direction', 8); 
            $table->string('type', 32);    
            $table->decimal('amount', 30, 18);

            // риск
            $table->string('status', 16);
            $table->string('risk_flag', 32)->nullable(); 
            $table->string('external_id')->nullable();   
            $table->json('meta')->nullable();           

            $table->timestamps();

            $table->unique(['external_id', 'type']); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crypto_transactions');
    }
};