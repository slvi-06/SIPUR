<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | PENGIRIM
            |--------------------------------------------------------------------------
            */

            $table->foreignId('sender_id')
                ->constrained('users')
                ->cascadeOnDelete();


            /*
            |--------------------------------------------------------------------------
            | PENERIMA
            |--------------------------------------------------------------------------
            */

            $table->foreignId('recipient_id')
                ->constrained('users')
                ->cascadeOnDelete();


            /*
            |--------------------------------------------------------------------------
            | PESAN
            |--------------------------------------------------------------------------
            */

            $table->string('subject');

            $table->text('message');


            /*
            |--------------------------------------------------------------------------
            | THREAD / BALASAN
            |--------------------------------------------------------------------------
            |
            | Jika null = pesan utama.
            | Jika berisi ID message lain = balasan.
            |
            */

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('messages')
                ->nullOnDelete();


            /*
            |--------------------------------------------------------------------------
            | TERKAIT SPJ
            |--------------------------------------------------------------------------
            */

            $table->unsignedBigInteger('related_id')
                ->nullable();

            $table->string('related_type')
                ->nullable();


            /*
            |--------------------------------------------------------------------------
            | STATUS DIBACA
            |--------------------------------------------------------------------------
            */

            $table->timestamp('read_at')
                ->nullable();


            $table->timestamps();


            /*
            |--------------------------------------------------------------------------
            | INDEX
            |--------------------------------------------------------------------------
            */

            $table->index('sender_id');

            $table->index('recipient_id');

            $table->index('parent_id');

            $table->index([
                'related_id',
                'related_type'
            ]);

        });
    }


    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};