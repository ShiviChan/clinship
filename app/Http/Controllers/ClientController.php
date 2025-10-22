<?php



namespace App\Http\Controllers;



use App\User;
use App\UserAddress;

use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Crypt;



class ClientController extends Controller

{

    public function __construct()

    {

        $this->middleware('auth');
    }

    /**

     * Display a listing of the resource.

     *

     * @return \Illuminate\Http\Response

     */

    public function index(Request $request)

    {

        $clients = User::where('user_type', 5)->where('is_aggr', 1)->where('is_searchable', 1)->where('is_active', 1)->paginate(20);

        return view('clients.index', compact('clients'));
    }



    /**

     * Show the form for creating a new resource.

     *

     * @return \Illuminate\Http\Response

     */

    public function create()

    {

        return view('clients.create');
    }



    /**

     * Store a newly created resource in storage.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return \Illuminate\Http\Response

     */

    public function store(Request $request)

    {

        //print_r($request->all());die();

        $client = [
            'name' => ucwords(strtolower(trim($request->client_name))),
            'username' => strtolower(trim($request->username_name)),
            'password' => Hash::make($request->user_password),
            'email' => strtolower(trim($request->email_id)),
            'bank' => ucwords(strtolower(trim($request->bank_name))),
            'account' => trim($request->bank_account),
            'ifsc' => strtoupper(trim($request->ifsc)),
            'user_type' => 5,
            'is_aggr' => 1,
            'api_key' => str_random(20)
        ];

        $user = User::create($client);

        $clientAddress = [
            'user_id' => trim($user->id),
            'mobile' => trim($request->mobile),
            'address' => ucwords(strtolower(trim($request->address))),
            'state' => ucwords(strtolower(trim($request->state))),
            'city' => ucwords(strtolower(trim($request->city))),
            'pincode' => trim($request->pincode),
            'gst' => null
        ];
        UserAddress::create($clientAddress);

        return redirect()->back()->with('success', 'Client Added');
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

        $client = User::with('user_address')->findorFail($id);

        //print_r($client->toArray());die();

        return view('clients.edit', compact('client'));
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

        $client = [
            'name' => ucwords(strtolower(trim($request->client_name))),
            'username' => strtolower(trim($request->username_name)),
            'password' => Hash::make($request->user_password),
            'email' => strtolower(trim($request->email_id)),
            'bank' => ucwords(strtolower(trim($request->bank_name))),
            'account' => trim($request->bank_account),
            'ifsc' => strtoupper(trim($request->ifsc)),
            'is_active' => $request->is_active
        ];

        $updateClient = User::findorFail($id);
        $updateClient->update($client);

        $clientAddress = [
            'mobile' => trim($request->mobile),
            'address' => ucwords(strtolower(trim($request->address))),
            'state' => ucwords(strtolower(trim($request->state))),
            'city' => ucwords(strtolower(trim($request->city))),
            'pincode' => trim($request->pincode),
            'gst' => null
        ];

        $updateClientAddress = UserAddress::where('user_id', $id)->first();
        $updateClientAddress->update($clientAddress);

        return redirect('clients');
    }



    /**

     * Remove the specified resource from storage.

     *

     * @param  int  $id

     * @return \Illuminate\Http\Response

     */

    public function destroy($id)

    {

        $client = User::findorFail($id);

        $client->forceDelete();

        return redirect('clients');
    }
}
