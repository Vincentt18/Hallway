<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\DataExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Settings > Download your data. Asks for the password first (password.confirm). */
class DataExportController extends Controller
{
    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! DataExport::available()) {
            return redirect()->to(route('profile.edit').'#your-data')
                ->with('error', "Downloads aren't available on this server yet. Ask a school administrator.");
        }

        try {
            $path = (new DataExport($request->user()))->build();
        } catch (Throwable $e) {
            report($e);

            return redirect()->to(route('profile.edit').'#your-data')
                ->with('error', "Your download couldn't be made. Please try again later.");
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'downloaded_own_data',
            'subject_type' => $request->user()::class,
            'subject_id' => $request->user()->id,
        ]);

        return response()->download($path, 'hallway-data-'.now()->format('Y-m-d').'.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store',
        ])->deleteFileAfterSend();
    }
}
