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
            $table->string('binotel_id')->unique();
            $table->string('name');
            $table->json('numbers')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('description')->nullable();
            $table->string('assigned_to_employee_number')->nullable();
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
        return (string) config('binotel.persistence.table_customers', 'binotel_customers');
    }
};
