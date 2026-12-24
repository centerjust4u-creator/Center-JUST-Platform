<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\BackupLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** A copy of the database, for the owner's own computer. It holds everything, so only the owner gets it, after typing the password again. */
class BackupController extends Controller
{
    public function __invoke(Request $request, BackupLog $backup): BinaryFileResponse
    {
        abort_unless($request->user()->hasRole(Role::SuperAdministrator), 403);
        abort_unless($backup->exists(), 404);
        AuditLog::record('backup-downloaded', null, ['file_name' => $backup->file_name]);

        return response()->download($backup->path(), headers: ['Content-Type' => 'application/gzip', 'Cache-Control' => 'private, no-store']);
    }
}
