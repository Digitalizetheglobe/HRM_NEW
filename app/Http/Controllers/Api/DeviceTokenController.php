<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceTokenController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'device_token' => 'required|string'
        ]);

        $user = Auth::user();
        if ($user) {
            $user->device_token = $request->device_token;
            $user->save();

            if (\Illuminate\Support\Facades\Schema::hasTable('fcm_tokens')) {
                \App\Models\FcmToken::updateOrCreate(
                    ['token' => $request->device_token],
                    [
                        'user_id' => $user->id,
                        'device_type' => 'android',
                    ]
                );
            }

            return response()->json(['success' => true, 'message' => 'Device token saved successfully.']);
        }

        return response()->json(['success' => false, 'message' => 'User not authenticated.'], 401);
    }
}
