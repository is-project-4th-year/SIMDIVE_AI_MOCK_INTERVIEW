<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('user_profiles', 'work_experience')) {
                $table->text('work_experience')->nullable();
            }
            if (!Schema::hasColumn('user_profiles', 'learning_goals')) {
                $table->text('learning_goals')->nullable();
            }
            if (!Schema::hasColumn('user_profiles', 'learning_style')) {
                $table->string('learning_style')->nullable();
            }
            if (!Schema::hasColumn('user_profiles', 'study_time_preference')) {
                $table->string('study_time_preference')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('user_profiles', 'work_experience')) {
                $table->dropColumn('work_experience');
            }
            if (Schema::hasColumn('user_profiles', 'learning_goals')) {
                $table->dropColumn('learning_goals');
            }
            if (Schema::hasColumn('user_profiles', 'learning_style')) {
                $table->dropColumn('learning_style');
            }
            if (Schema::hasColumn('user_profiles', 'study_time_preference')) {
                $table->dropColumn('study_time_preference');
            }
        });
    }
};
