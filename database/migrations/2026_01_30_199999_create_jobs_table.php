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
    Schema::create('jobs', function (Blueprint $table) {
        $table->id();
       $table->foreignId('employer_id')
        ->constrained('employers')
        ->onDelete('cascade');       
         $table->string('title');
        $table->text('description');
        $table->string('location')->nullable();
        $table->string('type')->default('full-time'); // full-time, part-time, internship
        $table->decimal('salary', 10, 2)->nullable();
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};
