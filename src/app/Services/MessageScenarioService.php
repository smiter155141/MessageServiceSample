<?php

namespace App\Services;

use InvalidArgumentException;

class MessageScenarioService
{
    /**
     * 取得所有可用的測試情境。
     *
     * @return array<string, array{
     *     name: string,
     *     description: string
     * }>
     */
    public function scenarios(): array
    {
        return [
            'short' => [
                'name' => '短訊息（100 個中文字）',
                'description' => '測試一般短訊息。',
            ],
            'long' => [
                'name' => '長訊息（1,500 個中文字）',
                'description' => '測試訊息自動分割。',
            ],
            'very_long' => [
                'name' => '超長訊息（5,000 個中文字）',
                'description' => '測試大量訊息內容的分割。',
            ],
            'mixed' => [
                'name' => '中英混合訊息',
                'description' => '測試中文、英文與數字混合內容。',
            ],
            'emoji' => [
                'name' => 'Emoji 訊息',
                'description' => '測試中文、Emoji 與特殊符號。',
            ],
            'paragraphs' => [
                'name' => '多段落訊息',
                'description' => '測試多段文字與換行。',
            ],
        ];
    }

    /**
     * 依照情境產生測試訊息。
     *
     * @throws InvalidArgumentException
     */
    public function generate(string $scenario): string
    {
        return match ($scenario) {
            'short' => $this->generateChineseText(100),
            'long' => $this->generateChineseText(1500),
            'very_long' => $this->generateChineseText(5000),

            'mixed' => $this->generateMixedText(),

            'emoji' => $this->generateEmojiText(),

            'paragraphs' => $this->generateParagraphText(),

            default => throw new InvalidArgumentException(
                "不支援的測試情境：{$scenario}",
            ),
        };
    }

    /**
     * 產生指定中文字數的測試內容。
     */
    private function generateChineseText(int $length): string
    {
        $sample = '這是一段用來測試訊息長度與自動分割功能的中文測試內容';

        $sampleLength = mb_strlen($sample, 'UTF-8');

        $content = str_repeat(
            $sample,
            (int) ceil($length / $sampleLength),
        );

        return mb_substr($content, 0, $length, 'UTF-8');
    }

    /**
     * 產生中英混合測試內容。
     */
    private function generateMixedText(): string
    {
        return implode("\n", [
            '這是一段中英混合的測試訊息。',
            'MessageServiceSample is a message delivery service.',
            'Provider: Discord / Google Chat / LINE',
            'Message ID: MSS-2026-000001',
            '測試數字：1234567890',
            '測試特殊符號：!@#$%^&*()_+-=[]{}',
        ]);
    }

    /**
     * 產生 Emoji 測試內容。
     */
    private function generateEmojiText(): string
    {
        $prefix = implode("\n", [
            '這是一段包含 Emoji 的測試訊息。',
            '表情符號：😀 😁 😂 🤣 😊',
            '手勢符號：👍 👏 🙌 ',
        ]);

        $familyEmoji = '👨‍👩‍👧‍👦';

        $suffix = implode("\n", [
            '',
            '旗幟符號：🇹🇼 🇯🇵 🇺🇸',
            '特殊符號：❤️ ❤️‍🔥 ⭐ 🌈',
            '測試目的：避免分割時破壞 Emoji 字元。',
        ]);

        // 讓家庭 Emoji 從第 996 個 Code Point 開始。
        $paddingLength = 995 - mb_strlen($prefix);

        return $this->generateChineseText($paddingLength)
            . $prefix
            . $familyEmoji
            . $suffix;
    }

    /**
     * 產生多段落測試內容。
     */
    private function generateParagraphText(): string
    {
        return implode("\n\n", [
            '第一段：這是一段用來測試多段落訊息的內容。',
            '第二段：系統會依照不同 Provider 的字數限制，自動分割訊息。',
            '第三段：分割時應盡量保留原本的文字順序與段落結構。',
            '第四段：每一個派送任務都應該保留正確的訊息內容。',
        ]);
    }
}
