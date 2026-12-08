<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatabaseBackupController extends Controller
{
    private function assertSuperAdmin(?Request $request = null): void
    {
        if (!auth()->check() || !auth()->user()->hasRole('Super Admin')) {
            if ($request && ($request->expectsJson() || $request->ajax())) {
                abort(response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: Only Super Admin can access Database Backup.',
                ], 403));
            }
            abort(403, 'Unauthorized: Only Super Admin can access Database Backup.');
        }
    }

    private function backupRootPath(): string
    {
        $path = storage_path('app/database-backups');
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }
        return $path;
    }

    private function sanitizeFolderName(?string $folder): string
    {
        $folder = trim((string) $folder);
        if ($folder === '' || $folder === 'root' || $folder === '/') {
            return '';
        }
        if (!preg_match('/^[a-zA-Z0-9_-]{1,60}$/', $folder)) {
            abort(response()->json([
                'success' => false,
                'message' => 'Folder name may only contain letters, numbers, hyphens, and underscores (max 60 chars).',
            ], 422));
        }
        return $folder;
    }

    private function getDatabaseTables(): array
    {
        $databaseName = DB::connection()->getDatabaseName();
        $rows = DB::select('SHOW TABLE STATUS');
        $tables = [];

        foreach ($rows as $row) {
            $arr = (array) $row;
            $name = $arr['Name'] ?? null;
            if (!$name) {
                continue;
            }
            $dataLen = (int) ($arr['Data_length'] ?? 0);
            $indexLen = (int) ($arr['Index_length'] ?? 0);
            $tables[] = [
                'name' => $name,
                'rows' => (int) ($arr['Rows'] ?? 0),
                'size_bytes' => $dataLen + $indexLen,
                'size_human' => $this->formatBytes($dataLen + $indexLen),
                'engine' => $arr['Engine'] ?? 'InnoDB',
            ];
        }

        usort($tables, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return [$databaseName, $tables];
    }

    private function getFoldersAndFiles(): array
    {
        $root = $this->backupRootPath();
        $folders = [];
        $files = [];

        foreach (File::directories($root) as $dir) {
            $folders[] = basename($dir);
        }
        sort($folders);

        $collectFiles = function (string $dirPath, string $folderLabel) use (&$files) {
            foreach (File::files($dirPath) as $file) {
                if (strtolower($file->getExtension()) !== 'sql') {
                    continue;
                }
                $size = $file->getSize();
                $mtime = $file->getMTime();
                $files[] = [
                    'folder' => $folderLabel,
                    'name' => $file->getFilename(),
                    'size_bytes' => $size,
                    'size_human' => $this->formatBytes($size),
                    'created_at' => date('d M Y, h:i A', $mtime),
                    'timestamp' => $mtime,
                    'download_url' => route('admin.database-backup.download', [
                        'folder' => $folderLabel === 'root' ? '' : $folderLabel,
                        'file' => $file->getFilename(),
                    ]),
                ];
            }
        };

        $collectFiles($root, 'root');
        foreach ($folders as $folder) {
            $collectFiles($root . DIRECTORY_SEPARATOR . $folder, $folder);
        }

        usort($files, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return [$folders, $files];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        $units = ['KB', 'MB', 'GB', 'TB'];
        $value = $bytes / 1024;
        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'TB') {
                return number_format($value, 2) . ' ' . $unit;
            }
            $value /= 1024;
        }
        return number_format($bytes / 1024, 2) . ' KB';
    }

    public function index(Request $request): View
    {
        $this->assertSuperAdmin($request);

        [$databaseName, $tables] = $this->getDatabaseTables();
        [$folders, $backupFiles] = $this->getFoldersAndFiles();

        return view('admin.database-backup.index', compact(
            'databaseName',
            'tables',
            'folders',
            'backupFiles'
        ));
    }

    public function createFolder(Request $request): JsonResponse
    {
        $this->assertSuperAdmin($request);

        $validated = $request->validate([
            'folder_name' => ['required', 'string', 'max:60', 'regex:/^[a-zA-Z0-9_-]+$/'],
        ], [
            'folder_name.regex' => 'Folder name may only contain letters, numbers, hyphens (-), and underscores (_).',
        ]);

        $folder = $this->sanitizeFolderName($validated['folder_name']);
        $targetDir = $this->backupRootPath() . DIRECTORY_SEPARATOR . $folder;

        if (File::isDirectory($targetDir)) {
            return response()->json([
                'success' => false,
                'message' => "Folder '{$folder}' already exists.",
            ], 422);
        }

        File::makeDirectory($targetDir, 0755, true);
        [$folders, $backupFiles] = $this->getFoldersAndFiles();

        return response()->json([
            'success' => true,
            'message' => "Backup folder '{$folder}' created successfully.",
            'folder' => $folder,
            'folders' => $folders,
            'files' => $backupFiles,
        ]);
    }

    public function generate(Request $request): BinaryFileResponse|JsonResponse
    {
        $this->assertSuperAdmin($request);

        $validated = $request->validate([
            'scope' => ['required', 'in:full,individual'],
            'tables' => ['nullable', 'array'],
            'tables.*' => ['string'],
            'delivery' => ['required', 'in:local,server,both'],
            'folder' => ['nullable', 'string', 'max:60'],
            'new_folder' => ['nullable', 'string', 'max:60'],
        ]);

        [$databaseName, $allTables] = $this->getDatabaseTables();
        $validTableNames = array_column($allTables, 'name');

        if ($validated['scope'] === 'full') {
            $selectedTables = $validTableNames;
        } else {
            $requested = array_values(array_unique($validated['tables'] ?? []));
            $selectedTables = array_values(array_intersect($requested, $validTableNames));
            if (empty($selectedTables)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select at least one table for individual backup.',
                ], 422);
            }
        }

        $folder = '';
        if (in_array($validated['delivery'], ['server', 'both'], true)) {
            if (!empty($validated['new_folder'])) {
                $folder = $this->sanitizeFolderName($validated['new_folder']);
                $newDir = $this->backupRootPath() . DIRECTORY_SEPARATOR . $folder;
                if (!File::isDirectory($newDir)) {
                    File::makeDirectory($newDir, 0755, true);
                }
            } elseif (!empty($validated['folder'])) {
                $folder = $this->sanitizeFolderName($validated['folder']);
                $existingDir = $this->backupRootPath() . DIRECTORY_SEPARATOR . $folder;
                if ($folder !== '' && !File::isDirectory($existingDir)) {
                    File::makeDirectory($existingDir, 0755, true);
                }
            }
        }

        $timestamp = now()->format('Y-m-d_His');
        if ($validated['scope'] === 'full') {
            $filename = "backup_{$databaseName}_full_{$timestamp}.sql";
        } elseif (count($selectedTables) === 1) {
            $filename = "backup_{$selectedTables[0]}_{$timestamp}.sql";
        } else {
            $count = count($selectedTables);
            $filename = "backup_{$count}_tables_{$timestamp}.sql";
        }

        if ($validated['delivery'] === 'local') {
            $tempDir = storage_path('app/temp-backups');
            if (!File::isDirectory($tempDir)) {
                File::makeDirectory($tempDir, 0755, true);
            }
            $filePath = $tempDir . DIRECTORY_SEPARATOR . $filename;
            $this->writeSqlDump($filePath, $databaseName, $selectedTables);

            return response()->download($filePath, $filename, [
                'Content-Type' => 'application/sql',
            ])->deleteFileAfterSend(true);
        }

        $targetDir = $this->backupRootPath() . ($folder !== '' ? DIRECTORY_SEPARATOR . $folder : '');
        $filePath = $targetDir . DIRECTORY_SEPARATOR . $filename;
        $this->writeSqlDump($filePath, $databaseName, $selectedTables);

        [$folders, $backupFiles] = $this->getFoldersAndFiles();
        $downloadUrl = route('admin.database-backup.download', [
            'folder' => $folder,
            'file' => $filename,
        ]);

        return response()->json([
            'success' => true,
            'message' => $validated['delivery'] === 'both'
                ? "Backup saved to server" . ($folder !== '' ? " folder '{$folder}'" : '') . " and download started."
                : "Backup saved to server" . ($folder !== '' ? " folder '{$folder}'" : '') . " successfully.",
            'filename' => $filename,
            'folder' => $folder === '' ? 'root' : $folder,
            'download_url' => $downloadUrl,
            'auto_download' => $validated['delivery'] === 'both',
            'folders' => $folders,
            'files' => $backupFiles,
        ]);
    }

    public function download(Request $request): BinaryFileResponse
    {
        $this->assertSuperAdmin($request);

        $file = basename((string) $request->query('file', ''));
        $folder = $this->sanitizeFolderName((string) $request->query('folder', ''));

        if ($file === '' || !str_ends_with(strtolower($file), '.sql')) {
            abort(404, 'Backup file not found.');
        }

        $root = realpath($this->backupRootPath());
        $target = realpath(
            $this->backupRootPath()
            . ($folder !== '' ? DIRECTORY_SEPARATOR . $folder : '')
            . DIRECTORY_SEPARATOR . $file
        );

        if (!$root || !$target || !str_starts_with($target, $root) || !File::isFile($target)) {
            abort(404, 'Backup file not found.');
        }

        return response()->download($target, $file, [
            'Content-Type' => 'application/sql',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->assertSuperAdmin($request);

        $file = basename((string) $request->input('file', ''));
        $folder = $this->sanitizeFolderName((string) $request->input('folder', ''));

        if ($file === '' || !str_ends_with(strtolower($file), '.sql')) {
            return response()->json(['success' => false, 'message' => 'Invalid file name.'], 422);
        }

        $root = realpath($this->backupRootPath());
        $target = realpath(
            $this->backupRootPath()
            . ($folder !== '' ? DIRECTORY_SEPARATOR . $folder : '')
            . DIRECTORY_SEPARATOR . $file
        );

        if (!$root || !$target || !str_starts_with($target, $root) || !File::isFile($target)) {
            return response()->json(['success' => false, 'message' => 'Backup file not found.'], 404);
        }

        File::delete($target);
        [$folders, $backupFiles] = $this->getFoldersAndFiles();

        return response()->json([
            'success' => true,
            'message' => "Deleted backup file '{$file}'.",
            'folders' => $folders,
            'files' => $backupFiles,
        ]);
    }

    private function writeSqlDump(string $filePath, string $databaseName, array $tables): void
    {
        @set_time_limit(0);
        $pdo = DB::connection()->getPdo();
        $handle = fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Unable to open backup file for writing: {$filePath}");
        }

        try {
            $header = "-- Hindustan Real Estate ERP Database Backup\n"
                . "-- Database: `{$databaseName}`\n"
                . "-- Generated at: " . now()->toDateTimeString() . "\n"
                . "-- Generated by: " . (auth()->user()?->name ?? 'Super Admin') . "\n\n"
                . "SET NAMES utf8mb4;\n"
                . "SET FOREIGN_KEY_CHECKS = 0;\n\n";
            fwrite($handle, $header);

            foreach ($tables as $table) {
                $escapedTable = str_replace('`', '``', $table);
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- Table structure for `{$escapedTable}`\n");
                fwrite($handle, "-- --------------------------------------------------------\n\n");
                fwrite($handle, "DROP TABLE IF EXISTS `{$escapedTable}`;\n");

                $createStmt = $pdo->query("SHOW CREATE TABLE `{$escapedTable}`");
                $createRow = $createStmt->fetch(\PDO::FETCH_NUM);
                if ($createRow && isset($createRow[1])) {
                    fwrite($handle, $createRow[1] . ";\n\n");
                }

                $dataStmt = $pdo->query("SELECT * FROM `{$escapedTable}`");
                $batch = [];
                $columnListSql = null;

                while ($row = $dataStmt->fetch(\PDO::FETCH_ASSOC)) {
                    if ($columnListSql === null) {
                        $cols = array_map(
                            fn ($c) => '`' . str_replace('`', '``', (string) $c) . '`',
                            array_keys($row)
                        );
                        $columnListSql = implode(', ', $cols);
                    }

                    $vals = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $vals[] = 'NULL';
                        } elseif (is_int($value) || is_float($value)) {
                            $vals[] = (string) $value;
                        } else {
                            $vals[] = $pdo->quote((string) $value);
                        }
                    }
                    $batch[] = '(' . implode(', ', $vals) . ')';

                    if (count($batch) >= 250) {
                        fwrite(
                            $handle,
                            "INSERT INTO `{$escapedTable}` ({$columnListSql}) VALUES\n"
                            . implode(",\n", $batch) . ";\n"
                        );
                        $batch = [];
                    }
                }

                if (!empty($batch) && $columnListSql !== null) {
                    fwrite(
                        $handle,
                        "INSERT INTO `{$escapedTable}` ({$columnListSql}) VALUES\n"
                        . implode(",\n", $batch) . ";\n"
                    );
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            fclose($handle);
        }
    }
}
