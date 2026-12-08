<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    private const SKIP_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    public function download()
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();

        $tables = collect(DB::select('SHOW TABLES'))
            ->map(fn ($row) => array_values((array) $row)[0] ?? null)
            ->filter(fn ($table) => is_string($table) && ! in_array($table, self::SKIP_TABLES, true))
            ->values()
            ->all();

        $filename = 'arwa-plus-db-'.now()->format('Y-m-d-His').'.sql';

        return response()->streamDownload(function () use ($pdo, $tables) {
            echo '-- ARWA PLUS database backup'."\n";
            echo '-- Generated: '.now()->toDateTimeString()."\n";
            echo "SET FOREIGN_KEY_CHECKS=0;\n";
            echo "SET NAMES utf8mb4;\n\n";

            foreach ($tables as $table) {
                $create = DB::select('SHOW CREATE TABLE `'.$table.'`')[0] ?? null;
                $createSql = $create ? (array) $create : [];
                $statement = $createSql['Create Table'] ?? null;

                echo '-- Table: '.$table."\n";
                echo 'DROP TABLE IF EXISTS `'.$table."`;\n";
                if ($statement) {
                    echo $statement.";\n";
                }

                $columns = [];
                $columnRows = DB::select('SHOW COLUMNS FROM `'.$table.'`');
                foreach ($columnRows as $columnRow) {
                    $columns[] = ((array) $columnRow)['Field'];
                }

                if (! $columns) {
                    echo "\n";
                    continue;
                }

                $columnList = '`'.implode('`, `', $columns).'`';
                $statement = $pdo->query('SELECT '.$columnList.' FROM `'.$table.'`');

                while ($row = $statement->fetch(\PDO::FETCH_ASSOC)) {
                    $values = array_map(function ($value) use ($pdo) {
                        return $value === null ? 'NULL' : $pdo->quote((string) $value);
                    }, $row);

                    echo 'INSERT INTO `'.$table.'` ('.$columnList.') VALUES ('.implode(', ', $values).");\n";
                }

                echo "\n";
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }
}
