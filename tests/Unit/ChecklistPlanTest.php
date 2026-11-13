<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Checklist;
use PHPUnit\Framework\TestCase;

final class ChecklistPlanTest extends TestCase
{
    private static function row(int $id, int $type, string $status, bool $required, ?string $stage, ?int $att = null): array
    {
        return ['id' => $id, 'document_type_id' => $type, 'status' => $status, 'attachment_id' => $att, 'required' => (int) $required, 'blocking_stage' => $stage];
    }

    private static function byType(array $plan): array
    {
        return array_column($plan, null, 'document_type_id');
    }

    public function testAddsNewlyExpectedDocument(): void
    {
        $p = self::byType(Checklist::plan([], [5 => ['required' => true, 'blocking_stage' => 'departure']]));
        self::assertSame('add', $p[5]['action']);
        self::assertSame(['required' => true, 'blocking_stage' => 'departure'], $p[5]['to']);
    }

    public function testRelaxesAndTightensRequirement(): void
    {
        $p = self::byType(Checklist::plan(
            [self::row(1, 1, 'pending', true, 'departure'), self::row(2, 2, 'submitted', false, null)],
            [1 => ['required' => false, 'blocking_stage' => null], 2 => ['required' => true, 'blocking_stage' => 'reception']],
        ));
        self::assertSame('update', $p[1]['action']);
        self::assertFalse($p[1]['to']['required']);
        self::assertSame('update', $p[2]['action']);
        self::assertSame('reception', $p[2]['to']['blocking_stage']);
    }

    public function testRemovesOnlyUntouchedDocuments(): void
    {
        $p = self::byType(Checklist::plan([
            self::row(1, 1, 'pending', true, 'departure'),
            self::row(2, 2, 'pending', true, 'departure', 99),
            self::row(3, 3, 'validated', true, 'reception'),
            self::row(4, 4, 'waived', false, null),
        ], []));
        self::assertSame('remove', $p[1]['action']);
        self::assertSame('obsolete', $p[2]['action']);
        self::assertSame('obsolete', $p[3]['action']);
        self::assertSame(['required' => false, 'blocking_stage' => null], $p[3]['to']);
        self::assertSame('keep', $p[4]['action']);
    }

    public function testKeepsMatchingDocument(): void
    {
        $p = Checklist::plan([self::row(1, 1, 'validated', true, 'invoicing')], [1 => ['required' => true, 'blocking_stage' => 'invoicing']]);
        self::assertSame('keep', $p[0]['action']);
    }
}
