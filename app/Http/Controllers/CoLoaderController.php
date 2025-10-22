<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\CoLoader;
use App\User;
use Auth;
use Redirect;

class CoLoaderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */

    public function __construct()
    {
        $this->middleware('auth');
    }
    public function index()
    {
       //$branches = User::where('user_type', '4')->where('is_searchable','1')->get();
        $coloaders = CoLoader::where('hub_name', Auth::user()->branch)->orderBy('updated_at', 'DESC')->paginate(10);
          
        return view('coloaders.index', compact('coloaders'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('coloaders.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|regex:/^[A-Za-z0-9\-\_ ]+$/u|max:255',
        ]);
        
        $data = $request->all();
        $data['hub_name'] = Auth::user()->branch;
        $data['created_by'] = Auth::user()->username;
        $data['status'] = 1;
        //echo "<pre>";print_r($data);die;
        CoLoader::create($data);
        return redirect('coloaders');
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
        $coloader = CoLoader::findorFail($id);
        return view('coloaders.edit', compact('coloader'));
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
        $coloader = CoLoader::findorFail($id);
        $data = $request->all();
        $data['hub_name'] = Auth::user()->branch;
        $data['created_by'] = Auth::user()->username;
        $data['status'] = 1;
        
        $coloader->update($data);
        return redirect('coloaders');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
       $coloader = CoLoader::findorFail($id);
       $coloader->forceDelete();
       return redirect('coloaders'); 
    }
}
