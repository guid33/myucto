<?php

declare(strict_types=1);

namespace MyInvoice\Tests\Unit\Service\Pdf;

use MyInvoice\Service\Pdf\InvoicePdfRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Anglická faktura se ukládá jako Invoice-{VS}.pdf, ostatní doklady beze změny. */
final class InvoicePdfEnglishFilenameTest extends TestCase
{
    /** @param array<string,mixed> $invoice */
    #[DataProvider('invoices')]
    public function testFilenameFollowsInvoiceLanguage(array $invoice, string $expected): void
    {
        $class = new \ReflectionClass(InvoicePdfRenderer::class);
        $path = $class->getMethod('cachePath')->invoke($class->newInstanceWithoutConstructor(), $invoice + [
            'id' => 1,
            'supplier_id' => 1,
            'invoice_type' => 'invoice',
            'issue_date' => '2099-01-15',
            'varsymbol' => '20990001',
        ]);

        self::assertStringEndsWith('/sup-1/2099-01/' . $expected, $path);
    }

    /** @return iterable<string, array{array<string,mixed>, string}> */
    public static function invoices(): iterable
    {
        yield 'anglická' => [['language' => 'en'], 'Invoice-20990001.pdf'];
        yield 'anglický koncept' => [['language' => 'en', 'varsymbol' => null], 'Invoice-draft-1.pdf'];
        yield 'česká' => [['language' => 'cs'], 'Faktura-20990001.pdf'];
        yield 'bez jazyka' => [['language' => null], 'Faktura-20990001.pdf'];
        yield 'anglická zálohová' => [['language' => 'en', 'invoice_type' => 'proforma'], 'Proforma-20990001.pdf'];
        yield 'anglický dobropis' => [['language' => 'en', 'invoice_type' => 'credit_note'], 'Dobropis-20990001.pdf'];
    }
}
