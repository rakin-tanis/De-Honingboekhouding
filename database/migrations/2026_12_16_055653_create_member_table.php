<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_key')->unique();
            $table->timestamps();
        });

        Schema::table('harvests', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->constrained()->cascadeOnDelete();
        });

        $now = now();

        DB::table('harvests')->distinct()->pluck('member')->each(function (string $name) use ($now) {
            $display = preg_replace('/\s+/', ' ', trim($name));
            $key = mb_strtolower($display);

            DB::table('members')->insertOrIgnore([
                'name' => $display,
                'name_key' => $key,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $memberId = DB::table('members')->where('name_key', $key)->value('id');

            DB::table('harvests')->where('member', $name)->update(['member_id' => $memberId]);
        });

        Schema::table('harvests', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable(false)->change();
            $table->dropColumn('member');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('harvests', function (Blueprint $table) {
            $table->string('member')->nullable();
        });

        DB::table('harvests')->update([
            'member' => DB::raw('(SELECT name FROM members WHERE members.id = harvests.member_id)'),
        ]);

        Schema::table('harvests', function (Blueprint $table) {
            $table->dropForeign(['member_id']);
            $table->dropColumn('member_id');
            $table->string('member')->nullable(false)->change();
        });

        Schema::dropIfExists('members');
    }
};
