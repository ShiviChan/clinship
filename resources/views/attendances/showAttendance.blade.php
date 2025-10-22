@extends('layouts.app')
@section('content')

<div class="container-fluid">
  <div class="row">
    <div class="col-xs-8 col-xs-offset-2">
      <!--<div class="input-group">
        <div class="input-group-btn search-panel">
          <button type="button" class="btn btn-default" > <span id="search_concept"><strong>Instant Search</strong></span> </button>
        </div>
        <input type="text" class="form-control" name="x" id="search_box" placeholder="Search Employee" onkeyup="up()" onkeydown="down()">
        <span class="input-group-btn">
        <button class="btn btn-default" type="button"><i class="fa fa-search" aria-hidden="true"></i> </button>
        </span> </div>-->
    </div>
  </div>
  
  <div class="row" id="search-results">
    <div class="col-md-11 col-md-offset-1">
      <div class="row">
        <form method="GET" action="/show-attendance" >
          <div class="col-md-2">
            <div class="form-group">
              
              <div class="col-md-12">
                <h4>Records Found : {{ $employees->count() }} </h4>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label for="datepicker_from" class="col-md-3 control-label" style="padding-top: 8px;">Month:</label>
              <div class="col-md-9">
                <input class="form-control" type="text" name="currMonth" id="datepicker_from" placeholder="Select Month">
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <div class="col-md-3 col-md-offset-0">
                <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
              </div>
            </div>
          </div>
        </form>
      </div>
      <br />
      <div class="panel panel-default panel-table">
        <div class="panel-heading">
          <div class="row">
            <div class="col col-xs-6">
              <h3 class="panel-title">Attendances</h3>
            </div>
            <div class="col col-xs-6 text-right">  <a href="/show-attendance/exportExcel?currMonth=<?php if(isset($_GET['currMonth'])) { echo  $_GET['currMonth']; } ?>&designation=<?php if(isset($_GET['designation'])) { echo  $_GET['designation']; } ?>">
              <button type="button" class="btn btn-sm btn-primary btn-create">Export</button>
              </a> </div>
          </div>
        </div>
        <div class="panel-body">
          <table class="table table-striped table-bordered table-list smFont">
            <thead>
              <tr>
              <th>Emp Name</th>
              <th>Designation</th>	
			  	<?php  
				  
				  if(isset($_GET['currMonth']))
				  {
					 $currMonth = \Carbon\Carbon::parse($_GET['currMonth'])->year."-".\Carbon\Carbon::parse($_GET['currMonth'])->month;
				  }
				  else
				  {
					 $currMonth = \Carbon\Carbon::now()->year."-".\Carbon\Carbon::now()->month;
				  }
					//echo $currMonth;die;
				
						for($i=1; $i<=$dayNums; $i++)
						{ 
							$dates = $currMonth."-$i";
							$isSunday = date('l', strtotime($dates));
							if($isSunday != "Sunday")
                				echo "<th>$i</th>";
							else
								echo "<th style='color:red'>$i</th>";

               			} ?>
               		
              </tr>
            </thead>
            <tbody>

            @forelse($employees as $employee)

              <tr>
                <td>{{ $employee->name }}</td>
                 <td>{{ $employee->designation }}</td>
                 	<?php //echo $dayNums; die;
							for($i=1; $i<=$dayNums; $i++)
							{
								if($employee->attendances->count() > 0)
                {  
                  $j=0;
                  foreach($employee->attendances as $value)
                  {
                      
                    if($value->created_at->day == $i)
                    {
                      if($value->status == "Present")
                        echo "<td style='color:green'><strong>P</strong></td>";
                      else
                        echo "<td style='color:red'><strong>A</strong></td>";
                      
                      $j=1;
                    }
                  }
                  
                  if($j==0)
                  echo "<td>-</td>";
                }
                else
                {
                  echo "<td><strong>-</strong></td>";
                }
                
              } ?>        
                 </tr>
            @empty
               </tbody>
          </table>
                    No Employees.
                @endforelse


                <div class="pull-right">
                  Have any issue in attendance?? <a href="mailto:shiv.hr@securagroup.in"><u>Click here</u></a> to send a mail to HR.
                </div>
              <div style="clear: both;">&nbsp;</div>
        </div>

      </div>
    </div>
  </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
   $.noConflict();  //Not to conflict with other scripts
   jQuery(document).ready(function($) {
   
   
         var getUrlParameter = function getUrlParameter(sParam) {
         var sPageURL = decodeURIComponent(window.location.search.substring(1)),
             sURLVariables = sPageURL.split('&'),
             sParameterName,
             i;
   
         for (i = 0; i < sURLVariables.length; i++) {
             sParameterName = sURLVariables[i].split('=');
   
             if (sParameterName[0] === sParam) {
                 return sParameterName[1] === undefined ? true : sParameterName[1];
             }
         }
     };
   
   if(getUrlParameter('currMonth')){
   var currMonth = new Date(getUrlParameter('currMonth'));
   
   }else{
   var currMonth = new Date();
   }
   
       $( "#datepicker_from" ).datepicker({
           changeMonth: true,
           changeYear: true,
		   showButtonPanel: true,
           dateFormat : 'MM yy',
		   onClose: function(dateText, inst) { 
                $(this).datepicker('setDate', new Date(inst.selectedYear, inst.selectedMonth, 1));
            }
       }).datepicker("setDate", currMonth);
   
     });
</script>

@endsection