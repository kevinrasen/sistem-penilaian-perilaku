<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\EmployeeWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Audit Super Admin butir 1-3: akun admin hanya dikelola Super Admin, log perubahan akun yang rinci, dan Super Admin aktif terakhir. */
class AccountGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private WorkUnit $unit;

    private Department $department;

    private User $super;

    private User $admin;

    private User $otherAdmin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['opd_admin' => [0, 'Admin OPD'], 'kadis' => [1, 'Kadis'], 'kabid' => [2, 'Kabid'], 'staff' => [3, 'Staff'], 'super_admin' => [-1, 'Super Admin BKPSDM']] as $code => [$level, $name]) {
            Role::create(['code' => $code, 'name' => $name, 'level' => $level]);
        }
        $this->unit = WorkUnit::first();
        $this->department = Department::create(['name' => 'E-Government', 'code' => 'EGOV', 'work_unit_id' => $this->unit->id]);
        $this->super = $this->account('super_admin', null, null);
        $this->admin = $this->account('opd_admin', $this->unit, null);
        $this->otherAdmin = $this->account('opd_admin', $this->unit, null);
        $this->staff = $this->account('staff', $this->unit, $this->department);
    }

    private function account(string $role, ?WorkUnit $unit, ?Department $department): User
    {
        return User::factory()->create(['role_id' => Role::where('code', $role)->value('id'), 'work_unit_id' => $unit?->id, 'department_id' => $department?->id]);
    }

    private function payload(User $user, array $overrides = []): array
    {
        return [...['name' => $user->name, 'email' => $user->email, 'nip' => $user->nip, 'role_id' => $user->role_id, 'work_unit_id' => $user->work_unit_id,
            'department_id' => $user->department_id, 'is_active' => $user->is_active ? 1 : 0], ...$overrides];
    }

    private function role(string $code): int
    {
        return Role::where('code', $code)->value('id');
    }

    public function test_admin_opd_cannot_manage_admin_accounts_or_grant_the_admin_role(): void
    {
        $this->actingAs($this->admin);
        // Sesama Admin OPD dan akun admin sendiri: tidak bisa dibuka, diubah, atau diatur ulang kata sandinya.
        foreach ([$this->otherAdmin, $this->admin] as $target) {
            $this->get(route('admin.employees.edit', $target))->assertForbidden();
            $this->put(route('admin.employees.update', $target), $this->payload($target, ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']))->assertForbidden();
        }
        $this->assertTrue(Hash::check('password', $this->otherAdmin->fresh()->password));
        // Tidak bisa membuat Admin OPD baru atau menaikkan staf menjadi Admin OPD.
        $this->post(route('admin.employees.store'), ['name' => 'Admin Baru', 'email' => 'admin.baru@example.com', 'role_id' => $this->role('opd_admin'), 'is_active' => 1,
            'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'admin.baru@example.com']);
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff, ['role_id' => $this->role('opd_admin'), 'department_id' => null]))->assertForbidden();
        $this->assertSame('staff', $this->staff->fresh()->role->code);
        // Pilihan peran di formulir tidak memuat Admin OPD dan Super Admin; daftar pegawai tidak menampilkan tombol Edit untuk akun admin.
        $this->get(route('admin.employees.create'))->assertOk()->assertDontSee('data-code="opd_admin"', false)->assertDontSee('data-code="super_admin"', false)->assertSee('data-code="staff"', false);
        $this->get(route('admin.employees.index'))->assertOk()
            ->assertSee(route('admin.employees.edit', $this->staff))->assertDontSee(route('admin.employees.edit', $this->otherAdmin))->assertSee('Dikelola Super Admin');
        // Pegawai biasa tetap dikelola Admin OPD.
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff, ['name' => 'Nama Staf Baru']))->assertSessionHasNoErrors();
        $this->assertSame('Nama Staf Baru', $this->staff->fresh()->name);
    }

    public function test_super_admin_still_manages_admin_accounts(): void
    {
        $this->actingAs($this->super);
        $this->get(route('admin.employees.edit', $this->admin))->assertOk();
        $this->put(route('admin.employees.update', $this->admin), $this->payload($this->admin, ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-123', $this->admin->fresh()->password));
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff, ['role_id' => $this->role('opd_admin'), 'department_id' => null]))->assertSessionHasNoErrors();
        $this->assertSame('opd_admin', $this->staff->fresh()->role->code);
        $this->get(route('admin.employees.create'))->assertOk()->assertSee('data-code="opd_admin"', false);
    }

    public function test_sensitive_account_changes_are_logged_separately_with_before_and_after(): void
    {
        $this->actingAs($this->super);
        $kabidDepartment = $this->department;
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff, ['role_id' => $this->role('kabid'), 'department_id' => $kabidDepartment->id]))->assertSessionHasNoErrors();
        $log = ActivityLog::where('action', 'role_changed')->sole();
        $this->assertSame(['role' => ['from' => 'Staff', 'to' => 'Kabid']], $log->diff);
        $this->assertSame('Mengubah peran '.$this->staff->name.': Staff → Kabid', $log->description);
        $this->assertSame($this->staff->id, $log->subject_id);

        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff->fresh(), ['password' => 'new-password-123', 'password_confirmation' => 'new-password-123']))->assertSessionHasNoErrors();
        $reset = ActivityLog::where('action', 'password_reset')->sole();
        $this->assertNull($reset->diff);
        $this->assertStringNotContainsString('new-password-123', json_encode(ActivityLog::all()->toArray()));

        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff->fresh(), ['is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(['is_active' => ['from' => 'Aktif', 'to' => 'Nonaktif']], ActivityLog::where('action', 'deactivated')->sole()->diff);
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff->fresh(), ['is_active' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(1, ActivityLog::where('action', 'activated')->count());

        $oldName = $this->staff->fresh()->name;
        $this->put(route('admin.employees.update', $this->staff), $this->payload($this->staff->fresh(), ['name' => 'Nama Diperbarui']))->assertSessionHasNoErrors();
        $this->assertSame(['name' => ['from' => $oldName, 'to' => 'Nama Diperbarui']], ActivityLog::where('action', 'updated')->latest('id')->first()->diff);

        $this->post(route('admin.employees.store'), ['name' => 'Pegawai Baru', 'email' => 'baru@example.com', 'role_id' => $this->role('staff'), 'work_unit_id' => $this->unit->id,
            'department_id' => $this->department->id, 'is_active' => 1, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])->assertSessionHasNoErrors();
        $created = ActivityLog::where('action', 'created')->sole();
        $this->assertSame('Staff', $created->diff['role']['to']);
        $this->assertArrayNotHasKey('password', $created->diff);

        // Ringkasan perubahan terbaca di halaman Log Aktivitas.
        $this->get(route('admin.activity'))->assertOk()->assertSee('Peran: Staff → Kabid')->assertSee('Status: Aktif → Nonaktif');
    }

    public function test_the_last_active_super_admin_cannot_be_deactivated_or_demoted(): void
    {
        $second = $this->account('super_admin', null, null);
        $this->actingAs($this->super);
        // Dua Super Admin aktif: salah satunya boleh dinonaktifkan oleh yang lain.
        $this->put(route('admin.employees.update', $second), $this->payload($second, ['is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertFalse($second->fresh()->is_active);
        $this->put(route('admin.employees.update', $second), $this->payload($second->fresh(), ['is_active' => 1]))->assertSessionHasNoErrors();

        // Simulasi dua Super Admin yang saling menonaktifkan bersamaan: perubahan pertama sudah tersimpan,
        // sehingga perubahan kedua akan menghapus Super Admin aktif terakhir dan harus ditolak.
        User::whereKey($this->super->id)->update(['is_active' => false]);
        $writer = app(EmployeeWriter::class);
        foreach ([['is_active' => 0], ['role_id' => $this->role('opd_admin'), 'work_unit_id' => $this->unit->id]] as $change) {
            try {
                $writer->save($second->fresh(), $this->payload($second->fresh(), $change));
                $this->fail('Super Admin aktif terakhir seharusnya tidak dapat dinonaktifkan atau diturunkan.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('is_active', $e->errors());
            }
        }
        $this->assertTrue($second->fresh()->is_active);
        $this->assertTrue($second->fresh()->isSuperAdmin());
    }
}
