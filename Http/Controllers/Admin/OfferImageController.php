<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\OfferImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class OfferImageController extends Controller
{
    public function index()
    {
        $images = OfferImage::all();
        return view('admin.offer-image.index', compact('images'));
    }

    public function create()
    {
        return view('admin.offer-image.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'status' => 'required',
        ]);

        $imagePath = $request->image->store('offer-images', 'public');

        OfferImage::create([
            'title' => $request->title,
            'image' => $imagePath,
            'link' => $request->link,
            'status' => $request->status,
        ]);

        return redirect()->route('admin.manage-offer-images.index')->with('success', 'Image uploaded successfully.');
    }

    public function edit($imageId)
    {
        $image = OfferImage::findOrFail($imageId);
        return view('admin.offer-image.edit', compact('image'));
    }

    public function update(Request $request, $imageId)
    {
        $request->validate([
            'title' => 'required',
            'image' => 'image|mimes:jpeg,png,jpg|max:2048',
            'status' => 'required',
        ]);
        $image = OfferImage::findOrFail($imageId);
        if ($request->hasFile('image')) {
            if (isset($image->image) && Storage::disk('public')->exists($image->image)) {
                Storage::disk('public')->delete($image->image);
            }

            $imagePath = $request->image->store('offer-images', 'public');
            $image->image = $imagePath;
        }

        $image->title = $request->title;
        $image->link = $request->link;
        $image->status = $request->status;
        $image->save();

        return redirect()->route('admin.manage-offer-images.index')->with('success', 'Image updated successfully.');
    }

    public function destroy($imageId)
    {
        
        try {
            $image = OfferImage::findOrFail($imageId);
            if (isset($image->image) && Storage::disk('public')->exists($image->image)) {
                Storage::disk('public')->delete($image->image);
            }
    
            $image->delete();
            return response()->json([
                'success' => true,
            ]);
        } catch(\Exception $ex) {
            return response()->json([
                'success' => false,
                'msgText' => $ex->getMessage(),
            ]);
        }
       
    }
}
