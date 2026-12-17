<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'phone' => fn (Blueprint $table) => $table->string('phone')->nullable(),
            'city' => fn (Blueprint $table) => $table->string('city')->nullable(),
            'avatar_path' => fn (Blueprint $table) => $table->string('avatar_path')->nullable(),
            'role' => fn (Blueprint $table) => $table->string('role')->default('user'),
            'is_blocked' => fn (Blueprint $table) => $table->boolean('is_blocked')->default(false),
        ];

        foreach ($columns as $column => $addColumn) {
            if (!Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($addColumn) {
                    $addColumn($table);
                });
            }
        }
    }

    public function down(): void
    {
        $existingColumns = array_filter(
            ['phone', 'city', 'avatar_path', 'role', 'is_blocked'],
            fn (string $column) => Schema::hasColumn('users', $column)
        );

        if ($existingColumns !== []) {
            Schema::table('users', function (Blueprint $table) use ($existingColumns) {
                $table->dropColumn($existingColumns);
            });
        }
    }
};