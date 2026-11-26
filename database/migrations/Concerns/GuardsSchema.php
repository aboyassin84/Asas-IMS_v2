<?php

use Illuminate\Support\Facades\Schema;

trait GuardsSchema
{
    protected function foreignKeyExists(string $table, string $constraint): bool
    {
        $connection = Schema::getConnection();
        $row = $connection->selectOne(
            'select constraint_name from information_schema.table_constraints
             where table_schema = ? and table_name = ? and constraint_name = ? and constraint_type = ?',
            [$connection->getDatabaseName(), $table, $constraint, 'FOREIGN KEY']
        );

        return $row !== null;
    }

    protected function addForeignKey(string $table, string $column, string $related, string $onDelete = 'restrict', ?string $name = null): void
    {
        $name ??= "{$table}_{$column}_foreign";

        if (!Schema::hasTable($table) || !Schema::hasTable($related) || $this->foreignKeyExists($table, $name)) {
            return;
        }

        Schema::table($table, function ($blueprint) use ($column, $related, $onDelete, $name) {
            $blueprint->foreign($column, $name)->references('id')->on($related)->onDelete($onDelete);
        });
    }
}
