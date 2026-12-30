<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuthModel;

class AuthController extends Controller
{
    protected $authModel;

    public function __construct(AuthModel $authModel)
    {
        $this->authModel = $authModel;
    }

    public function index()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $username = $request->query('username');

        if (!$username) {
            abort(401, 'Unauthorized');
        }

        $user = $this->authModel->loginCheck($username);

        if (!$user) {
            abort(403, 'User tidak aktif');
        }

        session([
            'USER_ID_BI'   => $user->USER_ID,
            'USERNAME'     => $user->USERNAME,
            'ReportPrefix1'=> 'https://sufiportal.sfi.co.id/',
            'GROUP_ID'     => $user->GROUP_ID,
            'role'         => $user->GROUP_NAME,
            'logged_in'    => true,
        ]);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $username = trim($data['username']);
        $hash     = $this->authModel->hashPassword($data['password']);

        $status = $this->authModel->accountStatus($username, $hash);
        if ($status !== null && $status !== 0) {
            return $this->loginError($request, 'Your account has been disabled, please contact IT-DWH&BI@sfi');
        }

        $user = $this->authModel->verifyLogin($username, $hash);

        if ($user === null) {
            $fail = $this->authModel->recordFailedLogin($username);

            if ((int) ($fail->STATUS ?? 0) === 2) {
                return $this->loginError($request, 'Your account has been disabled, please contact IT-DWH&BI@sfi');
            }

            if ((int) ($fail->FAIL_PASSWORD_COUNT ?? 0) === 2) {
                return $this->loginError($request, 'Your account is blocked because of too many login attempts, please contact IT-DWH&BI@sfi.co.id');
            }

            return $this->loginError($request, 'Invalid username or password');
        }

        $this->authModel->recordSuccessfulLogin($username, $hash);

        // ID session diganti setelah login supaya tidak bisa dibajak (session fixation)
        $request->session()->regenerate();

        session([
            'USER_ID_BI'    => $user->USER_ID,
            'USERNAME'      => $user->USERNAME,
            'ReportPrefix1' => 'https://sufiportal.sfi.co.id/',
            'GROUP_ID'      => $user->GROUP_ID,
            'role'          => $user->GROUP_NAME,
            'logged_in'     => true,
        ]);

        return redirect()->route('dashboard');
    }

    private function loginError(Request $request, string $message)
    {
        return back()
            ->withInput($request->only('username'))
            ->withErrors(['login' => $message]);
    }
}