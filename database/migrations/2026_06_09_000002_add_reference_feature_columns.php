<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('holders')) {
            Schema::table('holders', function (Blueprint $table) {
                if (! Schema::hasColumn('holders', 'sk_number')) {
                    $table->string('sk_number')->nullable()->after('nip');
                }
                if (! Schema::hasColumn('holders', 'assignment_date')) {
                    $table->date('assignment_date')->nullable()->after('sk_number');
                }
                if (! Schema::hasColumn('holders', 'sk_document_path')) {
                    $table->string('sk_document_path')->nullable()->after('assignment_date');
                }
                if (! Schema::hasColumn('holders', 'sk_file_name')) {
                    $table->string('sk_file_name')->nullable()->after('sk_document_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('holders')) {
            Schema::table('holders', function (Blueprint $table) {
                foreach (['sk_number', 'assignment_date', 'sk_document_path', 'sk_file_name'] as $column) {
                    if (Schema::hasColumn('holders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
