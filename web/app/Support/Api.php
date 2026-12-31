<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Satu-satunya pintu ke API Go. */
class Api
{
    public static function get(string $path, array $query = []): mixed
    {
        return self::send('get', $path, $query);
    }

    public static function post(string $path, array $data = []): mixed
    {
        return self::send('post', $path, $data);
    }

    public static function put(string $path, array $data = []): mixed
    {
        return self::send('put', $path, $data);
    }

    private static function send(string $method, string $path, array $data): mixed
    {
        $client = Http::baseUrl(config('services.inventory.url'))
            ->acceptJson()->timeout(15)->withToken((string) session('token'));

        try {
            // Body JSON kosong harus berbentuk objek, bukan array.
            $res = $client->$method($path, $method === 'get' ? $data : ($data ?: (object) []));
        } catch (ConnectionException) {
            throw new ApiException('Server stok tidak bisa dihubungi. Pastikan API Go sedang berjalan.', 503);
        }

        if ($res->failed()) {
            throw new ApiException($res->json('error') ?? 'Permintaan gagal.', $res->status());
        }

        return $res->json();
    }
}
