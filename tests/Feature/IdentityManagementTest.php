<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentityManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $staff;
    private WorkUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->unit = WorkUnit::firstOrFail();
        $superRole = Role::create(['code' => 'super_admin', 'name' => 'BKPSDM', 'level' => -1]);
        $staffRole = Role::create(['code' => 'staff', 'name' => 'Staff', 'level' => 3]);
        $department = Department::create(['name' => 'Bidang Uji', 'code' => 'UJI', 'work_unit_id' => $this->unit->id]);
        $this->super = User::factory()->create(['role_id' => $superRole->id, 'work_unit_id' => null, 'department_id' => null]);
        $this->staff = User::factory()->create(['role_id' => $staffRole->id, 'work_unit_id' => $this->unit->id, 'department_id' => $department->id]);
    }

    private function employeeData(): array
    {
        return $this->staff->only(['name', 'email', 'nip', 'role_id', 'work_unit_id', 'department_id', 'is_active']);
    }

    private function unitData(): array
    {
        return $this->unit->only(['name', 'code', 'is_active']);
    }

    public function test_super_admin_can_upload_replace_and_remove_employee_photo(): void
    {
        $this->actingAs($this->super)->get(route('admin.employees.edit', $this->staff))->assertOk()->assertSee('multipart/form-data')->assertSee('Foto Pegawai');
        $this->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'photo' => UploadedFile::fake()->image('first.png')])->assertSessionHasNoErrors();
        $first = $this->staff->fresh()->photo_path;
        Storage::disk('local')->assertExists($first);
        $this->get(route('profile.photo', $this->staff))->assertOk();
        $this->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'photo' => UploadedFile::fake()->image('second.jpg')])->assertSessionHasNoErrors();
        $second = $this->staff->fresh()->photo_path;
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'remove_photo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($this->staff->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_opd_photo_and_institution_code_preserve_existing_import_code_and_access_scope(): void
    {
        $code = $this->unit->code;
        $this->actingAs($this->super)->put(route('admin.units.update', $this->unit), [...$this->unitData(), 'institution_code' => 'DEMO-OPD-0001', 'photo' => UploadedFile::fake()->image('opd.png')])->assertSessionHasNoErrors();
        $first = $this->unit->fresh()->logo_path;
        $this->assertSame($code, $this->unit->fresh()->code);
        $this->assertSame('DEMO-OPD-0001', $this->unit->fresh()->institution_code);
        Storage::disk('local')->assertExists($first);
        $this->get(route('admin.units.index'))->assertOk()->assertSee('DEMO-OPD-0001')->assertSee(route('organization.logo', $this->unit), false);
        $this->put(route('admin.units.update', $this->unit), $this->unitData())->assertSessionHasNoErrors();
        $this->assertSame('DEMO-OPD-0001', $this->unit->fresh()->institution_code);
        $this->assertSame($first, $this->unit->fresh()->logo_path);
        $this->put(route('admin.units.update', $this->unit), [...$this->unitData(), 'photo' => UploadedFile::fake()->image('opd-new.jpg')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($first);
        $second = $this->unit->fresh()->logo_path;
        $this->actingAs($this->staff)->get(route('organization.logo', $this->unit))->assertOk();
        $other = WorkUnit::create(['code' => 'OTHER', 'name' => 'Other OPD', 'is_active' => true]);
        $this->get(route('organization.logo', $other))->assertForbidden();
        $this->put(route('admin.units.update', $this->unit), [...$this->unitData(), 'remove_photo' => 1])->assertForbidden();
        $this->actingAs($this->super)->put(route('admin.units.update', $this->unit), [...$this->unitData(), 'remove_photo' => 1])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second);
        $this->assertNull($this->unit->fresh()->logo_path);
    }

    public function test_invalid_uploads_duplicate_codes_and_failed_employee_changes_leave_no_files(): void
    {
        $this->actingAs($this->super);
        foreach ([UploadedFile::fake()->createWithContent('fake.png', '<?php echo 1;'), UploadedFile::fake()->image('large.jpg')->size(2049), UploadedFile::fake()->image('wide.png', 4097, 1)] as $file) {
            $this->putJson(route('admin.units.update', $this->unit), [...$this->unitData(), 'photo' => $file])->assertUnprocessable()->assertJsonValidationErrors('photo');
        }
        $this->putJson(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'photo' => UploadedFile::fake()->createWithContent('vector.svg', '<svg></svg>')])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $other = WorkUnit::create(['code' => 'OTHER', 'institution_code' => 'UNIQUE', 'name' => 'Other OPD', 'is_active' => true]);
        $this->putJson(route('admin.units.update', $this->unit), [...$this->unitData(), 'institution_code' => $other->institution_code])->assertUnprocessable()->assertJsonValidationErrors('institution_code');
        $this->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'work_unit_id' => $other->id, 'photo' => UploadedFile::fake()->image('valid.jpg')])->assertSessionHasErrors('department_id');
        $this->assertNull($this->staff->fresh()->photo_path);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_creation_with_photo_and_local_admin_is_limited_to_own_unit(): void
    {
        $this->actingAs($this->super)->post(route('admin.employees.store'), [...$this->employeeData(), 'email' => 'new@example.test', 'password' => 'password123', 'password_confirmation' => 'password123', 'photo' => UploadedFile::fake()->image('employee.png')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists(User::where('email', 'new@example.test')->firstOrFail()->photo_path);
        $this->post(route('admin.units.store'), ['code' => 'NEW', 'institution_code' => 'DEMO-OPD-0002', 'name' => 'New OPD', 'is_active' => true, 'photo' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists(WorkUnit::where('code', 'NEW')->firstOrFail()->logo_path);
        $role = Role::create(['code' => 'opd_admin', 'name' => 'Admin OPD', 'level' => 0]);
        $admin = User::factory()->create(['role_id' => $role->id, 'work_unit_id' => $this->unit->id]);
        $this->actingAs($admin)->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'photo' => UploadedFile::fake()->image('own.jpg')])->assertSessionHasNoErrors();
        $outsider = User::factory()->create(['role_id' => $role->id, 'work_unit_id' => WorkUnit::where('code', 'NEW')->value('id')]);
        $this->actingAs($outsider)->put(route('admin.employees.update', $this->staff), [...$this->employeeData(), 'photo' => UploadedFile::fake()->image('blocked.jpg')])->assertForbidden();
        $this->put(route('admin.units.update', $this->unit), [...$this->unitData(), 'photo' => UploadedFile::fake()->image('blocked.jpg')])->assertForbidden();
    }

    public function test_dummy_identity_command_is_idempotent_preserves_existing_values_and_has_dry_run(): void
    {
        $existing = User::factory()->create(['role_id' => $this->staff->role_id, 'work_unit_id' => $this->unit->id, 'nip' => '198001012010011001']);
        $other = WorkUnit::create(['code' => 'OTHER', 'institution_code' => 'OFFICIAL-01', 'name' => 'Other OPD', 'is_active' => true]);
        $this->artisan('demo:fill-identities', ['--dry-run' => true])->assertSuccessful();
        $this->assertNull($this->staff->fresh()->nip);
        $this->assertNull($this->unit->fresh()->institution_code);
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->artisan('demo:fill-identities')->assertSuccessful();
        $nip = $this->staff->fresh()->nip;
        $this->assertMatchesRegularExpression('/^00000000[0-9]{10}$/', $nip);
        $this->assertSame('198001012010011001', $existing->fresh()->nip);
        $this->assertSame('OFFICIAL-01', $other->fresh()->institution_code);
        $this->assertNull($this->super->fresh()->nip);
        $this->assertStringStartsWith('DEMO-OPD-', $this->unit->fresh()->institution_code);
        $this->assertCount(1, Storage::disk('local')->files('demo-identities'));
        $this->artisan('demo:fill-identities')->assertSuccessful();
        $this->assertSame($nip, $this->staff->fresh()->nip);
        $this->assertCount(1, Storage::disk('local')->files('demo-identities'));
    }
}
