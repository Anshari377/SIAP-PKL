<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        Application::syncCompletedApplications();

        $this->flashApplicationDecision($request);

        $riwayat = Application::with(['division', 'position'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(function (Application $item) {
                return [
                    'id' => $item->id,
                    'status' => $item->status,
                    'start_date' => $item->start_date?->toDateString(),
                    'end_date' => $item->end_date?->toDateString(),
                    'created_at' => $item->created_at,
                    'bidang' => $item->division?->nama ?? 'Data tidak tersedia',
                    'posisi' => $item->position?->nama ?? $item->division?->nama ?? 'Peserta PKL',
                    'instansi' => $item->division?->instansi ?? 'Data tidak tersedia',
                    'catatan_revisi' => $item->catatan_revisi,
                    'document_path' => $item->document_path,
                    'surat_balasan_url' => $item->surat_balasan_url,
                ];
            });

        return Inertia::render('Riwayat/Index', [
            'activeNav' => 'riwayat',
            'riwayat' => $riwayat,
        ]);
    }

    private function flashApplicationDecision(Request $request): void
    {
        $application = Application::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['accepted', 'rejected'])
            ->latest('updated_at')
            ->first();

        if (! $application) {
            return;
        }

        $key = $application->id.':'.$application->status.':'.optional($application->updated_at)->timestamp;

        if ($request->session()->get('last_application_decision_notified') === $key) {
            return;
        }

        $request->session()->put('last_application_decision_notified', $key);

        $request->session()->now(
            $application->status === 'accepted' ? 'success' : 'error',
            $application->status === 'accepted' ? 'Pengajuan Anda diterima.' : 'Pengajuan Anda ditolak.'
        );
    }
}
