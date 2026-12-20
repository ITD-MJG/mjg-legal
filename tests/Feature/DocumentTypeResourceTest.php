<?php

namespace Tests\Feature;

use App\Livewire\Documents\Types\Create;
use App\Livewire\Documents\Types\Edit;
use App\Livewire\Documents\Types\Index;
use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;
use App\Support\PermissionPayload;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentTypeResourceTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function user(string $role = 'admin', array $overrides = []): User
    {
        self::$seq++;
        $user = User::create(array_merge([
            'nama_lengkap' => 'Document Type User '.self::$seq,
            'kode_singkatan' => 'DT'.self::$seq,
            'email' => 'doctype'.self::$seq.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'allowed_departments' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    private function agreement(User $creator, string $docType): Agreement
    {
        self::$seq++;

        return Agreement::create([
            'doc_type' => $docType,
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 800 + self::$seq,
            'department' => 'MHO',
            'document_number' => 'DOCTYPE-DOC-'.self::$seq,
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => $creator->id,
            'created_by_code' => strtoupper($creator->kode_singkatan),
            'created_by_log' => strtoupper($creator->kode_singkatan).', 01 JAN 2026',
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $type = DocumentType::where('code', DocumentType::COOPERATION)->firstOrFail();

        $this->get('/documents/types')->assertRedirect(route('login'));
        $this->get('/documents/types/create')->assertRedirect(route('login'));
        $this->get('/documents/types/'.$type->uuid.'/edit')->assertRedirect(route('login'));
    }

    public function test_users_without_manage_permission_are_forbidden(): void
    {
        $user = $this->user('user');
        $type = DocumentType::where('code', DocumentType::COOPERATION)->firstOrFail();

        $this->actingAs($user)->get('/documents/types')->assertForbidden();
        $this->actingAs($user)->get('/documents/types/create')->assertForbidden();
        $this->actingAs($user)->get('/documents/types/'.$type->uuid.'/edit')->assertForbidden();
    }

    public function test_actions_require_manage_permission_even_when_called_directly(): void
    {
        $admin = $this->user('admin');
        $user = $this->user('user');
        $custom = DocumentType::create(['code' => 'ACTION_GUARD', 'title' => 'Action Guard', 'is_active' => true]);

        $this->actingAs($admin);
        $index = Livewire::test(Index::class);
        $create = Livewire::test(Create::class);
        $edit = Livewire::test(Edit::class, ['documentType' => $custom]);

        $this->actingAs($user);
        $index->call('delete', $custom->uuid)->assertForbidden();
        $create->set('code', 'BLOCKED')->set('title', 'Blocked')->call('save')->assertForbidden();
        $edit->set('title', 'Blocked')->call('save')->assertForbidden();

        $this->assertDatabaseHas('document_types', [
            'uuid' => $custom->uuid,
            'code' => 'ACTION_GUARD',
            'title' => 'Action Guard',
        ]);
        $this->assertDatabaseMissing('document_types', ['code' => 'BLOCKED']);
    }

    public function test_authorized_users_can_view_index_create_and_edit_pages(): void
    {
        $admin = $this->user('admin');
        $custom = DocumentType::create(['code' => 'CUSTOM_LICENSE', 'title' => 'Custom License', 'is_active' => true]);

        $this->actingAs($admin)->get('/documents/types')
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Document Types')
            ->assertSee('COOPERATION')
            ->assertSee('LOG OF COOPERATION AGREEMENT')
            ->assertSee('CUSTOM_LICENSE')
            ->assertSee('Custom License');

        $this->actingAs($admin)->get('/documents/types/create')
            ->assertOk()
            ->assertSeeLivewire(Create::class)
            ->assertSee('Add Document Type');

        $this->actingAs($admin)->get('/documents/types/'.$custom->uuid.'/edit')
            ->assertOk()
            ->assertSeeLivewire(Edit::class)
            ->assertSee('Edit Document Type')
            ->assertSee('CUSTOM_LICENSE')
            ->assertSee('Custom License');

        $superadmin = $this->user('superadmin');
        $this->actingAs($superadmin)->get('/documents/types')->assertOk();
    }

    public function test_static_document_type_routes_take_precedence_over_dynamic_document_routes(): void
    {
        $custom = DocumentType::create(['code' => 'ROUTE_ORDER', 'title' => 'Route Order', 'is_active' => true]);

        $indexRoute = Route::getRoutes()->match(Request::create('/documents/types', 'GET'));
        $createRoute = Route::getRoutes()->match(Request::create('/documents/types/create', 'GET'));
        $editRoute = Route::getRoutes()->match(Request::create('/documents/types/'.$custom->uuid.'/edit', 'GET'));

        $this->assertSame('documents.types.index', $indexRoute->getName());
        $this->assertSame('documents.types.create', $createRoute->getName());
        $this->assertSame('documents.types.edit', $editRoute->getName());

        $routeNames = array_keys(Route::getRoutes()->getRoutesByName());
        $this->assertLessThan(
            array_search('documents.show', $routeNames, true),
            array_search('documents.types.index', $routeNames, true)
        );
        $this->assertLessThan(
            array_search('documents.show', $routeNames, true),
            array_search('documents.types.create', $routeNames, true)
        );
        $this->assertLessThan(
            array_search('documents.show', $routeNames, true),
            array_search('documents.types.edit', $routeNames, true)
        );

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/documents/types')
            ->assertOk()
            ->assertSeeLivewire(Index::class);
    }

    public function test_create_normalizes_code_uppercase_and_trims_values(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(Create::class)
            ->set('code', '  custom_license  ')
            ->set('title', '  Custom License Document  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('documents.types.index'));

        $this->assertDatabaseHas('document_types', [
            'code' => 'CUSTOM_LICENSE',
            'title' => 'Custom License Document',
            'is_active' => true,
        ]);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('CUSTOM_LICENSE', (string) session('toasts.0.description'));
    }

    public function test_create_validates_required_fields_and_unique_uppercase_code(): void
    {
        $admin = $this->user('admin');

        Livewire::actingAs($admin)
            ->test(Create::class)
            ->set('code', '')
            ->set('title', '')
            ->call('save')
            ->assertHasErrors(['code' => 'required', 'title' => 'required']);

        Livewire::actingAs($admin)
            ->test(Create::class)
            ->set('code', ' cooperation ')
            ->set('title', 'Duplicate Cooperation')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);

        $this->assertSame(4, DocumentType::count());
    }

    public function test_create_rejects_code_with_invalid_characters(): void
    {
        $admin = $this->user('admin');

        foreach (['BAD CODE', 'BAD/CODE', 'BAD.CODE', 'BAD@CODE'] as $invalidCode) {
            Livewire::actingAs($admin)
                ->test(Create::class)
                ->set('code', $invalidCode)
                ->set('title', 'Invalid Code Type')
                ->call('save')
                ->assertHasErrors('code');
        }

        $this->assertDatabaseMissing('document_types', ['title' => 'Invalid Code Type']);
        $this->assertSame(4, DocumentType::count());
    }

    public function test_edit_updates_title_and_deactivates_custom_type_without_changing_code(): void
    {
        $admin = $this->user('admin');
        $custom = DocumentType::create(['code' => 'CUSTOM_LICENSE', 'title' => 'Custom License', 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(Edit::class, ['documentType' => $custom])
            ->set('title', '  Updated License  ')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('documents.types.index'));

        $custom->refresh();
        $this->assertSame('CUSTOM_LICENSE', $custom->code);
        $this->assertSame('Updated License', $custom->title);
        $this->assertFalse($custom->is_active);
        $this->assertSame('success', session('toasts.0.category'));

        Livewire::actingAs($admin)
            ->test(Edit::class, ['documentType' => $custom])
            ->set('title', '')
            ->call('save')
            ->assertHasErrors(['title' => 'required']);
    }

    public function test_edit_allows_title_change_on_system_types_but_blocks_deactivation(): void
    {
        $admin = $this->user('admin');
        $system = DocumentType::where('code', DocumentType::COOPERATION)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(Edit::class, ['documentType' => $system])
            ->set('is_active', false)
            ->call('save')
            ->assertRedirect(route('documents.types.edit', ['documentType' => $system]));

        $this->assertTrue($system->fresh()->is_active);
        $this->assertSame('error', session('toasts.0.category'));

        Livewire::actingAs($admin)
            ->test(Edit::class, ['documentType' => $system])
            ->set('title', 'Updated Cooperation Title')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('documents.types.index'));

        $system->refresh();
        $this->assertSame(DocumentType::COOPERATION, $system->code);
        $this->assertSame('Updated Cooperation Title', $system->title);
        $this->assertTrue($system->is_active);
    }

    public function test_referenced_custom_type_cannot_be_deactivated(): void
    {
        $admin = $this->user('admin');
        $custom = DocumentType::create(['code' => 'USED_TYPE', 'title' => 'Used Type', 'is_active' => true]);
        $this->agreement($admin, 'USED_TYPE');

        Livewire::actingAs($admin)
            ->test(Edit::class, ['documentType' => $custom])
            ->set('title', 'Still Used')
            ->set('is_active', false)
            ->call('save')
            ->assertRedirect(route('documents.types.edit', ['documentType' => $custom]));

        $custom->refresh();
        $this->assertTrue($custom->is_active);
        $this->assertSame('Used Type', $custom->title);
        $this->assertSame('error', session('toasts.0.category'));
    }

    public function test_delete_removes_unused_custom_type_and_flashes_success_toast(): void
    {
        $admin = $this->user('admin');
        $custom = DocumentType::create(['code' => 'UNUSED_TYPE', 'title' => 'Unused Type', 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('delete', $custom->uuid)
            ->assertRedirect(route('documents.types.index'));

        $this->assertDatabaseMissing('document_types', ['uuid' => $custom->uuid]);
        $this->assertSame('success', session('toasts.0.category'));
        $this->assertStringContainsString('UNUSED_TYPE', (string) session('toasts.0.description'));
    }

    public function test_delete_is_blocked_with_error_toast_when_type_is_referenced(): void
    {
        $admin = $this->user('admin');
        $custom = DocumentType::create(['code' => 'USED_TYPE', 'title' => 'Used Type', 'is_active' => true]);
        $this->agreement($admin, 'USED_TYPE');

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('delete', $custom->uuid)
            ->assertRedirect(route('documents.types.index'));

        $this->assertDatabaseHas('document_types', ['uuid' => $custom->uuid]);
        $this->assertSame('error', session('toasts.0.category'));
        $this->assertStringContainsString('USED_TYPE', (string) session('toasts.0.description'));
    }

    public function test_system_document_types_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $system = DocumentType::where('code', DocumentType::DRAFTING_REVIEW)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('delete', $system->uuid)
            ->assertRedirect(route('documents.types.index'));

        $this->assertDatabaseHas('document_types', ['uuid' => $system->uuid]);
        $this->assertSame('error', session('toasts.0.category'));
    }

    public function test_manage_document_types_permission_is_only_granted_to_superadmin_and_admin(): void
    {
        $superadmin = $this->user('superadmin');
        $admin = $this->user('admin');
        $user = $this->user('user');

        $this->assertTrue($superadmin->can('manage-document-types'));
        $this->assertTrue($admin->can('manage-document-types'));
        $this->assertFalse($user->can('manage-document-types'));

        $this->assertTrue(PermissionPayload::for($superadmin)['canManageDocumentTypes']);
        $this->assertTrue(PermissionPayload::for($admin)['canManageDocumentTypes']);
        $this->assertFalse(PermissionPayload::for($user)['canManageDocumentTypes']);
    }

    public function test_sidebar_document_types_link_is_gated_by_permission(): void
    {
        $admin = $this->user('admin');
        $user = $this->user('user');

        $this->actingAs($admin);
        $adminHtml = view('components.layouts.app', ['slot' => 'Probe'])->render();
        $this->assertStringContainsString('href="'.route('documents.types.index').'"', $adminHtml);
        $this->assertStringContainsString('Document Types', $adminHtml);

        $this->actingAs($user);
        $userHtml = view('components.layouts.app', ['slot' => 'Probe'])->render();
        $this->assertStringNotContainsString('href="'.route('documents.types.index').'"', $userHtml);
        $this->assertStringNotContainsString('Document Types', $userHtml);
    }
}
