<?php

namespace Tests\Feature;

use App\Notifications\ResetPasswordLink;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class PasswordResetEmailTest extends TestCase
{
    public function test_custom_notification_sends_html_plain_text_and_inline_logo_without_external_images(): void
    {
        config([
            'mail.default' => 'array',
            'mail.from.address' => 'asetra@example.test',
            'mail.from.name' => 'Asetra',
        ]);
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();
        $url = 'https://asetra.example.test/reset-password/DEMO-ONLY?email=user%40example.test&test=1';
        Notification::route('mail', 'user@example.test')->notify(new ResetPasswordLink($url, 37));

        $sent = $transport->messages()->sole();
        $message = $sent->getOriginalMessage();
        $this->assertSame('Asetra — Reset kata sandi', $message->getSubject());
        $this->assertSame('user@example.test', $message->getTo()[0]->getAddress());
        $html = $message->getHtmlBody();
        $plain = $message->getTextBody();
        $this->assertNotEmpty($html);
        $this->assertNotEmpty($plain);
        foreach (['KABUPATEN SUBANG', 'MANAJEMEN ASET UNIT KERJA', 'Reset kata sandi', 'Minimal 12 karakter', 'Minimal satu simbol', 'Maksimal 72 byte', 'Dinas Komunikasi dan Informatika'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertStringContainsString('37 menit', $html);
        $this->assertStringContainsString('37 menit', $plain);
        $this->assertStringContainsString($url, $plain);
        $this->assertStringNotContainsString('&amp;', $plain);
        $this->assertStringNotContainsString('<html', $plain);
        $this->assertStringContainsString('Minimal satu simbol', $plain);
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $xpath = new \DOMXPath($dom);
        $links = $xpath->query('//a[@href]');
        $this->assertSame(2, $links->length);
        foreach ($links as $link) {
            $this->assertSame($url, $link->getAttribute('href'));
        }
        $images = $xpath->query('//img');
        $this->assertSame(1, $images->length);
        $this->assertStringStartsWith('cid:', $images->item(0)->getAttribute('src'));
        $this->assertSame('Lambang Kabupaten Subang', $images->item(0)->getAttribute('alt'));
        $mime = $sent->toString();
        $this->assertStringContainsString('Content-Type: image/png', $mime);
        $this->assertStringContainsString('Content-Disposition: inline', $mime);
        $this->assertStringContainsString('multipart/alternative', $mime);
    }
}
