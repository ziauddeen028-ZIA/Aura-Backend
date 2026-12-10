<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class AdminToken {
  public function handle(Request $request, Closure $next) {
    if ($request->header('X-Admin-Token') !== env('ADMIN_TOKEN', 'secret123')) {
      return response()->json(['message'=>'Unauthorized'], 401);
    }
    return $next($request);
  }
}
