<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model {
  protected $fillable = ['name','slug','description','price','category_id'];
  public function images(): HasMany { return $this->hasMany(ProductImage::class); }
  public function variants(): HasMany { return $this->hasMany(Variant::class); }
}
