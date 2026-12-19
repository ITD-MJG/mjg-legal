<?php

namespace Tests\Unit;

use App\Services\Agreements\DateFormatter;
use App\Services\DraftingReview\ChildDocNumberSuggester;
use App\Services\DraftingReview\DraftingPayload;
use App\Services\DraftingReview\DraftingSort;
use PHPUnit\Framework\TestCase;

class DraftingReviewTest extends TestCase
{
    public function test_parse_doc_number_parts(): void
    {
        $sort = new DraftingSort;

        $this->assertSame([51, 0, 0], $sort->parseDocNumberParts('051'));
        $this->assertSame([51, 1, 0], $sort->parseDocNumberParts('051.1'));
        $this->assertSame([51, 2, 0], $sort->parseDocNumberParts('051-2-A'));
        $this->assertNull($sort->parseDocNumberParts(''));
        $this->assertNull($sort->parseDocNumberParts('N/A'));
        $this->assertNull($sort->parseDocNumberParts('CUSTOM/001'));
    }

    public function test_build_tuple_and_natural_sort_order(): void
    {
        $sort = new DraftingSort;
        $docMap = [1 => ['document_number' => '051']];

        $this->assertSame([-1, 0, 0, 0, 0, '', -5], $sort->buildTuple(['id' => 5, 'document_number' => '']));
        $this->assertSame([2, 0, 0, 0, 0, '', -5], $sort->buildTuple(['id' => 5, 'document_number' => ''], [], false));
        $this->assertSame([0, 51, 0, 0, 0, '051', 1], $sort->buildTuple(['id' => 1, 'document_number' => '051']));
        $this->assertSame([0, 51, 0, 0, 1, '', 6], $sort->buildTuple(['id' => 6, 'document_number' => '', 'parent_agreement_id' => 1], $docMap));
        $this->assertSame([1, 0, 0, 0, 0, 'custom/001', 7], $sort->buildTuple(['id' => 7, 'document_number' => 'CUSTOM/001']));

        $rows = [
            ['id' => 4, 'document_number' => '052'],
            ['id' => 3, 'document_number' => '051.2'],
            ['id' => 5, 'document_number' => ''],
            ['id' => 6, 'document_number' => '', 'parent_agreement_id' => 1],
            ['id' => 2, 'document_number' => '051.1'],
            ['id' => 7, 'document_number' => 'CUSTOM/001'],
            ['id' => 1, 'document_number' => '051'],
        ];

        $sortedIds = array_column($sort->sortRows($rows, $docMap), 'id');
        $this->assertSame([5, 1, 6, 2, 3, 4, 7], $sortedIds);
    }

    public function test_child_doc_number_suggestions(): void
    {
        $suggester = new ChildDocNumberSuggester;

        $this->assertSame('051.1', $suggester->suggest('051', []));
        $this->assertSame('051.3', $suggester->suggest('051', ['051.1', '051.2', '052']));
        $this->assertSame('051.1/A', $suggester->suggest('051/A', []));
    }

    public function test_drafting_payload_extracts_dates_and_flags_invalid_dates(): void
    {
        $payload = new DraftingPayload(new DateFormatter);

        $result = $payload->extract([
            'form_of_agreement' => 'KSO',
            'requested_date' => "15/01/2026\n16/01/2026",
            'review_sent_1_na' => '',
            'review_received_1' => 'N/A',
            'review_sent_2' => '',
        ]);

        $this->assertFalse($result['invalid']);
        $this->assertSame('KSO', $result['data']['form_of_agreement']);
        $this->assertSame("2026-01-15\n2026-01-16", $result['data']['requested_date']);
        $this->assertSame('N/A', $result['data']['review_sent_1']);
        $this->assertSame('N/A', $result['data']['review_received_1']);
        $this->assertNull($result['data']['review_sent_2']);
        $this->assertNull($result['data']['review_received_2']);
        $this->assertArrayHasKey('archived_lac_date', $result['data']);

        $invalid = $payload->extract([
            'requested_date' => '31/02/2026',
        ]);

        $this->assertTrue($invalid['invalid']);
        $this->assertNull($invalid['data']['requested_date']);
    }
}
