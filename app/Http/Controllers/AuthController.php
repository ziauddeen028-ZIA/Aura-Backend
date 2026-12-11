<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $r) {
        $r->validate(['name'=>'required','email'=>'required|email|unique:users','password'=>'required|min:6']);
        $u = User::create(['name'=>$r->name,'email'=>$r->email,'password'=>Hash::make($r->password)]);
        $token = Str::random(60);
        UserToken::create(['user_id'=>$u->id,'token'=>$token]);
        return response()->json(['user'=>$u,'token'=>$token], 201);
    }
    public function login(Request $r) {
        $r->validate(['email'=>'required|email','password'=>'required']);
        $u = User::where('email',$r->email)->first();
        if (!$u || !Hash::check($r->password,$u->password)) return response()->json(['message'=>'Invalid credentials'],401);
        $token = Str::random(60);
        UserToken::create(['user_id'=>$u->id,'token'=>$token]);
        return response()->json(['user'=>$u,'token'=>$token]);
    }
    public function me(Request $r) {
        $token = $r->bearerToken();
        $ut = UserToken::where('token',$token)->first();
        if (!$ut) return response()->json(['message'=>'Unauthenticated'],401);
        return $ut->user;
    }
    public function logout(Request $r) {
        $token = $r->bearerToken();
        UserToken::where('token',$token)->delete();
        return response()->noContent();
    }
}
