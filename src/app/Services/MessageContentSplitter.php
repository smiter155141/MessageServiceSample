<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class MessageContentSplitter
{
    /**
     * 依照指定的長度限制分割訊息。
     *
     * 使用 Unicode Grapheme Cluster 作為切割單位，
     * 避免拆開中文、Emoji 或組合字元。
     *
     * 使用 Unicode Code Points 統一計算訊息長度，
     * 不區分不同的通訊平台。
     *
     * @return array<int, string>
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function split(
        string $content,
        int $maxContentLength,
    ): array {
        if ($maxContentLength <= 0) {
            throw new InvalidArgumentException(
                '訊息長度限制必須大於零。',
            );
        }

        if ($content === '') {
            return [];
        }

        $matched = preg_match_all('/\X/u', $content, $matches);

        if ($matched === false) {
            throw new RuntimeException(
                '無法解析訊息的 Unicode 字元。',
            );
        }

        $parts = [];
        $currentPart = '';
        $currentLength = 0;

        foreach ($matches[0] as $grapheme) {
            $graphemeLength = mb_strlen($grapheme, 'UTF-8');

            if ($graphemeLength > $maxContentLength) {
                throw new InvalidArgumentException(
                    '單一 Unicode 字素群集已超過訊息長度限制。',
                );
            }

            if (
                $currentLength + $graphemeLength
                > $maxContentLength
            ) {
                $parts[] = $currentPart;

                $currentPart = '';
                $currentLength = 0;
            }

            $currentPart .= $grapheme;
            $currentLength += $graphemeLength;
        }

        if ($currentPart !== '') {
            $parts[] = $currentPart;
        }

        return $parts;
    }
}
