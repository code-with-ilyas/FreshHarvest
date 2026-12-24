<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search',''));
        $logs = ActivityLog::with('user')
            ->when($search!=='', fn($q)=>$q->where(fn($w)=>$w->where('action','like',"%{$search}%")
                ->orWhere('description','like',"%{$search}%")
                ->orWhereHas('user',fn($u)=>$u->where('name','like',"%{$search}%"))))
            ->latest('id')->paginate(100)->withQueryString();
        if ($request->ajax()) return response()->json(['html'=>view('admin.activity._table',compact('logs'))->render()]);
        return view('admin.activity.index',compact('logs','search'));
    }
}
