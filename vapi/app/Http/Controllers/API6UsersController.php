<?php

namespace App\Http\Controllers;

use App\CustomClasses\CustomHeaderAuth;
use App\CustomClasses\Variables;
use App\Models\API6Users;
use Illuminate\Http\Request;

class API6UsersController extends Controller
{
    public function show(Request $request)
    {
        if ($request->hasHeader('Authorization-Token') && $request->header('Authorization-Token') != "") {
            $user = new CustomHeaderAuth($request->header('Authorization-Token'));
            $validuser = API6Users::where('username', $user->getUsername())
                ->where('password', $user->getPassword())
                ->first();

            if ($validuser) {
                if ($validuser->credit >= 100) {
                    $validuser['flag'] = base64_decode(Variables::getAPI6Flag());
                }
                return $validuser;
            }

            return response()->json(["success" => "false", "cause" => "usernameOrPasswordIncorrect"], 403);
        }

        return response()->json(["success" => "false", "cause" => "authHeaderNotSet"], 403);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        return API6Users::create($validated)->makeHidden('credit')->toArray();
    }
}
