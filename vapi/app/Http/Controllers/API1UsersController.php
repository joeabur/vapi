<?php

namespace App\Http\Controllers;

use App\Models\API1Users;
use Illuminate\Http\Request;
use App\CustomClasses\CustomHeaderAuth;

class API1UsersController extends Controller
{
    public function show(Request $request, $id)
    {
        if ($request->hasHeader('Authorization-Token') && $request->header('Authorization-Token') != "") {
            $creds = new CustomHeaderAuth($request->header('Authorization-Token'));
            $authUser = API1Users::where('username', $creds->getUsername())
                ->where('password', $creds->getPassword())
                ->first();

            if (!$authUser) {
                return response()->json(["success" => "false", "cause" => "usernameOrPasswordIncorrect"], 403);
            }

            if ((int) $authUser->id !== (int) $id) {
                return response()->json(["success" => "false", "cause" => "unauthorizedObjectAccess"], 403);
            }

            return $authUser;
        }

        return response()->json(["success" => "false", "cause" => "authHeaderNotSet"], 403);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'password' => 'required|string|min:6',
            'course' => 'sometimes|string|max:255',
        ]);

        return API1Users::create($validated);
    }

    public function update(Request $request, $id)
    {
        if ($request->hasHeader('Authorization-Token') && $request->header('Authorization-Token') != "") {
            $creds = new CustomHeaderAuth($request->header('Authorization-Token'));
            $authUser = API1Users::where('username', $creds->getUsername())
                ->where('password', $creds->getPassword())
                ->first();

            if (!$authUser) {
                return response()->json(["success" => "false", "cause" => "usernameOrPasswordIncorrect"], 401);
            }

            if ((int) $authUser->id !== (int) $id) {
                return response()->json(["success" => "false", "cause" => "unauthorizedObjectAccess"], 403);
            }

            $authUser->update($request->only(['name', 'course']));
            return $authUser;
        }

        return response()->json(["success" => "false", "cause" => "authHeaderNotSet"], 403);
    }
}
