<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class CartController extends Controller {
  public function show(Request $r) { return $r->user()->cart()->with('items.product')->firstOrCreate([]); }
}
