<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Employee;
use App\User;
use Auth;
use Redirect;

class EmployeeController extends Controller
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
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
		$branches = User::where('user_type', '4')->where('is_searchable','1')->get();
        return view('employees.create', compact('branches')); 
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
			'name' => 'required',
			'emp_id' => 'required|unique:employees,emp_id',
			'mobile' => 'required|unique:employees,mobile'
        ]);
		
		 $data = $request->all();
		 //print_r($data); die;
    	 $data['name'] = ucwords(strtolower(trim($data['name'])));
		 $data['emp_id'] = trim($data['emp_id']);
		 $data['mobile'] = trim($data['mobile']);

        Employee::create($data);
		\Session::flash('success_message',"Employee Added Successfully.");
        return redirect('employees/create');        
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

    public function disableEnableEmployeesIndex(Request $request)
    {
        if($request->isMethod('post'))
        {
            //echo "<pre>"; print_r($request->all());die;
            foreach ($request->all() as $key => $value) {
                
                if(!in_array($key, array('_token', 'submit')))
                {
                    //echo $value;die;
                    $employee = Employee::findorFail($key);
                    $employee->updateUntouched([
                                'enable' => $value,
                            ]);
                  //echo "<pre>"; print_r($value);die;
                }
            }
            return Redirect::back()->with('success', 'Successfully Updated.');
            //echo "<pre>"; print_r($i);die;
        }
        $branches = User::where('user_type', '4')->where('is_searchable','1')->whereNotIn('branch',['B2B','BookMyPacket','SecuraExMover'])->orderBy('username')->get();

        $employees = Employee::where('designation','not like','Rider')->orderBy('branch');

        if($request->has('branch'))
             $employees = $employees->where('branch', $request->input('branch'))->orderBy('enable', 'DESC');

        $employees = $employees->paginate(500);

        return view('employees.disableEnableEmployeesIndex', compact('employees','branches'));                
    }
}
