<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('after_entry_id')->nullable();
            $table->string('kind');
            $table->string('status')->default('pending');
            $table->foreignId('book_id')->nullable()->constrained('books')->nullOnDelete();
            $table->string('title');
            $table->string('author')->nullable();
            $table->json('result')->nullable();
            $table->timestamps();

            $table->index(['chat_conversation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_proposals');
    }
};
