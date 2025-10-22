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
  <div class="row">
    <div class="col-xs-8 col-xs-offset-4"> <img id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" alt="Loading..." height="200" width="250"> </div>
  </div>
  <div class="row" id="search-results">
    <div class="col-md-12 col-md-offset-0"><h4>Total Records Found : {{ $employees->count() }} </h4> <br />
      <div class="row">
        <form method="GET" action="/show-all-attendances" >
          <div class="col-md-3">
            <div class="form-group">
              <label for="datepicker_from" class="col-md-3 control-label">Month:</label>
              <div class="col-md-9">
                <input class="form-control" type="text" name="currMonth" id="datepicker_from" placeholder="Select Month">
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label for="location" class="col-md-3 control-label">Branch:</label>
              <div class="col-md-9">
                <select id="location" class="form-control" name="location" autofocus>
                  <option value="All" @if(isset($_GET['location']) &&  ($_GET['location'] == "All")) selected  @endif >
                  All
                  </option>
                  <option value="Hub" @if(isset($_GET['location']) &&  ($_GET['location'] == "Hub")) selected  @endif >
                  HUB
                  </option>
                  
                      @foreach($branches as $branch)
                          
                  <option value="{{ ucfirst($branch->username) }}" @if(isset($_GET['location']) &&  ($_GET['location'] == ucfirst($branch->
                  username))) selected  @endif >{{ ucfirst($branch->username) }}
                  </option>
                  
                      @endforeach
                
                </select>
              </div>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label for="designation" class="col-md-4 control-label">Designation:</label>
              <div class="col-md-8">
                <select id="designation" class="form-control" name="designation" autofocus>
                  <option value="">All</option>
                  
                      @foreach($designations as $designation)
                          
                  <option value="{{ ucfirst($designation->designation) }}" @if(isset($_GET['designation']) &&  ($_GET['designation'] == ucfirst($designation->
                  designation))) selected  @endif >{{ ucfirst($designation->designation) }}
                  </option>
                  
                      @endforeach
                
                </select>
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
            <div class="col col-xs-6 text-right">  <a href="/show-all-attendances/exportExcel?currMonth=<?php if(isset($_GET['currMonth'])) { echo  $_GET['currMonth']; } ?>&location=<?php if(isset($_GET['location'])) { echo  $_GET['location']; } ?>&designation=<?php if(isset($_GET['designation'])) { echo  $_GET['designation']; } ?>">
              <button type="button" class="btn btn-sm btn-primary btn-create">Export</button>
              </a> </div>
          </div>
        </div>
        <div class="panel-body">
          <table class="table table-striped table-bordered table-list smFont">
            <thead>
              <tr>
              <th>Emp Name</th>
              <th>Location</th>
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
					//echo $dayNums;die('faraz');
				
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
                 <td>{{ $employee->branch }}</td>
                 <td>{{ $employee->designation }}</td>
                 	<?php //echo $dayNums; die;
							for($i=1; $i<=$dayNums; $i++)
							{
                //echo $dates = $currMonth."-$i";

								if($employee->attendances->count() > 0)
								{ //die;
                  //echo "<pre>"; print_r($employee->attendances->toArray());die;
                  $j=0;
									foreach($employee->attendances as $value)
									{
                      //echo $value->created_at.'='.$i;die;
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
<script>
   jQuery(document).ready(function(e){
       $('.search-panel .dropdown-menu').find('a').click(function(e) {
       e.preventDefault();
       var param = $(this).attr("href").replace("#","");
       if(param){
         $('#search_box').attr('disabled', false); 
         $('#search_box').attr('placeholder', $(this).attr("data")); 
       }
       var concept = $(this).text();
       $('.search-panel span#search_concept').text(concept);
       $('.input-group #search_param').val(param);
     });
   });
   
   
   var timer;
   function up() {
       timer = setTimeout(function() { 
           var keywords = $('#search_box').val(); 
           var param = $('#search_param').val(); 
           if (keywords.length > 0) { 
             $("#loading").show();
             $.ajax({
                 url: 'ajax-search-consignments',
                 method: 'GET',
                 data:{keywords: keywords, param : param}
             }).done(function(response){
                 $("#loading").hide();
                 $('#search-results').html(response);          
             });
           }
       }, 500);
   }
   
   function down() {
       clearTimeout(timer);
   }
   
   
   
</script>
@endsection