<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('courses', 'user_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable();
            });
        }

        $ownerId = DB::table('users')->orderBy('id')->value('id');

        if ($ownerId !== null) {
            DB::table('courses')
                ->where(function ($query) {
                    $query->whereNull('user_id')->orWhere('user_id', 0);
                })
                ->update(['user_id' => $ownerId]);
        }

        $hasForeignKey = collect(Schema::getForeignKeys('courses'))
            ->contains(fn (array $foreignKey) => in_array('user_id', $foreignKey['columns'], true));

        if (! $hasForeignKey) {
            Schema::table('courses', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable(false)->change();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
