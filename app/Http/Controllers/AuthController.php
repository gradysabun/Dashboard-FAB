<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuthModel;
use Illuminate\Support\Facades\Validator;
use PDOException;

class AuthController extends Controller
{
    private const LOGIN_ERROR_MESSAGE = "Username and Password doesn't match.";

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
            return redirect()->route('login')
                ->withErrors(['login' => self::LOGIN_ERROR_MESSAGE]);
        }

        try {
            $user = $this->authModel->loginCheck($username);
        } catch (PDOException $exception) {
            report($exception);

            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors(['login' => self::LOGIN_ERROR_MESSAGE]);
        }

        if (!$user) {
            return redirect()->route('login')
                ->withInput(['username' => $username])
                ->withErrors(['login' => self::LOGIN_ERROR_MESSAGE]);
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
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        if ($validator->fails()) {
            return $this->loginError($request);
        }

        $data = $validator->validated();
        $username = trim($data['username']);
        $hash     = $this->authModel->hashPassword($data['password']);

        try {
            $status = $this->authModel->accountStatus($username, $hash);
            if ($status !== null && $status !== 0) {
                return $this->loginError($request);
            }

            $user = $this->authModel->verifyLogin($username, $hash);

            if ($user === null) {
                $fail = $this->authModel->recordFailedLogin($username);

                if ((int) ($fail->STATUS ?? 0) === 2) {
                    return $this->loginError($request);
                }

                if ((int) ($fail->FAIL_PASSWORD_COUNT ?? 0) === 2) {
                    return $this->loginError($request);
                }

                return $this->loginError($request);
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
        } catch (PDOException $exception) {
            report($exception);

            return $this->loginError($request);
        }
    }

    private function loginError(Request $request)
    {
        return back()
            ->withInput($request->only('username'))
            ->withErrors(['login' => self::LOGIN_ERROR_MESSAGE]);
    }
}