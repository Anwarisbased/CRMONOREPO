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
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // nullable to allow non-authenticated users to submit tickets
            $table->string('name'); // submitter's name
            $table->string('email'); // submitter's email
            $table->string('reason'); // dropdown value like "Product Question", "Invalid Code", etc.
            $table->text('message'); // the support message content
            $table->string('status')->default('open'); // values: 'open', 'in_progress', 'resolved'
            $table->text('admin_notes')->nullable(); // internal notes for admin use
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};