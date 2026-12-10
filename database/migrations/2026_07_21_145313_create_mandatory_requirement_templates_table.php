<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mandatory_requirement_templates', function (Blueprint $table) {
            $table->id();

            // Examples: ftta, ep, isg, mpsa
            $table->string('application_type', 100);

            $table->unsignedInteger('requirement_no');
            $table->longText('requirement_text');

            $table->timestamps();

            $table->unique(
                ['application_type', 'requirement_no'],
                'requirement_template_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mandatory_requirement_templates');
    }
};