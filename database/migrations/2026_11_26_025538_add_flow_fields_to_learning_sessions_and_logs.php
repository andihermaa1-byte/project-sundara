<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learning_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('learning_sessions', 'mode')) {
                $table->enum('mode', ['latihan', 'ujian'])->default('latihan')->after('student_id');
            }
            if (!Schema::hasColumn('learning_sessions', 'level')) {
                $table->string('level', 30)->default('campur')->after('mode');
            }
            if (!Schema::hasColumn('learning_sessions', 'total_questions')) {
                $table->unsignedInteger('total_questions')->default(5)->after('level');
            }
            if (!Schema::hasColumn('learning_sessions', 'current_question_index')) {
                $table->unsignedInteger('current_question_index')->default(0)->after('total_questions');
            }
            if (!Schema::hasColumn('learning_sessions', 'question_ids')) {
                $table->json('question_ids')->nullable()->after('current_question_index');
            }
            if (!Schema::hasColumn('learning_sessions', 'board_slots_state')) {
                $table->json('board_slots_state')->nullable()->after('question_ids');
            }
            if (!Schema::hasColumn('learning_sessions', 'last_device_heartbeat_at')) {
                $table->timestamp('last_device_heartbeat_at')->nullable()->after('ended_at');
            }
        });

        Schema::table('card_activity_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('card_activity_logs', 'question_id')) {
                $table->foreignId('question_id')->nullable()->after('learning_session_id')->constrained('questions')->nullOnDelete();
            }
            if (!Schema::hasColumn('card_activity_logs', 'evaluation_status')) {
                $table->string('evaluation_status', 30)->default('wrong')->after('is_correct');
            }
            if (!Schema::hasColumn('card_activity_logs', 'notes')) {
                $table->string('notes', 255)->nullable()->after('evaluation_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('card_activity_logs', function (Blueprint $table) {
            if (Schema::hasColumn('card_activity_logs', 'question_id')) {
                $table->dropConstrainedForeignId('question_id');
            }
            $table->dropColumn(array_values(array_filter([
                Schema::hasColumn('card_activity_logs', 'evaluation_status') ? 'evaluation_status' : null,
                Schema::hasColumn('card_activity_logs', 'notes') ? 'notes' : null,
            ])));
        });

        Schema::table('learning_sessions', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('learning_sessions', 'mode') ? 'mode' : null,
                Schema::hasColumn('learning_sessions', 'level') ? 'level' : null,
                Schema::hasColumn('learning_sessions', 'total_questions') ? 'total_questions' : null,
                Schema::hasColumn('learning_sessions', 'current_question_index') ? 'current_question_index' : null,
                Schema::hasColumn('learning_sessions', 'question_ids') ? 'question_ids' : null,
                Schema::hasColumn('learning_sessions', 'board_slots_state') ? 'board_slots_state' : null,
                Schema::hasColumn('learning_sessions', 'last_device_heartbeat_at') ? 'last_device_heartbeat_at' : null,
            ]));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};