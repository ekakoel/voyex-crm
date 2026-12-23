<?php

namespace Tests\Unit\Support;

use App\Support\SafeRichText;
use Tests\TestCase;

class SafeRichTextTest extends TestCase
{
    public function test_plain_text_with_breaks_preserves_rich_text_structure_without_html_tags(): void
    {
        $html = '<p>Customer requests a revision.</p><ul><li>Change hotel</li><li>Adjust transportation &amp; timing</li></ul><p>Thank you.</p>';

        $plainText = SafeRichText::plainTextWithBreaks($html);

        $this->assertSame("Customer requests a revision.\n• Change hotel\n• Adjust transportation & timing\nThank you.", $plainText);
        $this->assertStringNotContainsString('<', $plainText);
        $this->assertStringNotContainsString('>', $plainText);
    }

    public function test_plain_text_with_breaks_handles_empty_and_plain_text_values(): void
    {
        $this->assertSame('', SafeRichText::plainTextWithBreaks(null));
        $this->assertSame('Customer confirmed the quotation.', SafeRichText::plainTextWithBreaks('Customer confirmed the quotation.'));
    }

    public function test_plain_text_with_breaks_removes_script_content(): void
    {
        $plainText = SafeRichText::plainTextWithBreaks('<p>Valid note</p><script>alert(1)</script>');

        $this->assertSame('Valid note', $plainText);
        $this->assertStringNotContainsString('alert', $plainText);
    }
}
