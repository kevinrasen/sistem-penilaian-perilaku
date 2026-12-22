<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Admin', 'Kadis', 'Kabid', 'Pegawai'] as $level => $name) {
            Role::create(['level' => $level, 'name' => $name, 'code' => ['opd_admin', 'kadis', 'kabid', 'staff'][$level]]);
        }
        Role::create(['level' => -1, 'name' => 'Super Admin', 'code' => 'super_admin']);
        Department::create(['name' => 'Bidang A']);
        Department::create(['name' => 'Bidang B']);
        Storage::fake('local');
    }

    private function employee(int $level = 3, int $department = 1): User
    {
        return User::factory()->create(['role_id' => Role::where('level', $level)->value('id'), 'department_id' => $department]);
    }

    public function test_guests_cannot_read_or_update_profiles_or_read_logo(): void
    {
        $user = $this->employee();
        foreach (['profile.edit', 'organization.logo'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->get(route('profile.show', $user))->assertRedirect(route('login'));
        $this->get(route('profile.photo', $user))->assertRedirect(route('login'));
        $this->patch(route('profile.update'))->assertRedirect(route('login'));
        $this->patch(route('profile.account'))->assertRedirect(route('login'));
    }

    public function test_profile_edits_only_owned_personal_fields_and_ignores_removed_bio(): void
    {
        $user = $this->employee();
        $other = $this->employee();
        $this->actingAs($user)->patch(route('profile.update'), [
            'nickname' => 'Kevin', 'phone' => '+62 812-3456-7890', 'bio' => '<script>alert(1)</script>',
            'id' => $other->id, 'name' => 'Changed', 'email' => 'changed@example.com', 'password' => 'changed-password', 'role_id' => 1, 'department_id' => 2,
        ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $saved = $user->fresh();
        $this->assertSame('Kevin', $saved->nickname);
        $this->assertSame('+62 812-3456-7890', $saved->phone);
        $this->assertSame($user->name, $saved->name);
        $this->assertSame($user->email, $saved->email);
        $this->assertSame($user->role_id, $saved->role_id);
        $this->assertSame(1, $saved->department_id);
        $this->assertTrue(Hash::check('password', $saved->password));
        $this->assertNull($other->fresh()->nickname);
        $this->get(route('profile.show', $user))->assertOk()->assertDontSee('Bio Singkat')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('profile.edit'))->assertOk()->assertSee($saved->email);
    }

    public function test_profile_and_photo_visibility_respects_assessment_permissions(): void
    {
        $owner = $this->employee();
        $peer = $this->employee();
        $outsider = $this->employee(3, 2);
        $this->actingAs($owner)->patch(route('profile.update'), ['photo' => UploadedFile::fake()->image('avatar.png')])->assertSessionHasNoErrors();
        $this->actingAs($peer)->get(route('profile.show', $owner))->assertOk()->assertDontSee($owner->email);
        $this->get(route('profile.photo', $owner))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($outsider)->get(route('profile.show', $owner))->assertForbidden();
        $this->get(route('profile.photo', $owner))->assertForbidden();
        $this->actingAs($this->employee(0))->get(route('profile.show', $owner))->assertOk();
        $this->get(route('profile.photo', $owner))->assertOk();
    }

    public function test_photo_replacement_and_removal_delete_only_the_old_photo(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->patch(route('profile.update'), ['photo' => UploadedFile::fake()->image('first.png')])->assertSessionHasNoErrors();
        $first = $user->fresh()->photo_path;
        Storage::disk('local')->assertExists($first);
        $this->patch(route('profile.update'), ['photo' => UploadedFile::fake()->image('second.jpg')])->assertSessionHasNoErrors();
        $second = $user->fresh()->photo_path;
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->patch(route('profile.update'), ['remove_photo' => 1])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
        $this->get(route('profile.photo', $user))->assertNotFound();
    }

    public function test_invalid_profile_data_and_disguised_or_large_uploads_are_rejected(): void
    {
        $user = $this->employee();
        $this->actingAs($user)->patchJson(route('profile.update'), ['nickname' => str_repeat('x', 61), 'bio' => str_repeat('x', 501), 'phone' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['nickname', 'phone']);
        foreach ([UploadedFile::fake()->createWithContent('script.png', '<?php echo 1;'), UploadedFile::fake()->image('large.jpg')->size(2049), UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')] as $file) {
            $this->patchJson(route('profile.update'), ['photo' => $file])->assertUnprocessable()->assertJsonValidationErrors('photo');
        }
        $this->assertNull($user->fresh()->photo_path);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_email_and_password_change_requires_current_password_and_preserves_other_accounts(): void
    {
        $user = $this->employee(-1);
        $other = $this->employee();
        $payload = ['email' => 'new@example.com', 'current_password' => 'wrong', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->actingAs($user)->patchJson(route('profile.account'), $payload)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);
        $payload['current_password'] = 'password';
        $this->patch(route('profile.account'), $payload + ['id' => $other->id])->assertSessionHasNoErrors()->assertRedirect(route('profile.edit'));
        $saved = $user->fresh();
        $this->assertSame('new@example.com', $saved->email);
        $this->assertNull($saved->email_verified_at);
        $this->assertTrue(Hash::check('new-password-123', $saved->password));
        $this->assertFalse(Hash::check('password', $saved->password));
        $this->assertSame($other->email, $other->fresh()->email);
        $this->assertTrue(Hash::check('password', $other->fresh()->password));
        $this->post(route('logout'));
        $this->post('/login', ['email' => 'new@example.com', 'password' => 'new-password-123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($saved);
    }

    public function test_duplicate_email_and_unconfirmed_password_are_rejected_and_email_only_change_keeps_password(): void
    {
        $user = $this->employee(-1);
        $other = $this->employee();
        $this->actingAs($user)->patchJson(route('profile.account'), ['email' => $other->email, 'current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'different'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->patch(route('profile.account'), ['email' => 'new@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_only_super_admin_can_change_their_own_password_but_everyone_can_change_email(): void
    {
        foreach ([3, 2, 1, 0] as $level) {
            $user = $this->employee($level);
            $contact = $level === 0 ? 'Super Admin' : 'Admin';
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()
                ->assertDontSee('name="password"', false)->assertSee("Hubungi {$contact} bila perlu mengganti kata sandi.");
            $this->patchJson(route('profile.account'), ['email' => $user->email, 'current_password' => 'password', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'])
                ->assertUnprocessable()->assertJsonValidationErrors('password');
            $this->assertTrue(Hash::check('password', $user->fresh()->password));
            $this->patch(route('profile.account'), ['email' => "baru{$level}@example.com", 'current_password' => 'password'])->assertSessionHasNoErrors();
            $this->assertSame("baru{$level}@example.com", $user->fresh()->email);
        }
        $superAdmin = $this->employee(-1);
        $this->actingAs($superAdmin)->get(route('profile.edit'))->assertSee('name="password"', false);
    }

    public function test_saved_logo_remains_visible_and_cannot_be_changed_from_the_website(): void
    {
        $path = 'organization/logo.png';
        Storage::disk('local')->put($path, UploadedFile::fake()->image('logo.png')->get());
        $identity = OrganizationSetting::create(['logo_path' => $path]);
        WorkUnit::first()->forceFill(['logo_path' => $path])->save();
        $user = $this->employee();
        foreach ([$this->employee(0), $user] as $viewer) {
            $this->actingAs($viewer)->get(route('dashboard'))->assertOk()
                ->assertSee('Logo DISKOMINFOSTANDI Kota Bekasi')
                ->assertDontSee('Identitas Instansi')->assertDontSee('Ubah logo instansi');
            $this->get(route('organization.logo'))->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get('/admin/identity')->assertNotFound();
            $this->post('/admin/identity', ['remove_logo' => 1])->assertNotFound();
            $this->post('/admin/identity', ['logo' => UploadedFile::fake()->image('replacement.png')])->assertNotFound();
        }
        $this->assertSame($path, $identity->fresh()->logo_path);
        Storage::disk('local')->assertExists($path);
    }
}
