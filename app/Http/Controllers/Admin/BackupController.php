<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\DatabaseBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class BackupController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()?->hasRole('Super Admin'), 403);
        return view('admin.backup.index');
    }
    public function download(): StreamedResponse
    {
        abort_unless(request()->user()?->hasRole('Super Admin'), 403);
        ActivityLogger::log('backup.downloaded','Database backup downloaded.');
        $json=json_encode(DatabaseBackup::export(),JSON_PRETTY_PRINT);
        return response()->streamDownload(fn()=>print($json),
            'freshharvest-backup-'.now()->format('Ymd-His').'.json',['Content-Type'=>'application/json']);
    }
    public function restore(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('Super Admin'), 403);
        $request->validate([
            'backup_file'=>['required','file','max:51200'],
            'confirm'=>['required','in:RESTORE'],
            'password'=>['required','string'],
        ]);
        if(!Hash::check($request->input('password'),$request->user()->password)){
            return back()->with('error','Password is incorrect. Restore cancelled.');
        }
        $data=json_decode(file_get_contents($request->file('backup_file')->getRealPath()),true);
        if(!is_array($data)) return back()->with('error','Backup file could not be read.');
        // Safety backup first, kept on the server.
        $dir=storage_path('app/backups'); if(!is_dir($dir)) mkdir($dir,0755,true);
        file_put_contents($dir.'/safety-'.now()->format('Ymd-His').'.json',json_encode(DatabaseBackup::export()));
        try{ DatabaseBackup::restore($data); }
        catch(\Throwable $e){ return back()->with('error','Restore failed: '.$e->getMessage()); }
        ActivityLogger::log('backup.restored','Database restored from backup.');
        return back()->with('success','Database restored from backup. A safety backup was saved on the server first.');
    }
}
