<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'audit');

        $auditQuery = AuditLog::with('user:id,username,full_name')->latest('created_at');
        if ($module = $request->input('module')) {
            $auditQuery->where('module', $module);
        }
        if ($search = trim((string) $request->input('search'))) {
            $auditQuery->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            });
        }

        $loginQuery = LoginLog::with('user:id,username,full_name')->latest('logged_at');
        if ($status = $request->input('login_status')) {
            $loginQuery->where('status', $status);
        }

        $auditLogs = $auditQuery->paginate(20, ['*'], 'audit_page')->withQueryString();
        $loginLogs = $loginQuery->paginate(20, ['*'], 'login_page')->withQueryString();
        $modules = AuditLog::select('module')->distinct()->pluck('module');

        return view('admin.audit.index', compact('tab', 'auditLogs', 'loginLogs', 'modules'));
    }
}
