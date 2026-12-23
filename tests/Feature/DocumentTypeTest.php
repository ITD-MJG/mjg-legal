<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\DocumentType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Tests\TestCase;

class DocumentTypeTest extends TestCase
{
    use RefreshDatabase;

    private static int $sequence = 0;

    private function user(string $role, array $overrides = []): User
    {
        self::$sequence++;
        $user = User::create(array_merge([
            'nama_lengkap' => ucfirst($role).' '.self::$sequence,
            'kode_singkatan' => 'DT'.self::$sequence,
            'email' => 'dt'.self::$sequence.'@example.test',
            'password' => 'secret123',
            'departemen_default' => 'ALL',
            'role' => $role,
            'status' => 'approved',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    public function test_migration_creates_only_crud_columns_and_seeds_four_system_types(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'uuid', 'code', 'title', 'is_active', 'created_at', 'updated_at'],
            Schema::getColumnListing('document_types')
        );

        $types = DocumentType::orderBy('id')->get();

        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'],
            $types->pluck('code')->all()
        );
        $this->assertSame([
            'LOG OF COOPERATION AGREEMENT',
            'ORIGINAL COMPANY DOCUMENT',
            'LOG OF PRINCIPAL DOCUMENT',
            'LOG OF REQUESTED DRAFTING OR REVIEW AGREEMENT AND COMPANY DOCUMENTS',
        ], $types->pluck('title')->all());
        $this->assertSame([true, true, true, true], $types->pluck('is_active')->all());
        $this->assertCount(4, $types->pluck('uuid')->filter()->unique());

        foreach ($types as $type) {
            $this->assertSame('uuid', $type->getRouteKeyName());
            $this->assertSame($type->uuid, $type->getRouteKey());
            $this->assertIsBool($type->is_active);
        }
    }

    public function test_model_is_minimal_uppercases_codes_scopes_active_and_has_agreements_relation(): void
    {
        $reflection = new ReflectionClass(DocumentType::class);
        $ownConstants = array_values(array_map(
            fn ($constant) => $constant->getName(),
            array_filter(
                $reflection->getReflectionConstants(),
                fn ($constant) => $constant->getDeclaringClass()->getName() === DocumentType::class
            )
        ));

        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW'],
            $ownConstants
        );
        $this->assertSame(['code', 'title', 'is_active'], (new DocumentType)->getFillable());

        foreach ([
            'meta', 'title', 'shortTitle', 'formNo',
            'badgeBg', 'badgeColor', 'badgeBorder',
            'activeCodes', 'findByCode', 'titleFor',
        ] as $method) {
            $this->assertFalse(method_exists(DocumentType::class, $method), "Unexpected method {$method}");
        }

        $custom = DocumentType::create([
            'code' => 'custom_license',
            'title' => 'Custom License Document',
            'is_active' => true,
        ]);
        $inactive = DocumentType::create([
            'code' => 'OLD_TYPE',
            'title' => 'Old Type',
            'is_active' => false,
        ]);

        $this->assertSame('CUSTOM_LICENSE', $custom->code);
        $this->assertTrue($custom->is_active);
        $this->assertFalse($inactive->fresh()->is_active);
        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW', 'CUSTOM_LICENSE'],
            DocumentType::active()->orderBy('id')->pluck('code')->all()
        );

        $agreement = Agreement::create([
            'doc_type' => 'COOPERATION',
            'status_proses' => 'PENGAJUAN',
            'department' => 'MHO',
            'document_number' => 'DT-1',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'TST',
            'created_by_log' => 'TST, 01 JAN 2026',
        ]);
        $cooperation = DocumentType::where('code', DocumentType::COOPERATION)->firstOrFail();

        $this->assertSame([$agreement->id], $cooperation->agreements()->pluck('agreements.id')->all());
    }

    public function test_allowed_doc_types_come_from_active_rows_with_drafting_review_hidden_from_non_privileged_users(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $legacy = $this->user('user');
        $admin = $this->user('admin');

        DocumentType::create(['code' => 'CUSTOM_ACTIVE', 'title' => 'Custom Active', 'is_active' => true]);
        DocumentType::create(['code' => 'CUSTOM_OFF', 'title' => 'Custom Off', 'is_active' => false]);

        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'CUSTOM_ACTIVE'],
            $legacy->allowedDocTypes()
        );
        $this->assertSame(
            ['COOPERATION', 'COMPANY', 'PRINCIPAL', 'DRAFTING_REVIEW', 'CUSTOM_ACTIVE'],
            $admin->allowedDocTypes()
        );
        $this->assertTrue($legacy->can('create', [Agreement::class, 'CUSTOM_ACTIVE']));
        $this->assertFalse($legacy->can('create', [Agreement::class, DocumentType::DRAFTING_REVIEW]));
    }

    public function test_badge_component_renders_native_basecoat_secondary_badge(): void
    {
        $html = trim(Blade::render('<x-document-type-badge :label="$label" />', [
            'label' => 'Custom & Title',
        ]));

        $this->assertSame(
            '<span class="badge h-auto max-w-full whitespace-normal rounded-md text-left" data-variant="secondary">Custom &amp; Title</span>',
            $html
        );
    }

    public function test_doc_type_enum_is_removed(): void
    {
        $this->assertFalse(class_exists('App\\Enums\\DocType'));
        $this->assertFileDoesNotExist(app_path('Enums/DocType.php'));
    }

    public function test_document_types_collation_alignment_migration(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Collation alignment only applies to MySQL/MariaDB.');
        }

        DB::statement('ALTER TABLE `document_types` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');

        $migration = require database_path('migrations/2026_12_21_000001_align_document_types_collation.php');
        $migration->up();

        $target = DB::selectOne(
            'SELECT COLLATION_NAME AS collation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [DB::getDatabaseName(), 'agreements', 'doc_type']
        );
        $actual = DB::selectOne(
            'SELECT COLLATION_NAME AS collation FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [DB::getDatabaseName(), 'document_types', 'code']
        );

        $this->assertSame($target->collation, $actual->collation);
        $type = DocumentType::query()->withCount('agreements')->where('code', DocumentType::COOPERATION)->firstOrFail();
        $this->assertIsInt($type->agreements_count);
    }
}
