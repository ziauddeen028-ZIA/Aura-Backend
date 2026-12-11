<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Models\UserToken;
class CheckUserToken {
  public function handle(Request $request, Closure $next) {
    $token = $request->bearerToken();
    if (!$token || !UserToken::where('token',$token)->exists()) {
      return response()->json(['message'=>'Unauthenticated'],401);
    }
    return $next($request);
  }
}
