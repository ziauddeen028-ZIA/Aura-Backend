<?php
namespace App\Http\Controllers;
use App\Models\Enquiry;
use Illuminate\Http\Request;
class EnquiryController extends Controller {
  public function store(Request $r) {
    $r->validate(['name'=>'required','email'=>'required|email','mobile'=>'required','message'=>'nullable']);
    return Enquiry::create($r->only(['name','email','mobile','product_id','message']));
  }
  public function index() { return Enquiry::latest()->get(); }
}
