<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Portable JSON full-database backup/restore (petroflow pattern). */
class DatabaseBackup
{
    public static function tables(): array
    {
        $schema = DB::connection()->getDatabaseName();
        $names = collect(Schema::getTables())
            ->map(fn($t)=>is_array($t)?($t['name']??null):($t->name??null))
            ->filter()
            ->filter(function($name) use($schema){
                // Schema::getTables() can list other schemas on shared MySQL;
                // keep only tables that exist in the current connection.
                return Schema::hasTable($name);
            })
            ->reject(fn($n)=>in_array($n,['migrations','cache','cache_locks','sessions','jobs','job_batches','failed_jobs','password_reset_tokens']))
            ->values()->all();
        sort($names);
        return $names;
    }
    public static function export(): array
    {
        $data=['app'=>'FreshHarvest','version'=>1,'created_at'=>now()->toIso8601String(),'tables'=>[]];
        foreach(self::tables() as $table){
            $data['tables'][$table]=DB::table($table)->get()->map(fn($r)=>(array)$r)->all();
        }
        return $data;
    }
    public static function restore(array $data): void
    {
        if(($data['app']??null)!=='FreshHarvest' || !isset($data['tables']) || !is_array($data['tables'])){
            throw new \InvalidArgumentException('This is not a FreshHarvest backup file.');
        }
        $order=['settings','users','roles','permissions','model_has_roles','model_has_permissions','role_has_permissions',
            'categories','products','suppliers','customers','employees','expense_categories','purchases','purchase_items',
            'purchase_batches','sales','sale_items','expenses','payments','stock_movements','wastages','attendances',
            'salary_payments','cash_reconciliations','activity_logs'];
        $tables=self::tables();
        usort($tables,fn($a,$b)=>(array_search($a,$order)===false?99:array_search($a,$order))<=>(array_search($b,$order)===false?99:array_search($b,$order)));
        Schema::disableForeignKeyConstraints();
        try{
        DB::transaction(function() use($data,$tables){
            try{
                foreach(array_reverse($tables) as $table){
                    if(array_key_exists($table,$data['tables'])) DB::table($table)->delete();
                }
                foreach($tables as $table){
                    foreach($data['tables'][$table]??[] as $row){
                        $row=array_intersect_key((array)$row,array_flip(Schema::getColumnListing($table)));
                        if($row) DB::table($table)->insert($row);
                    }
                }
            } finally { }
        });
        } finally { Schema::enableForeignKeyConstraints(); }
    }
}
