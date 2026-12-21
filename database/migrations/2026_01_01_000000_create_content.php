<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn(Blueprint $t) => $t->string('role')->nullable());
        Schema::create('contents', function(Blueprint $t) {
            $t->id();
            $t->string('section');
            $t->string('slug');
            $t->unique(['section','slug']);
            $t->string('title');
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->text('image')->nullable();
            $t->date('date')->nullable();
            $t->json('metadata')->nullable();
            $t->string('status')->default('draft');
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('contents');
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('role'));
    }
};
