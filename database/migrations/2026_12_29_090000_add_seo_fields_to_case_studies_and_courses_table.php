<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addSeoColumns('case_studies', 'published_at');
        $this->addSeoColumns('courses', 'is_featured');
    }

    public function down(): void
    {
        $this->dropSeoColumns('case_studies');
        $this->dropSeoColumns('courses');
    }

    private function addSeoColumns(string $tableName, string $after): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $columns = [
            'meta_title' => fn (Blueprint $table) => $table->string('meta_title')->nullable(),
            'meta_description' => fn (Blueprint $table) => $table->text('meta_description')->nullable(),
            'focus_keyword' => fn (Blueprint $table) => $table->string('focus_keyword', 160)->nullable(),
            'canonical_url' => fn (Blueprint $table) => $table->string('canonical_url', 500)->nullable(),
            'og_image' => fn (Blueprint $table) => $table->string('og_image', 500)->nullable(),
            'robots_noindex' => fn (Blueprint $table) => $table->boolean('robots_noindex')->default(false),
        ];

        foreach ($columns as $name => $definition) {
            if (Schema::hasColumn($tableName, $name)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($definition, $after): void {
                $definition($table)->after($after);
            });
            $after = $name;
        }
    }

    private function dropSeoColumns(string $tableName): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        foreach (['meta_title', 'meta_description', 'focus_keyword', 'canonical_url', 'og_image', 'robots_noindex'] as $column) {
            if (Schema::hasColumn($tableName, $column)) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
