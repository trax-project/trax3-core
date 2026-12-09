<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The database connection that should be used by the migration.
     *
     * @var string
     */
    protected $connection = 'statements';

    /**
     * CREATE INDEX CONCURRENTLY can't run inside a transaction.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Run the migrations.
     *
     * This index serves queries filtering on `store` and `pseudonymized` and sorted by `stored`,
     * such as the pseudonymization job. Without it, PostgreSQL may walk the `stored` index
     * and read the whole table before finding statements that are not pseudonymized yet.
     *
     * @return void
     */
    public function up()
    {
        $driver = config('database.connections.statements.driver');

        if ($driver == 'mysql') {
            Schema::connection($this->connection)->table('xapi_statements', function (Blueprint $table) {
                $table->index(['store', 'pseudonymized', 'stored']);
            });
        }

        // TimescaleDB does not support CREATE INDEX CONCURRENTLY on hypertables.
        if ($driver == 'pgsql') {
            $concurrently = config('database.connections.statements.timeseries') ? '' : 'CONCURRENTLY';
            DB::connection($this->connection)->statement("CREATE INDEX $concurrently IF NOT EXISTS xapi_statements_store_pseudonymized_stored_index ON xapi_statements (store, pseudonymized, stored);");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $driver = config('database.connections.statements.driver');

        if ($driver == 'mysql') {
            Schema::connection($this->connection)->table('xapi_statements', function (Blueprint $table) {
                $table->dropIndex(['store', 'pseudonymized', 'stored']);
            });
        }

        if ($driver == 'pgsql') {
            DB::connection($this->connection)->statement('DROP INDEX IF EXISTS xapi_statements_store_pseudonymized_stored_index;');
        }
    }
};
