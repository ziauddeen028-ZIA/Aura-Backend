<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private function compress(string $src, string $dest, int $quality = 75): void
    {
        $info = getimagesize($src);
        if ($info === false) return;
        [$w, $h] = $info;
        $img = match ($info['mime']) {
            'image/jpeg' => imagecreatefromjpeg($src),
            'image/png'  => imagecreatefrompng($src),
            'image/webp' => imagecreatefromwebp($src),
            default      => null,
        };
        if (!$img) return;
        $maxW = 1200;
        if ($w > $maxW) {
            $nw = $maxW; $nh = (int) round($h * $maxW / $w);
            $resized = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img); $img = $resized;
        }
        imagejpeg($img, $dest, $quality);
        imagedestroy($img);
    }

    public function index() { return Product::with(['images','variants'])->get(); }
    public function show(Product $product) { return $product->load(['images','variants']); }

    public function store(Request $r)
    {
        if (isset($_FILES['images'])) {
            foreach ($_FILES['images']['error'] as $err) {
                \Illuminate\Support\Facades\Log::info('Upload error code: ' . $err);
            }
        }
        $r->validate([
            'name' => 'required|string',
            'price' => 'required|numeric',
            'images' => 'nullable|array|max:5',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $p = Product::create([
            'name' => $r->name,
            'slug' => Str::slug($r->name) . '-' . uniqid(),
            'description' => $r->description,
            'price' => $r->price,
        ]);
        if ($r->hasFile('images')) {
            foreach ($r->file('images') as $i => $file) {
                $name = 'products/' . uniqid() . '.jpg';
                $tmp = tempnam(sys_get_temp_dir(), 'img');
                $this->compress($file->getRealPath(), $tmp);
                $data = file_get_contents($tmp);
                $bucket = env('SUPABASE_BUCKET', 'products');
                $url = env('SUPABASE_URL') . '/storage/v1/object/' . $bucket . '/' . $name;
                \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
                    'Content-Type' => 'image/jpeg',
                ])->withBody($data, 'image/jpeg')->post($url);
                $public = env('SUPABASE_URL') . '/storage/v1/object/public/' . $bucket . '/' . $name;
                ProductImage::create(['product_id' => $p->id, 'path' => $public, 'is_primary' => $i === 0]);
                @unlink($tmp);
            }
        }
        $sizes = $r->input('sizes', []);
        $colors = $r->input('colors', []);
        if (is_string($sizes)) $sizes = array_map('trim', explode(',', $sizes));
        if (is_string($colors)) $colors = array_map('trim', explode(',', $colors));
        if (empty($sizes)) $sizes = [''];
        if (empty($colors)) $colors = [''];
        foreach ($sizes as $s) foreach ($colors as $c) {
            \App\Models\Variant::create(['product_id'=>$p->id,'size'=>$s,'color'=>$c,'stock'=>10]);
        }
        return response()->json($p->load(['images','variants']), 201);
    }

    public function update(Request $r, Product $product) {
        $product->update($r->only(['name','description','price']));
        return $product->load(['images','variants']);
    }
    public function destroy(Product $product) { $product->delete(); return response()->noContent(); }
}
