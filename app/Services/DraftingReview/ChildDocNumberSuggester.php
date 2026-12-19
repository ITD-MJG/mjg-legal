<?php

namespace App\Services\DraftingReview;

class ChildDocNumberSuggester
{
    public static function suggest(?string $parentDocNo, array $existingDocNos): ?string
    {
        $parent = trim((string) $parentDocNo);
        if ($parent === '' || ! preg_match('/^(\d+)(?:\.\d+)?(.*)$/', $parent, $m)) {
            return $parent;
        }

        $basePrefix = $m[1];
        $suffix = $m[2];
        $baseInt = (int) $basePrefix;
        $maxSub = 0;

        foreach ($existingDocNos as $existing) {
            $trimmed = trim((string) $existing);
            if ($trimmed !== '' && preg_match('/^0*'.$baseInt.'\.(\d+)/', $trimmed, $subMatch)) {
                $maxSub = max($maxSub, (int) $subMatch[1]);
            }
        }

        return $basePrefix.'.'.($maxSub + 1).$suffix;
    }
}
