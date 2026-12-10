<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Variant extends Model {
  protected $fillable = ['product_id','size','color','stock','price_override'];
}
