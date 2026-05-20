<?php

namespace App\Http\Controllers\Admin\Homepage;

use App\Http\Controllers\Controller;
use App\Introduction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class IntroductionController extends Controller
{
    public function index()
    {
        $introduction = Introduction::first();
        return view('admin.homepage.manage-introduction')->with([
            'introduction' => $introduction,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            // 'video_code' => 'nullable',
            'content' => 'required',
            'image' => ['nullable','image','mimes:jpg,png,jpeg'],
        ]);
        try {
            $data=array(
                'title' => $request->title,
                'video_code' => $request->video_code,
                'content' => $request->content,
                'button_link' => $request->button_link,
                'button_name' => $request->button_name,
            );
            if($request->hasFile('image')) {
                $stored_image = $request->image->store('introduction');
                $extension = pathinfo(storage_path($stored_image), PATHINFO_EXTENSION);
                $image_name = public_path('storage/'.$stored_image);
                if(in_array($extension,['jpeg','jpg'])) {
                    $image = imagecreatefromjpeg($image_name);
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);
                    if(imagewebp($image, str_replace($extension, 'webp', $image_name))) {
                        $data['image'] = str_replace($extension, 'webp', $stored_image);
                    }
                    imagedestroy($image);
                    Storage::delete($stored_image);
                } elseif ($extension == 'png') {
                    $image = imagecreatefrompng($image_name);
                    imagepalettetotruecolor($image);
                    imagealphablending($image, true);
                    imagesavealpha($image, true);
                    if(imagewebp($image, str_replace($extension, 'webp', $image_name))) {
                        $data['image'] = str_replace($extension, 'webp', $stored_image);
                    }
                    imagedestroy($image);
                    Storage::delete($stored_image);
                } else {
                    $data['image'] = $stored_image;
                }
                $introduction = Introduction::first();
                if(isset($introduction)) {
                    if(isset($introduction->image) && Storage::Exists($introduction->image)) {
                        Storage::delete($introduction->image);
                    }
                }
            }
            Introduction::updateOrCreate(['id'=>1],$data);
            return redirect(route('admin.homepage.manage-introduction.index'))->with('success','Successfull');
        } catch(\Exception $ex) {
            dd($ex->getMessage());
            return redirect(route('admin.homepage.manage-introduction.index'))->with('error',$ex->getMessage());
        }
    }
}
