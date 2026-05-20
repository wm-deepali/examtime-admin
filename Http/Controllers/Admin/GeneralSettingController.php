<?php

namespace App\Http\Controllers\Admin;

use App\GeneralSetting;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GeneralSettingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $general_setting = GeneralSetting::first();
        return view('admin.general-setting.manage-general-setting')->with([
            'general_setting' => $general_setting
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
{
    $request->validate([
        'header_contact_number'   => 'nullable',
        'header_whatsapp_number'  => 'nullable',
        'header_email'            => 'nullable',

        // NEW header title/content fields
        'header_title'            => 'nullable|string|max:255',
        'header_content'          => 'nullable|string',

        'footer_contact_number'   => 'nullable',
        'footer_whatsapp_number'  => 'nullable',
        'footer_email'            => 'nullable',
        'footer_address'          => 'nullable',
        'footer_copyright'        => 'nullable',

        // NEW footer title/content fields
        'footer_title'            => 'nullable|string|max:255',
        'footer_content'          => 'nullable|string',

        'footer_menu_1'           => 'nullable',
        'footer_menu_2'           => 'nullable',
        'footer_menu_3'           => 'nullable',

        'facebook'                => 'nullable',
        'twitter'                 => 'nullable',
        'instagram'               => 'nullable',
        'linkedin'                => 'nullable',
        'youtube'                 => 'nullable',

        // Allow webp + optional
        'header_image'            => 'nullable|image|mimes:jpg,jpeg,png,gif,webp',
        'footer_image'            => 'nullable|image|mimes:jpg,jpeg,png,gif,webp',
        'favicon'                 => 'nullable|image|mimes:jpg,jpeg,png,gif,webp',
    ]);

    try{
        $general_setting = GeneralSetting::first();

        $data = [
            // HEADER
            'header_contact_number'  => $request->header_contact_number,
            'header_whatsapp_number' => $request->header_whatsapp_number,
            'header_email'           => $request->header_email,
            'header_title'           => $request->header_title,
            'header_content'         => $request->header_content,

            // FOOTER
            'footer_contact_number'  => $request->footer_contact_number,
            'footer_whatsapp_number' => $request->footer_whatsapp_number,
            'footer_email'           => $request->footer_email,
            'footer_address'         => $request->footer_address,
            'footer_copyright'       => $request->footer_copyright,
            'footer_title'           => $request->footer_title,
            'footer_content'         => $request->footer_content,
            'footer_menu_1'          => $request->footer_menu_1,
            'footer_menu_2'          => $request->footer_menu_2,
            'footer_menu_3'          => $request->footer_menu_3,

            // SOCIAL
            'facebook'               => $request->facebook ?? null,
            'twitter'                => $request->twitter ?? null,
            'instagram'              => $request->instagram ?? null,
            'linkedin'               => $request->linkedin ?? null,
            'youtube'                => $request->youtube ?? null,
            'pinterest'              => $request->pinterest ?? null,
            'rss_feeds'              => $request->rss_feeds ?? null,

            'header_script'          => $request->header_script ?? null,
        ];

        if($request->hasFile('header_image')) {
            $data['header_image'] = $request->header_image->store('general-setting');
        }
        if($request->hasFile('footer_image')) {
            $data['footer_image'] = $request->footer_image->store('general-setting');
        }
        if($request->hasFile('favicon')) {
            $data['favicon'] = $request->favicon->store('general-setting');
        }

        // TYPE ARRAY HANDLING
        $datas = [];
        foreach ($request->typearray as $key => $type) {
            $datas[$type] = $request->has($type) ? 'yes' : 'no';
        }
        $data['data'] = $datas;

        GeneralSetting::updateOrCreate(['id'=>1], $data);

        return redirect(route('admin.manage-general-setting.index'))
                ->with('success','Update Successfull');

    } catch(\Exception $ex) {
        return redirect(route('admin.manage-general-setting.index'))
                ->with('error','Error Encountered '.$ex->getMessage());
    }
}


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
