<?php

namespace Tests\Feature;

use App\Models\Agreement;
use App\Models\DocumentType;
use App\Services\DraftingReview\DraftingCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftingCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function drafting(string $docNo, array $extra = []): Agreement
    {
        return Agreement::create(array_merge([
            'doc_type' => 'DRAFTING_REVIEW',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 1,
            'department' => 'MBB',
            'document_number' => $docNo,
            'customer' => 'Customer '.$docNo,
            'product_description' => 'Product '.$docNo,
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 01 JAN 2026',
        ], $extra));
    }

    public function test_parent_options_sort_naturally_and_exclude_blank_numbers_and_self(): void
    {
        $this->drafting('052');
        $this->drafting('051');
        $this->drafting('051.2');
        $this->drafting('051.1');
        $this->drafting('');
        $this->drafting('   ');

        $catalog = new DraftingCatalog;
        $options = $catalog->parentOptions();

        $this->assertSame(['051', '051.1', '051.2', '052'], collect($options)->take(4)->pluck('document_number')->all());
        $this->assertCount(4, $options);
    }

    public function test_parent_options_exclude_given_id(): void
    {
        $this->drafting('052');
        $first = $this->drafting('051');

        $options = (new DraftingCatalog)->parentOptions($first->id);

        $this->assertSame(['052'], array_column($options, 'document_number'));
    }

    public function test_doc_map_and_suggestions(): void
    {
        $parent = $this->drafting('051');
        $this->drafting('051.1', ['parent_agreement_id' => $parent->id]);
        $this->drafting('051.2', ['parent_agreement_id' => $parent->id]);
        $unrelated = $this->drafting('052');
        $this->drafting('');

        $result = (new DraftingCatalog)->docMapAndSuggestions([
            ['id' => $parent->id + 10, 'parent_agreement_id' => $parent->id],
            ['id' => $unrelated->id, 'parent_agreement_id' => 0],
        ]);

        $this->assertArrayHasKey($parent->id, $result['doc_map']);
        $this->assertSame('051', $result['doc_map'][$parent->id]['document_number']);
        $this->assertContains('051', $result['all_doc_nos']);
        $this->assertContains('051.1', $result['all_doc_nos']);
        $this->assertContains('051.2', $result['all_doc_nos']);
        $this->assertContains('052', $result['all_doc_nos']);
        $this->assertNotContains('', $result['all_doc_nos']);
        $this->assertSame(['051.3'], array_values($result['suggestions']));
    }

    public function test_resolve_parent_id_only_accepts_other_existing_drafting_doc(): void
    {
        $catalog = new DraftingCatalog;
        $drafting = $this->drafting('051');
        $company = Agreement::create([
            'doc_type' => 'COMPANY',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 1,
            'department' => 'LAC',
            'document_title' => 'Title',
            'document_number' => 'COMP-1',
            'issued_by' => 'Issuer',
            'customer' => 'Issuer',
            'product_description' => 'Title',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 01 JAN 2026',
        ]);

        $this->assertSame($drafting->id, $catalog->resolveParentId($drafting->id));
        $this->assertNull($catalog->resolveParentId($drafting->id, $drafting->id));
        $this->assertNull($catalog->resolveParentId($company->id));
        $this->assertNull($catalog->resolveParentId(0));
        $this->assertNull($catalog->resolveParentId(-5));
        $this->assertNull($catalog->resolveParentId('not-an-id'));
    }

    public function test_next_numbers_use_legacy_defaults_when_empty(): void
    {
        $this->assertSame([
            'COOPERATION' => 731,
            'COMPANY' => 185,
            'PRINCIPAL' => 1,
            'DRAFTING_REVIEW' => 1,
        ], (new DraftingCatalog)->nextNumbers());
    }

    public function test_next_numbers_use_max_per_type_plus_one(): void
    {
        $base = [
            'status_proses' => 'PENGAJUAN',
            'department' => 'LAC',
            'document_number' => 'N/A',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 01 JAN 2026',
        ];

        Agreement::create($base + ['doc_type' => 'COOPERATION', 'no_urut_dokumen' => 735]);
        Agreement::create($base + ['doc_type' => 'COMPANY', 'no_urut_dokumen' => 190]);
        Agreement::create($base + ['doc_type' => 'PRINCIPAL', 'no_urut_dokumen' => 10]);
        Agreement::create($base + ['doc_type' => 'DRAFTING_REVIEW', 'no_urut_dokumen' => 12]);

        $this->assertSame([
            'COOPERATION' => 736,
            'COMPANY' => 191,
            'PRINCIPAL' => 11,
            'DRAFTING_REVIEW' => 13,
        ], (new DraftingCatalog)->nextNumbers());
    }
    public function test_next_numbers_include_custom_active_types_but_not_inactive_ones(): void
    {
        DocumentType::create(['code' => 'LICENSE', 'title' => 'License Agreement', 'is_active' => true]);
        DocumentType::create(['code' => 'RETIRED', 'title' => 'Retired Agreement', 'is_active' => false]);

        $this->assertSame([
            'COOPERATION' => 731,
            'COMPANY' => 185,
            'PRINCIPAL' => 1,
            'DRAFTING_REVIEW' => 1,
            'LICENSE' => 1,
        ], (new DraftingCatalog)->nextNumbers());

        Agreement::create([
            'doc_type' => 'LICENSE',
            'status_proses' => 'PENGAJUAN',
            'no_urut_dokumen' => 5,
            'department' => 'LAC',
            'document_number' => 'LIC-5',
            'customer' => 'Customer',
            'product_description' => 'Product',
            'serial_number' => 'N/A',
            'effective_date_na' => true,
            'expiry_date_na' => true,
            'note' => 'N/A',
            'created_by_user_id' => 1,
            'created_by_code' => 'FJR',
            'created_by_log' => 'FJR, 01 JAN 2026',
        ]);

        $numbers = (new DraftingCatalog)->nextNumbers();
        $this->assertSame(6, $numbers['LICENSE']);
        $this->assertArrayNotHasKey('RETIRED', $numbers);
    }

}
