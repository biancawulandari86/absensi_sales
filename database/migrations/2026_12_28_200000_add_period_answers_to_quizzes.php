<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $t) { $t->date('starts_on')->nullable(); $t->date('ends_on')->nullable(); });
        Schema::table('quiz_user', fn (Blueprint $t) => $t->text('answers')->nullable());
    }
    public function down(): void
    {
        Schema::table('quizzes', fn (Blueprint $t) => $t->dropColumn(['starts_on', 'ends_on']));
        Schema::table('quiz_user', fn (Blueprint $t) => $t->dropColumn('answers'));
    }
};
