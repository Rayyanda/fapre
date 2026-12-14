<?php

namespace App\Services;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class GoogleDriveService
{
    protected ?Drive $drive = null;

    protected function drive(): Drive
    {
        if ($this->drive) {
            return $this->drive;
        }

        $client = new Client();
        $client->setClientId(config('services.google_drive.client_id'));
        $client->setClientSecret(config('services.google_drive.client_secret'));
        $client->setScopes([Drive::DRIVE]);

        $token = Cache::remember('gdrive_access_token', 3000, function () use ($client) {
            return $client->fetchAccessTokenWithRefreshToken(config('services.google_drive.refresh_token'));
        });

        if (isset($token['error'])) {
            Cache::forget('gdrive_access_token');
            throw new \RuntimeException('Gagal autentikasi Google Drive: ' . ($token['error_description'] ?? $token['error']));
        }

        $client->setAccessToken($token);

        return $this->drive = new Drive($client);
    }

    public function createFolder(string $name, ?string $parentId = null): string
    {
        $meta = new DriveFile([
            'name' => $name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents' => [$parentId ?? config('services.google_drive.root_folder_id')],
        ]);

        return $this->drive()->files->create($meta, ['fields' => 'id'])->id;
    }

    public function upload(UploadedFile $file, string $parentId): DriveFile
    {
        $meta = new DriveFile([
            'name' => $file->getClientOriginalName(),
            'parents' => [$parentId],
        ]);

        return $this->drive()->files->create($meta, [
            'data' => file_get_contents($file->getRealPath()),
            'mimeType' => $file->getMimeType() ?: 'application/octet-stream',
            'uploadType' => 'multipart',
            'fields' => 'id,name,mimeType,size,webViewLink',
        ]);
    }

    public function download(string $fileId)
    {
        return $this->drive()->files->get($fileId, ['alt' => 'media']);
    }

    public function trash(string $fileId): void
    {
        $this->drive()->files->update($fileId, new DriveFile(['trashed' => true]));
    }
}
