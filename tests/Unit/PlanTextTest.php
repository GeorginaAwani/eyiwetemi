<?php

namespace Tests\Unit;

use App\Support\PlanText;
use PHPUnit\Framework\TestCase;

class PlanTextTest extends TestCase
{
    public function test_plain_text_becomes_paragraphs_with_line_breaks_and_escaped_text(): void
    {
        $this->assertSame(
            '<p>One &amp; two<br>three</p><p>Four &lt;b&gt;</p>',
            PlanText::htmlFromPlain("  One & two\nthree\n\n\n   Four <b>  \n\n"),
        );
    }

    public function test_blank_plain_text_is_no_notes_at_all(): void
    {
        $this->assertSame('', PlanText::htmlFromPlain(" \n\n  "));
    }

    public function test_notes_keep_only_the_plans_own_tags_with_no_attributes(): void
    {
        $this->assertSame(
            '<p>Hi</p>byea &lt; b',
            PlanText::clean('<p onclick="x">Hi</p><script>alert(1)</script><div>bye</div>a < b'),
        );
    }

    public function test_stored_notes_read_as_html_whether_kept_as_html_or_as_a_list_of_paragraphs(): void
    {
        $this->assertSame('<p>Kept.</p>', PlanText::storedHtml(['html' => '<p>Kept.</p>']));
        $this->assertSame('<p>One &amp; two</p><p>Three</p>', PlanText::storedHtml(['One & two', 'Three']));
        $this->assertSame('', PlanText::storedHtml(null));
    }

    public function test_html_reads_back_as_plain_text_paragraphs_and_list_items(): void
    {
        $this->assertSame(
            "One\n\n- a\n- b\n\nTwo\nthree",
            PlanText::plainFromHtml('<p>One</p><ul><li>a</li><li>b</li></ul><p>Two<br>three</p>'),
        );
    }

    public function test_plain_text_round_trips_through_the_stored_form(): void
    {
        $plain = "First & last\nline\n\nSecond <i>paragraph</i>";

        $this->assertSame($plain, PlanText::plainFromHtml(PlanText::notes(PlanText::htmlFromPlain($plain))));
    }
}
