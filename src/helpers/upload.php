<?php
function save_image(array $file, int $userId, int $recipeId): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed');
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) throw new RuntimeException('Image too large (max 2 MB)');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($types[$mime])) throw new RuntimeException('Only JPG, PNG, or WEBP images are allowed');

    $storage = supabase_storage_config();
    $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if ($storage !== null) {
        $objectPath = "user_{$userId}/recipe_{$recipeId}/{$filename}";
        $encodedPath = implode('/', array_map('rawurlencode', explode('/', $objectPath)));
        $bucket = rawurlencode($storage['bucket']);
        $contents = file_get_contents($file['tmp_name']);
        if ($contents === false) throw new RuntimeException('Could not read uploaded image');
        supabase_storage_request(
            $storage,
            'POST',
            $storage['url'] . '/storage/v1/object/' . $bucket . '/' . $encodedPath,
            $contents,
            $mime
        );
        return $storage['url'] . '/storage/v1/object/public/' . $bucket . '/' . $encodedPath;
    }

    $relative = "uploads/user_{$userId}/recipe_{$recipeId}";
    $directory = __DIR__ . '/../../public/' . $relative;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Could not create upload folder');
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('Could not save image');
    return $relative . '/' . $filename;
}

function delete_image_file(string $imagePath): bool {
    if (str_starts_with($imagePath, 'https://')) return delete_supabase_image($imagePath);
    if (!str_starts_with($imagePath, 'uploads/')) return true;
    $fullPath = __DIR__ . '/../../public/' . $imagePath;
    return !is_file($fullPath) || unlink($fullPath) || !is_file($fullPath);
}

function supabase_storage_config(): ?array {
    $url = rtrim((string) (getenv('SUPABASE_URL') ?: ''), '/');
    $key = (string) (getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');
    $bucket = (string) (getenv('SUPABASE_STORAGE_BUCKET') ?: '');
    if ($url === '' && $key === '' && $bucket === '') return null;
    if ($url === '' || $key === '' || $bucket === '') {
        throw new RuntimeException('Set SUPABASE_URL, SUPABASE_SERVICE_ROLE_KEY, and SUPABASE_STORAGE_BUCKET together');
    }
    if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !filter_var($url, FILTER_VALIDATE_URL)) {
        throw new RuntimeException('SUPABASE_URL must be a valid HTTPS URL');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for Supabase Storage uploads');
    }

    return ['url' => $url, 'key' => $key, 'bucket' => $bucket];
}

function supabase_storage_request(array $storage, string $method, string $url, string $body, string $contentType): void {
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $storage['key'],
            'Authorization: Bearer ' . $storage['key'],
            'Content-Type: ' . $contentType,
        ],
    ]);

    $response = curl_exec($request);
    if ($response === false) {
        $message = curl_error($request);
        curl_close($request);
        throw new RuntimeException('Supabase Storage request failed: ' . $message);
    }
    $status = (int) curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    curl_close($request);
    if ($status < 200 || $status >= 300) {
        throw new RuntimeException('Supabase Storage returned HTTP ' . $status);
    }
}

function delete_supabase_image(string $imageUrl): bool {
    try {
        $storage = supabase_storage_config();
        if ($storage === null) throw new RuntimeException('Supabase Storage is not configured');

        $parts = parse_url($imageUrl);
        $base = parse_url($storage['url']);
        $prefix = '/storage/v1/object/public/' . rawurlencode($storage['bucket']) . '/';
        if (
            $parts === false
            || $base === false
            || ($parts['host'] ?? '') !== ($base['host'] ?? '')
            || !str_starts_with($parts['path'] ?? '', $prefix)
        ) {
            throw new RuntimeException('Stored image URL does not match the configured Supabase bucket');
        }

        $encodedPath = substr($parts['path'], strlen($prefix));
        $objectPath = implode('/', array_map('rawurldecode', explode('/', $encodedPath)));
        if ($objectPath === '') throw new RuntimeException('Stored Supabase image path is empty');

        supabase_storage_request(
            $storage,
            'DELETE',
            $storage['url'] . '/storage/v1/object/' . rawurlencode($storage['bucket']),
            json_encode(['prefixes' => [$objectPath]], JSON_THROW_ON_ERROR),
            'application/json'
        );
        return true;
    } catch (Throwable $exception) {
        error_log('Could not delete Supabase recipe image: ' . $exception->getMessage());
        return false;
    }
}
