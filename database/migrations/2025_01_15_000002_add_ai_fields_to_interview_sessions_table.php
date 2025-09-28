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
        Schema::table('interview_sessions', function (Blueprint $table) {
            $table->text('job_description')->nullable()->after('problem_statement');
            $table->string('company_name')->nullable()->after('job_description');
            $table->string('position_title')->nullable()->after('company_name');
            $table->boolean('generate_from_profile')->default(false)->after('position_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interview_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'job_description',
                'company_name', 
                'position_title',
                'generate_from_profile'
            ]);
        });
    }
};