<?php

namespace App\Tests\Functional\Helper;

use App\Helper\Html2Pdf;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Guards the html2pdf / tcpdf upgrades: a real application template, rendered
 * by Twig, must give a valid, non-empty PDF.
 *
 * @internal
 */
class Html2PdfTest extends KernelTestCase
{
    public function testGeneratesAPdfFromARealTemplate(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        /** @var Environment $twig */
        $twig = $container->get('twig');
        $html = $twig->render('emails/code_new.html.twig', [
            'code' => ['registrar' => ['firstname' => 'Aurélie'], 'value' => '123456'],
            'codes' => [['value' => '654321']],
            'wiki_keys_url' => 'https://wiki.example.invalid/cles',
            'changeCodeUrl' => 'https://example.invalid/code/change',
        ]);

        $helper = new Html2Pdf($container);
        $helper->create();
        $pdf = $helper->generatePdf($html, 'code', 'S');

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringEndsWith("%%EOF\n", $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }
}
