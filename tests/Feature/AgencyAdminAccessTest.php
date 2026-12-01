<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AgencyAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_agency_admin_gets_404_on_student_and_super_admin_pages_but_can_view_public_pages(): void
    {
        $admin = $this->createAgencyAdmin();

        foreach (['/pengajuan', '/riwayat', route('superadmin.dashboard')] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertNotFound()
                ->assertInertia(fn (Assert $page) => $page->component('Errors/404'));
        }

        $this->actingAs($admin)
            ->get(route('katalog.index'))
            ->assertOk();
    }

    public function test_agency_admin_cannot_check_availability_for_another_agencys_division(): void
    {
        $admin = $this->createAgencyAdmin();
        $otherAgency = Agency::create([
            'name' => 'Instansi Lain',
            'type' => 'government',
        ]);
        $division = Division::create([
            'agency_id' => $otherAgency->id,
            'slug' => 'bidang-instansi-lain',
            'nama' => 'Bidang Instansi Lain',
            'kategori' => 'Umum',
            'instansi' => $otherAgency->name,
            'deskripsi' => 'Bidang untuk pengujian.',
            'quota' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.peserta.walk-in.check-availability', [
                'division_id' => $division->id,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
            ]))
            ->assertNotFound();
    }

    public function test_admin_divisions_are_limited_to_the_users_agency(): void
    {
        $admin = $this->createAgencyAdmin();
        $ownDivision = $this->createDivision($admin->agency_id, 'Bidang Diskominfo');
        $otherAgency = Agency::create([
            'name' => 'Instansi Lain',
            'type' => 'government',
        ]);
        $this->createDivision($otherAgency->id, 'Bidang Instansi Lain');

        $this->actingAs($admin)
            ->get(route('admin.bidang.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Bidang/Index')
                ->has('divisions', 1)
                ->where('divisions.0.id', $ownDivision->id));
    }

    private function createDivision(int $agencyId, string $name): Division
    {
        return Division::create([
            'agency_id' => $agencyId,
            'slug' => str()->slug($name),
            'nama' => $name,
            'kategori' => 'Umum',
            'instansi' => 'Test',
            'deskripsi' => 'Bidang untuk pengujian.',
            'quota' => 3,
        ]);
    }

    private function createAgencyAdmin(): User
    {
        Role::findOrCreate('agency_admin', 'web');

        $agency = Agency::create([
            'name' => 'Dinas Komunikasi dan Informatika Kota Samarinda',
            'nama_singkat' => 'Diskominfo Samarinda',
            'slug' => 'diskominfo-kaltim',
            'type' => 'government',
        ]);

        $admin = User::create([
            'name' => 'Admin Diskominfo',
            'email' => 'admin@diskominfo.test',
            'password' => 'secret',
            'agency_id' => $agency->id,
        ]);
        $admin->assignRole('agency_admin');

        return $admin;
    }
}
