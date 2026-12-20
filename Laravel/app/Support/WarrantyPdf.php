<?php
namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Warranty document as a real PDF (dompdf, pure PHP — runs on shared hosting). View: admin.warranty.print with $pdf = true. */
final class WarrantyPdf
{
    public static function render(object $warranty): string
    {
        $html = view('admin.warranty.print', ['Model' => $warranty, 'pdf' => true])->render();
        $o = new Options();
        $o->set('defaultFont', 'DejaVu Sans');        // has ə, ğ, ş, ç, ö, ü, ı
        $o->set('isRemoteEnabled', false);
        $o->setChroot([public_path()]);
        $o->set('tempDir', storage_path('framework/cache'));
        $o->set('fontCache', storage_path('framework/cache'));
        $pdf = new Dompdf($o);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        return $pdf->output();
    }

    public static function fileName(object $warranty): string
    {
        $code = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($warranty->Code ?? '')) ?: (string)($warranty->Id ?? '');
        return 'zemanet_' . $code . '.pdf';
    }

    /** inline = open in the browser's PDF viewer, otherwise download */
    public static function response(object $warranty, bool $inline = false)
    {
        $name = self::fileName($warranty);
        return response(self::render($warranty), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
