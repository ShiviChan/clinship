<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use App\Employee;
use App\Attendance;
use App\User;
use App\Driver;
use Auth;
use DB;
use Excel;

class AttendanceController extends Controller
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
		//$todayDate = \Carbon\Carbon::today()->toDateString();
		//DB::enableQueryLog(); 
        $employees = Employee::where('branch', 'HUB')->where('enable', 'yes')->paginate(50);
		//dd(DB::getQueryLog());
		$status = Employee::where('branch', 'HUB')->whereHas('attendances', function($q) { 
							$q->whereDate('updated_at', '>=', \Carbon\Carbon::today()->toDateString())->whereDate('updated_at', '<=', \Carbon\Carbon::today()->toDateString()); 
							})->exists();
		
		
		//echo "<pre>"; print_r($status); die;
		
		/*whereHas('mediaProfile', function($q) {
				 $q->where('some_status', 'whatever'); 
			});*/
		//die($status);
		return view('attendances.index', compact('employees','status')); 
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
        //echo "<pre>";print_r($request->all());  
		
		foreach ($request->attendance as $key => $value)
		{
			Attendance::create([
					'employee_id' => $key,
			        'status' => $value,
			        'remarks' => $request->remarks[$key]
				]);

		}
		return back()->with('success','Attendance Updated Successfully.');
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

    public function showAttendance(Request $request)
    {
        $designations = Employee::distinct()->orderBy('designation')->get(['designation']);
        
        if(Input::get('currMonth')){
            $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
            $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
        }else{
            $dayNums = \Carbon\Carbon::now()->daysInMonth;
            $selectedMonth = date('n');
        }
        $dateFrom = \Carbon\Carbon::parse(Input::get('currMonth'))->startOfMonth()->format('Y-m-d');
        $dateTo = \Carbon\Carbon::parse(Input::get('currMonth'))->endOfMonth()->format('Y-m-d');
        
        //echo $selectedMonth; die;
        $employees = Employee::where('branch', 'HUB')->orderBy('designation', 'ASC')->orderBy('name', 'ASC');

        
        if($request->has('designation')){
            $employees = $employees->where('designation', $request->input('designation'));  
        }

        $employees = $employees->with(array('attendances'=>function($query) use ($dateFrom,$dateTo){$query->select(['id','employee_id','status','remarks', 'created_at'])->whereBetween('created_at', [$dateFrom,$dateTo]);}))->get();
        
       
         // echo "<pre>";print_r($employees->toArray()); die('faraz');
        return view('attendances.showAttendance', compact('employees','dayNums','designations','selectedMonth'));  
    }


    public function exportExcel(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        
        if(Input::get('currMonth')){
            $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
            $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
            
        }else{
            $dayNums = \Carbon\Carbon::now()->daysInMonth;
            $selectedMonth = date('n');
        }
        
        if(isset($_GET['currMonth']) && $_GET['currMonth'] != "")
         {
            $monthName = $_GET['currMonth'];
         }
        else
         {
            $monthName = \Carbon\Carbon::now()->format('F')." ".\Carbon\Carbon::now()->format('Y');
         }
        
        //echo $monthName; die;
        
        $location = 'HUB';
        //echo $location; die("faraz");
            //DB::enableQueryLog();
            $employees=null;
            
            return Excel::create('Attendances('.$location.') - '.$monthName, function($excel) use ($request,$dayNums,$selectedMonth,$location,$monthName) {
                                                                                        
            $excel->sheet('datas', function($sheet) use ($request,$dayNums,$selectedMonth,$location,$monthName)
            {
                $employees = Employee::where('branch', $location)->orderBy('designation', 'ASC')->orderBy('designation', 'ASC');
                    
                if($request->has('designation')){
                    $employees = $employees->where('designation', $request->input('designation'));  
                }
                     
                //echo "<pre>";print_r($employees->toArray());die;   
                $arr =array();
                $employees->chunk(100, function($datas) use (&$arr,$dayNums,$selectedMonth) {
                foreach ($datas as $data) {
                    //echo "<pre>";print_r($data->toArray());die("faraz");
                    $temp=array($data->name,$data->branch,$data->designation);
                    //echo "<pre>";print_r($temp);die("faraz");
                        for($i=1; $i<=$dayNums; $i++)
                            {
                                if($data->attendances)
                                {
                                $j=0;
                                    foreach($data->attendances as $value)
                                    {
                                        //echo $value->created_at->day."=>$i"; die;
                                        
                                        if($value->created_at->day == $i && $value->created_at->month == $selectedMonth)
                                        {
                                            if($value->status == "Present")
                                                $temp[] =  "P";
                                            else
                                                $temp[] =  "A";
                                            $j=1;
                                        }
                                    }
                                        if($j==0)
                                            $temp[] =  "-";
                                }
                                else
                                    $temp[] =  "-";

                            }
                        
                        array_push($arr, $temp);
                    }
                });
                //echo "<pre>";print_r($arr);die;
                
                $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row
                    $firstRow=array("Emp Name","Branch","Designation");
                
                  if(isset($_GET['currMonth']) && $_GET['currMonth'] != "")
                  {
                     $currMonth = \Carbon\Carbon::parse($_GET['currMonth'])->year."-".\Carbon\Carbon::parse($_GET['currMonth'])->month;
                  }
                  else
                  {
                     $currMonth = \Carbon\Carbon::now()->year."-".\Carbon\Carbon::now()->month;
                  }
                        
                
                        for($i=1; $i<=$dayNums; $i++)
                        { 
                            $dates = $currMonth."-$i";
                            $isSunday = date('l', strtotime($dates));
                            if($isSunday != "Sunday")
                                $firstRow[]=$i;
                            else
                                $firstRow[]="Sunday";

                        }
                //echo "<pre>";print_r($firstRow);die;
                    $sheet->prependRow(1, $firstRow);
                    
                        
                $sheet->cells('A1:AH1', function($cells) {
                
                    // manipulate the range of cells
                //$cells->setBackground('#000000'); 
                    $cells->setAlignment('left');   
                // Set font
                $cells->setFont(array(
                    'family'     => 'Calibri',
                    'size'       => '11',
                    'bold'       =>  true
                ));    
                
                // Set all borders (top, right, bottom, left)
                $cells->setBorder('solid', 'none', 'none', 'solid');

});
                $sheet->prependRow(1, array('Attendances('.$location.') - '.$monthName));
                $sheet->mergeCells('A1:AH1');
                
                $sheet->cells('A1:AH1', function($cells) {
                
                    // manipulate the range of cells
                $cells->setAlignment('center'); 
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                
                // Set font
                $cells->setFont(array(
                    'family'     => 'Calibri',
                    'size'       => '14',
                    'bold'       =>  true
                ));    
                
                // Set all borders (top, right, bottom, left)
                

});
                
                
            });
        })->download('xls');
    }

  public function showAllAttendances(Request $request)
    {
      $branches = User::where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'ASC')->get();
    $designations = Employee::distinct()->orderBy('designation')->get(['designation']);
    
    if(Input::get('currMonth')){
        $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
      $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
      $selectedYear = \Carbon\Carbon::parse(Input::get('currMonth'))->year;
        }else{
      $dayNums = \Carbon\Carbon::now()->daysInMonth;
      $selectedMonth = date('n');
      $selectedYear = \Carbon\Carbon::now()->year;
    }

    
    $dateFrom = $selectedYear.'-'.$selectedMonth.'-01';
    $dateTo = $selectedYear.'-'.$selectedMonth.'-'.$dayNums; 

    //echo $dateFrom."<br>".$dateTo;die;
    
        if(Input::get('location')){
            $location = Input::get('location');
        }else{
            $location = "All";
        }
    //echo date('n');die;
    
    if($location == "All")
    { //DB::enableQueryLog();
      $employees = Employee::orderBy('branch', 'ASC')->orderBy('designation', 'ASC');
      //dd(DB::getQueryLog());
    }
    elseif($location == "Hub")
    {
      $employees = Employee::where('branch', 'Hub')->orderBy('branch', 'ASC')->orderBy('designation', 'ASC');
    }
    else
    {
      $employees = Employee::where('branch', $location)->orderBy('branch', 'ASC')->orderBy('designation', 'ASC');
    }
    
    if($request->has('designation')){
      $employees = $employees->where('designation', $request->input('designation'));  
        }
        //DB::enableQueryLog();
    $employees = $employees->with(array('attendances'=>function($query) use ($dateFrom,$dateTo){$query->select(['id','employee_id','status','remarks', 'created_at'])->whereBetween('created_at', [
              $dateFrom,
               $dateTo,
            ]);}))->get();
    //dd(DB::getQueryLog());
    //echo $faraz = \Carbon\Carbon::('first day of January 2008', 'America/Vancouver');die;
    //echo "<pre>";print_r($employees->toArray());die;
    /*$emp_ids = array();
    
    foreach($employees as $employee)
      $emp_ids[] = $employee->id;*/
    //echo "<pre>";print_r($emp_ids);die;
    
    /*$attendances = Attendance::whereIn('employee_id', $emp_ids)->whereBetween('created_at', [
              $dateFrom,
               $dateFrom,
            ])->get();*/
    
      //echo "<pre>";print_r($employees->toArray()); die;

    return view('attendances.showAll', compact('employees','branches','dayNums','designations','selectedMonth'));

    }  

    public function exportExcelAll(Request $request){
    ini_set('max_execution_time', 1200);
    ini_set('memory_limit', '512M');
        
        if(Input::get('currMonth')){
        $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
      $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
      
        }else{
      $dayNums = \Carbon\Carbon::now()->daysInMonth;
      $selectedMonth = date('n');
    }
    
    if(isset($_GET['currMonth']))
     {
      $monthName = $_GET['currMonth'];
     }
    else
     {
      $monthName = \Carbon\Carbon::now()->format('F')." ".\Carbon\Carbon::now()->format('Y');
     }
    
    //echo $monthName; die;
    
        if(Input::get('location')){
            $location = Input::get('location');
        }else{
            $location = "All";
        }
    //echo $location; die("faraz");
      //DB::enableQueryLog();
      $employees=null;
      
      return Excel::create('Attendances('.$location.') - '.$monthName, function($excel) use ($request,$dayNums,$selectedMonth,$location,$monthName) {
                                                  
            $excel->sheet('datas', function($sheet) use ($request,$dayNums,$selectedMonth,$location,$monthName)
            {
        
        if($location == "All")
        { //DB::enableQueryLog();
          $employees = Employee::with('attendances')->orderBy('branch', 'ASC')->orderBy('designation', 'ASC');
          //dd(DB::getQueryLog());
        }
        elseif($location == "Hub")
        {
          $employees = Employee::where('branch', 'Hub')->with('attendances')->orderBy('branch', 'ASC')->orderBy('designation', 'ASC');
        }
        else
        {
          $employees = Employee::where('branch', $location)->orderBy('designation', 'ASC');
          
        } 
        
        if($request->has('designation')){
          $employees = $employees->where('designation', $request->input('designation'));  
        }
           
        //echo "<pre>";print_r($employees->toArray());die;   
        $arr =array();
        $employees->chunk(100, function($datas) use (&$arr,$dayNums,$selectedMonth) {
          foreach ($datas as $data) {
          //echo "<pre>";print_r($data->toArray());die("faraz");
          $temp=array($data->name,$data->emp_id,$data->branch,$data->designation);
          //echo "<pre>";print_r($temp);die("faraz");
            for($i=1; $i<=$dayNums; $i++)
              {
                if($data->attendances)
                {
                $j=0;
                  foreach($data->attendances as $value)
                  {
                    //echo $value->created_at->day."=>$i"; die;
                    
                    if($value->created_at->day == $i && $value->created_at->month == $selectedMonth)
                    {
                      if($value->status == "Present")
                        $temp[] =  "P";
                      else
                        $temp[] =  "A";
                      $j=1;
                    }
                  }
                    if($j==0)
                      $temp[] =  "-";
                }
                else
                  $temp[] =  "-";

              }
            
            array_push($arr, $temp);
            }
        });
        //echo "<pre>";print_r($arr);die;
        
                $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row
          $firstRow=array("Emp Name","Emp ID","Branch","Designation");
        
          if(isset($_GET['currMonth']))
          {
           $currMonth = \Carbon\Carbon::parse($_GET['currMonth'])->year."-".\Carbon\Carbon::parse($_GET['currMonth'])->month;
          }
          else
          {
           $currMonth = \Carbon\Carbon::now()->year."-".\Carbon\Carbon::now()->month;
          }
            
        
            for($i=1; $i<=$dayNums; $i++)
            { 
              $dates = $currMonth."-$i";
              $isSunday = date('l', strtotime($dates));
              if($isSunday != "Sunday")
                $firstRow[]=$i;
              else
                $firstRow[]="Sunday";
          }
        //echo "<pre>";print_r($firstRow);die;
          $sheet->prependRow(1, $firstRow);
                  
            
        $sheet->cells('A1:AH1', function($cells) {
        
          // manipulate the range of cells
        //$cells->setBackground('#000000'); 
          $cells->setAlignment('left'); 
        // Set font
        $cells->setFont(array(
          'family'     => 'Calibri',
          'size'       => '11',
          'bold'       =>  true
        ));    
        
        // Set all borders (top, right, bottom, left)
        $cells->setBorder('solid', 'none', 'none', 'solid');

});
        $sheet->prependRow(1, array('Attendances('.$location.') - '.$monthName));
        $sheet->mergeCells('A1:AH1');
        
        $sheet->cells('A1:AH1', function($cells) {
        
          // manipulate the range of cells
        $cells->setAlignment('center'); 
        $cells->setBorder('thin', 'thin', 'thin', 'thin');
        
        // Set font
        $cells->setFont(array(
          'family'     => 'Calibri',
          'size'       => '14',
          'bold'       =>  true
        ));    
        
        // Set all borders (top, right, bottom, left)
        

});
        
        
            });
        })->download('xls');

    }

    public function attendanceReport(Request $request)
    {
      $branches = User::select('branch')->where('user_type', '4')->where('is_searchable','1')->whereNotIn('branch', ['B2B','BookMyPacket','SecuraExMover','Test'])->orderBy('branch', 'asc')->get();

      $designations = Employee::distinct()->orderBy('designation')->get(['designation']);

      if(Input::get('currMonth')){
        $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
        $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
        $selectedYear = \Carbon\Carbon::parse(Input::get('currMonth'))->year;
        }
      else{
        $dayNums = \Carbon\Carbon::now()->daysInMonth;
        $selectedMonth = date('n');
        $selectedYear = \Carbon\Carbon::now()->year;
    }

    
    $dateFrom = $selectedYear.'-'.$selectedMonth.'-01';
    $dateTo = $selectedYear.'-'.$selectedMonth.'-'.$dayNums; 

    $branchReport=array();
    foreach($branches as $branch)
    {
      
      $supervisors = Employee::where('designation','like','Supervisor')->where('branch','like',$branch->branch)->where('enable','like','yes')->count();

      $supPresent = Employee::where('branch','like',$branch->branch)->where('designation','like','Supervisor')->where('enable','like','yes')->withCount(array('attendances'=>function($query) use ($dateFrom, $dateTo){$query->where('status','like','Present')->whereDate('updated_at','>=', $dateFrom)->whereDate('updated_at','<=', $dateTo);}))->get();
      //dd(DB::getQueryLog());
      if(!$supPresent->isEmpty())
      {
        $supTotalPresent = 0;
        foreach ($supPresent as $value) {
          $supTotalPresent = $supTotalPresent + $value->attendances_count;
        }
      }
      else
        $supTotalPresent = 0;
      //echo $supervisors.", ";

      $asstSupervisors = Employee::where('designation','like','Assistant Supervisor')->where('branch','like',$branch->branch)->where('enable','like','yes')->count();

      $asstSupPresent = Employee::where('branch','like',$branch->branch)->where('designation','like','Assistant Supervisor')->where('enable','like','yes')->withCount(array('attendances'=>function($query) use ($dateFrom, $dateTo){$query->where('status','like','Present')->whereDate('updated_at','>=', $dateFrom)->whereDate('updated_at','<=', $dateTo);}))->get();
      //dd(DB::getQueryLog());
      if(!$asstSupPresent->isEmpty())
      {
        $asstSupTotalPresent = 0;
        foreach ($asstSupPresent as $value) {
          $asstSupTotalPresent = $asstSupTotalPresent + $value->attendances_count;
        }
      }
      else
        $asstSupTotalPresent = 0;

      $branchManagers = Employee::where('designation','like','Branch Manager')->where('branch','like',$branch->branch)->where('enable','like','yes')->count();
      //DB::enableQueryLog();
      $branchManagersPresent = Employee::where('branch','like',$branch->branch)->where('designation','like','Branch Manager')->where('enable','like','yes')->withCount(array('attendances'=>function($query) use ($dateFrom, $dateTo){$query->where('status','like','Present')->whereDate('updated_at','>=', $dateFrom)->whereDate('updated_at','<=', $dateTo);}))->get();
      
      //dd(DB::getQueryLog());
      if(!$branchManagersPresent->isEmpty())
      {
        $branchManagersTotalPresent = 0;
        foreach ($branchManagersPresent as $value) {
          $branchManagersTotalPresent = $branchManagersTotalPresent + $value->attendances_count;
        }
      }
      else
        $branchManagersTotalPresent = 0;

      $totalRiders = Driver::where('branch','like',$branch->branch)->where('status','1')->count();
      $totalRidersPerm = Driver::where('branch','like',$branch->branch)->where('driver_name','not like','PT%')->where('status','1')->count();
      $totalRidersTemp = Driver::where('branch','like',$branch->branch)->where('driver_name','like','PT%')->where('status','1')->count();
      //echo $riders;

      $ridPresentPerm = Driver::where('branch','like',$branch->branch)->where('driver_name','not like','PT%')->where('status','1')->withCount(array('riderattendances'=>function($query) use ($dateFrom, $dateTo){$query->whereDate('created_at','>=', $dateFrom)->whereDate('created_at','<=', $dateTo);}))->get();
      //echo "<pre>"; print_r($ridPresent->toArray());die;
      //dd(DB::getQueryLog());
      if(!$ridPresentPerm->isEmpty())
      {
        $ridPresentPermTotal = 0;
        foreach ($ridPresentPerm as $value) {
          $ridPresentPermTotal = $ridPresentPermTotal + $value->riderattendances_count;
        }
      }
      else
        $ridPresentPermTotal = 0;
      //$branchReport['branchName']= $branch->branch;
      //DB::enableQueryLog();

      $ridPresentTemp = Driver::where('branch','like',$branch->branch)->where('driver_name','like','PT%')->where('status','1')->withCount(array('riderattendances'=>function($query) use ($dateFrom, $dateTo){$query->whereDate('created_at','>=', $dateFrom)->whereDate('created_at','<=', $dateTo);}))->get();

      if(!$ridPresentTemp->isEmpty())
      {
        $ridPresentTempTotal = 0;
        foreach ($ridPresentPerm as $value) {
          $ridPresentTempTotal = $ridPresentTempTotal + $value->riderattendances_count;
        }
      }
      else
        $ridPresentTempTotal = 0;

      $branchReport[$branch->branch]['supervisors']= $supervisors;
      $branchReport[$branch->branch]['supPresent']= $supTotalPresent;
      $branchReport[$branch->branch]['asstSupervisors']= $asstSupervisors;
      $branchReport[$branch->branch]['asstSupPresent']= $asstSupTotalPresent;
      $branchReport[$branch->branch]['branchManagers']= $branchManagers;
      $branchReport[$branch->branch]['branchManagersPresent']= $branchManagersTotalPresent;
      $branchReport[$branch->branch]['totalRiders']= $totalRiders;
      $branchReport[$branch->branch]['ridersPerm']= $totalRidersPerm;
      $branchReport[$branch->branch]['ridersTemp']= $totalRidersTemp;
      $branchReport[$branch->branch]['ridPresentPerm']= $ridPresentPermTotal;
      $branchReport[$branch->branch]['ridPresentTemp']= $ridPresentTempTotal;
    }
        //echo "<pre>"; print_r($branchReport);die;

      return view('attendances.attendanceReport', compact('branchReport'));

      
    }

    public function exportExcelAttendanceReport(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        
        if(Input::get('currMonth')){
            $dayNums = \Carbon\Carbon::parse(Input::get('currMonth'))->daysInMonth;
            $selectedMonth = \Carbon\Carbon::parse(Input::get('currMonth'))->month;
            
        }else{
            $dayNums = \Carbon\Carbon::now()->daysInMonth;
            $selectedMonth = date('n');
        }
        
        if(isset($_GET['currMonth']) && $_GET['currMonth'] != "")
         {
            $monthName = $_GET['currMonth'];
         }
        else
         {
            $monthName = \Carbon\Carbon::now()->format('F')." ".\Carbon\Carbon::now()->format('Y');
         }
        
        //echo $monthName; die;
        
        $location = 'HUB';
        //echo $location; die("faraz");
            //DB::enableQueryLog();
            $employees=null;
            
            return Excel::create('Attendances('.$location.') - '.$monthName, function($excel) use ($request,$dayNums,$selectedMonth,$location,$monthName) {
                                                                                        
            $excel->sheet('datas', function($sheet) use ($request,$dayNums,$selectedMonth,$location,$monthName)
            {
                $employees = Employee::where('branch', $location)->orderBy('designation', 'ASC')->orderBy('designation', 'ASC');
                    
                if($request->has('designation')){
                    $employees = $employees->where('designation', $request->input('designation'));  
                }
                     
                //echo "<pre>";print_r($employees->toArray());die;   
                $arr =array();
                $employees->chunk(100, function($datas) use (&$arr,$dayNums,$selectedMonth) {
                foreach ($datas as $data) {
                    //echo "<pre>";print_r($data->toArray());die("faraz");
                    $temp=array($data->name,$data->branch,$data->designation);
                    //echo "<pre>";print_r($temp);die("faraz");
                        for($i=1; $i<=$dayNums; $i++)
                            {
                                if($data->attendances)
                                {
                                $j=0;
                                    foreach($data->attendances as $value)
                                    {
                                        //echo $value->created_at->day."=>$i"; die;
                                        
                                        if($value->created_at->day == $i && $value->created_at->month == $selectedMonth)
                                        {
                                            if($value->status == "Present")
                                                $temp[] =  "P";
                                            else
                                                $temp[] =  "A";
                                            $j=1;
                                        }
                                    }
                                        if($j==0)
                                            $temp[] =  "-";
                                }
                                else
                                    $temp[] =  "-";

                            }
                        
                        array_push($arr, $temp);
                    }
                });
                //echo "<pre>";print_r($arr);die;
                
                $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row
                    $firstRow=array("Emp Name","Branch","Designation");
                
                  if(isset($_GET['currMonth']) && $_GET['currMonth'] != "")
                  {
                     $currMonth = \Carbon\Carbon::parse($_GET['currMonth'])->year."-".\Carbon\Carbon::parse($_GET['currMonth'])->month;
                  }
                  else
                  {
                     $currMonth = \Carbon\Carbon::now()->year."-".\Carbon\Carbon::now()->month;
                  }
                        
                
                        for($i=1; $i<=$dayNums; $i++)
                        { 
                            $dates = $currMonth."-$i";
                            $isSunday = date('l', strtotime($dates));
                            if($isSunday != "Sunday")
                                $firstRow[]=$i;
                            else
                                $firstRow[]="Sunday";

                        }
                //echo "<pre>";print_r($firstRow);die;
                    $sheet->prependRow(1, $firstRow);
                    
                        
                $sheet->cells('A1:AH1', function($cells) {
                
                    // manipulate the range of cells
                //$cells->setBackground('#000000'); 
                    $cells->setAlignment('left');   
                // Set font
                $cells->setFont(array(
                    'family'     => 'Calibri',
                    'size'       => '11',
                    'bold'       =>  true
                ));    
                
                // Set all borders (top, right, bottom, left)
                $cells->setBorder('solid', 'none', 'none', 'solid');

});
                $sheet->prependRow(1, array('Attendances('.$location.') - '.$monthName));
                $sheet->mergeCells('A1:AH1');
                
                $sheet->cells('A1:AH1', function($cells) {
                
                    // manipulate the range of cells
                $cells->setAlignment('center'); 
                $cells->setBorder('thin', 'thin', 'thin', 'thin');
                
                // Set font
                $cells->setFont(array(
                    'family'     => 'Calibri',
                    'size'       => '14',
                    'bold'       =>  true
                ));    
                
                // Set all borders (top, right, bottom, left)
                

});
                
                
            });
        })->download('xls');
    }
}
