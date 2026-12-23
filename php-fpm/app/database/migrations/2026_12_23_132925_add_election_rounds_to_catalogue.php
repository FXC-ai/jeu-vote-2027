<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->smallInteger('last_round')->default(1);
        });
        Schema::table('proposal_questionnaire_sample', function (Blueprint $table) {
            $table->smallInteger('round')->default(1);
        });
        Schema::table('proposal_questionnaire_sample', function (Blueprint $table) {
            $table->dropPrimary();
            $table->primary(['questionnaire_sample_id', 'proposal_id', 'round']);
        });
    }

    public function down(): void
    {
        DB::table('proposal_questionnaire_sample')->where('round', 2)->delete();
        Schema::table('proposal_questionnaire_sample', function (Blueprint $table) {
            $table->dropPrimary();
            $table->primary(['questionnaire_sample_id', 'proposal_id']);
        });
        Schema::table('proposal_questionnaire_sample', function (Blueprint $table) {
            $table->dropColumn('round');
        });
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn('last_round');
        });
    }
};
