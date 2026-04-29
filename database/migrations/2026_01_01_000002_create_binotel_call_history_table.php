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
            $table->foreignId('binotel_call_id')
                ->constrained($this->callsTable())
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('internal_number', 64)->nullable()->index();
            $table->string('external_number', 64)->nullable()->index();
            $table->unsignedBigInteger('employee_id')->nullable()->index();
            $table->unsignedInteger('waitsec')->nullable();
            $table->unsignedInteger('billsec')->nullable();
            $table->string('disposition', 64)->nullable()->index();
            $table->unsignedInteger('start_time')->nullable();
            $table->unsignedInteger('end_time')->nullable();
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
        return (string) config('binotel.persistence.table_call_history', 'binotel_call_history');
    }

    private function callsTable(): string
    {
        return (string) config('binotel.persistence.table_calls', 'binotel_calls');
    }
};
