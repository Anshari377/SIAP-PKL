<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Division;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        Application::syncCompletedApplications();

        $this->flashApplicationDecision($request);

        $pengajuanAktif = Application::with(['division.agency', 'position'])
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'accepted', 'revision', 'completed'])
            ->latest()
            ->first();

        return Inertia::render('Home', [
            'activeNav' => 'home',
            'stats' => [
                'lowongan_tersedia' => Division::whereHas('agency')->count(),
                'pendaftaran' => Application::where('user_id', $userId)->count(),
                'menunggu_verifikasi' => Application::where('user_id', $userId)
                    ->whereIn('status', ['pending', 'revision'])->count(),
                'diterima' => Application::where('user_id', $userId)->active()->count(),
            ],
            'pendaftaranAktif' => $pengajuanAktif ? [
                'id' => $pengajuanAktif->id,
                'judul' => $pengajuanAktif->position?->nama ?? $pengajuanAktif->division?->nama ?? 'Pengajuan PKL',
                'instansi' => $pengajuanAktif->division?->agency?->name ?? '-',
                'tanggal' => $pengajuanAktif->created_at?->toISOString(),
                'created_at' => $pengajuanAktif->created_at?->toISOString(),
                'updated_at' => $pengajuanAktif->updated_at?->toISOString(),
                'start_date' => $pengajuanAktif->start_date?->toDateString(),
                'end_date' => $pengajuanAktif->end_date?->toDateString(),
                'status' => $pengajuanAktif->status,
            ] : null,
            'pengumuman' => [],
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
