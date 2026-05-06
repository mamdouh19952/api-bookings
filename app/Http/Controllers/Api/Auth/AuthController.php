<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\VerifyEmailOtpRequest;
use App\Http\Resources\UserResource;
use App\Mail\VerifyEmailOtp;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{



    public function register(Request $request) {



        $errors = Validator::make($request->all(),[
            'name' => 'required|string|min:6',
            'email' => 'required|email',
            'password' => 'required|min:6'
        ]

        );
        if( $errors->fails()){
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => 'validation error',
                'errors' => $errors->errors()
            ], 422);
        }
        else{
          $hashPassword =  Hash::make($request->password);
              $otp = rand(100000, 999999);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' =>$hashPassword,
                'message' => 'OTP sent to your email, please verify.',

                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
                'is_otp_verified' => false,
            ]);
                Mail::to($user->email)->send(new VerifyEmailOtp($otp));

            $token = $user->createToken("API TOKEN")->plainTextToken ;
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'User Created Successfully',
                'token' => $token,
                'user' => $user,
                'otp' => $otp,
                'otp_expires_at' => $user->otp_expires_at,

            ], 201);
        }


    }
public function resendOtp(Request $request) {
$user = User::where('email', $request->email)->first();
if (!$user) {
    return response()->json(['message' => 'User not found'], 404);
}
$otp = rand(100000, 999999);
$user->update([
    'otp' => $otp,
    'otp_expires_at' => now()->addMinutes(10),
]);
Mail::to($user->email)->send(new VerifyEmailOtp($otp));
return response()->json([
    'status' => true,
    'success' => true,
    'message' => 'OTP resent successfully',
    'otp' => $otp,
    'otp_expires_at' => $user->otp_expires_at,
], 200);

}


    public function verifyEmailOtp(VerifyEmailOtpRequest $request) {

       $request->validated();


         $user = User::where('email', $request->email)->first();
         if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }

    if ($user->is_otp_verified) {
        return response()->json(['message' => 'Already verified']);
    }

    if ($user->otp !== $request->otp) {
        return response()->json(['message' => 'Invalid OTP'], 422);
    }

    if (now()->isAfter($user->otp_expires_at)) {
        return response()->json(['message' => 'OTP expired'], 422);
    }

        $user->update([
            'is_otp_verified' => true,
            'otp' => null,
            'otp_expires_at' => null,
        ]);
            $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'success' => true,
            'token' => $token,
            'verified' => $user->is_otp_verified,
            'message' => 'Email verified successfully',

             'user' => new UserResource($user),
        ], 200);


    }
    public function login(LoginRequest $request) {
       $request->validated();

         $user = User::where('email', $request->email)->first();
// dd($user);
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'success' => false,     
                'message' => 'Unauthorized'
            ], 401);
        }
if ($user && !$user->is_otp_verified) {
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => 'Email not verified. Please verify your email before logging in.'
            ], 403);
        }
        $token = $user->createToken("API TOKEN")->plainTextToken ;
        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Login Successfully',
            'token' => $token,
            'user' => new UserResource  ($user),
        ], 200);

    }

public function logout(Request $request) {
    // dd($request->user());
    $request->user()->currentAccessToken()->delete();
    return response()->json([
        'status' => true,
        'success' => true,
        'message' => 'Logout Successfully',
    ], 202);
}

//



//     public function login(Request $request) {
//                 $validator = Validator::make($request->all(),[
//                 'email' => 'required|email',
//                  'password' => 'required|min:6'
//                                 ]
//                                 );
//         if( $validator->fails()){
//             return response()->json([
//                 'status' => false,
//                 'success' => false,
//                 'message' => 'validation error',
//                 'errors' => $validator->errors()
//             ], 422);
//         }



//         $user = User::where('email', $request->email)->first();

//         if (!$user || !Hash::check($request->password, $user->password)) {
//             return response()->json([
//                 'status' => false,
//                 'success' => false,
//                 'message' => 'Unauthorized'
//             ], 401);
//         }

//         $token = $user->createToken("API TOKEN")->plainTextToken ;
//         return response()->json([
//             'status' => true,
//             'success' => true,
//             'message' => 'Login Successfully',
//             'token' => $token,
//             'user' => $user
//         ], 200);
// //  $vaild=   Auth::attempt(['email' => $request->email, 'password' => $request->password]);
// //  $vaild=   Auth::attempt($request->only('email', 'password'));
// //      if(!$vaild){
// //         return response()->json([
// //             'status' => false,
// //             'success' => false,
// //             'message' => 'Unauthorized'
// //         ], 401);
// //      }
// //      else{
// //         // $user = User::where('email', $request->email)->first(); ??????
// //         $user=Auth::user();
// //         $token = $user->createToken("API TOKEN")->plainTextToken ;
// //         return response()->json([
// //             'status' => true,
// //             'success' => true,
// //             'message' => 'Login Successfully',
// //             'token' => $token,
// //             'user' => $user
// //         ], 200);
// //      }
//     }




     // public function logout(Request $request) {
    //     $request->user()->currentAccessToken()->delete();
    //     return response()->json([
    //         'status' => true,
    //         'success' => true,
    //         'message' => 'Logout Successfully',
    //     ], 200);
    // }
}
