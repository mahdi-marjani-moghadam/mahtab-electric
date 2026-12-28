<?php

namespace Tests\Unit;

use App\Support\ProductFaq;
use PHPUnit\Framework\TestCase;

class ProductFaqTest extends TestCase
{
    public function test_it_extracts_questions_and_answers_from_details_blocks(): void
    {
        $html = '<h2>سوالات متداول</h2>'
            .'<details class="faq-item"><summary>سوال اول؟</summary><p>پاسخ اول با <strong>جزئیات</strong>.</p></details>'
            .'<details><summary>سوال دوم؟</summary><p>پاسخ دوم.</p></details>'
            .'<p>متن عادی</p>';

        $this->assertSame([
            ['question' => 'سوال اول؟', 'answer' => 'پاسخ اول با جزئیات.'],
            ['question' => 'سوال دوم؟', 'answer' => 'پاسخ دوم.'],
        ], ProductFaq::extract($html));
    }

    public function test_it_returns_empty_array_when_no_faq_exists(): void
    {
        $this->assertSame([], ProductFaq::extract('<h2>توضیحات</h2><p>بدون سوال</p>'));
        $this->assertSame([], ProductFaq::extract(null));
    }
}
