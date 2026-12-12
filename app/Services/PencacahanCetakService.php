<?php

namespace App\Services;

use App\Helpers\CetakF4Pdf;
use App\Models\DetailPencacahan;
use App\Models\Pencacahan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use setasign\Fpdi\Fpdi;

/**
 * Membuat PDF BA Cacah: halaman potret + lampiran (cukai, pabean) digabung dengan FPDI.
 */
class PencacahanCetakService
{
    /**
     * @return string Raw PDF binary.
     */
    public function generate(Pencacahan $pencacahan): string
    {
        $filename = str_replace('/', '-', $pencacahan->no_ba_cacah) . '.pdf';
        Carbon::setLocale('id');
        $tempPath = storage_path('app/temp');
        if (!file_exists($tempPath)) {
            mkdir($tempPath, 0777, true);
        }

        $tempFiles = [];

        $pdfPotret = CetakF4Pdf::make('templatecetak.template-ba-cacah', compact('pencacahan'));
        $potretPath = $tempPath . '/' . uniqid('potret_') . '.pdf';
        $pdfPotret->save($potretPath);
        $tempFiles[] = $potretPath;

        // Lampiran dipisah per kategori barang: cukai dicetak lebih dulu, baru pabean.
        // Kategori tanpa detail barang sama sekali tidak ikut dicetak (lihat Pencacahan::detailsUntukKategori()).
        $lampiranViews = [
            DetailPencacahan::KATEGORI_CUKAI => 'templatecetak.template-ba-cacah-lampiran-cukai',
            DetailPencacahan::KATEGORI_PABEAN => 'templatecetak.template-ba-cacah-lampiran-pabean',
        ];

        $lampiranPaths = [];
        foreach ($lampiranViews as $kategori => $view) {
            $detailsList = $pencacahan->detailsUntukKategori($kategori);
            if ($detailsList->isEmpty()) {
                continue;
            }
            $sbpList = $pencacahan->sbpUntukKategori($kategori);

            $pdfLampiran = Pdf::loadView($view, compact('pencacahan', 'sbpList', 'detailsList'));
            $lampiranPath = $tempPath . '/' . uniqid($kategori . '_') . '.pdf';
            $pdfLampiran->save($lampiranPath);

            $lampiranPaths[] = $lampiranPath;
            $tempFiles[] = $lampiranPath;
        }

        try {
            $fpdi = new Fpdi();

            $pageCountPotret = $fpdi->setSourceFile($potretPath);
            $templateId = $fpdi->importPage(1);
            $size = $fpdi->getTemplateSize($templateId);
            $fpdi->AddPage($size['orientation'], $size);
            $fpdi->useTemplate($templateId);

            foreach ($lampiranPaths as $lampiranPath) {
                $pageCountLampiran = $fpdi->setSourceFile($lampiranPath);
                for ($pageNo = 1; $pageNo <= $pageCountLampiran; $pageNo++) {
                    $templateId = $fpdi->importPage($pageNo);
                    $size = $fpdi->getTemplateSize($templateId);
                    $fpdi->AddPage($size['orientation'], $size);
                    $fpdi->useTemplate($templateId);
                }
            }

            if ($pageCountPotret > 1) {
                $fpdi->setSourceFile($potretPath);
                for ($pageNo = 2; $pageNo <= $pageCountPotret; $pageNo++) {
                    $templateId = $fpdi->importPage($pageNo);
                    $size = $fpdi->getTemplateSize($templateId);
                    $fpdi->AddPage($size['orientation'], $size);
                    $fpdi->useTemplate($templateId);
                }
            }

            $output = $fpdi->Output('S', $filename);

            foreach ($tempFiles as $tempFile) {
                if (file_exists($tempFile)) unlink($tempFile);
            }

            return $output;
        } catch (\Exception $e) {
            foreach ($tempFiles as $tempFile) {
                if (file_exists($tempFile)) unlink($tempFile);
            }
            throw $e;
        }
    }
}
