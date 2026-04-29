<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection($this->connection())->create($this->table(), function (Blueprint $table): void {
            $table->id();
            $table->string('general_call_id')->unique();
            $table->string('call_id')->nullable()->index();
            $table->unsignedTinyInteger('call_type')->default(0);
            $table->timestamp('start_time')->nullable()->index();
            $table->string('external_number', 64)->nullable()->index();
            $table->string('internal_number', 64)->nullable()->index();
            $table->string('disposition', 64)->nullable();
            $table->unsignedInteger('waitsec')->nullable();
            $table->unsignedInteger('billsec')->nullable();

            // Прив'язки до моделей користувацького проєкту.
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->unsignedBigInteger('employee_id')->nullable()->index();
            $table->unsignedBigInteger('pbx_id')->nullable()->index();

            $table->boolean('is_new_call')->default(false);
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection())->dropIfExists($this->table());
    }

    private function connection(): ?string
    {
        return config('binotel.persistence.connection');
    }

    private function table(): string
    {
        return (string) config('binotel.persistence.table_calls', 'binotel_calls');
    }
};
