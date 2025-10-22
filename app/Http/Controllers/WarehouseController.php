<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Warehouse;
use Redirect;

class WarehouseController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $warehouses = Warehouse::paginate(10);
        return view('warehouses.index', compact('warehouses'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('warehouses.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $warehouse = [
            'warehouse_name' => ucwords(strtolower(trim($request->warehouse_name))),
            'warehouse_address' => ucwords(strtolower(trim($request->warehouse_address))),
            'warehouse_state' => ucwords(strtolower(trim($request->warehouse_state))),
            'warehouse_city' => ucwords(strtolower(trim($request->warehouse_city))),
            'warehouse_pincode' => trim($request->warehouse_pincode),
            'warehouse_contact' => trim($request->warehouse_contact),
        ];
        Warehouse::create($warehouse);
        return redirect()->back()->with('success', 'Warehouse Added');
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
        $warehouse = Warehouse::findorFail($id);
        return view('warehouses.edit', compact('warehouse'));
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
        $warehouse = Warehouse::findorFail($id);
        $warehouse->update($request->all());
        return redirect('warehouse');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $warehouse = Warehouse::findorFail($id);
        $warehouse->forceDelete();
        return redirect('warehouse');
    }
}
