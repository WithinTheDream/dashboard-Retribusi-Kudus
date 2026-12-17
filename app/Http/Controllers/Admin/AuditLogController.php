<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('audit.view'), 403);

        $module = $request->query('module');
        $query = AuditLog::with('user')->latest();

        if (! empty($module)) {
            $query->where('module', $module);
        }

        $logs = $query->paginate(20)->withQueryString();
        $modules = AuditLog::select('module')->distinct()->whereNotNull('module')->pluck('module');

        return view('admin.audit-logs.index', compact('logs', 'modules', 'module'));
    }
}
