<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (['expenses', 'recurring_expenses'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('vendor_id')->nullable()->after('payment_method')->constrained()->nullOnDelete();
            });
        }

        // Turn existing free-text payees into vendors and link them.
        $names = DB::table('expenses')->whereNotNull('paid_to')->where('paid_to', '!=', '')->pluck('paid_to')
            ->merge(DB::table('recurring_expenses')->whereNotNull('paid_to')->where('paid_to', '!=', '')->pluck('paid_to'))
            ->map(fn ($n) => trim($n))
            ->unique(fn ($n) => mb_strtolower($n));

        foreach ($names as $name) {
            $id = DB::table('vendors')->insertGetId(['name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach (['expenses', 'recurring_expenses'] as $table) {
                DB::table($table)->whereRaw('LOWER(TRIM(paid_to)) = ?', [mb_strtolower($name)])->update(['vendor_id' => $id, 'paid_to' => $name]);
            }
        }
    }

    public function down(): void
    {
        foreach (['expenses', 'recurring_expenses'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropConstrainedForeignId('vendor_id'));
        }
        Schema::dropIfExists('vendors');
    }
};
