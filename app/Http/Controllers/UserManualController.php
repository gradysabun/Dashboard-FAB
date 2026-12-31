<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserManualController extends Controller
{
    public function guidelinesDownload(): View
    {
        $files = File::files(public_path('file'));
        usort(
            $files,
            static fn (SplFileInfo $first, SplFileInfo $second): int => strnatcasecmp($first->getFilename(), $second->getFilename())
        );

        $documents = array_map(
            static fn (SplFileInfo $file): array => [
                'name' => $file->getFilename(),
                'size' => self::formatFileSize($file->getSize()),
                'url' => route('report.user-manual.guidelines-download.download', [
                    'filename' => $file->getFilename(),
                ]),
            ],
            $files
        );

        return view('module.UserManual.guidelines-download', [
            'documents' => $documents,
        ]);
    }

    public function downloadGuideline(string $filename): BinaryFileResponse
    {
        $directory = realpath(public_path('file'));
        $normalizedFilename = basename(str_replace('\\', '/', $filename));

        abort_unless(
            $directory !== false
                && $normalizedFilename === $filename
                && ! in_array($filename, ['.', '..'], true),
            404
        );

        $path = realpath($directory.DIRECTORY_SEPARATOR.$filename);

        abort_unless(
            $path !== false
                && str_starts_with($path, $directory.DIRECTORY_SEPARATOR)
                && is_file($path),
            404
        );

        return response()->download($path, $filename);
    }

    private static function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $unitIndex = 0;

        while ($bytes >= 1024 && $unitIndex < count($units) - 1) {
            $bytes /= 1024;
            $unitIndex++;
        }

        $formattedSize = number_format($bytes, 2, '.', ',');
        $formattedSize = rtrim(rtrim($formattedSize, '0'), '.');

        return $formattedSize.' '.$units[$unitIndex];
    }
}
