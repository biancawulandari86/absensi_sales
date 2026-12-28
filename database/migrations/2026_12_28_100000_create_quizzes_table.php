<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $t) {
            $t->id();
            $t->string('title', 150);
            $t->text('questions');
            $t->timestamps();
        });
        Schema::create('quiz_user', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('score')->nullable();
            $t->timestamps();
            $t->unique(['quiz_id', 'user_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('quiz_user'); Schema::dropIfExists('quizzes'); }
};
