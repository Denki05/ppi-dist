<?php

namespace App\Services\DesignDrive;

use Illuminate\Http\UploadedFile;

class DesignDriveClient
{
    protected function config($key, $default = null)
    {
        return config('design_drive.' . $key, $default);
    }

    protected function key()
    {
        return (string) config('modules.sso.key', '');
    }

    protected function signature($timestamp, $checksum)
    {
        return hash_hmac('sha256', 'TRS|' . $timestamp . '|' . $checksum, $this->key());
    }

    /**
     * Kirim satu file ke Design Drive.
     *
     * @return array
     *
     * @throws DesignDriveException
     */
    public function upload($folderPath, UploadedFile $file, $replace, $uploadedBy)
    {
        $url = $this->config('base_url') . $this->config('upload_path');

        $checksum = hash_file('sha256', $file->getRealPath());
        $timestamp = time();

        // UploadController@upload memakai basePath 01_PRODUCTS, jadi path harus relatif terhadapnya.
        $post = [
            'path' => $this->relativePath($folderPath),
            'replace' => $replace ? '1' : '0',
            'uploaded_by' => (string) $uploadedBy,
            'checksum' => $checksum,
            'file' => new \CURLFile(
                $file->getRealPath(),
                $file->getMimeType(),
                $file->getClientOriginalName()
            ),
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $post,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $this->config('timeout', 30),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'X-Module: TRS',
                'X-Timestamp: ' . $timestamp,
                'X-Signature: ' . $this->signature($timestamp, $checksum),
            ],
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new DesignDriveException(
                'Design Drive tidak merespons. Coba lagi atau hubungi IT.',
                'CONNECTION_FAILED'
            );
        }

        $decoded = json_decode($body, true);

        if ($status >= 200 && $status < 300 && is_array($decoded) && !empty($decoded['success'])) {
            return $decoded;
        }

        $code = is_array($decoded) && isset($decoded['code']) ? $decoded['code'] : 'INTERNAL_ERROR';
        $message = is_array($decoded) && isset($decoded['message'])
            ? $decoded['message']
            : 'Design Drive menolak unggahan.';

        throw new DesignDriveException($message, $code);
    }

    /**
     * Daftar file pada satu folder Drive.
     *
     * @return array
     */
    public function listFiles($folderPath)
    {
        $relative = $this->relativePath($folderPath);

        $url = $this->config('base_url') . '/api/list?path=' . urlencode(base64_encode($relative));

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $this->config('timeout', 30),
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 300) {
            return [];
        }

        $decoded = json_decode($body, true);

        if (!is_array($decoded)) {
            return [];
        }

        $files = [];

        foreach ($decoded as $item) {
            if (!isset($item['type']) || $item['type'] !== 'file') {
                continue;
            }

            $files[] = [
                'name' => isset($item['name']) ? $item['name'] : '',
                'size' => isset($item['size']) ? (int) $item['size'] : null,
                'modified_at' => isset($item['modified_at']) ? $item['modified_at'] : null,
                'url' => isset($item['url']) ? $item['url'] : null,
            ];
        }

        return $files;
    }

    /**
     * API Drive berakar di 01_PRODUCTS, sedangkan registry memakai 01_PRODUCTS/....
     */
    public function relativePath($folderPath)
    {
        $path = trim((string) $folderPath, '/');

        if (strpos($path, '01_PRODUCTS/') === 0) {
            return substr($path, strlen('01_PRODUCTS/'));
        }

        if ($path === '01_PRODUCTS') {
            return '';
        }

        return $path;
    }

    /**
     * Ambil isi file dari Design Drive.
     *
     * @return array{body: string, mime: string}
     *
     * @throws DesignDriveException
     */
    public function fetch($path)
    {
        $relative = $this->relativePath($path);

        $url = $this->config('base_url') . $this->config('file_path')
            . '?path=' . urlencode(base64_encode($relative));

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $this->config('timeout', 30),
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $mime = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($body === false || $status < 200 || $status >= 300) {
            throw new DesignDriveException(
                'File tidak dapat diambil dari Design Drive.',
                'FILE_UNAVAILABLE'
            );
        }

        return [
            'body' => $body,
            'mime' => $mime !== '' ? $mime : 'application/octet-stream',
        ];
    }
}
