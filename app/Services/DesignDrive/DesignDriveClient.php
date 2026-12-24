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
            CURLOPT_CONNECTTIMEOUT => (int) $this->config('connect_timeout', 5),
            CURLOPT_HTTPHEADER => [
                'X-Module: TRS',
                'X-Timestamp: ' . $timestamp,
                'X-Signature: ' . $this->signature($timestamp, $checksum),
            ],
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $errno !== 0) {
            throw new DesignDriveException(
                'Design Drive tidak merespons. Coba lagi atau hubungi IT.',
                $errno === CURLE_OPERATION_TIMEDOUT ? 'DRIVE_TIMEOUT' : 'CONNECTION_FAILED'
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
     *
     * @throws DesignDriveException
     */
    public function listFiles($folderPath)
    {
        $result = $this->listFilesMany([$folderPath]);

        if (!empty($result['errors'][$folderPath])) {
            throw new DesignDriveException(
                'Daftar file tidak dapat diambil dari Design Drive.',
                $result['errors'][$folderPath]
            );
        }

        return isset($result['files'][$folderPath]) ? $result['files'][$folderPath] : [];
    }

    /**
     * Ambil daftar file dari beberapa folder sekaligus secara paralel.
     * Error per folder dikembalikan di key 'errors' agar satu folder gagal
     * tidak menggagalkan folder lain.
     *
     * @return array{files: array, errors: array}
     */
    public function listFilesMany(array $folders)
    {
        $folders = array_values(array_unique(array_map('strval', $folders)));
        $result = ['files' => [], 'errors' => []];

        foreach ($folders as $folder) {
            $result['files'][$folder] = [];
        }

        if (count($folders) === 0) {
            return $result;
        }

        $mh = curl_multi_init();

        if ($mh === false) {
            foreach ($folders as $folder) {
                $result['errors'][$folder] = 'DRIVE_UNAVAILABLE';
            }

            return $result;
        }

        $listTimeout = (int) $this->config('list_timeout', 8);
        $connectTimeout = (int) $this->config('connect_timeout', 5);
        $handles = [];

        foreach ($folders as $folder) {
            $relative = $this->relativePath($folder);
            $url = $this->config('base_url') . '/api/list?path=' . urlencode(base64_encode($relative));

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $listTimeout,
                CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$folder] = $ch;
        }

        do {
            $mrc = curl_multi_exec($mh, $active);

            if ($active) {
                if (curl_multi_select($mh, 1.0) === -1) {
                    usleep(100000);
                }
            }
        } while ($active && $mrc === CURLM_OK);

        foreach ($handles as $folder => $ch) {
            $errno = curl_errno($ch);
            $body = curl_multi_getcontent($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            if ($errno !== 0) {
                $result['errors'][$folder] = $errno === CURLE_OPERATION_TIMEDOUT
                    ? 'DRIVE_TIMEOUT'
                    : 'DRIVE_UNAVAILABLE';
                continue;
            }

            if ($status < 200 || $status >= 300) {
                $result['errors'][$folder] = 'DRIVE_UNAVAILABLE';
                continue;
            }

            $decoded = json_decode((string) $body, true);

            if (!is_array($decoded)) {
                $result['errors'][$folder] = 'INVALID_RESPONSE';
                continue;
            }

            $result['files'][$folder] = $this->parseList($decoded);
        }

        curl_multi_close($mh);

        return $result;
    }

    protected function parseList(array $decoded)
    {
        $files = [];

        foreach ($decoded as $item) {
            if (!is_array($item) || !isset($item['type']) || $item['type'] !== 'file') {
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
            CURLOPT_CONNECTTIMEOUT => (int) $this->config('connect_timeout', 5),
        ]);

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $mime = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($body === false || $errno !== 0 || $status < 200 || $status >= 300) {
            throw new DesignDriveException(
                'File tidak dapat diambil dari Design Drive.',
                $errno === CURLE_OPERATION_TIMEDOUT ? 'DRIVE_TIMEOUT' : 'FILE_UNAVAILABLE'
            );
        }

        return [
            'body' => $body,
            'mime' => $mime !== '' ? $mime : 'application/octet-stream',
        ];
    }
}
