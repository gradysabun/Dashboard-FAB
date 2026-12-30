<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class AuthModel
{
    public function loginCheck($username)
    {
        $result = DB::select(
            'EXEC SP_GET_LOGIN_FILTER ?, ?',
            ['', $username]
        );

        return $result[0] ?? null;
    }
    /** Hash password sesuai database lama: sha256(md5(password)). */
    public function hashPassword(string $password): string
    {
        return hash('sha256', md5($password));
    }

    /** Status akun: 0 = aktif. Null kalau username tidak ditemukan. */
    public function accountStatus(string $username, string $hash): ?int
    {
        $row = DB::select('SET NOCOUNT ON; EXEC SP_LOGIN_CHECK_STATUS_NEW ?, ?', [$username, $hash])[0] ?? null;

        return $row ? (int) $row->STATUS : null;
    }

    /** Data user kalau username dan password cocok, selain itu null. */
    public function verifyLogin(string $username, string $hash): ?object
    {
        return DB::select('SET NOCOUNT ON; EXEC SP_LOGIN_CHECK_V1 ?, ?', [$username, $hash])[0] ?? null;
    }

    /** Catat login berhasil: update last login dan reset hitungan gagal. */
    public function recordSuccessfulLogin(string $username, string $hash): void
    {
        DB::statement('SET NOCOUNT ON; EXEC SP_LOGIN_UPDATE_NEW ?, ?', [$username, $hash]);
    }

    /** Tambah hitungan gagal. Mengembalikan STATUS dan FAIL_PASSWORD_COUNT. */
    public function recordFailedLogin(string $username): ?object
    {
        return DB::select('SET NOCOUNT ON; EXEC SP_LOGIN_FAIL_PASSWORD_COUNT_V ?', [$username])[0] ?? null;
    }
}